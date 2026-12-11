<?php
use App\Core\Auth;
use App\Core\Csrf;
use App\Services\NotificationService;

$user = Auth::user();
$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$isActive = static fn(string $prefix): string => ($prefix === '/' ? $currentPath === '/' : str_starts_with($currentPath, $prefix)) ? 'active' : '';
$unreadCount = Auth::id() ? NotificationService::unreadCount((int)Auth::id()) : 0;

$roleThemeClass = 'role-employee';
$roleHeaderLabel = 'NHÂN VIÊN';
if (Auth::isSuperAdmin()) {
    $roleThemeClass = 'role-super-admin';
    $roleHeaderLabel = 'SUPER ADMIN';
} elseif (Auth::isCompanyAdmin()) {
    $roleThemeClass = 'role-admin';
    $roleHeaderLabel = 'ADMIN CÔNG TY';
} elseif (Auth::isHr()) {
    $roleThemeClass = 'role-hr';
    $roleHeaderLabel = 'PHÒNG NHÂN SỰ (HR)';
}
?>
<!doctype html>
<html lang="vi">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <title><?= htmlspecialchars(($pageTitle ?? '') ? $pageTitle . ' · SMART ATTENDANCE' : ($_ENV['APP_NAME'] ?? 'SMART ATTENDANCE')) ?></title>
  <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body class="<?= Auth::check() ? $roleThemeClass : 'auth-body' ?>">
<?php if (!Auth::check()): ?>
  <div class="auth-shell">
    <?= $content ?? '' ?>
  </div>
<?php else: ?>
<div class="sidebar-backdrop" id="sidebarBackdrop"></div>
<div class="app-shell <?= $roleThemeClass ?>">
  <aside class="sidebar" id="appSidebar">
    <div class="sidebar-brand">
      <a class="logo" href="/">
        <span class="logo-mark">SA</span>
        <span>SMART ATTENDANCE</span>
      </a>
      <div class="tenant-pill">
        <span><?= htmlspecialchars($user['company_name'] ?? 'Platform') ?></span>
        <span class="badge"><?= htmlspecialchars($user['company_code'] ?? 'SYS') ?></span>
      </div>
      <div class="role-pill-sidebar"><?= htmlspecialchars($roleHeaderLabel) ?></div>
    </div>

    <div class="nav-section">
      <div class="nav-section-title">Tổng quan</div>
      <a class="nav-link <?= $isActive('/') ?>" href="/">Trang chủ</a>
      <a class="nav-link <?= $isActive('/notifications') ?>" href="/notifications">Thông báo <?= $unreadCount > 0 ? "({$unreadCount})" : '' ?></a>
      <a class="nav-link <?= $isActive('/profile') ?>" href="/profile">Hồ sơ tài khoản</a>
    </div>

    <?php if (Auth::isSuperAdmin()): ?>
      <div class="nav-section">
        <div class="nav-section-title">Quản trị nền tảng</div>
        <a class="nav-link <?= $isActive('/companies') ?>" href="/companies">Công ty (Tenants)</a>
        <a class="nav-link <?= $isActive('/platform/subscriptions') ?>" href="/platform/subscriptions">Gói dịch vụ</a>
        <a class="nav-link <?= $isActive('/platform/users') ?>" href="/platform/users">Tài khoản nền tảng</a>
        <a class="nav-link <?= $isActive('/platform/audit') ?>" href="/platform/audit">Audit Log hệ thống</a>
        <a class="nav-link <?= $isActive('/platform/settings') ?>" href="/platform/settings">Cấu hình nền tảng</a>
      </div>
    <?php endif; ?>

    <?php if (Auth::isCompanyAdmin()): ?>
      <div class="nav-section">
        <div class="nav-section-title">Quản trị Công ty</div>
        <a class="nav-link <?= $isActive('/employees') ?>" href="/employees">Nhân sự &amp; Cấp TK/MK</a>
        <a class="nav-link <?= $isActive('/attendance/team') ?>" href="/attendance/team">Lịch sử chấm công NV</a>
        <a class="nav-link <?= $isActive('/branches') ?>" href="/branches">Cơ sở &amp; GPS 50m</a>
        <a class="nav-link <?= $isActive('/departments') ?>" href="/departments">Phòng ban &amp; Chức vụ</a>
        <a class="nav-link <?= $isActive('/roles') ?>" href="/roles">Phân quyền HR</a>
      </div>
      <div class="nav-section">
        <div class="nav-section-title">Lịch ca &amp; Phê duyệt</div>
        <a class="nav-link <?= $isActive('/shifts') ?>" href="/shifts">Ca làm việc</a>
        <a class="nav-link <?= $isActive('/schedules') ?>" href="/schedules">Phân lịch làm việc</a>
        <a class="nav-link <?= $isActive('/schedule-changes') ?>" href="/schedule-changes">Duyệt đổi lịch</a>
        <a class="nav-link <?= $isActive('/corrections') ?>" href="/corrections">Duyệt sửa giờ công</a>
        <a class="nav-link <?= $currentPath === '/leaves' ? 'active' : '' ?>" href="/leaves">Duyệt nghỉ phép &amp; Lễ</a>
        <a class="nav-link <?= $currentPath === '/overtime' ? 'active' : '' ?>" href="/overtime">Duyệt tăng ca</a>
      </div>
      <div class="nav-section">
        <div class="nav-section-title">Lương &amp; Báo cáo</div>
        <a class="nav-link <?= $isActive('/payroll/policies') ?>" href="/payroll/policies">Chính sách lương cơ sở</a>
        <a class="nav-link <?= $currentPath === '/payroll' ? 'active' : '' ?>" href="/payroll">Bảng lương &amp; Thưởng phạt</a>
        <a class="nav-link <?= $isActive('/reports') ?>" href="/reports">Báo cáo &amp; Xuất CSV</a>
        <a class="nav-link <?= $isActive('/company/settings') ?>" href="/company/settings">Thông tin công ty</a>
      </div>
    <?php endif; ?>

    <?php if (!Auth::isSuperAdmin() && !Auth::isCompanyAdmin() && Auth::hasAnyPermission([
        'employees.view', 'branches.manage', 'departments.manage', 'roles.assign',
        'shifts.manage', 'schedule_changes.review', 'attendance.view_team', 'corrections.review',
        'leaves.review', 'overtime.review', 'payroll.policies.manage', 'payroll.view', 'payroll.manage',
        'reports.view', 'company.profile.manage'
    ])): ?>
      <div class="nav-section">
        <div class="nav-section-title">Nghiệp vụ HR</div>
        <?php if (Auth::hasPermission('employees.view')): ?>
          <a class="nav-link <?= $isActive('/employees') ?>" href="/employees">Nhân sự &amp; Cấp TK/MK</a>
        <?php endif; ?>
        <?php if (Auth::hasPermission('attendance.view_team')): ?>
          <a class="nav-link <?= $isActive('/attendance/team') ?>" href="/attendance/team">Giám sát &amp; Lịch sử CC</a>
        <?php endif; ?>
        <?php if (Auth::hasPermission('shifts.manage')): ?>
          <a class="nav-link <?= $isActive('/shifts') ?>" href="/shifts">Ca làm việc</a>
          <a class="nav-link <?= $isActive('/schedules') ?>" href="/schedules">Phân lịch làm việc</a>
        <?php endif; ?>
        <?php if (Auth::hasPermission('schedule_changes.review')): ?>
          <a class="nav-link <?= $isActive('/schedule-changes') ?>" href="/schedule-changes">Duyệt đổi lịch</a>
        <?php endif; ?>
        <?php if (Auth::hasPermission('corrections.review')): ?>
          <a class="nav-link <?= $isActive('/corrections') ?>" href="/corrections">Duyệt sửa giờ công</a>
        <?php endif; ?>
        <?php if (Auth::hasPermission('leaves.review')): ?>
          <a class="nav-link <?= $currentPath === '/leaves' ? 'active' : '' ?>" href="/leaves">Duyệt nghỉ phép &amp; Lễ</a>
        <?php endif; ?>
        <?php if (Auth::hasPermission('overtime.review')): ?>
          <a class="nav-link <?= $currentPath === '/overtime' ? 'active' : '' ?>" href="/overtime">Duyệt tăng ca</a>
        <?php endif; ?>
        <?php if (Auth::hasPermission('branches.manage')): ?>
          <a class="nav-link <?= $isActive('/branches') ?>" href="/branches">Cơ sở &amp; GPS 50m</a>
        <?php endif; ?>
        <?php if (Auth::hasPermission('departments.manage')): ?>
          <a class="nav-link <?= $isActive('/departments') ?>" href="/departments">Phòng ban &amp; Chức vụ</a>
        <?php endif; ?>
        <?php if (Auth::hasPermission('payroll.policies.manage')): ?>
          <a class="nav-link <?= $isActive('/payroll/policies') ?>" href="/payroll/policies">Chính sách lương</a>
        <?php endif; ?>
        <?php if (Auth::hasAnyPermission(['payroll.view', 'payroll.manage'])): ?>
          <a class="nav-link <?= $currentPath === '/payroll' ? 'active' : '' ?>" href="/payroll">Bảng lương &amp; Thưởng phạt</a>
        <?php endif; ?>
        <?php if (Auth::hasPermission('reports.view')): ?>
          <a class="nav-link <?= $isActive('/reports') ?>" href="/reports">Báo cáo &amp; Xuất CSV</a>
        <?php endif; ?>
      </div>
    <?php endif; ?>

    <?php if (!Auth::isSuperAdmin() && !Auth::isCompanyAdmin() && Auth::employeeId()): ?>
      <div class="nav-section">
        <div class="nav-section-title"><?= Auth::isHr() ? 'Cá nhân (HR)' : 'Tự phục vụ Nhân viên' ?></div>
        <a class="nav-link <?= $isActive('/attendance/station') ?>" href="/attendance/station">Trạm chấm công</a>
        <a class="nav-link <?= $isActive('/my-attendance') ?>" href="/my-attendance">Lịch sử chấm công</a>
        <a class="nav-link <?= $isActive('/my-schedule') ?>" href="/my-schedule">Lịch làm việc của tôi</a>
        <a class="nav-link <?= $isActive('/leaves/my') ?>" href="/leaves/my">Nghỉ phép &amp; Ngày lễ</a>
        <a class="nav-link <?= $isActive('/overtime/my') ?>" href="/overtime/my">Đăng ký tăng ca</a>
        <a class="nav-link <?= $isActive('/my-payslips') ?>" href="/my-payslips">Phiếu lương của tôi</a>
      </div>
    <?php endif; ?>
  </aside>

  <div class="main-area">
    <header class="topbar">
      <div class="topbar-left">
        <button class="menu-toggle" id="sidebarToggle" type="button" aria-label="Mở menu">☰</button>
        <span class="role-badge-topbar"><?= htmlspecialchars($roleHeaderLabel) ?></span>
      </div>
      <div class="topbar-right">
        <a class="notif-btn" href="/notifications">
          <span>Thông báo</span>
          <?php if ($unreadCount > 0): ?><span class="notif-count"><?= $unreadCount ?></span><?php endif; ?>
        </a>
        <div class="user-chip">
          <div class="user-meta">
            <strong><?= htmlspecialchars($user['name']) ?></strong>
            <small><?= htmlspecialchars($user['email']) ?></small>
          </div>
          <form method="post" action="/logout" style="margin:0;">
            <?= Csrf::field() ?>
            <button class="btn btn-outline btn-sm" type="submit">Đăng xuất</button>
          </form>
        </div>
      </div>
    </header>

    <main class="page-content">
      <?php if (!empty($_SESSION['flash_success'])): ?>
        <div class="notice success"><?= htmlspecialchars($_SESSION['flash_success']); unset($_SESSION['flash_success']); ?></div>
      <?php endif; ?>
      <?php if (!empty($_SESSION['flash_error'])): ?>
        <div class="notice error"><?= htmlspecialchars($_SESSION['flash_error']); unset($_SESSION['flash_error']); ?></div>
      <?php endif; ?>
      <?= $content ?? '' ?>
    </main>

    <footer class="page-footer">
      SMART ATTENDANCE · Hệ thống Quản lý Nhân sự, Chấm công &amp; Tính lương
    </footer>

    <?php if (!Auth::isSuperAdmin() && !Auth::isCompanyAdmin() && Auth::employeeId()): ?>
    <nav class="mobile-bottom-nav" aria-label="Điều hướng nhanh điện thoại">
      <a class="<?= $currentPath === '/' ? 'active' : '' ?>" href="/"><span>Trang chủ</span></a>
      <a class="<?= str_starts_with($currentPath, '/attendance/station') ? 'active' : '' ?>" href="/attendance/station"><span>Chấm công</span></a>
      <a class="<?= str_starts_with($currentPath, '/my-attendance') ? 'active' : '' ?>" href="/my-attendance"><span>Lịch sử</span></a>
      <a class="<?= str_starts_with($currentPath, '/my-schedule') ? 'active' : '' ?>" href="/my-schedule"><span>Lịch ca</span></a>
      <a class="<?= str_starts_with($currentPath, '/my-payslips') ? 'active' : '' ?>" href="/my-payslips"><span>Lương</span></a>
    </nav>
    <?php elseif (Auth::isCompanyAdmin()): ?>
    <nav class="mobile-bottom-nav" aria-label="Điều hướng nhanh Admin">
      <a class="<?= $currentPath === '/' ? 'active' : '' ?>" href="/"><span>Tổng quan</span></a>
      <a class="<?= str_starts_with($currentPath, '/attendance/team') ? 'active' : '' ?>" href="/attendance/team"><span>Lịch sử CC</span></a>
      <a class="<?= str_starts_with($currentPath, '/employees') ? 'active' : '' ?>" href="/employees"><span>Nhân sự</span></a>
      <a class="<?= str_starts_with($currentPath, '/payroll') ? 'active' : '' ?>" href="/payroll"><span>Bảng lương</span></a>
      <a class="<?= str_starts_with($currentPath, '/reports') ? 'active' : '' ?>" href="/reports"><span>Báo cáo</span></a>
    </nav>
    <?php endif; ?>
  </div>
</div>
<?php endif; ?>
<script src="/assets/js/app.js"></script>
</body>
</html>
