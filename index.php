<?php
require_once 'config.php';
$page_title = 'Trang chủ';
$active = 'home';

// 4 tuyến đầu tiên, kèm giá thấp nhất và thời gian chạy của chuyến rẻ nhất còn mở bán
$tuyen = db_all($conn, "
    SELECT td.id, td.ten_tuyen, td.hinh_anh, td.ga_di_id, td.ga_den_id,
        (SELECT MIN(ct.gia_ve) FROM chuyen_tau ct
          WHERE ct.tuyen_duong_id = td.id AND ct.trang_thai <> 'tam_ngung'
            AND ct.ngay_khoi_hanh >= CURDATE()) AS gia_tu,
        (SELECT ct.thoi_gian_chay FROM chuyen_tau ct
          WHERE ct.tuyen_duong_id = td.id AND ct.trang_thai <> 'tam_ngung'
            AND ct.ngay_khoi_hanh >= CURDATE()
          ORDER BY ct.gia_ve LIMIT 1) AS thoi_gian
    FROM tuyen_duong td
    ORDER BY td.id
    LIMIT 4");

$ga_list = db_all($conn, "SELECT id, ten_ga FROM ga_tau ORDER BY ten_ga");
$anh_mac_dinh = 'https://images.unsplash.com/photo-1528127269322-539801943592';

include 'header.php';
?>

<section class="banner">
  <h1>Đặt vé tàu hỏa trực tuyến</h1>
  <h2>Nhanh chóng — An toàn — Tiện lợi</h2>
  <p>Đặt vé tàu trực tuyến dễ dàng,<br>lựa chọn chuyến tàu và chỗ ngồi phù hợp.</p>
</section>

<form class="search-box" action="ket-qua.php" method="get" id="f-search">
  <div class="trip-type">
    <label><input type="radio" checked> Một chiều</label>
  </div>
  <div class="search-fields">
    <div class="field">
      <label for="from">Ga đi</label>
      <select name="from" id="from" required>
        <option value="">Chọn ga đi</option>
        <?php foreach ($ga_list as $g): ?>
          <option value="<?= (int)$g['id'] ?>"><?= e($g['ten_ga']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="field">
      <label for="to">Ga đến</label>
      <select name="to" id="to" required>
        <option value="">Chọn ga đến</option>
        <?php foreach ($ga_list as $g): ?>
          <option value="<?= (int)$g['id'] ?>"><?= e($g['ten_ga']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="field">
      <label for="date">Ngày đi</label>
      <input type="date" name="date" id="date" required min="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d') ?>">
    </div>
    <div class="field">
      <label for="pax">Số hành khách</label>
      <select name="pax" id="pax">
        <?php for ($i = 1; $i <= 4; $i++): ?>
          <option value="<?= $i ?>"><?= $i ?> người</option>
        <?php endfor; ?>
      </select>
    </div>
    <button class="search-btn" type="submit">🔍 Tìm kiếm</button>
  </div>
</form>
<script>
// Không cho chọn ga đi trùng ga đến
document.getElementById('f-search').addEventListener('submit', function (ev) {
  if (this.from.value && this.from.value === this.to.value) {
    ev.preventDefault();
    alert('Ga đi và ga đến phải khác nhau.');
  }
});
</script>

<main class="content">
  <section class="features">
    <div class="feature"><div class="feature-icon">🛡️</div><h3>An toàn, tin cậy</h3><p>Hệ thống đặt vé trực tuyến nhanh chóng và an toàn.</p></div>
    <div class="feature"><div class="feature-icon">⚡</div><h3>Nhanh chóng</h3><p>Đặt vé chỉ với vài thao tác đơn giản.</p></div>
    <div class="feature"><div class="feature-icon">🎫</div><h3>Nhiều ưu đãi</h3><p>Nhiều chương trình khuyến mãi hấp dẫn.</p></div>
    <div class="feature"><div class="feature-icon">🎧</div><h3>Hỗ trợ 24/7</h3><p>Luôn sẵn sàng giải đáp mọi thắc mắc.</p></div>
  </section>

  <div class="section-title">
    <h2>Tuyến đường phổ biến</h2>
    <p>Khám phá những hành trình được nhiều hành khách lựa chọn</p>
  </div>

  <section class="routes">
    <?php foreach ($tuyen as $t): ?>
    <a class="route" href="ket-qua.php?from=<?= (int)$t['ga_di_id'] ?>&amp;to=<?= (int)$t['ga_den_id'] ?>">
      <img src="<?= e($t['hinh_anh'] ?: $anh_mac_dinh) ?>" alt="<?= e($t['ten_tuyen']) ?>" loading="lazy">
      <div class="route-info">
        <h3><?= e($t['ten_tuyen']) ?></h3>
        <?php if ($t['gia_tu'] !== null): ?>
          <p>Thời gian: <?= e($t['thoi_gian']) ?></p>
          <div class="price">Từ <?= format_money($t['gia_tu']) ?></div>
        <?php else: ?>
          <p>Chưa có chuyến sắp tới</p>
        <?php endif; ?>
      </div>
    </a>
    <?php endforeach; ?>
  </section>
</main>

<?php include 'footer.php'; ?>
