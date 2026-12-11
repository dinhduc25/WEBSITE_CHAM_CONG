<?php
declare(strict_types=1);
namespace App\Models;

use App\Core\Model;

final class WorkSchedule extends Model
{
    public function listForCompany(int $companyId, string $fromDate, string $toDate, ?int $branchId = null, ?int $employeeId = null, bool $respectBranchScope = true): array
    {
        $sql = 'SELECT ws.*, e.employee_code, e.full_name, b.name AS branch_name,
                       s.name AS shift_name, s.start_time, s.end_time, s.crosses_midnight
                FROM work_schedules ws
                JOIN employees e ON e.company_id = ws.company_id AND e.id = ws.employee_id
                JOIN branches b ON b.company_id = ws.company_id AND b.id = ws.branch_id
                JOIN shifts s ON s.company_id = ws.company_id AND s.id = ws.shift_id
                WHERE ws.company_id = ? AND ws.work_date BETWEEN ? AND ?';
        $params = [$companyId, $fromDate, $toDate];

        if ($respectBranchScope) {
            [$scopeSql, $scopeParams] = $this->branchScopeSql('ws', 'branch_id');
            $sql .= $scopeSql;
            $params = array_merge($params, $scopeParams);
        }
        if ($branchId !== null) {
            $sql .= ' AND ws.branch_id = ?';
            $params[] = $branchId;
        }
        if ($employeeId !== null) {
            $sql .= ' AND ws.employee_id = ?';
            $params[] = $employeeId;
        }
        $sql .= ' ORDER BY ws.work_date ASC, ws.scheduled_start ASC, e.full_name ASC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function findForCompany(int $companyId, int $scheduleId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT ws.*, s.name AS shift_name, s.start_time, s.end_time, s.break_minutes, s.late_grace_minutes, s.early_leave_grace_minutes
             FROM work_schedules ws
             JOIN shifts s ON s.company_id = ws.company_id AND s.id = ws.shift_id
             WHERE ws.company_id = ? AND ws.id = ? LIMIT 1'
        );
        $stmt->execute([$companyId, $scheduleId]);
        return $stmt->fetch() ?: null;
    }

    public function assignRange(int $companyId, array $employeeIds, int $shiftId, string $startDate, string $endDate, array $weekdays, int $actorId): int
    {
        $shift = (new Shift())->findForCompany($companyId, $shiftId);
        if (!$shift) {
            throw new \RuntimeException('Không tìm thấy ca làm việc.');
        }

        $empStmt = $this->db->prepare('SELECT id, branch_id FROM employees WHERE company_id = ? AND id = ? AND status = "active" LIMIT 1');
        $insStmt = $this->db->prepare(
            'INSERT INTO work_schedules(company_id, branch_id, employee_id, shift_id, work_date, scheduled_start, scheduled_end, status, source, created_by)
             VALUES(?,?,?,?,?,?,?,"scheduled","manual",?)
             ON DUPLICATE KEY UPDATE
               scheduled_start = VALUES(scheduled_start),
               scheduled_end = VALUES(scheduled_end),
               status = "scheduled"'
        );

        $from = new \DateTimeImmutable($startDate);
        $to = new \DateTimeImmutable($endDate);
        $created = 0;

        foreach ($employeeIds as $eid) {
            $empStmt->execute([$companyId, (int)$eid]);
            $emp = $empStmt->fetch();
            if (!$emp) {
                continue;
            }
            for ($d = $from; $d <= $to; $d = $d->modify('+1 day')) {
                $dow = (int)$d->format('N');
                if ($weekdays && !in_array($dow, $weekdays, true)) {
                    continue;
                }
                $workDate = $d->format('Y-m-d');
                $schedStart = $workDate . ' ' . $shift['start_time'];
                $endDateStr = ((int)$shift['crosses_midnight'] === 1 || $shift['end_time'] <= $shift['start_time'])
                    ? $d->modify('+1 day')->format('Y-m-d')
                    : $workDate;
                $schedEnd = $endDateStr . ' ' . $shift['end_time'];

                $insStmt->execute([
                    $companyId,
                    (int)$emp['branch_id'],
                    (int)$emp['id'],
                    $shiftId,
                    $workDate,
                    $schedStart,
                    $schedEnd,
                    $actorId,
                ]);
                $created++;
            }
        }
        return $created;
    }
}
