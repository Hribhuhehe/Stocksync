<?php
/**
 * StockSync - Shared admin-side sidebar
 *
 * This is the sidebar the admin pages already used (gold logo,
 * list of links with Font Awesome icons), moved into one file so
 * every admin page shows exactly the same navigation.
 *
 * Include it directly after <body>:
 *     <?php $activePage = 'product'; include '../includes/admin-sidebar.php'; ?>
 *
 * $activePage matches the file name without the extension.
 *
 * Class names are prefixed with "adm-" so they never clash with a
 * page's own .sidebar / .nav-links rules.
 */

if (!isset($activePage)) {
    $activePage = '';
}

// Low stock count drives the little warning badge on Inventory.
$adminLowStock = 0;
$resLow = $conn->query("SELECT COUNT(*) AS c FROM products WHERE stock <= reorder_level");
if ($resLow) {
    $adminLowStock = (int) $resLow->fetch_assoc()['c'];
}

// The management navigation. "admin_only" links are hidden from a
// Store Manager, because user accounts and company settings belong
// to the administrator alone.
$adminLinks = [
    ['key' => 'admin-dashboard',  'href' => 'admin-dashboard.php',  'icon' => 'fa-chart-line',      'label' => 'Dashboard'],
    ['key' => 'product',          'href' => 'product.php',          'icon' => 'fa-box',             'label' => 'Products'],
    ['key' => 'category',         'href' => 'category.php',         'icon' => 'fa-tags',            'label' => 'Categories'],
    ['key' => 'inventory',        'href' => 'inventory.php',        'icon' => 'fa-warehouse',       'label' => 'Stock Levels'],
    ['key' => 'audit',            'href' => 'audit.php',            'icon' => 'fa-clipboard-check', 'label' => 'Stock Audit'],
    ['key' => 'supplier',         'href' => 'supplier.php',         'icon' => 'fa-truck',           'label' => 'Suppliers'],
    ['key' => 'restock',          'href' => 'restock.php',          'icon' => 'fa-dolly',           'label' => 'Restock Orders'],
    ['key' => 'report',           'href' => 'report.php',           'icon' => 'fa-file-alt',        'label' => 'Reports'],
    ['key' => 'notificationadmin','href' => 'notificationadmin.php','icon' => 'fa-bell',            'label' => 'Notifications'],
    ['key' => 'user',             'href' => 'user.php',             'icon' => 'fa-users',           'label' => 'Users',    'admin_only' => true],
    ['key' => 'settings',         'href' => 'settings.php',         'icon' => 'fa-cog',             'label' => 'Settings', 'admin_only' => true],
];
?>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<style>
/* ---------- Shared admin sidebar ---------- */
.adm-sidebar{
    width:260px;
    height:100vh;
    background:#fff;
    border-right:1px solid #e5e5e5;
    position:fixed;
    top:0;
    left:0;
    padding:20px;
    overflow-y:auto;
    z-index:900;
    font-family:'Segoe UI', -apple-system, BlinkMacSystemFont, sans-serif;
    display:flex;
    flex-direction:column;
}

/* Push every admin page clear of the fixed sidebar, and cancel the
   per-page margin those pages used for their own sidebar. */
body{ padding-left:260px; }
.main, .container, .dashboard-container, .content-wrapper{ margin-left:0 !important; }

.adm-sidebar .adm-logo{
    font-size:28px;
    font-weight:700;
    color:#e6a11b;
    margin-bottom:30px;
    padding:0 4px;
}
.adm-sidebar .adm-logo span{ color:#111827; }

.adm-sidebar ul{ list-style:none; margin:0; padding:0; }
.adm-sidebar ul li{ margin-bottom:6px; }

.adm-sidebar ul li a{
    display:flex;
    align-items:center;
    gap:12px;
    text-decoration:none;
    color:#64748b;
    padding:11px 15px;
    border-radius:12px;
    transition:.2s;
    font-size:14px;
    font-weight:500;
}
.adm-sidebar ul li a i{ width:18px; text-align:center; font-size:15px; }
.adm-sidebar ul li a:hover,
.adm-sidebar ul li.active a{
    background:#f3e8c8;
    color:#e6a11b;
}

.adm-sidebar .adm-badge{
    margin-left:auto;
    background:#dc2626;
    color:#fff;
    font-size:11px;
    font-weight:700;
    min-width:20px;
    height:20px;
    padding:0 6px;
    border-radius:10px;
    display:flex;
    align-items:center;
    justify-content:center;
}

.adm-sidebar .adm-user{
    margin-top:auto;
    display:flex;
    align-items:center;
    gap:10px;
    padding:14px 6px 10px;
    border-top:1px solid #e5e5e5;
}
.adm-sidebar .adm-avatar{
    width:34px; height:34px;
    border-radius:50%;
    background:#e6a11b;
    color:#fff;
    display:flex;
    align-items:center;
    justify-content:center;
    font-size:14px;
    font-weight:700;
    overflow:hidden;
    flex-shrink:0;
}
.adm-sidebar .adm-avatar img{ width:100%; height:100%; object-fit:cover; }
.adm-sidebar .adm-user-name{
    font-size:13px; font-weight:600; color:#111827;
    overflow:hidden; text-overflow:ellipsis; white-space:nowrap;
}
.adm-sidebar .adm-user-role{ font-size:11px; color:#9ca3af; }

.adm-sidebar .adm-logout{
    display:flex;
    align-items:center;
    gap:12px;
    padding:11px 15px;
    margin-top:6px;
    border-radius:12px;
    color:#64748b;
    text-decoration:none;
    font-size:14px;
    font-weight:500;
}
.adm-sidebar .adm-logout:hover{ background:#fee2e2; color:#dc2626; }

.adm-sidebar-toggle{
    display:none;
    position:fixed;
    top:14px; left:14px;
    width:42px; height:42px;
    border-radius:9px;
    border:1px solid #e5e5e5;
    background:#fff;
    align-items:center;
    justify-content:center;
    font-size:18px;
    cursor:pointer;
    z-index:1000;
}

@media(max-width:900px){
    body{ padding-left:0; }
    .adm-sidebar{ transform:translateX(-100%); transition:transform .25s ease; }
    .adm-sidebar.open{ transform:translateX(0); }
    .adm-sidebar-toggle{ display:flex; }
}
</style>

<button class="adm-sidebar-toggle" id="admSidebarToggle" aria-label="Menu">
    <i class="fas fa-bars"></i>
</button>

<div class="adm-sidebar" id="admSidebar">

    <div class="adm-logo">Stock<span>Sync</span></div>

    <ul>
        <?php foreach ($adminLinks as $link): ?>
        <?php if (!empty($link['admin_only']) && !is_admin()) continue; ?>
        <li class="<?php echo $activePage === $link['key'] ? 'active' : ''; ?>">
            <a href="<?php echo $link['href']; ?>">
                <i class="fas <?php echo $link['icon']; ?>"></i>
                <?php echo $link['label']; ?>
                <?php if ($link['key'] === 'inventory' && $adminLowStock > 0): ?>
                    <span class="adm-badge"><?php echo $adminLowStock; ?></span>
                <?php endif; ?>
            </a>
        </li>
        <?php endforeach; ?>
    </ul>

    <div class="adm-user">
        <div class="adm-avatar">
            <?php if (!empty($currentUser['profile_pic'])): ?>
                <img src="<?php echo e($currentUser['profile_pic']); ?>" alt="">
            <?php else: ?>
                <?php echo e(strtoupper(substr($currentUser['name'] ?? 'A', 0, 1))); ?>
            <?php endif; ?>
        </div>
        <div style="min-width:0;">
            <div class="adm-user-name"><?php echo e($currentUser['name'] ?? 'Admin'); ?></div>
            <div class="adm-user-role"><?php echo e(role_label($currentUser['role'] ?? 'admin')); ?></div>
        </div>
    </div>

    <a href="admin-logout.php" class="adm-logout"><i class="fas fa-sign-out-alt"></i>Logout</a>

</div>

<script>
(function(){
    var toggle = document.getElementById('admSidebarToggle');
    var sidebar = document.getElementById('admSidebar');
    if(toggle && sidebar){
        toggle.addEventListener('click', function(){
            sidebar.classList.toggle('open');
        });
    }
})();
</script>
