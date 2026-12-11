<?php
use App\Core\Auth;
use App\Core\Csrf;
$pageTitle = 'Duyệt nghỉ phép & Ngày lễ';
ob_start();
?>
<div class="page-header">
  <div><div class="eyebrow">PHÊ DUYỆT</div><h1>Quản lý &amp; Duyệt đơn nghỉ phép</h1></div>
  <div style="display:flex;gap:6px;">
    <a class="btn btn-sm <?= $status === 'pending' ? 'btn-primary' : 'btn-outline' ?>" href="/leaves?status=pending">Chờ duyệt</a>
    <a class="btn btn-sm <?= $status === 'approved' ? 'btn-primary' : 'btn-outline' ?>" href="/leaves?status=approved">Đã duyệt</a>
    <a class="btn btn-sm <?= $status === 'rejected' ? 'btn-primary' : 'btn-outline' ?>" href="/leaves?status=rejected">Từ chối</a>
  </div>
</div>

<div class="panel">
  <h2>Danh sách đơn nghỉ phép</h2>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Nhân viên</th><th>Loại phép</th><th>Thời gian</th><th>Số ngày</th><th>Lý do</th><th>Trạng thái</th><th>Phê duyệt</th></tr></thead>
      <tbody>
      <?php foreach ($requests as $r): ?>
        <?php $isSelf = ((int)$r['requested_by'] === (int)Auth::id() || (int)$r['employee_id'] === (int)(Auth::employeeId() ?? 0)); ?>
        <tr>
          <td><strong><?= htmlspecialchars($r['full_name']) ?></strong><br><small class="muted"><?= htmlspecialchars($r['employee_code'] . ' · ' . $r['branch_name']) ?></small></td>
          <td><?= htmlspecialchars($r['leave_type_name']) ?></td>
          <td><?= htmlspecialchars($r['start_at']) ?><br>→ <?= htmlspecialchars($r['end_at']) ?></td>
          <td><?= htmlspecialchars((string)$r['total_days']) ?></td>
          <td style="max-width:220px;white-space:normal;"><?= htmlspecialchars($r['reason'] ?? '') ?></td>
          <td><span class="badge <?= $r['status'] === 'approved' ? 'badge-success' : ($r['status'] === 'rejected' ? 'badge-danger' : 'badge-warning') ?>"><?= htmlspecialchars($r['status']) ?></span></td>
          <td>
            <?php if ($r['status'] === 'pending'): ?>
              <?php if ($isSelf): ?>
                <span class="badge badge-danger">Không thể tự duyệt</span>
              <?php else: ?>
                <form method="post" action="/leaves/review" style="display:grid;gap:6px;min-width:190px;">
                  <?= Csrf::field() ?>
                  <input type="hidden" name="request_id" value="<?= (int)$r['id'] ?>">
                  <input type="text" name="review_note" required placeholder="Ghi chú duyệt...">
                  <div style="display:flex;gap:6px;">
                    <button class="btn btn-success btn-sm" name="decision" value="approved" type="submit">Duyệt</button>
                    <button class="btn btn-danger btn-sm" name="decision" value="rejected" type="submit">Từ chối</button>
                  </div>
                </form>
              <?php endif; ?>
            <?php else: ?>
              <small class="muted"><?= htmlspecialchars(($r['reviewer_name'] ?? '') . ': ' . ($r['review_note'] ?? '')) ?></small>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$requests): ?><tr><td colspan="7" class="empty">Không có đơn nghỉ phép nào.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php if (Auth::hasPermission('leaves.manage_types')): ?>
<div class="grid-2">
  <div class="panel">
    <h2>Cấu hình loại phép</h2>
    <form method="post" action="/leaves/types" class="form-grid" style="margin-bottom:14px;">
      <?= Csrf::field() ?>
      <div class="form-group"><label>Mã *</label><input type="text" name="code" required placeholder="MARRIAGE"></div>
      <div class="form-group"><label>Tên loại phép *</label><input type="text" name="name" required placeholder="Nghỉ kết hôn"></div>
      <div class="form-group"><label>Số ngày/năm</label><input type="number" step="0.5" name="default_days_per_year" value="3"></div>
      <div class="form-group" style="justify-content:center;"><label class="checkbox-inline"><input type="checkbox" name="is_paid" checked> Hưởng lương</label></div>
      <div class="form-group full"><div><button class="btn btn-primary btn-sm" type="submit">+ Thêm loại phép</button></div></div>
    </form>
    <table>
      <thead><tr><th>Mã</th><th>Tên</th><th>Ngày/năm</th><th>Lương</th></tr></thead>
      <tbody>
      <?php foreach ($leaveTypes as $lt): ?>
        <tr><td><span class="badge"><?= htmlspecialchars($lt['code']) ?></span></td><td><?= htmlspecialchars($lt['name']) ?></td><td><?= htmlspecialchars((string)$lt['default_days_per_year']) ?></td><td><?= $lt['is_paid'] ? 'Có' : 'Không' ?></td></tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <div class="panel">
    <h2>Lịch nghỉ lễ</h2>
    <form method="post" action="/holidays" class="form-grid" style="margin-bottom:14px;">
      <?= Csrf::field() ?>
      <div class="form-group"><label>Tên ngày lễ *</label><input type="text" name="name" required placeholder="Quốc khánh 2/9"></div>
      <div class="form-group"><label>Ngày *</label><input type="date" name="holiday_date" required></div>
      <div class="form-group">
        <label>Cơ sở</label>
        <select name="branch_id"><option value="">Toàn công ty</option><?php foreach ($branches as $b): ?><option value="<?= (int)$b['id'] ?>"><?= htmlspecialchars($b['name']) ?></option><?php endforeach; ?></select>
      </div>
      <div class="form-group" style="justify-content:center;"><label class="checkbox-inline"><input type="checkbox" name="is_paid" checked> Nghỉ có lương</label></div>
      <div class="form-group full"><div><button class="btn btn-primary btn-sm" type="submit">+ Thêm ngày lễ</button></div></div>
    </form>
    <table>
      <thead><tr><th>Ngày</th><th>Tên ngày lễ</th><th>Phạm vi</th></tr></thead>
      <tbody>
      <?php foreach ($holidays as $h): ?>
        <tr><td><?= htmlspecialchars($h['holiday_date']) ?></td><td><strong><?= htmlspecialchars($h['name']) ?></strong></td><td><?= htmlspecialchars($h['branch_name'] ?? 'Toàn công ty') ?></td></tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>
<?php $content = ob_get_clean(); require dirname(__DIR__) . '/layouts/main.php'; ?>
