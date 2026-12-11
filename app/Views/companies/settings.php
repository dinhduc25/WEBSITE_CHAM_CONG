<?php
use App\Core\Csrf;
$pageTitle = 'Thông tin công ty';
ob_start();
?>
<div class="page-header">
  <div>
    <div class="eyebrow">CÔNG TY</div>
    <h1>Cấu hình thông tin công ty</h1>
    <p class="muted">Quản lý thông tin pháp nhân và thiết lập múi giờ, tiền tệ của tenant.</p>
  </div>
</div>

<div class="panel" style="max-width:780px;">
  <form method="post" action="/company/settings" class="form-grid">
    <?= Csrf::field() ?>
    <div class="form-group"><label>Tên công ty *</label><input type="text" name="name" required value="<?= htmlspecialchars($company['name']) ?>"></div>
    <div class="form-group"><label>Mã công ty</label><input type="text" disabled value="<?= htmlspecialchars($company['code']) ?>"></div>
    <div class="form-group"><label>Mã số thuế</label><input type="text" name="tax_code" value="<?= htmlspecialchars($company['tax_code'] ?? '') ?>"></div>
    <div class="form-group"><label>Email</label><input type="email" name="email" value="<?= htmlspecialchars($company['email'] ?? '') ?>"></div>
    <div class="form-group"><label>Điện thoại</label><input type="text" name="phone" value="<?= htmlspecialchars($company['phone'] ?? '') ?>"></div>
    <div class="form-group"><label>Múi giờ</label><input type="text" name="timezone" value="<?= htmlspecialchars($company['timezone'] ?? 'Asia/Ho_Chi_Minh') ?>"></div>
    <div class="form-group"><label>Đơn vị tiền tệ</label><input type="text" name="currency" value="<?= htmlspecialchars($company['currency'] ?? 'VND') ?>"></div>
    <div class="form-group full"><label>Địa chỉ trụ sở</label><input type="text" name="address" value="<?= htmlspecialchars($company['address'] ?? '') ?>"></div>
    <div class="form-group full"><div><button class="btn btn-primary" type="submit">Lưu thông tin</button></div></div>
  </form>
</div>
<?php $content = ob_get_clean(); require dirname(__DIR__) . '/layouts/main.php'; ?>
