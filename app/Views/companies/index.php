<?php use App\Core\Csrf; ob_start(); ?>
<div class="page-heading"><div><div class="eyebrow">SUPER ADMIN</div><h1>Quản lý công ty</h1><p class="muted">Tạo và quản lý các tenant sử dụng chung nền tảng.</p></div></div>
<div class="panel">
<h2>Tạo công ty mới</h2>
<form method="post" action="/companies" class="inline-form"><?= Csrf::field() ?><label>Tên công ty<input name="name" required maxlength="190" placeholder="Công ty ABC"></label><label>Mã công ty<input name="code" required maxlength="30" pattern="[A-Za-z0-9_-]{2,30}" placeholder="ABC"></label><button class="primary">Tạo công ty</button></form>
</div>
<div class="panel mt"><h2>Danh sách công ty</h2>
<div class="table-wrap"><table><thead><tr><th>ID</th><th>Tên công ty</th><th>Mã</th><th>Trạng thái</th><th>Ngày tạo</th></tr></thead><tbody>
<?php foreach ($companies as $c): ?><tr><td><?= (int)$c['id'] ?></td><td><?= htmlspecialchars($c['name']) ?></td><td><?= htmlspecialchars($c['code']) ?></td><td><span class="status"><?= htmlspecialchars($c['status']) ?></span></td><td><?= htmlspecialchars($c['created_at']) ?></td></tr><?php endforeach; ?>
<?php if (!$companies): ?><tr><td colspan="5" class="empty">Chưa có công ty nào.</td></tr><?php endif; ?>
</tbody></table></div></div>
<?php $content = ob_get_clean(); require dirname(__DIR__) . '/layouts/main.php'; ?>
