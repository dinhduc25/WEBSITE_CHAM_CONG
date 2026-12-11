<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Csrf;
use App\Models\Company;
use App\Services\AuditService;

final class CompanyController extends Controller
{
    public function index(): void
    {
        Auth::requireRoles(['super_admin']);
        $companies = (new Company())->all();
        $this->view('companies/index', compact('companies'));
    }

    public function store(): void
    {
        Auth::requireRoles(['super_admin']);
        Csrf::verify();

        $name = $this->postString('name');
        $code = strtoupper($this->postString('code'));
        if ($name === '' || !preg_match('/^[A-Z0-9_-]{2,30}$/', $code)) {
            $this->flash('error', 'Tên công ty hoặc mã công ty không hợp lệ (mã chỉ gồm A-Z, 0-9, _ hoặc -).');
            $this->redirect('/companies');
        }

        try {
            $id = (new Company())->create([
                'name' => $name,
                'code' => $code,
                'tax_code' => $this->postString('tax_code'),
                'email' => $this->postString('email'),
                'phone' => $this->postString('phone'),
                'address' => $this->postString('address'),
                'timezone' => $this->postString('timezone', 'Asia/Ho_Chi_Minh'),
                'currency' => $this->postString('currency', 'VND'),
            ]);
            AuditService::log(null, Auth::id(), 'create', 'company', $id, [], ['name' => $name, 'code' => $code]);
            $this->flash('success', 'Đã tạo công ty tenant mới cùng gói dịch vụ mặc định.');
        } catch (\Throwable $e) {
            $this->flash('error', 'Không thể tạo công ty (mã công ty có thể đã tồn tại).');
        }
        $this->redirect('/companies');
    }

    public function toggleStatus(): void
    {
        Auth::requireRoles(['super_admin']);
        Csrf::verify();
        $id = $this->postInt('company_id', 0) ?? 0;
        $status = $this->postString('status') === 'suspended' ? 'suspended' : 'active';
        $model = new Company();
        $before = $model->find($id);
        if (!$before) {
            $this->flash('error', 'Không tìm thấy công ty.');
            $this->redirect('/companies');
        }
        $model->setStatus($id, $status);
        AuditService::log($id, Auth::id(), 'status_change', 'company', $id, ['status' => $before['status']], ['status' => $status]);
        $this->flash('success', 'Đã cập nhật trạng thái công ty.');
        $this->redirect('/companies');
    }

    public function settings(): void
    {
        $companyId = Auth::requireTenant();
        Auth::requirePermission('company.profile.manage');
        $company = (new Company())->find($companyId);
        $this->view('companies/settings', compact('company'));
    }

    public function updateSettings(): void
    {
        $companyId = Auth::requireTenant();
        Auth::requirePermission('company.profile.manage');
        Csrf::verify();

        $name = $this->postString('name');
        if ($name === '') {
            $this->flash('error', 'Tên công ty không được để trống.');
            $this->redirect('/company/settings');
        }

        $model = new Company();
        $before = $model->find($companyId) ?: [];
        $data = [
            'name' => $name,
            'tax_code' => $this->postString('tax_code'),
            'email' => $this->postString('email'),
            'phone' => $this->postString('phone'),
            'address' => $this->postString('address'),
            'timezone' => $this->postString('timezone', 'Asia/Ho_Chi_Minh'),
            'currency' => $this->postString('currency', 'VND'),
        ];
        $model->updateProfile($companyId, $data);
        AuditService::log($companyId, Auth::id(), 'update', 'company', $companyId, $before, $data);
        Auth::refresh();
        $this->flash('success', 'Đã cập nhật thông tin công ty.');
        $this->redirect('/company/settings');
    }
}
