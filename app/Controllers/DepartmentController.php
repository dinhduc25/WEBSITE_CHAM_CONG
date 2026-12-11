<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Csrf;
use App\Models\Branch;
use App\Models\Department;
use App\Models\Position;
use App\Services\AuditService;

final class DepartmentController extends Controller
{
    public function index(): void
    {
        $companyId = Auth::requireTenant();
        Auth::requirePermission('departments.manage');
        $departments = (new Department())->allForCompany($companyId);
        $positions = (new Position())->allForCompany($companyId);
        $branches = (new Branch())->allForCompany($companyId, false);
        $this->view('departments/index', compact('departments', 'positions', 'branches'));
    }

    public function storeDepartment(): void
    {
        $companyId = Auth::requireTenant();
        Auth::requirePermission('departments.manage');
        Csrf::verify();

        $name = $this->postString('name');
        if ($name === '') {
            $this->flash('error', 'Tên phòng ban không được trống.');
            $this->redirect('/departments');
        }
        try {
            $id = (new Department())->create(
                $companyId,
                $this->postInt('branch_id'),
                $name,
                strtoupper($this->postString('code')),
                $this->postString('description')
            );
            AuditService::log($companyId, Auth::id(), 'create', 'department', $id, [], ['name' => $name]);
            $this->flash('success', 'Đã thêm phòng ban.');
        } catch (\Throwable $e) {
            $this->flash('error', 'Không thể tạo phòng ban (tên có thể đã tồn tại).');
        }
        $this->redirect('/departments');
    }

    public function storePosition(): void
    {
        $companyId = Auth::requireTenant();
        Auth::requirePermission('departments.manage');
        Csrf::verify();

        $name = $this->postString('name');
        if ($name === '') {
            $this->flash('error', 'Tên chức vụ không được trống.');
            $this->redirect('/departments');
        }
        try {
            $id = (new Position())->create(
                $companyId,
                $name,
                strtoupper($this->postString('code')),
                (int)$this->postInt('level_order', 5)
            );
            AuditService::log($companyId, Auth::id(), 'create', 'position', $id, [], ['name' => $name]);
            $this->flash('success', 'Đã thêm chức vụ.');
        } catch (\Throwable $e) {
            $this->flash('error', 'Không thể tạo chức vụ (tên có thể đã tồn tại).');
        }
        $this->redirect('/departments');
    }
}
