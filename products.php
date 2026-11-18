<?php require 'config.php'; require_login(['admin']); $title = 'Products';

/* ---------- Image upload (JPG/PNG/WEBP, max 2 MB) ---------- */
function save_image(?array $f): ?string {
  if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
  if ($f['error'] !== UPLOAD_ERR_OK)    throw new Exception('Image upload failed.');
  if ($f['size'] > 2 * 1024 * 1024)     throw new Exception('Image must be under 2 MB.');
  $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
  $ext  = ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'][$mime] ?? null;
  if (!$ext)                            throw new Exception('Only JPG, PNG or WEBP images are allowed.');
  $dir = __DIR__ . '/assets/products';
  if (!is_dir($dir)) mkdir($dir, 0755, true);
  $name = bin2hex(random_bytes(8)) . '.' . $ext;
  if (!move_uploaded_file($f['tmp_name'], "$dir/$name")) throw new Exception('Could not save the image.');
  return "assets/products/$name";
}
function cat_options(string $sel = ''): string {
  $h = ''; foreach (CATEGORIES as $c) $h .= '<option' . ($c === $sel ? ' selected' : '') . '>' . e($c) . '</option>'; return $h;
}

/* ---------- Actions ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  csrf_check();
  $back = in_array($_POST['back'] ?? '', CATEGORIES, true) ? '?cat=' . urlencode($_POST['back']) : '';
  try {
    $act = $_POST['act'] ?? ''; $id = (int)($_POST['id'] ?? 0);

    if ($act === 'add' || $act === 'update') {
      $cat = $_POST['category'] ?? ''; $price = (float)($_POST['price'] ?? 0); $stock = (int)($_POST['stock'] ?? 0);
      if (!in_array($cat, CATEGORIES, true)) throw new Exception('Choose a valid category.');
      if ($price < 0 || $stock < 0)          throw new Exception('Price and stock cannot be negative.');
      $img = save_image($_FILES['image'] ?? null);

      if ($act === 'add') {
        $sku = trim($_POST['sku'] ?? ''); $name = trim($_POST['name'] ?? '');
        if ($sku === '' || $name === '') throw new Exception('SKU and name are required.');
        $pdo->prepare("INSERT INTO products(sku,name,category,price,stock,image) VALUES(?,?,?,?,?,?)")->execute([$sku, $name, $cat, $price, $stock, $img]);
        flash('Product added successfully.');
      } else {
        $pdo->prepare("UPDATE products SET category=?, price=?, stock=?, image=COALESCE(?, image) WHERE id=?")->execute([$cat, $price, $stock, $img, $id]);
        flash('Product updated successfully.');
      }
    } elseif ($act === 'toggle') {
      $pdo->prepare("UPDATE products SET active = 1 - active WHERE id=?")->execute([$id]);
      flash('Product visibility changed.');
    }
  } catch (PDOException $x) { flash('That SKU already exists.', 'err');
  } catch (Exception $x)    { flash($x->getMessage(), 'err'); }
  header('Location: products.php' . $back); exit;
}

/* ---------- Data ---------- */
$filter = $_GET['cat'] ?? '';
if ($filter !== '' && !in_array($filter, CATEGORIES, true)) $filter = '';
$counts = $pdo->query("SELECT category, COUNT(*) FROM products GROUP BY category")->fetchAll(PDO::FETCH_KEY_PAIR);
$total  = array_sum($counts);
$s = $pdo->prepare("SELECT * FROM products" . ($filter !== '' ? " WHERE category=?" : "") . " ORDER BY name");
$s->execute($filter !== '' ? [$filter] : []);
$rows = $s->fetchAll();
include 'includes/header.php'; ?>

<style>
  /* Modern 2026 Product Management Styles */
  .tabs2 {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
    margin-bottom: 20px;
  }
  .tabs2 a {
    padding: 8px 16px;
    border-radius: 99px;
    background: var(--card-bg, #fff);
    border: 1px solid var(--border, #e2e8f0);
    color: var(--dark, #0f172a);
    text-decoration: none;
    font-size: 13.5px;
    font-weight: 600;
    transition: all .15s ease;
    box-shadow: 0 1px 2px rgba(0,0,0,0.02);
  }
  .tabs2 a small {
    color: var(--slate, #64748b);
    margin-left: 4px;
    font-weight: 500;
  }
  .tabs2 a:hover {
    border-color: var(--primary, #6366f1);
    color: var(--primary, #6366f1);
  }
  .tabs2 a.on {
    background: var(--primary, #6366f1);
    border-color: var(--primary, #6366f1);
    color: #fff;
    box-shadow: 0 4px 12px rgba(99, 102, 241, 0.25);
  }
  .tabs2 a.on small {
    color: #eef2ff;
  }

  .thumb {
    width: 44px;
    height: 44px;
    border-radius: var(--radius-sm, 8px);
    object-fit: cover;
    background: var(--primary-light, #eef2ff);
    display: grid;
    place-items: center;
    color: var(--primary, #6366f1);
    font-weight: 700;
    font-size: 16px;
    border: 1px solid var(--border, #e2e8f0);
  }

  .pt td { vertical-align: middle; }
  .pt input[type=number], .pt select {
    padding: 6px 10px;
    border: 1px solid var(--border, #e2e8f0);
    border-radius: 6px;
    font: inherit;
    font-size: 13px;
    background: #fff;
    color: var(--dark, #0f172a);
    outline: none;
    transition: border-color .15s;
  }
  .pt input[type=number]:focus, .pt select:focus {
    border-color: var(--primary, #6366f1);
    box-shadow: 0 0 0 3px rgba(99,102,241,0.15);
  }
  .pt input[type=number] { width: 95px; }
  .pt select { min-width: 140px; }
  .pt input[type=file] { width: 160px; font-size: 11.5px; }

  .tools {
    display: flex;
    justify-content: space-between;
    gap: 12px;
    flex-wrap: wrap;
    align-items: center;
    margin-bottom: 16px;
  }
  .tools h3 {
    margin: 0;
    font-size: 16px;
    font-weight: 700;
    color: var(--dark, #0f172a);
  }
  
  /* Modern Search Bar Wrapper with Icon */
  .search-wrapper {
    position: relative;
    display: flex;
    align-items: center;
  }
  .search-wrapper svg {
    position: absolute;
    left: 12px;
    width: 16px;
    height: 16px;
    color: var(--slate, #64748b);
    pointer-events: none;
  }
  .tools input[type=search] {
    width: auto;
    min-width: 280px;
    padding: 9px 14px 9px 38px;
    border: 1px solid var(--border, #e2e8f0);
    border-radius: var(--radius-sm, 8px);
    font: inherit;
    font-size: 13.5px;
    background: #fff;
    color: var(--dark, #0f172a);
    outline: none;
    transition: all .15s ease;
  }
  .tools input[type=search]:focus {
    border-color: var(--primary, #6366f1);
    box-shadow: 0 0 0 3px rgba(99,102,241,0.15);
  }

  .badge.low {
    background: #fef3c7;
    color: #d97706;
    font-weight: 700;
    font-size: 11px;
    padding: 3px 8px;
    border-radius: 6px;
    text-transform: uppercase;
    letter-spacing: 0.03em;
    display: inline-block;
    margin-left: 6px;
  }
  .badge.off {
    background: #f1f5f9;
    color: var(--slate, #64748b);
    font-weight: 700;
    font-size: 11px;
    padding: 3px 8px;
    border-radius: 6px;
    text-transform: uppercase;
    letter-spacing: 0.03em;
    display: inline-block;
    margin-left: 6px;
  }

  .card.form {
    background: var(--card-bg, #fff);
    border: 1px solid var(--border, #e2e8f0);
    border-radius: var(--radius, 14px);
    padding: 24px;
    box-shadow: var(--shadow, 0 4px 20px -2px rgba(99, 102, 241, 0.06));
    margin-bottom: 24px;
  }
  .card.form h3 {
    margin-top: 0;
    margin-bottom: 16px;
    font-size: 16px;
    font-weight: 700;
    color: var(--dark, #0f172a);
  }
</style>

<!-- Add Product Card -->
<form method="post" enctype="multipart/form-data" class="card form">
  <?=csrf_field()?><input type="hidden" name="act" value="add"><input type="hidden" name="back" value="<?=e($filter)?>">
  <div class="full"><h3>Add New Product</h3></div>
  <div><label for="a">SKU *</label><input id="a" name="sku" required placeholder="e.g. PRD-001"></div>
  <div><label for="b">Name *</label><input id="b" name="name" required placeholder="Product name"></div>
  <div><label for="cat">Category *</label><select id="cat" name="category" required><?=cat_options($filter ?: '')?></select></div>
  <div><label for="c">Price (<?=CUR?>) *</label><input id="c" type="number" step="0.01" min="0" name="price" required placeholder="0.00"></div>
  <div><label for="d">Initial Stock</label><input id="d" type="number" min="0" name="stock" value="0"></div>
  <div><label for="im">Image (optional)</label><input id="im" type="file" name="image" accept="image/jpeg,image/png,image/webp"></div>
  <div><button class="b blue" style="width:100%; padding:10px; border-radius:8px; font-weight:600; cursor:pointer; background:var(--primary); color:#fff; border:0;">Add Product</button></div>
</form>

<!-- Category Filter Tabs -->
<div class="tabs2" aria-label="Filter by category">
  <a href="products.php" class="<?=$filter===''?'on':''?>">All Products <small><?=$total?></small></a>
  <?php foreach (CATEGORIES as $c): ?>
    <a href="?cat=<?=urlencode($c)?>" class="<?=$filter===$c?'on':''?>"><?=e($c)?> <small><?=(int)($counts[$c] ?? 0)?></small></a>
  <?php endforeach; ?>
</div>

<!-- Product Table Card with Enhanced Search Bar -->
<div class="card" style="background:var(--card-bg, #fff); border:1px solid var(--border, #e2e8f0); border-radius:var(--radius, 14px); padding:24px; box-shadow:var(--shadow, 0 4px 20px -2px rgba(99, 102, 241, 0.06));">
  <div class="tools">
    <h3><?=$filter !== '' ? e($filter) : 'All Products Catalog'?></h3>
    <div class="search-wrapper">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
      <input id="q" type="search" placeholder="Search by name or SKU…" aria-label="Search products">
    </div>
  </div>
  
  <div class="tw" style="overflow-x:auto;">
    <table class="pt" id="tbl" style="width:100%; border-collapse:collapse; font-size:13.5px;">
      <tr style="border-bottom:2px solid var(--border, #e2e8f0); text-align:left; color:var(--slate, #64748b); font-size:12px; text-transform:uppercase; letter-spacing:0.05em;">
        <th style="padding:10px 8px;">Image</th>
        <th style="padding:10px 8px;">SKU</th>
        <th style="padding:10px 8px;">Name</th>
        <th style="padding:10px 8px;">Category</th>
        <th style="padding:10px 8px;">Price</th>
        <th style="padding:10px 8px;">Stock</th>
        <th style="padding:10px 8px;">Update Image</th>
        <th style="padding:10px 8px; text-align:right;">Actions</th>
      </tr>
      <?php foreach ($rows as $r): $f = 'f' . $r['id']; ?>
      <tr data-s="<?=e(strtolower($r['sku'] . ' ' . $r['name']))?>" style="border-bottom:1px solid #f1f5f9;">
        <td style="padding:12px 8px;"><?php if ($r['image']): ?><img class="thumb" src="<?=e($r['image'])?>" alt=""><?php else: ?><div class="thumb"><?=e(strtoupper(substr($r['name'], 0, 1)))?></div><?php endif; ?></td>
        <td style="padding:12px 8px; font-weight:600; color:var(--dark);"><?=e($r['sku'])?></td>
        <td style="padding:12px 8px; font-weight:500; color:var(--dark);"><?=e($r['name'])?><?=$r['active'] ? '' : ' <span class="badge off">Hidden</span>'?></td>
        <td style="padding:12px 8px;"><select form="<?=$f?>" name="category" aria-label="Category"><?=cat_options($r['category'] ?? '')?></select></td>
        <td style="padding:12px 8px;"><input form="<?=$f?>" name="price" type="number" step="0.01" min="0" value="<?=e($r['price'])?>" aria-label="Price"></td>
        <td style="padding:12px 8px;"><input form="<?=$f?>" name="stock" type="number" min="0" value="<?=e($r['stock'])?>" aria-label="Stock">
            <?=$r['stock'] <= 10 ? '<span class="badge low">Low</span>' : ''?></td>
        <td style="padding:12px 8px;"><input form="<?=$f?>" type="file" name="image" accept="image/jpeg,image/png,image/webp" aria-label="Replace image"></td>
        <td style="padding:12px 8px; text-align:right; white-space:nowrap;">
          <form id="<?=$f?>" method="post" enctype="multipart/form-data" style="display:inline">
            <?=csrf_field()?><input type="hidden" name="id" value="<?=$r['id']?>"><input type="hidden" name="back" value="<?=e($filter)?>">
            <button name="act" value="update" class="btn sm" style="padding:6px 12px; background:var(--primary); color:#fff; border:0; border-radius:6px; font-weight:600; font-size:12px; cursor:pointer; margin-right:4px;">Update</button>
            <button name="act" value="toggle" class="btn sm sec" formnovalidate style="padding:6px 12px; background:#f1f5f9; color:var(--dark); border:1px solid var(--border); border-radius:6px; font-weight:600; font-size:12px; cursor:pointer;"><?=$r['active'] ? 'Hide' : 'Show'?></button>
          </form>
        </td>
      </tr>
      <?php endforeach; ?>
      <?php if (!$rows) echo '<tr><td colspan="8" style="text-align:center; padding:30px; color:var(--slate);">No products found in this category.</td></tr>'; ?>
    </table>
  </div>
</div>

<script>
const rows=[...document.querySelectorAll('#tbl tr[data-s]')];
document.getElementById('q').oninput=e=>{const q=e.target.value.toLowerCase().trim();rows.forEach(r=>r.style.display=!q||r.dataset.s.includes(q)?'':'none')};
</script>
<?php include 'includes/footer.php'; ?>