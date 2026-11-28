<?php
require_once 'config.php';

if (is_logged_in()) { header('Location: tai-khoan.php'); exit; }

$page_title = 'Đăng ký';
$error = '';
$f = ['ho_ten' => '', 'email' => '', 'so_dien_thoai' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    kiem_tra_csrf();
    foreach ($f as $k => $_) $f[$k] = trim($_POST[$k] ?? '');
    $mk  = (string)($_POST['mat_khau'] ?? '');
    $mk2 = (string)($_POST['mat_khau2'] ?? '');

    if ($f['ho_ten'] === '' || mb_strlen($f['ho_ten']) > 100) {
        $error = 'Vui lòng nhập họ tên (tối đa 100 ký tự).';
    } elseif (!filter_var($f['email'], FILTER_VALIDATE_EMAIL) || strlen($f['email']) > 100) {
        $error = 'Email không hợp lệ.';
    } elseif (!preg_match('/^[0-9 +().-]{9,20}$/', $f['so_dien_thoai'])) {
        $error = 'Số điện thoại không hợp lệ.';
    } elseif (strlen($mk) < 8) {
        $error = 'Mật khẩu tối thiểu 8 ký tự.';
    } elseif ($mk !== $mk2) {
        $error = 'Mật khẩu xác nhận không khớp.';
    } elseif (db_one($conn, "SELECT id FROM nguoi_dung WHERE email = ?", 's', [$f['email']])) {
        $error = 'Email đã được sử dụng.';
    } else {
        try {
            $st = $conn->prepare("INSERT INTO nguoi_dung (ho_ten, email, so_dien_thoai, mat_khau) VALUES (?, ?, ?, ?)");
            $hash = password_hash($mk, PASSWORD_DEFAULT);
            $st->bind_param('ssss', $f['ho_ten'], $f['email'], $f['so_dien_thoai'], $hash);
            $st->execute();

            session_regenerate_id(true);
            $_SESSION['user_id']    = (int)$st->insert_id;
            $_SESSION['user_name']  = $f['ho_ten'];
            $_SESSION['user_email'] = $f['email'];
            $_SESSION['vai_tro']    = 'khach_hang';
            flash_set('success', 'Tạo tài khoản thành công. Chào mừng bạn!');
            header('Location: tai-khoan.php');
            exit;
        } catch (mysqli_sql_exception $ex) {
            if ($ex->getCode() === 1062) {        // trùng email do hai lượt đăng ký cùng lúc
                $error = 'Email đã được sử dụng.';
            } else {
                throw $ex;
            }
        }
    }
}

include 'header.php';
?>

<div class="auth-wrap">
  <div class="auth-brand">
    <span class="tag">🚆 VÉ TÀU HỎA</span>
    <h1>Tạo tài khoản trong 30 giây</h1>
    <p>Lưu thông tin hành khách và theo dõi lịch sử đặt vé của bạn.</p>
  </div>
  <div class="auth-panel">
    <div class="auth-card">
      <h2>Đăng ký</h2>
      <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
      <form method="post">
        <?= csrf_field() ?>
        <div class="form-group">
          <label for="ho_ten">Họ và tên</label>
          <input type="text" id="ho_ten" name="ho_ten" maxlength="100" required value="<?= e($f['ho_ten']) ?>">
        </div>
        <div class="form-group">
          <label for="email">Email</label>
          <input type="email" id="email" name="email" maxlength="100" required value="<?= e($f['email']) ?>">
        </div>
        <div class="form-group">
          <label for="sdt">Số điện thoại</label>
          <input type="tel" id="sdt" name="so_dien_thoai" maxlength="20" required value="<?= e($f['so_dien_thoai']) ?>">
        </div>
        <div class="form-group">
          <label for="mk">Mật khẩu <small>(tối thiểu 8 ký tự)</small></label>
          <input type="password" id="mk" name="mat_khau" minlength="8" required>
        </div>
        <div class="form-group">
          <label for="mk2">Xác nhận mật khẩu</label>
          <input type="password" id="mk2" name="mat_khau2" minlength="8" required>
        </div>
        <button type="submit" class="btn btn-primary btn-block">Tạo tài khoản</button>
      </form>
      <p class="auth-foot">Đã có tài khoản? <a href="dang-nhap.php">Đăng nhập</a></p>
    </div>
  </div>
</div>

<?php include 'footer.php'; ?>
