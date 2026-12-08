<?php
// রসিদ / Receipt — ডেটাবেজ থেকে আসল তথ্য দিয়ে
require_once "header.php";

$oid = (int)($_GET['order_id'] ?? 0);
$err = ""; $o = null; $items = null; $paidNet = 0; $methodsUsed = [];

if ($oid > 0) {
    $stmt = $conn->prepare("SELECT o.*, c.name AS customer_name, c.student_id, c.phone
                            FROM orders o JOIN customers c ON o.customer_id=c.id WHERE o.id = ?");
    $stmt->bind_param('i', $oid); $stmt->execute();
    $o = $stmt->get_result()->fetch_assoc();
    if ($o && isStudent() && (int)$o['customer_id'] !== myCustomerId()) $o = null;
    if ($o) {
        $stmt = $conn->prepare("SELECT f.name, oi.quantity, oi.price FROM order_items oi
                                JOIN food_items f ON f.id=oi.food_id WHERE oi.order_id = ?");
        $stmt->bind_param('i', $oid); $stmt->execute();
        $items = $stmt->get_result();
        $stmt = $conn->prepare("SELECT COALESCE(SUM(CASE WHEN type='Payment' THEN amount ELSE -amount END),0) s FROM payments WHERE order_id = ?");
        $stmt->bind_param('i', $oid); $stmt->execute();
        $paidNet = (float)$stmt->get_result()->fetch_assoc()['s'];
        $stmt = $conn->prepare("SELECT DISTINCT method FROM payments WHERE order_id = ? AND type='Payment'");
        $stmt->bind_param('i', $oid); $stmt->execute();
        $mr = $stmt->get_result();
        while ($m = mysqli_fetch_assoc($mr)) $methodsUsed[] = methodText($m['method']);
    }
}
if (!$o) $err = tr("এই অর্ডারটি খুঁজে পাওয়া যায়নি, অথবা এটি আপনার অর্ডার নয়।","This order was not found, or it is not your order.");
?>

<h2 class="page-title">🧾 <?php echo tr('অর্ডার রসিদ','Order Receipt'); ?></h2>

<?php if ($err) { ?>
<div class="err"><?php echo $err; ?></div>
<p><a class="btn" href="orders.php">← <?php echo tr('অর্ডার তালিকায় ফিরুন','Back to Orders'); ?></a></p>
<?php } else { $dueAmt = (float)$o['total_amount'] - $paidNet; ?>
<div class="card" style="max-width:640px;margin:auto">
  <div class="receipt" style="border:none;background:#fff;text-align:left">
    <div style="text-align:center;border-bottom:2px dashed #fed7aa;padding-bottom:12px;margin-bottom:14px">
      <div style="font-size:24px">🍽️ <b><?php echo tr('ক্যাম্পাস ক্যান্টিন','Campus Canteen'); ?></b></div>
      <div style="color:#78716c;font-size:13px"><?php echo tr('অর্ডার রসিদ','Order Receipt'); ?></div>
    </div>
    <div class="summary-row"><span><?php echo tr('টোকেন','Token'); ?></span><b style="font-size:20px;color:var(--primary-dark)"><?php echo htmlspecialchars($o['token_no']); ?></b></div>
    <div class="summary-row"><span><?php echo tr('অর্ডার নং','Order ID'); ?></span><b>#<?php echo $o['id']; ?></b></div>
    <div class="summary-row"><span><?php echo tr('কাস্টমার','Customer'); ?></span><b><?php echo htmlspecialchars($o['customer_name']); ?> (<?php echo htmlspecialchars($o['student_id']); ?>)</b></div>
    <div class="summary-row"><span><?php echo tr('তারিখ ও সময়','Date & Time'); ?></span><b><?php echo bnDateTime($o['order_date']); ?></b></div>
    <div class="summary-row"><span><?php echo tr('অবস্থা','Status'); ?></span><span class="badge st-<?php echo htmlspecialchars($o['status']); ?>"><?php echo bnStatusText($o['status']); ?></span></div>

    <table>
      <tr><th><?php echo tr('আইটেম','Item'); ?></th><th><?php echo tr('পরিমাণ','Qty'); ?></th><th><?php echo tr('একক দাম','Unit Price'); ?></th><th><?php echo tr('উপমোট','Subtotal'); ?></th></tr>
      <?php while ($i = mysqli_fetch_assoc($items)) { ?>
      <tr><td><?php echo htmlspecialchars(dataText($i['name'])); ?></td><td><?php echo $i['quantity']; ?></td><td>৳<?php echo $i['price']; ?></td><td>৳<?php echo $i['price']*$i['quantity']; ?></td></tr>
      <?php } ?>
    </table>

    <div class="summary-row" style="margin-top:10px"><span><?php echo tr('মোট বিল','Total Amount'); ?></span><b>৳<?php echo number_format((float)$o['total_amount'],0); ?></b></div>
    <div class="summary-row"><span><?php echo tr('পরিশোধিত','Paid'); ?></span><b style="color:#16a34a">৳<?php echo number_format($paidNet,0); ?></b></div>
    <div class="summary-row"><span><?php echo tr('বাকি','Due'); ?></span><b style="color:<?php echo $dueAmt > 0 ? '#dc2626' : '#16a34a'; ?>">৳<?php echo number_format(max(0,$dueAmt),0); ?></b></div>
    <?php if (!empty($methodsUsed)) { ?>
    <div class="summary-row"><span><?php echo tr('পেমেন্ট মাধ্যম','Payment Method'); ?></span><b><?php echo htmlspecialchars(implode(', ', $methodsUsed)); ?></b></div>
    <?php } ?>
    <div style="text-align:center;margin-top:18px;color:#78716c;font-size:13px"><?php echo tr('ধন্যবাদ! আবার আসবেন।','Thank you! Please come again.'); ?></div>
  </div>
  <div style="text-align:center;margin-top:16px" class="no-print">
    <button class="btn btn-green" onclick="window.print()">🖨️ <?php echo tr('রসিদ ছাপুন','Print Receipt'); ?></button>
    <a class="btn btn-outline" href="orders.php">← <?php echo tr('অর্ডারসমূহ','Orders'); ?></a>
  </div>
</div>
<?php } ?>

<?php require_once "footer.php"; ?>
