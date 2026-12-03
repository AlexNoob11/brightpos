<?php
require 'config.php';
require_login(['admin', 'cashier']);

$title = 'Receipt';

$s = $pdo->prepare("SELECT s.*, u.full_name FROM sales s JOIN users u ON u.id = s.user_id WHERE s.id = ?");
$s->execute([(int)($_GET['id'] ?? 0)]);
$sale = $s->fetch();

if (!$sale) {
    die('Not found.');
}

$i = $pdo->prepare("SELECT * FROM sale_items WHERE sale_id = ?");
$i->execute([$sale['id']]);
$items = $i->fetchAll();

include 'includes/header.php';
?>

<div class="card receipt">
    <center>
        <b><?= APP_NAME ?></b><br>
        <?= e($sale['receipt_no']) ?><br>
        <?= e($sale['created_at']) ?><br>
        Cashier: <?= e($sale['full_name']) ?>
    </center>
    <hr>
    <table>
        <?php foreach ($items as $r): ?>
            <tr>
                <td>
                    <?= e($r['name']) ?><br>
                    <?= $r['qty'] ?> × <?= money($r['price']) ?>
                </td>
                <td class="r"><?= money($r['subtotal']) ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
    <hr>
    <p>
        Total: <b><?= money($sale['total']) ?></b><br>
        Cash: <?= money($sale['cash']) ?><br>
        Change: <?= money($sale['change_amt']) ?>
    </p>
    <center>Thank you!</center>
</div>

<p class="noprint" style="text-align:center">
    <button onclick="print()">Print</button>
    <a class="btn sec" href="pos.php">New sale</a>
</p>

<?php include 'includes/footer.php'; ?>
