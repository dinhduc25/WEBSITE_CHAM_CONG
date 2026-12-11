<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Database;
use App\Core\Validator;
use App\Services\AuditService;
use App\Services\NotificationService;

final class OvertimeController extends Controller
{
    public function myOvertime(): void
    {
        $companyId = Auth::requireTenant();
        Auth::requirePermission('self.overtime');
        $employeeId = $this->requireEmployeeId();

        $stmt = Database::connection()->prepare(
            'SELECT ot.*, u.name AS reviewer_name
             FROM overtime_requests ot
             LEFT JOIN users u ON u.id = ot.reviewed_by
             WHERE ot.company_id = ? AND ot.employee_id = ?
             ORDER BY ot.id DESC'
        );
        $stmt->execute([$companyId, $employeeId]);
        $requests = $stmt->fetchAll();

        $this->view('overtime/my_overtime', compact('requests'));
    }

    public function store(): void
    {
        $companyId = Auth::requireTenant();
        Auth::requirePermission('self.overtime');
        Csrf::verify();
        $employeeId = $this->requireEmployeeId();
        $branchId = (int)(Auth::branchId() ?? 0);

        $workDate = $this->postString('work_date');
        $startRaw = $this->postString('start_at');
        $endRaw = $this->postString('end_at');
        $reason = $this->postString('reason');

        if (!Validator::isValidDate($workDate) || !Validator::isValidDateTime($startRaw) || !Validator::isValidDateTime($endRaw) || $reason === '') {
            $this->flash('error', 'Vui lòng nhập đầy đủ ngày, giờ tăng ca và lý do.');
            $this->redirect('/overtime/my');
        }
        $startAt = Validator::normalizeDateTime($startRaw);
        $endAt = Validator::normalizeDateTime($endRaw);
        $minutes = (int)floor((strtotime($endAt) - strtotime($startAt)) / 60);
        if ($minutes <= 0) {
            $this->flash('error', 'Thời gian kết thúc tăng ca phải sau thời gian bắt đầu.');
            $this->redirect('/overtime/my');
        }

        $pdo = Database::connection();
        $pdo->prepare(
            'INSERT INTO overtime_requests(company_id, branch_id, employee_id, requested_by, work_date, start_at, end_at, requested_minutes, reason, status)
             VALUES(?,?,?,?,?,?,?,?,?,"pending")'
        )->execute([$companyId, $branchId, $employeeId, Auth::id(), $workDate, $startAt, $endAt, $minutes, $reason]);
        $id = (int)$pdo->lastInsertId();

        AuditService::log($companyId, Auth::id(), 'request_overtime', 'overtime_request', $id, [], [
            'work_date' => $workDate, 'requested_minutes' => $minutes,
        ]);
        NotificationService::notifyCompanyReviewers(
            $companyId,
            'overtime.review',
            'overtime',
            'Đơn đăng ký tăng ca mới',
            Auth::user()['name'] . " đăng ký tăng ca {$minutes} phút ngày {$workDate}.",
            '/overtime',
            Auth::id()
        );

        $this->flash('success', 'Đã gửi đơn đăng ký làm thêm giờ.');
        $this->redirect('/overtime/my');
    }

    public function index(): void
    {
        $companyId = Auth::requireTenant();
        Auth::requirePermission('overtime.review');

        $status = $this->queryString('status', 'pending');
        $sql = 'SELECT ot.*, e.employee_code, e.full_name, b.name AS branch_name, u.name AS reviewer_name
                FROM overtime_requests ot
                JOIN employees e ON e.company_id = ot.company_id AND e.id = ot.employee_id
                JOIN branches b ON b.company_id = ot.company_id AND b.id = ot.branch_id
                LEFT JOIN users u ON u.id = ot.reviewed_by
                WHERE ot.company_id = ?';
        $params = [$companyId];
        if (in_array($status, ['pending', 'approved', 'rejected', 'cancelled'], true)) {
            $sql .= ' AND ot.status = ?';
            $params[] = $status;
        }
        $sql .= ' ORDER BY ot.id DESC';
        $stmt = Database::connection()->prepare($sql);
        $stmt->execute($params);
        $requests = $stmt->fetchAll();

        $this->view('overtime/index', compact('requests', 'status'));
    }

    public function review(): void
    {
        $companyId = Auth::requireTenant();
        Auth::requirePermission('overtime.review');
        Csrf::verify();

        $reqId = $this->postInt('request_id', 0) ?? 0;
        $decision = $this->postString('decision');
        $approvedMinutes = $this->postInt('approved_minutes', 0) ?? 0;
        $note = $this->postString('review_note');

        if (!in_array($decision, ['approved', 'rejected'], true) || $note === '') {
            $this->flash('error', 'Quyết định và ghi chú duyệt là bắt buộc.');
            $this->redirect('/overtime');
        }

        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT * FROM overtime_requests WHERE company_id = ? AND id = ? LIMIT 1');
        $stmt->execute([$companyId, $reqId]);
        $req = $stmt->fetch();
        if (!$req || $req['status'] !== 'pending') {
            $this->flash('error', 'Đơn tăng ca không tồn tại hoặc đã xử lý.');
            $this->redirect('/overtime');
        }
        if ((int)$req['requested_by'] === (int)Auth::id() || (int)$req['employee_id'] === (int)(Auth::employeeId() ?? 0)) {
            $this->flash('error', 'Bạn không thể tự duyệt đơn tăng ca của chính mình.');
            $this->redirect('/overtime');
        }

        $finalMin = $decision === 'approved'
            ? ($approvedMinutes > 0 ? $approvedMinutes : (int)$req['requested_minutes'])
            : 0;

        $pdo->prepare(
            'UPDATE overtime_requests SET status = ?, approved_minutes = ?, reviewed_by = ?, reviewed_at = NOW(), review_note = ? WHERE company_id = ? AND id = ?'
        )->execute([$decision, $finalMin, Auth::id(), $note, $companyId, $reqId]);

        AuditService::log($companyId, Auth::id(), 'review_overtime', 'overtime_request', $reqId, ['status' => 'pending'], [
            'status' => $decision, 'approved_minutes' => $finalMin, 'review_note' => $note,
        ]);
        NotificationService::notifyUser(
            $companyId,
            (int)$req['requested_by'],
            'overtime',
            'Kết quả đơn tăng ca',
            "Đơn tăng ca ngày {$req['work_date']} đã được " . ($decision === 'approved' ? "DUYỆT ({$finalMin} phút)" : 'TỪ CHỐI') . '.',
            '/overtime/my'
        );

        $this->flash('success', 'Đã xử lý đơn tăng ca.');
        $this->redirect('/overtime');
    }
}
