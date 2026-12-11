<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;

final class DashboardController extends Controller
{
    public function index(): void
    {
        if (!Auth::check()) {
            $activeTab = ($_GET['tab'] ?? 'login') === 'register' ? 'register' : 'login';
            $this->view('home/index', compact('activeTab'));
            return;
        }

        // Enforce company suspension check via requireLogin
        Auth::requireLogin();
        $pdo = Database::connection();
        $user = Auth::user();

        if (Auth::isSuperAdmin()) {
            $stats = [
                'companies_total' => (int)$pdo->query('SELECT COUNT(*) FROM companies')->fetchColumn(),
                'companies_active' => (int)$pdo->query('SELECT COUNT(*) FROM companies WHERE status="active"')->fetchColumn(),
                'users_total' => (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn(),
                'employees_total' => (int)$pdo->query('SELECT COUNT(*) FROM employees')->fetchColumn(),
                'active_subs' => (int)$pdo->query('SELECT COUNT(*) FROM company_subscriptions WHERE status IN ("active","trial")')->fetchColumn(),
            ];
            $recentCompanies = $pdo->query('SELECT * FROM companies ORDER BY id DESC LIMIT 5')->fetchAll();
            $recentAudits = $pdo->query(
                'SELECT a.*, u.name AS actor_name, c.name AS company_name
                 FROM audit_logs a
                 LEFT JOIN users u ON u.id = a.actor_user_id
                 LEFT JOIN companies c ON c.id = a.company_id
                 ORDER BY a.id DESC LIMIT 8'
            )->fetchAll();
            $this->view('dashboard/index', compact('user', 'stats', 'recentCompanies', 'recentAudits'));
            return;
        }

        $companyId = Auth::requireTenant();
        $today = date('Y-m-d');
        $mStart = date('Y-m-01');
        $mEnd = date('Y-m-t');

        $notifsStmt = $pdo->prepare('SELECT * FROM notifications WHERE user_id = ? ORDER BY id DESC LIMIT 5');
        $notifsStmt->execute([Auth::id()]);
        $recentNotifs = $notifsStmt->fetchAll();

        // 1. Dedicated Company Admin Interface (no self-attendance, no audit logs)
        if (Auth::isCompanyAdmin()) {
            $cStmt = $pdo->prepare(
                'SELECT
                    (SELECT COUNT(*) FROM employees WHERE company_id=? AND status="active") AS active_employees,
                    (SELECT COUNT(*) FROM employees WHERE company_id=? AND user_id IS NULL AND status="active") AS missing_account_employees,
                    (SELECT COUNT(*) FROM branches WHERE company_id=? AND status="active") AS active_branches,
                    (SELECT COUNT(*) FROM attendances WHERE company_id=? AND work_date=? AND check_in_at IS NOT NULL) AS checked_in_today,
                    (SELECT COUNT(*) FROM attendances WHERE company_id=? AND work_date=? AND late_minutes > 0) AS late_today,
                    (SELECT COUNT(*) FROM attendance_correction_requests WHERE company_id=? AND status="pending") AS pending_corrections,
                    (SELECT COUNT(*) FROM schedule_change_requests WHERE company_id=? AND status="pending") AS pending_schedule_changes,
                    (SELECT COUNT(*) FROM leave_requests WHERE company_id=? AND status="pending") AS pending_leaves,
                    (SELECT COUNT(*) FROM overtime_requests WHERE company_id=? AND status="pending") AS pending_overtime'
            );
            $cStmt->execute([
                $companyId, $companyId, $companyId,
                $companyId, $today, $companyId, $today,
                $companyId, $companyId, $companyId, $companyId,
            ]);
            $companyStats = $cStmt->fetch();

            // Per-employee monthly attendance summary so Admin can manage each employee's attendance history
            $empHistStmt = $pdo->prepare(
                'SELECT e.id, e.employee_code, e.full_name, e.user_id, u.email, b.name AS branch_name,
                        COUNT(DISTINCT CASE WHEN a.check_in_at IS NOT NULL THEN a.work_date END) AS month_days,
                        SUM(CASE WHEN a.late_minutes > 0 THEN 1 ELSE 0 END) AS month_late_count,
                        COALESCE(SUM(a.worked_minutes), 0) AS month_worked_minutes,
                        MAX(a.work_date) AS last_work_date
                 FROM employees e
                 JOIN branches b ON b.company_id = e.company_id AND b.id = e.branch_id
                 LEFT JOIN users u ON u.id = e.user_id
                 LEFT JOIN attendances a ON a.company_id = e.company_id AND a.employee_id = e.id AND a.work_date BETWEEN ? AND ?
                 WHERE e.company_id = ? AND e.status = "active"
                 GROUP BY e.id, e.employee_code, e.full_name, e.user_id, u.email, b.name
                 ORDER BY e.employee_code ASC
                 LIMIT 25'
            );
            $empHistStmt->execute([$mStart, $mEnd, $companyId]);
            $employeeAttendanceOverview = $empHistStmt->fetchAll();

            $tStmt = $pdo->prepare(
                'SELECT a.*, e.employee_code, e.full_name, b.name AS branch_name
                 FROM attendances a
                 JOIN employees e ON e.company_id = a.company_id AND e.id = a.employee_id
                 JOIN branches b ON b.company_id = a.company_id AND b.id = a.branch_id
                 WHERE a.company_id = ? AND a.work_date = ?
                 ORDER BY a.updated_at DESC LIMIT 8'
            );
            $tStmt->execute([$companyId, $today]);
            $recentTeamAttendances = $tStmt->fetchAll();

            $this->view('dashboard/admin', compact(
                'user', 'companyStats', 'employeeAttendanceOverview', 'recentTeamAttendances', 'recentNotifs'
            ));
            return;
        }

        // Load personal metrics for HR (who also has employee capabilities) and Employees
        $myTodaySchedule = null;
        $myTodayAttendance = null;
        $myMonthSummary = ['present' => 0, 'late' => 0, 'early_leave' => 0, 'worked_hours' => 0];
        $myPendingRequests = 0;
        $upcomingSchedules = [];
        $recentMyAttendances = [];

        if (Auth::employeeId()) {
            $eid = (int)Auth::employeeId();
            $sStmt = $pdo->prepare(
                'SELECT ws.*, s.name AS shift_name, s.start_time, s.end_time
                 FROM work_schedules ws
                 JOIN shifts s ON s.company_id = ws.company_id AND s.id = ws.shift_id
                 WHERE ws.company_id = ? AND ws.employee_id = ? AND ws.work_date = ? AND ws.status = "scheduled"
                 ORDER BY ws.scheduled_start ASC LIMIT 1'
            );
            $sStmt->execute([$companyId, $eid, $today]);
            $myTodaySchedule = $sStmt->fetch() ?: null;

            $aStmt = $pdo->prepare(
                'SELECT * FROM attendances WHERE company_id = ? AND employee_id = ? AND work_date = ? ORDER BY id DESC LIMIT 1'
            );
            $aStmt->execute([$companyId, $eid, $today]);
            $myTodayAttendance = $aStmt->fetch() ?: null;

            $mStmt = $pdo->prepare(
                'SELECT COUNT(*) AS total_days,
                        SUM(CASE WHEN late_minutes > 0 THEN 1 ELSE 0 END) AS late_days,
                        SUM(CASE WHEN early_leave_minutes > 0 THEN 1 ELSE 0 END) AS early_days,
                        COALESCE(SUM(worked_minutes), 0) AS total_minutes
                 FROM attendances
                 WHERE company_id = ? AND employee_id = ? AND work_date BETWEEN ? AND ? AND check_in_at IS NOT NULL'
            );
            $mStmt->execute([$companyId, $eid, $mStart, $mEnd]);
            $m = $mStmt->fetch() ?: [];
            $myMonthSummary = [
                'present' => (int)($m['total_days'] ?? 0),
                'late' => (int)($m['late_days'] ?? 0),
                'early_leave' => (int)($m['early_days'] ?? 0),
                'worked_hours' => round(((int)($m['total_minutes'] ?? 0)) / 60, 1),
            ];

            $pStmt = $pdo->prepare(
                'SELECT
                    (SELECT COUNT(*) FROM attendance_correction_requests WHERE company_id=? AND employee_id=? AND status="pending") +
                    (SELECT COUNT(*) FROM schedule_change_requests WHERE company_id=? AND employee_id=? AND status="pending") +
                    (SELECT COUNT(*) FROM leave_requests WHERE company_id=? AND employee_id=? AND status="pending") +
                    (SELECT COUNT(*) FROM overtime_requests WHERE company_id=? AND employee_id=? AND status="pending")'
            );
            $pStmt->execute([$companyId, $eid, $companyId, $eid, $companyId, $eid, $companyId, $eid]);
            $myPendingRequests = (int)$pStmt->fetchColumn();

            $upStmt = $pdo->prepare(
                'SELECT ws.work_date, ws.scheduled_start, ws.scheduled_end, s.name AS shift_name
                 FROM work_schedules ws
                 JOIN shifts s ON s.company_id = ws.company_id AND s.id = ws.shift_id
                 WHERE ws.company_id = ? AND ws.employee_id = ? AND ws.work_date >= ? AND ws.status = "scheduled"
                 ORDER BY ws.work_date ASC, ws.scheduled_start ASC LIMIT 5'
            );
            $upStmt->execute([$companyId, $eid, $today]);
            $upcomingSchedules = $upStmt->fetchAll();

            $raStmt = $pdo->prepare(
                'SELECT work_date, check_in_at, check_out_at, late_minutes, worked_minutes, status
                 FROM attendances
                 WHERE company_id = ? AND employee_id = ?
                 ORDER BY work_date DESC, id DESC LIMIT 6'
            );
            $raStmt->execute([$companyId, $eid]);
            $recentMyAttendances = $raStmt->fetchAll();
        }

        // 2. Dedicated HR Interface
        if (Auth::isHr()) {
            $cStmt = $pdo->prepare(
                'SELECT
                    (SELECT COUNT(*) FROM employees WHERE company_id=? AND status="active") AS active_employees,
                    (SELECT COUNT(*) FROM employees WHERE company_id=? AND user_id IS NULL AND status="active") AS missing_account_employees,
                    (SELECT COUNT(*) FROM branches WHERE company_id=? AND status="active") AS active_branches,
                    (SELECT COUNT(*) FROM attendances WHERE company_id=? AND work_date=? AND check_in_at IS NOT NULL) AS checked_in_today,
                    (SELECT COUNT(*) FROM attendances WHERE company_id=? AND work_date=? AND late_minutes > 0) AS late_today,
                    (SELECT COUNT(*) FROM attendance_correction_requests WHERE company_id=? AND status="pending") AS pending_corrections,
                    (SELECT COUNT(*) FROM schedule_change_requests WHERE company_id=? AND status="pending") AS pending_schedule_changes,
                    (SELECT COUNT(*) FROM leave_requests WHERE company_id=? AND status="pending") AS pending_leaves,
                    (SELECT COUNT(*) FROM overtime_requests WHERE company_id=? AND status="pending") AS pending_overtime'
            );
            $cStmt->execute([
                $companyId, $companyId, $companyId,
                $companyId, $today, $companyId, $today,
                $companyId, $companyId, $companyId, $companyId,
            ]);
            $companyStats = $cStmt->fetch();

            $tStmt = $pdo->prepare(
                'SELECT a.*, e.employee_code, e.full_name, b.name AS branch_name
                 FROM attendances a
                 JOIN employees e ON e.company_id = a.company_id AND e.id = a.employee_id
                 JOIN branches b ON b.company_id = a.company_id AND b.id = a.branch_id
                 WHERE a.company_id = ? AND a.work_date = ?
                 ORDER BY a.updated_at DESC LIMIT 8'
            );
            $tStmt->execute([$companyId, $today]);
            $recentTeamAttendances = $tStmt->fetchAll();

            $this->view('dashboard/hr', compact(
                'user', 'companyStats', 'recentTeamAttendances',
                'myTodaySchedule', 'myTodayAttendance', 'myMonthSummary', 'myPendingRequests', 'recentNotifs'
            ));
            return;
        }

        // 3. Dedicated Employee Interface
        $this->view('dashboard/employee', compact(
            'user',
            'myTodaySchedule',
            'myTodayAttendance',
            'myMonthSummary',
            'myPendingRequests',
            'upcomingSchedules',
            'recentMyAttendances',
            'recentNotifs'
        ));
    }
}
