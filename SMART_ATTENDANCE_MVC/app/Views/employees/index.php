<?php ob_start(); ?>
<div class="page-heading"><div><div class="eyebrow">HUMAN RESOURCES</div><h1>Danh sách nhân viên</h1><p class="muted">Danh sách được giới hạn trong công ty của tài khoản hiện tại.</p></div></div>
<div class="panel"><div class="table-wrap"><table><thead><tr><th>Mã NV</th><th>Họ tên</th><th>Email</th><th>Điện thoại</th><th>Chức vụ</th><th>Cơ sở</th><th>Trạng thái</th></tr></thead><tbody>
<?php foreach ($employees as $e): ?><tr><td><?= htmlspecialchars($e['employee_code']) ?></td><td><?= htmlspecialchars($e['full_name']) ?></td><td><?= htmlspecialchars($e['email'] ?? '') ?></td><td><?= htmlspecialchars($e['phone'] ?? '') ?></td><td><?= htmlspecialchars($e['job_title'] ?? '') ?></td><td><?= htmlspecialchars($e['branch_name'] ?? '') ?></td><td><?= htmlspecialchars($e['status']) ?></td></tr><?php endforeach; ?>
<?php if (!$employees): ?><tr><td colspan="7" class="empty">Chưa có nhân viên trong công ty.</td></tr><?php endif; ?>
</tbody></table></div></div>
<?php $content = ob_get_clean(); require dirname(__DIR__) . '/layouts/main.php'; ?>
