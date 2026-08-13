<?php
require_once '../includes/auth.php';
require_once '../includes/helpers.php';

// Any signed-in user may open this page.
require_login('userlogin.php');

$currentUser = current_user();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="api-base" content="../api/">
<title>IMS - Inventory Management System</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@2.44.0/tabler-icons.min.css">
<style>
  :root{
    --gold:#F5A623;
    --gold-dark:#E0940F;
    --gold-light:#FDF1DA;
    --bg:#F7F8FA;
    --card:#FFFFFF;
    --border:#EAECEF;
    --text-primary:#1A1D23;
    --text-secondary:#6B7280;
    --text-muted:#9CA3AF;
    --green:#16A34A;
    --sidebar-w:250px;
    --radius:12px;
  }
  *{box-sizing:border-box; margin:0; padding:0;}
  body{
    font-family:-apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
    background:var(--bg);
    color:var(--text-primary);
    min-height:100vh;
  }

  /* ---------- Sidebar ---------- */
  .sidebar{
    width:var(--sidebar-w);
    background:var(--card);
    border-right:1px solid var(--border);
    padding:24px 16px;
    display:flex;
    flex-direction:column;
    position:sticky;
    top:0;
    height:100vh;
  }
  .logo{
    display:flex;
    align-items:center;
    gap:10px;
    padding:0 8px 24px;
  }
  .logo-icon{
    width:36px; height:36px;
    background:var(--gold);
    border-radius:9px;
    display:flex;
    align-items:center;
    justify-content:center;
    color:#fff;
    font-size:18px;
  }
  .logo-text h1{
    font-size:16px;
    font-weight:700;
    line-height:1.1;
  }
  .logo-text p{
    font-size:11px;
    color:var(--text-muted);
  }
  .nav{
    display:flex;
    flex-direction:column;
    gap:4px;
  }
  .nav a{
    display:flex;
    align-items:center;
    gap:12px;
    padding:11px 12px;
    border-radius:8px;
    text-decoration:none;
    color:var(--text-secondary);
    font-size:14px;
    font-weight:500;
    transition:background .15s, color .15s;
  }
  .nav a i{ font-size:18px; width:18px; text-align:center; }
  .nav a:hover{ background:var(--gold-light); color:var(--gold-dark); }
  .nav a.active{ background:var(--gold); color:#fff; }
  .nav-divider{ height:1px; background:var(--border); margin:16px 8px; }
  .logout{
    margin-top:auto;
    display:flex;
    align-items:center;
    gap:12px;
    padding:11px 12px;
    border-radius:8px;
    color:var(--text-secondary);
    font-size:14px;
    font-weight:500;
    text-decoration:none;
  }
  .logout:hover{ background:var(--gold-light); color:var(--gold-dark); }

  /* ---------- Main ---------- */
  .main{
    flex:1;
    padding:24px 32px 40px;
    max-width:1240px;
  }

  /* Header */
  .header{
    display:flex;
    align-items:center;
    gap:24px;
    margin-bottom:28px;
  }
  .search{
    flex:1;
    display:flex;
    align-items:center;
    gap:10px;
    background:var(--card);
    border:1px solid var(--border);
    border-radius:10px;
    padding:10px 16px;
    color:var(--text-muted);
    font-size:14px;
  }
  .search i{ font-size:16px; }
  .header-actions{
    display:flex;
    align-items:center;
    gap:18px;
  }
  .bell{
    position:relative;
    width:40px; height:40px;
    border-radius:50%;
    background:var(--card);
    border:1px solid var(--border);
    display:flex;
    align-items:center;
    justify-content:center;
    color:var(--text-secondary);
    font-size:18px;
  }
  .bell .badge{
    position:absolute;
    top:-4px; right:-4px;
    background:var(--gold);
    color:#fff;
    font-size:10px;
    font-weight:700;
    border-radius:50%;
    width:17px; height:17px;
    display:flex;
    align-items:center;
    justify-content:center;
  }
  .user-chip{
    display:flex;
    align-items:center;
    gap:10px;
    cursor:pointer;
  }
  .avatar-link{
    text-decoration:none;
    display:flex;
    align-items:center;
    justify-content:center;
  }
  .avatar{
    width:38px; height:38px;
    border-radius:50%;
    background:var(--gold-light);
    color:var(--gold-dark);
    display:flex;
    align-items:center;
    justify-content:center;
    font-size:18px;
    transition: background 0.2s ease, color 0.2s ease;
  }
  .avatar:hover{
    background:var(--gold);
    color:#fff;
  }

  /* Hero */
  .hero{
    background:linear-gradient(120deg, var(--gold-light) 0%, #FFF7E8 60%, #FFFDF8 100%);
    border-radius:16px;
    padding:36px 40px;
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:24px;
    margin-bottom:24px;
    overflow:hidden;
  }
  .hero-text .eyebrow{
    font-size:14px;
    color:var(--text-secondary);
    margin-bottom:8px;
  }
  .hero-text h2{
    font-size:30px;
    font-weight:700;
    line-height:1.25;
    max-width:420px;
  }
  .hero-text h2 span{ color:var(--gold-dark); }
  .hero-text p{
    font-size:14px;
    color:var(--text-secondary);
    margin:12px 0 22px;
    max-width:380px;
  }
  .btn-primary{
    background:var(--gold);
    color:#fff;
    border:none;
    padding:12px 22px;
    border-radius:9px;
    font-size:14px;
    font-weight:600;
    display:inline-flex;
    align-items:center;
    gap:8px;
    cursor:pointer;
    transition:background .15s;
  }
  .btn-primary:hover{ background:var(--gold-dark); }
  .hero-art{
    font-size:110px;
    color:var(--gold);
    opacity:.9;
    flex-shrink:0;
  }

  /* Stat cards */
  .stats{
    display:grid;
    grid-template-columns:repeat(4, 1fr);
    gap:16px;
    margin-bottom:24px;
  }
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
    width:44px; height:44px;
    border-radius:10px;
    background:var(--gold-light);
    color:var(--gold-dark);
    display:flex;
    align-items:center;
    justify-content:center;
    font-size:20px;
    flex-shrink:0;
  }
  .stat-icon.alert{ background:#FDECEC; color:#DC2626; }
  .stat-label{ font-size:12px; color:var(--text-secondary); margin-bottom:4px; }
  .stat-value{ font-size:20px; font-weight:700; }
  .stat-value small{ font-size:12px; font-weight:500; color:var(--green); margin-left:4px; }

  /* Bottom grid */
  .bottom{
    display:grid;
    grid-template-columns:1.4fr 1fr;
    gap:16px;
  }
  .panel{
    background:var(--card);
    border:1px solid var(--border);
    border-radius:var(--radius);
    padding:20px 22px;
  }
  .panel-head{
    display:flex;
    align-items:center;
    justify-content:space-between;
    margin-bottom:16px;
  }
  .panel-head h3{ font-size:15px; font-weight:700; }
  .panel-head a{
    font-size:13px;
    color:var(--gold-dark);
    text-decoration:none;
    font-weight:600;
  }
  .activity-item{
    display:flex;
    align-items:center;
    gap:12px;
    padding:10px 0;
    border-bottom:1px solid var(--border);
  }
  .activity-item:last-child{ border-bottom:none; }
  .activity-icon{
    width:34px; height:34px;
    border-radius:8px;
    display:flex;
    align-items:center;
    justify-content:center;
    font-size:16px;
    flex-shrink:0;
  }
  .activity-icon.green{ background:#E9F9EE; color:var(--green); }
  .activity-icon.blue{ background:#EAF2FE; color:#2563EB; }
  .activity-icon.gold{ background:var(--gold-light); color:var(--gold-dark); }
  .activity-text{ flex:1; font-size:13px; }
  .activity-time{ font-size:12px; color:var(--text-muted); white-space:nowrap; }

  .quick-grid{
    display:grid;
    grid-template-columns:1fr 1fr;
    gap:12px;
  }
  .quick-card{
    background:var(--gold-light);
    border-radius:10px;
    padding:14px;
    display:flex;
    align-items:center;
    justify-content:space-between;
    text-decoration:none;
    color:var(--text-primary);
    font-size:13px;
    font-weight:600;
  }
  .quick-card i:first-child{ color:var(--gold-dark); margin-right:8px; font-size:16px; }
  .quick-card i:last-child{ color:var(--gold-dark); font-size:15px; }
  .quick-card .left{ display:flex; align-items:center; }

  @media (max-width: 980px){
    .sidebar{ display:none; }
    .stats{ grid-template-columns:repeat(2, 1fr); }
    .bottom{ grid-template-columns:1fr; }
  }
</style>
</head>
<body>
<?php $activePage = 'dashboard'; include '../includes/staff-sidebar.php'; ?>


  <!-- Sidebar -->

  <!-- Main -->
  <main class="main">

    <!-- Header -->
    <div class="header">
      <div class="search">
        <i class="ti ti-search"></i>
        <a href="products.php"><span>Search products, categories...</span></a>
      </div>
      <div class="header-actions">
        <div class="bell">
          <a href="notification.php" style="color:inherit; text-decoration:none;"><i class="ti ti-bell"></i></a>
          <span class="badge" id="notifBadge">0</span>
        </div>

        <!-- USER PROFILE LOGO (Links to login.php) -->
        <div class="user-chip">
          <a href="logout.php" class="avatar-link" title="Go to Login">
            <div class="avatar">
              <i class="ti ti-user"></i>
            </div>
          </a>
        </div>
      </div>
    </div>

    <!-- Hero -->
    <div class="hero">
      <div class="hero-text">
        <div class="eyebrow">Welcome back, <?php echo e($currentUser['name']); ?> 👋</div>
        <h2>Keep the <span>shelves</span> accurate</h2>
        <p>Check in deliveries, keep product records up to date, and act on low-stock alerts.</p>
        <a href="receive.php" style="text-decoration:none;">
          <button class="btn-primary">
            <i class="ti ti-truck-delivery"></i>Receive Product
          </button>
        </a>
      </div>
      <div class="hero-art"><i class="ti ti-package"></i></div>
    </div>

    <!-- Stat cards -->
    <div class="stats">
      <div class="stat-card">
        <a href="products.php">
          <div class="stat-icon"><i class="ti ti-box"></i></div>
        </a>
        <div>
          <div class="stat-label">Total Products</div>
          <div class="stat-value" id="statProducts">0</div>
        </div>
      </div>
      <div class="stat-card">
        <div class="stat-icon">
            <a href="receive.php"><i class="ti ti-stack-2"></i></a>
        </div>
        <div>
          <div class="stat-label">Deliveries Waiting</div>
          <div class="stat-value" id="statAwaiting">0</div>
        </div>
      </div>
      <div class="stat-card">
        <div class="stat-icon alert">
          <a href="lowstock.php"><i class="ti ti-alert-triangle"></i></a>
        </div>
        <div>
          <div class="stat-label">Low Stock Alerts</div>
          <div class="stat-value" id="statLowStock">0</div>
        </div>
      </div>
      <div class="stat-card">
        <div class="stat-icon">
          <a href="inventory.php"><i class="ti ti-box"></i></a>
        </div>
        <div>
          <div class="stat-label">Units In Stock</div>
          <div class="stat-value" id="statUnits">0</div>
        </div>
      </div>
    </div>

    <!-- Bottom -->
    <div class="bottom">
      <div class="panel">
        <div class="panel-head">
          <h3>Recent Activity</h3>
          <a href="inventory.php">View All</a>
        </div>
        <div class="activity-item">
          <div class="activity-icon green"><i class="ti ti-package"></i></div>
          <div class="activity-text">New item "Office Chair" added</div>
          <div class="activity-time">2 hours ago</div>
        </div>
        <div class="activity-item">
          <div class="activity-icon blue"><i class="ti ti-box"></i></div>
          <div class="activity-text">Order 1024 placed</div>
          <div class="activity-time">Yesterday</div>
        </div>
        <div class="activity-item">
          <div class="activity-icon gold"><i class="ti ti-refresh"></i></div>
          <div class="activity-text">Stock updated for "Laptop"</div>
          <div class="activity-time">2 days ago</div>
        </div>
      </div>

      <div class="panel">
        <div class="panel-head">
          <h3>Quick Actions</h3>
        </div>
        <div class="quick-grid">
          <a href="products.php" class="quick-card">
            <span class="left"><i class="ti ti-package"></i>View Products</span>
            <i class="ti ti-chevron-right"></i>
          </a>
          <a href="receive.php" class="quick-card">
            <span class="left"><i class="ti ti-truck-delivery"></i>Receive Product</span>
            <i class="ti ti-chevron-right"></i>
          </a>
          <a href="lowstock.php" class="quick-card">
            <span class="left"><i class="ti ti-alert-triangle"></i>Low Stock Alerts</span>
            <i class="ti ti-chevron-right"></i>
          </a>
          <a href="inventory.php" class="quick-card">
            <span class="left"><i class="ti ti-box"></i>Stock Levels</span>
            <i class="ti ti-chevron-right"></i>
          </a>
        </div>
      </div>
    </div>

  </main>

<script>const LOGIN_PAGE = 'userlogin.php';</script>
<script src="../assets/js/api.js"></script>
<script>

/* Fill the dashboard cards from the database */
async function loadStats(){
    try {
        const stats = await apiGet('dashboard', { action:'my_stats' });

        const set = (id, value) => { const el = document.getElementById(id); if(el) el.textContent = value; };
        set('statProducts', stats.totalProducts);
        set('statAwaiting', stats.awaiting);
        set('statLowStock', stats.lowStock);
        set('statUnits', stats.totalUnits);

        const badge = document.getElementById('notifBadge');
        if(badge){
            badge.textContent = stats.unread;
            badge.style.display = stats.unread > 0 ? '' : 'none';
        }

    } catch(err){
        console.error(err.message);
    }
}

loadStats();

</script>
</body>
</html>