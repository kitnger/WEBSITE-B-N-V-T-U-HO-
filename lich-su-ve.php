<?php
require_once 'config.php';
$page_title = 'Lịch sử đặt vé';
$active = 'history';

const SQL_VE = "
    SELECT dv.*, ct.ma_tau, ct.ngay_khoi_hanh, ct.gio_khoi_hanh, td.ten_tuyen
    FROM don_dat_ve dv
    JOIN chuyen_tau ct ON dv.chuyen_tau_id = ct.id
    JOIN tuyen_duong td ON ct.tuyen_duong_id = td.id ";

$uid = $_SESSION['user_id'] ?? null;
$loi = '';
$ketQuaTraCuu = null;      // null = chưa tra cứu
$maTim = '';
$emailTim = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    kiem_tra_csrf();
    $action = $_POST['action'] ?? '';

    /* --- Hủy vé (chỉ chủ vé đã đăng nhập, vé đang chờ thanh toán, chuyến chưa chạy) --- */
    if ($action === 'huy_ve' && $uid) {
        $donId = (int)($_POST['don_id'] ?? 0);
        try {
            $conn->begin_transaction();
            $don = db_one($conn, "
                SELECT dv.id, dv.chuyen_tau_id, dv.trang_thai, ct.ngay_khoi_hanh, ct.gio_khoi_hanh
                FROM don_dat_ve dv JOIN chuyen_tau ct ON ct.id = dv.chuyen_tau_id
                WHERE dv.id = ? AND dv.nguoi_dung_id = ? FOR UPDATE", 'ii', [$donId, $uid]);

            if (!$don) {
                throw new RuntimeException('Không tìm thấy vé.');
            }
            if ($don['trang_thai'] !== 'cho_thanh_toan') {
                throw new RuntimeException('Chỉ hủy được vé đang chờ thanh toán. Vé khác vui lòng liên hệ hỗ trợ.');
            }
            if (strtotime($don['ngay_khoi_hanh'] . ' ' . $don['gio_khoi_hanh']) <= time()) {
                throw new RuntimeException('Chuyến tàu đã khởi hành, không thể hủy vé.');
            }
            db_exec($conn, "UPDATE don_dat_ve SET trang_thai = 'da_huy' WHERE id = ?", 'i', [$donId]);
            db_exec($conn, "UPDATE chuyen_tau SET cho_trong = LEAST(cho_trong + 1, tong_so_cho) WHERE id = ?",
                    'i', [$don['chuyen_tau_id']]);
            $conn->commit();
            flash_set('success', 'Đã hủy vé thành công.');
        } catch (RuntimeException $ex) {
            $conn->rollback();
            flash_set('danger', $ex->getMessage());
        }
        header('Location: lich-su-ve.php');
        exit;
    }

    /* --- Tra cứu bằng mã vé + email đặt vé --- */
    if ($action === 'tra_cuu') {
        $maTim    = strtoupper(trim($_POST['ma_ve'] ?? ''));
        $emailTim = trim($_POST['email'] ?? '');
        if ($maTim !== '' && $maTim[0] !== '#') $maTim = '#' . $maTim;

        if ($maTim === '#' || $emailTim === '') {
            $loi = 'Vui lòng nhập cả mã vé và email đã dùng khi đặt vé.';
        } else {
            $ketQuaTraCuu = db_all($conn, SQL_VE . "WHERE dv.ma_ve = ? AND LOWER(dv.email) = LOWER(?)",
                                   'ss', [$maTim, $emailTim]);
        }
    }
}

$veCuaToi = $uid ? db_all($conn, SQL_VE . "WHERE dv.nguoi_dung_id = ? ORDER BY dv.ngay_dat DESC", 'i', [$uid]) : [];

/** In 1 thẻ vé. $choHuy = hiện nút hủy nếu đủ điều kiện. */
function ve_card(array $ve, bool $choHuy): void {
    [$text, $badge] = trang_thai_ve($ve['trang_thai']);
    $chuaDi = strtotime($ve['ngay_khoi_hanh'] . ' ' . $ve['gio_khoi_hanh']) > time();
    ?>
    <div class="history-card">
      <div class="history-top">
        <div>
          <div class="code">Mã vé <?= e($ve['ma_ve']) ?></div>
          <div class="date">Đặt lúc <?= date('H:i · d/m/Y', strtotime($ve['ngay_dat'])) ?></div>
        </div>
        <span class="badge <?= e($badge) ?>"><?= e($text) ?></span>
      </div>
      <div class="history-body">
        <div class="history-route">
          <b><?= e($ve['ten_tuyen']) ?></b> · Tàu <?= e($ve['ma_tau']) ?> · Toa <?= (int)$ve['toa_so'] ?>, ghế <?= e($ve['ma_ghe']) ?><br>
          <span style="color:var(--mist);font-size:12.5px;">
            Khởi hành <?= e(gio_phut($ve['gio_khoi_hanh'])) ?>, <?= date('d/m/Y', strtotime($ve['ngay_khoi_hanh'])) ?>
            · Hành khách: <?= e($ve['ho_ten_khach']) ?>
          </span>
        </div>
        <div class="history-actions">
          <span style="font-weight:700;color:var(--amber-dark);align-self:center;"><?= format_money($ve['tong_tien']) ?></span>
          <a href="chi-tiet-chuyen.php?id=<?= (int)$ve['chuyen_tau_id'] ?>" class="btn btn-ghost btn-sm">Xem chuyến</a>
          <?php if ($choHuy && $ve['trang_thai'] === 'cho_thanh_toan' && $chuaDi): ?>
            <form method="post" class="inline-form" onsubmit="return confirm('Bạn chắc chắn muốn hủy vé này?');">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="huy_ve">
              <input type="hidden" name="don_id" value="<?= (int)$ve['id'] ?>">
              <button type="submit" class="link-x">Hủy vé</button>
            </form>
          <?php endif; ?>
        </div>
      </div>
    </div>
    <?php
}

include 'header.php';
?>

<div class="page-hero">
  <div class="breadcrumb"><a href="index.php">Trang chủ</a> / Lịch sử đặt vé</div>
  <h1>Vé và lịch sử đặt vé</h1>
  <p>Tra cứu bằng mã vé và email, hoặc xem toàn bộ vé trong tài khoản</p>
</div>

<div class="profile-wrap">
  <aside class="profile-card">
    <h4 style="margin-bottom:14px;">Tra cứu nhanh</h4>
    <form method="post">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="tra_cuu">
      <div class="form-group" style="text-align:left;">
        <label for="ma_ve">Mã đặt vé</label>
        <input type="text" id="ma_ve" name="ma_ve" placeholder="VD: #VT20260912" value="<?= e($maTim) ?>" required>
      </div>
      <div class="form-group" style="text-align:left;">
        <label for="email">Email đặt vé</label>
        <input type="email" id="email" name="email" value="<?= e($emailTim) ?>" required>
      </div>
      <button class="btn btn-primary btn-block" type="submit">Tra cứu</button>
    </form>

    <?php if ($uid): ?>
    <ul class="profile-menu" style="margin-top:24px;">
      <li><a href="tai-khoan.php">👤 Thông tin cá nhân</a></li>
      <li><a href="lich-su-ve.php" class="active">🎫 Vé đã đặt</a></li>
    </ul>
    <?php endif; ?>
  </aside>

  <section>
    <?php flash_show(); ?>
    <?php if ($loi): ?><div class="alert alert-danger"><?= e($loi) ?></div><?php endif; ?>

    <?php if ($ketQuaTraCuu !== null): ?>
      <h3 style="margin-bottom:12px;">Kết quả tra cứu</h3>
      <?php if (!$ketQuaTraCuu): ?>
        <div class="alert alert-info">Không tìm thấy vé khớp mã vé và email đã nhập.</div>
      <?php else: foreach ($ketQuaTraCuu as $ve) ve_card($ve, false); endif; ?>
    <?php endif; ?>

    <?php if ($uid): ?>
      <h3 style="margin:<?= $ketQuaTraCuu !== null ? '28px' : '0' ?> 0 12px;">Vé trong tài khoản của tôi</h3>
      <?php if (!$veCuaToi): ?>
        <p>Bạn chưa đặt vé nào. <a href="ket-qua.php">Tìm vé ngay</a></p>
      <?php else: foreach ($veCuaToi as $ve) ve_card($ve, true); endif; ?>
    <?php elseif ($ketQuaTraCuu === null): ?>
      <p>Nhập mã vé và email ở khung bên trái để tra cứu, hoặc <a href="dang-nhap.php?next=lich-su-ve.php">đăng nhập</a> để xem tất cả vé của bạn.</p>
    <?php endif; ?>
  </section>
</div>

<?php include 'footer.php'; ?>
