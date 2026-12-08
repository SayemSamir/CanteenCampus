<?php
// ============================================================
// config.php - Session, Language, Auth helpers, DB connection
// ============================================================

// ---------- Session (secure cookie) ----------
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_samesite', 'Lax');
    session_start();
}
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');

// ---------- Language (বাংলা / English toggle) ----------
$lang = 'bn';
if (isset($_COOKIE['lang']) && in_array($_COOKIE['lang'], ['bn','en'])) {
    $lang = $_COOKIE['lang'];
}
if (isset($_GET['lang']) && in_array($_GET['lang'], ['bn','en'])) {
    $lang = $_GET['lang'];
    setcookie('lang', $lang, time() + 31536000, '/');
}
$GLOBALS['lang'] = $lang;

function isEn() { return ($GLOBALS['lang'] ?? 'bn') === 'en'; }
function tr($bn, $en) { return isEn() ? $en : $bn; }

// ---------- Auth helpers ----------
function currentUser() { return $_SESSION['user'] ?? null; }
function isAdmin() { $u = currentUser(); return $u && $u['role'] === 'admin'; }
function isStudent() { $u = currentUser(); return $u && $u['role'] === 'student'; }
function myCustomerId() { $u = currentUser(); return $u ? (int)($u['customer_id'] ?? 0) : 0; }

function requireLogin() {
    if (!currentUser()) { header('Location: login.php'); exit; }
    // ৩০ মিনিট নিষ্ক্রিয় থাকলে সেশন শেষ
    if (isset($_SESSION['last_activity']) && time() - $_SESSION['last_activity'] > 1800) {
        session_unset(); session_destroy();
        header('Location: login.php?timeout=1'); exit;
    }
    $_SESSION['last_activity'] = time();
}
function requireAdminPage() {
    requireLogin();
    if (!isAdmin()) { header('Location: index.php'); exit; }
}

// ---------- CSRF ----------
function csrfToken() {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrfField() {
    return '<input type="hidden" name="csrf" value="' . csrfToken() . '">';
}
function verifyCsrf() {
    return isset($_POST['csrf']) && isset($_SESSION['csrf'])
        && hash_equals($_SESSION['csrf'], $_POST['csrf']);
}

// ---------- Database ----------
$host = "localhost";
$user = "root";
$pass = "";
$db   = "canteen_db";

$conn = mysqli_connect($host, $user, $pass, $db);
if (!$conn) {
    die("ডেটাবেজে সংযোগ করা যায়নি: " . mysqli_connect_error());
}
mysqli_set_charset($conn, "utf8mb4");
?>
