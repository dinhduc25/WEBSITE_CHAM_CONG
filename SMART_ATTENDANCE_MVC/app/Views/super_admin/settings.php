<?php
use App\Core\Csrf;
$pageTitle = 'Cấu hình nền tảng';
ob_start();
?>
<div class="page-header">
  <div><div class="eyebrow">PLATFORM SUPER ADMIN</div><h1>Cấu hình hệ thống nền tảng</h1></div>
</div>
<div class="panel" style="max-width:760px;">
  <form method="post" action="/platform/settings" class="form-grid" style="grid-template-columns:1fr;">
    <?= Csrf::field() ?>
    <?php foreach ($settings as $s): ?>
      <div class="form-group">
        <label><?= htmlspecialchars($s['setting_key']) ?> <small class="muted">— <?= htmlspecialchars($s['description'] ?? '') ?></small></label>
        <input type="text" name="settings[<?= htmlspecialchars($s['setting_key']) ?>]" value="<?= htmlspecialchars((string)$s['setting_value']) ?>">
      </div>
    <?php endforeach; ?>
    <div><button class="btn btn-primary" type="submit">Lưu cấu hình</button></div>
  </form>
</div>
<?php $content = ob_get_clean(); require dirname(__DIR__) . '/layouts/main.php'; ?>
