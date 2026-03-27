<?php
require_once 'config.php';
requireLogin();

$user = getCurrentUser();
$db = getDB();

// Fetch summary stats
$stats = [];

$r = $db->query("SELECT COUNT(*) as total FROM items WHERE user_id = {$user['id']}");
$stats['total'] = $r->fetch_assoc()['total'];

$r = $db->query("SELECT COUNT(*) as cnt FROM items WHERE user_id = {$user['id']} AND status = 'in_stock'");
$stats['in_stock'] = $r->fetch_assoc()['cnt'];

$r = $db->query("SELECT COUNT(*) as cnt FROM items WHERE user_id = {$user['id']} AND status = 'low_stock'");
$stats['low_stock'] = $r->fetch_assoc()['cnt'];

$r = $db->query("SELECT COUNT(*) as cnt FROM items WHERE user_id = {$user['id']} AND status = 'out_of_stock'");
$stats['out_of_stock'] = $r->fetch_assoc()['cnt'];

$r = $db->query("SELECT SUM(quantity * price) as total_value FROM items WHERE user_id = {$user['id']}");
$stats['total_value'] = $r->fetch_assoc()['total_value'] ?? 0;

// Fetch items with search/filter
$search = clean($_GET['search'] ?? '');
$filter_category = clean($_GET['category'] ?? '');
$filter_status = clean($_GET['status'] ?? '');

$where = "WHERE i.user_id = {$user['id']}";
if ($search) $where .= " AND (i.name LIKE '%$search%' OR i.description LIKE '%$search%')";
if ($filter_category) $where .= " AND i.category = '$filter_category'";
if ($filter_status) $where .= " AND i.status = '$filter_status'";

$items = $db->query("SELECT * FROM items i $where ORDER BY i.created_at DESC");

// Fetch categories for filter
$cat_result = $db->query("SELECT DISTINCT category FROM items WHERE user_id = {$user['id']} ORDER BY category");

$flash = getFlash();
$db->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= APP_NAME ?> — Dashboard</title>
<link href="https://fonts.googleapis.com/css2?family=Space+Mono:wght@400;700&family=Syne:wght@400;600;800&display=swap" rel="stylesheet">
<style>
  *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

  :root {
    --bg: #0d0f14;
    --surface: #161a24;
    --surface2: #1e2436;
    --border: #2a3050;
    --accent: #4f8aff;
    --accent2: #7c5cfc;
    --green: #2dd98f;
    --red: #ff4f6a;
    --yellow: #ffc85c;
    --text: #e8ecf8;
    --muted: #6b7699;
    --font-display: 'Syne', sans-serif;
    --font-mono: 'Space Mono', monospace;
  }

  body {
    background: var(--bg);
    color: var(--text);
    font-family: var(--font-display);
    min-height: 100vh;
  }

  /* Sidebar */
  .sidebar {
    position: fixed;
    left: 0; top: 0; bottom: 0;
    width: 240px;
    background: var(--surface);
    border-right: 1px solid var(--border);
    display: flex;
    flex-direction: column;
    padding: 24px 0;
    z-index: 100;
  }

  .sidebar-brand {
    padding: 0 24px 24px;
    border-bottom: 1px solid var(--border);
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    gap: 10px;
  }

  .logo-icon {
    width: 38px; height: 38px;
    background: linear-gradient(135deg, var(--accent), var(--accent2));
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 18px;
    flex-shrink: 0;
  }

  .sidebar-brand span {
    font-size: 18px;
    font-weight: 800;
    background: linear-gradient(135deg, var(--accent), var(--accent2));
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
  }

  .sidebar-nav {
    flex: 1;
    padding: 0 12px;
  }

  .nav-label {
    font-family: var(--font-mono);
    font-size: 10px;
    color: var(--muted);
    letter-spacing: 2px;
    text-transform: uppercase;
    padding: 0 12px;
    margin-bottom: 8px;
    margin-top: 16px;
  }

  .nav-item {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 10px 12px;
    border-radius: 10px;
    text-decoration: none;
    color: var(--muted);
    font-size: 14px;
    font-weight: 600;
    transition: all 0.2s;
    margin-bottom: 2px;
  }

  .nav-item:hover, .nav-item.active {
    background: var(--surface2);
    color: var(--text);
  }

  .nav-item.active { color: var(--accent); }

  .nav-icon { font-size: 17px; width: 22px; text-align: center; }

  .sidebar-footer {
    padding: 16px 24px;
    border-top: 1px solid var(--border);
  }

  .user-info {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 12px;
  }

  .avatar {
    width: 36px; height: 36px;
    background: linear-gradient(135deg, var(--accent2), var(--accent));
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 14px;
    font-weight: 800;
    color: white;
  }

  .user-details { flex: 1; min-width: 0; }
  .user-name { font-size: 13px; font-weight: 700; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
  .user-email { font-size: 11px; color: var(--muted); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; font-family: var(--font-mono); }

  .logout-btn {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 8px 12px;
    background: rgba(255,79,106,0.08);
    border: 1px solid rgba(255,79,106,0.2);
    border-radius: 8px;
    color: var(--red);
    font-size: 13px;
    font-weight: 600;
    text-decoration: none;
    font-family: var(--font-display);
    cursor: pointer;
    width: 100%;
    transition: all 0.2s;
  }
  .logout-btn:hover { background: rgba(255,79,106,0.15); }

  /* Main content */
  .main {
    margin-left: 240px;
    min-height: 100vh;
    padding: 32px;
  }

  .page-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 28px;
  }

  .page-title { font-size: 26px; font-weight: 800; }
  .page-subtitle { font-size: 14px; color: var(--muted); margin-top: 3px; font-family: var(--font-mono); }

  .btn-add {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 11px 22px;
    background: linear-gradient(135deg, var(--accent), var(--accent2));
    border: none;
    border-radius: 10px;
    color: white;
    font-family: var(--font-display);
    font-size: 14px;
    font-weight: 700;
    text-decoration: none;
    cursor: pointer;
    transition: all 0.2s;
  }
  .btn-add:hover { transform: translateY(-1px); box-shadow: 0 8px 24px rgba(79,138,255,0.3); }

  /* Stats grid */
  .stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 16px;
    margin-bottom: 28px;
  }

  .stat-card {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: 16px;
    padding: 20px;
    transition: transform 0.2s;
  }
  .stat-card:hover { transform: translateY(-2px); }

  .stat-label {
    font-family: var(--font-mono);
    font-size: 11px;
    color: var(--muted);
    letter-spacing: 1px;
    text-transform: uppercase;
    margin-bottom: 10px;
  }

  .stat-value { font-size: 28px; font-weight: 800; }
  .stat-value.green { color: var(--green); }
  .stat-value.yellow { color: var(--yellow); }
  .stat-value.red { color: var(--red); }
  .stat-value.blue { color: var(--accent); }

  .stat-sub { font-size: 12px; color: var(--muted); margin-top: 4px; font-family: var(--font-mono); }

  /* Filters */
  .filters-bar {
    display: flex;
    gap: 12px;
    margin-bottom: 20px;
    flex-wrap: wrap;
  }

  .search-wrap { position: relative; flex: 1; min-width: 200px; }
  .search-icon { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: var(--muted); font-size: 15px; }

  input[type="text"], select {
    width: 100%;
    padding: 10px 14px 10px 36px;
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: 10px;
    color: var(--text);
    font-family: var(--font-display);
    font-size: 14px;
    outline: none;
    transition: border-color 0.2s;
  }

  select { padding-left: 14px; }

  input:focus, select:focus { border-color: var(--accent); }

  .filter-select { min-width: 140px; }

  .btn-filter {
    padding: 10px 18px;
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: 10px;
    color: var(--text);
    font-family: var(--font-display);
    font-size: 14px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.2s;
  }
  .btn-filter:hover { border-color: var(--accent); color: var(--accent); }

  /* Table */
  .table-wrap {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: 16px;
    overflow: hidden;
  }

  .table-head {
    padding: 16px 20px;
    border-bottom: 1px solid var(--border);
    display: flex;
    align-items: center;
    justify-content: space-between;
  }

  .table-title { font-weight: 700; font-size: 15px; }
  .table-count { font-family: var(--font-mono); font-size: 12px; color: var(--muted); }

  table { width: 100%; border-collapse: collapse; }
  th {
    padding: 12px 16px;
    text-align: left;
    font-family: var(--font-mono);
    font-size: 11px;
    color: var(--muted);
    letter-spacing: 1px;
    text-transform: uppercase;
    background: rgba(0,0,0,0.2);
    border-bottom: 1px solid var(--border);
  }

  td {
    padding: 14px 16px;
    border-bottom: 1px solid rgba(42,48,80,0.5);
    font-size: 14px;
    vertical-align: middle;
  }

  tr:last-child td { border-bottom: none; }
  tr:hover td { background: rgba(79,138,255,0.03); }

  .item-name { font-weight: 700; color: var(--text); }
  .item-desc { font-size: 12px; color: var(--muted); margin-top: 2px; }

  .badge {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 4px 10px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
    font-family: var(--font-mono);
  }
  .badge-in_stock { background: rgba(45,217,143,0.1); color: var(--green); border: 1px solid rgba(45,217,143,0.25); }
  .badge-low_stock { background: rgba(255,200,92,0.1); color: var(--yellow); border: 1px solid rgba(255,200,92,0.25); }
  .badge-out_of_stock { background: rgba(255,79,106,0.1); color: var(--red); border: 1px solid rgba(255,79,106,0.25); }

  .category-tag {
    background: var(--surface2);
    border: 1px solid var(--border);
    border-radius: 6px;
    padding: 3px 8px;
    font-size: 12px;
    color: var(--muted);
  }

  .price { font-family: var(--font-mono); font-weight: 700; color: var(--accent); }
  .qty { font-family: var(--font-mono); font-weight: 700; }

  .actions { display: flex; gap: 6px; }

  .btn-edit, .btn-delete {
    padding: 6px 12px;
    border-radius: 7px;
    font-size: 12px;
    font-weight: 600;
    font-family: var(--font-display);
    text-decoration: none;
    cursor: pointer;
    border: none;
    transition: all 0.15s;
  }
  .btn-edit { background: rgba(79,138,255,0.1); color: var(--accent); border: 1px solid rgba(79,138,255,0.2); }
  .btn-edit:hover { background: rgba(79,138,255,0.2); }
  .btn-delete { background: rgba(255,79,106,0.1); color: var(--red); border: 1px solid rgba(255,79,106,0.2); }
  .btn-delete:hover { background: rgba(255,79,106,0.2); }

  .empty-state {
    text-align: center;
    padding: 60px 20px;
    color: var(--muted);
  }
  .empty-icon { font-size: 48px; margin-bottom: 12px; }
  .empty-text { font-size: 16px; font-weight: 600; margin-bottom: 6px; }
  .empty-sub { font-size: 13px; font-family: var(--font-mono); }

  /* Flash message */
  .flash {
    padding: 13px 18px;
    border-radius: 12px;
    font-size: 14px;
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    gap: 10px;
    animation: fadeIn 0.3s ease;
  }
  @keyframes fadeIn { from { opacity: 0; transform: translateY(-8px); } to { opacity: 1; transform: translateY(0); } }

  .flash-success { background: rgba(45,217,143,0.1); border: 1px solid rgba(45,217,143,0.3); color: var(--green); }
  .flash-error   { background: rgba(255,79,106,0.1); border: 1px solid rgba(255,79,106,0.3); color: var(--red); }
</style>
</head>
<body>

<!-- Sidebar -->
<aside class="sidebar">
  <div class="sidebar-brand">
    <div class="logo-icon">📦</div>
    <span><?= APP_NAME ?></span>
  </div>
  <nav class="sidebar-nav">
    <div class="nav-label">Main</div>
    <a href="dashboard.php" class="nav-item active">
      <span class="nav-icon">🗂</span> Dashboard
    </a>
    <a href="items.php?action=add" class="nav-item">
      <span class="nav-icon">➕</span> Add Item
    </a>
    <div class="nav-label">Reports</div>
    <a href="dashboard.php?status=low_stock" class="nav-item">
      <span class="nav-icon">⚠️</span> Low Stock
    </a>
    <a href="dashboard.php?status=out_of_stock" class="nav-item">
      <span class="nav-icon">🚫</span> Out of Stock
    </a>
  </nav>
  <div class="sidebar-footer">
    <div class="user-info">
      <div class="avatar"><?= strtoupper(substr($user['username'], 0, 1)) ?></div>
      <div class="user-details">
        <div class="user-name"><?= htmlspecialchars($user['username']) ?></div>
        <div class="user-email"><?= htmlspecialchars($user['email']) ?></div>
      </div>
    </div>
    <a href="logout.php" class="logout-btn">⏻ &nbsp;Sign Out</a>
  </div>
</aside>

<!-- Main Content -->
<main class="main">
  <div class="page-header">
    <div>
      <div class="page-title">Inventory Dashboard</div>
      <div class="page-subtitle">// Managing <?= $stats['total'] ?> items total</div>
    </div>
    <a href="items.php?action=add" class="btn-add">+ Add New Item</a>
  </div>

  <?php if ($flash): ?>
    <div class="flash flash-<?= $flash['type'] ?>">
      <?= $flash['type'] === 'success' ? '✓' : '⚠' ?>
      <?= htmlspecialchars($flash['message']) ?>
    </div>
  <?php endif; ?>

  <!-- Stats -->
  <div class="stats-grid">
    <div class="stat-card">
      <div class="stat-label">Total Items</div>
      <div class="stat-value blue"><?= $stats['total'] ?></div>
      <div class="stat-sub">in inventory</div>
    </div>
    <div class="stat-card">
      <div class="stat-label">In Stock</div>
      <div class="stat-value green"><?= $stats['in_stock'] ?></div>
      <div class="stat-sub">items available</div>
    </div>
    <div class="stat-card">
      <div class="stat-label">Low Stock</div>
      <div class="stat-value yellow"><?= $stats['low_stock'] ?></div>
      <div class="stat-sub">need restock</div>
    </div>
    <div class="stat-card">
      <div class="stat-label">Out of Stock</div>
      <div class="stat-value red"><?= $stats['out_of_stock'] ?></div>
      <div class="stat-sub">unavailable</div>
    </div>
    <div class="stat-card">
      <div class="stat-label">Total Value</div>
      <div class="stat-value" style="font-size:22px;">₱<?= number_format($stats['total_value'], 2) ?></div>
      <div class="stat-sub">inventory worth</div>
    </div>
  </div>

  <!-- Filters -->
  <form method="GET" action="dashboard.php">
    <div class="filters-bar">
      <div class="search-wrap">
        <span class="search-icon">🔍</span>
        <input type="text" name="search" placeholder="Search items..." value="<?= htmlspecialchars($search) ?>">
      </div>
      <select name="category" class="filter-select" style="width:auto;">
        <option value="">All Categories</option>
        <?php while ($cat = $cat_result->fetch_assoc()): ?>
          <option value="<?= htmlspecialchars($cat['category']) ?>" <?= $filter_category === $cat['category'] ? 'selected' : '' ?>>
            <?= htmlspecialchars($cat['category']) ?>
          </option>
        <?php endwhile; ?>
      </select>
      <select name="status" class="filter-select" style="width:auto;">
        <option value="">All Status</option>
        <option value="in_stock" <?= $filter_status === 'in_stock' ? 'selected' : '' ?>>In Stock</option>
        <option value="low_stock" <?= $filter_status === 'low_stock' ? 'selected' : '' ?>>Low Stock</option>
        <option value="out_of_stock" <?= $filter_status === 'out_of_stock' ? 'selected' : '' ?>>Out of Stock</option>
      </select>
      <button type="submit" class="btn-filter">Filter</button>
      <?php if ($search || $filter_category || $filter_status): ?>
        <a href="dashboard.php" class="btn-filter" style="text-decoration:none;">✕ Clear</a>
      <?php endif; ?>
    </div>
  </form>

  <!-- Table -->
  <div class="table-wrap">
    <div class="table-head">
      <span class="table-title">Inventory Items</span>
      <span class="table-count"><?= $items->num_rows ?> record(s) found</span>
    </div>

    <?php if ($items->num_rows > 0): ?>
    <table>
      <thead>
        <tr>
          <th>#</th>
          <th>Item</th>
          <th>Category</th>
          <th>Qty</th>
          <th>Price</th>
          <th>Status</th>
          <th>Added</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php $i = 1; while ($item = $items->fetch_assoc()): ?>
        <tr>
          <td style="color:var(--muted);font-family:var(--font-mono);font-size:12px;"><?= $i++ ?></td>
          <td>
            <div class="item-name"><?= htmlspecialchars($item['name']) ?></div>
            <?php if ($item['description']): ?>
              <div class="item-desc"><?= htmlspecialchars(substr($item['description'], 0, 50)) ?><?= strlen($item['description']) > 50 ? '…' : '' ?></div>
            <?php endif; ?>
          </td>
          <td><span class="category-tag"><?= htmlspecialchars($item['category']) ?></span></td>
          <td class="qty"><?= $item['quantity'] ?></td>
          <td class="price">₱<?= number_format($item['price'], 2) ?></td>
          <td>
            <?php
              $statusLabels = [
                'in_stock' => '● In Stock',
                'low_stock' => '◐ Low Stock',
                'out_of_stock' => '○ Out of Stock'
              ];
            ?>
            <span class="badge badge-<?= $item['status'] ?>"><?= $statusLabels[$item['status']] ?></span>
          </td>
          <td style="color:var(--muted);font-size:12px;font-family:var(--font-mono);">
            <?= date('M d, Y', strtotime($item['created_at'])) ?>
          </td>
          <td>
            <div class="actions">
              <a href="items.php?action=edit&id=<?= $item['id'] ?>" class="btn-edit">Edit</a>
              <a href="items.php?action=delete&id=<?= $item['id'] ?>" class="btn-delete"
                 onclick="return confirm('Delete \'<?= htmlspecialchars(addslashes($item['name'])) ?>\'? This cannot be undone.')">
                Del
              </a>
            </div>
          </td>
        </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
    <?php else: ?>
    <div class="empty-state">
      <div class="empty-icon">📭</div>
      <div class="empty-text">No items found</div>
      <div class="empty-sub">
        <?= ($search || $filter_category || $filter_status) ? 'Try adjusting your filters.' : 'Add your first item to get started.' ?>
      </div>
    </div>
    <?php endif; ?>
  </div>
</main>

</body>
</html>
