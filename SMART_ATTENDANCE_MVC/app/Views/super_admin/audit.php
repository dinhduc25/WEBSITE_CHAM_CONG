<?php
$pageTitle = 'Audit Log nền tảng';
ob_start();
?>
<div class="page-header">
  <div><div class="eyebrow">PLATFORM SUPER ADMIN</div><h1>Audit Log toàn nền tảng</h1></div>
</div>
<div class="panel">
  <form method="get" action="/platform/audit" class="form-grid" style="margin-bottom:16px;">
    <div class="form-group">
      <label>Lọc theo công ty</label>
      <select name="company_id">
        <option value="">Tất cả công ty</option>
        <?php foreach ($companies as $c): ?>
          <option value="<?= (int)$c['id'] ?>" <?= (int)$companyId === (int)$c['id'] ? 'selected' : '' ?>><?= htmlspecialchars($c['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="form-group"><label>Hành động</label><input type="text" name="action" value="<?= htmlspecialchars($action) ?>" placeholder="create, login, review..."></div>
    <div class="form-group" style="justify-content:flex-end;"><div><button class="btn btn-primary" type="submit">Lọc nhật ký</button></div></div>
  </form>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Thời gian</th><th>Công ty</th><th>Người thực hiện</th><th>Hành động</th><th>Đối tượng</th><th>Dữ liệu sau</th><th>IP</th></tr></thead>
      <tbody>
      <?php foreach ($logs as $l): ?>
        <tr>
          <td><?= htmlspecialchars($l['created_at']) ?></td>
          <td><?= htmlspecialchars($l['company_name'] ?? 'Platform') ?></td>
          <td><?= htmlspecialchars($l['actor_name'] ?? 'System') ?></td>
          <td><span class="badge"><?= htmlspecialchars($l['action']) ?></span></td>
          <td><?= htmlspecialchars($l['entity_type']) ?> #<?= (int)($l['entity_id'] ?? 0) ?></td>
          <td style="max-width:340px;white-space:normal;font-size:12px;"><code><?= htmlspecialchars((string)($l['after_data'] ?? '')) ?></code></td>
          <td><?= htmlspecialchars($l['ip_address'] ?? '') ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php $content = ob_get_clean(); require dirname(__DIR__) . '/layouts/main.php'; ?>
