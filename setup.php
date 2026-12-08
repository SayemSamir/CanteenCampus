<?php
// প্রথম অ্যাডমিন তৈরি — অ্যাডমিন থাকলে এই পেজ কাজ করবে না।
// তৈরি হয়ে গেলে এই ফাইলটি মুছে ফেলুন (সবচেয়ে নিরাপদ)।
require_once __DIR__ . "/config.php";

$err = ""; $done = false;
$cnt = mysqli_query($conn, "SELECT COUNT(*) AS c FROM users WHERE role='admin'")->fetch_assoc()['c'];

if ($cnt > 0) {
    $msg = tr("✅ অ্যাডমিন একাউন্ট আগেই তৈরি আছে। এই পেজ আর দরকার নেই — নিরাপত্তার জন্য setup.php ফাইলটি মুছে ফেলুন।","✅ An admin account already exists. This page is no longer needed — delete setup.php for safety.");
} else {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!verifyCsrf()) {
            $err = tr("❌ সুরক্ষা টোকেন মেলেনি।","❌ Security token mismatch.");
        } else {
            $username = trim($_POST['username'] ?? '');
            $p1 = $_POST['password'] ?? ''; $p2 = $_POST['password2'] ?? '';
            if (!preg_match('/^[A-Za-z0-9_]{3,50}$/', $username) || strlen($p1) < 8 || $p1 !== $p2) {
                $err = tr("ইউজারনেম কমপক্ষে ৩ অক্ষর, পাসওয়ার্ড কমপক্ষে ৮ অক্ষর এবং দুইবার একই হতে হবে।","Username min 3 chars; password min 8 chars and must match.");
            } else {
                $hash = password_hash($p1, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("INSERT INTO users (username, password_hash, role, customer_id) VALUES (?,?,'admin',NULL)");
                $stmt->bind_param('ss', $username, $hash);
                if ($stmt->execute()) { $done = true; }
                else $err = tr("তৈরি হয়নি। আবার চেষ্টা করুন।","Could not create. Please try again.");
            }
        }
    }
}
require __DIR__ . "/auth_top.php";
?>
<h2>🔐 <?php echo tr('প্রথম অ্যাডমিন তৈরি করুন','Create the First Admin'); ?></h2>
<p class="sub"><?php echo tr('শুধু একবারের জন্য — তৈরি হয়ে গেলে এই ফাইল মুছুন','One-time setup — delete this file when done'); ?></p>
<?php if (!empty($msg)) echo "<div class='msg'>$msg</div>"; ?>
<?php if ($err) echo "<div class='err'>$err</div>"; ?>
<?php if ($done) { ?>
<div class="msg">✅ <?php echo tr('অ্যাডমিন তৈরি হয়েছে! এখন setup.php মুছে ফেলুন, তারপর লগইন করুন।','Admin created! Now delete setup.php, then log in.'); ?></div>
<p style="text-align:center"><a class="btn" href="login.php"><?php echo tr('লগইন পেজ →','Login page →'); ?></a></p>
<?php } elseif ($cnt == 0) { ?>
<form method="POST">
  <?php echo csrfField(); ?>
  <label class="lbl"><?php echo tr('অ্যাডমিন ইউজারনেম *','Admin Username *'); ?></label>
  <input type="text" name="username" required>
  <label class="lbl"><?php echo tr('পাসওয়ার্ড * (কমপক্ষে ৮ অক্ষর)','Password * (min 8 chars)'); ?></label>
  <input type="password" name="password" required>
  <label class="lbl"><?php echo tr('পাসওয়ার্ড আবার লিখুন *','Confirm Password *'); ?></label>
  <input type="password" name="password2" required>
  <button type="submit">🔐 <?php echo tr('অ্যাডমিন তৈরি করুন','Create Admin'); ?></button>
</form>
<?php } ?>
<div class="auth-links"><a href="login.php"><?php echo tr('লগইন পেজে যান','Go to login'); ?></a></div>
<?php require __DIR__ . "/auth_bottom.php"; ?>
