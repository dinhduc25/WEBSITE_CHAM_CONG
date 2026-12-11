<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Validator;
use App\Models\Branch;
use App\Models\Shift;
use App\Services\AuditService;

final class ShiftController extends Controller
{
    public function index(): void
    {
        $companyId = Auth::requireTenant();
        Auth::requirePermission('shifts.manage');
        $shifts = (new Shift())->allForCompany($companyId);
        $branches = (new Branch())->allForCompany($companyId, false);
        $this->view('schedules/shifts', compact('shifts', 'branches'));
    }

    public function store(): void
    {
        $companyId = Auth::requireTenant();
        Auth::requirePermission('shifts.manage');
        Csrf::verify();

        $name = $this->postString('name');
        $start = $this->postString('start_time');
        $end = $this->postString('end_time');
        if ($name === '' || !Validator::isValidTime($start) || !Validator::isValidTime($end)) {
            $this->flash('error', 'Tên ca và giờ bắt đầu/kết thúc không hợp lệ.');
            $this->redirect('/shifts');
        }
        $start .= strlen($start) === 5 ? ':00' : '';
        $end .= strlen($end) === 5 ? ':00' : '';

        $id = (new Shift())->create($companyId, [
            'branch_id' => $this->postInt('branch_id'),
            'name' => $name,
            'code' => strtoupper($this->postString('code')),
            'start_time' => $start,
            'end_time' => $end,
            'break_minutes' => max(0, (int)$this->postInt('break_minutes', 0)),
            'late_grace_minutes' => max(0, (int)$this->postInt('late_grace_minutes', 15)),
            'early_leave_grace_minutes' => max(0, (int)$this->postInt('early_leave_grace_minutes', 10)),
            'crosses_midnight' => isset($_POST['crosses_midnight']) ? 1 : 0,
            'applicable_days' => implode(',', $_POST['applicable_days'] ?? ['1','2','3','4','5','6']),
        ]);
        AuditService::log($companyId, Auth::id(), 'create', 'shift', $id, [], ['name' => $name, 'start' => $start, 'end' => $end]);
        $this->flash('success', 'Đã tạo ca làm việc mới.');
        $this->redirect('/shifts');
    }
}
