<?php
use App\Core\Csrf;
$pageTitle = 'Phòng ban & Chức vụ';
ob_start();
?>
<div class="page-header">
  <div><div class="eyebrow">TỔ CHỨC</div><h1>Phòng ban &amp; Chức vụ</h1></div>
</div>

<div class="grid-2">
  <div class="panel">
    <h2>Phòng ban</h2>
    <form method="post" action="/departments" class="form-grid" style="margin-bottom:16px;">
      <?= Csrf::field() ?>
      <div class="form-group"><label>Tên phòng ban *</label><input type="text" name="name" required></div>
      <div class="form-group"><label>Mã</label><input type="text" name="code" placeholder="TECH"></div>
      <div class="form-group">
        <label>Cơ sở (tùy chọn)</label>
        <select name="branch_id"><option value="">Toàn công ty</option><?php foreach ($branches as $b): ?><option value="<?= (int)$b['id'] ?>"><?= htmlspecialchars($b['name']) ?></option><?php endforeach; ?></select>
      </div>
      <div class="form-group" style="justify-content:flex-end;"><button class="btn btn-primary" type="submit">+ Thêm phòng ban</button></div>
    </form>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Mã</th><th>Tên phòng ban</th><th>Cơ sở</th><th>Nhân sự</th></tr></thead>
        <tbody>
        <?php foreach ($departments as $d): ?>
          <tr>
            <td><span class="badge"><?= htmlspecialchars($d['code'] ?? '—') ?></span></td>
            <td><strong><?= htmlspecialchars($d['name']) ?></strong></td>
            <td><?= htmlspecialchars($d['branch_name'] ?? 'Toàn công ty') ?></td>
            <td><?= (int)$d['employee_count'] ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="panel">
    <h2>Chức vụ</h2>
    <form method="post" action="/positions" class="form-grid" style="margin-bottom:16px;">
      <?= Csrf::field() ?>
      <div class="form-group"><label>Tên chức vụ *</label><input type="text" name="name" required></div>
      <div class="form-group"><label>Mã</label><input type="text" name="code" placeholder="DEV"></div>
      <div class="form-group"><label>Cấp bậc (số nhỏ = cao)</label><input type="number" name="level_order" value="5"></div>
      <div class="form-group" style="justify-content:flex-end;"><button class="btn btn-primary" type="submit">+ Thêm chức vụ</button></div>
    </form>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Cấp</th><th>Mã</th><th>Tên chức vụ</th><th>Nhân sự</th></tr></thead>
        <tbody>
        <?php foreach ($positions as $p): ?>
          <tr>
            <td><?= (int)$p['level_order'] ?></td>
            <td><span class="badge"><?= htmlspecialchars($p['code'] ?? '—') ?></span></td>
            <td><strong><?= htmlspecialchars($p['name']) ?></strong></td>
            <td><?= (int)$p['employee_count'] ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php $content = ob_get_clean(); require dirname(__DIR__) . '/layouts/main.php'; ?>
