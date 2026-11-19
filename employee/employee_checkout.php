<?php
require '../config.php';
header('Content-Type: application/json');

if (empty($_SESSION['employee'])) {
    echo json_encode(['ok' => false, 'error' => 'Unauthorized session. Please log in again.']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
if (!$input || empty($input['items'])) {
    echo json_encode(['ok' => false, 'error' => 'Invalid order data received.']);
    exit;
}

if (function_exists('csrf')) {
    $token = $input['csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!hash_equals((string)csrf(), (string)$token)) {
        echo json_encode(['ok' => false, 'error' => 'Invalid CSRF token. Please refresh the page.']);
        exit;
    }
}

$eid = (int)$_SESSION['employee']['id'];
$cash = (float)($input['cash'] ?? 0);
$discKey = $input['discount'] ?? 'none';
$items = $input['items'];

// Get cashier name from employees
$stmt = $pdo->prepare("SELECT first_name, last_name FROM employees WHERE id = ?");
$stmt->execute([$eid]);
$emp = $stmt->fetch();
$cashierName = $emp ? trim($emp['first_name'] . ' ' . $emp['last_name']) : 'Employee';

// Get discount details
$discounts = defined('DISCOUNTS') ? DISCOUNTS : ['none' => ['No Discount', 0]];
$dRate = 0;
$dLabel = 'No Discount';
if (isset($discounts[$discKey])) {
    $dLabel = $discounts[$discKey][0];
    $dRate = (float)$discounts[$discKey][1];
}

// Tax configuration (defaults to 12% VAT)
$taxRate = defined('TAX_RATE') ? (float)TAX_RATE : 0.12;
$taxName = defined('TAX_NAME') ? TAX_NAME : 'VAT (12%)';

try {
    $pdo->beginTransaction();

    $gross = 0;
    $receiptLines = [];

    foreach ($items as $it) {
        $pid = (int)($it['id'] ?? 0);
        $qty = (int)($it['qty'] ?? 0);
        if ($pid <= 0 || $qty <= 0) continue;

        $pStmt = $pdo->prepare("SELECT id, name, price, stock FROM products WHERE id = ? AND active = 1 FOR UPDATE");
        $pStmt->execute([$pid]);
        $prod = $pStmt->fetch();

        if (!$prod) {
            throw new Exception("Product not found or inactive.");
        }
        if ((int)$prod['stock'] < $qty) {
            throw new Exception("Insufficient stock for " . $prod['name'] . " (Available: " . $prod['stock'] . ")");
        }

        // Deduct stock
        $upd = $pdo->prepare("UPDATE products SET stock = stock - ? WHERE id = ?");
        $upd->execute([$qty, $pid]);

        $price = (float)$prod['price'];
        $sub = round($price * $qty, 2);
        $gross = round($gross + $sub, 2);

        $receiptLines[] = [
            'product_id' => (int)$prod['id'],
            'name' => $prod['name'],
            'qty' => $qty,
            'price' => $price,
            'sub' => $sub
        ];
    }

    if (empty($receiptLines)) {
        throw new Exception("No valid items in the order cart.");
    }

    $discAmt = round($gross * $dRate, 2);
    $netTotal = round($gross - $discAmt, 2);

    $subtotalBeforeTax = $netTotal;
    $taxAmt = round($subtotalBeforeTax * $taxRate, 2);
    $total = round($subtotalBeforeTax + $taxAmt, 2);

    if ($cash < $total) {
        throw new Exception("Cash tendered is less than total amount due.");
    }

    $change = round($cash - $total, 2);
    $now = date('Y-m-d H:i:s');
    $receiptNo = 'RCP-' . date('Ymd-His') . '-' . rand(100, 999);

    $saleStmt = $pdo->prepare("
        INSERT INTO sales (
            receipt_no, user_id, employee_id, subtotal,
            discount_type, discount_amt, total, cash, change_amt, created_at
        ) VALUES (?, NULL, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $saleStmt->execute([
        $receiptNo,
        $eid,
        $subtotalBeforeTax,
        $discKey,
        $discAmt,
        $total,
        $cash,
        $change,
        $now
    ]);
    $saleId = (int)$pdo->lastInsertId();

    $itemStmt = $pdo->prepare("
        INSERT INTO sale_items (sale_id, product_id, name, qty, price, subtotal)
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    foreach ($receiptLines as $line) {
        $itemStmt->execute([
            $saleId,
            $line['product_id'],
            $line['name'],
            $line['qty'],
            $line['price'],
            $line['sub']
        ]);
    }

    $pdo->commit();

    echo json_encode([
        'ok' => true,
        'sale_id' => $saleId,
        'receipt' => [
            'no' => $receiptNo,
            'date' => $now,
            'cashier' => $cashierName,
            'lines' => $receiptLines,
            'gross' => $gross,
            'disc' => $discAmt,
            'dlabel' => $dLabel,
            'rate' => $dRate,
            'subtotal_before_tax' => $subtotalBeforeTax,
            'tax_name' => $taxName,
            'tax_amt' => $taxAmt,
            'total' => $total,
            'cash' => $cash,
            'change' => $change
        ]
    ]);

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
}