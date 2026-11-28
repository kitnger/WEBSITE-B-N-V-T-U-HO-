<?php
/* Đặt $page_title và $active ('home' | 'search' | 'history') trước khi include */
$page_title = $page_title ?? 'Vé Tàu Hỏa';
$active     = $active ?? '';
$tenNguoiDung = is_logged_in() ? ($_SESSION['user_name'] ?? 'Tài khoản') : null;
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($page_title) ?> — Vé Tàu Hỏa</title>
<link rel="stylesheet" href="css/layout.css">
</head>
<body>

<header>
  <a class="logo" href="index.php" style="text-decoration:none;color:inherit;">
    <div class="logo-icon">🚆</div>
    <div class="logo-text"><h2>VÉ TÀU HỎA</h2><p>Hành trình kết nối những ước mơ</p></div>
  </a>
  <nav>
    <a href="index.php"<?= $active === 'home' ? ' class="active"' : '' ?>>Trang chủ</a>
    <a href="ket-qua.php"<?= $active === 'search' ? ' class="active"' : '' ?>>Tìm vé</a>
    <a href="lich-su-ve.php"<?= $active === 'history' ? ' class="active"' : '' ?>>Tra cứu vé</a>
    <a href="#">Tin tức</a>
    <a href="#">Liên hệ</a>
  </nav>
  <div class="account">
    <?php if ($tenNguoiDung): ?>
      <button class="btn-login" onclick="location.href='tai-khoan.php'"><?= e(mb_strimwidth($tenNguoiDung, 0, 18, '…')) ?></button>
      <button class="btn-register" onclick="location.href='dang-xuat.php'">Đăng xuất</button>
    <?php else: ?>
      <button class="btn-login" onclick="location.href='dang-nhap.php'">Đăng nhập</button>
      <button class="btn-register" onclick="location.href='dang-ky.php'">Đăng ký</button>
    <?php endif; ?>
  </div>
</header>
