<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Database;
use App\Core\Validator;
use App\Services\AttendanceService;
use App\Services\AuditService;
use App\Services\NotificationService;

final class AttendanceCorrectionController extends Controller
{
    public function index(): void
    {
        $companyId = Auth::requireTenant();
        Auth::requirePermission('corrections.review');

        $status = $this->queryString('status', 'pending');
        $sql = 'SELECT acr.*, a.work_date, a.check_in_method, a.check_out_method, a.check_in_photo, a.check_out_photo,
                       e.employee_code, e.full_name, e.branch_id, b.name AS branch_name, u.name AS reviewer_name
                FROM attendance_correction_requests acr
                JOIN attendances a ON a.company_id = acr.company_id AND a.id = acr.attendance_id
                JOIN employees e ON e.company_id = acr.company_id AND e.id = acr.employee_id
                JOIN branches b ON b.company_id = e.company_id AND b.id = e.branch_id
                LEFT JOIN users u ON u.id = acr.reviewed_by
                WHERE acr.company_id = ?';
        $params = [$companyId];
        if (in_array($status, ['pending', 'approved', 'rejected'], true)) {
            $sql .= ' AND acr.status = ?';
            $params[] = $status;
        }
        $allowed = Auth::allowedBranchIds();
        if ($allowed !== null) {
            if ($allowed === []) {
                $sql .= ' AND 1=0';
            } else {
                $sql .= ' AND e.branch_id IN (' . implode(',', array_fill(0, count($allowed), '?')) . ')';
                $params = array_merge($params, $allowed);
            }
        }
        $sql .= ' ORDER BY acr.id DESC';
        $stmt = Database::connection()->prepare($sql);
        $stmt->execute($params);
        $requests = $stmt->fetchAll();

        $adjStmt = Database::connection()->prepare(
            'SELECT aa.*, e.employee_code, e.full_name, u.name AS approver_name, a.work_date
             FROM attendance_adjustments aa
             JOIN employees e ON e.company_id = aa.company_id AND e.id = aa.employee_id
             JOIN attendances a ON a.company_id = aa.company_id AND a.id = aa.attendance_id
             LEFT JOIN users u ON u.id = aa.approved_by
             WHERE aa.company_id = ?
             ORDER BY aa.id DESC LIMIT 30'
        );
        $adjStmt->execute([$companyId]);
        $adjustments = $adjStmt->fetchAll();

        $this->view('corrections/index', compact('requests', 'adjustments', 'status'));
    }

    public function store(): void
    {
        $companyId = Auth::requireTenant();
        Auth::requirePermission('self.corrections');
        Csrf::verify();
        $employeeId = $this->requireEmployeeId();

        $attendanceId = $this->postInt('attendance_id', 0) ?? 0;
        $fieldName = $this->postString('field_name', 'check_in_at');
        $reqCiRaw = $this->postString('requested_check_in_at');
        $reqCoRaw = $this->postString('requested_check_out_at');
        $reason = $this->postString('reason');

        if (!in_array($fieldName, ['check_in_at', 'check_out_at', 'both'], true) || $reason === '') {
            $this->flash('error', 'Vui lòng chọn trường cần chỉnh và nhập lý do cụ thể.');
            $this->redirect('/my-attendance');
        }

        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT * FROM attendances WHERE company_id = ? AND id = ? AND employee_id = ? LIMIT 1');
        $stmt->execute([$companyId, $attendanceId, $employeeId]);
        $att = $stmt->fetch();
        if (!$att) {
            $this->flash('error', 'Không tìm thấy bản ghi chấm công của bạn.');
            $this->redirect('/my-attendance');
        }

        $reqCi = null;
        $reqCo = null;
        if (in_array($fieldName, ['check_in_at', 'both'], true)) {
            if (!Validator::isValidDateTime($reqCiRaw)) {
                $this->flash('error', 'Giờ Check-in đề xuất không hợp lệ.');
                $this->redirect('/my-attendance');
            }
            $reqCi = Validator::normalizeDateTime($reqCiRaw);
        }
        if (in_array($fieldName, ['check_out_at', 'both'], true)) {
            if (!Validator::isValidDateTime($reqCoRaw)) {
                $this->flash('error', 'Giờ Check-out đề xuất không hợp lệ.');
                $this->redirect('/my-attendance');
            }
            $reqCo = Validator::normalizeDateTime($reqCoRaw);
        }

        $pdo->prepare(
            'INSERT INTO attendance_correction_requests(company_id, attendance_id, employee_id, requested_by, field_name, old_check_in_at, old_check_out_at, requested_check_in_at, requested_check_out_at, reason, status)
             VALUES(?,?,?,?,?,?,?,?,?,?,"pending")'
        )->execute([
            $companyId,
            $attendanceId,
            $employeeId,
            Auth::id(),
            $fieldName,
            $att['check_in_at'],
            $att['check_out_at'],
            $reqCi,
            $reqCo,
            $reason,
        ]);
        $reqId = (int)$pdo->lastInsertId();

        AuditService::log($companyId, Auth::id(), 'request_correction', 'attendance_correction_request', $reqId, [
            'check_in_at' => $att['check_in_at'],
            'check_out_at' => $att['check_out_at'],
        ], [
            'requested_check_in_at' => $reqCi,
            'requested_check_out_at' => $reqCo,
            'reason' => $reason,
        ]);
        NotificationService::notifyCompanyReviewers(
            $companyId,
            'corrections.review',
            'correction',
            'Yêu cầu chỉnh sửa công mới',
            Auth::user()['name'] . ' vừa gửi yêu cầu chỉnh sửa giờ chấm công ngày ' . $att['work_date'] . '.',
            '/corrections',
            Auth::id()
        );

        $this->flash('success', 'Đã gửi yêu cầu chỉnh sửa giờ công. Dữ liệu gốc vẫn được giữ nguyên để đối chiếu.');
        $this->redirect('/my-attendance');
    }

    public function review(): void
    {
        $companyId = Auth::requireTenant();
        Auth::requirePermission('corrections.review');
        Csrf::verify();

        $reqId = $this->postInt('request_id', 0) ?? 0;
        $decision = $this->postString('decision');
        $note = $this->postString('review_note');
        if (!in_array($decision, ['approved', 'rejected'], true) || $note === '') {
            $this->flash('error', 'Vui lòng chọn quyết định và nhập ghi chú duyệt.');
            $this->redirect('/corrections');
        }

        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT * FROM attendance_correction_requests WHERE company_id = ? AND id = ? LIMIT 1');
        $stmt->execute([$companyId, $reqId]);
        $req = $stmt->fetch();
        if (!$req || $req['status'] !== 'pending') {
            $this->flash('error', 'Yêu cầu không tồn tại hoặc đã được xử lý.');
            $this->redirect('/corrections');
        }

        // Strict self-approval block
        if ((int)$req['requested_by'] === (int)Auth::id() || (int)$req['employee_id'] === (int)(Auth::employeeId() ?? 0)) {
            $this->flash('error', 'Bạn không được phép tự duyệt yêu cầu chỉnh sửa công của chính mình.');
            $this->redirect('/corrections');
        }

        Database::transaction(function () use ($pdo, $companyId, $req, $decision, $note): void {
            $pdo->prepare(
                'UPDATE attendance_correction_requests SET status = ?, reviewed_by = ?, reviewed_at = NOW(), review_note = ? WHERE company_id = ? AND id = ?'
            )->execute([$decision, Auth::id(), $note, $companyId, (int)$req['id']]);

            if ($decision === 'approved') {
                $attStmt = $pdo->prepare('SELECT * FROM attendances WHERE company_id = ? AND id = ? LIMIT 1 FOR UPDATE');
                $attStmt->execute([$companyId, (int)$req['attendance_id']]);
                $att = $attStmt->fetch();

                $newCi = $req['requested_check_in_at'] ?: $att['check_in_at'];
                $newCo = $req['requested_check_out_at'] ?: $att['check_out_at'];

                // Create immutable adjustment record (raw attendance_events remain untouched!)
                $pdo->prepare(
                    'INSERT INTO attendance_adjustments(company_id, attendance_id, correction_request_id, employee_id, field_name, previous_check_in_at, previous_check_out_at, adjusted_check_in_at, adjusted_check_out_at, approved_by, approved_at, note)
                     VALUES(?,?,?,?,?,?,?,?,?,?,NOW(),?)'
                )->execute([
                    $companyId,
                    (int)$req['attendance_id'],
                    (int)$req['id'],
                    (int)$req['employee_id'],
                    $req['field_name'],
                    $att['check_in_at'],
                    $att['check_out_at'],
                    $newCi,
                    $newCo,
                    Auth::id(),
                    $note,
                ]);

                $pdo->prepare(
                    'UPDATE attendances SET check_in_at = ?, check_out_at = ?, is_adjusted = 1 WHERE company_id = ? AND id = ?'
                )->execute([$newCi, $newCo, $companyId, (int)$req['attendance_id']]);

                AttendanceService::recalculateSummary($companyId, (int)$req['attendance_id'], true);
            }

            AuditService::log($companyId, Auth::id(), 'review_correction', 'attendance_correction_request', (int)$req['id'], ['status' => 'pending'], [
                'status' => $decision, 'review_note' => $note,
            ]);
            NotificationService::notifyUser(
                $companyId,
                (int)$req['requested_by'],
                'correction',
                'Kết quả yêu cầu chỉnh sửa giờ công',
                'Yêu cầu chỉnh sửa công của bạn đã được ' . ($decision === 'approved' ? 'PHÊ DUYỆT' : 'TỪ CHỐI') . ". Ghi chú: {$note}",
                '/my-attendance'
            );
        });

        $this->flash('success', 'Đã xử lý yêu cầu chỉnh sửa công.');
        $this->redirect('/corrections');
    }
}
