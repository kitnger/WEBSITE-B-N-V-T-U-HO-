<?php
require_once 'config.php';

$id  = (int)($_GET['id'] ?? 0);
$pax = max(1, min(4, (int)($_GET['pax'] ?? 1)));

$chuyen = db_one($conn, "
    SELECT ct.*, td.ten_tuyen, td.hinh_anh, gd.ten_ga AS ga_di, gn.ten_ga AS ga_den
    FROM chuyen_tau ct
    JOIN tuyen_duong td ON ct.tuyen_duong_id = td.id
    JOIN ga_tau gd ON td.ga_di_id = gd.id
    JOIN ga_tau gn ON td.ga_den_id = gn.id
    WHERE ct.id = ?", 'i', [$id]);

if (!$chuyen) {
    http_response_code(404);
    $page_title = 'Không tìm thấy chuyến';
    include 'header.php';
    echo '<main class="content"><p>Không tìm thấy chuyến tàu. <a href="ket-qua.php">Quay lại tìm vé</a></p></main>';
    include 'footer.php';
    exit;
}

$danh_gia = db_all($conn,
    "SELECT ho_ten, so_sao, noi_dung, ngay_danh_gia FROM danh_gia
     WHERE chuyen_tau_id = ? ORDER BY ngay_danh_gia DESC LIMIT 10", 'i', [$id]);
$tk = db_one($conn,
    "SELECT COUNT(*) AS n, AVG(so_sao) AS tb FROM danh_gia WHERE chuyen_tau_id = ?", 'i', [$id]);

$daDi   = strtotime($chuyen['ngay_khoi_hanh'] . ' ' . $chuyen['gio_khoi_hanh']) <= time();
$conMo  = $chuyen['trang_thai'] !== 'tam_ngung' && (int)$chuyen['cho_trong'] > 0 && !$daDi;
$lyDo   = $chuyen['trang_thai'] === 'tam_ngung' ? 'Chuyến tạm ngưng'
        : ($daDi ? 'Chuyến đã khởi hành'
        : ((int)$chuyen['cho_trong'] <= 0 ? 'Đã hết chỗ' : ''));

$page_title = 'Chi tiết chuyến ' . $chuyen['ma_tau'];
$active = 'search';
include 'header.php';
?>

<div class="page-hero">
  <div class="breadcrumb">
    <a href="index.php">Trang chủ</a> /
    <a href="javascript:history.back()">Kết quả tìm kiếm</a> / Chi tiết chuyến
  </div>
  <h1>Tàu <?= e($chuyen['ma_tau']) ?> · <?= e($chuyen['ten_tuyen']) ?></h1>
  <p><?= e(gio_phut($chuyen['gio_khoi_hanh'])) ?>, <?= date('d/m/Y', strtotime($chuyen['ngay_khoi_hanh'])) ?> · <?= e($chuyen['loai_cho']) ?></p>
</div>

<div class="detail-wrap">
  <div>
    <div class="detail-gallery">
      <img src="<?= e($chuyen['hinh_anh'] ?: 'https://images.unsplash.com/photo-1528127269322-539801943592') ?>" alt="Tuyến <?= e($chuyen['ten_tuyen']) ?>">
    </div>

    <div class="info-grid">
      <div class="info-item"><div class="k">Mã tàu</div><div class="v"><?= e($chuyen['ma_tau']) ?></div></div>
      <div class="info-item"><div class="k">Hãng tàu</div><div class="v"><?= e($chuyen['hang_tau']) ?></div></div>
      <div class="info-item"><div class="k">Ga đi</div><div class="v"><?= e($chuyen['ga_di']) ?> — <?= e(gio_phut($chuyen['gio_khoi_hanh'])) ?></div></div>
      <div class="info-item"><div class="k">Ga đến</div><div class="v"><?= e($chuyen['ga_den']) ?> — <?= e(gio_phut($chuyen['gio_den'])) ?></div></div>
      <div class="info-item"><div class="k">Thời gian di chuyển</div><div class="v"><?= e($chuyen['thoi_gian_chay']) ?></div></div>
      <div class="info-item"><div class="k">Loại chỗ</div><div class="v"><?= e($chuyen['loai_cho']) ?></div></div>
      <div class="info-item"><div class="k">Chỗ trống</div><div class="v"><?= (int)$chuyen['cho_trong'] ?> / <?= (int)$chuyen['tong_so_cho'] ?> chỗ</div></div>
    </div>

    <h3>Đánh giá hành khách</h3>
    <?php if ((int)$tk['n'] > 0): ?>
      <p class="rating-summary"><b><?= number_format((float)$tk['tb'], 1) ?></b> / 5 ★ · <?= (int)$tk['n'] ?> đánh giá</p>
    <?php endif; ?>
    <?php if (!$danh_gia): ?>
      <p>Chưa có đánh giá.</p>
    <?php else: foreach ($danh_gia as $r): $s = max(0, min(5, (int)$r['so_sao'])); ?>
      <div class="review">
        <div class="who"><?= e($r['ho_ten']) ?> <small style="color:var(--mist);"><?= date('d/m/Y', strtotime($r['ngay_danh_gia'])) ?></small></div>
        <div class="stars"><?= str_repeat('★', $s) . str_repeat('☆', 5 - $s) ?></div>
        <p><?= e($r['noi_dung']) ?></p>
      </div>
    <?php endforeach; endif; ?>
  </div>

  <aside class="booking-summary">
    <h3>Tóm tắt đặt vé</h3>
    <div class="sum-row"><span>Chuyến tàu</span><b><?= e($chuyen['ma_tau']) ?></b></div>
    <div class="sum-row"><span>Ngày đi</span><b><?= date('d/m/Y', strtotime($chuyen['ngay_khoi_hanh'])) ?></b></div>
    <div class="sum-row"><span>Loại chỗ</span><b><?= e($chuyen['loai_cho']) ?></b></div>
    <div class="sum-row"><span>Số hành khách</span><b><?= $pax ?></b></div>
    <div class="sum-total"><span>Giá vé / người</span><span><?= format_money($chuyen['gia_ve']) ?></span></div>
    <?php if ($conMo): ?>
      <a href="dat-ve.php?id=<?= (int)$chuyen['id'] ?>&amp;pax=<?= $pax ?>" class="btn btn-primary btn-block">Chọn chỗ &amp; đặt vé</a>
    <?php else: ?>
      <button class="btn btn-primary btn-block" disabled><?= e($lyDo) ?></button>
    <?php endif; ?>
  </aside>
</div>

<?php include 'footer.php'; ?>
