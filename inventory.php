<?php
// ইনভেন্টরি / Inventory — stock দেখা ও বদলানো (admin)
require_once __DIR__ . "/config.php";
requireAdminPage();
require_once __DIR__ . "/header.php";

$msg = ""; $err = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['food_id'])) {
    if (!verifyCsrf()) {
        $err = tr("❌ সুরক্ষা টোকেন মেলেনি।","❌ Security token mismatch.");
    } else {
        $fid = (int)$_POST['food_id'];
        $newStock = (int)$_POST['stock'];
        if ($newStock < 0) {
            $err = tr("স্টক ঋণাত্মক হতে পারে না।","Stock cannot be negative.");
        } else {
            mysqli_begin_transaction($conn);
            try {
                $stmt = $conn->prepare("SELECT stock FROM food_items WHERE id = ? FOR UPDATE");
                $stmt->bind_param('i', $fid); $stmt->execute();
                $row = $stmt->get_result()->fetch_assoc();
                if (!$row) throw new Exception("nf");
                $old = (int)$row['stock'];
                $change = $newStock - $old;
                $stmt = $conn->prepare("UPDATE food_items SET stock = ? WHERE id = ?");
                $stmt->bind_param('ii', $newStock, $fid);
                if (!$stmt->execute()) throw new Exception("db");
                if ($change !== 0) {
                    $reason = tr('ম্যানুয়াল সমন্বয়','Manual adjustment');
                    $stmt = $conn->prepare("INSERT INTO inventory_logs (food_id, order_id, qty_change, reason) VALUES (?,NULL,?,?)");
                    $stmt->bind_param('iis', $fid, $change, $reason);
                    if (!$stmt->execute()) throw new Exception("db");
                }
                mysqli_commit($conn);
                $msg = tr("✅ স্টক হালনাগাদ হয়েছে।","✅ Stock updated.");
            } catch (Exception $e) {
                mysqli_rollback($conn);
                $err = tr("স্টক বদলানো যায়নি।","Could not update stock.");
            }
        }
    }
}

$items = mysqli_query($conn, "SELECT f.*, c.name AS cat FROM food_items f JOIN categories c ON f.category_id=c.id ORDER BY f.stock ASC");
$logs = mysqli_query($conn, "SELECT l.*, f.name AS food_name FROM inventory_logs l JOIN food_items f ON f.id=l.food_id ORDER BY l.id DESC LIMIT 20");
$lowCount = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM food_items WHERE is_available=1 AND stock<=5"))['c'];
$outCount = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM food_items WHERE stock=0"))['c'];
?>

<h2 class="page-title">📦 <?php echo tr('ইনভেন্টরি','Inventory'); ?></h2>
<p class="page-sub"><?php echo tr('মজুদের হিসাব — স্টক কমলে এখান থেকে বাড়ান।','Stock levels — restock here when low.'); ?></p>

<?php if ($msg) echo "<div class='msg'>$msg</div>"; ?>
<?php if ($err) echo "<div class='err'>$err</div>"; ?>
<?php if ($lowCount > 0) echo "<div class='err'>⚠️ <b>$lowCount</b> " . tr('টি আইটেমে স্টক কম (৫ বা তার কম), এর মধ্যে স্টক শেষ ','item(s) low on stock (5 or less), of which out-of-stock: ') . "<b>$outCount</b> " . tr('টি।','') . "</div>"; ?>

<div class="card">
  <table>
    <tr><th><?php echo tr('ছবি','Photo'); ?></th><th><?php echo tr('খাবার','Food'); ?></th><th><?php echo tr('দাম','Price'); ?></th><th><?php echo tr('বর্তমান স্টক','Current Stock'); ?></th><th><?php echo tr('নতুন স্টক বসান','Set New Stock'); ?></th></tr>
    <?php while ($f = mysqli_fetch_assoc($items)) { $st = (int)$f['stock']; ?>
    <tr>
      <td><?php echo dishThumb($f, true); ?></td>
      <td><b><?php echo htmlspecialchars(dataText($f['name'])); ?></b><br><small style="color:#78716c"><?php echo htmlspecialchars(bnCategory($f['cat'])); ?></small></td>
      <td>৳<?php echo htmlspecialchars($f['price']); ?></td>
      <td><?php
        if ($st <= 0) echo "<span class='stock-out'>" . tr('শেষ','Out') . " (0)</span>";
        elseif ($st <= 5) echo "<span class='stock-low'>" . tr('কম স্টক','Low') . " ($st)</span>";
        else echo "<span class='stock-ok'>$st</span>";
      ?></td>
      <td>
        <form method="POST" style="display:flex;gap:6px">
          <?php echo csrfField(); ?>
          <input type="hidden" name="food_id" value="<?php echo $f['id']; ?>">
          <input type="number" min="0" name="stock" value="<?php echo $st; ?>" style="width:90px" required>
          <button type="submit">💾 <?php echo tr('বসান','Set'); ?></button>
        </form>
      </td>
    </tr>
    <?php } ?>
  </table>
</div>

<div class="card">
  <h3>📜 <?php echo tr('স্টক পরিবর্তনের ইতিহাস','Stock Change History'); ?></h3>
  <table>
    <tr><th><?php echo tr('সময়','Time'); ?></th><th><?php echo tr('খাবার','Food'); ?></th><th><?php echo tr('পরিবর্তন','Change'); ?></th><th><?php echo tr('কারণ','Reason'); ?></th></tr>
    <?php if (mysqli_num_rows($logs) == 0) echo "<tr><td colspan='4'>" . tr('এখনো কোনো পরিবর্তন নেই।','No changes yet.') . "</td></tr>"; ?>
    <?php while ($l = mysqli_fetch_assoc($logs)) { ?>
    <tr>
      <td><?php echo bnDateTime($l['created_at']); ?></td>
      <td><?php echo htmlspecialchars(dataText($l['food_name'])); ?></td>
      <td><b style="color:<?php echo $l['qty_change'] < 0 ? '#dc2626' : '#16a34a'; ?>"><?php echo $l['qty_change'] > 0 ? '+' : ''; ?><?php echo $l['qty_change']; ?></b></td>
      <td><?php echo htmlspecialchars($l['reason'] ?? '-'); ?></td>
    </tr>
    <?php } ?>
  </table>
</div>

<?php require_once "footer.php"; ?>
