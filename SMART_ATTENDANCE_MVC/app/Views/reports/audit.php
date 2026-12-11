<?php
$pageTitle = 'Nhật ký hệ thống công ty';
ob_start();
?>
<div class="page-header">
  <div><div class="eyebrow">BẢO MẬT &amp; KIỂM TOÁN</div><h1>Nhật ký Audit Log công ty</h1><p class="muted">Mọi thao tác nhạy cảm (tạo/sửa nhân sự, phân quyền, chấm công, duyệt đơn, tính lương) được ghi nhận bất biến.</p></div>
</div>
<div class="panel">
  <div class="table-wrap">
    <table>
      <thead><tr><th>Thời gian</th><th>Người thực hiện</th><th>Hành động</th><th>Đối tượng</th><th>Dữ liệu trước</th><th>Dữ liệu sau</th><th>IP</th></tr></thead>
      <tbody>
      <?php foreach ($logs as $l): ?>
        <tr>
          <td><?= htmlspecialchars($l['created_at']) ?></td>
          <td><?= htmlspecialchars($l['actor_name'] ?? 'System') ?></td>
          <td><span class="badge"><?= htmlspecialchars($l['action']) ?></span></td>
          <td><?= htmlspecialchars($l['entity_type']) ?> #<?= (int)($l['entity_id'] ?? 0) ?></td>
          <td style="max-width:240px;white-space:normal;font-size:11px;"><code><?= htmlspecialchars((string)($l['before_data'] ?? '')) ?></code></td>
          <td style="max-width:240px;white-space:normal;font-size:11px;"><code><?= htmlspecialchars((string)($l['after_data'] ?? '')) ?></code></td>
          <td><?= htmlspecialchars($l['ip_address'] ?? '') ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$logs): ?><tr><td colspan="7" class="empty">Chưa có nhật ký nào.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php $content = ob_get_clean(); require dirname(__DIR__) . '/layouts/main.php'; ?>
