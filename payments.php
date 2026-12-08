<?php
// পেমেন্ট / Payment — admin নেয়, student নিজের ইতিহাস দেখে। Refund সাপোর্টসহ।
require_once "header.php";

$admin = isAdmin();
$msg = ""; $err = "";
$methods = ['Cash'=>tr('ক্যাশ (নগদ টাকা)','Cash'),'bKash'=>tr('বিকাশ','bKash'),'Nagad'=>tr('নগদ','Nagad'),'Card'=>tr('কার্ড','Card')];
$netExpr = "SUM(CASE WHEN p.type='Payment' THEN p.amount WHEN p.type='Refund' THEN -p.amount ELSE 0 END)";

// ---------- POST: take payment / refund ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$admin) {
        $err = tr("❌ শুধু অ্যাডমিন পেমেন্ট নিতে পারে।","❌ Only admin can take payments.");
    } elseif (!verifyCsrf()) {
        $err = tr("❌ সুরক্ষা টোকেন মেলেনি।","❌ Security token mismatch.");
    } else {
        $oid = (int)($_POST['order_id'] ?? 0);
        $amount = (float)($_POST['amount'] ?? 0);
        $method = $_POST['method'] ?? '';
        $note = trim($_POST['note'] ?? '');
        $isRefund = (($_POST['action'] ?? '') === 'refund');
        $type = $isRefund ? 'Refund' : 'Payment';

        mysqli_begin_transaction($conn);
        try {
            $stmt = $conn->prepare("SELECT total_amount, status FROM orders WHERE id = ? FOR UPDATE");
            $stmt->bind_param('i', $oid); $stmt->execute();
            $ord = $stmt->get_result()->fetch_assoc();
            if (!$ord) throw new Exception("notfound");
            $stmt = $conn->prepare("SELECT COALESCE(SUM(CASE WHEN type='Payment' THEN amount ELSE -amount END),0) AS s FROM payments WHERE order_id = ?");
            $stmt->bind_param('i', $oid); $stmt->execute();
            $paidNet = (float)$stmt->get_result()->fetch_assoc()['s'];
            $dueAmt = (float)$ord['total_amount'] - $paidNet;

            if ($amount <= 0 || !isset($methods[$method])) throw new Exception("invalid");
            if ($isRefund) {
                if ($ord['status'] !== 'Cancelled' || $amount > $paidNet) throw new Exception("invalidrefund");
            } else {
                if ($ord['status'] === 'Cancelled' || $amount > $dueAmt) throw new Exception("overpay");
            }
            $stmt = $conn->prepare("INSERT INTO payments (order_id, amount, method, type, note) VALUES (?,?,?,?,?)");
            $stmt->bind_param('idsss', $oid, $amount, $method, $type, $note);
            if (!$stmt->execute()) throw new Exception("db");
            mysqli_commit($conn);
            unset($_SESSION['csrf']);
            $msg = $isRefund
                ? tr("✅ ৳","✅ ৳") . number_format($amount,0) . tr(" রিফান্ড দেওয়া হয়েছে।"," refunded.")
                : tr("✅ ৳","✅ ৳") . number_format($amount,0) . tr(" টাকা পেমেন্ট নেওয়া হয়েছে। ধন্যবাদ!"," payment received. Thank you!");
        } catch (Exception $e) {
            mysqli_rollback($conn);
            $code = $e->getMessage();
            if ($code === 'overpay') $err = tr("❌ বাকি টাকার বেশি নেওয়া যাবে না!","❌ Cannot take more than the due amount!");
            elseif ($code === 'notfound') $err = tr("এই অর্ডারটি খুঁজে পাওয়া যায়নি।","This order was not found.");
            elseif ($code === 'invalidrefund') $err = tr("❌ রিফান্ড করা যাবে না। (বাতিল অর্ডার ও নিট পেমেন্টের মধ্যে হতে হবে)","❌ Invalid refund. (Must be a cancelled order, within net paid amount)");
            else $err = tr("❌ পেমেন্ট নেওয়া যায়নি। আবার চেষ্টা করুন।","❌ Payment could not be taken. Please try again.");
        }
    }
}

// ---------- হিসাব (বাতিল বাদ, রিফান্ড বাদ) ----------
$collected = (float)(mysqli_fetch_assoc(mysqli_query($conn,
  "SELECT COALESCE(SUM(CASE WHEN p.type='Payment' THEN p.amount ELSE -p.amount END),0) AS s
   FROM payments p JOIN orders o ON o.id=p.order_id WHERE o.status!='Cancelled'"))['s']);
$billTotal = (float)(mysqli_fetch_assoc(mysqli_query($conn, "SELECT COALESCE(SUM(total_amount),0) AS s FROM orders WHERE status!='Cancelled'"))['s']);
$due = max(0, $billTotal - $collected);
$payCount = (int)(mysqli_fetch_assoc(mysqli_query($conn,
  "SELECT COUNT(*) AS c FROM payments p JOIN orders o ON o.id=p.order_id WHERE o.status!='Cancelled'"))['c']);

// বাকি অর্ডার (dropdown, admin)
$dueOrders = $admin ? mysqli_query($conn,
  "SELECT o.id, o.token_no, o.total_amount, c.name AS customer_name,
          COALESCE($netExpr,0) AS paid
   FROM orders o JOIN customers c ON o.customer_id=c.id
   LEFT JOIN payments p ON p.order_id=o.id
   WHERE o.status != 'Cancelled'
   GROUP BY o.id HAVING paid < o.total_amount ORDER BY o.id DESC") : null;

// রিফান্ড দরকার (বাতিল + টাকা দেওয়া আছে)
$refundList = $admin ? mysqli_query($conn,
  "SELECT o.id, o.token_no, o.total_amount, c.name AS customer_name,
          COALESCE($netExpr,0) AS paid_net
   FROM orders o JOIN customers c ON o.customer_id=c.id
   LEFT JOIN payments p ON p.order_id=o.id
   WHERE o.status = 'Cancelled'
   GROUP BY o.id HAVING paid_net > 0 ORDER BY o.id DESC") : null;

// ---------- ইতিহাস (pagination) ----------
$perPage = 15;
$page = max(1, (int)($_GET['page'] ?? 1));
$whereSql = $admin ? "" : "WHERE o.customer_id = " . myCustomerId();
$found = (int)(mysqli_fetch_assoc(mysqli_query($conn,
  "SELECT COUNT(*) AS c FROM payments p JOIN orders o ON o.id=p.order_id $whereSql"))['c']);
$totalPages = max(1, (int)ceil($found / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;
if ($admin) {
    $stmt = $conn->prepare("SELECT p.*, o.token_no, c.name AS customer_name
                            FROM payments p JOIN orders o ON p.order_id=o.id
                            JOIN customers c ON o.customer_id=c.id
                            ORDER BY p.id DESC LIMIT ? OFFSET ?");
    $stmt->bind_param('ii', $perPage, $offset);
} else {
    $mid = myCustomerId();
    $stmt = $conn->prepare("SELECT p.*, o.token_no, c.name AS customer_name
                            FROM payments p JOIN orders o ON p.order_id=o.id
                            JOIN customers c ON o.customer_id=c.id
                            WHERE o.customer_id = ? ORDER BY p.id DESC LIMIT ? OFFSET ?");
    $stmt->bind_param('iii', $mid, $perPage, $offset);
}
$stmt->execute();
$history = $stmt->get_result();

$preselect = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;
?>

<h2 class="page-title">💳 <?php echo tr('পেমেন্ট','Payment'); ?></h2>
<p class="page-sub"><?php echo $admin ? tr('অর্ডারের টাকা নিন, রিফান্ড দিন, বাকি হিসাব দেখুন।','Take payment, give refunds, and see due balances.') : tr('আপনার পেমেন্টের ইতিহাস।','Your payment history.'); ?></p>

<div class="help-box">💡 <b><?php echo tr('বুঝুন:','Understand:'); ?></b> <b><?php echo tr('মোট বিল − (যত টাকা দেওয়া হয়েছে) = বাকি টাকা','Total bill − (amount already paid) = Due amount'); ?></b>। <?php echo tr('বাতিল অর্ডারের টাকা মোট সংগ্রহে ধরা হয় না, আর বাতিল অর্ডারে টাকা থাকলে রিফান্ড দেওয়া যায়।','Cancelled orders are excluded from collected revenue, and paid cancelled orders can be refunded.'); ?></div>

<?php if ($msg) echo "<div class='msg'>$msg</div>"; ?>
<?php if ($err) echo "<div class='err'>$err</div>"; ?>

<?php if ($admin) { ?>
<div class="cards">
  <div class="stat"><div class="ic">💰</div><b>৳<?php echo number_format($collected,0); ?></b><span><?php echo tr('মোট সংগ্রহ (বাতিল বাদে)','Collected (excl. cancelled)'); ?></span></div>
  <div class="stat"><div class="ic">🧾</div><b>৳<?php echo number_format($billTotal,0); ?></b><span><?php echo tr('মোট বিল','Total Bill'); ?></span></div>
  <div class="stat"><div class="ic">⏳</div><b style="color:#dc2626">৳<?php echo number_format($due,0); ?></b><span><?php echo tr('বাকি টাকা','Due Amount'); ?></span></div>
  <div class="stat"><div class="ic">📋</div><b><?php echo $payCount; ?></b><span><?php echo tr('মোট পেমেন্ট','Total Payments'); ?></span></div>
</div>

<div class="card">
  <h3>➕ <?php echo tr('পেমেন্ট নিন','Take Payment'); ?></h3>
  <form method="POST">
    <?php echo csrfField(); ?>
    <input type="hidden" name="action" value="take">
    <label class="lbl"><?php echo tr('১. কোন অর্ডারের টাকা নিচ্ছেন? *','1. Which order? *'); ?></label>
    <select name="order_id" id="orderSelect" required style="min-width:320px" onchange="setAmount()">
      <option value=""><?php echo tr('-- বাকি আছে এমন অর্ডার নির্বাচন করুন --','-- Select an order with due amount --'); ?></option>
      <?php
        $dueList = [];
        while ($o = mysqli_fetch_assoc($dueOrders)) {
            $dueList[] = $o;
            $remain = $o['total_amount'] - $o['paid'];
            $sel = ($preselect == $o['id']) ? 'selected' : '';
            echo "<option value='{$o['id']}' data-remain='{$remain}' $sel>"
               . htmlspecialchars($o['token_no']) . " — " . htmlspecialchars($o['customer_name'])
               . " (" . tr('বাকি','Due') . " ৳" . number_format($remain,0) . ")</option>";
        }
        if (empty($dueList)) echo "<option value=''>🎉 " . tr('কোনো বাকি অর্ডার নেই — সব টাকা পরিশোধ!','No due orders — everything is paid!') . "</option>";
      ?>
    </select>
    <label class="lbl"><?php echo tr('২. কত টাকা নিচ্ছেন? *','2. Amount *'); ?></label>
    <input type="number" step="0.01" min="0.01" name="amount" id="amountInput" placeholder="<?php echo tr('বাকি টাকাটা নিজে থেকে পূরণ হবে','Due amount auto-fills'); ?>" required>
    <span id="remainHint" style="color:#dc2626;font-weight:700"></span>
    <label class="lbl"><?php echo tr('৩. কীভাবে টাকা দিচ্ছেন? *','3. Payment method *'); ?></label>
    <select name="method" required>
      <?php foreach ($methods as $k => $v) echo "<option value='$k'>$v</option>"; ?>
    </select>
    <label class="lbl"><?php echo tr('৪. নোট (ঐচ্ছিক)','4. Note (optional)'); ?></label>
    <input type="text" name="note" placeholder="<?php echo tr('যেমন: অর্ধেক টাকা দিলো','e.g. Paid half'); ?>">
    <br><button class="btn-green" type="submit">💳 <?php echo tr('পেমেন্ট নিশ্চিত করুন','Confirm Payment'); ?></button>
  </form>
</div>

<?php if ($refundList && mysqli_num_rows($refundList) > 0) { ?>
<div class="card">
  <h3>↩️ <?php echo tr('রিফান্ড দেওয়া বাকি (বাতিল অর্ডার)','Refunds Pending (Cancelled Orders)'); ?></h3>
  <table>
    <tr><th><?php echo tr('টোকেন','Token'); ?></th><th><?php echo tr('কাস্টমার','Customer'); ?></th><th><?php echo tr('ফেরত দিতে হবে','Refund Due'); ?></th><th><?php echo tr('কী করবেন?','Action'); ?></th></tr>
    <?php while ($r = mysqli_fetch_assoc($refundList)) { ?>
    <tr>
      <td><b><?php echo htmlspecialchars($r['token_no']); ?></b></td>
      <td><?php echo htmlspecialchars($r['customer_name']); ?></td>
      <td><b style="color:#dc2626">৳<?php echo number_format((float)$r['paid_net'],0); ?></b></td>
      <td>
        <form method="POST" style="display:flex;gap:6px;flex-wrap:wrap" onsubmit="return confirm('<?php echo tr('রিফান্ড দেবেন?','Give refund?'); ?>')">
          <?php echo csrfField(); ?>
          <input type="hidden" name="action" value="refund">
          <input type="hidden" name="order_id" value="<?php echo $r['id']; ?>">
          <input type="number" step="0.01" min="0.01" name="amount" value="<?php echo $r['paid_net']; ?>" required style="width:110px">
          <select name="method">
            <?php foreach ($methods as $k => $v) echo "<option value='$k'>$v</option>"; ?>
          </select>
          <button class="btn btn-red" type="submit">↩️ <?php echo tr('রিফান্ড দিন','Refund'); ?></button>
        </form>
      </td>
    </tr>
    <?php } ?>
  </table>
</div>
<?php } ?>
<?php } ?>

<div class="card">
  <h3>📜 <?php echo $admin ? tr('পেমেন্টের ইতিহাস','Payment History') : tr('আমার পেমেন্টের ইতিহাস','My Payment History'); ?></h3>
  <table>
    <tr><th><?php echo tr('তারিখ ও সময়','Date & Time'); ?></th><th><?php echo tr('টোকেন','Token'); ?></th><th><?php echo tr('কাস্টমার','Customer'); ?></th><th><?php echo tr('পরিমাণ','Amount'); ?></th><th><?php echo tr('ধরন','Type'); ?></th><th><?php echo tr('মাধ্যম','Method'); ?></th><th><?php echo tr('নোট','Note'); ?></th></tr>
    <?php if ($found == 0) echo "<tr><td colspan='7'>" . tr('এখনো কোনো পেমেন্ট নেই।','No payments yet.') . "</td></tr>"; ?>
    <?php while ($p = mysqli_fetch_assoc($history)) { $isRef = ($p['type'] === 'Refund'); ?>
    <tr>
      <td><?php echo bnDateTime($p['paid_at']); ?></td>
      <td><b><?php echo htmlspecialchars($p['token_no']); ?></b></td>
      <td><?php echo htmlspecialchars($p['customer_name']); ?></td>
      <td><b style="color:<?php echo $isRef ? '#dc2626' : '#16a34a'; ?>"><?php echo $isRef ? '−' : '+'; ?>৳<?php echo number_format((float)$p['amount'],0); ?></b></td>
      <td><span class="badge <?php echo $isRef ? 'pay-due' : 'pay-paid'; ?>"><?php echo $isRef ? tr('রিফান্ড','Refund') : tr('পেমেন্ট','Payment'); ?></span></td>
      <td><span class="cat-badge"><?php echo methodText($p['method']); ?></span></td>
      <td><?php echo htmlspecialchars($p['note'] ?? '-'); ?></td>
    </tr>
    <?php } ?>
  </table>
  <?php if ($totalPages > 1) { ?>
  <div class="pages">
    <?php for ($pp = 1; $pp <= $totalPages; $pp++) echo "<a href='payments.php?page=$pp' class='" . ($pp===$page?'active':'') . "'>$pp</a>"; ?>
  </div>
  <?php } ?>
</div>

<script>
var dueWord = "<?php echo tr('বাকি:','Due:'); ?>";
function setAmount(){
  var sel = document.getElementById('orderSelect');
  if (!sel) return;
  var opt = sel.options[sel.selectedIndex];
  var remain = opt ? opt.dataset.remain : '';
  document.getElementById('amountInput').value = remain || '';
  document.getElementById('remainHint').textContent = remain ? (dueWord + ' ৳' + remain) : '';
}
setAmount();
</script>

<?php require_once "footer.php"; ?>
