<?php
require_once 'config.php';
require_login();

$page_title = 'Tài khoản của tôi';
$uid = (int)$_SESSION['user_id'];
$loiTT = $loiMK = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    kiem_tra_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'cap_nhat') {
        $ten = trim($_POST['ho_ten'] ?? '');
        $sdt = trim($_POST['so_dien_thoai'] ?? '');
        if ($ten === '' || mb_strlen($ten) > 100) {
            $loiTT = 'Vui lòng nhập họ tên (tối đa 100 ký tự).';
        } elseif (!preg_match('/^[0-9 +().-]{9,20}$/', $sdt)) {
            $loiTT = 'Số điện thoại không hợp lệ.';
        } else {
            db_exec($conn, "UPDATE nguoi_dung SET ho_ten = ?, so_dien_thoai = ? WHERE id = ?", 'ssi', [$ten, $sdt, $uid]);
            $_SESSION['user_name'] = $ten;
            flash_set('success', 'Đã cập nhật thông tin cá nhân.');
            header('Location: tai-khoan.php');
            exit;
        }
    }

    if ($action === 'doi_mat_khau') {
        $cu   = (string)($_POST['mk_cu'] ?? '');
        $moi  = (string)($_POST['mk_moi'] ?? '');
        $moi2 = (string)($_POST['mk_moi2'] ?? '');
        $row  = db_one($conn, "SELECT mat_khau FROM nguoi_dung WHERE id = ?", 'i', [$uid]);

        if (!$row || !mat_khau_dung($cu, $row['mat_khau'])) {
            $loiMK = 'Mật khẩu hiện tại không đúng.';
        } elseif (strlen($moi) < 8) {
            $loiMK = 'Mật khẩu mới tối thiểu 8 ký tự.';
        } elseif ($moi !== $moi2) {
            $loiMK = 'Mật khẩu xác nhận không khớp.';
        } else {
            db_exec($conn, "UPDATE nguoi_dung SET mat_khau = ? WHERE id = ?", 'si',
                    [password_hash($moi, PASSWORD_DEFAULT), $uid]);
            session_regenerate_id(true);
            flash_set('success', 'Đã đổi mật khẩu.');
            header('Location: tai-khoan.php');
            exit;
        }
    }
}

$user = db_one($conn, "SELECT * FROM nguoi_dung WHERE id = ?", 'i', [$uid]);
if (!$user) {                       // tài khoản đã bị xóa
    header('Location: dang-xuat.php');
    exit;
}

$ve_gan_day = db_all($conn, "
    SELECT dv.ma_ve, dv.tong_tien, dv.trang_thai, ct.ngay_khoi_hanh, td.ten_tuyen
    FROM don_dat_ve dv
    JOIN chuyen_tau ct ON dv.chuyen_tau_id = ct.id
    JOIN tuyen_duong td ON ct.tuyen_duong_id = td.id
    WHERE dv.nguoi_dung_id = ?
    ORDER BY dv.ngay_dat DESC LIMIT 3", 'i', [$uid]);

$boxStyle = 'background:#fff;border:1px solid var(--line);border-radius:12px;padding:24px;';
include 'header.php';
?>

<div class="page-hero">
  <div class="breadcrumb"><a href="index.php">Trang chủ</a> / Tài khoản của tôi</div>
  <h1>Tài khoản của tôi</h1>
  <p>Quản lý thông tin cá nhân và vé đã đặt</p>
</div>

<div class="profile-wrap">
  <aside class="profile-card">
    <div class="avatar"><?= e(mb_strtoupper(mb_substr($user['ho_ten'], 0, 1))) ?></div>
    <h3><?= e($user['ho_ten']) ?></h3>
    <p><?= e($user['email']) ?></p>
    <ul class="profile-menu">
      <li><a href="tai-khoan.php" class="active">👤 Thông tin cá nhân</a></li>
      <li><a href="lich-su-ve.php">🎫 Vé đã đặt</a></li>
      <li><a href="dang-xuat.php" class="danger">↪ Đăng xuất</a></li>
    </ul>
  </aside>

  <section>
    <?php flash_show(); ?>

    <div class="panel" style="<?= $boxStyle ?>">
      <h3 style="margin-bottom:16px;">Thông tin cá nhân</h3>
      <?php if ($loiTT): ?><div class="alert alert-danger"><?= e($loiTT) ?></div><?php endif; ?>
      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="cap_nhat">
        <div class="form-group"><label for="ho_ten">Họ và tên</label>
          <input type="text" id="ho_ten" name="ho_ten" maxlength="100" required value="<?= e($_POST['ho_ten'] ?? $user['ho_ten']) ?>"></div>
        <div class="form-group"><label>Email <small>(không thể thay đổi)</small></label>
          <input type="email" value="<?= e($user['email']) ?>" disabled></div>
        <div class="form-group"><label for="sdt">Số điện thoại</label>
          <input type="tel" id="sdt" name="so_dien_thoai" maxlength="20" required value="<?= e($_POST['so_dien_thoai'] ?? $user['so_dien_thoai']) ?>"></div>
        <div class="field-view"><span class="k">Ngày tham gia</span><span class="v"><?= date('d/m/Y', strtotime($user['ngay_tao'])) ?></span></div>
        <button type="submit" class="btn btn-primary" style="margin-top:12px;">Lưu thay đổi</button>
      </form>
    </div>

    <div class="panel" style="<?= $boxStyle ?>margin-top:20px;">
      <h3 style="margin-bottom:16px;">Đổi mật khẩu</h3>
      <?php if ($loiMK): ?><div class="alert alert-danger"><?= e($loiMK) ?></div><?php endif; ?>
      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="doi_mat_khau">
        <div class="form-group"><label for="mk_cu">Mật khẩu hiện tại</label>
          <input type="password" id="mk_cu" name="mk_cu" required autocomplete="current-password"></div>
        <div class="form-group"><label for="mk_moi">Mật khẩu mới <small>(tối thiểu 8 ký tự)</small></label>
          <input type="password" id="mk_moi" name="mk_moi" minlength="8" required autocomplete="new-password"></div>
        <div class="form-group"><label for="mk_moi2">Xác nhận mật khẩu mới</label>
          <input type="password" id="mk_moi2" name="mk_moi2" minlength="8" required autocomplete="new-password"></div>
        <button type="submit" class="btn btn-primary">Đổi mật khẩu</button>
      </form>
    </div>

    <div class="panel" style="<?= $boxStyle ?>margin-top:20px;">
      <h3 style="margin-bottom:16px;">Vé gần đây</h3>
      <?php if (!$ve_gan_day): ?>
        <p>Bạn chưa đặt vé nào. <a href="ket-qua.php">Tìm vé ngay</a></p>
      <?php else: foreach ($ve_gan_day as $v): [$text, $badge] = trang_thai_ve($v['trang_thai']); ?>
        <div class="history-card" style="border:none;padding:0;margin-bottom:16px;">
          <div class="history-top">
            <div class="code">Mã vé <?= e($v['ma_ve']) ?></div>
            <span class="badge <?= e($badge) ?>"><?= e($text) ?></span>
          </div>
          <div class="history-body">
            <div class="history-route"><?= e($v['ten_tuyen']) ?> · <?= date('d/m/Y', strtotime($v['ngay_khoi_hanh'])) ?></div>
            <div style="font-weight:700;color:var(--amber-dark);"><?= format_money($v['tong_tien']) ?></div>
          </div>
        </div>
      <?php endforeach; ?>
        <a href="lich-su-ve.php" class="btn btn-ghost btn-sm">Xem tất cả vé →</a>
      <?php endif; ?>
    </div>
  </section>
</div>

<?php include 'footer.php'; ?>
