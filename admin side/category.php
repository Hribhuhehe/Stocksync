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
<title>StockSync - Category Management</title>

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

/* Navbar */

.navbar{
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-bottom:25px;
}

.navbar h1{
    color:#111827;
}

.profile{
    display:flex;
    align-items:center;
    gap:10px;
}

.profile img{
    width:45px;
    height:45px;
    border-radius:50%;
}

/* Header */

.header{
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-bottom:25px;
}

.header h2{
    color:#1f2937;
}

.add-btn{
    background:#e6a11b;
    color:white;
    border:none;
    padding:12px 20px;
    border-radius:10px;
    cursor:pointer;
    font-size:15px;
    font-weight:600;
}

.add-btn:hover{
    background:#d18f0f;
}

/* Search */

.search-box{
    background:white;
    padding:15px;
    border-radius:15px;
    margin-bottom:25px;
    box-shadow:0 2px 10px rgba(0,0,0,0.05);
}

.search-box input{
    width:100%;
    border:none;
    outline:none;
    font-size:16px;
}

/* Cards */

.cards{
    display:grid;
    grid-template-columns:repeat(auto-fit,minmax(220px,1fr));
    gap:20px;
    margin-bottom:25px;
}

.card{
    background:white;
    padding:25px;
    border-radius:15px;
    box-shadow:0 2px 10px rgba(0,0,0,0.05);
}

.card h4{
    color:#6b7280;
    margin-bottom:10px;
}

.card h2{
    color:#111827;
    font-size:32px;
}

/* Table */

.table-container{
    background:white;
    padding:20px;
    border-radius:20px;
    overflow-x:auto;
    box-shadow:0 2px 10px rgba(0,0,0,0.05);
}

table{
    width:100%;
    border-collapse:collapse;
}

table th{
    background:#f3e8c8;
    color:#374151;
    padding:15px;
    text-align:left;
}

table td{
    padding:15px;
    border-bottom:1px solid #eee;
}

tr:hover{
    background:#fafafa;
}

.status{
    padding:6px 12px;
    border-radius:20px;
    font-size:13px;
    font-weight:600;
}

.active-status{
    background:#dcfce7;
    color:#15803d;
}

.inactive-status{
    background:#fef3c7;
    color:#b45309;
}

.btn{
    border:none;
    padding:8px 14px;
    border-radius:8px;
    cursor:pointer;
    color:white;
    margin-right:5px;
}

.edit{
    background:#3b82f6;
}

.delete{
    background:#ef4444;
}

.edit:hover{
    background:#2563eb;
}

.delete:hover{
    background:#dc2626;
}

/* Responsive */

@media(max-width:1000px){

.cards{
    grid-template-columns:repeat(2,1fr);
}

}

@media(max-width:768px){

.sidebar{
    display:none;
}

.main{
    margin-left:0;
    padding:15px;
}

.cards{
    grid-template-columns:1fr;
}

.header{
    flex-direction:column;
    gap:15px;
    align-items:flex-start;
}

}

/* Add/Edit Form Modal */
.modal-overlay{
    display:none;
    position:fixed;
    inset:0;
    background:rgba(0,0,0,0.45);
    z-index:1000;
    justify-content:center;
    align-items:center;
}

.modal-overlay.show{
    display:flex;
}

.modal-box{
    background:white;
    width:420px;
    max-width:90%;
    border-radius:16px;
    padding:25px;
    box-shadow:0 10px 30px rgba(0,0,0,0.2);
}

.modal-box h3{
    margin-bottom:18px;
    color:#111827;
}

.form-group{
    margin-bottom:14px;
}

.form-group label{
    display:block;
    margin-bottom:6px;
    font-weight:600;
    color:#374151;
    font-size:14px;
}

.form-group input,
.form-group select,
.form-group textarea{
    width:100%;
    padding:10px 12px;
    border:1px solid #d1d5db;
    border-radius:8px;
    outline:none;
    font-size:14px;
    font-family:inherit;
}

.form-group textarea{
    resize:none;
    height:70px;
}

.modal-actions{
    display:flex;
    justify-content:flex-end;
    gap:10px;
    margin-top:20px;
}

.modal-actions button{
    border:none;
    padding:10px 18px;
    border-radius:8px;
    cursor:pointer;
    font-weight:600;
}

.save-btn{
    background:#e6a11b;
    color:white;
}

.save-btn:hover{
    background:#d18f0f;
}

.cancel-btn{
    background:#e5e7eb;
    color:#374151;
}

.cancel-btn:hover{
    background:#d1d5db;
}
</style>

</head>
<body>
<?php $activePage = 'category'; include '../includes/admin-sidebar.php'; ?>

<!-- Main Content -->

<div class="main">

<div class="navbar">
<h1>Category Management</h1>

<div class="profile">
<i class="fas fa-user-circle fa-2x"></i>
<span>Admin</span>
</div>
</div>

<!-- Header -->

<div class="header">
    <h2>All Categories</h2>

    <button class="add-btn" onclick="openAddForm()">
        <i class="fas fa-plus"></i>
        Add Category
    </button>
</div>

<!-- Search -->

<div class="search-box">
    <input type="text" id="searchInput" placeholder="Search Categories..." oninput="renderTable()">
</div>

<!-- Statistics -->

<div class="cards">

    <div class="card">
        <h4>Total Categories</h4>
        <h2 id="statTotal">0</h2>
    </div>

    <div class="card">
        <h4>Total Products</h4>
        <h2 id="statProducts">0</h2>
    </div>

    <div class="card">
        <h4>Active Categories</h4>
        <h2 id="statActive">0</h2>
    </div>

    <div class="card">
        <h4>Inactive Categories</h4>
        <h2 id="statInactive">0</h2>
    </div>

</div>

<!-- Category Table -->

<div class="table-container">

<table>

<thead>
<tr>
    <th>Category ID</th>
    <th>Category Name</th>
    <th>Description</th>
    <th>Total Products</th>
    <th>Status</th>
    <th>Actions</th>
</tr>
</thead>

<tbody id="tableBody">
</tbody>

</table>

</div>

</div>

<!-- Add / Edit Form Modal -->

<div class="modal-overlay" id="formModal">
    <div class="modal-box">
        <h3 id="formTitle">Add Category</h3>

        <div class="form-group">
            <label>Category Name</label>
            <input type="text" id="fieldName" placeholder="e.g. Electronics">
        </div>

        <div class="form-group">
            <label>Description</label>
            <textarea id="fieldDescription" placeholder="Short description"></textarea>
        </div>

        <div class="form-group">
            <label>Status</label>
            <select id="fieldStatus">
                <option value="Active">Active</option>
                <option value="Inactive">Inactive</option>
            </select>
        </div>

        <div class="modal-actions">
            <button class="cancel-btn" onclick="closeForm()">Cancel</button>
            <button class="save-btn" onclick="saveCategory()">Save</button>
        </div>
    </div>
</div>

<div class="toast" id="toast"><span id="toastMsg"></span></div>

<script>const LOGIN_PAGE = 'admin-login.php';</script>
<script src="../assets/js/api.js"></script>
<script>

// ---- Data now comes from the database, not the browser ----

let editingId = null; // null = adding a new category, otherwise = id being edited

// ---- Render table + stats ----

async function renderTable() {
    const tbody = document.getElementById('tableBody');

    try {
        const categories = await apiGet('categories', {
            search: document.getElementById('searchInput').value.trim()
        });

        tbody.innerHTML = categories.length ? categories.map(c => `
            <tr>
                <td>${escapeHtml(c.code)}</td>
                <td>${escapeHtml(c.name)}</td>
                <td>${escapeHtml(c.description)}</td>
                <td>${c.products}</td>
                <td><span class="status ${c.status === 'Active' ? 'active-status' : 'inactive-status'}">${escapeHtml(c.status)}</span></td>
                <td>
                    <button class="btn edit" onclick="openEditForm(${c.id})"><i class="fas fa-edit"></i> Edit</button>
                    <button class="btn delete" onclick="deleteCategory(${c.id})"><i class="fas fa-trash"></i> Delete</button>
                </td>
            </tr>
        `).join('') : `<tr><td colspan="6" style="text-align:center;padding:30px;color:#9ca3af;">No categories found</td></tr>`;

        updateStats(categories);

    } catch(err){
        tbody.innerHTML = `<tr><td colspan="6" style="text-align:center;padding:30px;color:#9ca3af;">${escapeHtml(err.message)}</td></tr>`;
    }
}

function updateStats(categories){
    document.getElementById('statTotal').textContent = categories.length;
    document.getElementById('statProducts').textContent = categories.reduce((sum, c) => sum + (parseInt(c.products) || 0), 0);
    document.getElementById('statActive').textContent = categories.filter(c => c.status === 'Active').length;
    document.getElementById('statInactive').textContent = categories.filter(c => c.status === 'Inactive').length;
}

// ---- Add / Edit form ----

function openAddForm() {
    editingId = null;
    document.getElementById('formTitle').textContent = 'Add Category';
    document.getElementById('fieldName').value = '';
    document.getElementById('fieldDescription').value = '';
    document.getElementById('fieldStatus').value = 'Active';
    document.getElementById('formModal').classList.add('show');
    document.getElementById('fieldName').focus();
}

async function openEditForm(id) {
    try {
        const categories = await apiGet('categories');
        const category = categories.find(c => String(c.id) === String(id));
        if(!category) return;

        editingId = id;
        document.getElementById('formTitle').textContent = 'Edit Category';
        document.getElementById('fieldName').value = category.name;
        document.getElementById('fieldDescription').value = category.description;
        document.getElementById('fieldStatus').value = category.status;
        document.getElementById('formModal').classList.add('show');

    } catch(err){
        showMessage(err.message, true);
    }
}

function closeForm() {
    document.getElementById('formModal').classList.remove('show');
    editingId = null;
}

async function saveCategory() {
    const name = document.getElementById('fieldName').value.trim();
    const description = document.getElementById('fieldDescription').value.trim();
    const status = document.getElementById('fieldStatus').value;

    if (!name) {
        alert('Category name is required.');
        document.getElementById('fieldName').focus();
        return;
    }

    const payload = {
        action: editingId ? 'update' : 'create',
        name: name,
        description: description,
        status: status
    };

    if (editingId) payload.id = editingId;

    try {
        await apiPost('categories', payload);
        showMessage(editingId ? 'Category updated successfully.' : 'Category added successfully.');
        closeForm();
        renderTable();
    } catch(err){
        showMessage(err.message, true);
    }
}

async function deleteCategory(id) {
    if (!confirm('Are you sure you want to delete this category?')) return;

    try {
        await apiPost('categories', { action:'delete', id: id });
        showMessage('Category deleted successfully.');
        renderTable();
    } catch(err){
        showMessage(err.message, true);
    }
}

// ---- Search + start up ----

document.getElementById('searchInput').addEventListener('input', renderTable);

document.getElementById('formModal').addEventListener('click', (e) => {
    if(e.target === document.getElementById('formModal')) closeForm();
});

document.addEventListener('keydown', (e) => {
    if(e.key === 'Escape') closeForm();
});

renderTable();

</script>

</body>
</html>
