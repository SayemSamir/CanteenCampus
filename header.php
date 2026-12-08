<?php
require_once __DIR__ . "/config.php";
requireLogin(); // লগইন না থাকলে login.php-তে পাঠাবে (output-এর আগে)

// ক্যাটাগরি / অবস্থা / মাধ্যম / তারিখ — ভাষা অনুযায়ী
function bnCategory($name) {
    if (isEn()) return $name;
    $map = ['Breakfast'=>'সকালের নাস্তা','Lunch'=>'দুপুরের খাবার','Snacks'=>'হালকা খাবার','Drinks'=>'পানীয়'];
    return $map[$name] ?? $name;
}
function bnStatusText($s) {
    if (isEn()) return $s;
    $map = ['Pending'=>'পেন্ডিং','Confirmed'=>'নিশ্চিত','Preparing'=>'প্রস্তুত হচ্ছে','Ready'=>'রেডি','Delivered'=>'ডেলিভার্ড','Cancelled'=>'বাতিল'];
    return $map[$s] ?? $s;
}
function methodText($m) {
    $map = ['Cash'=>['ক্যাশ','Cash'],'bKash'=>['বিকাশ','bKash'],'Nagad'=>['নগদ','Nagad'],'Card'=>['কার্ড','Card']];
    if (!isset($map[$m])) return $m;
    return isEn() ? $map[$m][1] : $map[$m][0];
}
function bnDateTime($dt) {
    $ts = strtotime($dt);
    if (isEn()) return date('d M, h:i A', $ts);
    $months = [1=>'জানুয়ারি',2=>'ফেব্রুয়ারি',3=>'মার্চ',4=>'এপ্রিল',5=>'মে',6=>'জুন',7=>'জুলাই',8=>'আগস্ট',9=>'সেপ্টেম্বর',10=>'অক্টোবর',11=>'নভেম্বর',12=>'ডিসেম্বর'];
    $h = (int)date('G', $ts);
    $part = $h < 12 ? 'সকাল' : ($h < 17 ? 'দুপুর' : ($h < 20 ? 'বিকেল' : 'রাত'));
    return date('d', $ts) . ' ' . $months[(int)date('n', $ts)] . ', ' . date('h:i', $ts) . ' ' . $part;
}
function dataText($s) {
    if ($s === null || $s === '') return $s;
    if (!isEn()) return $s;
    $map = [
        'খিচুড়ি'=>'Khichuri','রুটি + সবজি'=>'Ruti + Sabji','সিঙ্গারা'=>'Singara','চিকেন বিরিয়ানি'=>'Chicken Biriyani',
        'তেহারি'=>'Tehari','ডাল ভাত + ডিম'=>'Dal Bhat + Dim','চিকেন মোমো'=>'Chicken Momo','বার্গার'=>'Burger',
        'ফ্রেঞ্চ ফ্রাই'=>'French Fry','দুধ চা'=>'Milk Tea','কোল্ড কফি'=>'Cold Coffee','সফট ড্রিংক'=>'Soft Drink',
        'ডিম ভাজিসহ'=>'With fried egg','২টি রুটি + আলু সবজি'=>'2 roti + potato curry','আলুর সিঙ্গারা'=>'Potato singara',
        'মুরগি + সালাদ + বোরহানি'=>'Chicken + salad + borhani','গরুর তেহারি'=>'Beef tehari','সাধারণ দুপুরের খাবার'=>'Simple lunch',
        '৮ পিস, ঝাল সসসহ'=>'8 pcs with spicy sauce','চিকেন বার্গার'=>'Chicken burger','মুচমুচে ফ্রেঞ্চ ফ্রাই'=>'Crispy french fries',
        'ঠান্ডা কফি'=>'Cold coffee','২৫০ মিলি'=>'250 ml',
        'সহজে হজম হয়, অনেকক্ষণ পেট ভরিয়ে রাখে'=>'Easy to digest, keeps you full for long',
        'হালকা খাবার, তেল কম থাকে'=>'Light meal with less oil',
        'দ্রুত ক্ষুধা মেটায়, মুচমুচে স্বাদ'=>'Quickly satisfies hunger, crispy taste',
        'মুরগি থেকে প্রোটিন ও শক্তি পাওয়া যায়'=>'Chicken gives protein and energy',
        'প্রোটিন ও আয়রনসমৃদ্ধ, শরীরে শক্তি বাড়ায়'=>'Rich in protein and iron, boosts energy',
        'ডাল ও ডিম থেকে প্রোটিন পাওয়া যায়'=>'Lentil and egg give protein',
        'মুরগির প্রোটিন, হালকা ও মজাদার'=>'Chicken protein, light and tasty',
        'পেট ভরে, প্রোটিন ও শক্তি দেয়'=>'Fills the stomach, gives protein and energy',
        'মুচমুচে স্বাদে মন ভালো করে'=>'Crispy taste refreshes your mood',
        'ক্লান্তি দূর করে, ঘুম ভাঙায়'=>'Removes tiredness and sleepiness',
        'ঠান্ডা করে সতেজ রাখে, মনোযোগ বাড়ায়'=>'Cools and refreshes, improves focus',
        'তৃষ্ণা মেটায়, তাৎক্ষণিক সতেজতা দেয়'=>'Satisfies thirst, instant freshness',
        'সকালের নাস্তা'=>'Breakfast','হালকা খাবারের জন্য'=>'For a light meal','বিকেলের নাস্তা'=>'Evening snack',
        'ভারী দুপুরের খাবার'=>'Heavy lunch','দুপুরের খাবার'=>'Lunch','সব সময়ের জন্য'=>'For any time',
        'হালকা খাবার'=>'Light meal','স্ন্যাকস হিসেবে'=>'As a snack','সকাল ও পড়াশোনার বিরতিতে'=>'Morning / study break',
        'গরমের দিনে'=>'On hot days','মাঝে মাঝে'=>'Occasionally',
    ];
    return $map[$s] ?? $s;
}
function dishEmoji($name, $cat = '') {
    if (strpos($name,'বিরিয়ানি')!==false || stripos($name,'biriyani')!==false) return '🍗';
    if (strpos($name,'তেহারি')!==false || stripos($name,'tehari')!==false) return '🥘';
    if (strpos($name,'খিচুড়ি')!==false || stripos($name,'khichuri')!==false) return '🍲';
    if (strpos($name,'মোমো')!==false || stripos($name,'momo')!==false) return '🥟';
    if (strpos($name,'বার্গার')!==false || stripos($name,'burger')!==false) return '🍔';
    if (strpos($name,'ফ্রাই')!==false || stripos($name,'fry')!==false) return '🍟';
    if (strpos($name,'সিঙ্গারা')!==false || stripos($name,'singara')!==false) return '🥠';
    if (strpos($name,'রুটি')!==false || stripos($name,'ruti')!==false) return '🫓';
    if (strpos($name,'কফি')!==false || stripos($name,'coffee')!==false) return '🧋';
    if (strpos($name,'ড্রিংক')!==false || stripos($name,'drink')!==false) return '🥤';
    if (strpos($name,'দুধ চা')!==false || stripos($name,'tea')!==false) return '☕';
    if (strpos($name,'ডাল')!==false || stripos($name,'dal')!==false) return '🍛';
    return '🍽️';
}
function dishThumb($row, $small = false) {
    $cls = $small ? 'dish-thumb dish-thumb-sm' : 'dish-thumb';
    if (!empty($row['image'])) {
        return '<img class="'.$cls.'" src="'.htmlspecialchars($row['image']).'" alt="'.htmlspecialchars($row['name']).'" loading="lazy">';
    }
    return '<span class="'.$cls.'">'.dishEmoji($row['name'], $row['cat'] ?? '').'</span>';
}
$user = currentUser();
?>
<!DOCTYPE html>
<html lang="<?php echo isEn() ? 'en' : 'bn'; ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo tr('ক্যাম্পাস ক্যান্টিন','Campus Canteen'); ?></title>
<link rel="stylesheet" href="style.css">
</head>
<body>
<div class="layout">
<aside class="sidebar">
  <a class="brand side-brand" href="index.php">
    <span class="brand-icon">🍽️</span>
    <span><b><?php echo tr('ক্যাম্পাস ক্যান্টিন','Campus Canteen'); ?></b><small><?php echo tr('তাজা খাবার, লাইন ছাড়াই','Fresh food, no queue'); ?></small></span>
  </a>
  <nav class="side-nav">
    <a href="index.php">🏠 <?php echo tr('ড্যাশবোর্ড','Dashboard'); ?></a>
    <a href="items.php">🍔 <?php echo tr('মেনু','Menu'); ?></a>
    <?php if (isAdmin()) { ?>
    <a href="categories.php">🗂️ <?php echo tr('ক্যাটাগরি','Categories'); ?></a>
    <a href="customers.php">👥 <?php echo tr('কাস্টমার','Customers'); ?></a>
    <?php } ?>
    <a href="order_create.php">➕ <?php echo tr('নতুন অর্ডার','New Order'); ?></a>
    <a href="orders.php">🧾 <?php echo tr('অর্ডার','Orders'); ?></a>
    <a href="payments.php">💳 <?php echo tr('পেমেন্ট','Payment'); ?></a>
    <?php if (isAdmin()) { ?>
    <a href="inventory.php">📦 <?php echo tr('ইনভেন্টরি','Inventory'); ?></a>
    <a href="reports.php">📊 <?php echo tr('রিপোর্ট','Reports'); ?></a>
    <?php } ?>
    <a href="profile.php">👤 <?php echo tr('আমার প্রোফাইল','My Profile'); ?></a>
    <a href="guide.php">❓ <?php echo tr('গাইড','Guide'); ?></a>
  </nav>
  <div class="side-user">
    <div style="font-size:13px;opacity:.9"><?php echo tr('লগইন:','Logged in:'); ?> <b><?php echo htmlspecialchars($user['username']); ?></b></div>
    <div style="font-size:12px;opacity:.75"><?php echo isAdmin() ? tr('অ্যাডমিন','Admin') : tr('শিক্ষার্থী','Student'); ?></div>
    <div style="margin-top:12px;display:flex;gap:6px;flex-wrap:wrap">
      <span class="lang-toggle">
        <button type="button" class="<?php echo !isEn()?'active':''; ?>" onclick="setLang('bn')">বাংলা</button>
        <button type="button" class="<?php echo isEn()?'active':''; ?>" onclick="setLang('en')">English</button>
      </span>
      <button type="button" class="btn btn-gray" style="padding:7px 12px;font-size:12px" onclick="toggleDark()">🌙 <?php echo tr('ডার্ক','Dark'); ?></button>
    </div>
    <a class="logout-link" href="logout.php">➜ <?php echo tr('লগআউট','Logout'); ?></a>
  </div>
</aside>
<div class="main">
<div class="container">
