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

$eid = (int)$_SESSION['employee']['id'];
$cash = (float)($input['cash'] ?? 0);
$discKey = $input['discount'] ?? 'none';
$items = $input['items'];

// Get cashier name
$stmt = $pdo->prepare("SELECT first_name, last_name FROM employees WHERE id = ?");
$stmt->execute([$eid]);
$emp = $stmt->fetch();
$cashierName = $emp ? $emp['first_name'].' '.$emp['last_name'] : 'Employee';

// Get discount details
$discounts = defined('DISCOUNTS') ? DISCOUNTS : ['none' => ['No Discount', 0]];
$dRate = 0;
$dLabel = 'No Discount';
if (isset($discounts[$discKey])) {
    $dLabel = $discounts[$discKey][0];
    $dRate = $discounts[$discKey][1];
}

// Tax configuration (Change TAX_RATE in your config.php if needed, defaults to 0.12 for 12%)
$taxRate = defined('TAX_RATE') ? TAX_RATE : 0.12; 
$taxName = defined('TAX_NAME') ? TAX_NAME : 'VAT (12%)';

try {
    $pdo->beginTransaction();

    $gross = 0;
    $receiptLines = [];

    foreach ($items as $it) {
        $pid = (int)$it['id'];
        $qty = (int)$it['qty'];
        if ($qty <= 0) continue;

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
        $sub = $price * $qty;
        $gross += $sub;

        $receiptLines[] = [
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
    $netTotal = $gross - $discAmt;

    // Standard POS Tax breakdown (tax included or added)
    // If tax is inclusive: Tax = Total - (Total / (1 + taxRate))
    $taxAmt = round($netTotal - ($netTotal / (1 + $taxRate)), 2);
    $subtotalBeforeTax = round($netTotal - $taxAmt, 2);
    $total = round($netTotal, 2);

    if ($cash < $total) {
        throw new Exception("Cash tendered is less than total amount due.");
    }

    $change = round($cash - $total, 2);

    $pdo->commit();

    $receiptNo = 'RCP-' . date('Ymd-His') . '-' . rand(100, 999);
    echo json_encode([
        'ok' => true,
        'receipt' => [
            'no' => $receiptNo,
            'date' => date('Y-m-d H:i:s'),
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