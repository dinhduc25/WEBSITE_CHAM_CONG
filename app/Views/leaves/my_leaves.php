<?php
use App\Core\Csrf;
$pageTitle = 'Nghỉ phép & Ngày lễ';
ob_start();
?>
<div class="page-header">
  <div><div class="eyebrow">CÁ NHÂN</div><h1>Nghỉ phép &amp; Lịch nghỉ lễ</h1></div>
</div>

<div class="grid-3" style="margin-bottom:20px;">
  <?php foreach ($balances as $lb): ?>
    <div class="kpi-card">
      <div class="kpi-label"><?= htmlspecialchars($lb['leave_type_name']) ?> <?= $lb['is_paid'] ? '(Có lương)' : '(Không lương)' ?></div>
      <div class="kpi-value"><?= htmlspecialchars((string)$lb['remaining_days']) ?> ngày</div>
      <div class="kpi-sub">Đã dùng <?= htmlspecialchars((string)$lb['used_days']) ?> / <?= htmlspecialchars((string)$lb['entitled_days']) ?> ngày năm <?= date('Y') ?></div>
    </div>
  <?php endforeach; ?>
</div>

<div class="grid-2">
  <div class="panel">
    <h2>Đăng ký nghỉ phép</h2>
    <form method="post" action="/leaves/my" class="form-grid" style="grid-template-columns:1fr;">
      <?= Csrf::field() ?>
      <div class="form-group">
        <label>Loại phép *</label>
        <select name="leave_type_id" required>
          <?php foreach ($leaveTypes as $lt): ?>
            <option value="<?= (int)$lt['id'] ?>"><?= htmlspecialchars($lt['name']) ?> (<?= $lt['is_paid'] ? 'Hưởng lương' : 'Không lương' ?>)</option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group"><label>Từ thời điểm *</label><input type="datetime-local" name="start_at" required value="<?= date('Y-m-d\T08:00') ?>"></div>
      <div class="form-group"><label>Đến thời điểm *</label><input type="datetime-local" name="end_at" required value="<?= date('Y-m-d\T17:00') ?>"></div>
      <div class="form-group"><label>Số ngày nghỉ (hỗ trợ nửa ngày 0.5) *</label><input type="number" step="0.5" min="0.5" name="total_days" required value="1.0"></div>
      <div class="form-group"><label>Lý do *</label><textarea name="reason" required></textarea></div>
      <div><button class="btn btn-primary" type="submit">Gửi đơn nghỉ phép</button></div>
    </form>
  </div>

  <div class="panel">
    <h2>Lịch nghỉ lễ của công ty</h2>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Ngày</th><th>Tên ngày lễ</th><th>Phạm vi</th><th>Hưởng lương</th></tr></thead>
        <tbody>
        <?php foreach ($holidays as $h): ?>
          <tr>
            <td><strong><?= htmlspecialchars($h['holiday_date']) ?></strong></td>
            <td><?= htmlspecialchars($h['name']) ?></td>
            <td><?= htmlspecialchars($h['branch_name'] ?? 'Toàn công ty') ?></td>
            <td><?= $h['is_paid'] ? '<span class="badge badge-success">Có</span>' : 'Không' ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<div class="panel">
  <h2>Đơn nghỉ phép của tôi</h2>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Loại phép</th><th>Từ</th><th>Đến</th><th>Số ngày</th><th>Lý do</th><th>Trạng thái</th><th>Thao tác</th></tr></thead>
      <tbody>
      <?php foreach ($requests as $r): ?>
        <tr>
          <td><strong><?= htmlspecialchars($r['leave_type_name']) ?></strong></td>
          <td><?= htmlspecialchars($r['start_at']) ?></td>
          <td><?= htmlspecialchars($r['end_at']) ?></td>
          <td><?= htmlspecialchars((string)$r['total_days']) ?></td>
          <td><?= htmlspecialchars($r['reason'] ?? '') ?></td>
          <td><span class="badge <?= $r['status'] === 'approved' ? 'badge-success' : ($r['status'] === 'rejected' ? 'badge-danger' : 'badge-warning') ?>"><?= htmlspecialchars($r['status']) ?></span></td>
          <td>
            <?php if ($r['status'] === 'pending'): ?>
              <form method="post" action="/leaves/cancel" style="margin:0;">
                <?= Csrf::field() ?>
                <input type="hidden" name="request_id" value="<?= (int)$r['id'] ?>">
                <button class="btn btn-outline btn-sm" type="submit">Hủy đơn</button>
              </form>
            <?php else: ?>
              <small class="muted"><?= htmlspecialchars($r['review_note'] ?? '') ?></small>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$requests): ?><tr><td colspan="7" class="empty">Chưa có đơn nghỉ phép nào.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php $content = ob_get_clean(); require dirname(__DIR__) . '/layouts/main.php'; ?>
