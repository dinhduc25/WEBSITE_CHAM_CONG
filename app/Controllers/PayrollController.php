<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Database;
use App\Models\Branch;
use App\Models\Employee;
use App\Services\AuditService;
use App\Services\NotificationService;
use App\Services\PayrollService;

final class PayrollController extends Controller
{
    public function index(): void
    {
        $companyId = Auth::requireTenant();
        Auth::requireAnyPermission(['payroll.view', 'payroll.manage']);

        $month = $this->queryInt('month', (int)date('n')) ?? (int)date('n');
        $year = $this->queryInt('year', (int)date('Y')) ?? (int)date('Y');
        $branchId = $this->queryInt('branch_id');
        $selectedPayrollId = $this->queryInt('payroll_id');

        $pdo = Database::connection();
        $pStmt = $pdo->prepare(
            'SELECT p.*, b.name AS branch_name
             FROM payrolls p
             JOIN branches b ON b.company_id = p.company_id AND b.id = p.branch_id
             WHERE p.company_id = ?
             ORDER BY p.period_year DESC, p.period_month DESC, p.branch_id ASC'
        );
        $pStmt->execute([$companyId]);
        $payrolls = $pStmt->fetchAll();

        $currentPayroll = null;
        $details = [];
        $adjustments = [];
        if ($selectedPayrollId) {
            foreach ($payrolls as $pr) {
                if ((int)$pr['id'] === $selectedPayrollId) {
                    $currentPayroll = $pr;
                    break;
                }
            }
        } elseif ($payrolls) {
            $currentPayroll = $payrolls[0];
        }

        if ($currentPayroll) {
            $dStmt = $pdo->prepare(
                'SELECT pd.*, e.employee_code, e.full_name, d.name AS department_name
                 FROM payroll_details pd
                 JOIN employees e ON e.company_id = pd.company_id AND e.id = pd.employee_id
                 LEFT JOIN departments d ON d.company_id = e.company_id AND d.id = e.department_id
                 WHERE pd.company_id = ? AND pd.payroll_id = ?
                 ORDER BY e.employee_code ASC'
            );
            $dStmt->execute([$companyId, (int)$currentPayroll['id']]);
            $details = $dStmt->fetchAll();

            $aStmt = $pdo->prepare(
                'SELECT pa.*, e.employee_code, e.full_name, u.name AS creator_name
                 FROM payroll_adjustments pa
                 JOIN employees e ON e.company_id = pa.company_id AND e.id = pa.employee_id
                 LEFT JOIN users u ON u.id = pa.created_by
                 WHERE pa.company_id = ? AND pa.payroll_id = ?
                 ORDER BY pa.id DESC'
            );
            $aStmt->execute([$companyId, (int)$currentPayroll['id']]);
            $adjustments = $aStmt->fetchAll();
        }

        $bpStmt = $pdo->prepare(
            'SELECT b.id, e.employee_code, e.full_name, "bonus" AS kind, b.title, b.amount, b.status, b.payroll_month, b.payroll_year
             FROM bonuses b
             JOIN employees e ON e.company_id = b.company_id AND e.id = b.employee_id
             WHERE b.company_id = ? AND b.payroll_month = ? AND b.payroll_year = ?
             UNION ALL
             SELECT p.id, e.employee_code, e.full_name, "penalty" AS kind, p.title, p.amount, p.status, p.payroll_month, p.payroll_year
             FROM penalties p
             JOIN employees e ON e.company_id = p.company_id AND e.id = p.employee_id
             WHERE p.company_id = ? AND p.payroll_month = ? AND p.payroll_year = ?
             ORDER BY id DESC'
        );
        $bpStmt->execute([$companyId, $month, $year, $companyId, $month, $year]);
        $bonusPenalties = $bpStmt->fetchAll();

        $branches = (new Branch())->allForCompany($companyId);
        $employees = (new Employee())->allForCompany($companyId, ['status' => 'active']);

        $this->view('payroll/index', compact(
            'payrolls', 'currentPayroll', 'details', 'adjustments', 'bonusPenalties',
            'branches', 'employees', 'month', 'year', 'branchId'
        ));
    }

    public function generate(): void
    {
        $companyId = Auth::requireTenant();
        Auth::requirePermission('payroll.manage');
        Csrf::verify();

        $branchId = $this->postInt('branch_id', 0) ?? 0;
        $month = $this->postInt('period_month', (int)date('n')) ?? (int)date('n');
        $year = $this->postInt('period_year', (int)date('Y')) ?? (int)date('Y');

        try {
            $pid = PayrollService::generateForBranch($companyId, $branchId, $month, $year, (int)Auth::id());
            $this->flash('success', "Đã tính toán và lưu bảng lương kỳ {$month}/{$year}.");
            $this->redirect('/payroll?payroll_id=' . $pid);
        } catch (\Throwable $e) {
            $this->flash('error', $e->getMessage());
            $this->redirect('/payroll');
        }
    }

    public function transition(): void
    {
        $companyId = Auth::requireTenant();
        Auth::requirePermission('payroll.manage');
        Csrf::verify();

        $payrollId = $this->postInt('payroll_id', 0) ?? 0;
        $nextStatus = $this->postString('next_status');
        $allowedTransitions = [
            'draft' => ['reviewed'],
            'reviewed' => ['draft', 'approved'],
            'approved' => ['reviewed', 'locked'],
            'locked' => ['paid'],
        ];

        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT * FROM payrolls WHERE company_id = ? AND id = ? LIMIT 1');
        $stmt->execute([$companyId, $payrollId]);
        $pr = $stmt->fetch();
        if (!$pr || !in_array($nextStatus, $allowedTransitions[$pr['status']] ?? [], true)) {
            $this->flash('error', 'Chuyển trạng thái kỳ lương không hợp lệ.');
            $this->redirect('/payroll?payroll_id=' . $payrollId);
        }

        $colMap = [
            'reviewed' => ['reviewed_by', 'reviewed_at'],
            'approved' => ['approved_by', 'approved_at'],
            'locked' => ['locked_by', 'locked_at'],
            'paid' => ['paid_by', 'paid_at'],
        ];
        if (isset($colMap[$nextStatus])) {
            [$byCol, $atCol] = $colMap[$nextStatus];
            $pdo->prepare("UPDATE payrolls SET status = ?, {$byCol} = ?, {$atCol} = NOW() WHERE company_id = ? AND id = ?")
                ->execute([$nextStatus, Auth::id(), $companyId, $payrollId]);
        } else {
            $pdo->prepare('UPDATE payrolls SET status = ? WHERE company_id = ? AND id = ?')
                ->execute([$nextStatus, $companyId, $payrollId]);
        }

        if (in_array($nextStatus, ['approved', 'locked', 'paid'], true)) {
            $empUsers = $pdo->prepare(
                'SELECT e.user_id FROM payroll_details pd
                 JOIN employees e ON e.company_id = pd.company_id AND e.id = pd.employee_id
                 WHERE pd.company_id = ? AND pd.payroll_id = ? AND e.user_id IS NOT NULL'
            );
            $empUsers->execute([$companyId, $payrollId]);
            foreach ($empUsers->fetchAll(\PDO::FETCH_COLUMN) as $uid) {
                NotificationService::notifyUser(
                    $companyId,
                    (int)$uid,
                    'payroll',
                    "Bảng lương tháng {$pr['period_month']}/{$pr['period_year']} ({$nextStatus})",
                    "Phiếu lương kỳ {$pr['period_month']}/{$pr['period_year']} của bạn đã chuyển sang trạng thái: " . strtoupper($nextStatus) . '.',
                    '/my-payslips'
                );
            }
        }

        AuditService::log($companyId, Auth::id(), 'payroll_transition', 'payroll', $payrollId, ['status' => $pr['status']], ['status' => $nextStatus]);
        $this->flash('success', 'Đã cập nhật trạng thái kỳ lương.');
        $this->redirect('/payroll?payroll_id=' . $payrollId);
    }

    public function addBonusPenalty(): void
    {
        $companyId = Auth::requireTenant();
        Auth::requirePermission('payroll.manage');
        Csrf::verify();

        $kind = $this->postString('kind', 'bonus');
        $employeeId = $this->postInt('employee_id', 0) ?? 0;
        $month = $this->postInt('payroll_month', (int)date('n')) ?? (int)date('n');
        $year = $this->postInt('payroll_year', (int)date('Y')) ?? (int)date('Y');
        $title = $this->postString('title');
        $amount = $this->postFloat('amount', 0) ?? 0;
        $note = $this->postString('note');

        $emp = (new Employee())->findForCompany($companyId, $employeeId);
        if (!$emp || $title === '' || $amount <= 0 || !in_array($kind, ['bonus', 'penalty'], true)) {
            $this->flash('error', 'Dữ liệu thưởng/phạt không hợp lệ.');
            $this->redirect('/payroll');
        }

        $table = $kind === 'bonus' ? 'bonuses' : 'penalties';
        Database::connection()->prepare(
            "INSERT INTO {$table}(company_id, branch_id, employee_id, payroll_month, payroll_year, title, amount, status, note, created_by, approved_by)
             VALUES(?,?,?,?,?,?,?,'approved',?,?,?)"
        )->execute([$companyId, (int)$emp['branch_id'], $employeeId, $month, $year, $title, $amount, $note, Auth::id(), Auth::id()]);

        AuditService::log($companyId, Auth::id(), 'add_' . $kind, $table, null, [], [
            'employee_id' => $employeeId, 'title' => $title, 'amount' => $amount, 'month' => $month, 'year' => $year,
        ]);
        $this->flash('success', 'Đã ghi nhận khoản ' . ($kind === 'bonus' ? 'thưởng' : 'phạt') . '. Hãy tính lại bảng lương nháp nếu cần.');
        $this->redirect('/payroll?month=' . $month . '&year=' . $year);
    }

    public function postLockAdjustment(): void
    {
        $companyId = Auth::requireTenant();
        Auth::requirePermission('payroll.manage');
        Csrf::verify();

        $payrollId = $this->postInt('payroll_id', 0) ?? 0;
        $detailId = $this->postInt('payroll_detail_id', 0) ?? 0;
        $type = $this->postString('adjustment_type', 'addition');
        $amount = $this->postFloat('amount', 0) ?? 0;
        $reason = $this->postString('reason');

        if (!in_array($type, ['addition', 'deduction'], true) || $amount <= 0 || $reason === '') {
            $this->flash('error', 'Thông tin điều chỉnh sau khóa lương không hợp lệ.');
            $this->redirect('/payroll?payroll_id=' . $payrollId);
        }

        $pdo = Database::connection();
        $dStmt = $pdo->prepare('SELECT * FROM payroll_details WHERE company_id = ? AND id = ? AND payroll_id = ? LIMIT 1');
        $dStmt->execute([$companyId, $detailId, $payrollId]);
        $detail = $dStmt->fetch();
        if (!$detail) {
            $this->flash('error', 'Không tìm thấy chi tiết lương nhân viên.');
            $this->redirect('/payroll?payroll_id=' . $payrollId);
        }

        Database::transaction(function () use ($pdo, $companyId, $payrollId, $detail, $type, $amount, $reason): void {
            $pdo->prepare(
                'INSERT INTO payroll_adjustments(company_id, payroll_id, payroll_detail_id, employee_id, adjustment_type, amount, reason, status, created_by, approved_by, approved_at)
                 VALUES(?,?,?,?,?,?,?,"approved",?,?,NOW())'
            )->execute([$companyId, $payrollId, (int)$detail['id'], (int)$detail['employee_id'], $type, $amount, $reason, Auth::id(), Auth::id()]);

            $delta = $type === 'addition' ? $amount : -$amount;
            $pdo->prepare('UPDATE payroll_details SET net_amount = GREATEST(0, net_amount + ?) WHERE company_id = ? AND id = ?')
                ->execute([$delta, $companyId, (int)$detail['id']]);
            $pdo->prepare('UPDATE payrolls SET total_net = (SELECT COALESCE(SUM(net_amount),0) FROM payroll_details WHERE payroll_id = ?) WHERE company_id = ? AND id = ?')
                ->execute([$payrollId, $companyId, $payrollId]);

            AuditService::log($companyId, Auth::id(), 'payroll_adjustment', 'payroll_detail', (int)$detail['id'], [], [
                'type' => $type, 'amount' => $amount, 'reason' => $reason,
            ]);
        });

        $this->flash('success', 'Đã ghi nhận điều chỉnh có kiểm soát.');
        $this->redirect('/payroll?payroll_id=' . $payrollId);
    }

    public function myPayslips(): void
    {
        $companyId = Auth::requireTenant();
        Auth::requirePermission('self.payslips');
        $employeeId = $this->requireEmployeeId();

        $stmt = Database::connection()->prepare(
            'SELECT pd.*, p.period_month, p.period_year, p.status AS payroll_status, b.name AS branch_name
             FROM payroll_details pd
             JOIN payrolls p ON p.company_id = pd.company_id AND p.id = pd.payroll_id
             JOIN branches b ON b.company_id = p.company_id AND b.id = p.branch_id
             WHERE pd.company_id = ? AND pd.employee_id = ?
             ORDER BY p.period_year DESC, p.period_month DESC'
        );
        $stmt->execute([$companyId, $employeeId]);
        $payslips = $stmt->fetchAll();

        $this->view('payroll/my_payslips', compact('payslips'));
    }

    public function payslipDetail(string $detailId): void
    {
        $companyId = Auth::requireTenant();
        $id = (int)$detailId;

        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'SELECT pd.*, p.period_month, p.period_year, p.period_start, p.period_end, p.status AS payroll_status,
                    b.name AS branch_name, e.employee_code, e.full_name, e.job_title, d.name AS department_name, c.name AS company_name
             FROM payroll_details pd
             JOIN payrolls p ON p.company_id = pd.company_id AND p.id = pd.payroll_id
             JOIN branches b ON b.company_id = p.company_id AND b.id = p.branch_id
             JOIN employees e ON e.company_id = pd.company_id AND e.id = pd.employee_id
             JOIN companies c ON c.id = pd.company_id
             LEFT JOIN departments d ON d.company_id = e.company_id AND d.id = e.department_id
             WHERE pd.company_id = ? AND pd.id = ? LIMIT 1'
        );
        $stmt->execute([$companyId, $id]);
        $detail = $stmt->fetch();
        if (!$detail) {
            http_response_code(404);
            exit('Không tìm thấy phiếu lương.');
        }

        $isOwner = Auth::employeeId() !== null && (int)$detail['employee_id'] === (int)Auth::employeeId();
        if (!$isOwner && !Auth::hasAnyPermission(['payroll.view', 'payroll.manage'])) {
            Auth::forbidden('Bạn chỉ được xem phiếu lương của chính mình.');
        }

        $itemsStmt = $pdo->prepare('SELECT * FROM payroll_line_items WHERE company_id = ? AND payroll_detail_id = ? ORDER BY id ASC');
        $itemsStmt->execute([$companyId, $id]);
        $items = $itemsStmt->fetchAll();

        $this->view('payroll/payslip', compact('detail', 'items'));
    }
}
