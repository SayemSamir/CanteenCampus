<?php
// মেনু / Menu — prepared statements + CSRF + POST delete + pagination + sort
require_once "header.php";

$admin = isAdmin();
$msg = ""; $err = "";
$edit = null;
$perPage = 10;
$page = max(1, (int)($_GET['page'] ?? 1));
$sort = $_GET['sort'] ?? 'default';
$orderClause = 'f.id DESC';
if ($sort === 'price_asc') $orderClause = 'f.price ASC';
if ($sort === 'price_desc') $orderClause = 'f.price DESC';
if ($sort === 'stock_asc') $orderClause = 'f.stock ASC';

// English নামে খুঁজলে বাংলা নামে মিলবে (EN mode search)
$enToBn = ['khichuri'=>'খিচুড়ি','ruti'=>'রুটি','singara'=>'সিঙ্গারা','biriyani'=>'চিকেন বিরিয়ানি','tehari'=>'তেহারি',
           'dal'=>'ডাল ভাত + ডিম','momo'=>'চিকেন মোমো','burger'=>'বার্গার','french fry'=>'ফ্রেঞ্চ ফ্রাই',
           'milk tea'=>'দুধ চা','cold coffee'=>'কোল্ড কফি','soft drink'=>'সফট ড্রিংক'];

// ---------- DELETE (POST + CSRF, admin only) ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    if (!$admin) {
        $err = tr("❌ শুধু অ্যাডমিন আইটেম মুছতে পারে।","❌ Only admin can delete items.");
    } elseif (!verifyCsrf()) {
        $err = tr("❌ সুরক্ষা টোকেন মেলেনি।","❌ Security token mismatch.");
    } else {
        $id = (int)$_POST['delete_id'];
        $stmt = $conn->prepare("DELETE FROM food_items WHERE id = ?");
        $stmt->bind_param('i', $id);
        if ($stmt->execute()) {
            $msg = tr("✅ আইটেম মুছে ফেলা হয়েছে।","✅ Item deleted.");
        } else {
            $err = tr("❌ মোছা গেল না! এই আইটেম আগের কোনো অর্ডারে ব্যবহার হয়েছে, তাই রাখতে হবে।","❌ Cannot delete! This item was used in a previous order, so it must be kept.");
        }
    }
}

// ---------- EDIT data (admin only) ----------
if ($admin && isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $stmt = $conn->prepare("SELECT * FROM food_items WHERE id = ?");
    $stmt->bind_param('i', $id); $stmt->execute();
    $edit = $stmt->get_result()->fetch_assoc();
}

// ---------- ADD / UPDATE (POST + CSRF, admin only) ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['name'])) {
    if (!$admin) {
        $err = tr("❌ শুধু অ্যাডমিন মেনু বদলাতে পারে।","❌ Only admin can change the menu.");
    } elseif (!verifyCsrf()) {
        $err = tr("❌ সুরক্ষা টোকেন মেলেনি।","❌ Security token mismatch.");
    } else {
        $name = trim($_POST['name']);
        $price = (float)$_POST['price'];
        $cat = (int)$_POST['category_id'];
        $desc = trim($_POST['description'] ?? '');
        $avail = isset($_POST['is_available']) ? 1 : 0;
        $calories = (isset($_POST['calories']) && $_POST['calories'] !== '') ? (int)$_POST['calories'] : 0;
        $stock = max(0, (int)($_POST['stock'] ?? 0));
        $benefit = trim($_POST['benefit'] ?? '');
        $bestfor = trim($_POST['best_for'] ?? '');

        if ($name === '' || mb_strlen($name) > 100 || $price <= 0 || $cat <= 0 || $calories < 0) {
            $err = tr("❌ নাম, সঠিক দাম (০-এর উপরে) ও ক্যাটাগরি দিন।","❌ Enter a name, a valid price (above 0) and a category.");
        } else {
            // ছবি: আপলোড (আসল MIME যাচাই) > লিংক > আগের ছবি
            $image = trim($_POST['old_image'] ?? '');
            $uploadFail = false;
            if (!empty($_POST['image_url'])) {
                $url = trim($_POST['image_url']);
                if (strpos($url,'http://')===0 || strpos($url,'https://')===0) $image = $url;
                else { $err = tr("❌ ছবির লিংকটি ঠিক নেই! http:// বা https:// দিয়ে শুরু করুন।","❌ Invalid image link! Start with http:// or https://."); $uploadFail = true; }
            }
            if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                $mime = mime_content_type($_FILES['image']['tmp_name']);
                $mimeMap = ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
                if (isset($mimeMap[$mime]) && $_FILES['image']['size'] <= 2*1024*1024) {
                    $upDir = __DIR__ . '/uploads';
                    if (!is_dir($upDir)) mkdir($upDir, 0777, true);
                    $newName = 'dish_' . uniqid() . '.' . $mimeMap[$mime];
                    if (move_uploaded_file($_FILES['image']['tmp_name'], $upDir . '/' . $newName)) {
                        $image = 'uploads/' . $newName;
                    } else { $err = tr("❌ ছবি সংরক্ষণ করা যায়নি।","❌ Photo could not be saved."); $uploadFail = true; }
                } else {
                    $err = tr("❌ ছবি যোগ করা যায়নি! শুধু JPG/PNG/WebP ছবি ও ২ MB-এর নিচে দিন।","❌ Photo rejected! Only JPG/PNG/WebP under 2 MB.");
                    $uploadFail = true;
                }
            } elseif (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
                $err = tr("❌ ছবি আপলোড হতে ব্যর্থ হয়েছে।","❌ Photo upload failed."); $uploadFail = true;
            }

            if (!$uploadFail) {
                if (isset($_POST['id']) && $_POST['id'] != '') {
                    $id = (int)$_POST['id'];
                    $stmt = $conn->prepare("UPDATE food_items SET name=?, price=?, category_id=?, description=?, calories=?, benefit=?, best_for=?, image=?, stock=?, is_available=? WHERE id=?");
                    $stmt->bind_param('sdissssiiii', $name, $price, $cat, $desc, $calories, $benefit, $bestfor, $image, $stock, $avail, $id);
                    $msg = $stmt->execute() ? tr("✅ আইটেম হালনাগাদ হয়েছে! নিচের তালিকায় দেখুন।","✅ Item updated! See the list below.") : tr("❌ হালনাগাদ করা যায়নি।","❌ Update failed.");
                } else {
                    $stmt = $conn->prepare("INSERT INTO food_items (name, price, category_id, description, calories, benefit, best_for, image, stock, is_available) VALUES (?,?,?,?,?,?,?,?,?,?)");
                    $stmt->bind_param('sdissssiii', $name, $price, $cat, $desc, $calories, $benefit, $bestfor, $image, $stock, $avail);
                    $msg = $stmt->execute() ? tr("✅ নতুন আইটেম মেনুতে যোগ হয়েছে!","✅ New item added to the menu!") : tr("❌ যোগ করা যায়নি।","❌ Could not add.");
                }
                if (strpos($msg ?? '', '❌') === 0) { $err = $msg; $msg = ""; }
            }
        }
    }
}

$categories = mysqli_query($conn, "SELECT * FROM categories ORDER BY name");
$searchRaw = trim($_GET['search'] ?? '');
$search = $searchRaw;
foreach ($enToBn as $enName => $bnName) {
    if (stripos($enName, $searchRaw) !== false && $searchRaw !== '') { $search = $bnName; break; }
}
$filterCat = isset($_GET['category']) ? (int)$_GET['category'] : 0;

$whereSql = "";
$types = ""; $vals = [];
if ($search !== '') { $whereSql .= " AND f.name LIKE ?"; $types .= 's'; $vals[] = "%$search%"; }
if ($filterCat > 0) { $whereSql .= " AND f.category_id = ?"; $types .= 'i'; $vals[] = $filterCat; }

// মোট সংখ্যা (pagination)
$stmt = $conn->prepare("SELECT COUNT(*) AS c FROM food_items f JOIN categories c ON f.category_id=c.id WHERE 1=1 $whereSql");
if ($types) $stmt->bind_param($types, ...$vals);
$stmt->execute();
$found = (int)$stmt->get_result()->fetch_assoc()['c'];
$totalPages = max(1, (int)ceil($found / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$types2 = $types . 'ii'; $vals2 = $vals; $vals2[] = $perPage; $vals2[] = $offset;
$stmt = $conn->prepare("SELECT f.*, c.name AS category_name FROM food_items f
                        JOIN categories c ON f.category_id=c.id
                        WHERE 1=1 $whereSql ORDER BY $orderClause LIMIT ? OFFSET ?");
$stmt->bind_param($types2, ...$vals2);
$stmt->execute();
$result = $stmt->get_result();

// pagination link helper
function pageLink($p, $searchRaw, $filterCat, $sort) {
    $q = array_filter(['search'=>$searchRaw, 'category'=>$filterCat ?: null, 'sort'=>$sort!=='default'?$sort:null, 'page'=>$p>1?$p:null]);
    return 'items.php' . ($q ? '?' . http_build_query($q) : '');
}
?>

<h2 class="page-title">🍔 <?php echo tr('মেনু','Menu'); ?></h2>
<p class="page-sub"><?php echo tr('ক্যান্টিনে কী কী খাবার পাওয়া যাবে, তার তালিকা।','The list of foods available at the canteen.'); ?></p>

<?php if (!$admin) { ?>
<div class="help-box">🎓 <?php echo tr('আপনি শিক্ষার্থী হিসেবে লগইন আছেন — মেনু শুধু দেখতে ও অর্ডার করতে পারবেন। মেনু বদলাতে অ্যাডমিন লগইন লাগবে।','You are logged in as a student — you can view the menu and place orders. Changing the menu needs admin login.'); ?></div>
<?php } ?>

<?php if ($msg) echo "<div class='msg'>$msg</div>"; ?>
<?php if ($err) echo "<div class='err'>$err</div>"; ?>

<?php if ($admin) { ?>
<div class="card">
  <h3><?php echo $edit ? tr("✏️ আইটেম সম্পাদনা করুন","✏️ Edit Item") : tr("➕ নতুন খাবার যোগ করুন","➕ Add New Food"); ?></h3>
  <form method="POST" enctype="multipart/form-data">
    <?php echo csrfField(); ?>
    <input type="hidden" name="id" value="<?php echo $edit ? $edit['id'] : ''; ?>">
    <input type="hidden" name="old_image" value="<?php echo $edit ? htmlspecialchars($edit['image'] ?? '') : ''; ?>">

    <label class="lbl"><?php echo tr('১. খাবারের নাম *','1. Food Name *'); ?></label>
    <input type="text" name="name" maxlength="100" placeholder="<?php echo tr('যেমন: চিকেন মোমো','e.g. Chicken Momo'); ?>" required style="min-width:240px"
           value="<?php echo $edit ? htmlspecialchars($edit['name']) : ''; ?>">

    <label class="lbl"><?php echo tr('২. দাম (টাকায়) *','2. Price (in Taka) *'); ?></label>
    <input type="number" step="0.01" min="0.01" name="price" placeholder="<?php echo tr('যেমন: ৯০','e.g. 90'); ?>" required
           value="<?php echo $edit ? htmlspecialchars($edit['price']) : ''; ?>">

    <label class="lbl"><?php echo tr('৩. ক্যাটাগরি *','3. Category *'); ?></label>
    <select name="category_id" required>
      <option value=""><?php echo tr('-- একটি ক্যাটাগরি নির্বাচন করুন --','-- Select a category --'); ?></option>
      <?php mysqli_data_seek($categories, 0);
      while ($c = mysqli_fetch_assoc($categories)) {
          $sel = ($edit && $edit['category_id'] == $c['id']) ? 'selected' : '';
          echo "<option value='{$c['id']}' $sel>" . htmlspecialchars(bnCategory($c['name'])) . "</option>";
      } ?>
    </select>

    <label class="lbl"><?php echo tr('৪. ছোট বিবরণ (ঐচ্ছিক)','4. Short Description (optional)'); ?></label>
    <input type="text" name="description" placeholder="<?php echo tr('যেমন: ৮ পিস, ঝাল সসসহ','e.g. 8 pcs with spicy sauce'); ?>"
           value="<?php echo $edit ? htmlspecialchars($edit['description'] ?? '') : ''; ?>">

    <label class="lbl"><?php echo tr('৫. ক্যালরি (ঐচ্ছিক)','5. Calories (optional)'); ?></label>
    <input type="number" min="0" name="calories" placeholder="<?php echo tr('যেমন: ৩৫০','e.g. 350'); ?>" value="<?php echo $edit ? htmlspecialchars($edit['calories'] ?? '') : ''; ?>">

    <label class="lbl"><?php echo tr('৬. উপকারিতা (ঐচ্ছিক)','6. Benefit (optional)'); ?></label>
    <input type="text" name="benefit" placeholder="<?php echo tr('যেমন: সহজে হজম হয়, পেট ভরিয়ে রাখে','e.g. Easy to digest, keeps you full'); ?>" style="min-width:300px" value="<?php echo $edit ? htmlspecialchars($edit['benefit'] ?? '') : ''; ?>">

    <label class="lbl"><?php echo tr('৭. কাদের জন্য ভালো? (ঐচ্ছিক)','7. Good for whom? (optional)'); ?></label>
    <input type="text" name="best_for" placeholder="<?php echo tr('যেমন: সকালের নাস্তা / পড়াশোনার বিরতিতে','e.g. Breakfast / study break'); ?>" value="<?php echo $edit ? htmlspecialchars($edit['best_for'] ?? '') : ''; ?>">

    <label class="lbl"><?php echo tr('৮. মজুদের সংখ্যা (স্টক) *','8. Stock Quantity *'); ?></label>
    <input type="number" min="0" name="stock" required value="<?php echo $edit ? (int)($edit['stock'] ?? 0) : 20; ?>">

    <label class="lbl"><?php echo tr('৯. খাবারের ছবি যোগ করুন','9. Add Food Photo'); ?></label>
    <?php if ($edit && !empty($edit['image'])) { echo dishThumb(['name'=>$edit['name'],'image'=>$edit['image']], true); echo "<br>"; } ?>
    <input type="file" name="image" accept="image/jpeg,image/png,image/webp">
    <small style="color:#78716c"><?php echo tr('অথবা ছবির লিংক দিন (শুধু JPG/PNG/WebP, সর্বোচ্চ ২ MB)','Or image link (JPG/PNG/WebP only, max 2 MB)'); ?></small>
    <input type="text" name="image_url" placeholder="<?php echo tr('https://... ছবির লিংক (ঐচ্ছিক)','https://... image link (optional)'); ?>" style="min-width:300px">

    <label style="display:block;margin:10px 0;font-weight:700">
      <input type="checkbox" name="is_available" <?php echo (!$edit || $edit['is_available']) ? 'checked' : ''; ?>>
      <?php echo tr('১০. উপলব্ধ (অর্ডার করা যাবে)','10. Available (can be ordered)'); ?>
    </label>

    <button type="submit"><?php echo $edit ? tr("💾 হালনাগাদ করুন","💾 Update") : tr("➕ মেনুতে যোগ করুন","➕ Add to Menu"); ?></button>
    <?php if ($edit) echo "<a class='btn btn-gray' href='items.php'>" . tr('বাতিল করুন','Cancel') . "</a>"; ?>
  </form>
</div>
<?php } ?>

<div class="card">
  <h3>🔍 <?php echo tr('খুঁজুন / ছাঁটাই / সাজান','Search / Filter / Sort'); ?></h3>
  <form method="GET">
    <input type="text" name="search" placeholder="<?php echo tr('খাবারের নাম লিখুন... যেমন: মোমো','Type food name... e.g. Momo'); ?>" value="<?php echo htmlspecialchars($searchRaw); ?>">
    <select name="category">
      <option value="0"><?php echo tr('সব ক্যাটাগরি','All Categories'); ?></option>
      <?php
        $cats2 = mysqli_query($conn, "SELECT * FROM categories ORDER BY name");
        while ($c = mysqli_fetch_assoc($cats2)) {
            $sel = ($filterCat == $c['id']) ? 'selected' : '';
            echo "<option value='{$c['id']}' $sel>" . htmlspecialchars(bnCategory($c['name'])) . "</option>";
        }
      ?>
    </select>
    <select name="sort">
      <option value="default" <?php echo $sort==='default'?'selected':''; ?>><?php echo tr('সাজান: নতুন প্রথমে','Sort: Newest first'); ?></option>
      <option value="price_asc" <?php echo $sort==='price_asc'?'selected':''; ?>><?php echo tr('দাম: কম → বেশি','Price: Low → High'); ?></option>
      <option value="price_desc" <?php echo $sort==='price_desc'?'selected':''; ?>><?php echo tr('দাম: বেশি → কম','Price: High → Low'); ?></option>
      <option value="stock_asc" <?php echo $sort==='stock_asc'?'selected':''; ?>><?php echo tr('স্টক: কম প্রথমে','Stock: Low first'); ?></option>
    </select>
    <button><?php echo tr('খুঁজুন','Search'); ?></button>
    <a class="btn btn-gray" href="items.php"><?php echo tr('সব দেখুন','Show All'); ?></a>
  </form>

  <div class="chips">
    <a href="items.php" class="<?php echo $filterCat==0?'active':''; ?>"><?php echo tr('সব','All'); ?></a>
    <?php $cats3 = mysqli_query($conn, "SELECT * FROM categories ORDER BY name");
    while ($c = mysqli_fetch_assoc($cats3)) { ?>
    <a href="?category=<?php echo $c['id']; ?>" class="<?php echo $filterCat==$c['id']?'active':''; ?>"><?php echo htmlspecialchars(bnCategory($c['name'])); ?></a>
    <?php } ?>
  </div>

  <p style="color:#78716c"><b><?php echo $found; ?></b><?php echo tr('টি আইটেম পাওয়া গেছে।',' item(s) found.'); ?></p>
  <table>
    <tr><th><?php echo tr('ছবি','Photo'); ?></th><th><?php echo tr('খাবার ও বিস্তারিত','Food & Details'); ?></th><th><?php echo tr('ক্যাটাগরি','Category'); ?></th><th><?php echo tr('দাম','Price'); ?></th><th><?php echo tr('স্টক','Stock'); ?></th><th><?php echo tr('অর্ডার করা যাবে?','Available?'); ?></th><?php if ($admin) echo "<th>" . tr('কী করবেন?','Action') . "</th>"; ?></tr>
    <?php if ($found == 0) echo "<tr><td colspan='7'>😕 " . tr('কোনো আইটেম পাওয়া যায়নি।','No item found.') . "</td></tr>"; ?>
    <?php while ($row = mysqli_fetch_assoc($result)) { ?>
    <tr>
      <td><?php echo dishThumb($row, true); ?></td>
      <td><b><?php echo htmlspecialchars(dataText($row['name'])); ?></b>
        <?php if (!empty($row['calories'])) echo "<span class='meta-chip'>🔥 {$row['calories']} " . tr('ক্যালরি','kcal') . "</span>"; ?>
        <br><small style="color:#78716c"><?php echo htmlspecialchars(dataText($row['description'] ?? '')); ?></small>
        <?php if (!empty($row['benefit'])) echo "<span class='benefit'>💪 " . tr('উপকারিতা:','Benefit: ') . htmlspecialchars(dataText($row['benefit'])) . "</span>"; ?>
        <?php if (!empty($row['best_for'])) echo "<span class='benefit' style='color:#9a3412'>⭐ " . tr('ভালো:','Best for: ') . htmlspecialchars(dataText($row['best_for'])) . "</span>"; ?>
      </td>
      <td><span class="cat-badge"><?php echo htmlspecialchars(bnCategory($row['category_name'])); ?></span></td>
      <td><b>৳<?php echo htmlspecialchars($row['price']); ?></b></td>
      <td><?php
        $st = (int)$row['stock'];
        if (!$row['is_available'] || $st <= 0) echo "<span class='stock-out'>" . tr('শেষ','Out') . " ($st)</span>";
        elseif ($st <= 5) echo "<span class='stock-low'>" . tr('কম স্টক','Low') . " ($st)</span>";
        else echo "<span class='stock-ok'>$st</span>";
      ?></td>
      <td><?php echo $row['is_available'] ? "<span class='available'>✅ " . tr('উপলব্ধ','Available') . "</span>" : "<span class='not-available'>❌ " . tr('স্টক নেই','Out of Stock') . "</span>"; ?></td>
      <?php if ($admin) { ?>
      <td>
        <a class="btn" href="?edit=<?php echo $row['id']; ?>">✏️ <?php echo tr('এডিট','Edit'); ?></a>
        <form method="POST" style="display:inline" onsubmit="return confirm('<?php echo tr('মুছে ফেলবেন?','Delete this item?'); ?>')">
          <?php echo csrfField(); ?>
          <input type="hidden" name="delete_id" value="<?php echo $row['id']; ?>">
          <button class="btn btn-red" type="submit">🗑️ <?php echo tr('মুছুন','Delete'); ?></button>
        </form>
      </td>
      <?php } ?>
    </tr>
    <?php } ?>
  </table>

  <?php if ($totalPages > 1) { ?>
  <div class="pages">
    <?php for ($p = 1; $p <= $totalPages; $p++) { ?>
    <a href="<?php echo pageLink($p, $searchRaw, $filterCat, $sort); ?>" class="<?php echo $p===$page?'active':''; ?>"><?php echo $p; ?></a>
    <?php } ?>
  </div>
  <?php } ?>
</div>

<?php require_once "footer.php"; ?>
