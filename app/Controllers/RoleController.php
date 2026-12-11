<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Database;
use App\Models\Branch;
use App\Models\Role;
use App\Services\AuditService;
use App\Services\NotificationService;

final class RoleController extends Controller
{
    public function index(): void
    {
        $companyId = Auth::requireTenant();
        Auth::requirePermission('roles.assign');
        $model = new Role();
        $users = $model->userAccessMatrix($companyId);
        $permissions = $model->assignablePermissions();
        $branches = (new Branch())->allForCompany($companyId, false);
        $this->view('roles/index', compact('users', 'permissions', 'branches'));
    }

    public function updateUserAccess(): void
    {
        $companyId = Auth::requireTenant();
        Auth::requirePermission('roles.assign');
        Csrf::verify();

        $targetUserId = $this->postInt('user_id', 0) ?? 0;
        $grantHr = isset($_POST['grant_hr_role']);
        $permissionIds = array_map('intval', $_POST['permission_ids'] ?? []);
        $branchScopeMode = $this->postString('branch_scope_mode', 'all');
        $branchIds = array_map('intval', $_POST['branch_ids'] ?? []);

        try {
            Database::transaction(function () use ($companyId, $targetUserId, $grantHr, $permissionIds, $branchScopeMode, $branchIds): void {
                (new Role())->saveUserHrAccess(
                    $companyId,
                    $targetUserId,
                    $grantHr,
                    $permissionIds,
                    $branchScopeMode,
                    $branchIds,
                    (int)Auth::id()
                );
            });
            AuditService::log($companyId, Auth::id(), 'assign_hr_permissions', 'user', $targetUserId, [], [
                'grant_hr' => $grantHr,
                'permission_ids' => $permissionIds,
                'branch_scope_mode' => $branchScopeMode,
                'branch_ids' => $branchIds,
            ]);
            NotificationService::notifyUser(
                $companyId,
                $targetUserId,
                'rbac',
                'Quyền truy cập đã được cập nhật',
                $grantHr
                    ? 'Tài khoản của bạn được cấp quyền HR (vẫn giữ đầy đủ chức năng nhân viên).'
                    : 'Quyền HR của tài khoản bạn đã được gỡ bỏ.',
                '/'
            );
            $this->flash('success', 'Đã cập nhật vai trò HR và phân quyền chi tiết.');
        } catch (\Throwable $e) {
            $this->flash('error', $e->getMessage());
        }
        $this->redirect('/roles');
    }
}
