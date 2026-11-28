<?php
require_once 'config.php';
$page_title = 'Kết quả tìm kiếm';
$active = 'search';

/* ---------- Các lựa chọn lọc (whitelist) ---------- */
const KHUNG_GIO = [   // nhãn, từ (>=), đến (<) — null = không giới hạn
    'sang_som'   => ['Sáng sớm (00:00 - 06:00)',   '00:00:00', '06:00:00'],
    'buoi_sang'  => ['Buổi sáng (06:00 - 12:00)',  '06:00:00', '12:00:00'],
    'buoi_chieu' => ['Buổi chiều (12:00 - 18:00)', '12:00:00', '18:00:00'],
    'buoi_toi'   => ['Buổi tối (18:00 - 24:00)',   '18:00:00', null],
];
const LOAI_CHO = [    // nhãn, mẫu LIKE
    'ghe_mem' => ['Ghế ngồi mềm',        '%Ghế ngồi%'],
    'nam_k4'  => ['Giường nằm khoang 4', '%khoang 4%'],
    'nam_k6'  => ['Giường nằm khoang 6', '%khoang 6%'],
];
const MUC_GIA = [     // nhãn, điều kiện SQL cố định
    'all'     => ['Tất cả',              ''],
    'duoi500' => ['Dưới 500.000đ',       'ct.gia_ve < 500000'],
    '500_800' => ['500.000đ - 800.000đ', 'ct.gia_ve BETWEEN 500000 AND 800000'],
    'tren800' => ['Trên 800.000đ',       'ct.gia_ve > 800000'],
];
const SAP_XEP = [
    'gio'      => ['Giờ đi sớm nhất', 'ct.ngay_khoi_hanh, ct.gio_khoi_hanh, ct.gia_ve'],
    'gia_tang' => ['Giá thấp nhất',   'ct.gia_ve, ct.ngay_khoi_hanh, ct.gio_khoi_hanh'],
    'gia_giam' => ['Giá cao nhất',    'ct.gia_ve DESC, ct.ngay_khoi_hanh, ct.gio_khoi_hanh'],
];

function chon_trong(string $ten, array $hopLe): array {
    $v = $_GET[$ten] ?? [];
    return array_values(array_intersect(is_array($v) ? $v : [$v], $hopLe));
}
function chk(bool $dk): string { return $dk ? ' checked' : ''; }

/* ---------- Đọc tham số ---------- */
$tu  = (int)($_GET['from'] ?? 0);   // ga_tau.id
$den = (int)($_GET['to'] ?? 0);
$pax = max(1, min(4, (int)($_GET['pax'] ?? 1)));

$ngay = (string)($_GET['date'] ?? '');
$dt   = DateTime::createFromFormat('Y-m-d', $ngay);
if (!$dt || $dt->format('Y-m-d') !== $ngay) $ngay = '';

$tatCaHang = array_column(db_all($conn,
    "SELECT DISTINCT hang_tau FROM chuyen_tau WHERE trang_thai <> 'tam_ngung' ORDER BY hang_tau"), 'hang_tau');

$gioChon  = chon_trong('gio',  array_keys(KHUNG_GIO));
$loaiChon = chon_trong('loai', array_keys(LOAI_CHO));
$hangChon = chon_trong('hang', $tatCaHang);
$giaChon  = (string)($_GET['gia'] ?? 'all');
if (!isset(MUC_GIA[$giaChon])) $giaChon = 'all';
$sxChon   = (string)($_GET['sx'] ?? 'gio');
if (!isset(SAP_XEP[$sxChon])) $sxChon = 'gio';

/* ---------- Dựng truy vấn ---------- */
$loi = '';
if ($tu > 0 && $tu === $den) $loi = 'Ga đi và ga đến phải khác nhau.';

$where  = [
    "ct.trang_thai <> 'tam_ngung'",
    'ct.cho_trong >= ?',
    "(ct.ngay_khoi_hanh > CURDATE() OR (ct.ngay_khoi_hanh = CURDATE() AND ct.gio_khoi_hanh > CURTIME()))",
];
$types  = 'i';
$params = [$pax];

if ($tu > 0)      { $where[] = 'td.ga_di_id = ?';       $types .= 'i'; $params[] = $tu; }
if ($den > 0)     { $where[] = 'td.ga_den_id = ?';      $types .= 'i'; $params[] = $den; }
if ($ngay !== '') { $where[] = 'ct.ngay_khoi_hanh = ?'; $types .= 's'; $params[] = $ngay; }

if ($gioChon) {
    $or = [];
    foreach ($gioChon as $k) {
        [, $a, $b] = KHUNG_GIO[$k];
        if ($b === null) { $or[] = '(ct.gio_khoi_hanh >= ?)'; $types .= 's'; $params[] = $a; }
        else { $or[] = '(ct.gio_khoi_hanh >= ? AND ct.gio_khoi_hanh < ?)'; $types .= 'ss'; array_push($params, $a, $b); }
    }
    $where[] = '(' . implode(' OR ', $or) . ')';
}
if ($loaiChon) {
    $or = [];
    foreach ($loaiChon as $k) { $or[] = 'ct.loai_cho LIKE ?'; $types .= 's'; $params[] = LOAI_CHO[$k][1]; }
    $where[] = '(' . implode(' OR ', $or) . ')';
}
if ($giaChon !== 'all') $where[] = MUC_GIA[$giaChon][1];
if ($hangChon) {
    $where[] = 'ct.hang_tau IN (' . implode(',', array_fill(0, count($hangChon), '?')) . ')';
    $types  .= str_repeat('s', count($hangChon));
    array_push($params, ...$hangChon);
}

$dsChuyen = [];
if (!$loi) {
    $dsChuyen = db_all($conn, "
        SELECT ct.id, ct.ma_tau, ct.hang_tau, ct.gio_khoi_hanh, ct.gio_den, ct.ngay_khoi_hanh,
               ct.thoi_gian_chay, ct.loai_cho, ct.gia_ve, ct.cho_trong, ct.trang_thai,
               td.ten_tuyen, gd.ten_ga AS ga_di, gn.ten_ga AS ga_den
        FROM chuyen_tau ct
        JOIN tuyen_duong td ON td.id = ct.tuyen_duong_id
        JOIN ga_tau gd ON gd.id = td.ga_di_id
        JOIN ga_tau gn ON gn.id = td.ga_den_id
        WHERE " . implode(' AND ', $where) . "
        ORDER BY " . SAP_XEP[$sxChon][1], $types, $params);
}

/* ---------- Tiêu đề ---------- */
$tenGa = [];
if ($tu > 0 || $den > 0) {
    foreach (db_all($conn, 'SELECT id, ten_ga FROM ga_tau WHERE id IN (?, ?)', 'ii', [$tu, $den]) as $g) {
        $tenGa[(int)$g['id']] = $g['ten_ga'];
    }
}
if ($tu && $den && isset($tenGa[$tu], $tenGa[$den]))  $tieuDeTuyen = $tenGa[$tu] . ' → ' . $tenGa[$den];
elseif ($tu && isset($tenGa[$tu]))                    $tieuDeTuyen = 'Từ ' . $tenGa[$tu];
elseif ($den && isset($tenGa[$den]))                  $tieuDeTuyen = 'Đến ' . $tenGa[$den];
else                                                  $tieuDeTuyen = 'Tất cả chuyến tàu';

$thu  = ['Chủ Nhật','Thứ Hai','Thứ Ba','Thứ Tư','Thứ Năm','Thứ Sáu','Thứ Bảy'];
$moTa = ($ngay !== '' ? $thu[(int)$dt->format('w')] . ', ' . $dt->format('d/m/Y') : 'Tất cả ngày sắp tới')
      . " · $pax hành khách · Một chiều";

$giuTimKiem = 'from=' . $tu . '&amp;to=' . $den . '&amp;date=' . e($ngay) . '&amp;pax=' . $pax;

include 'header.php';
?>

<div class="page-hero">
  <div class="breadcrumb"><a href="index.php">Trang chủ</a> / Kết quả tìm kiếm</div>
  <h1><?= e($tieuDeTuyen) ?></h1>
  <p><?= e($moTa) ?></p>
</div>

<div class="results-wrap">

  <aside class="filter-card">
    <form method="get" action="ket-qua.php">
      <input type="hidden" name="from" value="<?= $tu ?>">
      <input type="hidden" name="to"   value="<?= $den ?>">
      <input type="hidden" name="date" value="<?= e($ngay) ?>">
      <input type="hidden" name="pax"  value="<?= $pax ?>">

      <h4>Bộ lọc tìm kiếm</h4>

      <div class="filter-group">
        <div class="f-title">Sắp xếp</div>
        <select name="sx" style="width:100%;padding:8px;border:1.4px solid var(--line);border-radius:8px;">
          <?php foreach (SAP_XEP as $k => $s): ?>
            <option value="<?= $k ?>"<?= $sxChon === $k ? ' selected' : '' ?>><?= e($s[0]) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="filter-group">
        <div class="f-title">Giờ khởi hành</div>
        <?php foreach (KHUNG_GIO as $k => $g): ?>
          <label><input type="checkbox" name="gio[]" value="<?= $k ?>"<?= chk(in_array($k, $gioChon, true)) ?>> <?= e($g[0]) ?></label>
        <?php endforeach; ?>
      </div>

      <div class="filter-group">
        <div class="f-title">Loại chỗ</div>
        <?php foreach (LOAI_CHO as $k => $l): ?>
          <label><input type="checkbox" name="loai[]" value="<?= $k ?>"<?= chk(in_array($k, $loaiChon, true)) ?>> <?= e($l[0]) ?></label>
        <?php endforeach; ?>
      </div>

      <div class="filter-group">
        <div class="f-title">Mức giá</div>
        <?php foreach (MUC_GIA as $k => $m): ?>
          <label><input type="radio" name="gia" value="<?= $k ?>"<?= chk($giaChon === $k) ?>> <?= e($m[0]) ?></label>
        <?php endforeach; ?>
      </div>

      <div class="filter-group">
        <div class="f-title">Hãng tàu</div>
        <?php foreach ($tatCaHang as $hang): ?>
          <label><input type="checkbox" name="hang[]" value="<?= e($hang) ?>"<?= chk(in_array($hang, $hangChon, true)) ?>> <?= e($hang) ?></label>
        <?php endforeach; ?>
      </div>

      <button type="submit" class="btn btn-primary btn-block">Áp dụng bộ lọc</button>
      <a class="btn btn-outline btn-block" style="margin-top:8px;justify-content:center;"
         href="ket-qua.php?<?= $giuTimKiem ?>">Xóa bộ lọc</a>
    </form>
  </aside>

  <section>
    <?php if ($loi): ?><div class="alert alert-danger"><?= e($loi) ?></div><?php endif; ?>

    <div class="results-count"><b><?= count($dsChuyen) ?></b> chuyến tàu phù hợp</div>

    <?php if (!$loi && !$dsChuyen): ?>
      <p style="color:var(--mist);">Không có chuyến nào khớp điều kiện. Hãy thử bỏ bớt bộ lọc, đổi ngày đi hoặc giảm số hành khách.
        <a href="index.php">Tìm lại</a></p>
    <?php endif; ?>

    <?php foreach ($dsChuyen as $c): ?>
      <a class="trip-card" href="chi-tiet-chuyen.php?id=<?= (int)$c['id'] ?>&amp;pax=<?= $pax ?>" style="text-decoration:none;">
        <div class="trip-time"><div class="t"><?= e(gio_phut($c['gio_khoi_hanh'])) ?></div><div class="s"><?= e($c['ga_di']) ?></div></div>
        <div class="trip-line"><div class="dur"><?= e($c['thoi_gian_chay']) ?></div><div class="bar"></div></div>
        <div class="trip-time"><div class="t"><?= e(gio_phut($c['gio_den'])) ?></div><div class="s"><?= e($c['ga_den']) ?></div></div>
        <div class="trip-meta">
          <div class="code">Tàu <?= e($c['ma_tau']) ?> · <?= e($c['loai_cho']) ?></div>
          <div class="name"><?= e($c['hang_tau']) ?> · <?= date('d/m/Y', strtotime($c['ngay_khoi_hanh'])) ?></div>
          <div class="trip-seats<?= ((int)$c['cho_trong'] <= 10 || $c['trang_thai'] === 'sap_het_cho') ? ' low' : '' ?>">
            Còn <?= (int)$c['cho_trong'] ?> chỗ trống<?= $c['trang_thai'] === 'sap_het_cho' ? ' · Sắp hết chỗ' : '' ?>
          </div>
        </div>
        <div class="trip-price">
          <div class="u">Giá từ</div>
          <div class="p"><?= format_money($c['gia_ve']) ?></div>
          <span class="btn btn-primary btn-sm">Chọn chuyến</span>
        </div>
      </a>
    <?php endforeach; ?>
  </section>
</div>

<?php include 'footer.php'; ?>
