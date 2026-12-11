<?php
declare(strict_types=1);
namespace App\Core;

use PDO;

final class Auth
{
    public static function user(): ?array
    {
        return $_SESSION['user'] ?? null;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function id(): ?int
    {
        return isset($_SESSION['user']['id']) ? (int)$_SESSION['user']['id'] : null;
    }

    public static function companyId(): ?int
    {
        return isset($_SESSION['user']['company_id']) && $_SESSION['user']['company_id'] !== null
            ? (int)$_SESSION['user']['company_id']
            : null;
    }

    public static function employeeId(): ?int
    {
        return isset($_SESSION['user']['employee_id']) && $_SESSION['user']['employee_id'] !== null
            ? (int)$_SESSION['user']['employee_id']
            : null;
    }

    public static function branchId(): ?int
    {
        return isset($_SESSION['user']['branch_id']) && $_SESSION['user']['branch_id'] !== null
            ? (int)$_SESSION['user']['branch_id']
            : null;
    }

    public static function role(): ?string
    {
        return $_SESSION['user']['role'] ?? null;
    }

    /** @return list<string> */
    public static function roles(): array
    {
        return $_SESSION['user']['roles'] ?? [];
    }

    /** @return list<string> */
    public static function permissions(): array
    {
        return $_SESSION['user']['permissions'] ?? [];
    }

    public static function hasRole(string $role): bool
    {
        return self::role() === $role || in_array($role, self::roles(), true);
    }

    public static function isSuperAdmin(): bool
    {
        return self::hasRole('super_admin');
    }

    public static function isCompanyAdmin(): bool
    {
        return self::hasRole('company_admin');
    }

    public static function isHr(): bool
    {
        return self::hasRole('hr');
    }

    public static function isEmployee(): bool
    {
        if (self::isSuperAdmin() || self::isCompanyAdmin()) {
            return false;
        }
        return self::hasRole('employee') || self::employeeId() !== null;
    }

    public static function hasPermission(string $permission): bool
    {
        if (!self::check()) {
            return false;
        }
        if (self::isSuperAdmin()) {
            return str_starts_with($permission, 'platform.');
        }
        if (self::isCompanyAdmin()) {
            // Admin chỉ quản trị hệ thống & quản lý nhân sự/chấm công, không tự chấm công cá nhân và không dùng nhật ký audit
            if (str_starts_with($permission, 'platform.') || str_starts_with($permission, 'self.') || $permission === 'audit.view') {
                return false;
            }
            return true;
        }
        return in_array($permission, self::permissions(), true);
    }

    public static function hasAnyPermission(array $permissions): bool
    {
        foreach ($permissions as $perm) {
            if (self::hasPermission($perm)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Returns null when all company branches are allowed, or list of allowed branch IDs.
     * @return list<int>|null
     */
    public static function allowedBranchIds(): ?array
    {
        if (!self::check() || self::isSuperAdmin() || self::isCompanyAdmin()) {
            return null;
        }
        $mode = $_SESSION['user']['branch_scope_mode'] ?? 'all';
        if ($mode !== 'selected') {
            return null;
        }
        return $_SESSION['user']['allowed_branch_ids'] ?? [];
    }

    public static function canAccessBranch(int $branchId): bool
    {
        $allowed = self::allowedBranchIds();
        if ($allowed === null) {
            return true;
        }
        return in_array($branchId, $allowed, true);
    }

    public static function login(array $userRow): void
    {
        session_regenerate_id(true);
        self::hydrateSession((int)$userRow['id']);
    }

    public static function refresh(): void
    {
        $uid = self::id();
        if ($uid) {
            self::hydrateSession($uid);
        }
    }

    private static function hydrateSession(int $userId): void
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'SELECT u.*, e.id AS employee_id, e.branch_id AS employee_branch_id, e.employee_code, e.status AS employee_status,
                    c.name AS company_name, c.code AS company_code, c.status AS company_status
             FROM users u
             LEFT JOIN employees e ON e.user_id = u.id
             LEFT JOIN companies c ON c.id = u.company_id
             WHERE u.id = ? LIMIT 1'
        );
        $stmt->execute([$userId]);
        $u = $stmt->fetch();
        if (!$u || $u['status'] !== 'active') {
            unset($_SESSION['user']);
            return;
        }

        // Load roles
        $roleStmt = $pdo->prepare(
            'SELECT r.code FROM user_roles ur JOIN roles r ON r.id = ur.role_id WHERE ur.user_id = ?'
        );
        $roleStmt->execute([$userId]);
        $roles = $roleStmt->fetchAll(PDO::FETCH_COLUMN) ?: [];
        if (!in_array($u['role'], $roles, true)) {
            $roles[] = $u['role'];
        }

        // Load permissions from role_permissions + user_permissions
        $permStmt = $pdo->prepare(
            'SELECT DISTINCT p.code
             FROM permissions p
             WHERE p.id IN (
                 SELECT rp.permission_id
                 FROM user_roles ur
                 JOIN role_permissions rp ON rp.role_id = ur.role_id
                 WHERE ur.user_id = ?
                 UNION
                 SELECT up.permission_id
                 FROM user_permissions up
                 WHERE up.user_id = ?
             )'
        );
        $permStmt->execute([$userId, $userId]);
        $permissions = $permStmt->fetchAll(PDO::FETCH_COLUMN) ?: [];

        // If employee profile exists, guarantee baseline self-service permissions
        if (!empty($u['employee_id'])) {
            foreach (['self.attendance', 'self.schedule', 'self.corrections', 'self.leaves', 'self.overtime', 'self.payslips'] as $selfPerm) {
                if (!in_array($selfPerm, $permissions, true)) {
                    $permissions[] = $selfPerm;
                }
            }
        }

        // Load branch scopes if selected
        $allowedBranchIds = [];
        if (($u['branch_scope_mode'] ?? 'all') === 'selected') {
            $bStmt = $pdo->prepare('SELECT branch_id FROM user_branch_scopes WHERE user_id = ?');
            $bStmt->execute([$userId]);
            $allowedBranchIds = array_map('intval', $bStmt->fetchAll(PDO::FETCH_COLUMN) ?: []);
        }

        $_SESSION['user'] = [
            'id' => (int)$u['id'],
            'company_id' => $u['company_id'] !== null ? (int)$u['company_id'] : null,
            'company_name' => $u['company_name'] ?? 'Platform System',
            'company_code' => $u['company_code'] ?? 'SYS',
            'company_status' => $u['company_status'] ?? 'active',
            'employee_id' => $u['employee_id'] !== null ? (int)$u['employee_id'] : null,
            'employee_code' => $u['employee_code'] ?? null,
            'branch_id' => $u['employee_branch_id'] !== null ? (int)$u['employee_branch_id'] : null,
            'name' => $u['name'],
            'email' => $u['email'],
            'role' => $u['role'],
            'roles' => $roles,
            'permissions' => $permissions,
            'branch_scope_mode' => $u['branch_scope_mode'] ?? 'all',
            'allowed_branch_ids' => $allowedBranchIds,
        ];
    }

    public static function logout(): void
    {
        unset($_SESSION['user']);
        session_regenerate_id(true);
    }

    public static function requireLogin(): void
    {
        if (!self::check()) {
            header('Location: /login');
            exit;
        }
        $user = self::user();
        if (($user['company_status'] ?? 'active') === 'suspended' && !self::isSuperAdmin()) {
            self::logout();
            $_SESSION['flash_error'] = 'Tài khoản công ty đang bị tạm ngưng. Vui lòng liên hệ quản trị nền tảng.';
            header('Location: /login');
            exit;
        }
    }

    public static function requireRoles(array $roles): void
    {
        self::requireLogin();
        foreach ($roles as $r) {
            if (self::hasRole($r)) {
                return;
            }
        }
        self::forbidden();
    }

    public static function requirePermission(string $permission): void
    {
        self::requireLogin();
        if (!self::hasPermission($permission)) {
            self::forbidden('Bạn thiếu quyền truy cập chức năng: ' . $permission);
        }
    }

    public static function requireAnyPermission(array $permissions): void
    {
        self::requireLogin();
        if (!self::hasAnyPermission($permissions)) {
            self::forbidden();
        }
    }

    public static function requireTenant(): int
    {
        self::requireLogin();
        $cid = self::companyId();
        if (!$cid || self::isSuperAdmin()) {
            self::forbidden('Chức năng này chỉ dành cho tài khoản thuộc doanh nghiệp (Tenant).');
        }
        return $cid;
    }

    public static function forbidden(string $msg = 'Bạn không có quyền thực hiện thao tác hoặc truy cập trang này.'): never
    {
        http_response_code(403);
        $title = '403 - Không có quyền truy cập';
        $message = $msg;
        require dirname(__DIR__) . '/Views/errors/http.php';
        exit;
    }
}
