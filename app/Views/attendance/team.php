<?php
use App\Core\Auth;
$isAdmin = Auth::isCompanyAdmin();
$pageTitle = $isAdmin ? 'Quản lý lịch sử chấm công nhân viên' : 'Giám sát & Lịch sử chấm công';
ob_start();
?>
<div class="page-header">
  <div>
    <div class="eyebrow">CHẤM CÔNG NHÂN SỰ</div>
    <h1><?= $selectedEmployee ? 'Lịch sử chấm công: ' . htmlspecialchars($selectedEmployee['full_name']) : ($isAdmin ? 'Quản lý lịch sử chấm công từng nhân viên' : 'Giám sát & Lịch sử chấm công') ?></h1>
    <p class="muted">
      <?= $selectedEmployee
          ? 'Mã NV: ' . htmlspecialchars($selectedEmployee['employee_code']) . ' · ' . htmlspecialchars($selectedEmployee['branch_name']) . ' · Kỳ tháng ' . (int)$month . '/' . (int)$year
          : 'Chọn nhân viên để tra cứu lịch sử chấm công theo tháng, hoặc lọc theo ngày cụ thể.' ?>
    </p>
  </div>
  <?php if ($selectedEmployee): ?>
    <a class="btn btn-outline btn-sm" href="/attendance/team">← Xem tất cả theo ngày</a>
  <?php endif; ?>
</div>

<div class="panel">
  <form method="get" action="/attendance/team" class="form-grid" style="margin-bottom:16px;align-items:end;">
    <div class="form-group">
      <label>Chọn nhân viên (xem lịch sử tháng)</label>
      <select name="employee_id">
        <option value="">-- Tất cả nhân viên (theo ngày) --</option>
        <?php foreach ($employees as $emp): ?>
          <option value="<?= (int)$emp['id'] ?>" <?= (int)$employeeId === (int)$emp['id'] ? 'selected' : '' ?>>
            <?= htmlspecialchars($emp['employee_code'] . ' - ' . $emp['full_name'] . ' (' . $emp['branch_name'] . ')') ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>

    <?php if ($employeeId !== null): ?>
      <div class="form-group">
        <label>Tháng</label>
        <select name="month">
          <?php for ($m = 1; $m <= 12; $m++): ?>
            <option value="<?= $m ?>" <?= $m === (int)$month ? 'selected' : '' ?>>Tháng <?= $m ?></option>
          <?php endfor; ?>
        </select>
      </div>
      <div class="form-group">
        <label>Năm</label>
        <input type="number" name="year" value="<?= (int)$year ?>" min="2020" max="2035">
      </div>
    <?php else: ?>
      <div class="form-group">
        <label>Ngày</label>
        <input type="date" name="date" value="<?= htmlspecialchars($date) ?>">
      </div>
    <?php endif; ?>

    <div class="form-group">
      <label>Cơ sở</label>
      <select name="branch_id">
        <option value="">Tất cả cơ sở</option>
        <?php foreach ($branches as $b): ?>
          <option value="<?= (int)$b['id'] ?>" <?= (int)$branchId === (int)$b['id'] ? 'selected' : '' ?>><?= htmlspecialchars($b['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="form-group">
      <label>Trạng thái</label>
      <select name="status">
        <option value="">Tất cả</option>
        <?php foreach (['present', 'late', 'early_leave', 'late_and_early', 'incomplete', 'absent'] as $st): ?>
          <option value="<?= $st ?>" <?= $status === $st ? 'selected' : '' ?>><?= $st ?></option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="form-group">
      <button class="btn btn-primary" type="submit">Tra cứu</button>
    </div>
  </form>

  <?php if ($selectedEmployee): ?>
    <div class="grid-4" style="margin-bottom:18px;">
      <div class="kpi-card">
        <div class="kpi-label">Số ngày đã chấm công</div>
        <div class="kpi-value"><?= (int)$employeeSummary['days'] ?> ngày</div>
        <div class="kpi-sub">Tháng <?= (int)$month ?>/<?= (int)$year ?></div>
      </div>
      <div class="kpi-card">
        <div class="kpi-label">Tổng giờ làm việc</div>
        <div class="kpi-value" style="color:var(--primary);"><?= $employeeSummary['worked_hours'] ?> giờ</div>
        <div class="kpi-sub">Tính theo dữ liệu chấm công</div>
      </div>
      <div class="kpi-card">
        <div class="kpi-label">Đi muộn</div>
        <div class="kpi-value" style="color:var(--warning);"><?= (int)$employeeSummary['late_count'] ?> lần</div>
        <div class="kpi-sub">Tổng <?= (int)$employeeSummary['late_minutes'] ?> phút</div>
      </div>
      <div class="kpi-card">
        <div class="kpi-label">Về sớm</div>
        <div class="kpi-value"><?= (int)$employeeSummary['early_minutes'] ?> phút</div>
        <div class="kpi-sub"><a href="/employees/<?= (int)$selectedEmployee['id'] ?>">Xem hồ sơ nhân viên →</a></div>
      </div>
    </div>
  <?php endif; ?>

  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <?php if ($selectedEmployee): ?>
            <th>Ngày</th>
          <?php else: ?>
            <th>Mã NV</th>
            <th>Nhân viên</th>
            <th>Cơ sở</th>
          <?php endif; ?>
          <th>Ca làm</th>
          <th>Check-in</th>
          <th>Check-out</th>
          <th>Ảnh xác thực</th>
          <th>Muộn / Sớm</th>
          <th>Giờ làm</th>
          <th>Trạng thái</th>
          <?php if (!$selectedEmployee): ?><th>Lịch sử NV</th><?php endif; ?>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($records as $r): ?>
        <tr>
          <?php if ($selectedEmployee): ?>
            <td><strong><?= htmlspecialchars($r['work_date']) ?></strong></td>
          <?php else: ?>
            <td><?= htmlspecialchars($r['employee_code']) ?></td>
            <td><strong><?= htmlspecialchars($r['full_name']) ?></strong></td>
            <td><?= htmlspecialchars($r['branch_name']) ?></td>
          <?php endif; ?>
          <td><?= htmlspecialchars($r['shift_name'] ?? 'Ngoài lịch') ?></td>
          <td><?= htmlspecialchars($r['check_in_at'] ?? '—') ?> <small class="muted">(<?= htmlspecialchars((string)($r['check_in_method'] ?? '')) ?>)</small></td>
          <td><?= htmlspecialchars($r['check_out_at'] ?? '—') ?> <small class="muted">(<?= htmlspecialchars((string)($r['check_out_method'] ?? '')) ?>)</small></td>
          <td>
            <?php if (!empty($r['check_in_photo'])): ?><a href="/attendance/photo?path=<?= urlencode($r['check_in_photo']) ?>" target="_blank">Ảnh vào</a><?php endif; ?>
            <?php if (!empty($r['check_out_photo'])): ?> · <a href="/attendance/photo?path=<?= urlencode($r['check_out_photo']) ?>" target="_blank">Ảnh ra</a><?php endif; ?>
            <?php if (empty($r['check_in_photo']) && empty($r['check_out_photo'])): ?>—<?php endif; ?>
          </td>
          <td><?= (int)$r['late_minutes'] ?>p / <?= (int)$r['early_leave_minutes'] ?>p</td>
          <td><?= round(((int)$r['worked_minutes']) / 60, 1) ?>h</td>
          <td>
            <span class="badge <?= $r['status'] === 'present' ? 'badge-success' : ($r['status'] === 'incomplete' ? 'badge-warning' : 'badge-danger') ?>"><?= htmlspecialchars($r['status']) ?></span>
            <?php if (!empty($r['is_adjusted'])): ?><span class="badge">Đã sửa</span><?php endif; ?>
          </td>
          <?php if (!$selectedEmployee): ?>
            <td>
              <a class="btn btn-outline btn-sm" href="/attendance/team?employee_id=<?= (int)$r['employee_id'] ?>&month=<?= date('n', strtotime($date)) ?>&year=<?= date('Y', strtotime($date)) ?>">Lịch sử →</a>
            </td>
          <?php endif; ?>
        </tr>
      <?php endforeach; ?>
      <?php if (!$records): ?>
        <tr>
          <td colspan="<?= $selectedEmployee ? 8 : 11 ?>" class="empty">
            <?= $selectedEmployee ? "Nhân viên chưa có dữ liệu chấm công trong tháng {$month}/{$year}." : "Không có dữ liệu chấm công trong ngày {$date}." ?>
          </td>
        </tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php if (!$isAdmin && $selectedEmployee === null && !empty($events)): ?>
<div class="panel">
  <h2>Chi tiết lượt chấm công gần nhất ngày <?= htmlspecialchars($date) ?></h2>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Thời gian</th><th>Nhân viên</th><th>Sự kiện</th><th>Phương thức</th><th>Khoảng cách GPS</th><th>Ảnh</th><th>Thiết bị / IP</th></tr></thead>
      <tbody>
      <?php foreach ($events as $ev): ?>
        <tr>
          <td><?= htmlspecialchars($ev['occurred_at']) ?></td>
          <td><?= htmlspecialchars($ev['employee_code'] . ' - ' . $ev['full_name']) ?></td>
          <td><span class="badge"><?= htmlspecialchars($ev['event_type']) ?></span></td>
          <td><?= strtoupper($ev['method']) ?></td>
          <td><?= $ev['distance_m'] !== null ? htmlspecialchars((string)$ev['distance_m']) . ' m' : '—' ?></td>
          <td><?= $ev['photo_path'] ? '<a href="/attendance/photo?path=' . urlencode($ev['photo_path']) . '" target="_blank">Xem</a>' : '—' ?></td>
          <td style="max-width:220px;overflow:hidden;text-overflow:ellipsis;"><?= htmlspecialchars((string)$ev['ip_address']) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>
<?php $content = ob_get_clean(); require dirname(__DIR__) . '/layouts/main.php'; ?>
