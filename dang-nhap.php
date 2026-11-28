<?php
require_once 'config.php';

if (is_logged_in()) { header('Location: tai-khoan.php'); exit; }

$page_title = 'Đăng nhập';
$error = '';
$email = '';

// chỉ cho phép quay lại các trang nội bộ dạng ten-trang.php
$next = (string)($_GET['next'] ?? $_POST['next'] ?? '');
if (!preg_match('/^[a-z0-9-]+\.php$/i', $next)) $next = 'tai-khoan.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    kiem_tra_csrf();
    $email = trim($_POST['email'] ?? '');
    $mk    = (string)($_POST['mat_khau'] ?? '');

    // Chống dò mật khẩu: tối đa 5 lần sai trong 5 phút
    $fail = $_SESSION['login_fail'] ?? ['n' => 0, 't' => time()];
    if (time() - $fail['t'] > 300) $fail = ['n' => 0, 't' => time()];

    if ($fail['n'] >= 5) {
        $error = 'Bạn đã nhập sai quá nhiều lần. Vui lòng thử lại sau 5 phút.';
    } elseif ($email === '' || $mk === '') {
        $error = 'Vui lòng nhập email và mật khẩu.';
    } else {
        $user = db_one($conn,
            "SELECT id, ho_ten, email, mat_khau, vai_tro, trang_thai FROM nguoi_dung WHERE email = ?",
            's', [$email]);

        if (!$user || !mat_khau_dung($mk, $user['mat_khau'])) {
            $fail['n']++;
            $_SESSION['login_fail'] = $fail;
            $error = 'Email hoặc mật khẩu không đúng.';
        } elseif ($user['trang_thai'] === 'da_khoa') {
            $error = 'Tài khoản đã bị khóa. Vui lòng liên hệ hỗ trợ.';
        } else {
            // Nâng cấp mật khẩu plain-text cũ lên bcrypt
            if (password_needs_rehash($user['mat_khau'], PASSWORD_DEFAULT) || password_get_info($user['mat_khau'])['algo'] === null) {
                db_exec($conn, "UPDATE nguoi_dung SET mat_khau = ? WHERE id = ?", 'si',
                        [password_hash($mk, PASSWORD_DEFAULT), $user['id']]);
            }
            session_regenerate_id(true);
            unset($_SESSION['login_fail']);
            $_SESSION['user_id']    = (int)$user['id'];
            $_SESSION['user_name']  = $user['ho_ten'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['vai_tro']    = $user['vai_tro'];
            header('Location: ' . $next);
            exit;
        }
    }
}

include 'header.php';
?>

<div class="auth-wrap">
  <div class="auth-brand">
    <span class="tag">🚆 VÉ TÀU HỎA</span>
    <h1>Chào mừng quay lại hành trình của bạn</h1>
    <p>Đăng nhập để quản lý vé đã đặt và đặt vé nhanh hơn.</p>
  </div>
  <div class="auth-panel">
    <div class="auth-card">
      <h2>Đăng nhập</h2>
      <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
      <form method="post" autocomplete="on">
        <?= csrf_field() ?>
        <input type="hidden" name="next" value="<?= e($next) ?>">
        <div class="form-group">
          <label for="email">Email</label>
          <input type="email" id="email" name="email" required value="<?= e($email) ?>">
        </div>
        <div class="form-group">
          <label for="mk">Mật khẩu</label>
          <input type="password" id="mk" name="mat_khau" required>
        </div>
        <button type="submit" class="btn btn-primary btn-block">Đăng nhập</button>
      </form>
      <p class="auth-foot">Chưa có tài khoản? <a href="dang-ky.php">Đăng ký ngay</a></p>
    </div>
  </div>
</div>

<?php include 'footer.php'; ?>
