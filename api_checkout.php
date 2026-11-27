<?php

require 'config.php';
header('Content-Type: application/json');

function out(array $a): never
{
    echo json_encode($a);
    exit;
}

if (empty($_SESSION['user']) || !in_array($_SESSION['user']['role'], ['admin', 'cashier'], true)) {
    out(['ok' => false, 'error' => 'Not authorized.']);
}

$in = json_decode(file_get_contents('php://input'), true);

if (!is_array($in) || !hash_equals($_SESSION['csrf'] ?? '', $in['csrf'] ?? '')) {
    out(['ok' => false, 'error' => 'Invalid token. Reload the page.']);
}

$items = $in['items'] ?? [];
$cash = (float) ($in['cash'] ?? 0);

if (!$items) {
    out(['ok' => false, 'error' => 'Cart is empty.']);
}

try {
    $pdo->beginTransaction();

    $total = 0;
    $lines = [];

    foreach ($items as $it) {
        $s = $pdo->prepare("SELECT * FROM products WHERE id=? AND active=1 FOR UPDATE");
        $s->execute([(int) $it['id']]);
        $p = $s->fetch();
        $q = (int) $it['qty'];

        if (!$p || $q < 1) {
            throw new Exception('Invalid item.');
        }

        if ($p['stock'] < $q) {
            throw new Exception("Not enough stock for {$p['name']}.");
        }

        $sub = round($p['price'] * $q, 2);
        $total += $sub;
        $lines[] = [$p, $q, $sub];
    }

    if ($cash < $total) {
        throw new Exception('Cash received is less than the total (' . money($total) . ').');
    }

    $rn = 'R' . date('ymdHis') . random_int(10, 99);
    $pdo->prepare("INSERT INTO sales(receipt_no,user_id,total,cash,change_amt) VALUES(?,?,?,?,?)")
        ->execute([$rn, $_SESSION['user']['id'], $total, $cash, $cash - $total]);
    $sid = $pdo->lastInsertId();

    $ii = $pdo->prepare("INSERT INTO sale_items(sale_id,product_id,name,price,qty,subtotal) VALUES(?,?,?,?,?,?)");
    $us = $pdo->prepare("UPDATE products SET stock=stock-? WHERE id=?");

    foreach ($lines as [$p, $q, $sub]) {
        $ii->execute([$sid, $p['id'], $p['name'], $p['price'], $q, $sub]);
        $us->execute([$q, $p['id']]);
    }

    $pdo->commit();
    out(['ok' => true, 'id' => $sid]);
} catch (Exception $x) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    out(['ok' => false, 'error' => $x->getMessage()]);
}
