<?php
/* =========================================================
   dat-ve.php — Chọn ghế, nhập thông tin, thanh toán, tạo đơn
   Dùng config.php (mysqli, e(), format_money(), is_logged_in())
   URL: dat-ve.php?id=<chuyen_tau.id>[&toa=1][&pax=2]
   ========================================================= */
require_once 'config.php';

const PHI_DV      = 10000;   // phí dịch vụ mỗi vé
const GHE_MOI_TOA = 24;      // 4 hàng (A-D) x 6 cột (1-6)
const TOI_DA_GHE  = 4;       // tối đa số ghế mỗi lần đặt
const HANG_GHE    = ['A', 'B', 'C', 'D'];
const PTTT_HOP_LE = [
    'cod'          => 'Thanh toán khi nhận vé (COD)',
    'banking'      => 'Chuyển khoản ngân hàng',
    'momo_zalopay' => 'Ví điện tử (Momo / ZaloPay)',
];

/* ---------- CSRF (nếu config.php chưa có) ---------- */
if (!function_exists('csrf_field')) {
    function csrf_token(): string {
        if (empty($_SESSION['csrf'])) {
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf'];
    }
    function csrf_field(): string {
        return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
    }
    function kiem_tra_csrf(): void {
        if (!hash_equals(csrf_token(), (string)($_POST['csrf'] ?? ''))) {
            http_response_code(419);
            exit('Phiên làm việc không hợp lệ, vui lòng tải lại trang.');
        }
    }
}

/* ---------- Hàm hỗ trợ ---------- */
function lay_chuyen(mysqli $conn, int $id): ?array {
    $st = $conn->prepare("
        SELECT ct.*, td.ten_tuyen, gd.ten_ga AS ga_di, gn.ten_ga AS ga_den
        FROM chuyen_tau ct
        JOIN tuyen_duong td ON ct.tuyen_duong_id = td.id
        JOIN ga_tau gd ON td.ga_di_id = gd.id
        JOIN ga_tau gn ON td.ga_den_id = gn.id
        WHERE ct.id = ?");
    $st->bind_param('i', $id);
    $st->execute();
    return $st->get_result()->fetch_assoc() ?: null;
}

/** Danh sách ghế đã bán: ["toa|ma_ghe" => true] (bỏ qua đơn đã hủy). */
function ghe_da_ban(mysqli $conn, int $chuyenId): array {
    $st = $conn->prepare("SELECT toa_so, ma_ghe FROM don_dat_ve
                          WHERE chuyen_tau_id = ? AND trang_thai <> 'da_huy'");
    $st->bind_param('i', $chuyenId);
    $st->execute();
    $out = [];
    foreach ($st->get_result() as $r) {
        $out[$r['toa_so'] . '|' . $r['ma_ghe']] = true;
    }
    return $out;
}

function so_toa(array $chuyen): int {
    return max(1, (int)ceil($chuyen['tong_so_cho'] / GHE_MOI_TOA));
}

/** Ghế có tồn tại trên toa này không (toa cuối có thể ít ghế hơn). */
function ghe_hop_le(array $chuyen, int $toa, string $ma): bool {
    if ($toa < 1 || $toa > so_toa($chuyen)) return false;
    if (!preg_match('/^([A-D])([1-6])$/', $ma, $m)) return false;
    $idx   = array_search($m[1], HANG_GHE, true) * 6 + ((int)$m[2] - 1);
    $soGhe = min(GHE_MOI_TOA, $chuyen['tong_so_cho'] - GHE_MOI_TOA * ($toa - 1));
    return $idx < $soGhe;
}

function ve_lai(int $id, int $toa, int $pax): void {
    header("Location: dat-ve.php?id=$id&toa=$toa&pax=$pax");
    exit;
}

/* ---------- Đọc tham số ---------- */
$chuyenId = (int)($_GET['id'] ?? $_POST['chuyen_tau_id'] ?? 0);
$pax      = max(1, min(TOI_DA_GHE, (int)($_GET['pax'] ?? $_POST['pax'] ?? 1)));
$toaXem   = (int)($_GET['toa'] ?? $_POST['toa_so'] ?? 1);

$chuyen = lay_chuyen($conn, $chuyenId);
if (!$chuyen) {
    http_response_code(404);
    $page_title = 'Không tìm thấy chuyến';
    include 'header.php';
    echo '<main class="content"><p>Không tìm thấy chuyến tàu. <a href="ket-qua.php">Quay lại tìm vé</a></p></main>';
    include 'footer.php';
    exit;
}

$soToa  = so_toa($chuyen);
$toaXem = max(1, min($soToa, $toaXem));
$daDi   = strtotime($chuyen['ngay_khoi_hanh'] . ' ' . $chuyen['gio_khoi_hanh']) <= time();
$conMo  = $chuyen['trang_thai'] !== 'tam_ngung' && (int)$chuyen['cho_trong'] > 0 && !$daDi;

/* ---------- Trang thành công ---------- */
if (isset($_GET['done']) && !empty($_SESSION['dat_ve_ok'])) {
    $ds = $_SESSION['dat_ve_ok'];
    unset($_SESSION['dat_ve_ok']);
    $page_title = 'Đặt vé thành công';
    $active = 'search';
    include 'header.php';
    ?>
    <div class="page-hero">
      <div class="breadcrumb"><a href="index.php">Trang chủ</a> / Đặt vé thành công</div>
      <h1>Đặt vé thành công 🎉</h1>
      <p>Hãy lưu lại mã vé để tra cứu. Đơn đang ở trạng thái <b>chờ thanh toán</b>.</p>
    </div>
    <main class="content" style="max-width:760px;margin:24px auto;">
      <?php $tong = 0; foreach ($ds as $v): $tong += $v['tong']; ?>
        <div class="history-card">
          <div class="history-top">
            <div><div class="code">Mã vé <?= e($v['ma_ve']) ?></div>
            <div class="date">Tàu <?= e($chuyen['ma_tau']) ?> · Toa <?= (int)$v['toa'] ?>, ghế <?= e($v['ghe']) ?></div></div>
            <span class="badge badge-pending">Chờ thanh toán</span>
          </div>
          <div class="history-body">
            <div class="history-route"><b><?= e($chuyen['ten_tuyen']) ?></b><br>
              <span style="color:var(--mist);font-size:12.5px;">
                Khởi hành <?= e(substr($chuyen['gio_khoi_hanh'], 0, 5)) ?>, <?= date('d/m/Y', strtotime($chuyen['ngay_khoi_hanh'])) ?>
              </span></div>
            <div class="history-actions">
              <span style="font-weight:700;color:var(--amber-dark);align-self:center;"><?= format_money($v['tong']) ?></span>
              <a class="btn btn-ghost btn-sm" href="lich-su-ve.php?ma_ve=<?= urlencode($v['ma_ve']) ?>">Tra cứu</a>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
      <p style="margin:16px 0;font-weight:700;">Tổng thanh toán: <?= format_money($tong) ?></p>
      <a class="btn btn-primary" href="index.php">Về trang chủ</a>
      <a class="btn btn-ghost" href="lich-su-ve.php">Xem vé của tôi</a>
    </main>
    <?php
    include 'footer.php';
    exit;
}

/* ---------- Giỏ ghế của chuyến này (lưu trong session) ---------- */
$_SESSION['gio_ve'][$chuyenId] = $_SESSION['gio_ve'][$chuyenId] ?? [];
$gio = &$_SESSION['gio_ve'][$chuyenId];   // ["toa|ma" => ['toa'=>int,'ghe'=>string]]

$loi  = $_SESSION['flash_loi'] ?? '';
unset($_SESSION['flash_loi']);
$form = [
    'ho_ten_khach'  => $_SESSION['user_name']  ?? '',
    'so_dien_thoai' => '',
    'email'         => $_SESSION['user_email'] ?? '',
    'pttt'          => 'cod',
];

/* ---------- Xử lý POST ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    kiem_tra_csrf();
    $action = $_POST['action'] ?? '';

    /* --- Chọn / bỏ ghế --- */
    if ($action === 'chon_ghe') {
        $toa = (int)($_POST['toa_so'] ?? 0);
        $ma  = strtoupper(trim($_POST['ma_ghe'] ?? ''));
        $key = "$toa|$ma";

        if (isset($gio[$key])) {
            unset($gio[$key]);                                   // bỏ chọn
        } elseif (!$conMo) {
            $_SESSION['flash_loi'] = 'Chuyến này hiện không nhận đặt vé.';
        } elseif (!ghe_hop_le($chuyen, $toa, $ma)) {
            $_SESSION['flash_loi'] = 'Ghế không hợp lệ.';
        } elseif (isset(ghe_da_ban($conn, $chuyenId)[$key])) {
            $_SESSION['flash_loi'] = "Ghế $ma (toa $toa) vừa có người đặt, vui lòng chọn ghế khác.";
        } elseif (count($gio) >= $pax) {
            $_SESSION['flash_loi'] = "Bạn chỉ chọn tối đa $pax ghế. Hãy bỏ bớt ghế hoặc tăng số hành khách.";
        } else {
            $gio[$key] = ['toa' => $toa, 'ghe' => $ma];          // chọn thêm
        }
        ve_lai($chuyenId, $toaXem, $pax);
    }

    /* --- Xác nhận đặt vé --- */
    if ($action === 'dat_ve') {
        $form['ho_ten_khach']  = trim($_POST['ho_ten_khach'] ?? '');
        $form['so_dien_thoai'] = trim($_POST['so_dien_thoai'] ?? '');
        $form['email']         = trim($_POST['email'] ?? '');
        $form['pttt']          = $_POST['phuong_thuc_thanh_toan'] ?? 'cod';

        if (!$gio) {
            $loi = 'Bạn chưa chọn ghế nào.';
        } elseif ($form['ho_ten_khach'] === '' || mb_strlen($form['ho_ten_khach']) > 100) {
            $loi = 'Vui lòng nhập họ tên hành khách (tối đa 100 ký tự).';
        } elseif (!preg_match('/^[0-9 +().-]{9,20}$/', $form['so_dien_thoai'])) {
            $loi = 'Số điện thoại không hợp lệ.';
        } elseif (!filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
            $loi = 'Email không hợp lệ.';
        } elseif (!isset(PTTT_HOP_LE[$form['pttt']])) {
            $loi = 'Phương thức thanh toán không hợp lệ.';
        } else {
            mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
            try {
                $conn->begin_transaction();

                // Khóa dòng chuyến để các lượt đặt đồng thời xếp hàng lần lượt
                $st = $conn->prepare("SELECT gia_ve, cho_trong, trang_thai
                                      FROM chuyen_tau WHERE id = ? FOR UPDATE");
                $st->bind_param('i', $chuyenId);
                $st->execute();
                $ct = $st->get_result()->fetch_assoc();

                $n = count($gio);
                if ($daDi) {
                    throw new RuntimeException('Chuyến tàu đã khởi hành.');
                }
                if (!$ct || $ct['trang_thai'] === 'tam_ngung') {
                    throw new RuntimeException('Chuyến này hiện không nhận đặt vé.');
                }
                if ((int)$ct['cho_trong'] < $n) {
                    throw new RuntimeException('Chuyến không còn đủ chỗ trống.');
                }

                $daBan = ghe_da_ban($conn, $chuyenId);
                $gia   = (float)$ct['gia_ve'];
                $phi   = (float)PHI_DV;
                $tong  = $gia + $phi;
                $uid   = $_SESSION['user_id'] ?? null;
                $okList = [];

                $ins = $conn->prepare("
                    INSERT INTO don_dat_ve
                    (ma_ve, nguoi_dung_id, chuyen_tau_id, ho_ten_khach, so_dien_thoai, email,
                     toa_so, ma_ghe, gia_ve, phi_dich_vu, tong_tien, phuong_thuc_thanh_toan, trang_thai)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'cho_thanh_toan')");

                foreach ($gio as $key => $g) {
                    if (!ghe_hop_le($chuyen, $g['toa'], $g['ghe'])) {
                        throw new RuntimeException('Có ghế không hợp lệ trong giỏ.');
                    }
                    if (isset($daBan[$key])) {
                        throw new RuntimeException("Ghế {$g['ghe']} (toa {$g['toa']}) vừa có người đặt. Vui lòng chọn lại.");
                    }
                    $maVe = '#VT' . date('Ymd') . strtoupper(bin2hex(random_bytes(3)));
                    $ins->bind_param('siisssisddds',
                        $maVe, $uid, $chuyenId,
                        $form['ho_ten_khach'], $form['so_dien_thoai'], $form['email'],
                        $g['toa'], $g['ghe'], $gia, $phi, $tong, $form['pttt']);
                    $ins->execute();
                    $okList[] = ['ma_ve' => $maVe, 'toa' => $g['toa'], 'ghe' => $g['ghe'], 'tong' => $tong];
                }

                $upd = $conn->prepare("UPDATE chuyen_tau SET cho_trong = cho_trong - ? WHERE id = ?");
                $upd->bind_param('ii', $n, $chuyenId);
                $upd->execute();

                $conn->commit();

                $gio = [];
                $_SESSION['dat_ve_ok'] = $okList;
                session_write_close();
                header("Location: dat-ve.php?id=$chuyenId&done=1");
                exit;
            } catch (RuntimeException $ex) {
                $conn->rollback();
                $loi = $ex->getMessage();
                // Dọn các ghế bị trùng để người dùng chọn lại
                $daBan = ghe_da_ban($conn, $chuyenId);
                foreach (array_keys($gio) as $k) { if (isset($daBan[$k])) unset($gio[$k]); }
            } catch (Throwable $ex) {
                $conn->rollback();
                error_log('dat-ve: ' . $ex->getMessage());
                $loi = 'Có lỗi hệ thống, vui lòng thử lại sau.';
            }
        }
    }
}

/* ---------- Dữ liệu hiển thị ---------- */
$daBan   = ghe_da_ban($conn, $chuyenId);
$soChon  = count($gio);
$tongTien = $soChon * ((float)$chuyen['gia_ve'] + PHI_DV);
$soGheToa = min(GHE_MOI_TOA, $chuyen['tong_so_cho'] - GHE_MOI_TOA * ($toaXem - 1));

$page_title = 'Đặt vé ' . $chuyen['ma_tau'];
$active     = 'search';
include 'header.php';
?>
<style>
  .seat.selected{ background:var(--amber); color:#fff; border-color:var(--amber); }
  .seat.taken{ background:var(--line); color:#999; cursor:not-allowed; }
  .seat-map{ display:grid; grid-template-columns:repeat(6,1fr); gap:8px; max-width:420px; }
  .seat-map .seat{ padding:10px 0; border:1.5px solid var(--line); border-radius:8px; background:#fff; font-weight:600; }
  .coach-tabs{ display:flex; gap:8px; flex-wrap:wrap; margin-bottom:14px; }
  .coach-tabs a{ padding:7px 14px; border:1.5px solid var(--line); border-radius:8px; text-decoration:none; color:inherit; font-size:13.5px; }
  .coach-tabs a.on{ background:var(--navy); color:#fff; border-color:var(--navy); }
  .pax-form{ display:flex; gap:8px; align-items:center; margin-bottom:14px; font-size:13.5px; }
  .picked{ display:flex; justify-content:space-between; align-items:center; font-size:13.5px; padding:4px 0; }
  .legend-box{ display:inline-block; width:14px; height:14px; border-radius:3px; vertical-align:-2px; margin-right:4px; }
</style>

<div class="page-hero">
  <div class="breadcrumb">
    <a href="index.php">Trang chủ</a> /
    <a href="chi-tiet-chuyen.php?id=<?= $chuyenId ?>">Chi tiết chuyến</a> / Đặt vé
  </div>
  <h1>Đặt vé chuyến <?= e($chuyen['ma_tau']) ?></h1>
  <p><?= e($chuyen['ten_tuyen']) ?> · <?= e(substr($chuyen['gio_khoi_hanh'], 0, 5)) ?>,
     <?= date('d/m/Y', strtotime($chuyen['ngay_khoi_hanh'])) ?> · <?= e($chuyen['loai_cho']) ?></p>
</div>

<div class="booking-wrap">
  <div>
    <?php if ($loi): ?><div class="alert alert-danger"><?= e($loi) ?></div><?php endif; ?>
    <?php if (!$conMo): ?>
      <div class="alert alert-danger">Chuyến này hiện không nhận đặt vé (tạm ngưng, hết chỗ hoặc đã khởi hành).</div>
    <?php endif; ?>

    <!-- 1. Chọn ghế -->
    <div class="panel">
      <h3>1. Chọn chỗ ngồi</h3>

      <form method="get" class="pax-form">
        <input type="hidden" name="id" value="<?= $chuyenId ?>">
        <input type="hidden" name="toa" value="<?= $toaXem ?>">
        <label for="pax">Số hành khách:</label>
        <select name="pax" id="pax" onchange="this.form.submit()">
          <?php for ($i = 1; $i <= TOI_DA_GHE; $i++): ?>
            <option value="<?= $i ?>"<?= $i === $pax ? ' selected' : '' ?>><?= $i ?> người</option>
          <?php endfor; ?>
        </select>
        <noscript><button class="btn btn-ghost btn-sm">Áp dụng</button></noscript>
      </form>

      <div class="coach-tabs">
        <?php for ($t = 1; $t <= $soToa; $t++): ?>
          <a href="dat-ve.php?id=<?= $chuyenId ?>&amp;toa=<?= $t ?>&amp;pax=<?= $pax ?>"
             class="<?= $t === $toaXem ? 'on' : '' ?>">Toa <?= $t ?></a>
        <?php endfor; ?>
      </div>

      <form method="post" id="f-seat">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="chon_ghe">
        <input type="hidden" name="chuyen_tau_id" value="<?= $chuyenId ?>">
        <input type="hidden" name="toa_so" value="<?= $toaXem ?>">
        <input type="hidden" name="pax" value="<?= $pax ?>">
        <div class="seat-map">
          <?php for ($i = 0; $i < $soGheToa; $i++):
              $ma    = HANG_GHE[intdiv($i, 6)] . ($i % 6 + 1);
              $key   = "$toaXem|$ma";
              $taken = isset($daBan[$key]);
              $sel   = isset($gio[$key]);
              $cls   = $taken ? 'taken' : ($sel ? 'selected' : '');
          ?>
            <button type="submit" name="ma_ghe" value="<?= $ma ?>" class="seat <?= $cls ?>"
                    <?= ($taken || (!$conMo && !$sel)) ? 'disabled' : '' ?>
                    aria-pressed="<?= $sel ? 'true' : 'false' ?>"><?= $ma ?></button>
          <?php endfor; ?>
        </div>
      </form>

      <div class="seat-legend" style="margin-top:14px;">
        <span><i class="legend-box legend-free"></i> Còn trống</span>
        <span><i class="legend-box legend-selected"></i> Đang chọn</span>
        <span><i class="legend-box legend-taken"></i> Đã đặt</span>
      </div>
    </div>

    <!-- 2 + 3. Thông tin hành khách & thanh toán -->
    <form method="post" id="f-book">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="dat_ve">
      <input type="hidden" name="chuyen_tau_id" value="<?= $chuyenId ?>">
      <input type="hidden" name="pax" value="<?= $pax ?>">
      <input type="hidden" name="toa_so" value="<?= $toaXem ?>">

      <div class="panel">
        <h3>2. Thông tin liên hệ</h3>
        <div class="form-2col">
          <div class="form-group">
            <label for="hoten">Họ và tên</label>
            <input type="text" id="hoten" name="ho_ten_khach" maxlength="100" required
                   value="<?= e($form['ho_ten_khach']) ?>">
          </div>
          <div class="form-group">
            <label for="sdt">Số điện thoại</label>
            <input type="tel" id="sdt" name="so_dien_thoai" maxlength="20" required
                   value="<?= e($form['so_dien_thoai']) ?>">
          </div>
        </div>
        <div class="form-group">
          <label for="email">Email nhận vé điện tử</label>
          <input type="email" id="email" name="email" maxlength="100" required
                 value="<?= e($form['email']) ?>">
        </div>
      </div>

      <div class="panel">
        <h3>3. Phương thức thanh toán</h3>
        <?php foreach (PTTT_HOP_LE as $val => $nhan): ?>
          <label class="pay-option">
            <input type="radio" name="phuong_thuc_thanh_toan" value="<?= $val ?>"
                   <?= $form['pttt'] === $val ? 'checked' : '' ?>> <?= e($nhan) ?>
          </label>
        <?php endforeach; ?>
      </div>
    </form>
  </div>

  <aside class="booking-summary">
    <h3>Tóm tắt đơn đặt vé</h3>
    <div class="sum-row"><span>Chuyến tàu</span><b><?= e($chuyen['ma_tau']) ?></b></div>
    <div class="sum-row"><span>Khởi hành</span><b><?= e(substr($chuyen['gio_khoi_hanh'], 0, 5)) ?>, <?= date('d/m/Y', strtotime($chuyen['ngay_khoi_hanh'])) ?></b></div>
    <div class="sum-row"><span>Giá vé / ghế</span><b><?= format_money($chuyen['gia_ve']) ?></b></div>
    <div class="sum-row"><span>Phí dịch vụ / ghế</span><b><?= format_money(PHI_DV) ?></b></div>

    <div class="sum-row"><span>Ghế đã chọn</span><b><?= $soChon ?> / <?= $pax ?></b></div>
    <?php foreach ($gio as $g): ?>
      <form method="post" class="picked">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="chon_ghe">
        <input type="hidden" name="chuyen_tau_id" value="<?= $chuyenId ?>">
        <input type="hidden" name="toa_so" value="<?= (int)$g['toa'] ?>">
        <input type="hidden" name="ma_ghe" value="<?= e($g['ghe']) ?>">
        <input type="hidden" name="pax" value="<?= $pax ?>">
        <span>Toa <?= (int)$g['toa'] ?> · Ghế <?= e($g['ghe']) ?></span>
        <button type="submit" class="link-x">Bỏ</button>
      </form>
    <?php endforeach; ?>

    <div class="sum-total"><span>Tổng tiền</span><span><?= format_money($tongTien) ?></span></div>
    <button type="submit" form="f-book" class="btn btn-primary btn-block"
            <?= (!$soChon || !$conMo) ? 'disabled' : '' ?>>Xác nhận đặt vé</button>
    <?php if (!$soChon): ?>
      <p style="font-size:12.5px;color:var(--mist);margin-top:8px;">Hãy chọn ít nhất 1 ghế để tiếp tục.</p>
    <?php endif; ?>
  </aside>
</div>

<?php include 'footer.php'; ?>
