<?php
require_once __DIR__ . "/config.php";
if (currentUser()) { header('Location: index.php'); exit; }

$err = "";
if (isset($_GET['timeout'])) $err = tr("⏳ অনেকক্ষণ নিষ্ক্রিয় থাকায় লগআউট হয়ে গেছে। আবার লগইন করুন।","⏳ You were logged out after inactivity. Please log in again.");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf()) {
        $err = tr("❌ সুরক্ষা টোকেন মেলেনি। পেজটি রিফ্রেশ করে আবার চেষ্টা করুন।","❌ Security token mismatch. Refresh and try again.");
    } else {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        $stmt = $conn->prepare("SELECT id, username, password_hash, role, customer_id FROM users WHERE username = ?");
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $u = $stmt->get_result()->fetch_assoc();
        if ($u && password_verify($password, $u['password_hash'])) {
            session_regenerate_id(true);
            unset($_SESSION['csrf']);
            $_SESSION['user'] = [
                'id' => (int)$u['id'], 'username' => $u['username'],
                'role' => $u['role'], 'customer_id' => $u['customer_id'] ? (int)$u['customer_id'] : 0,
            ];
            $_SESSION['last_activity'] = time();
            header('Location: index.php'); exit;
        }
        $err = tr("❌ ইউজারনেম বা পাসওয়ার্ড ভুল।","❌ Wrong username or password.");
    }
}
require __DIR__ . "/auth_top.php";
?>
<div style="text-align:center;font-size:38px">🍽️</div>
<h2><?php echo tr('ক্যাম্পাস ক্যান্টিন','Campus Canteen'); ?></h2>
<p class="sub"><?php echo tr('লগইন করুন','Please log in'); ?></p>
<?php if ($err) echo "<div class='err'>$err</div>"; ?>
<form method="POST">
  <?php echo csrfField(); ?>
  <label class="lbl"><?php echo tr('ইউজারনেম','Username'); ?></label>
  <input type="text" name="username" required autocomplete="username">
  <label class="lbl"><?php echo tr('পাসওয়ার্ড','Password'); ?></label>
  <input type="password" name="password" required autocomplete="current-password">
  <button type="submit">➜ <?php echo tr('লগইন করুন','Log In'); ?></button>
</form>
<div class="auth-links">
  <?php echo tr('নতুন শিক্ষার্থী?','New student?'); ?> <a href="register.php"><?php echo tr('রেজিস্ট্রেশন করুন','Register'); ?></a><br>
  <a href="setup.php"><?php echo tr('প্রথমবার সেটআপ: অ্যাডমিন তৈরি করুন','First-time setup: create admin'); ?></a>
</div>
<?php require __DIR__ . "/auth_bottom.php"; ?>
