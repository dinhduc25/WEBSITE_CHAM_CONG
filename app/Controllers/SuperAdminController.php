<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Database;
use App\Models\Company;
use App\Models\User;
use App\Services\AuditService;

final class SuperAdminController extends Controller
{
    public function subscriptions(): void
    {
        Auth::requireRoles(['super_admin']);
        $companyModel = new Company();
        $subscriptions = $companyModel->allSubscriptions();
        $companies = $companyModel->all();
        $this->view('super_admin/subscriptions', compact('subscriptions', 'companies'));
    }

    public function saveSubscription(): void
    {
        Auth::requireRoles(['super_admin']);
        Csrf::verify();
        $companyId = $this->postInt('company_id', 0) ?? 0;
        if ($companyId <= 0) {
            $this->flash('error', 'Vui lòng chọn công ty.');
            $this->redirect('/platform/subscriptions');
        }
        (new Company())->saveSubscription([
            'id' => $this->postInt('id'),
            'company_id' => $companyId,
            'plan_code' => $this->postString('plan_code', 'standard'),
            'plan_name' => $this->postString('plan_name', 'Standard SaaS'),
            'max_branches' => $this->postInt('max_branches', 10),
            'max_employees' => $this->postInt('max_employees', 100),
            'price_monthly' => $this->postFloat('price_monthly', 0),
            'status' => $this->postString('status', 'active'),
            'starts_at' => $this->postString('starts_at', date('Y-m-d')),
            'ends_at' => $this->postString('ends_at'),
            'notes' => $this->postString('notes'),
        ]);
        AuditService::log($companyId, Auth::id(), 'save_subscription', 'company_subscription', null, [], $_POST);
        $this->flash('success', 'Đã lưu gói dịch vụ cho công ty.');
        $this->redirect('/platform/subscriptions');
    }

    public function users(): void
    {
        Auth::requireRoles(['super_admin']);
        $companyId = $this->queryInt('company_id');
        $search = $this->queryString('q');
        $users = (new User())->allForPlatform($companyId, $search);
        $companies = (new Company())->all();
        $this->view('super_admin/users', compact('users', 'companies', 'companyId', 'search'));
    }

    public function createUser(): void
    {
        Auth::requireRoles(['super_admin']);
        Csrf::verify();
        $companyId = $this->postInt('company_id');
        $name = $this->postString('name');
        $email = $this->postString('email');
        $password = (string)($_POST['password'] ?? '');
        $role = $this->postString('role', 'company_admin');

        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8) {
            $this->flash('error', 'Thông tin tài khoản không hợp lệ (mật khẩu tối thiểu 8 ký tự).');
            $this->redirect('/platform/users');
        }
        if ($role !== 'super_admin' && !$companyId) {
            $this->flash('error', 'Tài khoản doanh nghiệp phải chọn công ty.');
            $this->redirect('/platform/users');
        }
        if ($role === 'super_admin') {
            $companyId = null;
        }

        try {
            $uid = (new User())->createUser($companyId, $name, $email, $password, $role);
            AuditService::log($companyId, Auth::id(), 'create', 'user', $uid, [], ['email' => $email, 'role' => $role]);
            $this->flash('success', 'Đã tạo tài khoản thành công.');
        } catch (\Throwable $e) {
            $this->flash('error', 'Không thể tạo tài khoản (email có thể đã tồn tại).');
        }
        $this->redirect('/platform/users');
    }

    public function toggleUserStatus(): void
    {
        Auth::requireRoles(['super_admin']);
        Csrf::verify();
        $uid = $this->postInt('user_id', 0) ?? 0;
        $status = $this->postString('status', 'active');
        if ($uid === Auth::id()) {
            $this->flash('error', 'Không thể tự khóa tài khoản của chính mình.');
            $this->redirect('/platform/users');
        }
        if (!in_array($status, ['active', 'inactive', 'locked'], true)) {
            $status = 'active';
        }
        (new User())->setStatus($uid, $status);
        AuditService::log(null, Auth::id(), 'status_change', 'user', $uid, [], ['status' => $status]);
        $this->flash('success', 'Đã cập nhật trạng thái tài khoản.');
        $this->redirect('/platform/users');
    }

    public function auditLogs(): void
    {
        Auth::requireRoles(['super_admin']);
        $companyId = $this->queryInt('company_id');
        $action = $this->queryString('action');
        $pdo = Database::connection();

        $sql = 'SELECT a.*, u.name AS actor_name, u.email AS actor_email, c.name AS company_name
                FROM audit_logs a
                LEFT JOIN users u ON u.id = a.actor_user_id
                LEFT JOIN companies c ON c.id = a.company_id
                WHERE 1=1';
        $params = [];
        if ($companyId !== null) {
            $sql .= ' AND a.company_id = ?';
            $params[] = $companyId;
        }
        if ($action !== '') {
            $sql .= ' AND a.action LIKE ?';
            $params[] = "%{$action}%";
        }
        $sql .= ' ORDER BY a.id DESC LIMIT 150';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $logs = $stmt->fetchAll();
        $companies = (new Company())->all();
        $this->view('super_admin/audit', compact('logs', 'companies', 'companyId', 'action'));
    }

    public function settings(): void
    {
        Auth::requireRoles(['super_admin']);
        $settings = Database::connection()->query('SELECT * FROM system_settings ORDER BY id ASC')->fetchAll();
        $this->view('super_admin/settings', compact('settings'));
    }

    public function saveSettings(): void
    {
        Auth::requireRoles(['super_admin']);
        Csrf::verify();
        $pdo = Database::connection();
        $stmt = $pdo->prepare('UPDATE system_settings SET setting_value = ?, updated_by = ? WHERE setting_key = ?');
        foreach ($_POST['settings'] ?? [] as $key => $val) {
            $stmt->execute([trim((string)$val), Auth::id(), (string)$key]);
        }
        AuditService::log(null, Auth::id(), 'update', 'system_settings', null, [], $_POST['settings'] ?? []);
        $this->flash('success', 'Đã lưu cấu hình nền tảng.');
        $this->redirect('/platform/settings');
    }
}
