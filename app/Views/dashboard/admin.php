<?php
$pageTitle = 'Bảng điều khiển Admin';
ob_start();
?>
<div class="role-hero role-hero-admin">
  <div>
    <div class="eyebrow">KHÔNG GIAN QUẢN TRỊ · COMPANY ADMIN</div>
    <h1>Xin chào, <?= htmlspecialchars($user['name']) ?></h1>
    <p class="muted">
      <?= htmlspecialchars($user['company_name'] ?? '') ?> · Quản lý nhân sự, cấp tài khoản, phân quyền HR và theo dõi lịch sử chấm công từng nhân viên.
    </p>
  </div>
  <div class="hero-actions">
    <a class="btn btn-primary" href="/attendance/team">Quản lý lịch sử chấm công NV →</a>
    <a class="btn btn-outline" href="/employees">+ Nhân sự &amp; Cấp TK/MK</a>
  </div>
</div>

<div class="grid-4" style="margin-bottom:20px;">
  <div class="kpi-card">
    <div class="kpi-label">Nhân sự đang hoạt động</div>
    <div class="kpi-value"><?= (int)$companyStats['active_employees'] ?></div>
    <div class="kpi-sub">
      <?= (int)$companyStats['active_branches'] ?> cơ sở ·
      <?php if ((int)$companyStats['missing_account_employees'] > 0): ?>
        <a href="/employees" style="color:var(--warning);font-weight:600;"><?= (int)$companyStats['missing_account_employees'] ?> chưa có TK</a>
      <?php else: ?>
        Đã cấp đủ tài khoản
      <?php endif; ?>
    </div>
  </div>
  <div class="kpi-card">
    <div class="kpi-label">Check-in hôm nay (<?= date('d/m') ?>)</div>
    <div class="kpi-value" style="color:var(--success);"><?= (int)$companyStats['checked_in_today'] ?></div>
    <div class="kpi-sub">Đi muộn: <?= (int)$companyStats['late_today'] ?> lượt</div>
  </div>
  <div class="kpi-card">
    <div class="kpi-label">Chờ duyệt Công / Đổi lịch</div>
    <div class="kpi-value" style="color:var(--warning);"><?= (int)$companyStats['pending_corrections'] + (int)$companyStats['pending_schedule_changes'] ?></div>
    <div class="kpi-sub"><a href="/corrections">Sửa công: <?= (int)$companyStats['pending_corrections'] ?></a> · <a href="/schedule-changes">Đổi lịch: <?= (int)$companyStats['pending_schedule_changes'] ?></a></div>
  </div>
  <div class="kpi-card">
    <div class="kpi-label">Chờ duyệt Phép / Tăng ca</div>
    <div class="kpi-value" style="color:var(--primary);"><?= (int)$companyStats['pending_leaves'] + (int)$companyStats['pending_overtime'] ?></div>
    <div class="kpi-sub"><a href="/leaves">Nghỉ phép: <?= (int)$companyStats['pending_leaves'] ?></a> · <a href="/overtime">OT: <?= (int)$companyStats['pending_overtime'] ?></a></div>
  </div>
</div>

<div class="quick-hub" style="margin-bottom:20px;">
  <a class="hub-item" href="/attendance/team">
    <strong>Lịch sử chấm công NV</strong>
    <span>Tra cứu theo từng nhân viên &amp; tháng</span>
  </a>
  <a class="hub-item" href="/employees">
    <strong>Nhân sự &amp; Cấp TK/MK</strong>
    <span>Tạo hồ sơ, tài khoản &amp; chống trùng</span>
  </a>
  <a class="hub-item" href="/roles">
    <strong>Phân quyền HR</strong>
    <span>Cấp vai trò &amp; phạm vi cơ sở</span>
  </a>
  <a class="hub-item" href="/payroll">
    <strong>Bảng lương &amp; Chính sách</strong>
    <span>Tính lương, duyệt &amp; khóa kỳ</span>
  </a>
</div>

<div class="panel">
  <div class="table-toolbar">
    <div>
      <h2 style="margin:0;">Quản lý lịch sử chấm công từng nhân viên (Tháng <?= date('m/Y') ?>)</h2>
      <small class="muted">Chọn từng nhân viên để xem toàn bộ lịch sử check-in/check-out, ảnh xác thực và số giờ làm.</small>
    </div>
    <a href="/attendance/team" class="btn btn-outline btn-sm">Mở trang tra cứu đầy đủ →</a>
  </div>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Mã NV</th>
          <th>Nhân viên</th>
          <th>Cơ sở</th>
          <th>Tài khoản</th>
          <th>Ngày công tháng</th>
          <th>Tổng giờ làm</th>
          <th>Đi muộn</th>
          <th>Lịch sử chấm công</th>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($employeeAttendanceOverview as $emp): ?>
        <tr>
          <td><strong><?= htmlspecialchars($emp['employee_code']) ?></strong></td>
          <td><a href="/employees/<?= (int)$emp['id'] ?>"><strong><?= htmlspecialchars($emp['full_name']) ?></strong></a></td>
          <td><?= htmlspecialchars($emp['branch_name']) ?></td>
          <td>
            <?php if (!empty($emp['user_id'])): ?>
              <span class="badge badge-success">Đã cấp TK</span><br>
              <small class="muted"><?= htmlspecialchars($emp['email'] ?? '') ?></small>
            <?php else: ?>
              <a class="badge badge-warning" href="/employees/<?= (int)$emp['id'] ?>#account-box">+ Cấp TK/MK</a>
            <?php endif; ?>
          </td>
          <td><strong><?= (int)$emp['month_days'] ?></strong> ngày</td>
          <td><?= round(((int)$emp['month_worked_minutes']) / 60, 1) ?> giờ</td>
          <td><?= (int)$emp['month_late_count'] ?> lần</td>
          <td>
            <a class="btn btn-primary btn-sm" href="/attendance/team?employee_id=<?= (int)$emp['id'] ?>&month=<?= date('n') ?>&year=<?= date('Y') ?>">
              Xem lịch sử →
            </a>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$employeeAttendanceOverview): ?>
        <tr><td colspan="8" class="empty">Chưa có nhân viên nào. <a href="/employees">Thêm nhân viên ngay →</a></td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="grid-2">
  <div class="panel">
    <div class="table-toolbar">
      <h2 style="margin:0;">Chấm công nhân viên hôm nay</h2>
      <a href="/attendance/team?date=<?= date('Y-m-d') ?>" class="btn btn-outline btn-sm">Chi tiết ngày →</a>
    </div>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Nhân viên</th><th>Check-in</th><th>Check-out</th><th>Trạng thái</th></tr></thead>
        <tbody>
        <?php foreach ($recentTeamAttendances as $row): ?>
          <tr>
            <td><strong><?= htmlspecialchars($row['full_name']) ?></strong><br><small class="muted"><?= htmlspecialchars($row['employee_code']) ?> · <?= htmlspecialchars($row['branch_name']) ?></small></td>
            <td><?= $row['check_in_at'] ? substr((string)$row['check_in_at'], 11, 5) : '—' ?></td>
            <td><?= $row['check_out_at'] ? substr((string)$row['check_out_at'], 11, 5) : '—' ?></td>
            <td><span class="badge <?= $row['status'] === 'present' ? 'badge-success' : ($row['status'] === 'incomplete' ? 'badge-warning' : 'badge-danger') ?>"><?= htmlspecialchars($row['status']) ?></span></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$recentTeamAttendances): ?><tr><td colspan="4" class="empty">Hôm nay chưa có lượt chấm công nào.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="panel">
    <div class="table-toolbar">
      <h2 style="margin:0;">Thông báo hệ thống</h2>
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
              <?php if (!empty($n['link'])): ?> <a href="<?= htmlspecialchars($n['link']) ?>">Mở →</a><?php endif; ?>
            </td>
            <td><span class="badge <?= $n['read_at'] ? 'badge-muted' : 'badge-warning' ?>"><?= $n['read_at'] ? 'Đã đọc' : 'Mới' ?></span></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$recentNotifs): ?><tr><td colspan="3" class="empty">Chưa có thông báo mới.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php $content = ob_get_clean(); require dirname(__DIR__) . '/layouts/main.php'; ?>
