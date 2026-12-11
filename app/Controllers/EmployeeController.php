<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Database;
use App\Models\Branch;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Position;
use App\Models\User;
use App\Services\AuditService;
use App\Services\NotificationService;

final class EmployeeController extends Controller
{
    private function formatActorRoleLabel(string $role): string
    {
        return match ($role) {
            'company_admin' => 'Admin',
            'hr' => 'HR',
            'super_admin' => 'Super Admin',
            default => 'Quản lý',
        };
    }

    public function index(): void
    {
        $companyId = Auth::requireTenant();
        Auth::requirePermission('employees.view');

        $filters = [
            'search' => $this->queryString('q'),
            'branch_id' => $this->queryInt('branch_id'),
            'department_id' => $this->queryInt('department_id'),
            'status' => $this->queryString('status'),
        ];
        $empModel = new Employee();
        $employees = $empModel->allForCompany($companyId, $filters);
        foreach ($employees as &$emp) {
            $emp['account_creator'] = !empty($emp['user_id'])
                ? $empModel->findAccountCreator($companyId, (int)$emp['user_id'])
                : null;
        }
        unset($emp);
        $branches = (new Branch())->allForCompany($companyId);
        $departments = (new Department())->allForCompany($companyId);
        $positions = (new Position())->allForCompany($companyId);

        $this->view('employees/index', compact('employees', 'branches', 'departments', 'positions', 'filters'));
    }

    public function store(): void
    {
        $companyId = Auth::requireTenant();
        Auth::requirePermission('employees.manage');
        Csrf::verify();

        $code = strtoupper($this->postString('employee_code'));
        $fullName = $this->postString('full_name');
        $branchId = $this->postInt('branch_id', 0) ?? 0;
        $email = $this->postString('email');
        $password = (string)($_POST['password'] ?? '');

        if ($code === '' || $fullName === '' || $branchId <= 0) {
            $this->flash('error', 'Mã nhân viên, họ tên và cơ sở là bắt buộc.');
            $this->redirect('/employees');
        }
        if (!Auth::canAccessBranch($branchId)) {
            Auth::forbidden('Bạn không có quyền tạo nhân viên ở cơ sở này.');
        }

        $empModel = new Employee();
        $existingByCode = $empModel->findByCode($companyId, $code);
        if ($existingByCode) {
            $this->flash('error', "Trùng mã nhân viên: Mã {$code} đã tồn tại cho nhân viên {$existingByCode['full_name']}.");
            $this->redirect('/employees');
        }

        if ($email === '' && $password !== '') {
            $this->flash('error', 'Vui lòng nhập Email đăng nhập nếu bạn muốn khởi tạo mật khẩu cho nhân viên.');
            $this->redirect('/employees');
        }
        if ($email !== '' && (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8)) {
            $this->flash('error', 'Nếu cấp tài khoản đăng nhập, email phải hợp lệ và mật khẩu tối thiểu 8 ký tự.');
            $this->redirect('/employees');
        }
        if ($email !== '') {
            $existingUser = (new User())->findByEmail($email);
            if ($existingUser) {
                $creatorNote = '';
                if ((int)($existingUser['company_id'] ?? 0) === $companyId) {
                    $creator = $empModel->findAccountCreator($companyId, (int)$existingUser['id']);
                    if ($creator) {
                        $creatorNote = ' (đã được ' . $this->formatActorRoleLabel($creator['actor_role']) . ' ' . $creator['actor_name'] . ' tạo trước đó)';
                    }
                }
                $this->flash('error', "Trùng tài khoản: Email {$email} đã tồn tại trong hệ thống{$creatorNote}. Không thể tạo trùng!");
                $this->redirect('/employees');
            }
        }

        try {
            $empId = Database::transaction(function () use ($empModel, $companyId, $code, $fullName, $branchId, $email, $password): int {
                return $empModel->createWithUser($companyId, [
                    'employee_code' => $code,
                    'full_name' => $fullName,
                    'branch_id' => $branchId,
                    'department_id' => $this->postInt('department_id'),
                    'position_id' => $this->postInt('position_id'),
                    'manager_id' => $this->postInt('manager_id'),
                    'email' => $email,
                    'password' => $password,
                    'phone' => $this->postString('phone'),
                    'personal_email' => $this->postString('personal_email'),
                    'date_of_birth' => $this->postString('date_of_birth'),
                    'gender' => $this->postString('gender'),
                    'address' => $this->postString('address'),
                    'job_title' => $this->postString('job_title'),
                    'employment_type' => $this->postString('employment_type', 'full_time'),
                    'hire_date' => $this->postString('hire_date', date('Y-m-d')),
                    'salary_mode' => $this->postString('salary_mode', 'monthly'),
                    'base_salary' => $this->postFloat('base_salary', 0),
                    'daily_rate' => $this->postFloat('daily_rate', 0),
                    'hourly_rate' => $this->postFloat('hourly_rate', 0),
                    'bank_name' => $this->postString('bank_name'),
                    'bank_account' => $this->postString('bank_account'),
                    'status' => 'active',
                ], (int)Auth::id());
            });
            AuditService::log($companyId, Auth::id(), 'create', 'employee', $empId, [], ['employee_code' => $code, 'full_name' => $fullName]);

            if ($email !== '') {
                $createdEmp = $empModel->findForCompany($companyId, $empId);
                $newUid = (int)($createdEmp['user_id'] ?? 0);
                $actorRoleLabel = $this->formatActorRoleLabel((string)(Auth::role() ?? ''));
                $actorName = Auth::user()['name'] ?? 'Quản trị';
                if ($newUid > 0) {
                    AuditService::log($companyId, Auth::id(), 'create_account', 'user', $newUid, [], [
                        'email' => $email,
                        'employee_id' => $empId,
                        'employee_code' => $code,
                    ]);
                    NotificationService::notifyUser(
                        $companyId,
                        $newUid,
                        'account',
                        'Tài khoản đăng nhập đã được cấp',
                        "{$actorRoleLabel} {$actorName} đã tạo tài khoản ({$email}) cho bạn. Bạn có thể đăng nhập để chấm công và theo dõi lịch làm việc.",
                        '/'
                    );
                }
                NotificationService::notifyAdminsAndHrs(
                    $companyId,
                    'account',
                    'Đã tạo tài khoản cho nhân viên mới',
                    "{$actorRoleLabel} {$actorName} vừa tạo tài khoản đăng nhập ({$email}) cho nhân viên {$code} - {$fullName}.",
                    '/employees/' . $empId,
                    Auth::id()
                );
                $this->flash('success', "Đã tạo hồ sơ nhân viên {$code} và cấp TK/MK ({$email}). Thông báo đã được gửi đến Admin/HR.");
            } else {
                $this->flash('success', 'Đã tạo hồ sơ nhân viên mới (chưa cấp tài khoản đăng nhập).');
            }
        } catch (\Throwable $e) {
            $this->flash('error', 'Không thể tạo nhân viên: ' . $e->getMessage());
        }
        $this->redirect('/employees');
    }

    public function createAccount(string $id): void
    {
        $companyId = Auth::requireTenant();
        Auth::requirePermission('employees.manage');
        Csrf::verify();
        $employeeId = (int)$id;

        $empModel = new Employee();
        $employee = $empModel->findForCompany($companyId, $employeeId);
        if (!$employee) {
            $this->flash('error', 'Không tìm thấy nhân viên.');
            $this->redirect('/employees');
        }
        if (!Auth::canAccessBranch((int)$employee['branch_id'])) {
            Auth::forbidden('Bạn không có quyền cấp tài khoản cho nhân viên thuộc cơ sở khác.');
        }

        if (!empty($employee['user_id'])) {
            $creator = $empModel->findAccountCreator($companyId, (int)$employee['user_id']);
            $creatorText = $creator
                ? (' bởi ' . $this->formatActorRoleLabel($creator['actor_role']) . ' ' . $creator['actor_name'])
                : '';
            $this->flash('error', "Trùng tài khoản: Nhân viên {$employee['full_name']} đã được tạo tài khoản ({$employee['email']}){$creatorText}. Không thể tạo lại!");
            $this->redirect('/employees/' . $employeeId);
        }

        $email = $this->postString('email');
        $password = (string)($_POST['password'] ?? '');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8) {
            $this->flash('error', 'Email đăng nhập phải hợp lệ và mật khẩu tối thiểu 8 ký tự.');
            $this->redirect('/employees/' . $employeeId);
        }

        $userModel = new User();
        $existingUser = $userModel->findByEmail($email);
        if ($existingUser) {
            $creator = ((int)($existingUser['company_id'] ?? 0) === $companyId)
                ? $empModel->findAccountCreator($companyId, (int)$existingUser['id'])
                : null;
            $creatorText = $creator
                ? (' (đã được ' . $this->formatActorRoleLabel($creator['actor_role']) . ' ' . $creator['actor_name'] . ' tạo trước đó)')
                : '';
            $this->flash('error', "Trùng tài khoản: Email {$email} đã tồn tại trong hệ thống{$creatorText}. Không thể tạo trùng!");
            $this->redirect('/employees/' . $employeeId);
        }

        try {
            $newUid = Database::transaction(function () use ($userModel, $empModel, $companyId, $employeeId, $employee, $email, $password): int {
                $uid = $userModel->createUser($companyId, $employee['full_name'], $email, $password, 'employee');
                $empModel->attachUser($companyId, $employeeId, $uid);
                return $uid;
            });

            $actorRoleLabel = $this->formatActorRoleLabel((string)(Auth::role() ?? ''));
            $actorName = Auth::user()['name'] ?? 'Quản trị';

            AuditService::log($companyId, Auth::id(), 'create_account', 'user', $newUid, [], [
                'email' => $email,
                'employee_id' => $employeeId,
                'employee_code' => $employee['employee_code'],
            ]);
            NotificationService::notifyUser(
                $companyId,
                $newUid,
                'account',
                'Tài khoản đăng nhập đã được cấp',
                "{$actorRoleLabel} {$actorName} đã tạo tài khoản ({$email}) cho bạn.",
                '/'
            );
            NotificationService::notifyAdminsAndHrs(
                $companyId,
                'account',
                'Đã cấp tài khoản cho nhân viên',
                "{$actorRoleLabel} {$actorName} vừa tạo tài khoản ({$email}) cho nhân viên {$employee['employee_code']} - {$employee['full_name']}.",
                '/employees/' . $employeeId,
                Auth::id()
            );

            $this->flash('success', "Đã cấp tài khoản ({$email}) cho nhân viên {$employee['full_name']} và gửi thông báo tới Admin/HR.");
        } catch (\Throwable $e) {
            $this->flash('error', 'Không thể tạo tài khoản: ' . $e->getMessage());
        }

        $this->redirect('/employees/' . $employeeId);
    }

    public function show(string $id): void
    {
        $companyId = Auth::requireTenant();
        Auth::requirePermission('employees.view');
        $employeeId = (int)$id;

        $empModel = new Employee();
        $employee = $empModel->findForCompany($companyId, $employeeId);
        if (!$employee) {
            http_response_code(404);
            $this->flash('error', 'Không tìm thấy nhân viên.');
            $this->redirect('/employees');
        }
        if (!Auth::canAccessBranch((int)$employee['branch_id'])) {
            Auth::forbidden('Bạn không có quyền xem nhân viên thuộc cơ sở khác.');
        }

        $tab = $this->queryString('tab', 'profile');
        $pdo = Database::connection();

        $histories = $empModel->histories($companyId, $employeeId);
        $branchHistories = $empModel->branchHistories($companyId, $employeeId);

        $schedStmt = $pdo->prepare(
            'SELECT ws.*, s.name AS shift_name, s.start_time, s.end_time
             FROM work_schedules ws
             JOIN shifts s ON s.company_id = ws.company_id AND s.id = ws.shift_id
             WHERE ws.company_id = ? AND ws.employee_id = ?
             ORDER BY ws.work_date DESC LIMIT 30'
        );
        $schedStmt->execute([$companyId, $employeeId]);
        $schedules = $schedStmt->fetchAll();

        $attStmt = $pdo->prepare(
            'SELECT * FROM attendances WHERE company_id = ? AND employee_id = ? ORDER BY work_date DESC LIMIT 30'
        );
        $attStmt->execute([$companyId, $employeeId]);
        $attendances = $attStmt->fetchAll();

        $lbStmt = $pdo->prepare(
            'SELECT lb.*, lt.name AS leave_type_name, lt.is_paid
             FROM leave_balances lb
             JOIN leave_types lt ON lt.company_id = lb.company_id AND lt.id = lb.leave_type_id
             WHERE lb.company_id = ? AND lb.employee_id = ? AND lb.balance_year = ?'
        );
        $lbStmt->execute([$companyId, $employeeId, (int)date('Y')]);
        $leaveBalances = $lbStmt->fetchAll();

        $lrStmt = $pdo->prepare(
            'SELECT lr.*, lt.name AS leave_type_name
             FROM leave_requests lr
             JOIN leave_types lt ON lt.company_id = lr.company_id AND lt.id = lr.leave_type_id
             WHERE lr.company_id = ? AND lr.employee_id = ?
             ORDER BY lr.id DESC LIMIT 20'
        );
        $lrStmt->execute([$companyId, $employeeId]);
        $leaveRequests = $lrStmt->fetchAll();

        $payStmt = $pdo->prepare(
            'SELECT pd.*, p.period_month, p.period_year, p.status AS payroll_status
             FROM payroll_details pd
             JOIN payrolls p ON p.company_id = pd.company_id AND p.id = pd.payroll_id
             WHERE pd.company_id = ? AND pd.employee_id = ?
             ORDER BY p.period_year DESC, p.period_month DESC LIMIT 12'
        );
        $payStmt->execute([$companyId, $employeeId]);
        $payslips = $payStmt->fetchAll();

        $branches = (new Branch())->allForCompany($companyId);
        $departments = (new Department())->allForCompany($companyId);
        $positions = (new Position())->allForCompany($companyId);
        $managers = $empModel->allForCompany($companyId, ['status' => 'active'], false);
        $accountCreator = !empty($employee['user_id'])
            ? $empModel->findAccountCreator($companyId, (int)$employee['user_id'])
            : null;

        $this->view('employees/show', compact(
            'employee', 'tab', 'histories', 'branchHistories', 'schedules', 'attendances',
            'leaveBalances', 'leaveRequests', 'payslips', 'branches', 'departments', 'positions', 'managers', 'accountCreator'
        ));
    }

    public function update(string $id): void
    {
        $companyId = Auth::requireTenant();
        Auth::requirePermission('employees.manage');
        Csrf::verify();
        $employeeId = (int)$id;

        $empModel = new Employee();
        $before = $empModel->findForCompany($companyId, $employeeId);
        if (!$before) {
            $this->flash('error', 'Không tìm thấy nhân viên.');
            $this->redirect('/employees');
        }
        $branchId = $this->postInt('branch_id', (int)$before['branch_id']) ?? (int)$before['branch_id'];
        if (!Auth::canAccessBranch((int)$before['branch_id']) || !Auth::canAccessBranch($branchId)) {
            Auth::forbidden();
        }

        $data = [
            'branch_id' => $branchId,
            'department_id' => $this->postInt('department_id'),
            'position_id' => $this->postInt('position_id'),
            'manager_id' => $this->postInt('manager_id'),
            'full_name' => $this->postString('full_name', $before['full_name']),
            'phone' => $this->postString('phone'),
            'personal_email' => $this->postString('personal_email'),
            'date_of_birth' => $this->postString('date_of_birth'),
            'gender' => $this->postString('gender'),
            'address' => $this->postString('address'),
            'job_title' => $this->postString('job_title'),
            'employment_type' => $this->postString('employment_type', 'full_time'),
            'hire_date' => $this->postString('hire_date'),
            'salary_mode' => $this->postString('salary_mode', 'monthly'),
            'base_salary' => $this->postFloat('base_salary', 0),
            'daily_rate' => $this->postFloat('daily_rate', 0),
            'hourly_rate' => $this->postFloat('hourly_rate', 0),
            'bank_name' => $this->postString('bank_name'),
            'bank_account' => $this->postString('bank_account'),
            'status' => $this->postString('status', 'active'),
            'change_note' => $this->postString('change_note'),
        ];

        Database::transaction(function () use ($empModel, $companyId, $employeeId, $data): void {
            $empModel->updateProfile($companyId, $employeeId, $data, (int)Auth::id());
        });
        AuditService::log($companyId, Auth::id(), 'update', 'employee', $employeeId, $before, $data);
        $this->flash('success', 'Đã cập nhật hồ sơ & ghi nhận lịch sử công tác.');
        $this->redirect('/employees/' . $employeeId);
    }
}
