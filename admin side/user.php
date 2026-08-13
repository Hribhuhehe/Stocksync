<?php
require_once '../includes/auth.php';
require_once '../includes/helpers.php';

// Admins only - checked on the server, not just in the interface.
require_admin();

$currentUser = current_user();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="api-base" content="../api/">
    <title>Users - Inventory System</title>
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
        }

        .top-bar {
            padding: 16px 32px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: relative;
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

        .notification-wrapper, .user-wrapper {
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

        /* DROPDOWNS */
        .dropdown-menu {
            position: absolute;
            top: 50px;
            right: 0;
            background: #ffffff;
            border: 1px solid #eae7e1;
            border-radius: 12px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.08);
            width: 220px;
            display: none;
            z-index: 1000;
            overflow: hidden;
        }

        .dropdown-menu.show {
            display: block;
        }

        .dropdown-menu a, .dropdown-item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 12px 16px;
            color: #2d3142;
            text-decoration: none;
            font-size: 0.9rem;
            cursor: pointer;
            transition: background 0.2s;
        }

        .dropdown-menu a:hover, .dropdown-item:hover {
            background-color: #fef8ec;
            color: #f5a623;
        }

        .notification-dropdown {
            width: 280px;
            padding: 10px 0;
        }

        .notification-item {
            padding: 10px 16px;
            border-bottom: 1px solid #f7f5f0;
            font-size: 0.85rem;
        }

        .notification-item:last-child {
            border-bottom: none;
        }

        .notification-item strong {
            display: block;
            color: #2d3142;
        }

        .notification-item span {
            color: #8c8d99;
            font-size: 0.75rem;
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
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .card-header h3 {
            font-size: 1.2rem;
            color: #2d3142;
            font-weight: 700;
        }

        /* Table Styling */
        .data-table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
        }

        .data-table th {
            padding: 14px 16px;
            color: #8c8d99;
            font-size: 0.85rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border-bottom: 1px solid #eae7e1;
        }

        .data-table td {
            padding: 16px;
            color: #2d3142;
            font-size: 0.95rem;
            border-bottom: 1px solid #f7f5f0;
        }

        .data-table tbody tr:hover {
            background-color: #fef8ec;
        }

        .user-cell {
            display: flex;
            align-items: center;
            gap: 12px;
            font-weight: 600;
        }

        .user-avatar-small {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background-color: #fef3d6;
            color: #d97706;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.85rem;
            font-weight: bold;
        }

        /* Status Badge */
        .status-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            background-color: #edf9f0;
            color: #2ecc71;
        }

        /* Action Icon Buttons */
        .action-btn {
            background: transparent;
            border: none;
            color: #8c8d99;
            cursor: pointer;
            width: 32px;
            height: 32px;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s ease;
        }

        .action-btn:hover {
            background-color: #f7f5f0;
            color: #2d3142;
        }

        .action-btn.delete:hover {
            background-color: #fde8e8;
            color: #e74c3c;
        }

        /* MODAL STYLES */
        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100vw;
            height: 100vh;
            background: rgba(0, 0, 0, 0.4);
            display: none;
            justify-content: center;
            align-items: center;
            z-index: 2000;
        }

        .modal-overlay.show {
            display: flex;
        }

        .modal {
            background: #ffffff;
            border-radius: 20px;
            width: 100%;
            max-width: 420px;
            padding: 28px;
            box-shadow: 0 15px 30px rgba(0,0,0,0.1);
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .modal-header h3 {
            font-size: 1.2rem;
            color: #2d3142;
        }

        .close-modal {
            background: none;
            border: none;
            font-size: 1.2rem;
            color: #8c8d99;
            cursor: pointer;
        }

        .form-group {
            margin-bottom: 16px;
        }

        .form-group label {
            display: block;
            font-size: 0.85rem;
            font-weight: 600;
            color: #2d3142;
            margin-bottom: 6px;
        }

        .form-group input, .form-group select {
            width: 100%;
            padding: 10px 14px;
            border-radius: 10px;
            border: 1px solid #eae7e1;
            font-size: 0.9rem;
            outline: none;
        }

        .form-group input:focus, .form-group select:focus {
            border-color: #f5a623;
        }

        .modal-footer {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            margin-top: 24px;
        }

        .btn-secondary {
            background: #f7f5f0;
            border: none;
            padding: 10px 18px;
            border-radius: 10px;
            color: #2d3142;
            font-weight: 600;
            cursor: pointer;
        }
    </style>
</head>
<body>
<?php $activePage = 'user'; include '../includes/admin-sidebar.php'; ?>

    <div class="dashboard-container">
        <!-- Navigation Sidebar -->

        <!-- Main Content Area -->
        <main class="main-content">
            <header class="top-bar">
                <button class="menu-btn"><i class="fas fa-bars"></i></button>
                <div class="top-right">
                    <!-- Notification Menu -->
                    <div class="notification-wrapper">
                        <div class="notification-btn" id="notificationBtn">
                            <i class="fas fa-bell"></i>
                            <span class="badge" id="notificationBadge">3</span>
                        </div>
                        <div class="dropdown-menu notification-dropdown" id="notificationDropdown">
                            <div class="notification-item">
                                <strong>Low Stock Alert</strong>
                                <span>Wireless Mouse is below 10 items.</span>
                            </div>
                            <div class="notification-item">
                                <strong>New Order Placed</strong>
                                <span>Order #562 received.</span>
                            </div>
                            <div class="notification-item">
                                <strong>User Added</strong>
                                <span>Jane Smith joined as Manager.</span>
                            </div>
                        </div>
                    </div>

                    <!-- User Profile Dropdown -->
                    <div class="user-wrapper">
                        <div class="user-profile" id="userProfileBtn">
                            <div class="avatar"><i class="fas fa-user"></i></div>
                            <span>Admin</span>
                            <i class="fas fa-chevron-down" style="font-size: 0.75rem; color: #8c8d99;"></i>
                        </div>
                        <div class="dropdown-menu" id="userDropdown">
                            <a href="#"><i class="fas fa-user-cog"></i> Profile Settings</a>
                            <a href="admin-logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
                        </div>
                    </div>
                </div>
            </header>

            <div class="content-area">
                <!-- Welcome Banner -->
                <div class="banner-card">
                    <div class="banner-text">
                        <h2>User Management 👋</h2>
                        <p>Control user roles, permissions, and system access levels.</p>
                        <button class="btn-amber" id="openAddUserModal">
                            <i class="fas fa-plus"></i> Add New User
                        </button>
                    </div>
                </div>

                <!-- Users Table Card -->
                <div class="card">
                    <div class="card-header">
                        <h3>Active Users</h3>
                    </div>

                    <div style="overflow-x: auto;">
                        <table class="data-table" id="usersTable">
                            <thead>
                                <tr>
                                    <th>User</th>
                                    <th>Email</th>
                                    <th>Role</th>
                                    <th>Status</th>
                                    <th style="text-align: right;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
</tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- ADD USER MODAL -->
    <div class="modal-overlay" id="addUserModal">
        <div class="modal">
            <div class="modal-header">
                <h3>Add New User</h3>
                <button class="close-modal" id="closeAddUserModal"><i class="fas fa-times"></i></button>
            </div>
            <form id="addUserForm">
                <div class="form-group">
                    <label>Full Name</label>
                    <input type="text" id="userName" placeholder="e.g. Alex Johnson" required>
                </div>
                <div class="form-group">
                    <label>Email Address</label>
                    <input type="email" id="userEmail" placeholder="e.g. alex@example.com" required>
                </div>
                <div class="form-group">
                    <label>Role</label>
                    <select id="userRole">
                        <option value="user">User</option>
                        <option value="admin">Administrator</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" id="userPassword" placeholder="At least 8 characters">
                    <small style="color:#6b7280; font-size:12px;">Leave blank when editing to keep the current password.</small>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-secondary" id="cancelAddUserModal">Cancel</button>
                    <button type="submit" class="btn-amber">Add User</button>
                </div>
            </form>
        </div>
    </div>

    <div class="toast" id="toast" style="position:fixed;bottom:25px;right:25px;background:#111827;color:#fff;padding:14px 20px;border-radius:10px;font-size:14px;opacity:0;pointer-events:none;transition:.25s;z-index:2000;"><span id="toastMsg"></span></div>

    <script>const LOGIN_PAGE = 'admin-login.php';</script>
    <script src="../assets/js/api.js"></script>
    <script>
        // Helper function
        function id(elementId) {
            return document.getElementById(elementId);
        }

        let editingId = null;   // null = adding a new user, otherwise = id being edited

        // 1. NOTIFICATION DROPDOWN TOGGLE
        const notificationBtn = id('notificationBtn');
        const notificationDropdown = id('notificationDropdown');
        const notificationBadge = id('notificationBadge');

        notificationBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            userDropdown.classList.remove('show'); // close user dropdown if open
            notificationDropdown.classList.toggle('show');

            // Clear badge on click
            if (notificationBadge) {
                notificationBadge.style.display = 'none';
            }
        });

        // 2. ADMIN PROFILE DROPDOWN TOGGLE
        const userProfileBtn = id('userProfileBtn');
        const userDropdown = id('userDropdown');

        userProfileBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            notificationDropdown.classList.remove('show'); // close notification dropdown if open
            userDropdown.classList.toggle('show');
        });

        // Close dropdowns when clicking outside
        window.addEventListener('click', () => {
            notificationDropdown.classList.remove('show');
            userDropdown.classList.remove('show');
        });

        // 3. ADD USER MODAL TOGGLE & SUBMIT
        const addUserModal = id('addUserModal');
        const openAddUserModal = id('openAddUserModal');
        const closeAddUserModal = id('closeAddUserModal');
        const cancelAddUserModal = id('cancelAddUserModal');
        const addUserForm = id('addUserForm');

        function toggleModal(show) {
            if (show) {
                addUserModal.classList.add('show');
            } else {
                addUserModal.classList.remove('show');
                addUserForm.reset();
                editingId = null;
                addUserModal.querySelector('.modal-header h3').textContent = 'Add New User';
            }
        }

        openAddUserModal.addEventListener('click', () => {
            editingId = null;
            addUserModal.querySelector('.modal-header h3').textContent = 'Add New User';
            toggleModal(true);
        });
        closeAddUserModal.addEventListener('click', () => toggleModal(false));
        cancelAddUserModal.addEventListener('click', () => toggleModal(false));

        // 4. LOAD USERS FROM THE DATABASE
        async function renderUsers() {
            const tbody = document.querySelector('#usersTable tbody');

            try {
                const users = await apiGet('users');

                tbody.innerHTML = users.length ? users.map(u => {
                    const initials = (u.name || 'U').split(' ').map(n => n[0]).join('').toUpperCase().substring(0, 2) || 'U';
                    const roleLabel = u.role === 'admin' ? 'Administrator' : 'User';

                    return `
                    <tr data-id="${u.id}">
                        <td>
                            <div class="user-cell">
                                <div class="user-avatar-small">${escapeHtml(initials)}</div>
                                <span>${escapeHtml(u.name)}</span>
                            </div>
                        </td>
                        <td>${escapeHtml(u.email)}</td>
                        <td>${roleLabel}</td>
                        <td><span class="status-badge">${escapeHtml(u.status || 'Active')}</span></td>
                        <td style="text-align: right;">
                            <button class="action-btn" onclick="editUser(${u.id})"><i class="fas fa-edit"></i></button>
                            <button class="action-btn delete" onclick="deleteUser(${u.id})"><i class="fas fa-trash"></i></button>
                        </td>
                    </tr>`;
                }).join('') : `<tr><td colspan="5" style="text-align:center;padding:30px;color:#9ca3af;">No users found</td></tr>`;

            } catch(err){
                tbody.innerHTML = `<tr><td colspan="5" style="text-align:center;padding:30px;color:#9ca3af;">${escapeHtml(err.message)}</td></tr>`;
            }
        }

        // Submit form - creates or updates in the database
        addUserForm.addEventListener('submit', async (e) => {
            e.preventDefault();

            const payload = {
                action: editingId ? 'update' : 'create',
                name: id('userName').value.trim(),
                email: id('userEmail').value.trim(),
                role: id('userRole').value,
                password: id('userPassword').value
            };

            if (editingId) payload.id = editingId;

            try {
                await apiPost('users', payload);
                showMessage(editingId ? 'User updated successfully.' : 'User added successfully.');
                toggleModal(false);
                renderUsers();
            } catch(err){
                showMessage(err.message, true);
            }
        });

        // 5. ACTION FUNCTIONS
        async function deleteUser(userId) {
            if (!confirm('Are you sure you want to delete this user?')) return;

            try {
                await apiPost('users', { action:'delete', id: userId });
                showMessage('User deleted successfully.');
                renderUsers();
            } catch(err){
                showMessage(err.message, true);
            }
        }

        async function editUser(userId) {
            try {
                const users = await apiGet('users');
                const user = users.find(u => String(u.id) === String(userId));
                if (!user) return;

                editingId = userId;
                addUserModal.querySelector('.modal-header h3').textContent = 'Edit User';
                id('userName').value = user.name;
                id('userEmail').value = user.email;
                id('userRole').value = user.role;
                id('userPassword').value = '';

                toggleModal(true);

            } catch(err){
                showMessage(err.message, true);
            }
        }

        // 6. LIVE NOTIFICATION BADGE
        async function refreshBadge(){
            try {
                const result = await apiGet('notifications', { action:'unread_count' });
                if (notificationBadge) {
                    notificationBadge.textContent = result.count;
                    notificationBadge.style.display = result.count > 0 ? '' : 'none';
                }
            } catch(err){
                // badge is not critical - ignore
            }
        }

        renderUsers();
        refreshBadge();
    </script>
</body>
</html>
