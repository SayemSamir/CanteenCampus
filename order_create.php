<?php
// নতুন অর্ডার / New Order — stock deduct + daily token (transaction)
require_once "header.php";

$msg = ""; $err = ""; $lastToken = ""; $lastOrder = null; $lastItems = []; $lastOrderId = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf()) {
        $err = tr("❌ সুরক্ষা টোকেন মেলেনি। পেজটি রিফ্রেশ করে আবার চেষ্টা করুন।","❌ Security token mismatch. Refresh and try again.");
    } else {
        // শিক্ষার্থী হলে নিজের customer_id বাধ্যতামূলক (ব্রাউজারের মান বিশ্বাস করা হয় না)
        $customer_id = isStudent() ? myCustomerId() : (int)($_POST['customer_id'] ?? 0);
        $qtys = $_POST['qty'] ?? [];

        $selected = [];
        foreach ($qtys as $food_id => $qty) {
            $qty = (int)$qty;
            if ($qty > 0) $selected[(int)$food_id] = $qty;
        }

        if ($customer_id <= 0) {
            $err = tr("আগে একটি কাস্টমার নির্বাচন করুন!","Please select a customer first!");
        } elseif (empty($selected)) {
            $err = tr("অন্তত একটি আইটেমের পরিমাণ দিন!","Please enter quantity for at least one item!");
        } else {
            $stockErr = "";
            mysqli_begin_transaction($conn);
            try {
                // ১) প্রতিটি আইটেমের stock যাচাই + কাটা (row lock সহ)
                $checked = [];
                $total = 0;
                foreach ($selected as $fid => $qty) {
                    $stmt = $conn->prepare("SELECT name, price, stock, is_available FROM food_items WHERE id = ? FOR UPDATE");
                    $stmt->bind_param('i', $fid); $stmt->execute();
                    $item = $stmt->get_result()->fetch_assoc();
                    if (!$item || !$item['is_available']) {
                        $stockErr = tr("এই আইটেমটি এখন পাওয়া যাচ্ছে না।","This item is not available now.");
                        throw new Exception("stock");
                    }
                    if ((int)$item['stock'] < $qty) {
                        $stockErr = tr("পর্যাপ্ত স্টক নেই! ","Not enough stock! ") . htmlspecialchars(dataText($item['name'])) . tr(" — আছে মাত্র "," — only ") . (int)$item['stock'] . tr("টি।"," left.");
                        throw new Exception("stock");
                    }
                    $checked[$fid] = ['name'=>$item['name'], 'price'=>(float)$item['price'], 'qty'=>$qty];
                    $total += (float)$item['price'] * $qty;
                }
                foreach ($checked as $fid => $d) {
                    $stmt = $conn->prepare("UPDATE food_items SET stock = stock - ? WHERE id = ?");
                    $stmt->bind_param('ii', $d['qty'], $fid);
                    if (!$stmt->execute()) throw new Exception("db");
                }

                // ২) আজকের টোকেন নম্বর (daily counter, race-safe)
                $stmt = $conn->prepare("INSERT INTO daily_token_counter (token_date, last_seq) VALUES (CURDATE(), 1)
                                        ON DUPLICATE KEY UPDATE last_seq = LAST_INSERT_ID(last_seq + 1)");
                if (!$stmt->execute()) throw new Exception("db");
                $seq = (int)$conn->insert_id;
                $token = "TK-" . str_pad($seq, 3, "0", STR_PAD_LEFT);
                $today = date('Y-m-d');

                // ৩) অর্ডার + আইটেম + stock log (একই transaction)
                $stmt = $conn->prepare("INSERT INTO orders (customer_id, token_no, token_date, total_amount, status) VALUES (?,?,?,?,'Pending')");
                $stmt->bind_param('issd', $customer_id, $token, $today, $total);
                if (!$stmt->execute()) throw new Exception("db");
                $order_id = (int)$conn->insert_id;

                foreach ($checked as $fid => $d) {
                    $stmt = $conn->prepare("INSERT INTO order_items (order_id, food_id, quantity, price) VALUES (?,?,?,?)");
                    $stmt->bind_param('iiid', $order_id, $fid, $d['qty'], $d['price']);
                    if (!$stmt->execute()) throw new Exception("db");
                    $chg = -$d['qty'];
                    $reason = 'Order ' . $token;
                    $stmt = $conn->prepare("INSERT INTO inventory_logs (food_id, order_id, qty_change, reason) VALUES (?,?,?,?)");
                    $stmt->bind_param('iiis', $fid, $order_id, $chg, $reason);
                    if (!$stmt->execute()) throw new Exception("db");
                }

                mysqli_commit($conn);
                unset($_SESSION['csrf']); // একই ফরম দ্বিতীয়বার পাঠালে token মিলবে না (duplicate রোধ)
                $msg = tr("অর্ডার নিশ্চিত হয়েছে!","Order confirmed!");
                $lastToken = $token; $lastItems = $checked; $lastOrderId = $order_id;
                $stmt = $conn->prepare("SELECT name FROM customers WHERE id = ?");
                $stmt->bind_param('i', $customer_id); $stmt->execute();
                $cust = $stmt->get_result()->fetch_assoc();
                $lastOrder = ['token'=>$token, 'customer'=>$cust['name'] ?? '', 'total'=>$total];
            } catch (Exception $e) {
                mysqli_rollback($conn);
                $err = $stockErr !== "" ? $stockErr : tr("অর্ডার করা যায়নি। আবার চেষ্টা করুন।","Could not place order. Please try again.");
            }
        }
    }
}

if (isStudent()) {
    $stmt = $conn->prepare("SELECT * FROM customers WHERE id = ?");
    $mid = myCustomerId();
    $stmt->bind_param('i', $mid); $stmt->execute();
    $myCustomer = $stmt->get_result()->fetch_assoc();
} else {
    $customers = mysqli_query($conn, "SELECT * FROM customers ORDER BY name");
}
$foods = mysqli_query($conn, "SELECT f.*, c.name AS cat FROM food_items f
                              JOIN categories c ON f.category_id=c.id
                              WHERE f.is_available=1 AND f.stock>0 ORDER BY c.name, f.name");
$foodRows = [];
while ($f = mysqli_fetch_assoc($foods)) $foodRows[] = $f;

$topIds = [];
$tq = mysqli_query($conn, "SELECT food_id FROM order_items GROUP BY food_id ORDER BY SUM(quantity) DESC LIMIT 3");
while ($t = mysqli_fetch_assoc($tq)) $topIds[] = (int)$t['food_id'];
?>

<h2 class="page-title">🧾 <?php echo tr('নতুন অর্ডার','New Order'); ?></h2>
<p class="page-sub"><?php echo tr('৩টি ধাপ: ① কাস্টমার নির্বাচন ② খাবারের পরিমাণ দিন ③ নিশ্চিত করুন — টোকেন পেয়ে যাবেন।','3 steps: ① Select customer ② Enter food quantity ③ Confirm — you will get a token.'); ?></p>
<div class="help-box">💡 <b><?php echo tr('বুঝুন:','Understand:'); ?></b> <?php echo tr('<b>+</b> বোতাম দিলে পরিমাণ বাড়বে, <b>−</b> দিলে কমবে। ডান পাশে <b>অর্ডারের সারাংশ</b>-তে মোট দাম সাথে সাথে দেখাবে। স্টক শেষ হলে আইটেমটি তালিকায় দেখাবে না।','Press <b>+</b> to increase quantity, <b>−</b> to decrease. The <b>Order Summary</b> on the right shows the total live. Out-of-stock items disappear from the list.'); ?></div>

<?php if ($err) echo "<div class='err'>$err</div>"; ?>

<?php if ($lastOrder) { ?>
<div class="receipt" id="receipt">
  <div style="font-size:20px">🍽️ <b><?php echo tr('ক্যাম্পাস ক্যান্টিন','Campus Canteen'); ?></b></div>
  <div style="color:#78716c;font-size:13px"><?php echo htmlspecialchars($lastOrder['customer']); ?> — <?php echo tr('অনুগ্রহ করে এই টোকেনটি দেখান','Please show this token'); ?></div>
  <div class="token"><?php echo htmlspecialchars($lastToken); ?></div>
  <table style="margin:12px auto;max-width:360px">
    <?php foreach ($lastItems as $i) { ?>
    <tr><td><?php echo htmlspecialchars(dataText($i['name'])); ?> × <?php echo $i['qty']; ?></td><td style="text-align:right">৳<?php echo $i['price']*$i['qty']; ?></td></tr>
    <?php } ?>
    <tr><td><b><?php echo tr('মোট','Total'); ?></b></td><td style="text-align:right"><b>৳<?php echo $lastOrder['total']; ?></b></td></tr>
  </table>
  <p style="font-size:13px;color:#9a3412">💳 <?php echo tr('টাকা নেওয়ার জন্য','To take payment, go to the'); ?> <a href="payments.php"><b><?php echo tr('পেমেন্ট পেজ','Payment page'); ?></b></a> — <?php echo tr('ক্যাশ, বিকাশ, নগদ বা কার্ডে নেওয়া যাবে।','Cash, bKash, Nagad or Card accepted.'); ?></p>
  <button class="btn btn-green" onclick="window.print()">🖨️ <?php echo tr('টোকেন ছাপুন','Print Token'); ?></button>
  <a class="btn btn-outline" href="receipt.php?order_id=<?php echo $lastOrderId; ?>">🧾 <?php echo tr('পুরো রসিদ দেখুন','View Full Receipt'); ?></a>
  <a class="btn btn-outline" href="orders.php"><?php echo tr('অর্ডারের তালিকা →','Order List →'); ?></a>
</div>
<br>
<?php } ?>

<form method="POST" id="orderForm" onsubmit="this.querySelector('button[type=submit]').disabled=true;">
<div class="grid2">
  <div class="card">
    <h3>👤 <?php echo tr('ধাপ ১: কাস্টমার নির্বাচন করুন','Step 1: Select Customer'); ?></h3>
    <?php if (isStudent()) { ?>
      <div class="help-box" style="margin:0">🎓 <b><?php echo htmlspecialchars($myCustomer['name'] ?? ''); ?></b> (<?php echo htmlspecialchars($myCustomer['student_id'] ?? ''); ?>) — <?php echo tr('আপনার নিজের অর্ডার হবে।','This order will be yours.'); ?></div>
    <?php } else { ?>
    <select name="customer_id" required style="width:100%">
      <option value=""><?php echo tr('-- কাস্টমার নির্বাচন করুন --','-- Select a customer --'); ?></option>
      <?php while ($c = mysqli_fetch_assoc($customers)) {
          echo "<option value='{$c['id']}'>" . htmlspecialchars($c['name']) . " (" . htmlspecialchars($c['student_id']) . ")</option>";
      } ?>
    </select>
    <p style="font-size:13px"><a href="customers.php">+ <?php echo tr('নতুন কাস্টমার যোগ করুন','Add a new customer'); ?></a></p>
    <?php } ?>

    <h3>🍔 <?php echo tr('ধাপ ২: মেনু — পরিমাণ দিন','Step 2: Menu — Enter Quantity'); ?></h3>
    <input type="text" id="menuSearch" placeholder="🔍 <?php echo tr('আইটেম খুঁজুন...','Search items...'); ?>" style="width:100%" oninput="filterMenu()">
    <?php if (empty($foodRows)) echo "<div class='err'>😕 " . tr('এখন কোনো খাবার উপলব্ধ নেই (সব স্টক শেষ)।','No food available right now (all out of stock).') . "</div>"; ?>
    <table>
      <tr><th><?php echo tr('আইটেম','Item'); ?></th><th><?php echo tr('দাম','Price'); ?></th><th style="width:140px"><?php echo tr('পরিমাণ','Qty'); ?></th><th style="width:85px"><?php echo tr('উপমোট','Subtotal'); ?></th></tr>
      <?php foreach ($foodRows as $f) { ?>
      <tr class="food-row" data-name="<?php echo strtolower(htmlspecialchars($f['name'] . ' ' . dataText($f['name']))); ?>">
        <td><div class="dish-cell"><?php echo dishThumb($f, true); ?><div>
          <b><?php echo htmlspecialchars(dataText($f['name'])); ?></b><?php if (in_array((int)$f['id'], $topIds)) echo "<span class='pop-badge'>🔥 " . tr('জনপ্রিয়','Popular') . "</span>"; ?>
          <br><small style="color:#78716c"><?php echo htmlspecialchars(bnCategory($f['cat'])); ?></small>
          <?php if (!empty($f['benefit'])) echo "<span class='benefit'>💪 " . htmlspecialchars(dataText($f['benefit'])) . "</span>"; ?>
          <?php if (!empty($f['calories'])) echo "<span class='meta-chip'>🔥 {$f['calories']} " . tr('ক্যালরি','kcal') . "</span> "; ?>
          <?php if (!empty($f['best_for'])) echo "<span class='meta-chip'>⭐ " . htmlspecialchars(dataText($f['best_for'])) . "</span>"; ?>
          <span class="meta-chip">📦 <?php echo tr('স্টক:','Stock:'); ?> <?php echo (int)$f['stock']; ?></span>
        </div></div></td>
        <td>৳<?php echo htmlspecialchars($f['price']); ?></td>
        <td>
          <button type="button" class="qty-btn" onclick="changeQty(<?php echo $f['id']; ?>,-1)">−</button>
          <input class="qty" type="number" id="qty_<?php echo $f['id']; ?>" name="qty[<?php echo $f['id']; ?>]" value="0" min="0"
                   data-price="<?php echo $f['price']; ?>" oninput="calcTotal()">
          <button type="button" class="qty-btn" onclick="changeQty(<?php echo $f['id']; ?>,1)">+</button>
        </td>
        <td class="subtotal">৳0</td>
      </tr>
      <?php } ?>
    </table>
  </div>

  <div class="card summary">
    <h3>🧾 <?php echo tr('অর্ডারের সারাংশ','Order Summary'); ?></h3>
    <div id="summaryList"><p style="color:#78716c;font-size:14px"><?php echo tr('এখনো কোনো আইটেম নির্বাচন করেননি।','No item selected yet.'); ?></p></div>
    <div class="grand"><span><?php echo tr('মোট','Total'); ?></span><span id="grandTotal">৳0</span></div>
    <?php echo csrfField(); ?>
    <button class="btn-green" type="submit" style="width:100%;padding:13px"><?php echo tr('অর্ডার নিশ্চিত করুন →','Confirm Order →'); ?></button>
    <p style="font-size:12px;color:#78716c;text-align:center"><?php echo tr('নিশ্চিত করলেই একটি টোকেন নম্বর বের হবে।','A token number will be generated after confirmation.'); ?></p>
  </div>
</div>
</form>

<script>
var emptyText = "<?php echo addslashes(tr('এখনো কোনো আইটেম নির্বাচন করেননি।','No item selected yet.')); ?>";
function calcTotal(){
  var grand = 0, html = '';
  document.querySelectorAll('.qty').forEach(function(inp){
    var qty = parseInt(inp.value) || 0, price = parseFloat(inp.dataset.price);
    var row = inp.closest('tr'), sub = qty * price;
    row.querySelector('.subtotal').textContent = '৳' + sub;
    if(qty > 0){
      grand += sub;
      var name = row.querySelector('b').textContent;
      html += '<div class="summary-row"><span>'+name+' × '+qty+'</span><span>৳'+sub+'</span></div>';
    }
  });
  document.getElementById('summaryList').innerHTML = html || '<p style="color:#78716c;font-size:14px">' + emptyText + '</p>';
  document.getElementById('grandTotal').textContent = '৳' + grand;
}
function changeQty(id, delta){
  var inp = document.getElementById('qty_' + id);
  inp.value = Math.max(0, (parseInt(inp.value) || 0) + delta);
  calcTotal();
}
function filterMenu(){
  var q = document.getElementById('menuSearch').value.toLowerCase();
  document.querySelectorAll('.food-row').forEach(function(r){
    r.style.display = r.dataset.name.includes(q) ? '' : 'none';
  });
}
calcTotal();
</script>

<?php require_once "footer.php"; ?>
