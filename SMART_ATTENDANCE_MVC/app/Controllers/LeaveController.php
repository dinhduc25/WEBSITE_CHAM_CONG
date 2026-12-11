<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Database;
use App\Core\Validator;
use App\Models\Branch;
use App\Services\AuditService;
use App\Services\NotificationService;

final class LeaveController extends Controller
{
    public function myLeaves(): void
    {
        $companyId = Auth::requireTenant();
        Auth::requirePermission('self.leaves');
        $employeeId = $this->requireEmployeeId();

        $pdo = Database::connection();
        $year = (int)date('Y');

        $ltStmt = $pdo->prepare('SELECT * FROM leave_types WHERE company_id = ? AND status = "active" ORDER BY id ASC');
        $ltStmt->execute([$companyId]);
        $leaveTypes = $ltStmt->fetchAll();

        $lbStmt = $pdo->prepare(
            'SELECT lb.*, lt.name AS leave_type_name, lt.is_paid
             FROM leave_balances lb
             JOIN leave_types lt ON lt.company_id = lb.company_id AND lt.id = lb.leave_type_id
             WHERE lb.company_id = ? AND lb.employee_id = ? AND lb.balance_year = ?'
        );
        $lbStmt->execute([$companyId, $employeeId, $year]);
        $balances = $lbStmt->fetchAll();

        $lrStmt = $pdo->prepare(
            'SELECT lr.*, lt.name AS leave_type_name, lt.is_paid, u.name AS reviewer_name
             FROM leave_requests lr
             JOIN leave_types lt ON lt.company_id = lr.company_id AND lt.id = lr.leave_type_id
             LEFT JOIN users u ON u.id = lr.reviewed_by
             WHERE lr.company_id = ? AND lr.employee_id = ?
             ORDER BY lr.id DESC'
        );
        $lrStmt->execute([$companyId, $employeeId]);
        $requests = $lrStmt->fetchAll();

        $holStmt = $pdo->prepare(
            'SELECT h.*, b.name AS branch_name FROM holidays h
             LEFT JOIN branches b ON b.company_id = h.company_id AND b.id = h.branch_id
             WHERE h.company_id = ? ORDER BY h.holiday_date ASC'
        );
        $holStmt->execute([$companyId]);
        $holidays = $holStmt->fetchAll();

        $this->view('leaves/my_leaves', compact('leaveTypes', 'balances', 'requests', 'holidays'));
    }

    public function store(): void
    {
        $companyId = Auth::requireTenant();
        Auth::requirePermission('self.leaves');
        Csrf::verify();
        $employeeId = $this->requireEmployeeId();
        $branchId = (int)(Auth::branchId() ?? 0);

        $leaveTypeId = $this->postInt('leave_type_id', 0) ?? 0;
        $startRaw = $this->postString('start_at');
        $endRaw = $this->postString('end_at');
        $totalDays = $this->postFloat('total_days', 1.0) ?? 1.0;
        $reason = $this->postString('reason');

        if ($leaveTypeId <= 0 || !Validator::isValidDateTime($startRaw) || !Validator::isValidDateTime($endRaw) || $totalDays <= 0 || $reason === '') {
            $this->flash('error', 'Vui lòng nhập đầy đủ loại phép, thời gian, số ngày và lý do.');
            $this->redirect('/leaves/my');
        }
        $startAt = Validator::normalizeDateTime($startRaw);
        $endAt = Validator::normalizeDateTime($endRaw);
        if ($endAt < $startAt) {
            $this->flash('error', 'Thời gian kết thúc phải sau thời gian bắt đầu.');
            $this->redirect('/leaves/my');
        }

        $pdo = Database::connection();
        $year = (int)date('Y', strtotime($startAt));
        $balStmt = $pdo->prepare(
            'SELECT remaining_days FROM leave_balances WHERE company_id = ? AND employee_id = ? AND leave_type_id = ? AND balance_year = ? LIMIT 1'
        );
        $balStmt->execute([$companyId, $employeeId, $leaveTypeId, $year]);
        $rem = $balStmt->fetchColumn();
        if ($rem !== false && (float)$rem < $totalDays) {
            $this->flash('error', "Số ngày phép còn lại ({$rem} ngày) không đủ cho đơn {$totalDays} ngày.");
            $this->redirect('/leaves/my');
        }

        $pdo->prepare(
            'INSERT INTO leave_requests(company_id, branch_id, employee_id, leave_type_id, requested_by, start_at, end_at, total_days, is_partial_day, reason, status)
             VALUES(?,?,?,?,?,?,?,?,?,?,"pending")'
        )->execute([
            $companyId, $branchId, $employeeId, $leaveTypeId, Auth::id(),
            $startAt, $endAt, $totalDays, $totalDays < 1.0 ? 1 : 0, $reason,
        ]);
        $id = (int)$pdo->lastInsertId();

        AuditService::log($companyId, Auth::id(), 'request_leave', 'leave_request', $id, [], [
            'leave_type_id' => $leaveTypeId, 'total_days' => $totalDays, 'start_at' => $startAt,
        ]);
        NotificationService::notifyCompanyReviewers(
            $companyId,
            'leaves.review',
            'leave',
            'Đơn xin nghỉ phép mới',
            Auth::user()['name'] . " vừa gửi đơn nghỉ phép ({$totalDays} ngày).",
            '/leaves',
            Auth::id()
        );

        $this->flash('success', 'Đã gửi đơn xin nghỉ phép.');
        $this->redirect('/leaves/my');
    }

    public function cancel(): void
    {
        $companyId = Auth::requireTenant();
        Auth::requirePermission('self.leaves');
        Csrf::verify();
        $employeeId = $this->requireEmployeeId();
        $id = $this->postInt('request_id', 0) ?? 0;

        Database::connection()->prepare(
            'UPDATE leave_requests SET status = "cancelled" WHERE company_id = ? AND id = ? AND employee_id = ? AND status = "pending"'
        )->execute([$companyId, $id, $employeeId]);
        $this->flash('success', 'Đã hủy đơn nghỉ phép đang chờ.');
        $this->redirect('/leaves/my');
    }

    public function index(): void
    {
        $companyId = Auth::requireTenant();
        Auth::requirePermission('leaves.review');

        $status = $this->queryString('status', 'pending');
        $pdo = Database::connection();

        $sql = 'SELECT lr.*, e.employee_code, e.full_name, b.name AS branch_name, lt.name AS leave_type_name, u.name AS reviewer_name
                FROM leave_requests lr
                JOIN employees e ON e.company_id = lr.company_id AND e.id = lr.employee_id
                JOIN branches b ON b.company_id = lr.company_id AND b.id = lr.branch_id
                JOIN leave_types lt ON lt.company_id = lr.company_id AND lt.id = lr.leave_type_id
                LEFT JOIN users u ON u.id = lr.reviewed_by
                WHERE lr.company_id = ?';
        $params = [$companyId];
        if (in_array($status, ['pending', 'approved', 'rejected', 'cancelled'], true)) {
            $sql .= ' AND lr.status = ?';
            $params[] = $status;
        }
        $sql .= ' ORDER BY lr.id DESC';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $requests = $stmt->fetchAll();

        $ltStmt = $pdo->prepare('SELECT * FROM leave_types WHERE company_id = ? ORDER BY id ASC');
        $ltStmt->execute([$companyId]);
        $leaveTypes = $ltStmt->fetchAll();

        $holStmt = $pdo->prepare(
            'SELECT h.*, b.name AS branch_name FROM holidays h
             LEFT JOIN branches b ON b.company_id = h.company_id AND b.id = h.branch_id
             WHERE h.company_id = ? ORDER BY h.holiday_date DESC'
        );
        $holStmt->execute([$companyId]);
        $holidays = $holStmt->fetchAll();

        $branches = (new Branch())->allForCompany($companyId);
        $this->view('leaves/index', compact('requests', 'leaveTypes', 'holidays', 'branches', 'status'));
    }

    public function review(): void
    {
        $companyId = Auth::requireTenant();
        Auth::requirePermission('leaves.review');
        Csrf::verify();

        $reqId = $this->postInt('request_id', 0) ?? 0;
        $decision = $this->postString('decision');
        $note = $this->postString('review_note');
        if (!in_array($decision, ['approved', 'rejected'], true) || $note === '') {
            $this->flash('error', 'Quyết định và ghi chú duyệt là bắt buộc.');
            $this->redirect('/leaves');
        }

        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT * FROM leave_requests WHERE company_id = ? AND id = ? LIMIT 1');
        $stmt->execute([$companyId, $reqId]);
        $req = $stmt->fetch();
        if (!$req || $req['status'] !== 'pending') {
            $this->flash('error', 'Đơn không tồn tại hoặc đã được xử lý.');
            $this->redirect('/leaves');
        }
        if ((int)$req['requested_by'] === (int)Auth::id() || (int)$req['employee_id'] === (int)(Auth::employeeId() ?? 0)) {
            $this->flash('error', 'Bạn không thể tự duyệt đơn nghỉ phép của chính mình.');
            $this->redirect('/leaves');
        }

        Database::transaction(function () use ($pdo, $companyId, $req, $decision, $note): void {
            $pdo->prepare('UPDATE leave_requests SET status = ?, reviewed_by = ?, reviewed_at = NOW(), review_note = ? WHERE company_id = ? AND id = ?')
                ->execute([$decision, Auth::id(), $note, $companyId, (int)$req['id']]);

            if ($decision === 'approved') {
                $year = (int)date('Y', strtotime($req['start_at']));
                $pdo->prepare(
                    'UPDATE leave_balances SET used_days = used_days + ?
                     WHERE company_id = ? AND employee_id = ? AND leave_type_id = ? AND balance_year = ?'
                )->execute([(float)$req['total_days'], $companyId, (int)$req['employee_id'], (int)$req['leave_type_id'], $year]);
            }

            AuditService::log($companyId, Auth::id(), 'review_leave', 'leave_request', (int)$req['id'], ['status' => 'pending'], [
                'status' => $decision, 'review_note' => $note,
            ]);
            NotificationService::notifyUser(
                $companyId,
                (int)$req['requested_by'],
                'leave',
                'Kết quả đơn nghỉ phép',
                'Đơn nghỉ phép của bạn đã được ' . ($decision === 'approved' ? 'PHÊ DUYỆT' : 'TỪ CHỐI') . '.',
                '/leaves/my'
            );
        });

        $this->flash('success', 'Đã xử lý đơn nghỉ phép.');
        $this->redirect('/leaves');
    }

    public function storeLeaveType(): void
    {
        $companyId = Auth::requireTenant();
        Auth::requirePermission('leaves.manage_types');
        Csrf::verify();

        $code = strtoupper($this->postString('code'));
        $name = $this->postString('name');
        $days = $this->postFloat('default_days_per_year', 12.0) ?? 12.0;
        if ($code === '' || $name === '') {
            $this->flash('error', 'Mã và tên loại phép không được trống.');
            $this->redirect('/leaves');
        }
        try {
            Database::connection()->prepare(
                'INSERT INTO leave_types(company_id, code, name, is_paid, default_days_per_year) VALUES(?,?,?,?,?)'
            )->execute([$companyId, $code, $name, isset($_POST['is_paid']) ? 1 : 0, $days]);
            $this->flash('success', 'Đã thêm loại phép mới.');
        } catch (\Throwable $e) {
            $this->flash('error', 'Mã loại phép đã tồn tại.');
        }
        $this->redirect('/leaves');
    }

    public function storeHoliday(): void
    {
        $companyId = Auth::requireTenant();
        Auth::requirePermission('leaves.manage_types');
        Csrf::verify();

        $name = $this->postString('name');
        $date = $this->postString('holiday_date');
        if ($name === '' || !Validator::isValidDate($date)) {
            $this->flash('error', 'Tên ngày lễ và ngày không hợp lệ.');
            $this->redirect('/leaves');
        }
        Database::connection()->prepare(
            'INSERT INTO holidays(company_id, branch_id, name, holiday_date, is_paid, overtime_multiplier) VALUES(?,?,?,?,?,?)'
        )->execute([
            $companyId,
            $this->postInt('branch_id'),
            $name,
            $date,
            isset($_POST['is_paid']) ? 1 : 0,
            $this->postFloat('overtime_multiplier', 3.0),
        ]);
        $this->flash('success', 'Đã thêm ngày lễ vào lịch công ty.');
        $this->redirect('/leaves');
    }
}
