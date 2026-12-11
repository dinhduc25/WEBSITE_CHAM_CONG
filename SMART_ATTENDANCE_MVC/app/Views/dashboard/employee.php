<?php
$pageTitle = 'Không gian Nhân viên';
ob_start();
?>
<div class="role-hero role-hero-employee">
  <div>
    <div class="eyebrow">KHÔNG GIAN NHÂN VIÊN · SELF-SERVICE</div>
    <h1>Xin chào, <?= htmlspecialchars($user['name']) ?></h1>
    <p class="muted">
      <?= htmlspecialchars($user['company_name'] ?? '') ?>
      <?= !empty($user['employee_code']) ? ' · Mã NV: ' . htmlspecialchars($user['employee_code']) : '' ?>
    </p>
  </div>
  <div class="hero-actions">
    <a class="btn btn-primary btn-lg" href="/attendance/station">
      <?= !$myTodayAttendance ? 'Check-in ngay →' : (!$myTodayAttendance['check_out_at'] ? 'Check-out ngay →' : 'Mở Trạm chấm công →') ?>
    </a>
  </div>
</div>

<div class="grid-4" style="margin-bottom:20px;">
  <div class="kpi-card">
    <div class="kpi-label">Ca làm hôm nay (<?= date('d/m') ?>)</div>
    <div class="kpi-value" style="font-size:18px;margin-top:10px;">
      <?= $myTodaySchedule ? htmlspecialchars($myTodaySchedule['shift_name']) : 'Chưa có ca phân công' ?>
    </div>
    <div class="kpi-sub">
      <?= $myTodaySchedule ? substr($myTodaySchedule['start_time'], 0, 5) . ' - ' . substr($myTodaySchedule['end_time'], 0, 5) : 'Xem lịch làm việc của bạn' ?>
    </div>
  </div>
  <div class="kpi-card">
    <div class="kpi-label">Trạng thái hôm nay</div>
    <div class="kpi-value" style="font-size:18px;margin-top:10px;">
      <?php if (!$myTodayAttendance): ?>
        <span class="badge badge-warning">Chưa Check-in</span>
      <?php elseif (!$myTodayAttendance['check_out_at']): ?>
        <span class="badge">Đang làm (<?= substr((string)$myTodayAttendance['check_in_at'], 11, 5) ?>)</span>
      <?php else: ?>
        <span class="badge badge-success">Hoàn thành (<?= substr((string)$myTodayAttendance['check_in_at'], 11, 5) ?> - <?= substr((string)$myTodayAttendance['check_out_at'], 11, 5) ?>)</span>
      <?php endif; ?>
    </div>
    <div class="kpi-sub"><a href="/attendance/station">Đi tới trạm chấm công →</a></div>
  </div>
  <div class="kpi-card">
    <div class="kpi-label">Công tháng <?= date('m/Y') ?></div>
    <div class="kpi-value"><?= (int)$myMonthSummary['present'] ?> ngày</div>
    <div class="kpi-sub"><?= $myMonthSummary['worked_hours'] ?> giờ · Muộn <?= (int)$myMonthSummary['late'] ?> lần</div>
  </div>
  <div class="kpi-card">
    <div class="kpi-label">Đơn từ đang chờ duyệt</div>
    <div class="kpi-value"><?= (int)$myPendingRequests ?></div>
    <div class="kpi-sub">Sửa công, đổi lịch, nghỉ phép, OT</div>
  </div>
</div>

<div class="quick-hub" style="margin-bottom:20px;">
  <a class="hub-item" href="/attendance/station"><strong>Trạm chấm công</strong><span>Check-in / Check-out (GPS, Ảnh, Thủ công)</span></a>
  <a class="hub-item" href="/my-attendance"><strong>Lịch sử &amp; Sửa công</strong><span>Theo dõi công &amp; gửi đề xuất chỉnh giờ</span></a>
  <a class="hub-item" href="/leaves/my"><strong>Nghỉ phép &amp; Ngày lễ</strong><span>Xem số dư phép &amp; gửi đơn nghỉ</span></a>
  <a class="hub-item" href="/my-payslips"><strong>Phiếu lương của tôi</strong><span>Xem chi tiết thu nhập từng kỳ</span></a>
</div>

<div class="grid-2">
  <div class="panel">
    <div class="table-toolbar">
      <h2 style="margin:0;">Lịch làm việc sắp tới</h2>
      <a href="/my-schedule" class="btn btn-outline btn-sm">Tất cả lịch →</a>
    </div>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Ngày</th><th>Ca làm</th><th>Thời gian</th></tr></thead>
        <tbody>
        <?php foreach ($upcomingSchedules as $ws): ?>
          <tr>
            <td><strong><?= htmlspecialchars($ws['work_date']) ?></strong></td>
            <td><?= htmlspecialchars($ws['shift_name']) ?></td>
            <td><?= substr((string)$ws['scheduled_start'], 11, 5) ?> - <?= substr((string)$ws['scheduled_end'], 11, 5) ?></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$upcomingSchedules): ?><tr><td colspan="3" class="empty">Chưa có lịch ca sắp tới.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="panel">
    <div class="table-toolbar">
      <h2 style="margin:0;">Chấm công gần đây</h2>
      <a href="/my-attendance" class="btn btn-outline btn-sm">Lịch sử đầy đủ →</a>
    </div>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Ngày</th><th>Check-in</th><th>Check-out</th><th>Trạng thái</th></tr></thead>
        <tbody>
        <?php foreach ($recentMyAttendances as $a): ?>
          <tr>
            <td><strong><?= htmlspecialchars($a['work_date']) ?></strong></td>
            <td><?= $a['check_in_at'] ? substr((string)$a['check_in_at'], 11, 5) : '—' ?></td>
            <td><?= $a['check_out_at'] ? substr((string)$a['check_out_at'], 11, 5) : '—' ?></td>
            <td><span class="badge <?= $a['status'] === 'present' ? 'badge-success' : ($a['status'] === 'incomplete' ? 'badge-warning' : 'badge-danger') ?>"><?= htmlspecialchars($a['status']) ?></span></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$recentMyAttendances): ?><tr><td colspan="4" class="empty">Chưa có dữ liệu chấm công.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<div class="panel">
  <div class="table-toolbar">
    <h2 style="margin:0;">Thông báo mới nhất</h2>
    <a href="/notifications" class="btn btn-outline btn-sm">Xem tất cả →</a>
  </div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Tiêu đề</th><th>Nội dung</th><th>Thời gian</th><th>Trạng thái</th></tr></thead>
      <tbody>
      <?php foreach ($recentNotifs as $n): ?>
        <tr>
          <td><strong><?= htmlspecialchars($n['title']) ?></strong></td>
          <td style="white-space:normal;"><?= htmlspecialchars($n['message']) ?></td>
          <td><?= htmlspecialchars($n['created_at']) ?></td>
          <td><span class="badge <?= $n['read_at'] ? 'badge-muted' : 'badge-warning' ?>"><?= $n['read_at'] ? 'Đã đọc' : 'Mới' ?></span></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$recentNotifs): ?><tr><td colspan="4" class="empty">Không có thông báo mới.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php $content = ob_get_clean(); require dirname(__DIR__) . '/layouts/main.php'; ?>
