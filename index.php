<?php
// ড্যাশবোর্ড / Dashboard — অ্যাডমিন: পুরো হিসাব, শিক্ষার্থী: নিজের হিসাব
require_once "header.php";

$admin = isAdmin();
$myId = myCustomerId();

// --- মোট সংখ্যা (সবাই দেখতে পারে) ---
$totalItems  = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM food_items"))['c'];
$available   = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM food_items WHERE is_available=1 AND stock>0"))['c'];
$totalCust   = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM customers"))['c'];
$lowStock    = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM food_items WHERE is_available=1 AND stock<=5"))['c'];

// --- বিক্রি ও সংগ্রহ: বাতিল অর্ডার বাদ, রিফান্ড বাদ ---
$netPaidSql = "SELECT COALESCE(SUM(CASE WHEN p.type='Payment' THEN p.amount ELSE -p.amount END),0) AS s
               FROM payments p JOIN orders o ON o.id=p.order_id WHERE o.status!='Cancelled'";

if ($admin) {
    $todayOrders = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM orders WHERE DATE(order_date)=CURDATE()"))['c'];
    $pending     = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM orders WHERE status IN ('Pending','Confirmed')"))['c'];
    $sale        = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COALESCE(SUM(total_amount),0) AS s FROM orders WHERE status!='Cancelled'"))['s'];
    $collected   = (float)(mysqli_fetch_assoc(mysqli_query($conn, $netPaidSql))['s']);
    $recent = mysqli_query($conn,
      "SELECT o.*, c.name AS customer_name FROM orders o
       JOIN customers c ON o.customer_id = c.id ORDER BY o.id DESC LIMIT 5");
    $recentPay = mysqli_query($conn,
      "SELECT p.amount, p.method, p.paid_at, o.token_no FROM payments p
       JOIN orders o ON p.order_id = o.id WHERE o.status!='Cancelled'
       ORDER BY p.id DESC LIMIT 5");
} else {
    $stmt = $conn->prepare("SELECT COUNT(*) AS c FROM orders WHERE customer_id=? AND DATE(order_date)=CURDATE()");
    $stmt->bind_param('i', $myId); $stmt->execute();
    $todayOrders = $stmt->get_result()->fetch_assoc()['c'];
    $stmt = $conn->prepare("SELECT COUNT(*) AS c FROM orders WHERE customer_id=? AND status IN ('Pending','Confirmed')");
    $stmt->bind_param('i', $myId); $stmt->execute();
    $pending = $stmt->get_result()->fetch_assoc()['c'];
    $stmt = $conn->prepare("SELECT COALESCE(SUM(total_amount),0) AS s FROM orders WHERE customer_id=? AND status!='Cancelled'");
    $stmt->bind_param('i', $myId); $stmt->execute();
    $sale = $stmt->get_result()->fetch_assoc()['s'];
    $stmt = $conn->prepare("SELECT COALESCE(SUM(CASE WHEN p.type='Payment' THEN p.amount ELSE -p.amount END),0) AS s
                            FROM payments p JOIN orders o ON o.id=p.order_id
                            WHERE o.status!='Cancelled' AND o.customer_id=?");
    $stmt->bind_param('i', $myId); $stmt->execute();
    $collected = (float)$stmt->get_result()->fetch_assoc()['s'];
    $stmt = $conn->prepare("SELECT o.*, c.name AS customer_name FROM orders o
                            JOIN customers c ON o.customer_id=c.id
                            WHERE o.customer_id=? ORDER BY o.id DESC LIMIT 5");
    $stmt->bind_param('i', $myId); $stmt->execute();
    $recent = $stmt->get_result();
    $stmt = $conn->prepare("SELECT p.amount, p.method, p.paid_at, o.token_no FROM payments p
                            JOIN orders o ON p.order_id=o.id
                            WHERE o.status!='Cancelled' AND o.customer_id=?
                            ORDER BY p.id DESC LIMIT 5");
    $stmt->bind_param('i', $myId); $stmt->execute();
    $recentPay = $stmt->get_result();
}
$dueMoney = max(0, (float)$sale - $collected);

// শীর্ষ বিক্রি + ক্যাটাগরি (খাবারের তথ্য — সবার জন্য)
$top = mysqli_query($conn,
  "SELECT f.name, SUM(oi.quantity) AS sold FROM order_items oi
   JOIN food_items f ON oi.food_id = f.id
   GROUP BY oi.food_id ORDER BY sold DESC LIMIT 5");
$topRows = [];
while ($t = mysqli_fetch_assoc($top)) $topRows[] = $t;

$catSale = mysqli_query($conn,
  "SELECT c.name, COALESCE(SUM(oi.quantity*oi.price),0) AS total FROM categories c
   LEFT JOIN food_items f ON f.category_id=c.id
   LEFT JOIN order_items oi ON oi.food_id=f.id
   GROUP BY c.id ORDER BY total DESC");
$catMax = 1; $catRows = [];
while ($r = mysqli_fetch_assoc($catSale)) { $catRows[] = $r; if ($r['total'] > $catMax) $catMax = $r['total']; }
?>

<div class="hero">
  <div>
    <h2><?php echo tr('ক্যাম্পাস ক্যান্টিনে স্বাগতম 👋','Welcome to Campus Canteen 👋'); ?></h2>
    <p><?php echo tr('শিক্ষার্থী আগে থেকে অর্ডার করে টোকেন নেবে — লাইনে দাঁড়াতে হবে না। আজকের অর্ডার, মোট বিক্রি আর অপেক্ষমাণ অর্ডার সব এখানেই এক নজরে দেখুন।','Students pre-order and get a token — no queue. See today\'s orders, total sales and pending orders here at a glance.'); ?></p>
  </div>
  <div class="hero-badge"><b>৳<?php echo number_format((float)$sale,0); ?></b><?php echo $admin ? tr('মোট বিক্রি','Total Sales') : tr('আমার মোট বিল','My Total Bill'); ?></div>
</div>

<?php if ($pending > 0) { ?>
<div class="help-box">🔔 <b><?php echo $pending; ?><?php echo tr('টি অর্ডার অপেক্ষায় আছে!',' order(s) waiting!'); ?></b> <?php echo tr('ক্যান্টিনের কর্মীকে জানান, অথবা','Let the canteen staff know, or'); ?> <a href="orders.php"><?php echo tr('অর্ডার পেজ','Orders page'); ?></a> <?php echo tr('থেকে অবস্থা বদলান।','to update the status.'); ?></div>
<?php } ?>
<?php if ($admin && $lowStock > 0) { ?>
<div class="err">📦 <b><?php echo $lowStock; ?><?php echo tr('টি আইটেমে স্টক কম (৫ বা তার কম)!',' item(s) are low on stock (5 or less)!'); ?></b> <a href="inventory.php"><?php echo tr('ইনভেন্টরি পেজে স্টক বাড়ান →','Restock from Inventory →'); ?></a></div>
<?php } ?>

<div class="card">
  <h3>🔄 <?php echo tr('এটা কীভাবে কাজ করে? (৩টি ধাপ)','How does it work? (3 steps)'); ?></h3>
  <div class="steps3" style="margin:8px 0 0">
    <div class="step-card"><div class="num"><?php echo tr('১','1'); ?></div><h4>👥 <?php echo tr('কাস্টমার নির্বাচন','Select Customer'); ?></h4><p><?php echo tr('শিক্ষার্থীর নাম নির্বাচন করুন। নাম না থাকলে আগে কাস্টমার পেজে যোগ করুন।','Select the student\'s name. If not found, add them on the Customers page first.'); ?></p></div>
    <div class="step-card"><div class="num"><?php echo tr('২','2'); ?></div><h4>🧾 <?php echo tr('অর্ডার + টোকেন','Order + Token'); ?></h4><p><?php echo tr('খাবার নির্বাচন করুন — সাথে সাথে টোকেন নম্বর (TK-001 স্টাইলে) বের হবে।','Choose food — a token number (like TK-001) will be generated instantly.'); ?></p></div>
    <div class="step-card"><div class="num"><?php echo tr('৩','3'); ?></div><h4>✅ <?php echo tr('রেডি → ডেলিভার্ড','Ready → Delivered'); ?></h4><p><?php echo tr('ক্যান্টিন খাবার তৈরি করলে অবস্থা রেডি হবে, শিক্ষার্থী টোকেন দেখিয়ে খাবার নিয়ে যাবে।','When the canteen prepares the food it becomes Ready, and the student collects it by showing the token.'); ?></p></div>
  </div>
  <p style="text-align:center;margin-top:12px"><a class="btn" href="order_create.php">➕ <?php echo tr('অর্ডার শুরু করুন','Start an Order'); ?></a>
  <a class="btn btn-outline" href="guide.php">❓ <?php echo tr('পুরো গাইড দেখুন','View Full Guide'); ?></a></p>
</div>

<div class="cards">
  <div class="stat"><div class="ic">🍔</div><b><?php echo $totalItems; ?></b><span><?php echo tr('খাবারের আইটেম','Food Items'); ?> (<?php echo $available; ?><?php echo tr('টি উপলব্ধ',' available'); ?>)</span></div>
  <?php if ($admin) { ?>
  <div class="stat"><div class="ic">👥</div><b><?php echo $totalCust; ?></b><span><?php echo tr('কাস্টমার','Customers'); ?></span></div>
  <?php } ?>
  <div class="stat"><div class="ic">🧾</div><b><?php echo $todayOrders; ?></b><span><?php echo $admin ? tr('আজকের অর্ডার','Orders Today') : tr('আমার আজকের অর্ডার','My Orders Today'); ?></span></div>
  <div class="stat"><div class="ic">⏳</div><b><?php echo $pending; ?></b><span><?php echo tr('অপেক্ষমাণ অর্ডার','Waiting Orders'); ?></span></div>
  <div class="stat"><div class="ic">💰</div><b style="color:#16a34a">৳<?php echo number_format($collected,0); ?></b><span><?php echo $admin ? tr('সংগ্রহ করা হয়েছে','Collected') : tr('আমি পরিশোধ করেছি','I Have Paid'); ?></span></div>
  <div class="stat"><div class="ic">💳</div><b style="color:#dc2626">৳<?php echo number_format($dueMoney,0); ?></b><span><?php echo $admin ? tr('বাকি টাকা','Due Amount') : tr('আমার বাকি','My Due'); ?></span></div>
</div>

<div class="grid2">
  <div class="card">
    <h3><?php echo $admin ? tr('সাম্প্রতিক অর্ডার','Recent Orders') : tr('আমার সাম্প্রতিক অর্ডার','My Recent Orders'); ?></h3>
    <table>
      <tr><th><?php echo tr('টোকেন','Token'); ?></th><th><?php echo tr('কাস্টমার','Customer'); ?></th><th><?php echo tr('মোট','Total'); ?></th><th><?php echo tr('অবস্থা','Status'); ?></th></tr>
      <?php if (mysqli_num_rows($recent) == 0) echo "<tr><td colspan='4'>" . tr('এখনো কোনো অর্ডার নেই।','No orders yet.') . " <a href='order_create.php'>" . tr('প্রথম অর্ডার করুন →','Create the first order →') . "</a></td></tr>"; ?>
      <?php while ($r = mysqli_fetch_assoc($recent)) { ?>
      <tr>
        <td><b><?php echo htmlspecialchars($r['token_no']); ?></b></td>
        <td><?php echo htmlspecialchars($r['customer_name']); ?></td>
        <td>৳<?php echo htmlspecialchars($r['total_amount']); ?></td>
        <td><span class="badge st-<?php echo htmlspecialchars($r['status']); ?>"><?php echo bnStatusText($r['status']); ?></span></td>
      </tr>
      <?php } ?>
    </table>
    <p><a class="btn" href="order_create.php">➕ <?php echo tr('নতুন অর্ডার','New Order'); ?></a> <a class="btn btn-outline" href="orders.php"><?php echo tr('সব অর্ডার','All Orders'); ?></a></p>
    <h3 style="margin-top:22px">💳 <?php echo $admin ? tr('সাম্প্রতিক পেমেন্ট','Recent Payments') : tr('আমার পেমেন্ট','My Payments'); ?></h3>
    <table>
      <tr><th><?php echo tr('টোকেন','Token'); ?></th><th><?php echo tr('পরিমাণ','Amount'); ?></th><th><?php echo tr('মাধ্যম','Method'); ?></th><th><?php echo tr('সময়','Time'); ?></th></tr>
      <?php if (mysqli_num_rows($recentPay) == 0) echo "<tr><td colspan='4'>" . tr('এখনো কোনো পেমেন্ট নেওয়া হয়নি।','No payment taken yet.') . " <a href='payments.php'>" . tr('পেমেন্ট পেজ →','Payment page →') . "</a></td></tr>"; ?>
      <?php while ($p = mysqli_fetch_assoc($recentPay)) { ?>
      <tr><td><b><?php echo htmlspecialchars($p['token_no']); ?></b></td>
      <td><b style="color:#16a34a">৳<?php echo number_format((float)$p['amount'],0); ?></b></td>
      <td><span class="cat-badge"><?php echo methodText($p['method']); ?></span></td>
      <td><?php echo bnDateTime($p['paid_at']); ?></td></tr>
      <?php } ?>
    </table>
  </div>

  <div>
    <div class="card">
      <h3>🔥 <?php echo tr('সবচেয়ে বেশি বিক্রি হওয়া আইটেম','Top Selling Items'); ?></h3>
      <table>
        <?php if (empty($topRows)) echo "<tr><td>" . tr('অর্ডার হলে এখানে সেরা আইটেম দেখাবে।','Best items will appear here after orders.') . "</td></tr>"; ?>
        <?php foreach ($topRows as $t) { ?>
        <tr><td><?php echo htmlspecialchars(dataText($t['name'])); ?></td><td><b><?php echo $t['sold']; ?></b> <?php echo tr('বার বিক্রি হয়েছে','sold'); ?></td></tr>
        <?php } ?>
      </table>
    </div>
    <div class="card">
      <h3>📊 <?php echo tr('ক্যাটাগরি অনুযায়ী বিক্রি','Sales by Category'); ?></h3>
      <?php foreach ($catRows as $r) { $pct = round(($r['total'] / $catMax) * 100); ?>
      <div style="margin:12px 0">
        <div style="display:flex;justify-content:space-between;font-size:13px;font-weight:700"><span><?php echo htmlspecialchars(bnCategory($r['name'])); ?></span><span>৳<?php echo number_format((float)$r['total'],0); ?></span></div>
        <div class="bar" style="margin-top:5px"><i style="width:<?php echo $pct; ?>%"></i></div>
      </div>
      <?php } ?>
    </div>
  </div>
</div>

<?php require_once "footer.php"; ?>
