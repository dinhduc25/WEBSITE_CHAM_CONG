<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Csrf;
use App\Models\Branch;
use App\Services\AuditService;

final class BranchController extends Controller
{
    public function index(): void
    {
        $companyId = Auth::requireTenant();
        Auth::requirePermission('branches.manage');
        $model = new Branch();
        $branches = $model->allForCompany($companyId, false);
        $locations = $model->workLocations($companyId);
        $this->view('branches/index', compact('branches', 'locations'));
    }

    public function store(): void
    {
        $companyId = Auth::requireTenant();
        Auth::requirePermission('branches.manage');
        Csrf::verify();

        $name = $this->postString('name');
        $code = strtoupper($this->postString('code'));
        if ($name === '' || !preg_match('/^[A-Z0-9_-]{2,30}$/', $code)) {
            $this->flash('error', 'Tên cơ sở hoặc mã cơ sở không hợp lệ.');
            $this->redirect('/branches');
        }

        try {
            $id = (new Branch())->create($companyId, [
                'name' => $name,
                'code' => $code,
                'address' => $this->postString('address'),
                'phone' => $this->postString('phone'),
                'timezone' => $this->postString('timezone', 'Asia/Ho_Chi_Minh'),
                'latitude' => $this->postFloat('latitude'),
                'longitude' => $this->postFloat('longitude'),
                'gps_radius_m' => $this->postInt('gps_radius_m', 50),
            ]);
            AuditService::log($companyId, Auth::id(), 'create', 'branch', $id, [], ['name' => $name, 'code' => $code]);
            $this->flash('success', 'Đã tạo cơ sở mới và cấu hình geofence.');
        } catch (\Throwable $e) {
            $this->flash('error', 'Không thể tạo cơ sở (mã cơ sở có thể bị trùng).');
        }
        $this->redirect('/branches');
    }

    public function update(): void
    {
        $companyId = Auth::requireTenant();
        Auth::requirePermission('branches.manage');
        Csrf::verify();

        $branchId = $this->postInt('branch_id', 0) ?? 0;
        $model = new Branch();
        $before = $model->findForCompany($companyId, $branchId);
        if (!$before) {
            $this->flash('error', 'Không tìm thấy cơ sở.');
            $this->redirect('/branches');
        }

        $data = [
            'name' => $this->postString('name'),
            'address' => $this->postString('address'),
            'phone' => $this->postString('phone'),
            'timezone' => $this->postString('timezone', 'Asia/Ho_Chi_Minh'),
            'latitude' => $this->postFloat('latitude'),
            'longitude' => $this->postFloat('longitude'),
            'gps_radius_m' => max(10, (int)$this->postInt('gps_radius_m', 50)),
            'status' => $this->postString('status', 'active') === 'inactive' ? 'inactive' : 'active',
            'allow_manual_checkin' => isset($_POST['allow_manual_checkin']) ? 1 : 0,
            'allow_photo_checkin' => isset($_POST['allow_photo_checkin']) ? 1 : 0,
            'allow_gps_checkin' => isset($_POST['allow_gps_checkin']) ? 1 : 0,
            'allow_unscheduled_checkin' => isset($_POST['allow_unscheduled_checkin']) ? 1 : 0,
            'max_gps_accuracy_m' => max(20, (int)$this->postInt('max_gps_accuracy_m', 150)),
            'require_checkout_photo' => isset($_POST['require_checkout_photo']) ? 1 : 0,
        ];
        $model->update($companyId, $branchId, $data, (int)Auth::id());
        AuditService::log($companyId, Auth::id(), 'update', 'branch', $branchId, $before, $data);
        $this->flash('success', 'Đã cập nhật cơ sở và chính sách chấm công.');
        $this->redirect('/branches');
    }

    public function storeWorkLocation(): void
    {
        $companyId = Auth::requireTenant();
        Auth::requirePermission('branches.manage');
        Csrf::verify();

        $branchId = $this->postInt('branch_id', 0) ?? 0;
        $name = $this->postString('name');
        $lat = $this->postFloat('latitude');
        $lng = $this->postFloat('longitude');
        if ($branchId <= 0 || $name === '' || $lat === null || $lng === null) {
            $this->flash('error', 'Vui lòng nhập đầy đủ tên địa điểm và tọa độ GPS.');
            $this->redirect('/branches');
        }
        $id = (new Branch())->createWorkLocation($companyId, [
            'branch_id' => $branchId,
            'name' => $name,
            'address' => $this->postString('address'),
            'latitude' => $lat,
            'longitude' => $lng,
            'radius_m' => max(10, (int)$this->postInt('radius_m', 50)),
            'is_primary' => isset($_POST['is_primary']) ? 1 : 0,
        ]);
        AuditService::log($companyId, Auth::id(), 'create', 'work_location', $id, [], ['branch_id' => $branchId, 'name' => $name]);
        $this->flash('success', 'Đã thêm điểm chấm công GPS.');
        $this->redirect('/branches');
    }
}
