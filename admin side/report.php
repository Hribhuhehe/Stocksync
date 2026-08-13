<?php
require_once '../includes/auth.php';
require_once '../includes/helpers.php';

// Store Managers and admins only - checked on the server.
require_manager();

$currentUser = current_user();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="api-base" content="../api/">
    <title>Reports - Inventory System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        }

        body {
            background-color: #f7f5f0;
            color: #2d3142;
            line-height: 1.5;
        }

        .dashboard-container {
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar Styles */
        .sidebar {
            width: 260px;
            background-color: #ffffff;
            border-right: 1px solid #eae7e1;
            display: flex;
            flex-direction: column;
            flex-shrink: 0;
            transition: transform 0.3s ease;
        }

        .sidebar-header {
            padding: 24px;
            font-size: 1.1rem;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 12px;
            color: #2d3142;
        }

        .sidebar-header i {
            font-size: 1.4rem;
            color: #f5a623;
        }

        .nav-links {
            list-style: none;
            padding: 10px 16px;
        }

        .nav-links li {
            margin-bottom: 4px;
        }

        .nav-links li a {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 12px 16px;
            color: #6c757d;
            text-decoration: none;
            font-size: 0.95rem;
            font-weight: 500;
            border-radius: 12px;
            transition: all 0.2s ease;
        }

        .nav-links li a:hover {
            background-color: #fef8ec;
            color: #f5a623;
        }

        .nav-links li.active a {
            background-color: #fef3d6;
            color: #d97706;
            font-weight: 600;
        }

        .nav-links li a i {
            width: 20px;
            text-align: center;
        }

        /* Main Area */
        .main-content {
            flex-grow: 1;
            display: flex;
            flex-direction: column;
            position: relative;
        }

        .top-bar {
            padding: 16px 32px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .menu-btn {
            background: #ffffff;
            border: 1px solid #eae7e1;
            width: 40px;
            height: 40px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            color: #2d3142;
        }

        .top-right {
            display: flex;
            align-items: center;
            gap: 16px;
            position: relative;
        }

        .notification-btn {
            position: relative;
            background: #ffffff;
            border: 1px solid #eae7e1;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #2d3142;
            cursor: pointer;
        }

        .badge {
            position: absolute;
            top: -2px;
            right: -2px;
            background-color: #f5a623;
            color: #ffffff;
            font-size: 0.7rem;
            font-weight: bold;
            width: 18px;
            height: 18px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 2px solid #ffffff;
        }

        /* Dropdowns & Modals */
        .dropdown-menu {
            position: absolute;
            top: 50px;
            right: 0;
            background: #ffffff;
            border: 1px solid #eae7e1;
            border-radius: 12px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.08);
            width: 260px;
            display: none;
            flex-direction: column;
            z-index: 100;
            overflow: hidden;
        }

        .dropdown-menu.show {
            display: flex;
        }

        .dropdown-header {
            padding: 12px 16px;
            background: #fef8ec;
            border-bottom: 1px solid #eae7e1;
            font-size: 0.85rem;
            font-weight: 600;
            color: #d97706;
        }

        .dropdown-item {
            padding: 12px 16px;
            color: #2d3142;
            text-decoration: none;
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            gap: 10px;
            cursor: pointer;
            transition: background 0.2s;
        }

        .dropdown-item:hover {
            background-color: #f7f5f0;
        }

        .user-profile {
            display: flex;
            align-items: center;
            gap: 10px;
            background-color: #ffffff;
            padding: 6px 14px 6px 6px;
            border-radius: 30px;
            border: 1px solid #eae7e1;
            font-weight: 600;
            font-size: 0.9rem;
            cursor: pointer;
            user-select: none;
        }

        .avatar {
            width: 32px;
            height: 32px;
            background-color: #f5a623;
            color: #ffffff;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.9rem;
        }

        .content-area {
            padding: 0 32px 32px 32px;
        }

        /* Banner Card */
        .banner-card {
            background-color: #fef3d6;
            border-radius: 20px;
            padding: 32px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 24px;
        }

        .banner-text h2 {
            font-size: 1.6rem;
            font-weight: 700;
            color: #2d3142;
            margin-bottom: 6px;
        }

        .banner-text p {
            color: #7c7d8d;
            font-size: 0.95rem;
            margin-bottom: 20px;
        }

        .btn-amber {
            background-color: #f5a623;
            color: #ffffff;
            border: none;
            padding: 10px 20px;
            border-radius: 12px;
            font-weight: 600;
            font-size: 0.9rem;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
            transition: background 0.2s ease;
        }

        .btn-amber:hover {
            background-color: #e09216;
        }

        /* White Content Cards */
        .card {
            background: #ffffff;
            border-radius: 20px;
            padding: 28px;
            border: 1px solid #eae7e1;
            margin-bottom: 24px;
        }

        .card h3 {
            font-size: 1.2rem;
            color: #2d3142;
            font-weight: 700;
        }

        /* Grid */
        .reports-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }

        .report-card-item {
            text-decoration: none;
            color: inherit;
            background: #ffffff;
            border: 1px solid #eae7e1;
            border-radius: 16px;
            padding: 24px;
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            transition: all 0.2s ease;
            cursor: pointer;
        }

        .report-card-item:hover, .report-card-item.active-card {
            transform: translateY(-4px);
            border-color: #f5a623;
            box-shadow: 0 10px 20px rgba(0,0,0,0.03);
            background-color: #fef8ec;
        }

        .icon-box {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            margin-bottom: 16px;
        }

        .icon-box.yellow { background-color: #fef8ec; color: #f5a623; }
        .icon-box.orange { background-color: #fff3ec; color: #e67e22; }
        .icon-box.green { background-color: #edf9f0; color: #2ecc71; }

        .report-card-item h4 {
            font-size: 1.05rem;
            color: #2d3142;
            margin-bottom: 4px;
        }

        .report-card-item p {
            font-size: 0.85rem;
            color: #8c8d99;
        }

        /* Data Tables */
        .table-responsive {
            overflow-x: auto;
            margin-top: 20px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
        }

        th, td {
            padding: 14px 16px;
            border-bottom: 1px solid #eae7e1;
            font-size: 0.9rem;
        }

        th {
            background-color: #f7f5f0;
            color: #6c757d;
            font-weight: 600;
        }

        .status-pill {
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            display: inline-block;
        }

        .status-pill.low { background-color: #fff3ec; color: #e67e22; }
        .status-pill.ok { background-color: #edf9f0; color: #2ecc71; }

        .table-header-action {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 16px;
        }
    </style>
</head>
<body>
<?php $activePage = 'report'; include '../includes/admin-sidebar.php'; ?>

    <div class="dashboard-container">
        <!-- Navigation Sidebar -->

        <!-- Main Content Area -->
        <main class="main-content">
            <header class="top-bar">
                <button class="menu-btn" id="menuToggle"><i class="fas fa-bars"></i></button>
                <div class="top-right">
                    <!-- Notifications -->
                    <div className="relative">
                        <div class="notification-btn" id="notifBtn">
                            <i class="fas fa-bell"></i>
                            <span class="badge" id="notifBadge">3</span>
                        </div>
                        <div class="dropdown-menu" id="notifDropdown">
                            <div class="dropdown-header">System Notifications</div>
                            <div class="dropdown-item"><i class="fas fa-exclamation-circle text-warning"></i> 5 items low in stock</div>
                            <div class="dropdown-item"><i class="fas fa-dolly text-success"></i> Restock orders are listed under Restock Orders</div>
                            <div class="dropdown-item"><i class="fas fa-user-plus text-info"></i> New user registered</div>
                        </div>
                    </div>

                    <!-- User Profile -->
                    <div className="relative">
                        <div class="user-profile" id="profileBtn">
                            <div class="avatar"><i class="fas fa-user"></i></div>
                            <span id="userNameDisplay">Admin</span>
                            <i class="fas fa-chevron-down" style="font-size: 0.75rem; color: #8c8d99;"></i>
                        </div>
                        <div class="dropdown-menu" id="profileDropdown">
                            <div class="dropdown-header" id="userRoleHeader">Logged in as Administrator</div>
                            <a class="dropdown-item" href="user.php"><i class="fas fa-user-cog"></i> Account Settings</a>
                            <a class="dropdown-item" href="admin-logout.php" style="color: #e74c3c;"><i class="fas fa-sign-out-alt"></i> Logout</a>
                        </div>
                    </div>
                </div>
            </header>

            <div class="content-area">
                <!-- Welcome Banner -->
                <div class="banner-card">
                    <div class="banner-text">
                        <h2>System Reports</h2>
                        <p>Generate, review, and export data summaries for your inventory.</p>
                        <button id="exportAllBtn" class="btn-amber">
                            <i class="fas fa-download"></i> Export All Data
                        </button>
                    </div>
                </div>

                <!-- Report Selection Grid -->
                <div class="card">
                    <h3>Available Reports</h3>
                    <div class="reports-grid">
                        <div class="report-card-item" onclick="switchReport('inventory')">
                            <div class="icon-box yellow"><i class="fas fa-boxes"></i></div>
                            <h4>Inventory Report</h4>
                            <p>View total stock levels and current valuation breakdown.</p>
                        </div>

                        <div class="report-card-item" onclick="switchReport('low-stock')">
                            <div class="icon-box orange"><i class="fas fa-exclamation-triangle"></i></div>
                            <h4>Low Stock Report</h4>
                            <p>Items reaching critical minimum threshold limits.</p>
                        </div>

                        <div class="report-card-item" onclick="switchReport('restock')">
                            <div class="icon-box green"><i class="fas fa-chart-line"></i></div>
                            <h4>Sales Report</h4>
                            <p>Complete order summaries and transaction performance.</p>
                        </div>
                    </div>
                </div>

                <!-- Dynamic Data View Section -->
                <div class="card" id="reportViewContainer">
                    <div class="table-header-action">
                        <h3 id="reportTitle">Inventory Report Details</h3>
                        <button class="btn-amber" id="exportCurrentBtn" style="padding: 6px 14px; font-size: 0.82rem;">
                            <i class="fas fa-file-csv"></i> Export Current View
                        </button>
                    </div>
                    <div class="table-responsive" id="tableContainer">
                        <!-- Dynamic Table will render here -->
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- JavaScript Implementation -->
    <script>const LOGIN_PAGE = 'admin-login.php';</script>
    <script src="../assets/js/api.js"></script>
    <script>
        // Report data now comes from the database instead of a mock object.
        let currentActiveReport = 'inventory';
        let currentRows = [];

        // Initialize Page Engine
        document.addEventListener('DOMContentLoaded', () => {
            // Check URL parameters for active report type (e.g. report.php?type=restock)
            const urlParams = new URLSearchParams(window.location.search);
            const reportType = urlParams.get('type') || 'inventory';

            switchReport(reportType);
            setupDropdowns();
            setupSidebarToggle();
            refreshBadge();
        });

        // 1. Dropdown and Navigation Logic
        function setupDropdowns() {
            const profileBtn = document.getElementById('profileBtn');
            const profileDropdown = document.getElementById('profileDropdown');
            const notifBtn = document.getElementById('notifBtn');
            const notifDropdown = document.getElementById('notifDropdown');

            if (profileBtn) {
                profileBtn.addEventListener('click', (e) => {
                    e.stopPropagation();
                    if (notifDropdown) notifDropdown.classList.remove('show');
                    profileDropdown.classList.toggle('show');
                });
            }

            if (notifBtn) {
                notifBtn.addEventListener('click', (e) => {
                    e.stopPropagation();
                    if (profileDropdown) profileDropdown.classList.remove('show');
                    notifDropdown.classList.toggle('show');
                });
            }

            document.addEventListener('click', () => {
                if (profileDropdown) profileDropdown.classList.remove('show');
                if (notifDropdown) notifDropdown.classList.remove('show');
            });
        }

        // 2. Sidebar toggle
        function setupSidebarToggle() {
            const menuBtn = document.getElementById('menuToggle');
            const sidebar = document.getElementById('sidebar');
            if (!menuBtn || !sidebar) return;

            menuBtn.addEventListener('click', () => {
                sidebar.style.display = sidebar.style.display === 'none' ? 'flex' : 'none';
            });
        }

        // 3. Dynamic Report Renderer - reads the real database
        async function switchReport(type) {
            currentActiveReport = type;
            const titleElement = document.getElementById('reportTitle');
            const tableContainer = document.getElementById('tableContainer');

            tableContainer.innerHTML = '<p style="padding:20px;color:#9ca3af;">Loading…</p>';

            try {
                currentRows = await apiGet('reports', { action: type });
            } catch (err) {
                tableContainer.innerHTML = `<p style="padding:20px;color:#dc2626;">${escapeHtml(err.message)}</p>`;
                return;
            }

            let html = '';

            if (type === 'inventory') {
                titleElement.textContent = "Inventory Stock & Valuation Report";
                html = `
                    <table>
                        <thead>
                            <tr>
                                <th>SKU / ID</th>
                                <th>Product Name</th>
                                <th>Category</th>
                                <th>In Stock</th>
                                <th>Unit Price</th>
                                <th>Valuation</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${currentRows.map(item => `
                                <tr>
                                    <td>${escapeHtml(item.code)}</td>
                                    <td>${escapeHtml(item.name)}</td>
                                    <td>${escapeHtml(item.category)}</td>
                                    <td>${item.stock}</td>
                                    <td>${formatMoney(item.price)}</td>
                                    <td>${formatMoney(item.valuation)}</td>
                                </tr>
                            `).join('')}
                        </tbody>
                    </table>`;

            } else if (type === 'low-stock') {
                titleElement.textContent = "Low Stock & Reorder Report";
                html = `
                    <table>
                        <thead>
                            <tr>
                                <th>SKU / ID</th>
                                <th>Product Name</th>
                                <th>Category</th>
                                <th>Reorder Level</th>
                                <th>Current Stock</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${currentRows.map(item => `
                                <tr>
                                    <td>${escapeHtml(item.code)}</td>
                                    <td>${escapeHtml(item.name)}</td>
                                    <td>${escapeHtml(item.category)}</td>
                                    <td>${item.reorder_level}</td>
                                    <td>${item.stock}</td>
                                    <td>${escapeHtml(item.urgency)}</td>
                                </tr>
                            `).join('')}
                        </tbody>
                    </table>`;

            } else {
                titleElement.textContent = "Restock Orders Report";
                html = `
                    <table>
                        <thead>
                            <tr>
                                <th>Order ID</th>
                                <th>Date</th>
                                <th>Customer</th>
                                <th>Items</th>
                                <th>Status</th>
                                <th>Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${currentRows.map(item => `
                                <tr>
                                    <td>${escapeHtml(item.code)}</td>
                                    <td>${escapeHtml(item.order_date)}</td>
                                    <td>${escapeHtml(item.supplier_name)}</td>
                                    <td>${item.items}</td>
                                    <td>${escapeHtml(item.status)}</td>
                                    <td>${formatMoney(item.total_amount)}</td>
                                </tr>
                            `).join('')}
                        </tbody>
                    </table>`;
            }

            if (!currentRows.length) {
                html = '<p style="padding:20px;color:#9ca3af;">No records found for this report.</p>';
            }

            tableContainer.innerHTML = html;
        }

        // 4. Exports are generated by PHP from the real data
        const exportCurrentBtn = document.getElementById('exportCurrentBtn');
        if (exportCurrentBtn) {
            exportCurrentBtn.addEventListener('click', () => {
                window.location.href = '../api/reports.php?action=export&type=' + currentActiveReport;
            });
        }

        const exportAllBtn = document.getElementById('exportAllBtn');
        if (exportAllBtn) {
            exportAllBtn.addEventListener('click', () => {
                ['inventory', 'low-stock', 'restock'].forEach((type, index) => {
                    setTimeout(() => {
                        window.open('../api/reports.php?action=export&type=' + type, '_blank');
                    }, index * 400);
                });
            });
        }

        // 5. Live notification badge
        async function refreshBadge(){
            const badge = document.getElementById('notifBadge');
            if (!badge) return;

            try {
                const result = await apiGet('notifications', { action:'unread_count' });
                badge.textContent = result.count;
                badge.style.display = result.count > 0 ? '' : 'none';
            } catch(err){
                // badge is not critical - ignore
            }
        }
    </script>
</body>
</html>
