<?php
declare(strict_types=1);

use App\Core\Router;
use App\Controllers\AuthController;
use App\Controllers\DashboardController;
use App\Controllers\SuperAdminController;
use App\Controllers\CompanyController;
use App\Controllers\BranchController;
use App\Controllers\DepartmentController;
use App\Controllers\RoleController;
use App\Controllers\EmployeeController;
use App\Controllers\ShiftController;
use App\Controllers\WorkScheduleController;
use App\Controllers\ScheduleChangeController;
use App\Controllers\AttendanceController;
use App\Controllers\AttendanceCorrectionController;
use App\Controllers\LeaveController;
use App\Controllers\OvertimeController;
use App\Controllers\PayrollPolicyController;
use App\Controllers\PayrollController;
use App\Controllers\ReportController;
use App\Controllers\NotificationController;

$router = new Router();

// Main Home Portal & Auth
$router->get('/', [DashboardController::class, 'index']);
$router->get('/dashboard', [DashboardController::class, 'index']);
$router->get('/login', [AuthController::class, 'login']);
$router->post('/login', [AuthController::class, 'login']);
$router->get('/register', [AuthController::class, 'register']);
$router->post('/register', [AuthController::class, 'register']);
$router->post('/logout', [AuthController::class, 'logout']);
$router->get('/forgot-password', [AuthController::class, 'forgotPassword']);
$router->post('/forgot-password', [AuthController::class, 'forgotPassword']);
$router->get('/reset-password', [AuthController::class, 'resetPassword']);
$router->post('/reset-password', [AuthController::class, 'resetPassword']);
$router->get('/profile', [AuthController::class, 'profile']);
$router->post('/profile/password', [AuthController::class, 'changePassword']);

// Platform Super Admin
$router->get('/companies', [CompanyController::class, 'index']);
$router->post('/companies', [CompanyController::class, 'store']);
$router->post('/companies/status', [CompanyController::class, 'toggleStatus']);
$router->get('/platform/subscriptions', [SuperAdminController::class, 'subscriptions']);
$router->post('/platform/subscriptions', [SuperAdminController::class, 'saveSubscription']);
$router->get('/platform/users', [SuperAdminController::class, 'users']);
$router->post('/platform/users', [SuperAdminController::class, 'createUser']);
$router->post('/platform/users/status', [SuperAdminController::class, 'toggleUserStatus']);
$router->get('/platform/audit', [SuperAdminController::class, 'auditLogs']);
$router->get('/platform/settings', [SuperAdminController::class, 'settings']);
$router->post('/platform/settings', [SuperAdminController::class, 'saveSettings']);

// Company Settings & Organization
$router->get('/company/settings', [CompanyController::class, 'settings']);
$router->post('/company/settings', [CompanyController::class, 'updateSettings']);
$router->get('/branches', [BranchController::class, 'index']);
$router->post('/branches', [BranchController::class, 'store']);
$router->post('/branches/update', [BranchController::class, 'update']);
$router->post('/branches/locations', [BranchController::class, 'storeWorkLocation']);
$router->get('/departments', [DepartmentController::class, 'index']);
$router->post('/departments', [DepartmentController::class, 'storeDepartment']);
$router->post('/positions', [DepartmentController::class, 'storePosition']);
$router->get('/roles', [RoleController::class, 'index']);
$router->post('/roles/update', [RoleController::class, 'updateUserAccess']);

// Employees
$router->get('/employees', [EmployeeController::class, 'index']);
$router->post('/employees', [EmployeeController::class, 'store']);
$router->get('/employees/{id}', [EmployeeController::class, 'show']);
$router->post('/employees/{id}', [EmployeeController::class, 'update']);
$router->post('/employees/{id}/account', [EmployeeController::class, 'createAccount']);

// Shifts & Schedules
$router->get('/shifts', [ShiftController::class, 'index']);
$router->post('/shifts', [ShiftController::class, 'store']);
$router->get('/schedules', [WorkScheduleController::class, 'index']);
$router->post('/schedules/assign', [WorkScheduleController::class, 'assign']);
$router->post('/schedules/cancel', [WorkScheduleController::class, 'cancel']);
$router->get('/my-schedule', [WorkScheduleController::class, 'mySchedule']);
$router->get('/schedule-changes', [ScheduleChangeController::class, 'index']);
$router->post('/schedule-changes', [ScheduleChangeController::class, 'store']);
$router->post('/schedule-changes/review', [ScheduleChangeController::class, 'review']);

// Attendance & Corrections
$router->get('/attendance/station', [AttendanceController::class, 'station']);
$router->post('/attendance/punch', [AttendanceController::class, 'punch']);
$router->get('/my-attendance', [AttendanceController::class, 'myHistory']);
$router->get('/attendance/team', [AttendanceController::class, 'team']);
$router->get('/attendance/photo', [AttendanceController::class, 'viewPhoto']);
$router->get('/corrections', [AttendanceCorrectionController::class, 'index']);
$router->post('/corrections', [AttendanceCorrectionController::class, 'store']);
$router->post('/corrections/review', [AttendanceCorrectionController::class, 'review']);

// Leave, Overtime & Holidays
$router->get('/leaves/my', [LeaveController::class, 'myLeaves']);
$router->post('/leaves/my', [LeaveController::class, 'store']);
$router->post('/leaves/cancel', [LeaveController::class, 'cancel']);
$router->get('/leaves', [LeaveController::class, 'index']);
$router->post('/leaves/review', [LeaveController::class, 'review']);
$router->post('/leaves/types', [LeaveController::class, 'storeLeaveType']);
$router->post('/holidays', [LeaveController::class, 'storeHoliday']);

$router->get('/overtime/my', [OvertimeController::class, 'myOvertime']);
$router->post('/overtime/my', [OvertimeController::class, 'store']);
$router->get('/overtime', [OvertimeController::class, 'index']);
$router->post('/overtime/review', [OvertimeController::class, 'review']);

// Payroll Policies, Runs & Payslips
$router->get('/payroll/policies', [PayrollPolicyController::class, 'index']);
$router->post('/payroll/policies', [PayrollPolicyController::class, 'store']);
$router->get('/payroll', [PayrollController::class, 'index']);
$router->post('/payroll/generate', [PayrollController::class, 'generate']);
$router->post('/payroll/transition', [PayrollController::class, 'transition']);
$router->post('/payroll/bonus-penalty', [PayrollController::class, 'addBonusPenalty']);
$router->post('/payroll/adjustment', [PayrollController::class, 'postLockAdjustment']);
$router->get('/my-payslips', [PayrollController::class, 'myPayslips']);
$router->get('/payroll/payslip/{id}', [PayrollController::class, 'payslipDetail']);

// Reports, Notifications & Audit
$router->get('/reports', [ReportController::class, 'index']);
$router->get('/reports/export', [ReportController::class, 'exportCsv']);
$router->get('/audit-logs', [ReportController::class, 'auditLogs']);
$router->get('/notifications', [NotificationController::class, 'index']);
$router->post('/notifications/read', [NotificationController::class, 'markRead']);

return $router;
