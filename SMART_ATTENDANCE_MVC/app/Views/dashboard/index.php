<?php
use App\Core\Auth;
$pageTitle = 'Tổng quan';
ob_start();
?>
<div class="page-header">
  <div>
    <div class="eyebrow">BẢNG ĐIỀU KHIỂN</div>
    <h1>Xin chào, <?= htmlspecialchars($user['name']) ?></h1>
    <p class="muted">
      <?= Auth::isSuperAdmin() ? 'Quản trị toàn nền tảng Smart Attendance Multi-Tenant.' : htmlspecialchars($user['company_name'] ?? '') . ' · Không gian làm việc cô lập theo doanh nghiệp.' ?>
    </p>
  </div>
  <?php if (!Auth::isSuperAdmin() && Auth::employeeId()): ?>
    <a class="btn btn-primary" href="/attendance/station">Mở Trạm chấm công →</a>
  <?php endif; ?>
</div>

<?php if (Auth::isSuperAdmin()): ?>
  <div class="grid-4" style="margin-bottom:20px;">
    <div class="kpi-card"><div class="kpi-label">Tổng công ty</div><div class="kpi-value"><?= (int)$stats['companies_total'] ?></div><div class="kpi-sub"><?= (int)$stats['companies_active'] ?> đang hoạt động</div></div>
    <div class="kpi-card"><div class="kpi-label">Gói dịch vụ hiệu lực</div><div class="kpi-value"><?= (int)$stats['active_subs'] ?></div><div class="kpi-sub">Active / Trial</div></div>
    <div class="kpi-card"><div class="kpi-label">Tổng tài khoản</div><div class="kpi-value"><?= (int)$stats['users_total'] ?></div><div class="kpi-sub">Trên toàn nền tảng</div></div>
    <div class="kpi-card"><div class="kpi-label">Tổng hồ sơ nhân sự</div><div class="kpi-value"><?= (int)$stats['employees_total'] ?></div><div class="kpi-sub">Thuộc các tenant</div></div>
  </div>

  <div class="grid-2">
    <div class="panel">
      <div class="table-toolbar"><h2>Công ty mới tạo</h2><a href="/companies" class="btn btn-outline btn-sm">Quản lý →</a></div>
      <div class="table-wrap">
        <table>
          <thead><tr><th>Tên công ty</th><th>Mã</th><th>Trạng thái</th></tr></thead>
          <tbody>
          <?php foreach ($recentCompanies as $c): ?>
            <tr>
              <td><strong><?= htmlspecialchars($c['name']) ?></strong></td>
              <td><span class="badge"><?= htmlspecialchars($c['code']) ?></span></td>
              <td><span class="badge <?= $c['status'] === 'active' ? 'badge-success' : 'badge-danger' ?>"><?= htmlspecialchars($c['status']) ?></span></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

    <div class="panel">
      <div class="table-toolbar"><h2>Nhật ký nền tảng gần đây</h2><a href="/platform/audit" class="btn btn-outline btn-sm">Xem tất cả →</a></div>
      <div class="table-wrap">
        <table>
          <thead><tr><th>Thời gian</th><th>Tác nhân</th><th>Hành động</th><th>Công ty</th></tr></thead>
          <tbody>
          <?php foreach ($recentAudits as $a): ?>
            <tr>
              <td><?= htmlspecialchars($a['created_at']) ?></td>
              <td><?= htmlspecialchars($a['actor_name'] ?? 'System') ?></td>
              <td><span class="badge"><?= htmlspecialchars($a['action']) ?></span></td>
              <td><?= htmlspecialchars($a['company_name'] ?? 'Platform') ?></td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$recentAudits): ?><tr><td colspan="4" class="empty">Chưa có sự kiện nào.</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

<?php else: ?>

  <?php if (Auth::employeeId()): ?>
    <div class="grid-4" style="margin-bottom:20px;">
      <div class="kpi-card">
        <div class="kpi-label">Ca làm hôm nay (<?= date('d/m') ?>)</div>
        <div class="kpi-value" style="font-size:18px;margin-top:10px;">
          <?= $myTodaySchedule ? htmlspecialchars($myTodaySchedule['shift_name']) : 'Không có ca phân công' ?>
        </div>
        <div class="kpi-sub">
          <?= $myTodaySchedule ? substr($myTodaySchedule['start_time'], 0, 5) . ' - ' . substr($myTodaySchedule['end_time'], 0, 5) : 'Có thể chấm công nếu cơ sở cho phép' ?>
        </div>
      </div>
      <div class="kpi-card">
        <div class="kpi-label">Trạng thái chấm công hôm nay</div>
        <div class="kpi-value" style="font-size:18px;margin-top:10px;">
          <?php if (!$myTodayAttendance): ?>
            <span class="badge badge-warning">Chưa Check-in</span>
          <?php elseif (!$myTodayAttendance['check_out_at']): ?>
            <span class="badge">Đang làm việc (<?= substr((string)$myTodayAttendance['check_in_at'], 11, 5) ?>)</span>
          <?php else: ?>
            <span class="badge badge-success">Hoàn thành (<?= substr((string)$myTodayAttendance['check_in_at'], 11, 5) ?> - <?= substr((string)$myTodayAttendance['check_out_at'], 11, 5) ?>)</span>
          <?php endif; ?>
        </div>
        <div class="kpi-sub"><a href="/attendance/station">Vào trạm chấm công</a></div>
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
  <?php endif; ?>

  <?php if ($companyStats): ?>
    <div class="panel">
      <h2>Tổng quan vận hành công ty hôm nay (<?= date('d/m/Y') ?>)</h2>
      <div class="grid-4" style="margin-bottom:16px;">
        <div class="kpi-card"><div class="kpi-label">Nhân sự đang làm việc</div><div class="kpi-value"><?= (int)$companyStats['active_employees'] ?></div><div class="kpi-sub"><?= (int)$companyStats['active_branches'] ?> cơ sở</div></div>
        <div class="kpi-card"><div class="kpi-label">Đã Check-in hôm nay</div><div class="kpi-value" style="color:var(--success);"><?= (int)$companyStats['checked_in_today'] ?></div><div class="kpi-sub">Đi muộn: <?= (int)$companyStats['late_today'] ?></div></div>
        <div class="kpi-card"><div class="kpi-label">Chờ duyệt Sửa công / Đổi lịch</div><div class="kpi-value" style="color:var(--warning);"><?= (int)$companyStats['pending_corrections'] + (int)$companyStats['pending_schedule_changes'] ?></div><div class="kpi-sub">Sửa công: <?= (int)$companyStats['pending_corrections'] ?> · Đổi lịch: <?= (int)$companyStats['pending_schedule_changes'] ?></div></div>
        <div class="kpi-card"><div class="kpi-label">Chờ duyệt Phép / Tăng ca</div><div class="kpi-value" style="color:var(--primary);"><?= (int)$companyStats['pending_leaves'] + (int)$companyStats['pending_overtime'] ?></div><div class="kpi-sub">Nghỉ phép: <?= (int)$companyStats['pending_leaves'] ?> · OT: <?= (int)$companyStats['pending_overtime'] ?></div></div>
      </div>

      <h3>Hoạt động chấm công hôm nay</h3>
      <div class="table-wrap">
        <table>
          <thead><tr><th>Mã NV</th><th>Nhân viên</th><th>Cơ sở</th><th>Check-in</th><th>Check-out</th><th>Muộn (p)</th><th>Trạng thái</th></tr></thead>
          <tbody>
          <?php foreach ($recentTeamAttendances as $row): ?>
            <tr>
              <td><?= htmlspecialchars($row['employee_code']) ?></td>
              <td><strong><?= htmlspecialchars($row['full_name']) ?></strong></td>
              <td><?= htmlspecialchars($row['branch_name']) ?></td>
              <td><?= htmlspecialchars($row['check_in_at'] ?? '—') ?></td>
              <td><?= htmlspecialchars($row['check_out_at'] ?? '—') ?></td>
              <td><?= (int)$row['late_minutes'] ?></td>
              <td><span class="badge <?= $row['status'] === 'present' ? 'badge-success' : ($row['status'] === 'incomplete' ? 'badge-warning' : 'badge-danger') ?>"><?= htmlspecialchars($row['status']) ?></span></td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$recentTeamAttendances): ?><tr><td colspan="7" class="empty">Hôm nay chưa có dữ liệu chấm công.</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  <?php endif; ?>

  <div class="panel">
    <div class="table-toolbar"><h2>Thông báo mới nhất</h2><a href="/notifications" class="btn btn-outline btn-sm">Xem tất cả →</a></div>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Tiêu đề</th><th>Nội dung</th><th>Thời gian</th><th>Trạng thái</th></tr></thead>
        <tbody>
        <?php foreach ($recentNotifs as $n): ?>
          <tr>
            <td><strong><?= htmlspecialchars($n['title']) ?></strong></td>
            <td><?= htmlspecialchars($n['message']) ?></td>
            <td><?= htmlspecialchars($n['created_at']) ?></td>
            <td><span class="badge <?= $n['read_at'] ? 'badge-muted' : 'badge-warning' ?>"><?= $n['read_at'] ? 'Đã đọc' : 'Chưa đọc' ?></span></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$recentNotifs): ?><tr><td colspan="4" class="empty">Không có thông báo mới.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>
<?php $content = ob_get_clean(); require dirname(__DIR__) . '/layouts/main.php'; ?>
