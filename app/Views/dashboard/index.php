<?php ob_start(); ?>
<div class="page-heading"><div><div class="eyebrow">WORKSPACE</div><h1>Xin chào, <?= htmlspecialchars($user['name']) ?></h1><p class="muted">Chào mừng bạn đến với hệ thống SMART ATTENDANCE.</p></div><span class="role"><?= htmlspecialchars(str_replace('_',' ',strtoupper($user['role']))) ?></span></div>
<div class="grid">
  <article class="panel"><div class="panel-icon">◷</div><h3>Chấm công</h3><p class="muted">Quản lý Check-in, Check-out và trạng thái ngày công.</p><span class="tag">Giai đoạn tiếp theo</span></article>
  <article class="panel"><div class="panel-icon">▦</div><h3>Lịch làm việc</h3><p class="muted">Phân ca, theo dõi lịch và yêu cầu điều chỉnh.</p><span class="tag">Giai đoạn tiếp theo</span></article>
  <article class="panel"><div class="panel-icon">₫</div><h3>Bảng lương</h3><p class="muted">Lương cố định, ngày công, tăng ca, thưởng và phạt.</p><span class="tag">Giai đoạn tiếp theo</span></article>
</div>
<div class="panel mt"><h2>Thông tin tài khoản</h2><div class="details"><div><small>Họ tên</small><strong><?= htmlspecialchars($user['name']) ?></strong></div><div><small>Email</small><strong><?= htmlspecialchars($user['email']) ?></strong></div><div><small>Vai trò</small><strong><?= htmlspecialchars($user['role']) ?></strong></div><div><small>Mã công ty</small><strong><?= $user['company_id'] ? (int)$user['company_id'] : 'Tài khoản hệ thống' ?></strong></div></div></div>
<?php $content = ob_get_clean(); require dirname(__DIR__) . '/layouts/main.php'; ?>
