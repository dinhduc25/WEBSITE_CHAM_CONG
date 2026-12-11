<?php
use App\Core\Csrf;
$pageTitle = 'Phân quyền HR';
ob_start();
?>
<div class="page-header">
  <div>
    <div class="eyebrow">RBAC &amp; BẢO MẬT</div>
    <h1>Phân quyền HR &amp; Phạm vi cơ sở</h1>
    <p class="muted">Gán vai trò HR và quyền chi tiết cho tài khoản nhân viên. Nhân viên được cấp quyền HR vẫn giữ nguyên toàn bộ chức năng tự chấm công, xem lịch và phiếu lương cá nhân.</p>
  </div>
</div>

<?php foreach ($users as $u): ?>
<div class="panel">
  <div class="table-toolbar">
    <div>
      <h3 style="margin:0;"><?= htmlspecialchars($u['name']) ?> <small class="muted">(<?= htmlspecialchars($u['email']) ?>)</small></h3>
      <small class="muted">Mã NV: <?= htmlspecialchars($u['employee_code'] ?? '—') ?> · Cơ sở: <?= htmlspecialchars($u['branch_name'] ?? '—') ?></small>
    </div>
    <div>
      <?php foreach ($u['role_codes'] as $rc): ?>
        <span class="badge <?= $rc === 'hr' ? 'badge-success' : '' ?>"><?= htmlspecialchars(strtoupper($rc)) ?></span>
      <?php endforeach; ?>
    </div>
  </div>

  <?php if ($u['role'] === 'company_admin'): ?>
    <p class="muted">Company Admin có toàn quyền quản trị trong công ty.</p>
  <?php else: ?>
    <form method="post" action="/roles/update">
      <?= Csrf::field() ?>
      <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">

      <div style="margin-bottom:12px;">
        <label class="checkbox-inline">
          <input type="checkbox" name="grant_hr_role" <?= in_array('hr', $u['role_codes'], true) ? 'checked' : '' ?>>
          <strong>Kích hoạt vai trò HR cho nhân viên này (giữ nguyên quyền Employee)</strong>
        </label>
      </div>

      <div style="margin-bottom:12px;">
        <div style="font-size:12px;font-weight:700;margin-bottom:6px;color:#475467;">Quyền HR được cấp:</div>
        <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(250px,1fr));gap:8px;background:#F8FAFC;padding:12px;border-radius:8px;border:1px solid var(--border);">
          <?php foreach ($permissions as $perm): ?>
            <label class="checkbox-inline" style="font-size:12px;">
              <input type="checkbox" name="permission_ids[]" value="<?= (int)$perm['id'] ?>" <?= in_array((int)$perm['id'], $u['granted_permission_ids'], true) ? 'checked' : '' ?>>
              <span><?= htmlspecialchars($perm['name']) ?></span>
            </label>
          <?php endforeach; ?>
        </div>
      </div>

      <div class="form-grid" style="align-items:end;">
        <div class="form-group">
          <label>Phạm vi cơ sở được quản lý</label>
          <select name="branch_scope_mode">
            <option value="all" <?= ($u['branch_scope_mode'] ?? 'all') === 'all' ? 'selected' : '' ?>>Tất cả cơ sở trong công ty</option>
            <option value="selected" <?= ($u['branch_scope_mode'] ?? 'all') === 'selected' ? 'selected' : '' ?>>Chỉ các cơ sở được chọn bên cạnh</option>
          </select>
        </div>
        <div class="form-group">
          <label>Chọn cơ sở (khi giới hạn phạm vi)</label>
          <div style="display:flex;flex-wrap:wrap;gap:12px;padding:6px 0;">
            <?php foreach ($branches as $b): ?>
              <label class="checkbox-inline" style="font-size:12px;">
                <input type="checkbox" name="branch_ids[]" value="<?= (int)$b['id'] ?>" <?= in_array((int)$b['id'], $u['branch_scope_ids'], true) ? 'checked' : '' ?>>
                <?= htmlspecialchars($b['name']) ?>
              </label>
            <?php endforeach; ?>
          </div>
        </div>
        <div><button class="btn btn-primary btn-sm" type="submit">Lưu phân quyền</button></div>
      </div>
    </form>
  <?php endif; ?>
</div>
<?php endforeach; ?>
<?php $content = ob_get_clean(); require dirname(__DIR__) . '/layouts/main.php'; ?>
