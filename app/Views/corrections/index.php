<?php
use App\Core\Auth;
use App\Core\Csrf;
$pageTitle = 'Duyệt chỉnh sửa công';
ob_start();
?>
<div class="page-header">
  <div>
    <div class="eyebrow">PHÊ DUYỆT</div>
    <h1>Duyệt yêu cầu chỉnh sửa giờ công</h1>
    <p class="muted">Đối chiếu dữ liệu gốc và giá trị đề xuất. Dữ liệu thô ban đầu không bị ghi đè; người gửi không thể tự duyệt.</p>
  </div>
  <div style="display:flex;gap:6px;">
    <a class="btn btn-sm <?= $status === 'pending' ? 'btn-primary' : 'btn-outline' ?>" href="/corrections?status=pending">Chờ duyệt</a>
    <a class="btn btn-sm <?= $status === 'approved' ? 'btn-primary' : 'btn-outline' ?>" href="/corrections?status=approved">Đã duyệt</a>
    <a class="btn btn-sm <?= $status === 'rejected' ? 'btn-primary' : 'btn-outline' ?>" href="/corrections?status=rejected">Từ chối</a>
  </div>
</div>

<div class="panel">
  <div class="table-wrap">
    <table>
      <thead><tr><th>Nhân viên</th><th>Ngày công</th><th>Giờ gốc vs Giờ đề xuất</th><th>Lý do &amp; Ảnh gốc</th><th>Trạng thái</th><th>Phê duyệt</th></tr></thead>
      <tbody>
      <?php foreach ($requests as $r): ?>
        <?php $isSelf = ((int)$r['requested_by'] === (int)Auth::id() || (int)$r['employee_id'] === (int)(Auth::employeeId() ?? 0)); ?>
        <tr>
          <td><strong><?= htmlspecialchars($r['full_name']) ?></strong><br><small class="muted"><?= htmlspecialchars($r['employee_code'] . ' · ' . $r['branch_name']) ?></small></td>
          <td><?= htmlspecialchars($r['work_date']) ?><br><span class="badge"><?= htmlspecialchars($r['field_name']) ?></span></td>
          <td style="min-width:280px;white-space:normal;">
            <div class="diff-box">
              <div>
                <strong>Gốc:</strong><br>
                Vào: <?= htmlspecialchars($r['old_check_in_at'] ?? '—') ?><br>
                Ra: <?= htmlspecialchars($r['old_check_out_at'] ?? '—') ?>
              </div>
              <div>
                <strong>Đề xuất:</strong><br>
                Vào: <?= htmlspecialchars($r['requested_check_in_at'] ?? '—') ?><br>
                Ra: <?= htmlspecialchars($r['requested_check_out_at'] ?? '—') ?>
              </div>
            </div>
          </td>
          <td style="max-width:220px;white-space:normal;">
            <?= htmlspecialchars($r['reason']) ?>
            <?php if ($r['check_in_photo'] || $r['check_out_photo']): ?>
              <div style="margin-top:4px;font-size:12px;">
                <?php if ($r['check_in_photo']): ?><a href="/attendance/photo?path=<?= urlencode($r['check_in_photo']) ?>" target="_blank">Ảnh vào</a><?php endif; ?>
                <?php if ($r['check_out_photo']): ?> · <a href="/attendance/photo?path=<?= urlencode($r['check_out_photo']) ?>" target="_blank">Ảnh ra</a><?php endif; ?>
              </div>
            <?php endif; ?>
          </td>
          <td><span class="badge <?= $r['status'] === 'approved' ? 'badge-success' : ($r['status'] === 'rejected' ? 'badge-danger' : 'badge-warning') ?>"><?= htmlspecialchars($r['status']) ?></span></td>
          <td>
            <?php if ($r['status'] === 'pending'): ?>
              <?php if ($isSelf): ?>
                <span class="badge badge-danger">Chặn tự duyệt</span>
              <?php else: ?>
                <form method="post" action="/corrections/review" style="display:grid;gap:6px;min-width:200px;">
                  <?= Csrf::field() ?>
                  <input type="hidden" name="request_id" value="<?= (int)$r['id'] ?>">
                  <input type="text" name="review_note" required placeholder="Ghi chú duyệt (bắt buộc)...">
                  <div style="display:flex;gap:6px;">
                    <button class="btn btn-success btn-sm" name="decision" value="approved" type="submit">Duyệt &amp; Tính lại</button>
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
      <?php if (!$requests): ?><tr><td colspan="6" class="empty">Không có yêu cầu chỉnh sửa công nào.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="panel">
  <h2>Lịch sử bản ghi điều chỉnh đã duyệt (Attendance Adjustments)</h2>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Ngày công</th><th>Nhân viên</th><th>Giá trị trước</th><th>Giá trị sau duyệt</th><th>Người duyệt</th><th>Thời gian duyệt</th></tr></thead>
      <tbody>
      <?php foreach ($adjustments as $adj): ?>
        <tr>
          <td><?= htmlspecialchars($adj['work_date']) ?></td>
          <td><?= htmlspecialchars($adj['employee_code'] . ' - ' . $adj['full_name']) ?></td>
          <td>CI: <?= htmlspecialchars($adj['previous_check_in_at'] ?? '—') ?> / CO: <?= htmlspecialchars($adj['previous_check_out_at'] ?? '—') ?></td>
          <td><strong>CI: <?= htmlspecialchars($adj['adjusted_check_in_at'] ?? '—') ?> / CO: <?= htmlspecialchars($adj['adjusted_check_out_at'] ?? '—') ?></strong></td>
          <td><?= htmlspecialchars($adj['approver_name'] ?? '') ?></td>
          <td><?= htmlspecialchars($adj['approved_at']) ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$adjustments): ?><tr><td colspan="6" class="empty">Chưa có điều chỉnh nào được duyệt.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php $content = ob_get_clean(); require dirname(__DIR__) . '/layouts/main.php'; ?>
