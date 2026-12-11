<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Database;
use App\Models\Branch;
use App\Services\AttendanceService;
use App\Services\ImageService;

final class AttendanceController extends Controller
{
    public function station(): void
    {
        $companyId = Auth::requireTenant();
        if (Auth::isCompanyAdmin()) {
            Auth::forbidden('Tài khoản Admin không thực hiện chấm công cá nhân, chỉ quản lý lịch sử chấm công của từng nhân viên.');
        }
        Auth::requirePermission('self.attendance');
        $employeeId = $this->requireEmployeeId();

        $pdo = Database::connection();
        $today = date('Y-m-d');

        $empStmt = $pdo->prepare(
            'SELECT e.*, b.name AS branch_name, b.latitude AS branch_lat, b.longitude AS branch_lng, b.gps_radius_m,
                    bs.allow_manual_checkin, bs.allow_photo_checkin, bs.allow_gps_checkin,
                    bs.allow_unscheduled_checkin, bs.max_gps_accuracy_m, bs.require_checkout_photo
             FROM employees e
             JOIN branches b ON b.company_id = e.company_id AND b.id = e.branch_id
             LEFT JOIN branch_settings bs ON bs.company_id = e.company_id AND bs.branch_id = e.branch_id
             WHERE e.company_id = ? AND e.id = ? LIMIT 1'
        );
        $empStmt->execute([$companyId, $employeeId]);
        $employee = $empStmt->fetch();

        $locStmt = $pdo->prepare('SELECT * FROM work_locations WHERE company_id = ? AND branch_id = ? AND status = "active"');
        $locStmt->execute([$companyId, (int)$employee['branch_id']]);
        $workLocations = $locStmt->fetchAll();

        $schedStmt = $pdo->prepare(
            'SELECT ws.*, s.name AS shift_name, s.start_time, s.end_time, s.late_grace_minutes
             FROM work_schedules ws
             JOIN shifts s ON s.company_id = ws.company_id AND s.id = ws.shift_id
             WHERE ws.company_id = ? AND ws.employee_id = ? AND ws.work_date = ? AND ws.status = "scheduled"
             ORDER BY ws.scheduled_start ASC'
        );
        $schedStmt->execute([$companyId, $employeeId, $today]);
        $todaySchedules = $schedStmt->fetchAll();

        $openStmt = $pdo->prepare(
            'SELECT * FROM attendances
             WHERE company_id = ? AND employee_id = ? AND check_in_at IS NOT NULL AND check_out_at IS NULL
               AND work_date >= DATE_SUB(?, INTERVAL 1 DAY)
             ORDER BY id DESC LIMIT 1'
        );
        $openStmt->execute([$companyId, $employeeId, $today]);
        $openAttendance = $openStmt->fetch() ?: null;

        $todayStmt = $pdo->prepare(
            'SELECT a.*, s.name AS shift_name
             FROM attendances a
             LEFT JOIN work_schedules ws ON ws.company_id = a.company_id AND ws.id = a.work_schedule_id
             LEFT JOIN shifts s ON s.company_id = ws.company_id AND s.id = ws.shift_id
             WHERE a.company_id = ? AND a.employee_id = ? AND a.work_date = ?
             ORDER BY a.id DESC'
        );
        $todayStmt->execute([$companyId, $employeeId, $today]);
        $todayAttendances = $todayStmt->fetchAll();

        $eventsStmt = $pdo->prepare(
            'SELECT * FROM attendance_events WHERE company_id = ? AND employee_id = ? AND DATE(occurred_at) = ? ORDER BY id DESC'
        );
        $eventsStmt->execute([$companyId, $employeeId, $today]);
        $todayEvents = $eventsStmt->fetchAll();

        $this->view('attendance/station', compact(
            'employee', 'workLocations', 'todaySchedules', 'openAttendance', 'todayAttendances', 'todayEvents'
        ));
    }

    public function punch(): void
    {
        $companyId = Auth::requireTenant();
        if (Auth::isCompanyAdmin()) {
            Auth::forbidden('Tài khoản Admin không được phép chấm công.');
        }
        Auth::requirePermission('self.attendance');
        Csrf::verify();
        $employeeId = $this->requireEmployeeId();

        $eventType = $this->postString('event_type');
        $method = $this->postString('method');
        $lat = $this->postFloat('latitude');
        $lng = $this->postFloat('longitude');
        $acc = $this->postFloat('accuracy_m');
        $base64Photo = $_POST['photo_data'] ?? null;
        $uploadedFile = $_FILES['photo_file'] ?? null;

        try {
            $result = AttendanceService::recordPunch(
                $companyId,
                $employeeId,
                $eventType,
                $method,
                $lat,
                $lng,
                $acc,
                is_array($uploadedFile) ? $uploadedFile : null,
                is_string($base64Photo) ? $base64Photo : null
            );
            $label = $eventType === 'check_in' ? 'Check-in' : 'Check-out';
            $this->flash('success', "{$label} thành công lúc {$result['occurred_at']} (Phương thức: " . strtoupper($method) . ").");
        } catch (\Throwable $e) {
            $this->flash('error', $e->getMessage());
        }
        $this->redirect('/attendance/station');
    }

    public function myHistory(): void
    {
        $companyId = Auth::requireTenant();
        if (Auth::isCompanyAdmin()) {
            $this->redirect('/attendance/team');
        }
        Auth::requirePermission('self.attendance');
        $employeeId = $this->requireEmployeeId();

        $month = $this->queryInt('month', (int)date('n')) ?? (int)date('n');
        $year = $this->queryInt('year', (int)date('Y')) ?? (int)date('Y');
        $from = sprintf('%04d-%02d-01', $year, $month);
        $to = date('Y-m-t', strtotime($from));

        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'SELECT a.*, s.name AS shift_name, ws.scheduled_start, ws.scheduled_end
             FROM attendances a
             LEFT JOIN work_schedules ws ON ws.company_id = a.company_id AND ws.id = a.work_schedule_id
             LEFT JOIN shifts s ON s.company_id = ws.company_id AND s.id = ws.shift_id
             WHERE a.company_id = ? AND a.employee_id = ? AND a.work_date BETWEEN ? AND ?
             ORDER BY a.work_date DESC, a.id DESC'
        );
        $stmt->execute([$companyId, $employeeId, $from, $to]);
        $attendances = $stmt->fetchAll();

        $cStmt = $pdo->prepare(
            'SELECT acr.*, a.work_date, u.name AS reviewer_name
             FROM attendance_correction_requests acr
             JOIN attendances a ON a.company_id = acr.company_id AND a.id = acr.attendance_id
             LEFT JOIN users u ON u.id = acr.reviewed_by
             WHERE acr.company_id = ? AND acr.employee_id = ?
             ORDER BY acr.id DESC LIMIT 20'
        );
        $cStmt->execute([$companyId, $employeeId]);
        $myCorrections = $cStmt->fetchAll();

        $this->view('attendance/my_history', compact('attendances', 'myCorrections', 'month', 'year'));
    }

    public function team(): void
    {
        $companyId = Auth::requireTenant();
        Auth::requirePermission('attendance.view_team');

        $employeeId = $this->queryInt('employee_id');
        $month = $this->queryInt('month', (int)date('n')) ?? (int)date('n');
        $year = $this->queryInt('year', (int)date('Y')) ?? (int)date('Y');
        $date = $this->queryString('date', date('Y-m-d'));
        $branchId = $this->queryInt('branch_id');
        $status = $this->queryString('status');

        $pdo = Database::connection();
        $allowed = Auth::allowedBranchIds();

        // Load active/all employees within allowed branches for selector & overview
        $empSql = 'SELECT e.id, e.employee_code, e.full_name, e.branch_id, b.name AS branch_name, d.name AS department_name
                   FROM employees e
                   JOIN branches b ON b.company_id = e.company_id AND b.id = e.branch_id
                   LEFT JOIN departments d ON d.company_id = e.company_id AND d.id = e.department_id
                   WHERE e.company_id = ?';
        $empParams = [$companyId];
        if ($allowed !== null) {
            if ($allowed === []) {
                $empSql .= ' AND 1=0';
            } else {
                $empSql .= ' AND e.branch_id IN (' . implode(',', array_fill(0, count($allowed), '?')) . ')';
                $empParams = array_merge($empParams, $allowed);
            }
        }
        if ($branchId !== null) {
            $empSql .= ' AND e.branch_id = ?';
            $empParams[] = $branchId;
        }
        $empSql .= ' ORDER BY e.employee_code ASC';
        $empStmt = $pdo->prepare($empSql);
        $empStmt->execute($empParams);
        $employees = $empStmt->fetchAll();

        $selectedEmployee = null;
        if ($employeeId !== null) {
            foreach ($employees as $empRow) {
                if ((int)$empRow['id'] === $employeeId) {
                    $selectedEmployee = $empRow;
                    break;
                }
            }
        }

        // Attendance records query: per-employee monthly history when employee_id is selected, or daily team view
        $sql = 'SELECT a.*, e.employee_code, e.full_name, b.name AS branch_name, s.name AS shift_name,
                       ws.scheduled_start, ws.scheduled_end
                FROM attendances a
                JOIN employees e ON e.company_id = a.company_id AND e.id = a.employee_id
                JOIN branches b ON b.company_id = a.company_id AND b.id = a.branch_id
                LEFT JOIN work_schedules ws ON ws.company_id = a.company_id AND ws.id = a.work_schedule_id
                LEFT JOIN shifts s ON s.company_id = ws.company_id AND s.id = ws.shift_id
                WHERE a.company_id = ?';
        $params = [$companyId];

        if ($employeeId !== null) {
            $from = sprintf('%04d-%02d-01', $year, $month);
            $to = date('Y-m-t', strtotime($from));
            $sql .= ' AND a.employee_id = ? AND a.work_date BETWEEN ? AND ?';
            $params[] = $employeeId;
            $params[] = $from;
            $params[] = $to;
        } else {
            $sql .= ' AND a.work_date = ?';
            $params[] = $date;
        }

        if ($allowed !== null) {
            if ($allowed === []) {
                $sql .= ' AND 1=0';
            } else {
                $sql .= ' AND a.branch_id IN (' . implode(',', array_fill(0, count($allowed), '?')) . ')';
                $params = array_merge($params, $allowed);
            }
        }
        if ($branchId !== null) {
            $sql .= ' AND a.branch_id = ?';
            $params[] = $branchId;
        }
        if ($status !== '') {
            $sql .= ' AND a.status = ?';
            $params[] = $status;
        }
        $sql .= $employeeId !== null ? ' ORDER BY a.work_date DESC, a.id DESC' : ' ORDER BY a.check_in_at DESC, e.full_name ASC';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $records = $stmt->fetchAll();

        $employeeSummary = [
            'days' => 0,
            'worked_hours' => 0.0,
            'late_count' => 0,
            'late_minutes' => 0,
            'early_minutes' => 0,
        ];
        if ($employeeId !== null) {
            $totalMin = 0;
            foreach ($records as $rec) {
                if (!empty($rec['check_in_at'])) {
                    $employeeSummary['days']++;
                }
                if ((int)$rec['late_minutes'] > 0) {
                    $employeeSummary['late_count']++;
                }
                $employeeSummary['late_minutes'] += (int)$rec['late_minutes'];
                $employeeSummary['early_minutes'] += (int)$rec['early_leave_minutes'];
                $totalMin += (int)$rec['worked_minutes'];
            }
            $employeeSummary['worked_hours'] = round($totalMin / 60, 1);
        }

        // Only load raw attendance events for HR (Admin page drops raw event logs)
        $events = [];
        if (!Auth::isCompanyAdmin() && $employeeId === null) {
            $evStmt = $pdo->prepare(
                'SELECT ae.*, e.employee_code, e.full_name
                 FROM attendance_events ae
                 JOIN employees e ON e.company_id = ae.company_id AND e.id = ae.employee_id
                 WHERE ae.company_id = ? AND DATE(ae.occurred_at) = ?
                 ORDER BY ae.id DESC LIMIT 50'
            );
            $evStmt->execute([$companyId, $date]);
            $events = $evStmt->fetchAll();
        }

        $branches = (new Branch())->allForCompany($companyId);
        $this->view('attendance/team', compact(
            'records', 'events', 'branches', 'employees', 'selectedEmployee', 'employeeSummary',
            'employeeId', 'month', 'year', 'date', 'branchId', 'status'
        ));
    }

    public function viewPhoto(): void
    {
        $companyId = Auth::requireTenant();
        $path = $this->queryString('path');
        if ($path === '') {
            http_response_code(404);
            exit;
        }

        // Verify ownership or team attendance permission within same tenant
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT employee_id FROM attendance_events WHERE company_id = ? AND photo_path = ? LIMIT 1');
        $stmt->execute([$companyId, $path]);
        $ownerEmpId = $stmt->fetchColumn();
        if (!$ownerEmpId) {
            http_response_code(404);
            exit;
        }

        $isOwner = Auth::employeeId() !== null && (int)$ownerEmpId === (int)Auth::employeeId();
        if (!$isOwner && !Auth::hasPermission('attendance.view_team') && !Auth::hasPermission('corrections.review')) {
            Auth::forbidden();
        }

        $fullPath = ImageService::resolveSafePath($path, $companyId);
        if (!$fullPath) {
            http_response_code(404);
            exit;
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($fullPath) ?: 'image/jpeg';
        header('Content-Type: ' . $mime);
        header('Cache-Control: private, max-age=3600');
        readfile($fullPath);
        exit;
    }
}
