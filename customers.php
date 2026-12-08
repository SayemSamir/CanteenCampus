<?php
// কাস্টমার / Customers — শুধু অ্যাডমিন
require_once __DIR__ . "/config.php";
requireAdminPage();
require_once __DIR__ . "/header.php";

$msg = ""; $err = ""; $edit = null;
$perPage = 10;
$page = max(1, (int)($_GET['page'] ?? 1));

// ---------- DELETE (POST+CSRF) ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    if (!verifyCsrf()) {
        $err = tr("❌ সুরক্ষা টোকেন মেলেনি।","❌ Security token mismatch.");
    } else {
        $id = (int)$_POST['delete_id'];
        $stmt = $conn->prepare("DELETE FROM customers WHERE id = ?");
        $stmt->bind_param('i', $id);
        if ($stmt->execute()) $msg = tr("✅ কাস্টমার মুছে ফেলা হয়েছে।","✅ Customer deleted.");
        else $err = tr("❌ মোছা গেল না! এই কাস্টমারের আগের অর্ডার আছে, তাই রাখতে হবে।","❌ Cannot delete! This customer has previous orders, so they must be kept.");
    }
}

// ---------- EDIT data ----------
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $stmt = $conn->prepare("SELECT * FROM customers WHERE id = ?");
    $stmt->bind_param('i', $id); $stmt->execute();
    $edit = $stmt->get_result()->fetch_assoc();
}

// ---------- ADD / UPDATE ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['name'])) {
    if (!verifyCsrf()) {
        $err = tr("❌ সুরক্ষা টোকেন মেলেনি।","❌ Security token mismatch.");
    } else {
        $name = trim($_POST['name']);
        $sid = trim($_POST['student_id']);
        $phone = trim($_POST['phone'] ?? '');
        $cls = trim($_POST['class_name'] ?? '');
        if ($name === '' || $sid === '' || mb_strlen($phone) > 15) {
            $err = tr("❌ নাম ও স্টুডেন্ট আইডি দিন।","❌ Enter name and student ID.");
        } elseif (!empty($_POST['id'])) {
            $id = (int)$_POST['id'];
            $stmt = $conn->prepare("UPDATE customers SET name=?, student_id=?, phone=?, class_name=? WHERE id=?");
            $stmt->bind_param('ssssi', $name, $sid, $phone, $cls, $id);
            if ($stmt->execute()) { $msg = tr("✅ কাস্টমার হালনাগাদ হয়েছে!","✅ Customer updated!"); $edit = null; }
            else $err = tr("❌ হালনাগাদ হয়নি! স্টুডেন্ট আইডি হয়তো অন্য কারো আছে।","❌ Update failed! Student ID may belong to someone else.");
        } else {
            $stmt = $conn->prepare("INSERT INTO customers (name, student_id, phone, class_name) VALUES (?,?,?,?)");
            $stmt->bind_param('ssss', $name, $sid, $phone, $cls);
            if ($stmt->execute()) $msg = tr("✅ কাস্টমার যোগ হয়েছে! এখন নতুন অর্ডার পেজে তাকে নির্বাচন করা যাবে।","✅ Customer added! Now they can be selected on the New Order page.");
            else $err = tr("❌ যোগ করা যায়নি! স্টুডেন্ট আইডি একজনের জন্য একবারই হবে।","❌ Could not add! A student ID can be used only once.");
        }
    }
}

$search = trim($_GET['search'] ?? '');
$whereSql = ""; $types = ""; $vals = [];
if ($search !== '') { $whereSql = "WHERE c.name LIKE ? OR c.student_id LIKE ?"; $types = 'ss'; $vals[] = "%$search%"; $vals[] = "%$search%"; }

$stmt = $conn->prepare("SELECT COUNT(*) AS c FROM customers c $whereSql");
if ($types) $stmt->bind_param($types, ...$vals);
$stmt->execute();
$found = (int)$stmt->get_result()->fetch_assoc()['c'];
$totalPages = max(1, (int)ceil($found / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$types2 = $types . 'ii'; $vals2 = $vals; $vals2[] = $perPage; $vals2[] = $offset;
$stmt = $conn->prepare("SELECT c.*, COUNT(o.id) AS order_count
                        FROM customers c LEFT JOIN orders o ON o.customer_id = c.id
                        $whereSql GROUP BY c.id ORDER BY c.id DESC LIMIT ? OFFSET ?");
$stmt->bind_param($types2, ...$vals2);
$stmt->execute();
$result = $stmt->get_result();
?>

<h2 class="page-title">👥 <?php echo tr('কাস্টমার','Customers'); ?></h2>
<p class="page-sub"><?php echo tr('যারা ক্যান্টিন থেকে খাবার কিনবে — শিক্ষার্থীদের তালিকা।','People who buy food from the canteen — the student list.'); ?></p>

<div class="help-box">💡 <b><?php echo tr('বুঝুন:','Understand:'); ?></b> <?php echo tr('অর্ডার করার আগে কাস্টমার যোগ করতে হয়। অর্ডার পেজে <b>কাস্টমারের তালিকা</b> থেকে এই নামগুলোই নির্বাচন করা যায়। “অর্ডার দেখুন” বোতামে ক্লিক করলে ঐ কাস্টমারের সব অর্ডার দেখা যাবে।','A customer must be added before ordering. These names appear in the <b>customer list</b> on the order page. Click “View Orders” to see all orders of that customer.'); ?></div>

<?php if ($msg) echo "<div class='msg'>$msg</div>"; ?>
<?php if ($err) echo "<div class='err'>$err</div>"; ?>

<div class="card">
  <h3><?php echo $edit ? tr('✏️ কাস্টমার সম্পাদনা করুন','✏️ Edit Customer') : tr('➕ নতুন কাস্টমার যোগ করুন','➕ Add New Customer'); ?></h3>
  <form method="POST">
    <?php echo csrfField(); ?>
    <input type="hidden" name="id" value="<?php echo $edit ? $edit['id'] : ''; ?>">
    <label class="lbl"><?php echo tr('১. পুরো নাম *','1. Full Name *'); ?></label>
    <input type="text" name="name" required value="<?php echo $edit ? htmlspecialchars($edit['name']) : ''; ?>">
    <label class="lbl"><?php echo tr('২. স্টুডেন্ট আইডি *','2. Student ID *'); ?></label>
    <input type="text" name="student_id" required value="<?php echo $edit ? htmlspecialchars($edit['student_id']) : ''; ?>">
    <label class="lbl"><?php echo tr('৩. ফোন নম্বর (ঐচ্ছিক)','3. Phone (optional)'); ?></label>
    <input type="text" name="phone" maxlength="15" value="<?php echo $edit ? htmlspecialchars($edit['phone'] ?? '') : ''; ?>">
    <label class="lbl"><?php echo tr('৪. ক্লাস (ঐচ্ছিক)','4. Class (optional)'); ?></label>
    <input type="text" name="class_name" value="<?php echo $edit ? htmlspecialchars($edit['class_name'] ?? '') : ''; ?>">
    <br><button><?php echo $edit ? tr('💾 হালনাগাদ করুন','💾 Update') : ('➕ ' . tr('কাস্টমার যোগ করুন','Add Customer')); ?></button>
    <?php if ($edit) echo "<a class='btn btn-gray' href='customers.php'>" . tr('বাতিল করুন','Cancel') . "</a>"; ?>
  </form>
</div>

<div class="card">
  <h3>🔍 <?php echo tr('খুঁজুন','Search'); ?></h3>
  <form method="GET">
    <input type="text" name="search" placeholder="<?php echo tr('নাম বা স্টুডেন্ট আইডি লিখুন...','Type name or student ID...'); ?>" value="<?php echo htmlspecialchars($search); ?>">
    <button><?php echo tr('খুঁজুন','Search'); ?></button>
    <a class="btn btn-gray" href="customers.php"><?php echo tr('সব দেখুন','Show All'); ?></a>
  </form>
  <p style="color:#78716c"><b><?php echo $found; ?></b><?php echo tr('জন কাস্টমার পাওয়া গেছে।',' customer(s) found.'); ?></p>
  <table>
    <tr><th><?php echo tr('আইডি','ID'); ?></th><th><?php echo tr('নাম','Name'); ?></th><th><?php echo tr('স্টুডেন্ট আইডি','Student ID'); ?></th><th><?php echo tr('ফোন','Phone'); ?></th><th><?php echo tr('ক্লাস','Class'); ?></th><th><?php echo tr('মোট অর্ডার','Orders'); ?></th><th><?php echo tr('কী করবেন?','Action'); ?></th></tr>
    <?php if ($found == 0) echo "<tr><td colspan='7'>😕 " . tr('কোনো কাস্টমার পাওয়া যায়নি। উপরে যোগ করুন।','No customer found. Add one above.') . "</td></tr>"; ?>
    <?php while ($r = mysqli_fetch_assoc($result)) { ?>
    <tr>
      <td>#<?php echo $r['id']; ?></td>
      <td><b><?php echo htmlspecialchars($r['name']); ?></b></td>
      <td><?php echo htmlspecialchars($r['student_id']); ?></td>
      <td><?php echo htmlspecialchars($r['phone'] ?: '-'); ?></td>
      <td><?php echo htmlspecialchars(isEn() ? str_replace('৫ম সেমিস্টার','5th Semester', $r['class_name'] ?? '-') : ($r['class_name'] ?? '-')); ?></td>
      <td><b><?php echo $r['order_count']; ?></b></td>
      <td>
        <a class="btn" href="orders.php?customer_id=<?php echo $r['id']; ?>">🧾 <?php echo tr('অর্ডার দেখুন','View Orders'); ?></a>
        <a class="btn btn-gray" href="?edit=<?php echo $r['id']; ?>">✏️ <?php echo tr('এডিট','Edit'); ?></a>
        <form method="POST" style="display:inline" onsubmit="return confirm('<?php echo tr('মুছে ফেলবেন?','Delete this customer?'); ?>')">
          <?php echo csrfField(); ?>
          <input type="hidden" name="delete_id" value="<?php echo $r['id']; ?>">
          <button class="btn btn-red" type="submit">🗑️ <?php echo tr('মুছুন','Delete'); ?></button>
        </form>
      </td>
    </tr>
    <?php } ?>
  </table>
  <?php if ($totalPages > 1) { ?>
  <div class="pages">
    <?php for ($p = 1; $p <= $totalPages; $p++) {
        $q = array_filter(['search'=>$search ?: null, 'page'=>$p>1?$p:null]);
        echo "<a href='customers.php" . ($q ? '?' . http_build_query($q) : '') . "' class='" . ($p===$page?'active':'') . "'>$p</a>";
    } ?>
  </div>
  <?php } ?>
</div>

<?php require_once "footer.php"; ?>
