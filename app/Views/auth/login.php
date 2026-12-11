<?php
use App\Core\Csrf;
ob_start();
?>
<section class="login-wrap">
  <div class="login-card">
    <div class="eyebrow">NỀN TẢNG QUẢN LÝ NHÂN SỰ</div>
    <h1>Đăng nhập</h1>
    <p class="muted">Đăng nhập vào không gian làm việc của công ty bạn.</p>
    <?php if ($error): ?><div class="notice error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <form method="post" action="/login" class="stack">
      <?= Csrf::field() ?>
      <label>Email<input type="email" name="email" required autocomplete="username"></label>
      <label>Mật khẩu<input type="password" name="password" required autocomplete="current-password"></label>
      <button class="primary">Đăng nhập</button>
    </form>
    <small class="muted">Tài khoản được cấp bởi quản trị viên hệ thống hoặc công ty.</small>
  </div>
</section>
<?php $content = ob_get_clean(); require dirname(__DIR__) . '/layouts/main.php'; ?>
