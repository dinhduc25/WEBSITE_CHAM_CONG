<?php use App\Core\Auth; use App\Core\Csrf; ?>
<!doctype html>
<html lang="vi">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= htmlspecialchars($_ENV['APP_NAME'] ?? 'SMART ATTENDANCE') ?></title>
<link rel="stylesheet" href="/assets/css/app.css">
</head>
<body>
<header class="topbar">
  <a class="brand" href="/">SMART ATTENDANCE</a>
  <?php if (Auth::check()): ?>
  <nav>
    <a href="/">Tổng quan</a>
    <?php if (in_array(Auth::role(), ['super_admin'], true)): ?><a href="/companies">Công ty</a><?php endif; ?>
    <?php if (in_array(Auth::role(), ['company_admin','hr'], true)): ?><a href="/employees">Nhân viên</a><?php endif; ?>
  </nav>
  <div class="account"><span><?= htmlspecialchars(Auth::user()['name']) ?></span>
    <form method="post" action="/logout"><?= Csrf::field() ?><button class="linkbtn">Đăng xuất</button></form>
  </div>
  <?php endif; ?>
</header>
<main class="container">
<?php if (!empty($_SESSION['flash_success'])): ?><div class="notice success"><?= htmlspecialchars($_SESSION['flash_success']); unset($_SESSION['flash_success']); ?></div><?php endif; ?>
<?php if (!empty($_SESSION['flash_error'])): ?><div class="notice error"><?= htmlspecialchars($_SESSION['flash_error']); unset($_SESSION['flash_error']); ?></div><?php endif; ?>
<?= $content ?? '' ?>
</main>
<footer>SMART ATTENDANCE · Nền tảng quản lý nhân sự và chấm công</footer>
</body></html>
