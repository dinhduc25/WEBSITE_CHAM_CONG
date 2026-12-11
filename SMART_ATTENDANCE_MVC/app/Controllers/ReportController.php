<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;
use App\Models\Branch;

final class ReportController extends Controller
{
    public function index(): void
    {
        $companyId = Auth::requireTenant();
        Auth::requirePermission('reports.view');

        $month = $this->queryInt('month', (int)date('n')) ?? (int)date('n');
        $year = $this->queryInt('year', (int)date('Y')) ?? (int)date('Y');
        $branchId = $this->queryInt('branch_id');
        $from = sprintf('%04d-%02d-01', $year, $month);
        $to = date('Y-m-t', strtotime($from));

        $pdo = Database::connection();

        $sql = 'SELECT e.id AS employee_id, e.employee_code, e.full_name, b.name AS branch_name,
                       COUNT(DISTINCT CASE WHEN a.check_in_at IS NOT NULL THEN a.work_date END) AS worked_days,
                       SUM(CASE WHEN a.late_minutes > 0 THEN 1 ELSE 0 END) AS late_count,
                       COALESCE(SUM(a.late_minutes), 0) AS total_late_minutes,
                       SUM(CASE WHEN a.early_leave_minutes > 0 THEN 1 ELSE 0 END) AS early_count,
                       COALESCE(SUM(a.early_leave_minutes), 0) AS total_early_minutes,
                       COALESCE(SUM(a.worked_minutes), 0) AS total_worked_minutes,
                       (SELECT COALESCE(SUM(lr.total_days), 0) FROM leave_requests lr WHERE lr.company_id = e.company_id AND lr.employee_id = e.id AND lr.status = "approved" AND DATE(lr.start_at) BETWEEN ? AND ?) AS approved_leave_days,
                       (SELECT COALESCE(SUM(COALESCE(ot.approved_minutes, ot.requested_minutes)), 0) FROM overtime_requests ot WHERE ot.company_id = e.company_id AND ot.employee_id = e.id AND ot.status = "approved" AND ot.work_date BETWEEN ? AND ?) AS approved_ot_minutes
                FROM employees e
                JOIN branches b ON b.company_id = e.company_id AND b.id = e.branch_id
                LEFT JOIN attendances a ON a.company_id = e.company_id AND a.employee_id = e.id AND a.work_date BETWEEN ? AND ?
                WHERE e.company_id = ?';
        $params = [$from, $to, $from, $to, $from, $to, $companyId];

        if ($branchId !== null) {
            $sql .= ' AND e.branch_id = ?';
            $params[] = $branchId;
        }
        $sql .= ' GROUP BY e.id, e.employee_code, e.full_name, b.name ORDER BY e.employee_code ASC';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $timesheet = $stmt->fetchAll();

        $branches = (new Branch())->allForCompany($companyId);
        $this->view('reports/index', compact('timesheet', 'branches', 'month', 'year', 'branchId'));
    }

    public function exportCsv(): void
    {
        $companyId = Auth::requireTenant();
        Auth::requirePermission('reports.view');

        $month = $this->queryInt('month', (int)date('n')) ?? (int)date('n');
        $year = $this->queryInt('year', (int)date('Y')) ?? (int)date('Y');
        $from = sprintf('%04d-%02d-01', $year, $month);
        $to = date('Y-m-t', strtotime($from));

        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'SELECT e.employee_code, e.full_name, b.name AS branch_name,
                    COUNT(DISTINCT CASE WHEN a.check_in_at IS NOT NULL THEN a.work_date END) AS worked_days,
                    COALESCE(SUM(a.late_minutes), 0) AS total_late_minutes,
                    COALESCE(SUM(a.early_leave_minutes), 0) AS total_early_minutes,
                    ROUND(COALESCE(SUM(a.worked_minutes), 0) / 60, 2) AS total_worked_hours
             FROM employees e
             JOIN branches b ON b.company_id = e.company_id AND b.id = e.branch_id
             LEFT JOIN attendances a ON a.company_id = e.company_id AND a.employee_id = e.id AND a.work_date BETWEEN ? AND ?
             WHERE e.company_id = ?
             GROUP BY e.id, e.employee_code, e.full_name, b.name
             ORDER BY e.employee_code ASC'
        );
        $stmt->execute([$from, $to, $companyId]);
        $rows = $stmt->fetchAll();

        header('Content-Type: text/csv; charset=utf-8');
        header("Content-Disposition: attachment; filename=\"timesheet_{$year}_{$month}.csv\"");
        echo "\xEF\xBB\xBF"; // UTF-8 BOM for Excel
        $out = fopen('php://output', 'w');
        fputcsv($out, ['Mã NV', 'Họ tên', 'Cơ sở', 'Ngày công', 'Phút đi muộn', 'Phút về sớm', 'Tổng giờ làm']);
        foreach ($rows as $r) {
            fputcsv($out, [
                $r['employee_code'], $r['full_name'], $r['branch_name'],
                $r['worked_days'], $r['total_late_minutes'], $r['total_early_minutes'], $r['total_worked_hours'],
            ]);
        }
        fclose($out);
        exit;
    }

    public function auditLogs(): void
    {
        $companyId = Auth::requireTenant();
        if (Auth::isCompanyAdmin()) {
            Auth::forbidden('Trang quản trị Admin không sử dụng chức năng nhật ký.');
        }
        Auth::requirePermission('audit.view');

        $stmt = Database::connection()->prepare(
            'SELECT a.*, u.name AS actor_name, u.email AS actor_email
             FROM audit_logs a
             LEFT JOIN users u ON u.id = a.actor_user_id
             WHERE a.company_id = ?
             ORDER BY a.id DESC LIMIT 150'
        );
        $stmt->execute([$companyId]);
        $logs = $stmt->fetchAll();

        $this->view('reports/audit', compact('logs'));
    }
}
