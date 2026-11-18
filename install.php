<?php // Run ONCE after importing schema.sql, then DELETE this file.
require 'config.php';
if($pdo->query("SELECT COUNT(*) FROM users")->fetchColumn()>0) die('Already installed. Delete install.php.');
$pdo->prepare("INSERT INTO users(username,password,full_name,role) VALUES('admin',?,?,'admin')")->execute([password_hash('Admin@12345',PASSWORD_DEFAULT),'System Administrator']);
echo 'Admin created. Login: admin / Admin@12345 — change it immediately and delete install.php.';
