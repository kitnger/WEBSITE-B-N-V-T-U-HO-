<?php
/* =========================================================
   config.php — kết nối CSDL, session, hàm dùng chung
   (mọi trang đều require_once file này đầu tiên)
   ========================================================= */
const DB_HOST = 'localhost';
const DB_USER = 'root';
const DB_PASS = '';
const DB_NAME = 'ql_vetau';

date_default_timezone_set('Asia/Ho_Chi_Minh');

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => !empty($_SERVER['HTTPS']),
    ]);
    session_start();
}

// Lỗi SQL ném thành exception; người dùng chỉ thấy thông báo chung, chi tiết ghi vào log
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
set_exception_handler(function (Throwable $ex) {
    error_log((string)$ex);
    if (!headers_sent()) http_response_code(500);
    echo 'Có lỗi hệ thống, vui lòng thử lại sau.';
});

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
$conn->set_charset('utf8mb4');
$conn->query("SET time_zone = '+07:00'");   // NOW()/CURDATE() cùng múi giờ với PHP

/* ---------- Truy vấn nhanh (prepared statement) ---------- */
function db_all(mysqli $conn, string $sql, string $types = '', array $params = []): array {
    $st = $conn->prepare($sql);
    if ($params) $st->bind_param($types, ...$params);
    $st->execute();
    return $st->get_result()->fetch_all(MYSQLI_ASSOC);
}
function db_one(mysqli $conn, string $sql, string $types = '', array $params = []): ?array {
    return db_all($conn, $sql, $types, $params)[0] ?? null;
}
/** INSERT/UPDATE/DELETE, trả về số dòng bị ảnh hưởng. */
function db_exec(mysqli $conn, string $sql, string $types = '', array $params = []): int {
    $st = $conn->prepare($sql);
    if ($params) $st->bind_param($types, ...$params);
    $st->execute();
    return $st->affected_rows;
}

/* ---------- Hiển thị ---------- */
function e(mixed $s): string {
    return htmlspecialchars((string)($s ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
function format_money(mixed $n): string {
    return number_format((float)$n, 0, ',', '.') . 'đ';
}
function gio_phut(string $t): string {
    return substr($t, 0, 5);
}
/** Trả về [nhãn, class badge] của trạng thái vé. */
function trang_thai_ve(string $tt): array {
    return match ($tt) {
        'da_xac_nhan'    => ['Đã xác nhận', 'badge-success'],
        'cho_thanh_toan' => ['Chờ thanh toán', 'badge-pending'],
        'da_huy'         => ['Đã hủy', 'badge-danger'],
        default          => [$tt, ''],
    };
}

/* ---------- Đăng nhập ---------- */
function is_logged_in(): bool {
    return isset($_SESSION['user_id']);
}
function require_login(): void {
    if (!is_logged_in()) {
        header('Location: dang-nhap.php?next=' . urlencode(basename($_SERVER['SCRIPT_NAME'])));
        exit;
    }
}
/** Hỗ trợ cả mật khẩu đã băm và mật khẩu plain-text cũ trong dữ liệu mẫu. */
function mat_khau_dung(string $nhap, string $luu): bool {
    if (password_get_info($luu)['algo'] !== null) {
        return password_verify($nhap, $luu);
    }
    return hash_equals($luu, $nhap);
}

/* ---------- CSRF ---------- */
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

/* ---------- Thông báo 1 lần (flash) ---------- */
function flash_set(string $loai, string $nd): void {
    $_SESSION['flash'] = ['loai' => $loai, 'nd' => $nd];   // loai: success | danger | info
}
function flash_show(): void {
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        echo '<div class="alert alert-' . e($f['loai']) . '">' . e($f['nd']) . '</div>';
    }
}
