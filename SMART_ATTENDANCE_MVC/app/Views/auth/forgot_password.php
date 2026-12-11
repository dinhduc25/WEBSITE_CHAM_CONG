<?php
use App\Core\Csrf;
$pageTitle = 'Quên mật khẩu';
ob_start();
?>
<div class="auth-card">
  <div class="eyebrow">KHÔI PHỤC TÀI KHOẢN</div>
  <h1>Quên mật khẩu</h1>
  <p class="muted" style="margin-bottom:18px;">Nhập email đã đăng ký để nhận liên kết đặt lại mật khẩu.</p>
  <?php if (!empty($message)): ?><div class="notice success"><?= htmlspecialchars($message) ?></div><?php endif; ?>
  <?php if (!empty($previewLink)): ?>
    <div class="notice warning">
      Liên kết đặt lại (chế độ Local): <a href="<?= htmlspecialchars($previewLink) ?>"><strong>Mở trang đặt lại mật khẩu</strong></a>
    </div>
  <?php endif; ?>
  <form method="post" action="/forgot-password" class="form-grid" style="grid-template-columns:1fr;">
    <?= Csrf::field() ?>
    <div class="form-group">
      <label>Email</label>
      <input type="email" name="email" required placeholder="name@company.vn">
    </div>
    <button class="btn btn-primary" type="submit">Tạo liên kết đặt lại</button>
  </form>
  <div style="margin-top:14px;"><a href="/login">← Quay lại đăng nhập</a></div>
</div>
<?php $content = ob_get_clean(); require dirname(__DIR__) . '/layouts/main.php'; ?>
