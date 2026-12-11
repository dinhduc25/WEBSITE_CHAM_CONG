<?php
use App\Core\Csrf;
$pageTitle = 'Thông báo';
ob_start();
?>
<div class="page-header">
  <div><div class="eyebrow">TRUNG TÂM THÔNG BÁO</div><h1>Thông báo của bạn</h1></div>
  <form method="post" action="/notifications/read" style="margin:0;">
    <?= Csrf::field() ?>
    <button class="btn btn-outline btn-sm" type="submit">Đánh dấu tất cả đã đọc</button>
  </form>
</div>

<div class="panel">
  <div class="table-wrap">
    <table>
      <thead><tr><th>Phân loại</th><th>Tiêu đề</th><th>Nội dung</th><th>Thời gian</th><th>Trạng thái</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($notifications as $n): ?>
        <tr>
          <td><span class="badge"><?= htmlspecialchars($n['category']) ?></span></td>
          <td><strong><?= htmlspecialchars($n['title']) ?></strong></td>
          <td style="white-space:normal;">
            <?= htmlspecialchars($n['message']) ?>
            <?php if ($n['link']): ?> <a href="<?= htmlspecialchars($n['link']) ?>">Xem chi tiết →</a><?php endif; ?>
          </td>
          <td><?= htmlspecialchars($n['created_at']) ?></td>
          <td><span class="badge <?= $n['read_at'] ? 'badge-muted' : 'badge-warning' ?>"><?= $n['read_at'] ? 'Đã đọc' : 'Mới' ?></span></td>
          <td>
            <?php if (!$n['read_at']): ?>
              <form method="post" action="/notifications/read" style="margin:0;">
                <?= Csrf::field() ?>
                <input type="hidden" name="notification_id" value="<?= (int)$n['id'] ?>">
                <button class="btn btn-outline btn-sm" type="submit">Đã đọc</button>
              </form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$notifications): ?><tr><td colspan="6" class="empty">Không có thông báo nào.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php $content = ob_get_clean(); require dirname(__DIR__) . '/layouts/main.php'; ?>
