<?php
use App\Core\Csrf;
$pageTitle = 'Đăng ký tăng ca';
ob_start();
?>
<div class="page-header">
  <div><div class="eyebrow">CÁ NHÂN</div><h1>Đăng ký làm thêm giờ (Overtime)</h1></div>
</div>

<div class="grid-2">
  <div class="panel">
    <h2>Tạo đơn tăng ca</h2>
    <form method="post" action="/overtime/my" class="form-grid" style="grid-template-columns:1fr;">
      <?= Csrf::field() ?>
      <div class="form-group"><label>Ngày tăng ca *</label><input type="date" name="work_date" required value="<?= date('Y-m-d') ?>"></div>
      <div class="form-group"><label>Giờ bắt đầu *</label><input type="datetime-local" name="start_at" required value="<?= date('Y-m-d\T17:30') ?>"></div>
      <div class="form-group"><label>Giờ kết thúc *</label><input type="datetime-local" name="end_at" required value="<?= date('Y-m-d\T19:30') ?>"></div>
      <div class="form-group"><label>Nội dung công việc / Lý do *</label><textarea name="reason" required></textarea></div>
      <div><button class="btn btn-primary" type="submit">Gửi đơn tăng ca</button></div>
    </form>
  </div>

  <div class="panel">
    <h2>Đơn tăng ca của tôi</h2>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Ngày</th><th>Thời gian</th><th>Đề xuất / Duyệt</th><th>Trạng thái</th><th>Ghi chú</th></tr></thead>
        <tbody>
        <?php foreach ($requests as $r): ?>
          <tr>
            <td><strong><?= htmlspecialchars($r['work_date']) ?></strong></td>
            <td><?= substr($r['start_at'],11,5) ?> → <?= substr($r['end_at'],11,5) ?></td>
            <td><?= (int)$r['requested_minutes'] ?>p / <?= $r['approved_minutes'] !== null ? (int)$r['approved_minutes'] . 'p' : '—' ?></td>
            <td><span class="badge <?= $r['status'] === 'approved' ? 'badge-success' : ($r['status'] === 'rejected' ? 'badge-danger' : 'badge-warning') ?>"><?= htmlspecialchars($r['status']) ?></span></td>
            <td><?= htmlspecialchars($r['review_note'] ?? '—') ?></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$requests): ?><tr><td colspan="5" class="empty">Chưa có đơn tăng ca nào.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php $content = ob_get_clean(); require dirname(__DIR__) . '/layouts/main.php'; ?>
