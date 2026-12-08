<?php
// রিপোর্ট / Reports — admin only, date range + CSV export + print
require_once __DIR__ . "/config.php";
requireAdminPage();

// ---------- Range নির্ধারণ ----------
$range = $_GET['range'] ?? 'month';
$from = $_GET['date_from'] ?? '';
$to = $_GET['date_to'] ?? '';
$today = date('Y-m-d');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
    if ($range === 'today') { $from = $today; $to = $today; }
    elseif ($range === 'week') { $from = date('Y-m-d', strtotime('-6 days')); $to = $today; }
    elseif ($range === 'year') { $from = date('Y-01-01'); $to = $today; }
    else { $range = 'month'; $from = date('Y-m-01'); $to = $today; }
}
$fromDt = $from . ' 00:00:00';
$toDt = $to . ' 23:59:59';

// ---------- CSV Export (HTML-এর আগে) ----------
if (($_GET['export'] ?? '') === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="canteen-report-' . $from . '-' . $to . '.csv"');
    $out = fopen('php://output', 'w');
    fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF)); // Excel-এর জন্য BOM
    fputcsv($out, ['Campus Canteen Report', $from, $to]);
    fputcsv($out, ['Metric', 'Value']);
    $q = $conn->prepare("SELECT COUNT(*) c, COALESCE(SUM(total_amount),0) billed FROM orders WHERE status!='Cancelled' AND order_date BETWEEN ? AND ?");
    $q->bind_param('ss', $fromDt, $toDt); $q->execute(); $s = $q->get_result()->fetch_assoc();
    $q = $conn->prepare("SELECT COALESCE(SUM(CASE WHEN p.type='Payment' THEN p.amount ELSE -p.amount END),0) s FROM payments p JOIN orders o ON o.id=p.order_id WHERE o.status!='Cancelled' AND p.paid_at BETWEEN ? AND ?");
    $q->bind_param('ss', $fromDt, $toDt); $q->execute(); $col = (float)$q->get_result()->fetch_assoc()['s'];
    fputcsv($out, ['Orders', $s['c']]);
    fputcsv($out, ['Billed (BDT)', $s['billed']]);
    fputcsv($out, ['Collected (BDT)', $col]);
    fputcsv($out, ['Due (BDT)', (float)$s['billed'] - $col]);
    fputcsv($out, []);
    fputcsv($out, ['Top Selling Foods']);
    fputcsv($out, ['Food', 'Sold Qty', 'Revenue (BDT)']);
    $q = $conn->prepare("SELECT f.name, SUM(oi.quantity) sold, SUM(oi.quantity*oi.price) rev
                         FROM order_items oi JOIN food_items f ON f.id=oi.food_id
                         JOIN orders o ON o.id=oi.order_id
                         WHERE o.status!='Cancelled' AND o.order_date BETWEEN ? AND ?
                         GROUP BY f.id ORDER BY sold DESC");
    $q->bind_param('ss', $fromDt, $toDt); $q->execute();
    $res = $q->get_result();
    while ($r = mysqli_fetch_assoc($res)) fputcsv($out, [$r['name'], $r['sold'], $r['rev']]);
    fclose($out);
    exit;
}

require_once __DIR__ . "/header.php";

// ---------- পরিসংখ্যান ----------
$q = $conn->prepare("SELECT COUNT(*) c FROM orders WHERE status!='Cancelled' AND order_date BETWEEN ? AND ?");
$q->bind_param('ss', $fromDt, $toDt); $q->execute(); $ordCount = (int)$q->get_result()->fetch_assoc()['c'];
$q = $conn->prepare("SELECT COUNT(*) c FROM orders WHERE status='Cancelled' AND order_date BETWEEN ? AND ?");
$q->bind_param('ss', $fromDt, $toDt); $q->execute(); $cancelled = (int)$q->get_result()->fetch_assoc()['c'];
$q = $conn->prepare("SELECT COALESCE(SUM(total_amount),0) s FROM orders WHERE status!='Cancelled' AND order_date BETWEEN ? AND ?");
$q->bind_param('ss', $fromDt, $toDt); $q->execute(); $billed = (float)$q->get_result()->fetch_assoc()['s'];
$q = $conn->prepare("SELECT COALESCE(SUM(CASE WHEN p.type='Payment' THEN p.amount ELSE -p.amount END),0) s
                     FROM payments p JOIN orders o ON o.id=p.order_id
                     WHERE o.status!='Cancelled' AND p.paid_at BETWEEN ? AND ?");
$q->bind_param('ss', $fromDt, $toDt); $q->execute(); $collected = (float)$q->get_result()->fetch_assoc()['s'];
$dueAmt = max(0, $billed - $collected);

$q = $conn->prepare("SELECT f.name, SUM(oi.quantity) sold, SUM(oi.quantity*oi.price) rev
                     FROM order_items oi JOIN food_items f ON f.id=oi.food_id
                     JOIN orders o ON o.id=oi.order_id
                     WHERE o.status!='Cancelled' AND o.order_date BETWEEN ? AND ?
                     GROUP BY f.id ORDER BY sold DESC LIMIT 10");
$q->bind_param('ss', $fromDt, $toDt); $q->execute(); $best = $q->get_result();

$q = $conn->prepare("SELECT c.name, c.student_id, COUNT(o.id) ords, COALESCE(SUM(o.total_amount),0) billed
                     FROM customers c JOIN orders o ON o.customer_id=c.id
                     WHERE o.status!='Cancelled' AND o.order_date BETWEEN ? AND ?
                     GROUP BY c.id ORDER BY ords DESC LIMIT 10");
$q->bind_param('ss', $fromDt, $toDt); $q->execute(); $topCust = $q->get_result();

$invTotal = (int)(mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) c FROM food_items"))['c']);
$invOut = (int)(mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) c FROM food_items WHERE stock=0"))['c']);
$invLow = (int)(mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) c FROM food_items WHERE stock>0 AND stock<=5"))['c']);
$invUnits = (int)(mysqli_fetch_assoc(mysqli_query($conn, "SELECT COALESCE(SUM(stock),0) c FROM food_items"))['c']);

function rangeLink($r, $from, $to) {
    if ($r === 'custom') return 'reports.php?range=custom&date_from=' . $from . '&date_to=' . $to;
    return 'reports.php?range=' . $r;
}
?>

<h2 class="page-title">📊 <?php echo tr('রিপোর্ট','Reports'); ?></h2>
<p class="page-sub"><?php echo tr('তারিখ অনুযায়ী বিক্রি ও পেমেন্টের হিসাব।','Sales and payment summary by date.'); ?></p>

<div class="card">
  <div class="tabs">
    <a href="<?php echo rangeLink('today',$from,$to); ?>" class="<?php echo $range==='today'?'active':''; ?>"><?php echo tr('আজ','Today'); ?></a>
    <a href="<?php echo rangeLink('week',$from,$to); ?>" class="<?php echo $range==='week'?'active':''; ?>"><?php echo tr('শেষ ৭ দিন','Last 7 Days'); ?></a>
    <a href="<?php echo rangeLink('month',$from,$to); ?>" class="<?php echo $range==='month'?'active':''; ?>"><?php echo tr('এই মাস','This Month'); ?></a>
    <a href="<?php echo rangeLink('year',$from,$to); ?>" class="<?php echo $range==='year'?'active':''; ?>"><?php echo tr('এই বছর','This Year'); ?></a>
  </div>
  <form method="GET">
    <input type="hidden" name="range" value="custom">
    <input type="date" name="date_from" value="<?php echo htmlspecialchars($from); ?>" required>
    <input type="date" name="date_to" value="<?php echo htmlspecialchars($to); ?>" required>
    <button><?php echo tr('রিপোর্ট দেখুন','View Report'); ?></button>
    <a class="btn btn-green" href="reports.php?<?php echo http_build_query(['range'=>$range,'date_from'=>$from,'date_to'=>$to,'export'=>'csv']); ?>">⬇ CSV <?php echo tr('ডাউনলোড','Download'); ?></a>
    <button type="button" class="btn btn-outline" onclick="window.print()">🖨️ <?php echo tr('ছাপুন','Print'); ?></button>
  </form>
  <p style="color:#78716c;margin-bottom:0"><?php echo tr('সময়সীমা:','Period:'); ?> <b><?php echo $from; ?></b> → <b><?php echo $to; ?></b></p>
</div>

<div class="cards">
  <div class="stat"><div class="ic">🧾</div><b><?php echo $ordCount; ?></b><span><?php echo tr('মোট অর্ডার (বাতিল বাদে)','Orders (excl. cancelled)'); ?></span></div>
  <div class="stat"><div class="ic">🗑️</div><b><?php echo $cancelled; ?></b><span><?php echo tr('বাতিল অর্ডার','Cancelled Orders'); ?></span></div>
  <div class="stat"><div class="ic">🏷️</div><b>৳<?php echo number_format($billed,0); ?></b><span><?php echo tr('মোট বিল','Total Billed'); ?></span></div>
  <div class="stat"><div class="ic">💰</div><b style="color:#16a34a">৳<?php echo number_format($collected,0); ?></b><span><?php echo tr('সংগ্রহ করা হয়েছে','Collected'); ?></span></div>
  <div class="stat"><div class="ic">💳</div><b style="color:#dc2626">৳<?php echo number_format($dueAmt,0); ?></b><span><?php echo tr('বাকি','Due'); ?></span></div>
</div>

<div class="grid2">
  <div class="card">
    <h3>🔥 <?php echo tr('সবচেয়ে বেশি বিক্রি','Best Selling'); ?></h3>
    <table>
      <tr><th><?php echo tr('খাবার','Food'); ?></th><th><?php echo tr('বিক্রি','Sold'); ?></th><th><?php echo tr('আয়','Revenue'); ?></th></tr>
      <?php if (mysqli_num_rows($best) == 0) echo "<tr><td colspan='3'>" . tr('এই সময়ে কোনো বিক্রি নেই।','No sales in this period.') . "</td></tr>"; ?>
      <?php while ($b = mysqli_fetch_assoc($best)) { ?>
      <tr><td><?php echo htmlspecialchars(dataText($b['name'])); ?></td><td><b><?php echo $b['sold']; ?></b></td><td>৳<?php echo number_format((float)$b['rev'],0); ?></td></tr>
      <?php } ?>
    </table>
  </div>
  <div>
    <div class="card">
      <h3>👥 <?php echo tr('সবচেয়ে সক্রিয় কাস্টমার','Most Active Customers'); ?></h3>
      <table>
        <tr><th><?php echo tr('নাম','Name'); ?></th><th><?php echo tr('অর্ডার','Orders'); ?></th><th><?php echo tr('বিল','Billed'); ?></th></tr>
        <?php if (mysqli_num_rows($topCust) == 0) echo "<tr><td colspan='3'>" . tr('কোনো তথ্য নেই।','No data.') . "</td></tr>"; ?>
        <?php while ($cu = mysqli_fetch_assoc($topCust)) { ?>
        <tr><td><?php echo htmlspecialchars($cu['name']); ?> <small style="color:#78716c">(<?php echo htmlspecialchars($cu['student_id']); ?>)</small></td><td><b><?php echo $cu['ords']; ?></b></td><td>৳<?php echo number_format((float)$cu['billed'],0); ?></td></tr>
        <?php } ?>
      </table>
    </div>
    <div class="card">
      <h3>📦 <?php echo tr('ইনভেন্টরি সারসংক্ষেপ','Inventory Summary'); ?></h3>
      <div class="summary-row"><span><?php echo tr('মোট আইটেম','Total Items'); ?></span><b><?php echo $invTotal; ?></b></div>
      <div class="summary-row"><span><?php echo tr('স্টক শেষ','Out of Stock'); ?></span><b style="color:#dc2626"><?php echo $invOut; ?></b></div>
      <div class="summary-row"><span><?php echo tr('স্টক কম (১-৫)','Low Stock (1-5)'); ?></span><b style="color:#d97706"><?php echo $invLow; ?></b></div>
      <div class="summary-row"><span><?php echo tr('মোট মজুদ একক','Total Units'); ?></span><b><?php echo $invUnits; ?></b></div>
      <p><a class="btn btn-outline" href="inventory.php">📦 <?php echo tr('ইনভেন্টরি পেজ →','Inventory Page →'); ?></a></p>
    </div>
  </div>
</div>

<?php require_once "footer.php"; ?>
