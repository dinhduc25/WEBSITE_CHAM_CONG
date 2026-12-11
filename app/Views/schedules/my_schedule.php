<?php
use App\Core\Csrf;
$pageTitle = 'Lịch làm việc của tôi';
ob_start();
?>
<div class="page-header">
  <div><div class="eyebrow">CÁ NHÂN</div><h1>Lịch làm việc &amp; Đề xuất đổi lịch</h1></div>
</div>

<div class="grid-2">
  <div class="panel">
    <h2>Đề xuất đổi lịch / Thêm ca / Hủy ca</h2>
    <form method="post" action="/schedule-changes" class="form-grid" style="grid-template-columns:1fr;">
      <?= Csrf::field() ?>
      <div class="form-group">
        <label>Loại yêu cầu</label>
        <select name="request_type">
          <option value="change_shift">Đổi sang ca khác</option>
          <option value="add_shift">Đăng ký thêm ca ngày chưa có lịch</option>
          <option value="cancel_shift">Xin hủy/nghỉ ca đã xếp</option>
        </select>
      </div>
      <div class="form-group">
        <label>Chọn lịch hiện tại (nếu đổi/hủy ca có sẵn)</label>
        <select name="work_schedule_id">
          <option value="">-- Không chọn (đăng ký ngày mới) --</option>
          <?php foreach ($schedules as $ws): if ($ws['status'] !== 'scheduled') continue; ?>
            <option value="<?= (int)$ws['id'] ?>"><?= htmlspecialchars($ws['work_date'] . ' · ' . $ws['shift_name'] . ' (' . substr($ws['start_time'],0,5) . '-' . substr($ws['end_time'],0,5) . ')') ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group"><label>Ngày áp dụng *</label><input type="date" name="target_work_date" required value="<?= date('Y-m-d') ?>"></div>
      <div class="form-group">
        <label>Ca đề xuất (nếu đổi/thêm ca)</label>
        <select name="proposed_shift_id">
          <option value="">-- Không --</option>
          <?php foreach ($shifts as $s): ?>
            <option value="<?= (int)$s['id'] ?>"><?= htmlspecialchars($s['name'] . ' (' . substr($s['start_time'],0,5) . '-' . substr($s['end_time'],0,5) . ')') ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group"><label>Lý do *</label><textarea name="reason" required placeholder="Trình bày lý do đổi lịch..."></textarea></div>
      <div><button class="btn btn-primary" type="submit">Gửi yêu cầu đổi lịch</button></div>
    </form>
  </div>

  <div class="panel">
    <h2>Lịch sử yêu cầu đổi lịch của tôi</h2>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Ngày</th><th>Loại</th><th>Ca đề xuất</th><th>Trạng thái</th><th>Ghi chú duyệt</th></tr></thead>
        <tbody>
        <?php foreach ($myRequests as $r): ?>
          <tr>
            <td><?= htmlspecialchars($r['target_work_date']) ?></td>
            <td><?= htmlspecialchars($r['request_type']) ?></td>
            <td><?= htmlspecialchars($r['proposed_shift_name'] ?? '—') ?></td>
            <td><span class="badge <?= $r['status'] === 'approved' ? 'badge-success' : ($r['status'] === 'rejected' ? 'badge-danger' : 'badge-warning') ?>"><?= htmlspecialchars($r['status']) ?></span></td>
            <td><?= htmlspecialchars($r['review_note'] ?? '—') ?></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$myRequests): ?><tr><td colspan="5" class="empty">Chưa có yêu cầu nào.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<div class="panel">
  <div class="table-toolbar">
    <h2>Lịch làm việc từ <?= htmlspecialchars($from) ?> đến <?= htmlspecialchars($to) ?></h2>
    <form method="get" action="/my-schedule" style="display:flex;gap:8px;">
      <input type="date" name="from" value="<?= htmlspecialchars($from) ?>">
      <input type="date" name="to" value="<?= htmlspecialchars($to) ?>">
      <button class="btn btn-outline btn-sm" type="submit">Xem</button>
    </form>
  </div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Ngày</th><th>Ca làm việc</th><th>Giờ bắt đầu</th><th>Giờ kết thúc</th><th>Trạng thái</th></tr></thead>
      <tbody>
      <?php foreach ($schedules as $ws): ?>
        <tr>
          <td><strong><?= htmlspecialchars($ws['work_date']) ?></strong></td>
          <td><?= htmlspecialchars($ws['shift_name']) ?></td>
          <td><?= htmlspecialchars($ws['scheduled_start']) ?></td>
          <td><?= htmlspecialchars($ws['scheduled_end']) ?></td>
          <td><span class="badge <?= $ws['status'] === 'scheduled' ? 'badge-success' : 'badge-danger' ?>"><?= htmlspecialchars($ws['status']) ?></span></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$schedules): ?><tr><td colspan="5" class="empty">Chưa có lịch phân công trong khoảng thời gian này.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php $content = ob_get_clean(); require dirname(__DIR__) . '/layouts/main.php'; ?>
