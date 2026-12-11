<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Database;
use App\Core\Validator;
use App\Models\Branch;
use App\Models\Employee;
use App\Models\Shift;
use App\Models\WorkSchedule;
use App\Services\AuditService;

final class WorkScheduleController extends Controller
{
    public function index(): void
    {
        $companyId = Auth::requireTenant();
        Auth::requirePermission('shifts.manage');

        $from = $this->queryString('from', date('Y-m-01'));
        $to = $this->queryString('to', date('Y-m-t'));
        $branchId = $this->queryInt('branch_id');
        $employeeId = $this->queryInt('employee_id');

        $schedules = (new WorkSchedule())->listForCompany($companyId, $from, $to, $branchId, $employeeId);
        $shifts = (new Shift())->allForCompany($companyId);
        $branches = (new Branch())->allForCompany($companyId);
        $employees = (new Employee())->allForCompany($companyId, ['status' => 'active']);

        $this->view('schedules/index', compact('schedules', 'shifts', 'branches', 'employees', 'from', 'to', 'branchId', 'employeeId'));
    }

    public function assign(): void
    {
        $companyId = Auth::requireTenant();
        Auth::requirePermission('shifts.manage');
        Csrf::verify();

        $employeeIds = array_map('intval', $_POST['employee_ids'] ?? []);
        $shiftId = $this->postInt('shift_id', 0) ?? 0;
        $startDate = $this->postString('start_date');
        $endDate = $this->postString('end_date');
        $weekdays = array_map('intval', $_POST['weekdays'] ?? [1, 2, 3, 4, 5]);

        if (!$employeeIds || $shiftId <= 0 || !Validator::isValidDate($startDate) || !Validator::isValidDate($endDate) || $endDate < $startDate) {
            $this->flash('error', 'Vui lòng chọn nhân viên, ca làm việc và khoảng ngày hợp lệ.');
            $this->redirect('/schedules');
        }

        try {
            $count = Database::transaction(function () use ($companyId, $employeeIds, $shiftId, $startDate, $endDate, $weekdays): int {
                return (new WorkSchedule())->assignRange($companyId, $employeeIds, $shiftId, $startDate, $endDate, $weekdays, (int)Auth::id());
            });
            AuditService::log($companyId, Auth::id(), 'assign_schedule', 'work_schedule', null, [], [
                'employee_ids' => $employeeIds, 'shift_id' => $shiftId, 'from' => $startDate, 'to' => $endDate, 'count' => $count,
            ]);
            $this->flash('success', "Đã phân ca thành công ({$count} lịch làm việc).");
        } catch (\Throwable $e) {
            $this->flash('error', $e->getMessage());
        }
        $this->redirect('/schedules');
    }

    public function cancel(): void
    {
        $companyId = Auth::requireTenant();
        Auth::requirePermission('shifts.manage');
        Csrf::verify();

        $id = $this->postInt('schedule_id', 0) ?? 0;
        $ws = (new WorkSchedule())->findForCompany($companyId, $id);
        if (!$ws) {
            $this->flash('error', 'Không tìm thấy lịch làm việc.');
            $this->redirect('/schedules');
        }
        Database::connection()->prepare('UPDATE work_schedules SET status = "cancelled" WHERE company_id = ? AND id = ?')
            ->execute([$companyId, $id]);
        AuditService::log($companyId, Auth::id(), 'cancel', 'work_schedule', $id, $ws, ['status' => 'cancelled']);
        $this->flash('success', 'Đã hủy lịch làm việc.');
        $this->redirect('/schedules');
    }

    public function mySchedule(): void
    {
        $companyId = Auth::requireTenant();
        Auth::requirePermission('self.schedule');
        $employeeId = $this->requireEmployeeId();

        $from = $this->queryString('from', date('Y-m-01'));
        $to = $this->queryString('to', date('Y-m-t'));
        $schedules = (new WorkSchedule())->listForCompany($companyId, $from, $to, null, $employeeId, false);
        $shifts = (new Shift())->allForCompany($companyId);

        $stmt = Database::connection()->prepare(
            'SELECT scr.*, s.name AS proposed_shift_name, u.name AS reviewer_name
             FROM schedule_change_requests scr
             LEFT JOIN shifts s ON s.company_id = scr.company_id AND s.id = scr.proposed_shift_id
             LEFT JOIN users u ON u.id = scr.reviewed_by
             WHERE scr.company_id = ? AND scr.employee_id = ?
             ORDER BY scr.id DESC LIMIT 30'
        );
        $stmt->execute([$companyId, $employeeId]);
        $myRequests = $stmt->fetchAll();

        $this->view('schedules/my_schedule', compact('schedules', 'shifts', 'myRequests', 'from', 'to'));
    }
}
