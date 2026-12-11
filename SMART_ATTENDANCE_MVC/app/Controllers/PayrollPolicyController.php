<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Database;
use App\Core\Validator;
use App\Models\Branch;
use App\Services\AuditService;

final class PayrollPolicyController extends Controller
{
    public function index(): void
    {
        $companyId = Auth::requireTenant();
        Auth::requirePermission('payroll.policies.manage');

        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'SELECT p.*, b.name AS branch_name, u.name AS creator_name
             FROM branch_payroll_policies p
             JOIN branches b ON b.company_id = p.company_id AND b.id = p.branch_id
             LEFT JOIN users u ON u.id = p.created_by
             WHERE p.company_id = ?
             ORDER BY p.branch_id ASC, p.is_active DESC, p.effective_from DESC'
        );
        $stmt->execute([$companyId]);
        $policies = $stmt->fetchAll();

        $branches = (new Branch())->allForCompany($companyId, false);
        $this->view('payroll/policies', compact('policies', 'branches'));
    }

    public function store(): void
    {
        $companyId = Auth::requireTenant();
        Auth::requirePermission('payroll.policies.manage');
        Csrf::verify();

        $branchId = $this->postInt('branch_id', 0) ?? 0;
        $name = $this->postString('name');
        $model = $this->postString('base_calculation_model', 'monthly_fixed_adjusted');
        $effectiveFrom = $this->postString('effective_from', date('Y-m-01'));
        $effectiveTo = $this->postString('effective_to');

        if ($branchId <= 0 || $name === '' || !in_array($model, ['monthly_fixed_adjusted', 'attendance_based'], true) || !Validator::isValidDate($effectiveFrom)) {
            $this->flash('error', 'Dữ liệu chính sách lương không hợp lệ.');
            $this->redirect('/payroll/policies');
        }

        $pdo = Database::connection();
        Database::transaction(function () use ($pdo, $companyId, $branchId, $name, $model, $effectiveFrom, $effectiveTo): void {
            if (isset($_POST['is_active'])) {
                $pdo->prepare('UPDATE branch_payroll_policies SET is_active = 0 WHERE company_id = ? AND branch_id = ?')
                    ->execute([$companyId, $branchId]);
            }
            $pdo->prepare(
                'INSERT INTO branch_payroll_policies(
                    company_id, branch_id, name, base_calculation_model, default_fixed_salary,
                    standard_workdays, standard_hours_per_day, overtime_multiplier,
                    weekend_overtime_multiplier, holiday_overtime_multiplier,
                    late_penalty_mode, late_penalty_amount, early_leave_penalty_mode, early_leave_penalty_amount,
                    absence_deduction_mode, absence_deduction_amount, rounding_rule, effective_from, effective_to, is_active, created_by
                 ) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)'
            )->execute([
                $companyId,
                $branchId,
                $name,
                $model,
                $this->postFloat('default_fixed_salary', 0),
                max(1, (float)$this->postFloat('standard_workdays', 26)),
                max(1, (float)$this->postFloat('standard_hours_per_day', 8)),
                max(1, (float)$this->postFloat('overtime_multiplier', 1.5)),
                max(1, (float)$this->postFloat('weekend_overtime_multiplier', 2.0)),
                max(1, (float)$this->postFloat('holiday_overtime_multiplier', 3.0)),
                $this->postString('late_penalty_mode', 'per_minute'),
                $this->postFloat('late_penalty_amount', 0),
                $this->postString('early_leave_penalty_mode', 'per_minute'),
                $this->postFloat('early_leave_penalty_amount', 0),
                $this->postString('absence_deduction_mode', 'prorated_day'),
                $this->postFloat('absence_deduction_amount', 0),
                $this->postString('rounding_rule', 'nearest_1000'),
                $effectiveFrom,
                $effectiveTo !== '' && Validator::isValidDate($effectiveTo) ? $effectiveTo : null,
                isset($_POST['is_active']) ? 1 : 0,
                Auth::id(),
            ]);
        });

        AuditService::log($companyId, Auth::id(), 'create', 'branch_payroll_policy', null, [], [
            'branch_id' => $branchId, 'name' => $name, 'model' => $model,
        ]);
        $this->flash('success', 'Đã lưu chính sách lương cho cơ sở.');
        $this->redirect('/payroll/policies');
    }
}
