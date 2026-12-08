<?php
require_once __DIR__ . "/config.php";
if (currentUser()) { header('Location: index.php'); exit; }

$err = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf()) {
        $err = tr("❌ সুরক্ষা টোকেন মেলেনি।","❌ Security token mismatch.");
    } else {
        $name = trim($_POST['name'] ?? '');
        $sid = trim($_POST['student_id'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $cls = trim($_POST['class_name'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $pass1 = $_POST['password'] ?? '';
        $pass2 = $_POST['password2'] ?? '';

        if ($name === '' || $sid === '' || !preg_match('/^[A-Za-z0-9_]{3,50}$/', $username)) {
            $err = tr("সব ঘর পূরণ করুন। ইউজারনেম কমপক্ষে ৩ অক্ষর (অক্ষর, সংখ্যা, _ হতে পারে)।","Fill all fields. Username must be at least 3 characters (letters, numbers, _).");
        } elseif (strlen($pass1) < 6 || $pass1 !== $pass2) {
            $err = tr("পাসওয়ার্ড কমপক্ষে ৬ অক্ষর হতে হবে এবং দুইবার একই লিখতে হবে।","Password must be at least 6 characters and match both times.");
        } else {
            $stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
            $stmt->bind_param('s', $username); $stmt->execute();
            $userExists = $stmt->get_result()->num_rows > 0;
            $stmt2 = $conn->prepare("SELECT id FROM customers WHERE student_id = ?");
            $stmt2->bind_param('s', $sid); $stmt2->execute();
            $sidExists = $stmt2->get_result()->num_rows > 0;
            if ($userExists) {
                $err = tr("এই ইউজারনেম আগেই নেওয়া হয়েছে। অন্য ইউজারনেম দিন।","This username is taken. Choose another.");
            } elseif ($sidExists) {
                $err = tr("এই স্টুডেন্ট আইডি আগেই রেজিস্ট্রেশন করা হয়েছে। লগইন করুন।","This student ID is already registered. Please log in.");
            } else {
                $hash = password_hash($pass1, PASSWORD_DEFAULT);
                mysqli_begin_transaction($conn);
                try {
                    $ins = $conn->prepare("INSERT INTO customers (name, student_id, phone, class_name) VALUES (?,?,?,?)");
                    $ins->bind_param('ssss', $name, $sid, $phone, $cls);
                    if (!$ins->execute()) throw new Exception($ins->error);
                    $cid = $conn->insert_id;
                    $ins2 = $conn->prepare("INSERT INTO users (username, password_hash, role, customer_id) VALUES (?,?,'student',?)");
                    $ins2->bind_param('ssi', $username, $hash, $cid);
                    if (!$ins2->execute()) throw new Exception($ins2->error);
                    mysqli_commit($conn);
                    session_regenerate_id(true);
                    unset($_SESSION['csrf']);
                    $_SESSION['user'] = ['id'=>(int)$conn->insert_id, 'username'=>$username, 'role'=>'student', 'customer_id'=>(int)$cid];
                    // উপরের insert_id এখন users id; ঠিক করে রাখতে আবার খুঁজি:
                    $q = $conn->prepare("SELECT id FROM users WHERE username = ?");
                    $q->bind_param('s', $username); $q->execute();
                    $_SESSION['user']['id'] = (int)$q->get_result()->fetch_assoc()['id'];
                    $_SESSION['last_activity'] = time();
                    header('Location: index.php'); exit;
                } catch (Exception $e) {
                    mysqli_rollback($conn);
                    $err = tr("রেজিস্ট্রেশন হয়নি। আবার চেষ্টা করুন।","Registration failed. Please try again.");
                }
            }
        }
    }
}
require __DIR__ . "/auth_top.php";
?>
<h2>🎓 <?php echo tr('শিক্ষার্থী রেজিস্ট্রেশন','Student Registration'); ?></h2>
<p class="sub"><?php echo tr('নিজের একাউন্ট বানান, তারপর অর্ডার করুন','Create your account, then order'); ?></p>
<?php if ($err) echo "<div class='err'>$err</div>"; ?>
<form method="POST">
  <?php echo csrfField(); ?>
  <label class="lbl"><?php echo tr('পুরো নাম *','Full Name *'); ?></label>
  <input type="text" name="name" required>
  <label class="lbl"><?php echo tr('স্টুডেন্ট আইডি *','Student ID *'); ?></label>
  <input type="text" name="student_id" required>
  <label class="lbl"><?php echo tr('ফোন (ঐচ্ছিক)','Phone (optional)'); ?></label>
  <input type="text" name="phone">
  <label class="lbl"><?php echo tr('ক্লাস (ঐচ্ছিক)','Class (optional)'); ?></label>
  <input type="text" name="class_name">
  <label class="lbl"><?php echo tr('ইউজারনেম * (লগইনের জন্য)','Username * (for login)'); ?></label>
  <input type="text" name="username" required>
  <label class="lbl"><?php echo tr('পাসওয়ার্ড *','Password *'); ?></label>
  <input type="password" name="password" required>
  <label class="lbl"><?php echo tr('পাসওয়ার্ড আবার লিখুন *','Confirm Password *'); ?></label>
  <input type="password" name="password2" required>
  <button type="submit">🎓 <?php echo tr('রেজিস্ট্রেশন করুন','Register'); ?></button>
</form>
<div class="auth-links"><?php echo tr('আগেই একাউন্ট আছে?','Already have an account?'); ?> <a href="login.php"><?php echo tr('লগইন করুন','Log in'); ?></a></div>
<?php require __DIR__ . "/auth_bottom.php"; ?>
