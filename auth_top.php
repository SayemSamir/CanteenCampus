<?php require_once __DIR__ . "/config.php"; ?>
<!DOCTYPE html>
<html lang="<?php echo isEn() ? 'en' : 'bn'; ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo tr('ক্যাম্পাস ক্যান্টিন','Campus Canteen'); ?></title>
<link rel="stylesheet" href="style.css">
</head>
<body>
<div class="auth-wrap">
  <div class="auth-card">
    <div style="text-align:center">
      <span class="lang-toggle">
        <button type="button" class="<?php echo !isEn()?'active':''; ?>" onclick="setLang('bn')">বাংলা</button>
        <button type="button" class="<?php echo isEn()?'active':''; ?>" onclick="setLang('en')">English</button>
      </span>
    </div>
