<?php require_once "header.php"; ?>

<h2 class="page-title">❓ <?php echo tr('গাইড — সবকিছু বুঝুন','Guide — Understand Everything'); ?></h2>
<p class="page-sub"><?php echo tr('এই পেজটি পড়লেই পুরো সিস্টেমটা বুঝে যাবেন। শিক্ষককে বোঝানোর জন্যও এটাই ব্যবহার করুন।','Read this page and you will understand the whole system. Use it to explain to your teacher too.'); ?></p>

<div class="card">
  <h3>🔄 <?php echo tr('সিস্টেমটা কীভাবে চলে?','How does the system work?'); ?></h3>
  <div class="flow">
    <div class="flow-box">👥 <?php echo tr('কাস্টমার','Customer'); ?><small><?php echo tr('শিক্ষার্থী যোগ করুন','Add student'); ?></small></div>
    <div class="flow-arrow">➜</div>
    <div class="flow-box">🧾 <?php echo tr('অর্ডার','Order'); ?><small><?php echo tr('খাবার নির্বাচন + পরিমাণ','Select food + qty'); ?></small></div>
    <div class="flow-arrow">➜</div>
    <div class="flow-box">🎟️ <?php echo tr('টোকেন','Token'); ?><small>TK-001, TK-002...</small></div>
    <div class="flow-arrow">➜</div>
    <div class="flow-box">👨‍🍳 <?php echo tr('অবস্থা','Status'); ?><small><?php echo tr('পেন্ডিং → কনফার্ম → রেডি','Pending → Confirmed → Ready'); ?></small></div>
    <div class="flow-arrow">➜</div>
    <div class="flow-box">✅ <?php echo tr('ডেলিভার্ড','Delivered'); ?><small><?php echo tr('শিক্ষার্থী খাবার পেয়ে যায়','Student gets the food'); ?></small></div>
    <div class="flow-arrow">➜</div>
    <div class="flow-box">💳 <?php echo tr('পেমেন্ট','Payment'); ?><small><?php echo tr('ক্যাশ / বিকাশ / নগদ / কার্ড','Cash / bKash / Nagad / Card'); ?></small></div>
  </div>
  <p style="line-height:1.7;color:#44403c"><?php echo tr('লাইনে দাঁড়াতে হয় না — শিক্ষার্থী আগে থেকে অর্ডার করে টোকেন নেবে, ক্যান্টিনের কর্মী খাবার তৈরি করে অবস্থা <b>রেডি</b> করে দিলে শিক্ষার্থী টোকেন দেখিয়ে খাবার নিয়ে যাবে। তাই কাউন্টারে ভিড় কম হবে।','No queue needed — the student pre-orders and gets a token, the canteen staff prepares the food and marks it <b>Ready</b>, then the student collects it by showing the token. So the counter stays less crowded.'); ?></p>
</div>

<div class="steps3">
  <div class="step-card"><div class="num"><?php echo tr('১','1'); ?></div><h4>👥 <?php echo tr('কাস্টমার যোগ করুন','Add Customer'); ?></h4><p><?php echo tr('<b>কাস্টমার</b> পেজে গিয়ে শিক্ষার্থীর নাম আর আইডি দিন। একবার যোগ করলেই সব অর্ডারে ব্যবহার হবে।','Go to the <b>Customers</b> page and enter the student\'s name and ID. Add once, use in every order.'); ?></p><a class="btn btn-outline" href="customers.php"><?php echo tr('কাস্টমার পেজ →','Customers Page →'); ?></a></div>
  <div class="step-card"><div class="num"><?php echo tr('২','2'); ?></div><h4>🧾 <?php echo tr('অর্ডার করুন','Place Order'); ?></h4><p><?php echo tr('<b>নতুন অর্ডার</b> পেজে কাস্টমার নির্বাচন করুন, খাবারের পাশে <b>+</b> দিয়ে পরিমাণ বাড়ান। মোট দাম নিজে থেকে হবে। নিশ্চিত করলেই টোকেন বের হবে।','On the <b>New Order</b> page select a customer and press <b>+</b> to increase quantity. Total calculates automatically. Confirm to get a token.'); ?></p><a class="btn btn-outline" href="order_create.php"><?php echo tr('নতুন অর্ডার পেজ →','New Order Page →'); ?></a></div>
  <div class="step-card"><div class="num"><?php echo tr('৩','3'); ?></div><h4>📦 <?php echo tr('অবস্থা বদলান','Update Status'); ?></h4><p><?php echo tr('<b>অর্ডার</b> পেজে ক্যান্টিনের কর্মী অবস্থা বদলাবেন: পেন্ডিং → কনফার্ম → প্রস্তুত হচ্ছে → রেডি → ডেলিভার্ড। ধাপ লাফ দেওয়া যাবে না, বাতিল করলে স্টক ফেরত আসবে।','On the <b>Orders</b> page the canteen staff updates status: Pending → Confirmed → Preparing → Ready → Delivered. Steps cannot be skipped, and cancelling restores stock.'); ?></p><a class="btn btn-outline" href="orders.php"><?php echo tr('অর্ডার পেজ →','Orders Page →'); ?></a></div>
  <div class="step-card"><div class="num"><?php echo tr('৪','4'); ?></div><h4>💳 <?php echo tr('পেমেন্ট নিন','Take Payment'); ?></h4><p><?php echo tr('<b>পেমেন্ট</b> পেজে অর্ডার নির্বাচন করলেই বাকি টাকা নিজে থেকে পূরণ হবে। ক্যাশ, বিকাশ, নগদ বা কার্ড — যেভাবে দিক, সেভাবে নথিভুক্ত করুন। অর্ধেক দিলেও বাকি থাকবে, পরে আবার নেওয়া যাবে।','On the <b>Payment</b> page selecting an order auto-fills the due amount. Record it however they pay — Cash, bKash, Nagad or Card. Half payment is fine; the rest can be taken later.'); ?></p><a class="btn btn-outline" href="payments.php"><?php echo tr('পেমেন্ট পেজ →','Payment Page →'); ?></a></div>
</div>

<div class="card">
  <h3>🗄️ <?php echo tr('ডেটাবেজে কী কী জমে? (সহজ ভাষায়)','What is stored in the database? (in simple words)'); ?></h3>
  <div class="two-col">
    <div class="help-box">🗂️ <b>categories (<?php echo tr('ক্যাটাগরি','Category'); ?>)</b><br><?php echo tr('খাবারের ভাগ — সকালের নাস্তা, দুপুরের খাবার, হালকা খাবার, পানীয়।','Food groups — Breakfast, Lunch, Snacks, Drinks.'); ?></div>
    <div class="help-box">🍔 <b>food_items (<?php echo tr('খাবারের আইটেম','Food Items'); ?>)</b><br><?php echo tr('প্রতিটি খাবারের নাম, দাম আর ক্যাটাগরি।','Name, price and category of every food.'); ?></div>
    <div class="help-box">👥 <b>customers (<?php echo tr('কাস্টমার','Customers'); ?>)</b><br><?php echo tr('শিক্ষার্থীদের নাম, আইডি, ফোন, ক্লাস।','Students\' names, IDs, phone and class.'); ?></div>
    <div class="help-box">🧾 <b>orders (<?php echo tr('অর্ডার','Orders'); ?>)</b><br><?php echo tr('একবার অর্ডার = একটি সারি। টোকেন, মোট দাম, অবস্থা এখানে থাকে।','One order = one row. Token, total amount and status live here.'); ?></div>
    <div class="help-box">📋 <b>order_items (<?php echo tr('অর্ডারের আইটেম','Order Items'); ?>)</b><br><?php echo tr('অর্ডারের ভিতরে কোন খাবার কয়টি — প্রতিটি আইটেমের জন্য একটি সারি। এটা না থাকলে বোঝা যাবে না অর্ডারে কী কী ছিল।','Which food and how many inside an order — one row per item. Without it, nobody can tell what was in the order.'); ?></div>
    <div class="help-box">💳 <b>payments (<?php echo tr('পেমেন্ট','Payments'); ?>)</b><br><?php echo tr('কোন অর্ডারে কত টাকা, কীভাবে (ক্যাশ/বিকাশ/নগদ/কার্ড) আর কখন নেওয়া হয়েছে। বাকি টাকা বের হয়: মোট বিল − মোট পেমেন্ট।','How much was taken for which order, by which method (Cash/bKash/Nagad/Card) and when. Due = Total bill − Total paid.'); ?></div>
    <div class="help-box">🍽️ <b>food_items <?php echo tr('এর নতুন ঘর','new fields'); ?></b><br><?php echo tr('প্রতিটি খাবারের ছবি, ক্যালরি, উপকারিতা আর “কার জন্য ভালো” — অর্ডারের সময় শিক্ষার্থী দেখে বেছে নিতে পারে।','Photo, calories, benefit and “good for whom” of every food — students can see and choose while ordering.'); ?></div>
  </div>
  <p style="color:#78716c;line-height:1.7">📌 <b><?php echo tr('উদাহরণ:','Example:'); ?></b> <?php echo tr('রহিম ২টি মোমো আর ১টি চা অর্ডার করলে —','If Rahim orders 2 momo and 1 tea —'); ?>
    <b>orders</b> <?php echo tr('টেবিলে ১টি সারি (টোকেন TK-007, মোট ৳২০০),','table gets 1 row (Token TK-007, Total ৳200),'); ?>
    <b>order_items</b> <?php echo tr('টেবিলে সারি হবে ২টি (মোমো ×২, চা ×১)। এটাই সিস্টেমের প্রধান কৌশল।','table gets 2 rows (Momo ×2, Tea ×1). This is the main trick of the system.'); ?></p>
</div>

<div class="card">
  <h3>📂 <?php echo tr('কোন পেজে কী কাজ?','What does each page do?'); ?></h3>
  <table>
    <tr><th><?php echo tr('পেজ','Page'); ?></th><th><?php echo tr('এখানে কী করবেন?','What do you do here?'); ?></th><th><?php echo tr('কখন ব্যবহার করবেন?','When to use it?'); ?></th></tr>
    <tr><td><b><?php echo tr('ড্যাশবোর্ড','Dashboard'); ?></b></td><td><?php echo tr('আজকের হিসাব দেখা (বিক্রি, পেন্ডিং অর্ডার, সেরা আইটেম)','See today\'s summary (sales, pending orders, top items)'); ?></td><td><?php echo tr('প্রতিদিনের শেষে দেখার জন্য','End of the day'); ?></td></tr>
    <tr><td><b><?php echo tr('মেনু','Menu'); ?></b></td><td><?php echo tr('খাবার যোগ / দাম বদলানো / স্টক বন্ধ করা','Add food / change price / turn stock off'); ?></td><td><?php echo tr('নতুন আইটেম এলে বা দাম বাড়লে','New item arrives or price changes'); ?></td></tr>
    <tr><td><b><?php echo tr('কাস্টমার','Customers'); ?></b></td><td><?php echo tr('শিক্ষার্থী যোগ করা','Add a student'); ?></td><td><?php echo tr('নতুন কাস্টমার এলে','A new customer comes'); ?></td></tr>
    <tr><td><b><?php echo tr('নতুন অর্ডার','New Order'); ?></b></td><td><?php echo tr('অর্ডার নেওয়া, টোকেন দেওয়া','Take an order, give a token'); ?></td><td><?php echo tr('শিক্ষার্থী খাবার চাইলে','When a student wants food'); ?></td></tr>
    <tr><td><b><?php echo tr('অর্ডার','Orders'); ?></b></td><td><?php echo tr('অবস্থা বদলানো','Update status'); ?></td><td><?php echo tr('রান্না শুরু / শেষ হলে','Cooking starts / finishes'); ?></td></tr>
    <tr><td><b><?php echo tr('পেমেন্ট','Payment'); ?></b></td><td><?php echo tr('টাকা নেওয়া, বাকি হিসাব, রিফান্ড','Take money, see due balance, refund'); ?></td><td><?php echo tr('শিক্ষার্থী টাকা দিলে','When the student pays'); ?></td></tr>
    <tr><td><b><?php echo tr('ক্যাটাগরি','Categories'); ?></b></td><td><?php echo tr('খাবারের ভাগ সামলানো (অ্যাডমিন)','Manage food groups (admin)'); ?></td><td><?php echo tr('ক্যাটাগরি বদলাতে','To change categories'); ?></td></tr>
    <tr><td><b><?php echo tr('ইনভেন্টরি','Inventory'); ?></b></td><td><?php echo tr('স্টক দেখা ও বাড়ানো (অ্যাডমিন)','View and restock (admin)'); ?></td><td><?php echo tr('স্টক কমলে','When stock runs low'); ?></td></tr>
    <tr><td><b><?php echo tr('রিপোর্ট','Reports'); ?></b></td><td><?php echo tr('তারিখ হিসেবে বিক্রির হিসাব + CSV (অ্যাডমিন)','Sales by date + CSV export (admin)'); ?></td><td><?php echo tr('হিসাব মিলাতে','To reconcile accounts'); ?></td></tr>
  </table>
</div>

<div class="help-box">🎤 <b><?php echo tr('শিক্ষককে ৩০ সেকেন্ডে বোঝান:','Explain to the teacher in 30 seconds:'); ?></b> <?php echo tr('“শিক্ষার্থী আগে থেকে অর্ডার করে টোকেন পায়, ক্যান্টিন অবস্থা বদলে রেডি করে দেয়, শিক্ষার্থী টোকেন দেখিয়ে খাবার নিয়ে যায়। ডেটাবেজে মূল ৬টি টেবিল ছাড়াও users, স্টক ও অবস্থার লগ আছে, অর্ডারের আইটেমগুলো আলাদা <b>order_items</b> টেবিলে যায়, আর টাকার হিসাব থাকে <b>payments</b> টেবিলে।”','"The student pre-orders and gets a token, the canteen updates the status step by step to Ready, and the student collects food by showing the token. Besides the 6 main tables there are users and stock/status logs; order items go to a separate <b>order_items</b> table, and money records stay in the <b>payments</b> table."'); ?></div>

<?php require_once "footer.php"; ?>
