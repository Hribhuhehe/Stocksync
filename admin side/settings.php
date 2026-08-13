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
<title>StockSync - Settings</title>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

<style>
*{
    margin:0;
    padding:0;
    box-sizing:border-box;
    font-family:'Segoe UI',sans-serif;
}

body{
    background:#f5f5f5;
    display:flex;
}

/* Sidebar */

.sidebar{
    width:260px;
    height:100vh;
    background:#fff;
    border-right:1px solid #e5e5e5;
    position:fixed;
    padding:20px;
}

.logo{
    font-size:28px;
    font-weight:700;
    color:#e6a11b;
    margin-bottom:30px;
}

.logo span{
    color:#111827;
}

.sidebar ul{
    list-style:none;
}

.sidebar ul li{
    margin-bottom:10px;
}

.sidebar ul li a{
    display:flex;
    align-items:center;
    gap:12px;
    text-decoration:none;
    color:#64748b;
    padding:12px 15px;
    border-radius:12px;
    transition:.3s;
}

.sidebar ul li a:hover,
.sidebar ul li.active a{
    background:#f3e8c8;
    color:#e6a11b;
}

/* Main */

.main{
    margin-left:260px;
    width:100%;
    padding:30px;
}

.container{
    max-width:1200px;
    margin:auto;
}

.header{
    margin-bottom:25px;
}

.header h2{
    color:#1f2937;
}

/* Cards */

.settings-grid{
    display:grid;
    grid-template-columns:repeat(auto-fit,minmax(350px,1fr));
    gap:20px;
}

.card{
    background:white;
    padding:25px;
    border-radius:20px;
    box-shadow:0 2px 10px rgba(0,0,0,0.05);
}

.card h3{
    color:#111827;
    margin-bottom:20px;
}

.form-group{
    margin-bottom:15px;
}

.form-group label{
    display:block;
    margin-bottom:6px;
    font-weight:600;
    color:#374151;
}

.form-group input,
.form-group select,
.form-group textarea{
    width:100%;
    padding:12px;
    border:1px solid #d1d5db;
    border-radius:10px;
    outline:none;
    font-family:inherit;
}

.form-group input:focus,
.form-group select:focus,
.form-group textarea:focus{
    border-color:#e6a11b;
    box-shadow:0 0 0 3px rgba(230,161,27,0.15);
}

.form-group textarea{
    resize:none;
    height:100px;
}

.form-hint{
    font-size:12px;
    color:#9ca3af;
    margin-top:4px;
}

.btn{
    background:#e6a11b;
    color:white;
    border:none;
    padding:12px 20px;
    border-radius:10px;
    cursor:pointer;
    font-weight:600;
    margin-top:10px;
    display:inline-flex;
    align-items:center;
    gap:8px;
}

.btn:hover{
    background:#d18f0f;
}

.btn:disabled{
    background:#f0c674;
    cursor:default;
}

/* Toggle Switch */

.switch{
    position:relative;
    display:inline-block;
    width:55px;
    height:28px;
}

.switch input{
    opacity:0;
    width:0;
    height:0;
}

.slider{
    position:absolute;
    cursor:pointer;
    top:0;
    left:0;
    right:0;
    bottom:0;
    background:#ccc;
    border-radius:30px;
    transition:.4s;
}

.slider:before{
    position:absolute;
    content:"";
    height:22px;
    width:22px;
    left:3px;
    bottom:3px;
    background:white;
    border-radius:50%;
    transition:.4s;
}

input:checked + .slider{
    background:#e6a11b;
}

input:checked + .slider:before{
    transform:translateX(27px);
}

.setting-row{
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-bottom:15px;
}

/* Toast */

.toast{
    position:fixed;
    bottom:26px;
    right:26px;
    background:#1f2937;
    color:#fff;
    padding:14px 20px;
    border-radius:12px;
    font-size:14px;
    font-weight:600;
    display:flex;
    align-items:center;
    gap:10px;
    box-shadow:0 10px 30px rgba(0,0,0,0.2);
    transform:translateY(20px);
    opacity:0;
    pointer-events:none;
    transition:.25s ease;
    z-index:2000;
}

.toast.show{
    transform:translateY(0);
    opacity:1;
}

.toast i{
    color:#4ade80;
}

/* Responsive */

@media(max-width:768px){
    .sidebar{
        display:none;
    }

    .main{
        margin-left:0;
        padding:15px;
    }
}
</style>
</head>
<body>
<?php $activePage = 'settings'; include '../includes/admin-sidebar.php'; ?>

<!-- Main Content -->

<div class="main">

<div class="container">

    <div class="header">
        <h2>Settings</h2>
    </div>

    <div class="settings-grid">

        <!-- Company Settings -->

        <div class="card">
            <h3><i class="fas fa-building"></i> Company Settings</h3>

            <form id="companyForm" onsubmit="return saveCompany(event)">

                <div class="form-group">
                    <label for="companyName">Company Name</label>
                    <input type="text" id="companyName" value="StockSync Pvt. Ltd." required>
                </div>

                <div class="form-group">
                    <label for="companyEmail">Email Address</label>
                    <input type="email" id="companyEmail" value="info@stocksync.com" required>
                </div>

                <div class="form-group">
                    <label for="companyPhone">Phone Number</label>
                    <input type="text" id="companyPhone" value="+977-9800000000" required>
                </div>

                <div class="form-group">
                    <label for="companyAddress">Address</label>
                    <textarea id="companyAddress">Kathmandu, Nepal</textarea>
                </div>

                <button type="submit" class="btn" id="companyBtn"><i class="fas fa-save"></i> Save Changes</button>
            </form>
        </div>

        <!-- Account Settings -->

        <div class="card">
            <h3><i class="fas fa-user-cog"></i> Account Settings</h3>

            <form id="accountForm" onsubmit="return saveAccount(event)">

                <div class="form-group">
                    <label for="accountUsername">Username</label>
                    <input type="text" id="accountUsername" value="admin" required>
                </div>

                <div class="form-group">
                    <label for="accountEmail">Email</label>
                    <input type="email" id="accountEmail" value="admin@stocksync.com" required>
                </div>

                <div class="form-group">
                    <label for="accountPassword">New Password</label>
                    <input type="password" id="accountPassword" placeholder="Enter new password">
                    <div class="form-hint">Leave blank to keep your current password.</div>
                </div>

                <button type="submit" class="btn" id="accountBtn"><i class="fas fa-save"></i> Update Account</button>
            </form>
        </div>

        <!-- Notification Settings -->

        <div class="card">
            <h3><i class="fas fa-bell"></i> Notifications</h3>

            <form id="notifForm" onsubmit="return saveNotifications(event)">

                <div class="setting-row">
                    <span>Email Notifications</span>
                    <label class="switch">
                        <input type="checkbox" id="notifEmail" checked>
                        <span class="slider"></span>
                    </label>
                </div>

                <div class="setting-row">
                    <span>Low Stock Alerts</span>
                    <label class="switch">
                        <input type="checkbox" id="notifLowStock" checked>
                        <span class="slider"></span>
                    </label>
                </div>

                <div class="setting-row">
                    <span>Order Notifications</span>
                    <label class="switch">
                        <input type="checkbox" id="notifOrders" checked>
                        <span class="slider"></span>
                    </label>
                </div>

                <div class="setting-row">
                    <span>Supplier Updates</span>
                    <label class="switch">
                        <input type="checkbox" id="notifSuppliers">
                        <span class="slider"></span>
                    </label>
                </div>

                <button type="submit" class="btn" id="notifBtn"><i class="fas fa-save"></i> Save Preferences</button>
            </form>
        </div>

        <!-- System Settings -->

        <div class="card">
            <h3><i class="fas fa-cogs"></i> System Settings</h3>

            <form id="systemForm" onsubmit="return saveSystem(event)">

                <div class="form-group">
                    <label for="systemCurrency">Currency</label>
                    <select id="systemCurrency">
                        <option>Nepalese Rupee (NPR)</option>
                        <option>US Dollar (USD)</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="systemLanguage">Language</label>
                    <select id="systemLanguage">
                        <option>English</option>
                        <option>Nepali</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="systemTimezone">Timezone</label>
                    <select id="systemTimezone">
                        <option>Asia/Kathmandu</option>
                    </select>
                </div>

                <button type="submit" class="btn" id="systemBtn"><i class="fas fa-save"></i> Save System Settings</button>
            </form>
        </div>

    </div>

</div>

</div>

<!-- Toast -->
<div class="toast" id="toast">
    <i class="fas fa-circle-check"></i>
    <span id="toastMsg">Saved</span>
</div>

<script>const LOGIN_PAGE = 'admin-login.php';</script>
<script src="../assets/js/api.js"></script>
<script>

// Settings are stored in the database, not in the browser.

let toastTimer = null;

function showToast(message){
    const toast = document.getElementById('toast');
    document.getElementById('toastMsg').textContent = message;
    toast.classList.add('show');

    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => {
        toast.classList.remove('show');
    }, 2200);
}

function brieflyConfirm(button, label){
    const original = button.innerHTML;
    button.disabled = true;
    button.innerHTML = '<i class="fas fa-check"></i> ' + label;

    setTimeout(() => {
        button.innerHTML = original;
        button.disabled = false;
    }, 1400);
}

/* Fill every form from the database when the page opens */
async function loadSettings(){
    try {
        const settings = await apiGet('settings', { action:'get' });

        document.getElementById('companyName').value = settings.company.name;
        document.getElementById('companyEmail').value = settings.company.email;
        document.getElementById('companyPhone').value = settings.company.phone;
        document.getElementById('companyAddress').value = settings.company.address;

        document.getElementById('accountUsername').value = settings.profile.name;
        document.getElementById('accountEmail').value = settings.profile.email;

        document.getElementById('notifEmail').checked = settings.notifications.email;
        document.getElementById('notifLowStock').checked = settings.notifications.lowStock;
        document.getElementById('notifOrders').checked = settings.notifications.orders;
        document.getElementById('notifSuppliers').checked = settings.notifications.suppliers;

        document.getElementById('systemCurrency').value = settings.system.currency;
        document.getElementById('systemLanguage').value = settings.system.language;
        document.getElementById('systemTimezone').value = settings.system.timezone;

    } catch(err){
        showToast(err.message);
    }
}

async function saveCompany(e){
    e.preventDefault();

    try {
        await apiPost('settings', {
            action: 'save_company',
            name: document.getElementById('companyName').value.trim(),
            email: document.getElementById('companyEmail').value.trim(),
            phone: document.getElementById('companyPhone').value.trim(),
            address: document.getElementById('companyAddress').value.trim()
        });

        brieflyConfirm(document.getElementById('companyBtn'), 'Saved');
        showToast('Company settings saved');

    } catch(err){
        showToast(err.message);
    }

    return false;
}

async function saveAccount(e){
    e.preventDefault();

    const password = document.getElementById('accountPassword').value;

    try {
        await apiPost('settings', {
            action: 'save_profile',
            name: document.getElementById('accountUsername').value.trim(),
            email: document.getElementById('accountEmail').value.trim()
        });

        // Only send a password change when one was actually typed.
        if(password){
            const current = prompt('Enter your current password to confirm the change:');
            if(current === null) return false;

            await apiPost('settings', {
                action: 'change_password',
                current_password: current,
                new_password: password
            });
        }

        document.getElementById('accountPassword').value = '';

        brieflyConfirm(document.getElementById('accountBtn'), 'Updated');
        showToast(password ? 'Account updated and password changed' : 'Account updated');

    } catch(err){
        showToast(err.message);
    }

    return false;
}

async function saveNotifications(e){
    e.preventDefault();

    try {
        await apiPost('settings', {
            action: 'save_notifications',
            email: document.getElementById('notifEmail').checked,
            lowStock: document.getElementById('notifLowStock').checked,
            orders: document.getElementById('notifOrders').checked,
            suppliers: document.getElementById('notifSuppliers').checked
        });

        brieflyConfirm(document.getElementById('notifBtn'), 'Saved');
        showToast('Notification preferences saved');

    } catch(err){
        showToast(err.message);
    }

    return false;
}

async function saveSystem(e){
    e.preventDefault();

    try {
        await apiPost('settings', {
            action: 'save_system',
            currency: document.getElementById('systemCurrency').value,
            language: document.getElementById('systemLanguage').value,
            timezone: document.getElementById('systemTimezone').value
        });

        brieflyConfirm(document.getElementById('systemBtn'), 'Saved');
        showToast('System settings saved');

    } catch(err){
        showToast(err.message);
    }

    return false;
}

loadSettings();

</script>
</body>
</html>
