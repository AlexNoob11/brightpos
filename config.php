<?php
/* ---------- Separate sessions for staff and employees ----------
   Staff    -> cookie "BPOS_STAFF"
   Employee -> cookie "BPOS_EMP"  */
$__script = basename($_SERVER['SCRIPT_NAME'] ?? '');
$__type   = $_POST['type'] ?? $_GET['type'] ?? '';

define(
  'IS_EMP',
  in_array($__script, ['employee_dashboard.php', 'employee_payslips.php', 'employee_checkout.php'], true)
  || (in_array($__script, ['login.php', 'logout.php'], true) && $__type === 'employee')
);

session_name(IS_EMP ? 'BPOS_EMP' : 'BPOS_STAFF');
session_set_cookie_params([
  'lifetime' => 0,
  'path'     => '/',
  'secure'   => !empty($_SERVER['HTTPS']),
  'httponly' => true,
  'samesite' => 'Lax',
]);
session_start();

const DB_HOST  = 'localhost';
const DB_NAME  = 'pos_system';
const DB_USER  = 'root';
const DB_PASS  = '';
const APP_NAME = 'BrightPOS';
const CUR      = '₱';

// Discount options: key => [label, rate]. Change the rates to match your store policy.
const DISCOUNTS = [
  'senior'   => ['Senior Citizen',  0.20],
  'card'     => ['With Disc. Card', 0.10],
  'employee' => ['Employee Disc.',  0.15],
  'none'     => ['No Discount',     0],
];

const CATEGORIES = ['Perfumes', 'Local Bag Products', 'Shoes', 'Lights', 'Kitchen Utensils'];

try {
  $pdo = new PDO(
    "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
    DB_USER,
    DB_PASS,
    [
      PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
      PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]
  );
} catch (PDOException $e) {
  die('Database connection failed. Check config.php');
}

function e($s)
{
  return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

function money($n)
{
  return CUR . number_format((float)$n, 2);
}

function csrf()
{
  if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
  }
  return $_SESSION['csrf'];
}

function csrf_field()
{
  return '<input type="hidden" name="csrf" value="' . csrf() . '">';
}

function csrf_check()
{
  if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
    die('Invalid request token.');
  }
}

function require_login(array $roles = [])
{
  if (empty($_SESSION['user'])) {
    header('Location: login.php?type=staff');
    exit;
  }
  if ($roles && !in_array($_SESSION['user']['role'], $roles, true)) {
    http_response_code(403);
    die('Access denied.');
  }
}

function flash($m = null, $t = 'ok')
{
  if ($m !== null) {
    $_SESSION['flash'] = [$m, $t];
    return;
  }
  if (!empty($_SESSION['flash'])) {
    [$m, $t] = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return "<div class='alert $t' role='status'>" . e($m) . "</div>";
  }
  return '';
}
