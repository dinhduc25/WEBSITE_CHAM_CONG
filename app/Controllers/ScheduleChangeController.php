<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Database;
use App\Core\Validator;
use App\Models\Shift;
use App\Models\WorkSchedule;
use App\Services\AuditService;
use App\Services\NotificationService;

final class ScheduleChangeController extends Controller
{
    public function index(): void
    {
        $companyId = Auth::requireTenant();
        Auth::requirePermission('schedule_changes.review');

        $status = $this->queryString('status', 'pending');
        $sql = 'SELECT scr.*, e.employee_code, e.full_name, e.branch_id, b.name AS branch_name,
                       s.name AS proposed_shift_name, u.name AS reviewer_name
                FROM schedule_change_requests scr
                JOIN employees e ON e.company_id = scr.company_id AND e.id = scr.employee_id
                JOIN branches b ON b.company_id = e.company_id AND b.id = e.branch_id
                LEFT JOIN shifts s ON s.company_id = scr.company_id AND s.id = scr.proposed_shift_id
                LEFT JOIN users u ON u.id = scr.reviewed_by
                WHERE scr.company_id = ?';
        $params = [$companyId];
        if (in_array($status, ['pending', 'approved', 'rejected', 'cancelled'], true)) {
            $sql .= ' AND scr.status = ?';
            $params[] = $status;
        }
        $sql .= ' ORDER BY scr.id DESC';
        $stmt = Database::connection()->prepare($sql);
        $stmt->execute($params);
        $requests = $stmt->fetchAll();

        $this->view('schedules/change_requests', compact('requests', 'status'));
    }

    public function store(): void
    {
        $companyId = Auth::requireTenant();
        Auth::requirePermission('self.schedule');
        Csrf::verify();
        $employeeId = $this->requireEmployeeId();

        $workScheduleId = $this->postInt('work_schedule_id');
        $requestType = $this->postString('request_type', 'change_shift');
        $targetDate = $this->postString('target_work_date');
        $proposedShiftId = $this->postInt('proposed_shift_id');
        $reason = $this->postString('reason');

        if (!in_array($requestType, ['change_shift', 'add_shift', 'cancel_shift'], true) || !Validator::isValidDate($targetDate) || $reason === '') {
            $this->flash('error', 'Vui lòng nhập đầy đủ ngày làm việc, loại đề xuất và lý do.');
            $this->redirect('/my-schedule');
        }

        $oldData = null;
        if ($workScheduleId) {
            $ws = (new WorkSchedule())->findForCompany($companyId, $workScheduleId);
            if (!$ws || (int)$ws['employee_id'] !== $employeeId) {
                $this->flash('error', 'Lịch làm việc được chọn không hợp lệ.');
                $this->redirect('/my-schedule');
            }
            $oldData = [
                'work_schedule_id' => $workScheduleId,
                'shift_id' => (int)$ws['shift_id'],
                'shift_name' => $ws['shift_name'],
                'work_date' => $ws['work_date'],
                'scheduled_start' => $ws['scheduled_start'],
                'scheduled_end' => $ws['scheduled_end'],
            ];
            $targetDate = $ws['work_date'];
        }

        $proposedShift = $proposedShiftId ? (new Shift())->findForCompany($companyId, $proposedShiftId) : null;
        $requestedData = [
            'request_type' => $requestType,
            'target_work_date' => $targetDate,
            'proposed_shift_id' => $proposedShiftId,
            'proposed_shift_name' => $proposedShift['name'] ?? null,
        ];

        $stmt = Database::connection()->prepare(
            'INSERT INTO schedule_change_requests(company_id, employee_id, work_schedule_id, requested_by, request_type, target_work_date, proposed_shift_id, old_data, requested_data, reason, status)
             VALUES(?,?,?,?,?,?,?,?,?,?,"pending")'
        );
        $stmt->execute([
            $companyId,
            $employeeId,
            $workScheduleId,
            Auth::id(),
            $requestType,
            $targetDate,
            $proposedShiftId,
            $oldData ? json_encode($oldData, JSON_UNESCAPED_UNICODE) : null,
            json_encode($requestedData, JSON_UNESCAPED_UNICODE),
            $reason,
        ]);
        $reqId = (int)Database::connection()->lastInsertId();

        AuditService::log($companyId, Auth::id(), 'request_schedule_change', 'schedule_change_request', $reqId, $oldData ?? [], $requestedData);
        NotificationService::notifyCompanyReviewers(
            $companyId,
            'schedule_changes.review',
            'schedule',
            'Yêu cầu đổi lịch làm việc mới',
            Auth::user()['name'] . " đề xuất điều chỉnh lịch ngày {$targetDate}.",
            '/schedule-changes',
            Auth::id()
        );

        $this->flash('success', 'Đã gửi yêu cầu điều chỉnh lịch làm việc.');
        $this->redirect('/my-schedule');
    }

    public function review(): void
    {
        $companyId = Auth::requireTenant();
        Auth::requirePermission('schedule_changes.review');
        Csrf::verify();

        $reqId = $this->postInt('request_id', 0) ?? 0;
        $decision = $this->postString('decision');
        $note = $this->postString('review_note');
        if (!in_array($decision, ['approved', 'rejected'], true) || $note === '') {
            $this->flash('error', 'Quyết định và ghi chú duyệt là bắt buộc.');
            $this->redirect('/schedule-changes');
        }

        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT * FROM schedule_change_requests WHERE company_id = ? AND id = ? LIMIT 1');
        $stmt->execute([$companyId, $reqId]);
        $req = $stmt->fetch();
        if (!$req || $req['status'] !== 'pending') {
            $this->flash('error', 'Yêu cầu không tồn tại hoặc đã được xử lý.');
            $this->redirect('/schedule-changes');
        }

        // Prevent self-approval
        if ((int)$req['requested_by'] === (int)Auth::id() || (int)$req['employee_id'] === (int)(Auth::employeeId() ?? 0)) {
            $this->flash('error', 'Vi phạm nguyên tắc kiểm soát: Bạn không thể tự duyệt yêu cầu của chính mình.');
            $this->redirect('/schedule-changes');
        }

        try {
            Database::transaction(function () use ($pdo, $companyId, $req, $decision, $note): void {
                $pdo->prepare(
                    'UPDATE schedule_change_requests SET status = ?, reviewed_by = ?, reviewed_at = NOW(), review_note = ? WHERE company_id = ? AND id = ?'
                )->execute([$decision, Auth::id(), $note, $companyId, (int)$req['id']]);

                if ($decision === 'approved') {
                    $empStmt = $pdo->prepare('SELECT branch_id FROM employees WHERE company_id = ? AND id = ? LIMIT 1');
                    $empStmt->execute([$companyId, (int)$req['employee_id']]);
                    $branchId = (int)$empStmt->fetchColumn();

                    if ($req['request_type'] === 'cancel_shift' && $req['work_schedule_id']) {
                        $pdo->prepare('UPDATE work_schedules SET status = "cancelled" WHERE company_id = ? AND id = ?')
                            ->execute([$companyId, (int)$req['work_schedule_id']]);
                    } elseif ($req['proposed_shift_id']) {
                        $shift = (new Shift())->findForCompany($companyId, (int)$req['proposed_shift_id']);
                        if (!$shift) {
                            throw new \RuntimeException('Ca làm việc đề xuất không còn tồn tại.');
                        }
                        $workDate = $req['target_work_date'];
                        $startDt = $workDate . ' ' . $shift['start_time'];
                        $endDate = ((int)$shift['crosses_midnight'] === 1 || $shift['end_time'] <= $shift['start_time'])
                            ? (new \DateTimeImmutable($workDate))->modify('+1 day')->format('Y-m-d')
                            : $workDate;
                        $endDt = $endDate . ' ' . $shift['end_time'];

                        if ($req['work_schedule_id']) {
                            $pdo->prepare(
                                'UPDATE work_schedules SET shift_id = ?, scheduled_start = ?, scheduled_end = ?, status = "scheduled", source = "change_request" WHERE company_id = ? AND id = ?'
                            )->execute([(int)$shift['id'], $startDt, $endDt, $companyId, (int)$req['work_schedule_id']]);
                        } else {
                            $pdo->prepare(
                                'INSERT INTO work_schedules(company_id, branch_id, employee_id, shift_id, work_date, scheduled_start, scheduled_end, status, source, created_by)
                                 VALUES(?,?,?,?,?,?,?,"scheduled","change_request",?)
                                 ON DUPLICATE KEY UPDATE scheduled_start = VALUES(scheduled_start), scheduled_end = VALUES(scheduled_end), status = "scheduled"'
                            )->execute([$companyId, $branchId, (int)$req['employee_id'], (int)$shift['id'], $workDate, $startDt, $endDt, Auth::id()]);
                        }
                    }
                }

                AuditService::log($companyId, Auth::id(), 'review_schedule_change', 'schedule_change_request', (int)$req['id'], ['status' => 'pending'], [
                    'status' => $decision, 'review_note' => $note,
                ]);
                NotificationService::notifyUser(
                    $companyId,
                    (int)$req['requested_by'],
                    'schedule',
                    'Kết quả yêu cầu đổi lịch làm việc',
                    'Yêu cầu đổi lịch ngày ' . $req['target_work_date'] . ' đã được ' . ($decision === 'approved' ? 'PHÊ DUYỆT' : 'TỪ CHỐI') . '.',
                    '/my-schedule'
                );
            });
            $this->flash('success', 'Đã xử lý yêu cầu đổi lịch làm việc.');
        } catch (\Throwable $e) {
            $this->flash('error', 'Lỗi xử lý: ' . $e->getMessage());
        }
        $this->redirect('/schedule-changes');
    }
}
