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
    <title>IMS - Settings</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@2.44.0/tabler-icons.min.css">
    <style>
        :root {
            --gold: #F5A623;
            --gold-dark: #E0940F;
            --gold-light: #FDF1DA;
            --bg: #F7F8FA;
            --card: #FFFFFF;
            --border: #EAECEF;
            --text-primary: #1A1D23;
            --text-secondary: #6B7280;
            --text-muted: #9CA3AF;
            --green: #16A34A;
            --red: #DC2626;
            --sidebar-w: 250px;
            --radius: 12px;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            background: var(--bg);
            color: var(--text-primary);
            
            min-height: 100vh;
        }

        /* ---------- Sidebar ---------- */
        .sidebar {
            width: var(--sidebar-w);
            background: var(--card);
            border-right: 1px solid var(--border);
            padding: 24px 16px;
            display: flex;
            flex-direction: column;
            position: sticky;
            top: 0;
            height: 100vh;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 0 8px 24px;
        }

        .logo-icon {
            width: 36px;
            height: 36px;
            background: var(--gold);
            border-radius: 9px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            font-size: 18px;
        }

        .logo-text h1 {
            font-size: 16px;
            font-weight: 700;
            line-height: 1.1;
        }

        .logo-text p {
            font-size: 11px;
            color: var(--text-muted);
        }

        .nav {
            display: flex;
            flex-direction: column;
            gap: 4px;
        }

        .nav a {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 11px 12px;
            border-radius: 8px;
            text-decoration: none;
            color: var(--text-secondary);
            font-size: 14px;
            font-weight: 500;
            transition: background .15s, color .15s;
        }

        .nav a i {
            font-size: 18px;
            width: 18px;
            text-align: center;
        }

        .nav a:hover {
            background: var(--gold-light);
            color: var(--gold-dark);
        }

        .nav a.active {
            background: var(--gold);
            color: #fff;
        }

        .nav-divider {
            height: 1px;
            background: var(--border);
            margin: 16px 8px;
        }

        .logout {
            margin-top: auto;
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 11px 12px;
            border-radius: 8px;
            color: var(--text-secondary);
            font-size: 14px;
            font-weight: 500;
            text-decoration: none;
        }

        .logout:hover {
            background: var(--gold-light);
            color: var(--gold-dark);
        }

        /* ---------- Main ---------- */
        .main {
            flex: 1;
            padding: 24px 32px 40px;
            max-width: 1100px;
        }

        .header {
            display: flex;
            align-items: center;
            gap: 24px;
            margin-bottom: 28px;
        }

        .search {
            flex: 1;
            display: flex;
            align-items: center;
            gap: 10px;
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 10px;
            padding: 10px 16px;
            color: var(--text-muted);
            font-size: 14px;
        }

        .header-actions {
            display: flex;
            align-items: center;
            gap: 18px;
        }

        .bell-wrap {
            position: relative;
        }

        .bell {
            position: relative;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: var(--card);
            border: 1px solid var(--border);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--text-secondary);
            font-size: 18px;
            cursor: pointer;
        }

        .bell:hover {
            background: var(--gold-light);
            color: var(--gold-dark);
        }

        .bell .badge {
            position: absolute;
            top: -4px;
            right: -4px;
            background: var(--gold);
            color: #fff;
            font-size: 10px;
            font-weight: 700;
            border-radius: 50%;
            width: 17px;
            height: 17px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .bell .badge.hidden {
            display: none;
        }

        .notif-dropdown {
            position: absolute;
            top: 50px;
            right: 0;
            width: 320px;
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 14px;
            box-shadow: 0 12px 30px rgba(0, 0, 0, .12);
            opacity: 0;
            visibility: hidden;
            transform: translateY(-8px);
            transition: .18s;
            z-index: 50;
            overflow: hidden;
        }

        .notif-dropdown.open {
            opacity: 1;
            visibility: visible;
            transform: translateY(0);
        }

        .notif-dropdown-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 14px 16px;
            border-bottom: 1px solid var(--border);
        }

        .notif-dropdown-head h4 {
            font-size: 14px;
            font-weight: 700;
        }

        .notif-dropdown-head button {
            background: none;
            border: none;
            color: var(--gold-dark);
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
        }

        .notif-list {
            max-height: 280px;
            overflow-y: auto;
        }

        .notif-item {
            display: flex;
            gap: 12px;
            padding: 12px 16px;
            border-bottom: 1px solid var(--border);
            cursor: pointer;
            transition: background .15s;
        }

        .notif-item:last-child {
            border-bottom: none;
        }

        .notif-item:hover {
            background: var(--bg);
        }

        .notif-item.unread {
            background: #FFFBF2;
        }

        .notif-icon {
            width: 32px;
            height: 32px;
            border-radius: 8px;
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
        }

        .notif-icon.low {
            background: #FFF3CD;
            color: var(--gold-dark);
        }

        .notif-icon.order {
            background: #DBEAFE;
            color: #2563EB;
        }

        .notif-icon.success {
            background: #DCFCE7;
            color: var(--green);
        }

        .notif-text h5 {
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 2px;
        }

        .notif-text p {
            font-size: 12px;
            color: var(--text-secondary);
            line-height: 1.3;
        }

        .notif-text span {
            font-size: 11px;
            color: var(--text-muted);
        }

        .notif-view-all {
            display: block;
            text-align: center;
            padding: 12px;
            font-size: 13px;
            font-weight: 600;
            color: var(--gold-dark);
            text-decoration: none;
            border-top: 1px solid var(--border);
        }

        .notif-view-all:hover {
            background: var(--gold-light);
        }

        .notif-empty {
            padding: 30px 16px;
            text-align: center;
            color: var(--text-muted);
            font-size: 13px;
        }

        .avatar {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            background: var(--gold-light);
            color: var(--gold-dark);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            overflow: hidden;
            text-decoration: none;
            cursor: pointer;
            transition: background .15s, transform .1s;
        }

        .avatar:hover {
            background: var(--gold);
            color: #fff;
            transform: scale(1.05);
        }

        .avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .page-title {
            margin-bottom: 24px;
        }

        .page-title h1 {
            font-size: 26px;
            font-weight: 700;
        }

        .page-title p {
            color: var(--text-secondary);
            font-size: 14px;
            margin-top: 4px;
        }

        .panel {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 24px;
            margin-bottom: 20px;
        }

        .panel-head {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 18px;
        }

        .panel-head i {
            font-size: 20px;
            color: var(--gold-dark);
        }

        .panel-head h3 {
            font-size: 16px;
            font-weight: 700;
        }

        .panel-head p {
            font-size: 12px;
            color: var(--text-muted);
            margin-top: 2px;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
            margin-bottom: 14px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .form-group.full {
            grid-column: 1 / -1;
        }

        .form-group label {
            font-size: 13px;
            font-weight: 600;
            color: var(--text-secondary);
        }

        .form-group input,
        .form-group select {
            padding: 11px 13px;
            border: 1px solid var(--border);
            border-radius: 9px;
            font-size: 14px;
            outline: none;
            transition: border-color .15s;
        }

        .form-group input:focus,
        .form-group select:focus {
            border-color: var(--gold);
        }

        .profile-row {
            display: flex;
            align-items: center;
            gap: 20px;
            margin-bottom: 20px;
        }

        .profile-avatar {
            width: 76px;
            height: 76px;
            border-radius: 50%;
            background: var(--gold-light);
            color: var(--gold-dark);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 32px;
            overflow: hidden;
            flex-shrink: 0;
        }

        .profile-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .upload-btn {
            background: var(--gold-light);
            color: var(--gold-dark);
            border: 1px solid var(--gold);
            padding: 9px 16px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            display: inline-block;
        }

        .upload-btn:hover {
            background: var(--gold);
            color: #fff;
        }

        input[type="file"] {
            display: none;
        }

        .btn-primary {
            background: var(--gold);
            color: #fff;
            border: none;
            padding: 11px 20px;
            border-radius: 9px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: background .15s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-primary:hover {
            background: var(--gold-dark);
        }

        .btn-outline {
            background: #fff;
            color: var(--text-secondary);
            border: 1px solid var(--border);
            padding: 11px 20px;
            border-radius: 9px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
        }

        .btn-outline:hover {
            background: var(--bg);
        }

        .btn-danger {
            background: #fff;
            color: var(--red);
            border: 1px solid #FCA5A5;
            padding: 11px 20px;
            border-radius: 9px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
        }

        .btn-danger:hover {
            background: #FEF2F2;
        }

        .toggle-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 14px 0;
            border-bottom: 1px solid var(--border);
        }

        .toggle-row:last-child {
            border-bottom: none;
        }

        .toggle-info h4 {
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 3px;
        }

        .toggle-info p {
            font-size: 12px;
            color: var(--text-muted);
        }

        .switch {
            position: relative;
            width: 44px;
            height: 24px;
            flex-shrink: 0;
        }

        .switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }

        .slider {
            position: absolute;
            cursor: pointer;
            inset: 0;
            background: #D1D5DB;
            border-radius: 24px;
            transition: .2s;
        }

        .slider:before {
            content: '';
            position: absolute;
            height: 18px;
            width: 18px;
            left: 3px;
            bottom: 3px;
            background: #fff;
            border-radius: 50%;
            transition: .2s;
        }

        .switch input:checked+.slider {
            background: var(--gold);
        }

        .switch input:checked+.slider:before {
            transform: translateX(20px);
        }

        .actions-row {
            display: flex;
            gap: 12px;
            margin-top: 18px;
        }

        .toast {
            position: fixed;
            bottom: 24px;
            right: 24px;
            background: var(--text-primary);
            color: #fff;
            padding: 13px 20px;
            border-radius: 10px;
            font-size: 14px;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 10px;
            box-shadow: 0 8px 20px rgba(0, 0, 0, .15);
            transform: translateY(20px);
            opacity: 0;
            pointer-events: none;
            transition: .25s;
            z-index: 100;
        }

        .toast.show {
            transform: translateY(0);
            opacity: 1;
        }

        .toast.error {
            background: #DC2626;
        }

        .toast i {
            color: var(--gold);
        }

        .toast.error i {
            color: #fff;
        }

        .field-error {
            font-size: 12px;
            color: var(--red);
            min-height: 14px;
        }

        .danger-zone {
            border-color: #FCA5A5;
        }

        .danger-zone .panel-head i {
            color: var(--red);
        }

        @media (max-width: 980px) {
            .sidebar {
                display: none;
            }

            .form-row {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>
<?php $activePage = 'setting'; include '../includes/staff-sidebar.php'; ?>


    <!-- Sidebar -->

    <!-- Main -->
    <main class="main">

        <div class="header">
            <div class="search"><i class="ti ti-search"></i><span>Search products, categories...</span></div>
            <div class="header-actions">
                <div class="bell-wrap">
                    <button class="bell" id="bellBtn" aria-label="Notifications">
                        <i class="ti ti-bell"></i>
                        <span class="badge" id="bellBadge">3</span>
                    </button>
                    <div class="notif-dropdown" id="notifDropdown">
                        <div class="notif-dropdown-head">
                            <h4>Notifications</h4>
                            <button id="markAllReadBtn">Mark all read</button>
                        </div>
                        <div class="notif-list" id="notifList"></div>
                        <a href="notification.php" class="notif-view-all">View all notifications</a>
                    </div>
                </div>
                <a href="userlogin.php" class="avatar" id="headerAvatar" title="Go to Login / Account"><i
                        class="ti ti-user"></i></a>
            </div>
        </div>

        <div class="page-title">
            <h1>Settings</h1>
            <p>Manage your profile, security and notification preferences.</p>
        </div>

        <!-- PROFILE -->
        <div class="panel">
            <div class="panel-head">
                <i class="ti ti-user-circle"></i>
                <div>
                    <h3>Profile Information</h3>
                    <p>Update your personal details and photo.</p>
                </div>
            </div>

            <div class="profile-row">
                <div class="profile-avatar" id="profileAvatar"><i class="ti ti-user"></i></div>
                <div>
                    <label for="avatarInput" class="upload-btn"><i class="ti ti-camera"></i> Change Photo</label>
                    <input type="file" id="avatarInput" accept="image/*">
                    <div style="font-size:12px;color:var(--text-muted);margin-top:8px;">JPG or PNG, max 2MB.</div>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>Full Name</label>
                    <input type="text" id="profName" placeholder="Your name">
                </div>
                <div class="form-group">
                    <label>Email Address</label>
                    <input type="email" id="profEmail" placeholder="you@example.com">
                </div>
                <div class="form-group">
                    <label>Phone Number</label>
                    <input type="text" id="profPhone" placeholder="+977 98XXXXXXXX">
                </div>
                <div class="form-group">
                    <label>Role</label>
                    <select id="profRole">
                        <option>Inventory Manager</option>
                        <option>Staff</option>
                        <option>Administrator</option>
                        <option>Supplier</option>
                    </select>
                </div>
            </div>

            <div class="actions-row">
                <button class="btn-primary" id="saveProfileBtn"><i class="ti ti-device-floppy"></i> Save
                    Changes</button>
            </div>
        </div>

        <!-- PASSWORD -->
        <div class="panel">
            <div class="panel-head">
                <i class="ti ti-lock"></i>
                <div>
                    <h3>Change Password</h3>
                    <p>Choose a strong password you don't use elsewhere.</p>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group full">
                    <label>Current Password</label>
                    <input type="password" id="currentPass" placeholder="Enter current password">
                </div>
                <div class="form-group">
                    <label>New Password</label>
                    <input type="password" id="newPass" placeholder="Min 8 characters">
                </div>
                <div class="form-group">
                    <label>Confirm New Password</label>
                    <input type="password" id="confirmPass" placeholder="Re-enter new password">
                </div>
            </div>
            <div class="field-error" id="passError"></div>

            <div class="actions-row">
                <button class="btn-primary" id="updatePassBtn"><i class="ti ti-shield-check"></i> Update
                    Password</button>
            </div>
        </div>

        <!-- NOTIFICATIONS -->
        <div class="panel">
            <div class="panel-head">
                <i class="ti ti-bell-ringing"></i>
                <div>
                    <h3>Notification Preferences</h3>
                    <p>Choose what you want to be notified about.</p>
                </div>
            </div>

            <div class="toggle-row">
                <div class="toggle-info">
                    <h4>Low Stock Alerts</h4>
                    <p>Get notified when a product drops below threshold.</p>
                </div>
                <label class="switch"><input type="checkbox" id="toggleLowStock" checked><span
                        class="slider"></span></label>
            </div>

            <div class="toggle-row">
                <div class="toggle-info">
                    <h4>Order Updates</h4>
                    <p>Alerts for new, pending and completed orders.</p>
                </div>
                <label class="switch"><input type="checkbox" id="toggleOrders" checked><span
                        class="slider"></span></label>
            </div>

            <div class="toggle-row">
                <div class="toggle-info">
                    <h4>Report Generation</h4>
                    <p>Notify when monthly reports are ready.</p>
                </div>
                <label class="switch"><input type="checkbox" id="toggleReports" checked><span
                        class="slider"></span></label>
            </div>

            <div class="toggle-row">
                <div class="toggle-info">
                    <h4>Email Notifications</h4>
                    <p>Also send a copy of alerts to your email.</p>
                </div>
                <label class="switch"><input type="checkbox" id="toggleEmail"><span class="slider"></span></label>
            </div>
        </div>

        <!-- DANGER ZONE -->
        <div class="panel danger-zone">
            <div class="panel-head">
                <i class="ti ti-alert-triangle"></i>
                <div>
                    <h3>Danger Zone</h3>
                    <p>These actions are permanent and cannot be undone.</p>
                </div>
            </div>
            <div class="actions-row">
                <button class="btn-outline" id="resetSettingsBtn"><i class="ti ti-refresh"></i> Reset Settings to
                    Default</button>
                <button class="btn-danger" id="deleteAccountBtn"><i class="ti ti-trash"></i> Delete Account</button>
            </div>
        </div>

    </main>

    <div class="toast" id="toast"><i class="ti ti-check"></i><span id="toastMsg">Saved</span></div>

    <script>const LOGIN_PAGE = 'userlogin.php';</script>
    <script src="../assets/js/api.js"></script>
    <script>
        // Settings and notifications are stored in the database.

        let state = {
            profile: { name: "User", email: "", phone: "", role: "Inventory Manager", avatar: "" },
            notifications: { lowStock: true, orders: true, reports: true, email: false }
        };

        let alerts = [];

        function showToast(msg, isError) {
            const toast = document.getElementById('toast');
            const toastMsg = document.getElementById('toastMsg');
            toast.classList.toggle('error', !!isError);
            toastMsg.textContent = msg;
            toast.classList.add('show');
            clearTimeout(window._toastTimer);
            window._toastTimer = setTimeout(() => toast.classList.remove('show'), 2600);
        }

        /* Read everything from the database */
        async function loadState() {
            try {
                const settings = await apiGet('settings', { action: 'get' });

                state.profile.name = settings.profile.name;
                state.profile.email = settings.profile.email;
                state.profile.phone = settings.profile.phone;
                state.profile.avatar = settings.profile.avatar || '';
                state.notifications = settings.notifications;

            } catch (err) {
                showToast(err.message, true);
            }

            try {
                alerts = await apiGet('notifications');
            } catch (err) {
                alerts = [];
            }

            renderState();
            renderAlerts();
        }

        function renderState() {
            document.getElementById('profName').value = state.profile.name;
            document.getElementById('profEmail').value = state.profile.email;
            document.getElementById('profPhone').value = state.profile.phone;

            document.getElementById('toggleLowStock').checked = state.notifications.lowStock;
            document.getElementById('toggleOrders').checked = state.notifications.orders;
            document.getElementById('toggleReports').checked = state.notifications.reports;
            document.getElementById('toggleEmail').checked = state.notifications.email;

            renderAvatar();
        }

        function iconForType(type) {
            if (type === 'low') return 'ti-alert-triangle';
            if (type === 'order') return 'ti-shopping-cart';
            if (type === 'success') return 'ti-circle-check';
            return 'ti-file-text';
        }

        function renderAlerts() {
            const list = document.getElementById('notifList');
            const badge = document.getElementById('bellBadge');
            if (!list) return;

            const unread = alerts.filter(a => !a.is_read).length;

            if (badge) {
                badge.textContent = unread;
                badge.style.display = unread > 0 ? '' : 'none';
            }

            list.innerHTML = alerts.length ? alerts.map(a => `
                <div class="notif-item ${a.is_read ? '' : 'unread'}" id="${a.id}">
                    <i class="ti ${iconForType(a.type)}"></i>
                    <div>
                        <strong>${escapeHtml(a.title)}</strong>
                        <p>${escapeHtml(a.message)}</p>
                        <small>${escapeHtml(a.time_label)}</small>
                    </div>
                </div>
            `).join('') : '<p style="padding:15px;color:#9ca3af;">No notifications</p>';
        }

        const markAllBtn = document.getElementById('markAllReadBtn');
        if (markAllBtn) {
            markAllBtn.addEventListener('click', async () => {
                try {
                    await apiPost('notifications', { action: 'mark_all_read' });
                    alerts = await apiGet('notifications');
                    renderAlerts();
                    showToast('All notifications marked as read');
                } catch (err) {
                    showToast(err.message, true);
                }
            });
        }

        function renderAvatar() {
            const initials = (state.profile.name || "U").trim().charAt(0).toUpperCase();
            const headerAv = document.getElementById('headerAvatar');
            const profAv = document.getElementById('profileAvatar');

            if (state.profile.avatar) {
                headerAv.innerHTML = `<img src="${escapeHtml(state.profile.avatar)}">`;
                profAv.innerHTML = `<img src="${escapeHtml(state.profile.avatar)}">`;
            } else {
                headerAv.innerHTML = `<span>${escapeHtml(initials)}</span>`;
                profAv.innerHTML = `<span>${escapeHtml(initials)}</span>`;
            }
        }

        // --- Profile save ---
        document.getElementById('saveProfileBtn').addEventListener('click', async () => {
            try {
                await apiPost('settings', {
                    action: 'save_profile',
                    name: document.getElementById('profName').value.trim() || "User",
                    email: document.getElementById('profEmail').value.trim(),
                    phone: document.getElementById('profPhone').value.trim()
                });

                state.profile.name = document.getElementById('profName').value.trim() || "User";
                renderAvatar();
                showToast('Profile updated successfully');

            } catch (err) {
                showToast(err.message, true);
            }
        });

        // --- Avatar upload - the file is stored on the server ---
        document.getElementById('avatarInput').addEventListener('change', async function () {
            const file = this.files[0];
            if (!file) return;

            if (file.size > 2 * 1024 * 1024) {
                showToast('Image must be under 2MB', true);
                return;
            }

            const formData = new FormData();
            formData.append('avatar', file);

            try {
                const response = await fetch('../api/upload.php', {
                    method: 'POST',
                    credentials: 'same-origin',
                    body: formData
                });
                const result = await response.json();

                if (!result.success) throw new Error(result.message);

                state.profile.avatar = result.data.path;
                renderAvatar();
                showToast('Photo updated');

            } catch (err) {
                showToast(err.message, true);
            }
        });

        // --- Password update ---
        document.getElementById('updatePassBtn').addEventListener('click', async () => {
            const current = document.getElementById('currentPass').value;
            const next = document.getElementById('newPass').value;
            const confirmValue = document.getElementById('confirmPass').value;
            const errorBox = document.getElementById('passError');
            errorBox.textContent = '';

            if (!current || !next || !confirmValue) {
                errorBox.textContent = 'Please fill in all password fields.';
                return;
            }
            if (next.length < 8) {
                errorBox.textContent = 'New password must be at least 8 characters.';
                return;
            }
            if (next !== confirmValue) {
                errorBox.textContent = 'New password and confirmation do not match.';
                return;
            }

            try {
                await apiPost('settings', {
                    action: 'change_password',
                    current_password: current,
                    new_password: next
                });

                document.getElementById('currentPass').value = '';
                document.getElementById('newPass').value = '';
                document.getElementById('confirmPass').value = '';
                showToast('Password updated successfully');

            } catch (err) {
                errorBox.textContent = err.message;
            }
        });

        // --- Notification toggles ---
        async function saveToggles() {
            try {
                await apiPost('settings', {
                    action: 'save_notifications',
                    lowStock: document.getElementById('toggleLowStock').checked,
                    orders: document.getElementById('toggleOrders').checked,
                    reports: document.getElementById('toggleReports').checked,
                    email: document.getElementById('toggleEmail').checked
                });
            } catch (err) {
                showToast(err.message, true);
            }
        }

        function wireToggle(id, key) {
            document.getElementById(id).addEventListener('change', async (e) => {
                state.notifications[key] = e.target.checked;
                await saveToggles();
                showToast(e.target.checked ? 'Notification enabled' : 'Notification disabled');
            });
        }
        wireToggle('toggleLowStock', 'lowStock');
        wireToggle('toggleOrders', 'orders');
        wireToggle('toggleReports', 'reports');
        wireToggle('toggleEmail', 'email');

        // --- Reset settings ---
        document.getElementById('resetSettingsBtn').addEventListener('click', async () => {
            if (!confirm('Reset all settings to default values? This cannot be undone.')) return;

            try {
                await apiPost('settings', { action: 'reset' });
                await loadState();
                showToast('Settings reset to default');
            } catch (err) {
                showToast(err.message, true);
            }
        });

        // --- Delete account ---
        document.getElementById('deleteAccountBtn').addEventListener('click', async () => {
            const sure = confirm('Are you absolutely sure you want to delete your account? This action is permanent.');
            if (!sure) return;

            const typed = prompt('Type DELETE to confirm account deletion:');
            if (typed !== 'DELETE') {
                showToast('Account deletion cancelled', true);
                return;
            }

            try {
                await apiPost('settings', { action: 'delete_account' });
                showToast('Account deleted. Redirecting...');
                setTimeout(() => { window.location.href = 'userlogin.php'; }, 1500);
            } catch (err) {
                showToast(err.message, true);
            }
        });

        loadState();
    </script>

</body>

</html>
