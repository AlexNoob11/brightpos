<?php require 'config.php';
$to = IS_EMP ? 'employee' : 'staff';
$_SESSION = [];
$p = session_get_cookie_params();
setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
session_destroy();
header('Location: login.php?type=' . $to);