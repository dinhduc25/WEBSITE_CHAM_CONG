<?php ob_start(); ?>
<div class="panel" style="max-width:620px;margin:48px auto;text-align:center;">
  <div class="eyebrow">THÔNG BÁO HỆ THỐNG</div>
  <h1><?= htmlspecialchars($title ?? 'Đã xảy ra lỗi') ?></h1>
  <p class="muted" style="margin:12px 0 22px;"><?= htmlspecialchars($message ?? '') ?></p>
  <a class="btn btn-primary" href="/">Quay về trang chủ</a>
</div>
<?php $content = ob_get_clean(); require dirname(__DIR__) . '/layouts/main.php'; ?>
