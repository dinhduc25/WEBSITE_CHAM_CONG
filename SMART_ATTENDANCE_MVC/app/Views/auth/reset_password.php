<?php
use App\Core\Csrf;
$pageTitle = 'Đặt lại mật khẩu';
ob_start();
?>
<div class="auth-card">
  <div class="eyebrow">KHÔI PHỤC TÀI KHOẢN</div>
  <h1>Đặt lại mật khẩu</h1>
  <?php if (!empty($error)): ?><div class="notice error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
  <?php if (!empty($resetRow)): ?>
  <form method="post" action="/reset-password" class="form-grid" style="grid-template-columns:1fr;">
    <?= Csrf::field() ?>
    <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
    <div class="form-group">
      <label>Mật khẩu mới (tối thiểu 8 ký tự)</label>
      <input type="password" name="password" required minlength="8">
    </div>
    <div class="form-group">
      <label>Xác nhận mật khẩu mới</label>
      <input type="password" name="password_confirmation" required minlength="8">
    </div>
    <button class="btn btn-primary" type="submit">Cập nhật mật khẩu</button>
  </form>
  <?php endif; ?>
  <div style="margin-top:14px;"><a href="/login">← Quay lại đăng nhập</a></div>
</div>
<?php $content = ob_get_clean(); require dirname(__DIR__) . '/layouts/main.php'; ?>
