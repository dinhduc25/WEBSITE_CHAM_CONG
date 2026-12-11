<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\Database;

final class PayrollService
{
    public static function generateForBranch(int $companyId, int $branchId, int $month, int $year, int $actorId): int
    {
        if ($month < 1 || $month > 12 || $year < 2020 || $year > 2100) {
            throw new \RuntimeException('Kỳ lương tháng/năm không hợp lệ.');
        }

        $pdo = Database::connection();
        $periodStart = sprintf('%04d-%02d-01', $year, $month);
        $periodEnd = date('Y-m-t', strtotime($periodStart));

        // Check existing payroll for (company, branch, month, year)
        $existStmt = $pdo->prepare(
            'SELECT * FROM payrolls WHERE company_id = ? AND branch_id = ? AND period_month = ? AND period_year = ? LIMIT 1'
        );
        $existStmt->execute([$companyId, $branchId, $month, $year]);
        $existing = $existStmt->fetch();
        if ($existing && in_array($existing['status'], ['approved', 'locked', 'paid'], true)) {
            throw new \RuntimeException('Kỳ lương này đã được duyệt/khóa, không thể tính lại trực tiếp.');
        }

        // Resolve branch payroll policy effective during period
        $polStmt = $pdo->prepare(
            'SELECT * FROM branch_payroll_policies
             WHERE company_id = ? AND branch_id = ? AND is_active = 1
               AND effective_from <= ? AND (effective_to IS NULL OR effective_to >= ?)
             ORDER BY effective_from DESC, id DESC LIMIT 1'
        );
        $polStmt->execute([$companyId, $branchId, $periodEnd, $periodStart]);
        $policy = $polStmt->fetch();
        if (!$policy) {
            throw new \RuntimeException('Cơ sở chưa có chính sách lương đang hiệu lực cho kỳ này.');
        }

        return Database::transaction(function () use ($pdo, $companyId, $branchId, $month, $year, $periodStart, $periodEnd, $policy, $existing, $actorId): int {
            $policySnapshotJson = json_encode($policy, JSON_UNESCAPED_UNICODE);

            if ($existing) {
                $payrollId = (int)$existing['id'];
                $pdo->prepare('DELETE FROM payroll_line_items WHERE company_id = ? AND payroll_id = ?')->execute([$companyId, $payrollId]);
                $pdo->prepare('DELETE FROM payroll_details WHERE company_id = ? AND payroll_id = ?')->execute([$companyId, $payrollId]);
                $pdo->prepare('UPDATE payrolls SET policy_id = ?, policy_snapshot = ?, status = "draft" WHERE company_id = ? AND id = ?')
                    ->execute([(int)$policy['id'], $policySnapshotJson, $companyId, $payrollId]);
            } else {
                $pdo->prepare(
                    'INSERT INTO payrolls(company_id, branch_id, policy_id, period_month, period_year, period_start, period_end, policy_snapshot, status, created_by)
                     VALUES(?,?,?,?,?,?,?,?,"draft",?)'
                )->execute([$companyId, $branchId, (int)$policy['id'], $month, $year, $periodStart, $periodEnd, $policySnapshotJson, $actorId]);
                $payrollId = (int)$pdo->lastInsertId();
            }

            // Load active employees in branch
            $empStmt = $pdo->prepare(
                'SELECT * FROM employees WHERE company_id = ? AND branch_id = ? AND status <> "resigned" ORDER BY id ASC'
            );
            $empStmt->execute([$companyId, $branchId]);
            $employees = $empStmt->fetchAll();

            // Count paid holidays in period for company / this branch
            $holStmt = $pdo->prepare(
                'SELECT COUNT(DISTINCT holiday_date) FROM holidays
                 WHERE company_id = ? AND is_paid = 1 AND holiday_date BETWEEN ? AND ?
                   AND (branch_id IS NULL OR branch_id = ?)'
            );
            $holStmt->execute([$companyId, $periodStart, $periodEnd, $branchId]);
            $holidayDays = (float)$holStmt->fetchColumn();

            $stdWorkdays = max(1.0, (float)$policy['standard_workdays']);
            $stdHoursPerDay = max(1.0, (float)$policy['standard_hours_per_day']);
            $model = $policy['base_calculation_model']; // 'monthly_fixed_adjusted' OR 'attendance_based'

            $totalGross = 0.0;
            $totalNet = 0.0;

            foreach ($employees as $emp) {
                $eid = (int)$emp['id'];

                // Scheduled days in period
                $wsStmt = $pdo->prepare(
                    'SELECT COUNT(DISTINCT work_date) FROM work_schedules
                     WHERE company_id = ? AND employee_id = ? AND work_date BETWEEN ? AND ? AND status <> "cancelled"'
                );
                $wsStmt->execute([$companyId, $eid, $periodStart, $periodEnd]);
                $scheduledDays = (float)$wsStmt->fetchColumn();

                // Attendance aggregates in period
                $attStmt = $pdo->prepare(
                    'SELECT COUNT(DISTINCT CASE WHEN check_in_at IS NOT NULL THEN work_date END) AS worked_days,
                            COALESCE(SUM(worked_minutes), 0) AS worked_minutes,
                            COALESCE(SUM(late_minutes), 0) AS late_minutes,
                            COALESCE(SUM(early_leave_minutes), 0) AS early_leave_minutes,
                            SUM(CASE WHEN late_minutes > 0 THEN 1 ELSE 0 END) AS late_count,
                            SUM(CASE WHEN early_leave_minutes > 0 THEN 1 ELSE 0 END) AS early_count
                     FROM attendances
                     WHERE company_id = ? AND employee_id = ? AND work_date BETWEEN ? AND ?'
                );
                $attStmt->execute([$companyId, $eid, $periodStart, $periodEnd]);
                $att = $attStmt->fetch() ?: [];

                $workedDays = (float)($att['worked_days'] ?? 0);
                $workedMinutes = (int)($att['worked_minutes'] ?? 0);
                $lateMinutes = (int)($att['late_minutes'] ?? 0);
                $earlyMinutes = (int)($att['early_leave_minutes'] ?? 0);
                $lateCount = (int)($att['late_count'] ?? 0);
                $earlyCount = (int)($att['early_count'] ?? 0);

                // Approved leaves in period
                $lvStmt = $pdo->prepare(
                    'SELECT COALESCE(SUM(CASE WHEN lt.is_paid = 1 THEN lr.total_days ELSE 0 END), 0) AS paid_days,
                            COALESCE(SUM(CASE WHEN lt.is_paid = 0 THEN lr.total_days ELSE 0 END), 0) AS unpaid_days
                     FROM leave_requests lr
                     JOIN leave_types lt ON lt.company_id = lr.company_id AND lt.id = lr.leave_type_id
                     WHERE lr.company_id = ? AND lr.employee_id = ? AND lr.status = "approved"
                       AND DATE(lr.start_at) BETWEEN ? AND ?'
                );
                $lvStmt->execute([$companyId, $eid, $periodStart, $periodEnd]);
                $lv = $lvStmt->fetch() ?: [];
                $paidLeaveDays = (float)($lv['paid_days'] ?? 0);
                $unpaidLeaveDays = (float)($lv['unpaid_days'] ?? 0);

                // Approved overtime minutes
                $otStmt = $pdo->prepare(
                    'SELECT COALESCE(SUM(COALESCE(approved_minutes, requested_minutes)), 0)
                     FROM overtime_requests
                     WHERE company_id = ? AND employee_id = ? AND status = "approved" AND work_date BETWEEN ? AND ?'
                );
                $otStmt->execute([$companyId, $eid, $periodStart, $periodEnd]);
                $otMinutes = (int)$otStmt->fetchColumn();

                // Approved bonuses & penalties
                $bStmt = $pdo->prepare(
                    'SELECT id, title, amount FROM bonuses
                     WHERE company_id = ? AND employee_id = ? AND payroll_month = ? AND payroll_year = ? AND status = "approved"'
                );
                $bStmt->execute([$companyId, $eid, $month, $year]);
                $bonusRows = $bStmt->fetchAll();

                $pStmt = $pdo->prepare(
                    'SELECT id, title, amount FROM penalties
                     WHERE company_id = ? AND employee_id = ? AND payroll_month = ? AND payroll_year = ? AND status = "approved"'
                );
                $pStmt->execute([$companyId, $eid, $month, $year]);
                $penaltyRows = $pStmt->fetchAll();

                // Calculate base salary & hourly rate WITHOUT double-counting
                $basePayAmount = 0.0;
                $attendanceAdjAmount = 0.0;
                $absentDays = max(0.0, $scheduledDays - ($workedDays + $paidLeaveDays + $holidayDays));
                $payableDays = $workedDays + $paidLeaveDays + $holidayDays;

                if ($model === 'monthly_fixed_adjusted') {
                    $monthlySalary = (float)$emp['base_salary'] > 0 ? (float)$emp['base_salary'] : (float)$policy['default_fixed_salary'];
                    $dayRate = $monthlySalary / $stdWorkdays;
                    $hourlyRate = $dayRate / $stdHoursPerDay;
                    $baseSalaryRate = $monthlySalary;
                    $basePayAmount = $monthlySalary;

                    if ($policy['absence_deduction_mode'] === 'prorated_day' && $absentDays > 0) {
                        $attendanceAdjAmount = -1 * round($absentDays * $dayRate, 2);
                    } elseif ($policy['absence_deduction_mode'] === 'fixed' && $absentDays > 0) {
                        $attendanceAdjAmount = -1 * round($absentDays * (float)$policy['absence_deduction_amount'], 2);
                    }
                    // Also deduct unpaid leave days if not already counted in absentDays
                    if ($unpaidLeaveDays > 0 && $scheduledDays == 0) {
                        $attendanceAdjAmount -= round($unpaidLeaveDays * $dayRate, 2);
                    }
                } else {
                    // attendance_based: base pay calculated strictly from eligible payable days (no monthly fixed base added!)
                    $dayRate = (float)$emp['daily_rate'] > 0
                        ? (float)$emp['daily_rate']
                        : ((float)$emp['base_salary'] > 0 ? (float)$emp['base_salary'] / $stdWorkdays : (float)$policy['default_fixed_salary']);
                    $hourlyRate = (float)$emp['hourly_rate'] > 0 ? (float)$emp['hourly_rate'] : ($dayRate / $stdHoursPerDay);
                    $baseSalaryRate = $dayRate;
                    $basePayAmount = round($payableDays * $dayRate, 2);
                    $attendanceAdjAmount = 0.0;
                }

                // Overtime pay
                $overtimeAmount = round(($otMinutes / 60.0) * $hourlyRate * (float)$policy['overtime_multiplier'], 2);

                // Bonuses
                $bonusAmount = 0.0;
                foreach ($bonusRows as $br) {
                    $bonusAmount += (float)$br['amount'];
                }

                // Attendance penalties (late/early) + manual penalties
                $latePenalty = 0.0;
                if ($policy['late_penalty_mode'] === 'per_minute' && $lateMinutes > 0) {
                    $latePenalty = $lateMinutes * (float)$policy['late_penalty_amount'];
                } elseif ($policy['late_penalty_mode'] === 'fixed' && $lateCount > 0) {
                    $latePenalty = $lateCount * (float)$policy['late_penalty_amount'];
                }

                $earlyPenalty = 0.0;
                if ($policy['early_leave_penalty_mode'] === 'per_minute' && $earlyMinutes > 0) {
                    $earlyPenalty = $earlyMinutes * (float)$policy['early_leave_penalty_amount'];
                } elseif ($policy['early_leave_penalty_mode'] === 'fixed' && $earlyCount > 0) {
                    $earlyPenalty = $earlyCount * (float)$policy['early_leave_penalty_amount'];
                }

                $manualPenalty = 0.0;
                foreach ($penaltyRows as $pr) {
                    $manualPenalty += (float)$pr['amount'];
                }
                $totalPenalty = round($latePenalty + $earlyPenalty + $manualPenalty, 2);

                $grossAmount = round($basePayAmount + $attendanceAdjAmount + $overtimeAmount + $bonusAmount, 2);
                $rawNet = max(0.0, $grossAmount - $totalPenalty);
                $netAmount = self::applyRounding($rawNet, $policy['rounding_rule']);

                $inputSnapshot = [
                    'employee_salary_mode' => $emp['salary_mode'],
                    'employee_base_salary' => (float)$emp['base_salary'],
                    'employee_daily_rate' => (float)$emp['daily_rate'],
                    'employee_hourly_rate' => (float)$emp['hourly_rate'],
                    'scheduled_days' => $scheduledDays,
                    'worked_days' => $workedDays,
                    'paid_leave_days' => $paidLeaveDays,
                    'unpaid_leave_days' => $unpaidLeaveDays,
                    'holiday_days' => $holidayDays,
                    'absent_days' => $absentDays,
                    'late_minutes' => $lateMinutes,
                    'early_leave_minutes' => $earlyMinutes,
                    'overtime_minutes' => $otMinutes,
                ];

                $pdo->prepare(
                    'INSERT INTO payroll_details(
                        payroll_id, company_id, employee_id, policy_snapshot, input_snapshot, base_calculation_model,
                        base_salary_rate, scheduled_days, worked_days, paid_leave_days, holiday_days, unpaid_leave_days,
                        absent_days, payable_days, worked_minutes, late_minutes, early_leave_minutes, overtime_minutes,
                        base_pay_amount, attendance_adjustment_amount, overtime_amount, bonus_amount, penalty_amount,
                        gross_amount, net_amount
                     ) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)'
                )->execute([
                    $payrollId, $companyId, $eid, $policySnapshotJson, json_encode($inputSnapshot, JSON_UNESCAPED_UNICODE),
                    $model, $baseSalaryRate, $scheduledDays, $workedDays, $paidLeaveDays, $holidayDays, $unpaidLeaveDays,
                    $absentDays, $payableDays, $workedMinutes, $lateMinutes, $earlyMinutes, $otMinutes,
                    $basePayAmount, $attendanceAdjAmount, $overtimeAmount, $bonusAmount, $totalPenalty,
                    $grossAmount, $netAmount,
                ]);
                $detailId = (int)$pdo->lastInsertId();

                // Insert itemized payroll_line_items
                $itemStmt = $pdo->prepare(
                    'INSERT INTO payroll_line_items(payroll_detail_id, payroll_id, company_id, employee_id, item_type, description, quantity, unit_rate, amount, source_type, source_id)
                     VALUES(?,?,?,?,?,?,?,?,?,?,?)'
                );
                $itemStmt->execute([
                    $detailId, $payrollId, $companyId, $eid, 'base_pay',
                    $model === 'monthly_fixed_adjusted' ? 'Lương cố định tháng' : 'Lương cơ bản theo ngày công',
                    $model === 'monthly_fixed_adjusted' ? 1 : $payableDays,
                    $baseSalaryRate,
                    $basePayAmount,
                    'policy', (int)$policy['id'],
                ]);
                if ($attendanceAdjAmount != 0.0) {
                    $itemStmt->execute([
                        $detailId, $payrollId, $companyId, $eid, 'attendance',
                        "Khấu trừ ngày vắng/không công ({$absentDays} ngày)",
                        $absentDays, round($attendanceAdjAmount / max(1, $absentDays), 2), $attendanceAdjAmount,
                        'attendance', null,
                    ]);
                }
                if ($overtimeAmount > 0) {
                    $itemStmt->execute([
                        $detailId, $payrollId, $companyId, $eid, 'overtime',
                        "Lương tăng ca (" . round($otMinutes / 60, 2) . " giờ x {$policy['overtime_multiplier']})",
                        round($otMinutes / 60, 2), round($hourlyRate * (float)$policy['overtime_multiplier'], 2), $overtimeAmount,
                        'overtime', null,
                    ]);
                }
                foreach ($bonusRows as $br) {
                    $itemStmt->execute([
                        $detailId, $payrollId, $companyId, $eid, 'bonus',
                        'Thưởng: ' . $br['title'], 1, (float)$br['amount'], (float)$br['amount'],
                        'bonus', (int)$br['id'],
                    ]);
                }
                if ($latePenalty > 0) {
                    $itemStmt->execute([
                        $detailId, $payrollId, $companyId, $eid, 'penalty',
                        "Phạt đi muộn ({$lateMinutes} phút / {$lateCount} lần)",
                        $policy['late_penalty_mode'] === 'per_minute' ? $lateMinutes : $lateCount,
                        (float)$policy['late_penalty_amount'], -$latePenalty,
                        'attendance', null,
                    ]);
                }
                if ($earlyPenalty > 0) {
                    $itemStmt->execute([
                        $detailId, $payrollId, $companyId, $eid, 'penalty',
                        "Phạt về sớm ({$earlyMinutes} phút / {$earlyCount} lần)",
                        $policy['early_leave_penalty_mode'] === 'per_minute' ? $earlyMinutes : $earlyCount,
                        (float)$policy['early_leave_penalty_amount'], -$earlyPenalty,
                        'attendance', null,
                    ]);
                }
                foreach ($penaltyRows as $pr) {
                    $itemStmt->execute([
                        $detailId, $payrollId, $companyId, $eid, 'penalty',
                        'Khấu trừ/Phạt: ' . $pr['title'], 1, (float)$pr['amount'], -(float)$pr['amount'],
                        'penalty', (int)$pr['id'],
                    ]);
                }

                $totalGross += $grossAmount;
                $totalNet += $netAmount;
            }

            $pdo->prepare('UPDATE payrolls SET total_employees = ?, total_gross = ?, total_net = ? WHERE company_id = ? AND id = ?')
                ->execute([count($employees), $totalGross, $totalNet, $companyId, $payrollId]);

            AuditService::log($companyId, $actorId, 'generate_payroll', 'payroll', $payrollId, [], [
                'branch_id' => $branchId, 'month' => $month, 'year' => $year,
                'total_employees' => count($employees), 'total_net' => $totalNet,
            ]);

            return $payrollId;
        });
    }

    private static function applyRounding(float $amount, string $rule): float
    {
        return match ($rule) {
            'nearest_1' => round($amount, 0),
            'nearest_100' => round($amount / 100) * 100,
            'nearest_1000' => round($amount / 1000) * 1000,
            default => round($amount, 2),
        };
    }
}
