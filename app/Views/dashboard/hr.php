<?php
use App\Core\Auth;
$pageTitle = 'Bảng điều khiển HR';
ob_start();
?>
<div class="role-hero role-hero-hr">
  <div>
    <div class="eyebrow">KHÔNG GIAN NHÂN SỰ · HR WORKSPACE</div>
    <h1>Xin chào, <?= htmlspecialchars($user['name']) ?></h1>
    <p class="muted">
      <?= htmlspecialchars($user['company_name'] ?? '') ?> · Quản lý hồ sơ nhân viên, cấp TK/MK đồng bộ với Admin, điều phối lịch ca và phê duyệt đơn từ.
    </p>
  </div>
  <div class="hero-actions">
    <?php if (Auth::hasPermission('employees.manage')): ?>
      <a class="btn btn-success" href="/employees">+ Thêm nhân viên &amp; TK/MK</a>
    <?php endif; ?>
    <?php if (Auth::employeeId()): ?>
      <a class="btn btn-primary" href="/attendance/station">Trạm chấm công cá nhân →</a>
    <?php endif; ?>
  </div>
</div>

<div class="grid-4" style="margin-bottom:20px;">
  <div class="kpi-card">
    <div class="kpi-label">Nhân sự công ty</div>
    <div class="kpi-value"><?= (int)$companyStats['active_employees'] ?></div>
    <div class="kpi-sub">
      <?= (int)$companyStats['active_branches'] ?> cơ sở ·
      <?= (int)$companyStats['missing_account_employees'] > 0 ? '<a href="/employees">' . (int)$companyStats['missing_account_employees'] . ' chưa có TK</a>' : 'Đủ tài khoản' ?>
    </div>
  </div>
  <div class="kpi-card">
    <div class="kpi-label">Đã Check-in hôm nay</div>
    <div class="kpi-value" style="color:var(--success);"><?= (int)$companyStats['checked_in_today'] ?></div>
    <div class="kpi-sub">Đi muộn: <?= (int)$companyStats['late_today'] ?> lượt</div>
  </div>
  <div class="kpi-card">
    <div class="kpi-label">Chờ duyệt Sửa công / Đổi ca</div>
    <div class="kpi-value" style="color:var(--warning);"><?= (int)$companyStats['pending_corrections'] + (int)$companyStats['pending_schedule_changes'] ?></div>
    <div class="kpi-sub">Sửa công: <?= (int)$companyStats['pending_corrections'] ?> · Đổi ca: <?= (int)$companyStats['pending_schedule_changes'] ?></div>
  </div>
  <div class="kpi-card">
    <div class="kpi-label">Chờ duyệt Phép / Tăng ca</div>
    <div class="kpi-value" style="color:var(--primary);"><?= (int)$companyStats['pending_leaves'] + (int)$companyStats['pending_overtime'] ?></div>
    <div class="kpi-sub">Nghỉ phép: <?= (int)$companyStats['pending_leaves'] ?> · OT: <?= (int)$companyStats['pending_overtime'] ?></div>
  </div>
</div>

<div class="quick-hub" style="margin-bottom:20px;">
  <?php if (Auth::hasPermission('employees.view')): ?>
    <a class="hub-item" href="/employees"><strong>Nhân sự &amp; Cấp TK/MK</strong><span>Tạo hồ sơ &amp; đồng bộ thông báo Admin</span></a>
  <?php endif; ?>
  <?php if (Auth::hasPermission('shifts.manage')): ?>
    <a class="hub-item" href="/schedules"><strong>Phân lịch làm việc</strong><span>Sắp xếp ca làm theo tuần/tháng</span></a>
  <?php endif; ?>
  <?php if (Auth::hasPermission('attendance.view_team')): ?>
    <a class="hub-item" href="/attendance/team"><strong>Giám sát chấm công</strong><span>Theo dõi check-in, ảnh &amp; GPS</span></a>
  <?php endif; ?>
  <?php if (Auth::hasPermission('corrections.review')): ?>
    <a class="hub-item" href="/corrections"><strong>Duyệt sửa giờ công</strong><span><?= (int)$companyStats['pending_corrections'] ?> yêu cầu chờ xử lý</span></a>
  <?php endif; ?>
</div>

<?php if (Auth::employeeId()): ?>
<div class="panel" style="border-left:4px solid var(--success);">
  <div class="table-toolbar" style="margin-bottom:0;">
    <div>
      <div class="eyebrow">CHẤM CÔNG CÁ NHÂN CỦA HR</div>
      <h3 style="margin:4px 0;">
        Ca hôm nay: <?= $myTodaySchedule ? htmlspecialchars($myTodaySchedule['shift_name']) . ' (' . substr($myTodaySchedule['start_time'], 0, 5) . ' - ' . substr($myTodaySchedule['end_time'], 0, 5) . ')' : 'Không có ca cố định' ?>
      </h3>
      <p class="muted">
        <?php if (!$myTodayAttendance): ?>
          Trạng thái: Chưa Check-in · Công tháng <?= date('m/Y') ?>: <?= (int)$myMonthSummary['present'] ?> ngày (<?= $myMonthSummary['worked_hours'] ?> giờ)
        <?php elseif (!$myTodayAttendance['check_out_at']): ?>
          Đang làm việc từ <?= substr((string)$myTodayAttendance['check_in_at'], 11, 5) ?> · Công tháng: <?= (int)$myMonthSummary['present'] ?> ngày
        <?php else: ?>
          Đã hoàn thành (<?= substr((string)$myTodayAttendance['check_in_at'], 11, 5) ?> - <?= substr((string)$myTodayAttendance['check_out_at'], 11, 5) ?>) · Công tháng: <?= (int)$myMonthSummary['present'] ?> ngày
        <?php endif; ?>
      </p>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
      <a class="btn btn-primary btn-sm" href="/attendance/station">Vào trạm chấm công</a>
      <a class="btn btn-outline btn-sm" href="/my-payslips">Phiếu lương của tôi</a>
    </div>
  </div>
</div>
<?php endif; ?>

<div class="grid-2">
  <div class="panel">
    <div class="table-toolbar">
      <h2 style="margin:0;">Hoạt động chấm công hôm nay</h2>
      <a href="/attendance/team" class="btn btn-outline btn-sm">Xem chi tiết →</a>
    </div>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Mã NV</th><th>Nhân viên</th><th>Check-in</th><th>Check-out</th><th>Trạng thái</th></tr></thead>
        <tbody>
        <?php foreach ($recentTeamAttendances as $row): ?>
          <tr>
            <td><?= htmlspecialchars($row['employee_code']) ?></td>
            <td><strong><?= htmlspecialchars($row['full_name']) ?></strong><br><small class="muted"><?= htmlspecialchars($row['branch_name']) ?></small></td>
            <td><?= $row['check_in_at'] ? substr((string)$row['check_in_at'], 11, 5) : '—' ?></td>
            <td><?= $row['check_out_at'] ? substr((string)$row['check_out_at'], 11, 5) : '—' ?></td>
            <td><span class="badge <?= $row['status'] === 'present' ? 'badge-success' : ($row['status'] === 'incomplete' ? 'badge-warning' : 'badge-danger') ?>"><?= htmlspecialchars($row['status']) ?></span></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$recentTeamAttendances): ?><tr><td colspan="5" class="empty">Hôm nay chưa có dữ liệu chấm công.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="panel">
    <div class="table-toolbar">
      <h2 style="margin:0;">Thông báo mới nhất</h2>
      <a href="/notifications" class="btn btn-outline btn-sm">Xem tất cả →</a>
    </div>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Tiêu đề</th><th>Nội dung</th><th>Trạng thái</th></tr></thead>
        <tbody>
        <?php foreach ($recentNotifs as $n): ?>
          <tr>
            <td><strong><?= htmlspecialchars($n['title']) ?></strong><br><small class="muted"><?= htmlspecialchars($n['created_at']) ?></small></td>
            <td style="white-space:normal;">
              <?= htmlspecialchars($n['message']) ?>
              <?php if (!empty($n['link'])): ?> <a href="<?= htmlspecialchars($n['link']) ?>">Xem →</a><?php endif; ?>
            </td>
            <td><span class="badge <?= $n['read_at'] ? 'badge-muted' : 'badge-warning' ?>"><?= $n['read_at'] ? 'Đã đọc' : 'Mới' ?></span></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$recentNotifs): ?><tr><td colspan="3" class="empty">Không có thông báo mới.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php $content = ob_get_clean(); require dirname(__DIR__) . '/layouts/main.php'; ?>
