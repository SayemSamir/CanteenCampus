<?php
// ক্যাটাগরি / Categories — admin
require_once __DIR__ . "/config.php";
requireAdminPage();
require_once __DIR__ . "/header.php";

$msg = ""; $err = ""; $edit = null;
$catNames = ['Breakfast','Lunch','Snacks','Drinks'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    if (!verifyCsrf()) $err = tr("❌ সুরক্ষা টোকেন মেলেনি।","❌ Security token mismatch.");
    else {
        $id = (int)$_POST['delete_id'];
        $stmt = $conn->prepare("DELETE FROM categories WHERE id = ?");
        $stmt->bind_param('i', $id);
        if ($stmt->execute()) $msg = tr("✅ ক্যাটাগরি মুছে ফেলা হয়েছে।","✅ Category deleted.");
        else $err = tr("❌ মোছা গেল না! এই ক্যাটাগরিতে খাবার আছে।","❌ Cannot delete! Foods exist in this category.");
    }
}
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $stmt = $conn->prepare("SELECT * FROM categories WHERE id = ?");
    $stmt->bind_param('i', $id); $stmt->execute();
    $edit = $stmt->get_result()->fetch_assoc();
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['name'])) {
    if (!verifyCsrf()) $err = tr("❌ সুরক্ষা টোকেন মেলেনি।","❌ Security token mismatch.");
    else {
        $name = trim($_POST['name']);
        if (!in_array($name, $catNames, true)) {
            $err = tr("সঠিক ক্যাটাগরি দিন (Breakfast, Lunch, Snacks, Drinks)।","Please choose a valid category (Breakfast, Lunch, Snacks, Drinks).");
        } elseif (!empty($_POST['id'])) {
            $id = (int)$_POST['id'];
            $stmt = $conn->prepare("UPDATE categories SET name = ? WHERE id = ?");
            $stmt->bind_param('si', $name, $id);
            if ($stmt->execute()) { $msg = tr("✅ ক্যাটাগরি হালনাগাদ হয়েছে।","✅ Category updated."); $edit = null; }
            else $err = tr("❌ হালনাগাদ হয়নি (নাম হয়তো আগেই আছে)।","❌ Update failed (name may already exist).");
        } else {
            $stmt = $conn->prepare("INSERT INTO categories (name) VALUES (?)");
            $stmt->bind_param('s', $name);
            if ($stmt->execute()) $msg = tr("✅ ক্যাটাগরি যোগ হয়েছে।","✅ Category added.");
            else $err = tr("❌ যোগ হয়নি (নাম হয়তো আগেই আছে)।","❌ Could not add (name may already exist).");
        }
    }
}
$result = mysqli_query($conn, "SELECT c.*, COUNT(f.id) AS item_count FROM categories c LEFT JOIN food_items f ON f.category_id=c.id GROUP BY c.id ORDER BY c.name");
?>

<h2 class="page-title">🗂️ <?php echo tr('ক্যাটাগরি','Categories'); ?></h2>
<p class="page-sub"><?php echo tr('খাবারের ভাগ — নাস্তা, দুপুরের খাবার, হালকা খাবার, পানীয়।','Food groups — Breakfast, Lunch, Snacks, Drinks.'); ?></p>
<?php if ($msg) echo "<div class='msg'>$msg</div>"; ?>
<?php if ($err) echo "<div class='err'>$err</div>"; ?>

<div class="card">
  <h3><?php echo $edit ? tr('✏️ ক্যাটাগরি সম্পাদনা','✏️ Edit Category') : tr('➕ নতুন ক্যাটাগরি যোগ করুন','➕ Add Category'); ?></h3>
  <form method="POST">
    <?php echo csrfField(); ?>
    <input type="hidden" name="id" value="<?php echo $edit ? $edit['id'] : ''; ?>">
    <label class="lbl"><?php echo tr('ক্যাটাগরি *','Category *'); ?></label>
    <select name="name" required>
      <option value=""><?php echo tr('-- নির্বাচন করুন --','-- Select --'); ?></option>
      <?php foreach ($catNames as $n) {
          $sel = ($edit && $edit['name'] === $n) ? 'selected' : '';
          echo "<option $sel>$n</option>";
      } ?>
    </select>
    <button><?php echo $edit ? tr('💾 হালনাগাদ করুন','💾 Update') : tr('➕ যোগ করুন','➕ Add'); ?></button>
    <?php if ($edit) echo "<a class='btn btn-gray' href='categories.php'>" . tr('বাতিল করুন','Cancel') . "</a>"; ?>
  </form>
</div>

<div class="card">
  <table>
    <tr><th><?php echo tr('আইডি','ID'); ?></th><th><?php echo tr('নাম','Name'); ?></th><th><?php echo tr('আইটেম সংখ্যা','Items'); ?></th><th><?php echo tr('কী করবেন?','Action'); ?></th></tr>
    <?php while ($c = mysqli_fetch_assoc($result)) { ?>
    <tr>
      <td>#<?php echo $c['id']; ?></td>
      <td><span class="cat-badge"><?php echo htmlspecialchars(bnCategory($c['name'])); ?></span></td>
      <td><b><?php echo $c['item_count']; ?></b></td>
      <td>
        <a class="btn" href="?edit=<?php echo $c['id']; ?>">✏️ <?php echo tr('এডিট','Edit'); ?></a>
        <form method="POST" style="display:inline" onsubmit="return confirm('<?php echo tr('মুছে ফেলবেন?','Delete this category?'); ?>')">
          <?php echo csrfField(); ?>
          <input type="hidden" name="delete_id" value="<?php echo $c['id']; ?>">
          <button class="btn btn-red" type="submit">🗑️ <?php echo tr('মুছুন','Delete'); ?></button>
        </form>
      </td>
    </tr>
    <?php } ?>
  </table>
</div>

<?php require_once "footer.php"; ?>
