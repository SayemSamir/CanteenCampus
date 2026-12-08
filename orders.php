<?php
// সব অর্ডার / Orders — অবস্থা POST+CSRF, বৈধ transition, cancel-এ stock ফেরত, history log
require_once "header.php";

$admin = isAdmin();
$msg = ""; $err = "";
$perPage = 8;
$page = max(1, (int)($_GET['page'] ?? 1));

$transitions = [
    'Pending'   => ['Confirmed','Cancelled'],
    'Confirmed' => ['Preparing','Cancelled'],
    'Preparing' => ['Ready','Cancelled'],
    'Ready'     => ['Delivered','Cancelled'],
    'Delivered' => [],
    'Cancelled' => [],
];

// ---------- অবস্থা বদলানো (POST, admin) ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['status_id'])) {
    if (!$admin) {
        $err = tr("❌ শুধু অ্যাডমিন অবস্থা বদলাতে পারে।","❌ Only admin can change status.");
    } elseif (!verifyCsrf()) {
        $err = tr("❌ সুরক্ষা টোকেন মেলেনি।","❌ Security token mismatch.");
    } else {
        $oid = (int)$_POST['status_id'];
        $new = $_POST['new_status'];
        mysqli_begin_transaction($conn);
        try {
            $stmt = $conn->prepare("SELECT status, token_no FROM orders WHERE id = ? FOR UPDATE");
            $stmt->bind_param('i', $oid); $stmt->execute();
            $ord = $stmt->get_result()->fetch_assoc();
            if (!$ord) throw new Exception("notfound");
            $old = $ord['status'];
            if (!in_array($new, $transitions[$old] ?? [], true)) {
                $err = tr("❌ এই অবস্থা থেকে সেখানে যাওয়া যাবে না। (”","❌ Cannot move from “") . bnStatusText($old) . tr("” → “","” → “") . bnStatusText($new) . "”।)";
                throw new Exception("invalid");
            }
            $stmt = $conn->prepare("UPDATE orders SET status = ? WHERE id = ?");
            $stmt->bind_param('si', $new, $oid);
            if (!$stmt->execute()) throw new Exception("db");

            // বাতিল হলে stock ফেরত (PHP-ই করবে, trigger নয়)
            if ($new === 'Cancelled') {
                $stmt = $conn->prepare("SELECT food_id, quantity FROM order_items WHERE order_id = ?");
                $stmt->bind_param('i', $oid); $stmt->execute();
                $its = $stmt->get_result();
                while ($it = mysqli_fetch_assoc($its)) {
                    $fid = (int)$it['food_id']; $q = (int)$it['quantity'];
                    $stmt2 = $conn->prepare("UPDATE food_items SET stock = stock + ? WHERE id = ?");
                    $stmt2->bind_param('ii', $q, $fid);
                    if (!$stmt2->execute()) throw new Exception("db");
                    $reason = 'Cancel ' . $ord['token_no'];
                    $stmt3 = $conn->prepare("INSERT INTO inventory_logs (food_id, order_id, qty_change, reason) VALUES (?,?,?,?)");
                    $stmt3->bind_param('iiis', $fid, $oid, $q, $reason);
                    if (!$stmt3->execute()) throw new Exception("db");
                }
            }
            $by = currentUser()['username'] ?? 'system';
            $stmt = $conn->prepare("INSERT INTO order_status_history (order_id, old_status, new_status, changed_by) VALUES (?,?,?,?)");
            $stmt->bind_param('isss', $oid, $old, $new, $by);
            if (!$stmt->execute()) throw new Exception("db");
            mysqli_commit($conn);
            $msg = tr("✅ অর্ডার #","✅ Order #") . $oid . tr("-এর অবস্থা এখন “"," is now “") . bnStatusText($new) . "”।";
            unset($_SESSION['csrf']);
            if ($new === 'Cancelled') $msg .= " " . tr("(স্টক ফেরত দেওয়া হয়েছে। টাকা থাকলে পেমেন্ট পেজ থেকে রিফান্ড করুন।)","(Stock restored. If paid, refund from the Payment page.)");
        } catch (Exception $e) {
            mysqli_rollback($conn);
            if (empty($err)) $err = tr("❌ অবস্থা বদলানো যায়নি।","❌ Could not update status.");
        }
    }
}

// ---------- ফিল্টার ----------
$statusFilter = $_GET['status'] ?? '';
$search = trim($_GET['search'] ?? '');
$customerFilter = $admin ? (int)($_GET['customer_id'] ?? 0) : 0;
$dateFrom = $_GET['date_from'] ?? '';
$dateTo = $_GET['date_to'] ?? '';

$whereSql = "WHERE 1=1";
$types = ""; $vals = [];
if (!$admin) { $whereSql .= " AND o.customer_id = ?"; $types .= 'i'; $vals[] = myCustomerId(); }
if ($customerFilter > 0) { $whereSql .= " AND o.customer_id = ?"; $types .= 'i'; $vals[] = $customerFilter; }
if (in_array($statusFilter, array_keys($transitions), true)) { $whereSql .= " AND o.status = ?"; $types .= 's'; $vals[] = $statusFilter; }
if ($search !== '') { $whereSql .= " AND (o.token_no LIKE ? OR c.name LIKE ?)"; $types .= 'ss'; $vals[] = "%$search%"; $vals[] = "%$search%"; }
if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)) { $whereSql .= " AND o.order_date >= ?"; $types .= 's'; $vals[] = $dateFrom . ' 00:00:00'; }
if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) { $whereSql .= " AND o.order_date <= ?"; $types .= 's'; $vals[] = $dateTo . ' 23:59:59'; }

$stmt = $conn->prepare("SELECT COUNT(DISTINCT o.id) AS c FROM orders o JOIN customers c ON o.customer_id=c.id $whereSql");
if ($types) $stmt->bind_param($types, ...$vals);
$stmt->execute();
$found = (int)$stmt->get_result()->fetch_assoc()['c'];
$totalPages = max(1, (int)ceil($found / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$types2 = $types . 'ii'; $vals2 = $vals; $vals2[] = $perPage; $vals2[] = $offset;
$stmt = $conn->prepare("SELECT o.*, c.name AS customer_name, c.student_id,
                               COALESCE(SUM(CASE WHEN p.type='Payment' THEN p.amount WHEN p.type='Refund' THEN -p.amount ELSE 0 END),0) AS paid_amount
                        FROM orders o JOIN customers c ON o.customer_id = c.id
                        LEFT JOIN payments p ON p.order_id = o.id
                        $whereSql GROUP BY o.id ORDER BY o.id DESC LIMIT ? OFFSET ?");
$stmt->bind_param($types2, ...$vals2);
$stmt->execute();
$orders = $stmt->get_result();

function stepper($status) {
    $steps = ['Pending','Confirmed','Preparing','Ready','Delivered'];
    if (!in_array($status, $steps)) return '';
    $idx = array_search($status, $steps);
    $html = '<div class="stepper">';
    foreach ($steps as $i => $s) {
        $cls = $i <= $idx ? 'done' : '';
        $html .= '<span class="step '.$cls.'"><span class="dot">'.($i+1).'</span>'.bnStatusText($s).'</span>';
        if ($i < count($steps)-1) $html .= '<span class="step-line"></span>';
    }
    return $html . '</div>';
}
function pageQs($extra) {
    $q = $_GET; unset($q['page']); $q = array_merge($q, $extra);
    $q = array_filter($q, fn($v) => $v !== '' && $v !== null);
    return 'orders.php' . ($q ? '?' . http_build_query($q) : '');
}
?>

<h2 class="page-title">🧾 <?php echo tr('অর্ডারসমূহ','Orders'); ?></h2>
<p class="page-sub"><?php echo $admin ? tr('সব অর্ডার দেখুন, অবস্থা বদলান, রসিদ ছাপুন।','View all orders, update status, print receipts.') : tr('আপনার নিজের অর্ডার দেখুন ও ট্র্যাক করুন।','View and track your own orders.'); ?></p>
<div class="help-box">💡 <b><?php echo tr('বুঝুন:','Understand:'); ?></b> <?php echo tr('অবস্থা ক্রমে এগোয়: পেন্ডিং → কনফার্ম → প্রস্তুত হচ্ছে → রেডি → ডেলিভার্ড। মাঝখানে বাতিল করলে স্টক ফেরত আসবে। ভুল ধাপে লাফ দেওয়া যাবে না।','Status moves in order: Pending → Confirmed → Preparing → Ready → Delivered. Cancelling in between restores stock. Skipping steps is not allowed.'); ?></div>

<?php if ($msg) echo "<div class='msg'>$msg</div>"; ?>
<?php if ($err) echo "<div class='err'>$err</div>"; ?>

<div class="card">
  <form method="GET">
    <input type="text" name="search" placeholder="<?php echo tr('টোকেন বা নাম দিয়ে খুঁজুন...','Search by token or name...'); ?>" style="min-width:220px" value="<?php echo htmlspecialchars($search); ?>">
    <input type="date" name="date_from" value="<?php echo htmlspecialchars($dateFrom); ?>">
    <input type="date" name="date_to" value="<?php echo htmlspecialchars($dateTo); ?>">
    <?php if ($customerFilter) echo "<input type='hidden' name='customer_id' value='$customerFilter'>"; ?>
    <button><?php echo tr('খুঁজুন','Search'); ?></button>
    <a class="btn btn-green" href="order_create.php">+ <?php echo tr('নতুন অর্ডার','New Order'); ?></a>
    <a class="btn btn-gray" href="orders.php"><?php echo tr('সব দেখুন','Show All'); ?></a>
  </form>
  <div class="tabs">
    <a href="<?php echo pageQs(['status'=>'','page'=>1]); ?>" class="<?php echo $statusFilter==''?'active':''; ?>"><?php echo tr('সব','All'); ?></a>
    <?php foreach (array_keys($transitions) as $s) { ?>
    <a href="<?php echo pageQs(['status'=>$s,'page'=>1]); ?>" class="<?php echo $statusFilter==$s?'active':''; ?>"><?php echo bnStatusText($s); ?></a>
    <?php } ?>
  </div>
  <p style="color:#78716c;margin:0"><b><?php echo $found; ?></b><?php echo tr('টি অর্ডার পাওয়া গেছে।',' order(s) found.'); ?></p>
</div>

<?php if ($found == 0) echo "<div class='card'>😕 " . tr('এই ছাঁটাইতে কোনো অর্ডার নেই।','No order in this filter.') . " <a href='order_create.php'>" . tr('নতুন অর্ডার করুন →','Create a new order →') . "</a></div>"; ?>

<?php while ($o = mysqli_fetch_assoc($orders)) { ?>
<div class="card">
  <div style="display:flex;justify-content:space-between;flex-wrap:wrap;gap:8px;align-items:center">
    <span><b style="font-size:18px"><?php echo htmlspecialchars($o['token_no']); ?></b>
      <span style="color:#78716c"> · <?php echo htmlspecialchars($o['customer_name']); ?> (<?php echo htmlspecialchars($o['student_id']); ?>) · <?php echo bnDateTime($o['order_date']); ?></span></span>
    <span><b style="color:var(--primary-dark)">৳<?php echo htmlspecialchars($o['total_amount']); ?></b>
      <span class="badge st-<?php echo htmlspecialchars($o['status']); ?>"><?php echo bnStatusText($o['status']); ?></span>
      <?php
        $paid = (float)$o['paid_amount']; $dueAmt = (float)$o['total_amount'] - $paid;
        if ($o['status'] == 'Cancelled') echo "<span class='badge pay-due'>" . tr('বাতিল','Cancelled') . "</span>";
        elseif ($dueAmt <= 0) echo "<span class='badge pay-paid'>✅ " . tr('পরিশোধিত','Paid') . "</span>";
        elseif ($paid > 0) echo "<span class='badge pay-partial'>" . tr('আংশিক','Partially Paid') . " — " . tr('বাকি','Due') . " ৳" . number_format($dueAmt,0) . "</span>";
        else echo "<span class='badge pay-due'>💳 " . tr('বাকি','Due') . " ৳" . number_format($dueAmt,0) . "</span>";
      ?>
      <a class="btn btn-outline" style="padding:4px 10px;font-size:12px" href="receipt.php?order_id=<?php echo $o['id']; ?>">🧾 <?php echo tr('রসিদ','Receipt'); ?></a>
    </span>
  </div>

  <?php echo stepper($o['status']); ?>

  <?php
    $oid = (int)$o['id'];
    $stmtI = $conn->prepare("SELECT f.name, oi.quantity, oi.price FROM order_items oi
                             JOIN food_items f ON oi.food_id = f.id WHERE oi.order_id = ?");
    $stmtI->bind_param('i', $oid); $stmtI->execute();
    $items = $stmtI->get_result();
  ?>
  <table>
    <tr><th><?php echo tr('আইটেম','Item'); ?></th><th><?php echo tr('পরিমাণ','Qty'); ?></th><th><?php echo tr('দাম','Price'); ?></th><th><?php echo tr('উপমোট','Subtotal'); ?></th></tr>
    <?php while ($i = mysqli_fetch_assoc($items)) { ?>
    <tr><td><?php echo htmlspecialchars(dataText($i['name'])); ?></td><td><?php echo $i['quantity']; ?></td><td>৳<?php echo $i['price']; ?></td><td>৳<?php echo $i['price']*$i['quantity']; ?></td></tr>
    <?php } ?>
  </table>

  <?php if ($admin && !empty($transitions[$o['status']])) { ?>
  <div style="margin-top:12px">
    <small style="color:#78716c;font-weight:700">👉 <?php echo tr('পরের অবস্থা বদলান:','Move to next status:'); ?></small>
    <?php foreach ($transitions[$o['status']] as $s) { ?>
      <form method="POST" style="display:inline" onsubmit="return confirm('<?php echo tr('অবস্থা বদলাবেন?','Change status?'); ?>')">
        <?php echo csrfField(); ?>
        <input type="hidden" name="status_id" value="<?php echo $o['id']; ?>">
        <input type="hidden" name="new_status" value="<?php echo $s; ?>">
        <button class="btn <?php echo $s==='Cancelled'?'btn-red':'btn-outline'; ?>" style="padding:6px 11px;font-size:12px" type="submit"><?php echo bnStatusText($s); ?></button>
      </form>
    <?php } ?>
    <?php if ($dueAmt > 0 && $o['status'] != 'Cancelled') { ?>
      <a class="btn btn-green" style="padding:6px 11px;font-size:12px" href="payments.php?order_id=<?php echo $o['id']; ?>">💳 ৳<?php echo number_format($dueAmt,0); ?> <?php echo tr('টাকা নিন','Take Payment'); ?></a>
    <?php } ?>
  </div>
  <?php } ?>
</div>
<?php } ?>

<?php if ($totalPages > 1) { ?>
<div class="pages">
  <?php for ($p = 1; $p <= $totalPages; $p++) { ?>
  <a href="<?php echo pageQs(['page'=>$p]); ?>" class="<?php echo $p===$page?'active':''; ?>"><?php echo $p; ?></a>
  <?php } ?>
</div>
<?php } ?>

<?php require_once "footer.php"; ?>
