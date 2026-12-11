<?php
use App\Core\Csrf;
$pageTitle = 'Phân lịch làm việc';
ob_start();
?>
<div class="page-header">
  <div><div class="eyebrow">LỊCH &amp; CA LÀM VIỆC</div><h1>Phân lịch làm việc theo ngày &amp; tuần</h1></div>
  <a class="btn btn-outline" href="/shifts">Quản lý danh mục ca →</a>
</div>

<div class="panel">
  <h2>Xếp ca làm việc cho nhân viên</h2>
  <form method="post" action="/schedules/assign" class="form-grid">
    <?= Csrf::field() ?>
    <div class="form-group" style="grid-column:span 2;">
      <label>Chọn nhân viên (giữ Ctrl để chọn nhiều) *</label>
      <select name="employee_ids[]" multiple required style="min-height:110px;">
        <?php foreach ($employees as $e): ?>
          <option value="<?= (int)$e['id'] ?>"><?= htmlspecialchars($e['employee_code'] . ' - ' . $e['full_name'] . ' (' . ($e['branch_name'] ?? '') . ')') ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="form-group">
      <label>Ca làm việc *</label>
      <select name="shift_id" required>
        <?php foreach ($shifts as $s): ?>
          <option value="<?= (int)$s['id'] ?>"><?= htmlspecialchars($s['name'] . ' (' . substr($s['start_time'],0,5) . '-' . substr($s['end_time'],0,5) . ')') ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="form-group"><label>Từ ngày *</label><input type="date" name="start_date" required value="<?= date('Y-m-d') ?>"></div>
    <div class="form-group"><label>Đến ngày *</label><input type="date" name="end_date" required value="<?= date('Y-m-d', strtotime('+6 days')) ?>"></div>
    <div class="form-group full">
      <label>Các thứ áp dụng</label>
      <div style="display:flex;flex-wrap:wrap;gap:14px;">
        <?php foreach ([1=>'Thứ 2',2=>'Thứ 3',3=>'Thứ 4',4=>'Thứ 5',5=>'Thứ 6',6=>'Thứ 7',7=>'Chủ nhật'] as $num=>$lbl): ?>
          <label class="checkbox-inline"><input type="checkbox" name="weekdays[]" value="<?= $num ?>" <?= $num <= 5 ? 'checked' : '' ?>> <?= $lbl ?></label>
        <?php endforeach; ?>
      </div>
    </div>
    <div class="form-group full"><div><button class="btn btn-primary" type="submit">Xếp lịch làm việc</button></div></div>
  </form>
</div>

<div class="panel">
  <form method="get" action="/schedules" class="form-grid" style="margin-bottom:16px;">
    <div class="form-group"><label>Từ ngày</label><input type="date" name="from" value="<?= htmlspecialchars($from) ?>"></div>
    <div class="form-group"><label>Đến ngày</label><input type="date" name="to" value="<?= htmlspecialchars($to) ?>"></div>
    <div class="form-group">
      <label>Cơ sở</label>
      <select name="branch_id"><option value="">Tất cả</option><?php foreach ($branches as $b): ?><option value="<?= (int)$b['id'] ?>" <?= (int)$branchId === (int)$b['id'] ? 'selected' : '' ?>><?= htmlspecialchars($b['name']) ?></option><?php endforeach; ?></select>
    </div>
    <div class="form-group" style="justify-content:flex-end;"><div><button class="btn btn-outline" type="submit">Lọc lịch</button></div></div>
  </form>

  <div class="table-wrap">
    <table>
      <thead><tr><th>Ngày</th><th>Mã NV</th><th>Nhân viên</th><th>Cơ sở</th><th>Ca làm việc</th><th>Thời gian dự kiến</th><th>Trạng thái</th><th>Thao tác</th></tr></thead>
      <tbody>
      <?php foreach ($schedules as $ws): ?>
        <tr>
          <td><strong><?= htmlspecialchars($ws['work_date']) ?></strong></td>
          <td><?= htmlspecialchars($ws['employee_code']) ?></td>
          <td><?= htmlspecialchars($ws['full_name']) ?></td>
          <td><?= htmlspecialchars($ws['branch_name']) ?></td>
          <td><?= htmlspecialchars($ws['shift_name']) ?></td>
          <td><?= htmlspecialchars($ws['scheduled_start']) ?> → <?= htmlspecialchars($ws['scheduled_end']) ?></td>
          <td><span class="badge <?= $ws['status'] === 'scheduled' ? 'badge-success' : 'badge-danger' ?>"><?= htmlspecialchars($ws['status']) ?></span></td>
          <td>
            <?php if ($ws['status'] === 'scheduled'): ?>
              <form method="post" action="/schedules/cancel" style="margin:0;">
                <?= Csrf::field() ?>
                <input type="hidden" name="schedule_id" value="<?= (int)$ws['id'] ?>">
                <button class="btn btn-danger btn-sm" data-confirm="Hủy lịch làm việc này?">Hủy ca</button>
              </form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$schedules): ?><tr><td colspan="8" class="empty">Không có lịch làm việc trong khoảng thời gian này.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php $content = ob_get_clean(); require dirname(__DIR__) . '/layouts/main.php'; ?>
