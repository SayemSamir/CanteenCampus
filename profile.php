<?php
// প্রোফাইল / My Profile
require_once "header.php";

$msg = ""; $err = "";
$u = currentUser();

// শিক্ষার্থীর নিজের তথ্য (সেশন থেকে customer_id — ব্রাউজারের মান নয়)
$customer = null;
if (isStudent()) {
    $mid = myCustomerId();
    $stmt = $conn->prepare("SELECT * FROM customers WHERE id = ?");
    $stmt->bind_param('i', $mid); $stmt->execute();
    $customer = $stmt->get_result()->fetch_assoc();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isStudent() && $customer) {
    if (!verifyCsrf()) {
        $err = tr("❌ সুরক্ষা টোকেন মেলেনি।","❌ Security token mismatch.");
    } else {
        $phone = trim($_POST['phone'] ?? '');
        $cls = trim($_POST['class_name'] ?? '');
        if (mb_strlen($phone) > 15) {
            $err = tr("ফোন নম্বর অনেক লম্বা।","Phone number is too long.");
        } else {
            $mid = myCustomerId();
            $stmt = $conn->prepare("UPDATE customers SET phone = ?, class_name = ? WHERE id = ?");
            $stmt->bind_param('ssi', $phone, $cls, $mid);
            if ($stmt->execute()) {
                $msg = tr("✅ প্রোফাইল হালনাগাদ হয়েছে!","✅ Profile updated!");
                $customer['phone'] = $phone; $customer['class_name'] = $cls;
            } else $err = tr("হালনাগাদ হয়নি।","Update failed.");
        }
    }
}
?>

<h2 class="page-title">👤 <?php echo tr('আমার প্রোফাইল','My Profile'); ?></h2>
<?php if ($msg) echo "<div class='msg'>$msg</div>"; ?>
<?php if ($err) echo "<div class='err'>$err</div>"; ?>

<div class="card" style="max-width:560px">
  <div class="summary-row"><span><?php echo tr('ইউজারনেম','Username'); ?></span><b><?php echo htmlspecialchars($u['username']); ?></b></div>
  <div class="summary-row"><span><?php echo tr('ভূমিকা','Role'); ?></span><b><?php echo isAdmin() ? tr('অ্যাডমিন','Admin') : tr('শিক্ষার্থী','Student'); ?></b></div>
  <?php if ($customer) { ?>
  <div class="summary-row"><span><?php echo tr('নাম','Name'); ?></span><b><?php echo htmlspecialchars($customer['name']); ?></b></div>
  <div class="summary-row"><span><?php echo tr('স্টুডেন্ট আইডি','Student ID'); ?></span><b><?php echo htmlspecialchars($customer['student_id']); ?></b></div>
  <form method="POST" style="margin-top:14px">
    <?php echo csrfField(); ?>
    <label class="lbl"><?php echo tr('ফোন নম্বর','Phone'); ?></label>
    <input type="text" name="phone" maxlength="15" value="<?php echo htmlspecialchars($customer['phone'] ?? ''); ?>">
    <label class="lbl"><?php echo tr('ক্লাস','Class'); ?></label>
    <input type="text" name="class_name" value="<?php echo htmlspecialchars($customer['class_name'] ?? ''); ?>">
    <br><button type="submit">💾 <?php echo tr('হালনাগাদ করুন','Update'); ?></button>
  </form>
  <?php } else { ?>
  <p style="color:#78716c"><?php echo tr('আপনি অ্যাডমিন হিসেবে লগইন আছেন। পুরো সিস্টেম পরিচালনা করতে পারবেন।','You are logged in as admin. You can manage the whole system.'); ?></p>
  <?php } ?>
  <p style="margin-top:16px"><a class="btn btn-red" href="logout.php">➜ <?php echo tr('লগআউট করুন','Log Out'); ?></a></p>
</div>

<?php require_once "footer.php"; ?>
