<?php
require_once '../includes/auth.php';
require_once '../includes/helpers.php';

// 1. Protection Guardrail: managers and admins, checked on the server
require_manager();

$currentUser = current_user();

// 2. Fetch Live Dashboard Metrics from Database
// Total Products
$resProducts = $conn->query("SELECT COUNT(*) AS total FROM products");
$totalProducts = $resProducts ? $resProducts->fetch_assoc()['total'] : 0;

// Low Stock Items (anything at or below its reorder level)
$resLowStock = $conn->query("SELECT COUNT(*) AS total FROM products WHERE stock <= reorder_level");
$lowStockCount = $resLowStock ? $resLowStock->fetch_assoc()['total'] : 0;

// Inventory value - one of the four headline figures in the proposal
$resValue = $conn->query("SELECT COALESCE(SUM(stock * price), 0) AS total FROM products");
$stockValue = $resValue ? $resValue->fetch_assoc()['total'] : 0;

// Open restock orders waiting on a supplier
$resRestock = $conn->query("SELECT COUNT(*) AS total FROM restock_orders WHERE status IN ('Pending','Ordered')");
$openRestocks = $resRestock ? $resRestock->fetch_assoc()['total'] : 0;

// Total Suppliers
$resSuppliers = $conn->query("SELECT COUNT(*) AS total FROM suppliers");
$totalSuppliers = $resSuppliers ? $resSuppliers->fetch_assoc()['total'] : 0;

// Unread notifications for the bell badge
$resUnread = $conn->query("SELECT COUNT(*) AS total FROM notifications WHERE is_read = 0");
$unreadCount = $resUnread ? $resUnread->fetch_assoc()['total'] : 0;

// Recent system activity for the activity panel
$activities = [];
$resActivity = $conn->query(
    "SELECT a.action, a.details, a.created_at, u.name AS user_name
     FROM activity_log a
     LEFT JOIN users u ON u.id = a.user_id
     ORDER BY a.id DESC
     LIMIT 5"
);
while ($row = $resActivity->fetch_assoc()) {
    $activities[] = $row;
}

// 3. Handle Add Product POST Request from Modal
$message = "";
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['add_product'])) {
    $product_name = trim($_POST['product_name'] ?? '');
    $product_qty  = intval($_POST['product_qty'] ?? 0);

    if (!empty($product_name)) {
        // The product code is generated so it is always unique.
        $code     = next_code('products', 'P');
        $category = '';
        $supplier = '';
        $price    = 0;
        $reorder  = 10;

        $stmt = $conn->prepare(
            "INSERT INTO products (code, name, category, supplier, stock, reorder_level, price)
             VALUES (?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->bind_param("ssssiid", $code, $product_name, $category, $supplier, $product_qty, $reorder, $price);

        if ($stmt->execute()) {
            $stmt->close();
            log_activity('Product added', "$code - $product_name");
            header("Location: admin-dashboard.php?status=success");
            exit();
        } else {
            $message = "Failed to add product.";
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>StockSync - Admin Dashboard</title>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@2.44.0/tabler-icons.min.css">

<style>
:root{
    --gold:#F5A623;
    --gold-dark:#E0940F;
    --gold-light:#FDF1DA;
    --bg:#F0F1F3;
    --card:#FFFFFF;
    --border:#EAECEF;
    --text-primary:#1A1D23;
    --text-secondary:#6B7280;
    --text-muted:#9CA3AF;
    --green:#16A34A;
    --red:#DC2626;
    --radius:14px;
}

*{box-sizing:border-box; margin:0; padding:0;}

body{
    font-family:-apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
    background:#f5f5f5;
    color:var(--text-primary);
}

/* Sidebar */
.sidebar{
    width:260px;
    height:100vh;
    background:#fff;
    border-right:1px solid #e5e5e5;
    position:fixed;
    top:0;
    left:0;
    padding:20px;
    transform:translateX(-100%);
    transition:transform .25s ease;
    z-index:1100;
    overflow-y:auto;
}

.sidebar.open{ transform:translateX(0); }

.sidebar-close{
    display:none;
    width:32px; height:32px;
    border-radius:8px;
    border:1px solid var(--border);
    background:#fff;
    align-items:center;
    justify-content:center;
    cursor:pointer;
    font-size:16px;
    color:var(--text-secondary);
    position:absolute;
    top:20px;
    right:20px;
}

.sidebar-close:hover{ background:var(--gold-light); color:var(--gold-dark); }

.sidebar-overlay{
    display:none;
    position:fixed;
    inset:0;
    background:rgba(26,29,35,0.35);
    z-index:1050;
}

.sidebar-overlay.show{ display:block; }

.logo{
    font-size:28px;
    font-weight:700;
    color:#e6a11b;
    margin-bottom:30px;
}

.logo span{ color:#111827; }

.sidebar ul{ list-style:none; }
.sidebar ul li{ margin-bottom:6px; }

.sidebar ul li a{
    display:flex;
    align-items:center;
    gap:12px;
    text-decoration:none;
    color:#64748b;
    padding:12px 15px;
    border-radius:12px;
    transition:.3s;
    font-weight: 500;
}

.sidebar ul li a:hover,
.sidebar ul li.active a{
    background:#f3e8c8;
    color:#e6a11b;
}

/* Main */
.main{ width:100%; padding:30px; }

.navbar{
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-bottom:25px;
}

.navbar-left{ display:flex; align-items:center; gap:16px; }

.menu-btn{
    width:44px; height:44px;
    border-radius:10px;
    border:1px solid var(--border);
    background:#fff;
    display:flex;
    align-items:center;
    justify-content:center;
    cursor:pointer;
    font-size:18px;
    color:var(--text-primary);
}

.menu-btn:hover{ background:var(--gold-light); color:var(--gold-dark); }

.navbar h1{ color:#111827; font-size:22px; }
.navbar-right{ display:flex; align-items:center; gap:14px; }

/* Notifications */
.notif-wrap{ position:relative; }

.notif-btn{
    width:44px; height:44px;
    border-radius:50%;
    border:1px solid var(--border);
    background:#fff;
    display:flex;
    align-items:center;
    justify-content:center;
    cursor:pointer;
    color:var(--gold-dark);
    font-size:18px;
    position:relative;
}

.notif-btn:hover{ background:var(--gold-light); }

.notif-badge{
    position:absolute;
    top:-4px; right:-4px;
    background:var(--gold);
    color:#1A1D23;
    font-size:11px;
    font-weight:800;
    width:18px; height:18px;
    border-radius:50%;
    display:flex;
    align-items:center;
    justify-content:center;
    border:2px solid #fff;
}

.notif-dropdown{
    display:none;
    position:absolute;
    top:52px; right:0;
    width:280px;
    background:#fff;
    border:1px solid var(--border);
    border-radius:12px;
    box-shadow:0 12px 30px rgba(0,0,0,0.12);
    padding:10px;
    z-index:1200;
}

.notif-dropdown.show{ display:block; }
.notif-dropdown-head{ font-size:13px; font-weight:700; padding:8px 10px; color:var(--text-secondary); }
.notif-item{ display:flex; gap:10px; padding:10px; border-radius:8px; font-size:13px; }
.notif-item:hover{ background:var(--bg); }
.notif-item i{ color:var(--gold-dark); margin-top:2px; }

/* Profile */
.profile-wrap{ position:relative; }
.profile{ display:flex; align-items:center; gap:10px; cursor:pointer; padding:4px 8px 4px 4px; border-radius:30px; }
.profile:hover{ background:var(--bg); }

.profile-avatar{
    width:38px; height:38px;
    border-radius:50%;
    background:var(--gold);
    color:#fff;
    display:flex; align-items:center; justify-content:center;
    font-size:17px;
    overflow:hidden;
}

.profile-avatar img{ width:100%; height:100%; object-fit:cover; }

.profile span{ font-weight:700; font-size:15px; }

.profile-dropdown{
    display:none;
    position:absolute;
    top:52px; right:0;
    width:180px;
    background:#fff;
    border:1px solid var(--border);
    border-radius:12px;
    box-shadow:0 12px 30px rgba(0,0,0,0.12);
    padding:8px;
    z-index:1200;
}

.profile-dropdown.show{ display:block; }
.profile-dropdown a{ display:flex; align-items:center; gap:10px; padding:10px; border-radius:8px; text-decoration:none; color:var(--text-primary); font-size:14px; }
.profile-dropdown a:hover{ background:var(--bg); }

/* Hero */
.hero{
    position:relative;
    background:linear-gradient(115deg, #FDECC5 0%, #FCEFD6 45%, #FFFBF3 100%);
    border-radius:16px;
    padding:36px 40px;
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:24px;
    margin-bottom:20px;
    overflow:hidden;
}

.hero-text h2{ font-size:26px; font-weight:800; margin-bottom:8px; }
.hero-text p{ font-size:14px; color:var(--text-secondary); margin-bottom:20px; }

.btn-primary{
    background:var(--gold);
    color:#1A1D23;
    border:none;
    padding:12px 20px;
    border-radius:9px;
    font-size:14px;
    font-weight:700;
    display:inline-flex;
    align-items:center;
    gap:8px;
    cursor:pointer;
}

.btn-primary:hover{ background:var(--gold-dark); color:#fff; }
.hero-art{ flex-shrink:0; }

/* Stat cards */
.stats{ display:grid; grid-template-columns:repeat(4, 1fr); gap:16px; margin-bottom:16px; }

.stat-card{
    background:var(--card);
    border:1px solid var(--border);
    border-radius:var(--radius);
    padding:18px;
    display:flex;
    align-items:center;
    gap:14px;
}

.stat-icon{
    width:48px; height:48px;
    border-radius:12px;
    background:var(--gold-light);
    color:var(--gold-dark);
    display:flex;
    align-items:center;
    justify-content:center;
    font-size:21px;
    flex-shrink:0;
}

.stat-label{ font-size:13px; color:var(--text-secondary); margin-bottom:2px; }
.stat-value{ font-size:21px; font-weight:800; }
.stat-trend{ font-size:12px; font-weight:600; color:var(--green); margin-top:2px; }

/* Bottom Grid */
.bottom{ display:grid; grid-template-columns:1.5fr 1fr; gap:16px; margin-bottom:16px; }

.panel{
    background:var(--card);
    border:1px solid var(--border);
    border-radius:var(--radius);
    padding:22px 24px;
}

.panel-head{ display:flex; align-items:center; justify-content:space-between; margin-bottom:18px; }
.panel-head h3{ font-size:15px; font-weight:700; }

select.range{
    font-size:13px; font-weight:600;
    border:1px solid var(--border);
    border-radius:8px;
    padding:7px 12px;
    color:var(--text-primary);
    background:#fff;
}

/* Activities */
.activity-item{ display:flex; align-items:center; gap:12px; padding:11px 0; border-bottom:1px solid var(--border); }
.activity-item:last-child{ border-bottom:none; }

.activity-icon{
    width:32px; height:32px;
    border-radius:8px;
    background:var(--gold-light);
    color:var(--gold-dark);
    display:flex;
    align-items:center;
    justify-content:center;
    font-size:15px;
    flex-shrink:0;
}

.activity-text{ flex:1; font-size:13px; }
.activity-time{ font-size:12px; color:var(--text-muted); white-space:nowrap; }
.view-all{ display:inline-flex; align-items:center; gap:6px; margin-top:14px; font-size:13px; font-weight:700; color:var(--gold-dark); text-decoration:none; }

/* Reports Grid */
.reports-grid{ display:grid; grid-template-columns:repeat(3, 1fr); gap:12px; }
.report-card{
    border:1px solid var(--border);
    border-radius:10px;
    padding:14px;
    display:flex;
    align-items:center;
    justify-content:space-between;
    transition:.2s;
    text-decoration:none;
    color:var(--text-primary);
}
.report-card:hover{ border-color:var(--gold); background:var(--gold-light); }
.report-info h4{ font-size:14px; font-weight:700; }
.report-info p{ font-size:12px; color:var(--text-secondary); }

/* Responsive */
@media(max-width:1100px){
    .stats{ grid-template-columns:repeat(2, 1fr); }
    .bottom{ grid-template-columns:1fr; }
    .reports-grid{ grid-template-columns:1fr; }
}

@media(max-width:600px){
    .profile span{ display:none; }
    .navbar h1{ font-size:18px; }
}

/* Modal */
.modal-overlay{
    display:none;
    position:fixed;
    inset:0;
    background:rgba(26,29,35,0.5);
    align-items:center;
    justify-content:center;
    z-index:1300;
    padding:20px;
}

.modal-overlay.open{ display:flex; }

.modal-box{
    background:var(--card);
    width:100%;
    max-width:420px;
    border-radius:16px;
    padding:28px 28px 24px;
    box-shadow:0 20px 60px rgba(0,0,0,0.25);
    animation:modalIn .18s ease-out;
}

@keyframes modalIn{
    from{ opacity:0; transform:translateY(-10px) scale(0.98); }
    to{ opacity:1; transform:translateY(0) scale(1); }
}

.modal-head{ display:flex; align-items:center; justify-content:space-between; margin-bottom:22px; }
.modal-head h3{ font-size:18px; font-weight:800; }

.modal-close{
    width:32px; height:32px;
    border-radius:8px;
    border:1px solid var(--border);
    background:#fff;
    display:flex;
    align-items:center;
    justify-content:center;
    cursor:pointer;
    font-size:16px;
    color:var(--text-secondary);
}

.modal-close:hover{ background:var(--gold-light); color:var(--gold-dark); }
.form-group{ margin-bottom:16px; }
.form-group label{ display:block; font-size:13px; font-weight:700; margin-bottom:6px; color:var(--text-primary); }
.form-group input{
    width:100%; padding:11px 13px;
    border-radius:9px; border:1px solid var(--border);
    font-size:14px; font-family:inherit; color:var(--text-primary); background:#fff;
}
.form-group input:focus{ outline:none; border-color:var(--gold); box-shadow:0 0 0 3px rgba(245,166,35,0.15); }
.modal-actions{ display:flex; gap:10px; margin-top:22px; }
.btn-secondary{
    flex:1; background:#fff; color:var(--text-primary);
    border:1px solid var(--border); padding:12px 20px;
    border-radius:9px; font-size:14px; font-weight:700; cursor:pointer;
}
.btn-secondary:hover{ background:var(--bg); }
.modal-actions .btn-primary{ flex:1; justify-content:center; }
</style>
</head>
<body>
<?php $activePage = 'admin-dashboard'; include '../includes/admin-sidebar.php'; ?>


<!-- Sidebar -->

<div class="sidebar-overlay" id="sidebarOverlay"></div>

<!-- Main Content -->
<div class="main">

  <div class="navbar">
    
    

      <div class="profile-wrap">
        <div class="profile" id="profileBtn">
          <div class="profile-avatar">
            <?php if(!empty($currentUser['profile_pic'])): ?>
                <img src="<?php echo e($currentUser['profile_pic']); ?>" alt="Profile">
            <?php else: ?>
                <i class="fas fa-user"></i>
            <?php endif; ?>
          </div>
          <span><?php echo e($currentUser['name']); ?></span>
          <i class="fas fa-chevron-down" style="font-size:12px; color:var(--text-secondary);"></i>
        </div>
        <div class="profile-dropdown" id="profileDropdown">
          <a href="settings.php"><i class="fas fa-user-cog"></i> Account settings</a>
          <a href="admin-logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
      </div>
    </div>
  </div>

  <!-- Hero -->
  <div class="hero">
    <div class="hero-text">
      <h2>Welcome back, <?php echo e($currentUser['name']); ?>! 👋</h2>
      <p>Here is the state of your inventory today.</p>
      <a href="product.php" class="btn-primary" style="text-decoration:none;">
        <i class="ti ti-plus"></i> Add New Product
      </a>
      <a href="audit.php" class="btn-primary" style="text-decoration:none; background:#fff; color:#1A1D23; border:1px solid var(--border); margin-left:8px;">
        <i class="ti ti-clipboard-check"></i> Start Stock Audit
      </a>
    </div>
    <div class="hero-art">
      <svg width="380" height="240" viewBox="0 0 380 240" xmlns="http://www.w3.org/2000/svg">
        <rect x="10" y="120" width="90" height="90" rx="4" fill="#F0B94D" stroke="#C97F0B" stroke-width="2"/>
        <rect x="35" y="70" width="80" height="60" rx="4" fill="#FBBF24" stroke="#C97F0B" stroke-width="2"/>
        <rect x="130" y="45" width="80" height="150" rx="10" fill="#fff" stroke="#1A1D23" stroke-width="4"/>
        <rect x="152" y="35" width="36" height="16" rx="5" fill="#1A1D23"/>
        <g stroke="#1A1D23" stroke-width="2.5" stroke-linecap="round">
          <path d="M144 75 l6 6 l11 -12"/>
          <path d="M144 100 l6 6 l11 -12"/>
          <path d="M144 125 l6 6 l11 -12"/>
        </g>
        <g fill="#E5E7EB">
          <rect x="168" y="72" width="30" height="7" rx="3"/>
          <rect x="168" y="97" width="30" height="7" rx="3"/>
          <rect x="168" y="122" width="30" height="7" rx="3"/>
        </g>
      </svg>
    </div>
  </div>

  <!-- Dynamic Stats from Database -->
  <div class="stats">
    <div class="stat-card">
      <div class="stat-icon"><i class="ti ti-box"></i></div>
      <div>
        <div class="stat-label">Total Products</div>
        <div class="stat-value"><?php echo number_format($totalProducts); ?></div>
        <div class="stat-trend">Live count</div>
      </div>
    </div>
    <div class="stat-card">
      <div class="stat-icon"><i class="ti ti-shopping-cart"></i></div>
      <div>
        <div class="stat-label">Low Stock Items</div>
        <div class="stat-value"><?php echo number_format($lowStockCount); ?></div>
        <div class="stat-trend" style="color:var(--red);">Requires attention</div>
      </div>
    </div>
    <div class="stat-card">
      <div class="stat-icon"><i class="ti ti-coin"></i></div>
      <div>
        <div class="stat-label">Inventory Value</div>
        <div class="stat-value">Rs <?php echo number_format($stockValue); ?></div>
        <div class="stat-trend">Stock on hand</div>
      </div>
    </div>
    <div class="stat-card">
      <div class="stat-icon"><i class="ti ti-users"></i></div>
      <div>
        <div class="stat-label">Total Suppliers</div>
        <div class="stat-value"><?php echo number_format($totalSuppliers); ?></div>
        <div class="stat-trend">Live count</div>
      </div>
    </div>
  </div>

  <!-- Main Grid -->
  <div class="bottom">
    <div class="panel">
      <div class="panel-head">
        <h3>Stock Overview</h3>
        <select class="range">
          <option>This Week</option>
          <option>This Month</option>
          <option>This Year</option>
        </select>
      </div>
      <svg width="100%" viewBox="0 0 640 300" xmlns="http://www.w3.org/2000/svg">
        <defs>
          <linearGradient id="areaFill" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0%" stop-color="#F5A623" stop-opacity="0.35"/>
            <stop offset="100%" stop-color="#F5A623" stop-opacity="0"/>
          </linearGradient>
        </defs>
        <g stroke="#EAECEF" stroke-width="1">
          <line x1="50" y1="20" x2="620" y2="20"/>
          <line x1="50" y1="64" x2="620" y2="64"/>
          <line x1="50" y1="108" x2="620" y2="108"/>
          <line x1="50" y1="152" x2="620" y2="152"/>
          <line x1="50" y1="196" x2="620" y2="196"/>
          <line x1="50" y1="240" x2="620" y2="240"/>
        </g>
        <path d="M90,166 L180,138 L270,152 L360,64 L450,145 L540,111 L610,29 L610,240 L90,240 Z" fill="url(#areaFill)"/>
        <polyline points="90,166 180,138 270,152 360,64 450,145 540,111 610,29" fill="none" stroke="#F5A623" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
      </svg>
    </div>

    <!-- Recent Activities -->
    <div class="panel">
      <div class="panel-head">
        <h3>Recent System Activities</h3>
      </div>
      <div id="activityList">
        <?php if (empty($activities)): ?>
        <div class="activity-item">
          <div class="activity-icon"><i class="ti ti-info-circle"></i></div>
          <div class="activity-text">No activity recorded yet</div>
          <div class="activity-time">-</div>
        </div>
        <?php else: ?>
        <?php foreach ($activities as $activity): ?>
        <div class="activity-item">
          <div class="activity-icon"><i class="ti ti-activity"></i></div>
          <div class="activity-text">
            <?php echo e($activity['action']); ?>
            <?php if ($activity['details'] !== ''): ?>
              &mdash; <?php echo e($activity['details']); ?>
            <?php endif; ?>
          </div>
          <div class="activity-time"><?php echo e(date('M d, H:i', strtotime($activity['created_at']))); ?></div>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>
      </div>
        </div>
      </div>
      <a href="report.php" class="view-all">View all activities <i class="ti ti-arrow-right"></i></a>
    </div>
  </div>

  <!-- Quick Reports Section -->
  <div class="panel">
    <div class="panel-head">
      <h3>Quick Reports</h3>
      <a href="report.php" class="view-all" style="margin-top:0;">View All Reports <i class="ti ti-arrow-right"></i></a>
    </div>
    <div class="reports-grid">
      <a href="report.php?type=inventory" class="report-card">
        <div class="report-info">
          <h4>Inventory Summary</h4>
          <p>Current stock levels & valuation</p>
        </div>
        <i class="ti ti-download" style="font-size:18px; color:var(--gold-dark);"></i>
      </a>
      <a href="report.php?type=low-stock" class="report-card">
        <div class="report-info">
          <h4>Low Stock Items</h4>
          <p><?php echo $lowStockCount; ?> items require reordering</p>
        </div>
        <i class="ti ti-download" style="font-size:18px; color:var(--gold-dark);"></i>
      </a>
      <a href="report.php?type=sales" class="report-card">
        <div class="report-info">
          <h4>Sales & Orders</h4>
          <p>Monthly order breakdowns</p>
        </div>
        <i class="ti ti-download" style="font-size:18px; color:var(--gold-dark);"></i>
      </a>
    </div>
  </div>

</div>

<!-- Add Product Modal Form -->
<div class="modal-overlay" id="productModalOverlay">
  <div class="modal-box">
    <div class="modal-head">
      <h3>Add New Product</h3>
      <button class="modal-close" onclick="closeProductModal()"><i class="ti ti-x"></i></button>
    </div>
    <form action="admin-dashboard.php" method="POST">
      <input type="hidden" name="add_product" value="1">
      <div class="form-group">
        <label for="productName">Product Name</label>
        <input type="text" id="productName" name="product_name" placeholder="e.g. Wireless Mouse" required>
      </div>
      <div class="form-group">
        <label for="productQty">Quantity</label>
        <input type="number" id="productQty" name="product_qty" placeholder="e.g. 50" min="0" required>
      </div>
      <div class="modal-actions">
        <button type="button" class="btn-secondary" onclick="closeProductModal()">Cancel</button>
        <button type="submit" class="btn-primary"><i class="ti ti-plus"></i>Add Product</button>
      </div>
    </form>
  </div>
</div>

<script>
  /* Sidebar Toggle */
  const sidebar = document.getElementById('sidebar');
  const sidebarOverlay = document.getElementById('sidebarOverlay');
  const menuBtn = document.getElementById('menuBtn');
  const sidebarClose = document.getElementById('sidebarClose');

  function openSidebar(){ sidebar.classList.add('open'); sidebarOverlay.classList.add('show'); }
  function closeSidebar(){ sidebar.classList.remove('open'); sidebarOverlay.classList.remove('show'); }

  menuBtn.addEventListener('click', openSidebar);
  sidebarClose.addEventListener('click', closeSidebar);
  sidebarOverlay.addEventListener('click', closeSidebar);

  /* Dropdown Toggles */
  const notifBtn = document.getElementById('notifBtn');
  const notifDropdown = document.getElementById('notifDropdown');
  const profileBtn = document.getElementById('profileBtn');
  const profileDropdown = document.getElementById('profileDropdown');

  notifBtn.addEventListener('click', e => {
    e.stopPropagation();
    notifDropdown.classList.toggle('show');
    profileDropdown.classList.remove('show');
  });

  profileBtn.addEventListener('click', e => {
    e.stopPropagation();
    profileDropdown.classList.toggle('show');
    notifDropdown.classList.remove('show');
  });

  document.addEventListener('click', () => {
    notifDropdown.classList.remove('show');
    profileDropdown.classList.remove('show');
  });

  /* Modal Actions */
  const overlay = document.getElementById('productModalOverlay');
  function openProductModal(){ overlay.classList.add('open'); document.getElementById('productName').focus(); }
  function closeProductModal(){ overlay.classList.remove('open'); }
  overlay.addEventListener('click', e => { if(e.target === overlay) closeProductModal(); });
</script>
</body>
</html>