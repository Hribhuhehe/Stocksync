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
<title>StockSync - Supplier Management</title>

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
    grid-template-columns:repeat(4,1fr);
    gap:20px;
    margin-bottom:25px;
}

.card{
    background:white;
    padding:20px;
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
    border-radius:20px;
    padding:20px;
    overflow-x:auto;
    box-shadow:0 2px 10px rgba(0,0,0,0.05);
}

table{
    width:100%;
    border-collapse:collapse;
}

table th{
    background:#f3e8c8;
    padding:15px;
    text-align:left;
    color:#374151;
}

table td{
    padding:15px;
    border-bottom:1px solid #eee;
}

tr:hover{
    background:#fafafa;
}

/* Status */

.status{
    padding:6px 12px;
    border-radius:20px;
    font-size:13px;
    font-weight:600;
}

.active{
    background:#dcfce7;
    color:#15803d;
}

.pending{
    background:#fef3c7;
    color:#b45309;
}

/* Buttons */

.btn{
    border:none;
    padding:8px 14px;
    border-radius:8px;
    cursor:pointer;
    color:white;
    margin-right:5px;
}

.view{
    background:#10b981;
}

.edit{
    background:#3b82f6;
}

.delete{
    background:#ef4444;
}

.view:hover{
    background:#059669;
}

.edit:hover{
    background:#2563eb;
}

.delete:hover{
    background:#dc2626;
}

.no-results{
    text-align:center;
    color:#6b7280;
    padding:20px !important;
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
}

.cards{
    grid-template-columns:1fr;
}

}

/* Modal */

.modal-overlay{
    display:none;
    position:fixed;
    top:0;
    left:0;
    width:100%;
    height:100%;
    background:rgba(17,24,39,.5);
    align-items:center;
    justify-content:center;
    z-index:1000;
    padding:20px;
}

.modal-overlay.open{
    display:flex;
}

.modal{
    background:white;
    width:100%;
    max-width:440px;
    border-radius:16px;
    padding:25px;
    max-height:90vh;
    overflow-y:auto;
}

.modal h3{
    margin-bottom:6px;
    color:#111827;
}

.modal .modal-sub{
    color:#6b7280;
    font-size:13px;
    margin-bottom:20px;
}

.form-group{
    margin-bottom:16px;
}

.form-group label{
    display:block;
    margin-bottom:6px;
    font-size:14px;
    color:#374151;
}

.form-group input,
.form-group select{
    width:100%;
    padding:10px 12px;
    border:1px solid #e5e7eb;
    border-radius:8px;
    font-size:14px;
    outline:none;
    font-family:inherit;
}

.form-group input:focus,
.form-group select:focus{
    border-color:#e6a11b;
}

.form-row{
    display:flex;
    gap:12px;
}

.form-row .form-group{
    flex:1;
}

.form-error{
    color:#dc2626;
    font-size:12px;
    margin-top:4px;
    display:none;
}

.modal-actions{
    display:flex;
    justify-content:flex-end;
    gap:10px;
    margin-top:10px;
}

.cancel-btn{
    background:#f3f4f6;
    color:#374151;
    border:none;
    padding:10px 18px;
    border-radius:8px;
    cursor:pointer;
    font-size:14px;
}

.save-btn{
    background:#e6a11b;
    color:white;
    border:none;
    padding:10px 18px;
    border-radius:8px;
    cursor:pointer;
    font-size:14px;
}

.save-btn:hover{
    background:#d18f0f;
}

/* Action buttons - kept on one line in every table */

.nowrap{ white-space:nowrap; }

td .actions{
    display:flex;
    align-items:center;
    gap:6px;
    flex-wrap:nowrap;
}

td.actions-cell,
table td:last-child{
    white-space:nowrap;
}

.btn i{
    pointer-events:none;
}
</style>
</head>
<body>
<?php $activePage = 'supplier'; include '../includes/admin-sidebar.php'; ?>

<!-- Main Content -->

<div class="main">

<div class="navbar">
<h1>Supplier Management</h1>

<div class="profile">
<i class="fas fa-user-circle fa-2x"></i>
<span>Admin</span>
</div>
</div>

<div class="header">
    <h2>All Suppliers</h2>

    <button class="add-btn" id="openAddModal">
        <i class="fas fa-plus"></i>
        Add Supplier
    </button>
</div>

<!-- Search -->

<div class="search-box">
    <input type="text" id="searchInput" placeholder="Search Suppliers...">
</div>

<!-- Statistics -->

<div class="cards">

    <div class="card">
        <h4>Total Suppliers</h4>
        <h2 id="totalCount">5</h2>
    </div>

    <div class="card">
        <h4>Active Suppliers</h4>
        <h2 id="activeCount">4</h2>
    </div>

    <div class="card">
        <h4>Pending Suppliers</h4>
        <h2 id="pendingCount">1</h2>
    </div>

    <div class="card">
        <h4>Total Orders</h4>
        <h2 id="totalOrdersCount">0</h2>
    </div>

</div>

<!-- Supplier Table -->

<div class="table-container">

<table>

<thead>
<tr>
    <th>Supplier ID</th>
    <th>Supplier Name</th>
    <th>Contact Person</th>
    <th>Email</th>
    <th>Phone</th>
    <th>Status</th>
    <th>Actions</th>
</tr>
</thead>

<tbody id="supplierTableBody">
</tbody>

</table>

</div>

</div>

<!-- Add Supplier Modal -->

<div class="modal-overlay" id="modalOverlay">
<div class="modal">
<h3>Add New Supplier</h3>
<div class="modal-sub">Enter the supplier's details below.</div>

<form id="addSupplierForm">

<div class="form-group">
<label for="supName">Supplier Name</label>
<input type="text" id="supName" placeholder="e.g. Himalaya Traders">
<div class="form-error" id="nameError">Supplier name is required.</div>
</div>

<div class="form-group">
<label for="contactPerson">Contact Person</label>
<input type="text" id="contactPerson" placeholder="e.g. Sunita Gurung">
<div class="form-error" id="contactError">Contact person is required.</div>
</div>

<div class="form-row">
<div class="form-group">
<label for="supEmail">Email</label>
<input type="email" id="supEmail" placeholder="name@company.com">
<div class="form-error" id="emailError">Enter a valid email.</div>
</div>

<div class="form-group">
<label for="supPhone">Phone</label>
<input type="text" id="supPhone" placeholder="+977-98XXXXXXXX">
<div class="form-error" id="phoneError">Phone number is required.</div>
</div>
</div>

<div class="form-group">
<label for="supAddress">Address / Location</label>
<input type="text" id="supAddress" placeholder="e.g. Kathmandu, Nepal">
</div>

<div class="form-group">
<label for="supStatus">Status</label>
<select id="supStatus">
<option value="active">Active</option>
<option value="pending">Pending</option>
</select>
</div>

<div class="modal-actions">
<button type="button" class="cancel-btn" id="closeAddModal">Cancel</button>
<button type="submit" class="save-btn">Save Supplier</button>
</div>

</form>

</div>
</div>


<div class="toast" id="toast"><span id="toastMsg"></span></div>

<script>const LOGIN_PAGE = 'admin-login.php';</script>
<script src="../assets/js/api.js"></script>
<script>

const modalOverlay = document.getElementById('modalOverlay');
const openBtn = document.getElementById('openAddModal');
const closeBtn = document.getElementById('closeAddModal');
const form = document.getElementById('addSupplierForm');
const tableBody = document.getElementById('supplierTableBody');
const searchInput = document.getElementById('searchInput');

let editingId = null;   // null = adding a new supplier, otherwise = id being edited

function openModal(){
    modalOverlay.classList.add('open');
    document.getElementById('supName').focus();
}

function closeModal(){
    modalOverlay.classList.remove('open');
    form.reset();
    clearErrors();
    editingId = null;
    document.querySelector('.modal h3').textContent = 'Add New Supplier';
}

function clearErrors(){
    document.querySelectorAll('.form-error').forEach(el => el.style.display = 'none');
}

openBtn.addEventListener('click', () => {
    editingId = null;
    document.querySelector('.modal h3').textContent = 'Add New Supplier';
    openModal();
});

closeBtn.addEventListener('click', closeModal);

modalOverlay.addEventListener('click', (e) => {
    if(e.target === modalOverlay) closeModal();
});

document.addEventListener('keydown', (e) => {
    if(e.key === 'Escape' && modalOverlay.classList.contains('open')) closeModal();
});

function isValidEmail(email){
    return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
}

/* Draw the table from the database */
async function renderTable(){
    try {
        const suppliers = await apiGet('suppliers', { search: searchInput.value.trim() });

        tableBody.innerHTML = suppliers.length ? suppliers.map(s => `
            <tr data-id="${s.id}">
                <td>${escapeHtml(s.code)}</td>
                <td>${escapeHtml(s.name)}</td>
                <td>${escapeHtml(s.contact_person)}</td>
                <td>${escapeHtml(s.email)}</td>
                <td class="nowrap">${escapeHtml(s.phone)}</td>
                <td><span class="status ${escapeHtml(s.status)}">${s.status === 'active' ? 'Active' : 'Pending'}</span></td>
                <td class="actions-cell">
                    <div class="actions">
                        <button class="btn view" onclick="viewSupplier(${s.id})" title="View"><i class="fas fa-eye"></i></button>
                        <button class="btn edit" onclick="editSupplier(${s.id})" title="Edit"><i class="fas fa-edit"></i></button>
                        <button class="btn delete" onclick="deleteSupplier(${s.id})" title="Delete"><i class="fas fa-trash"></i></button>
                    </div>
                </td>
            </tr>
        `).join('') : `<tr><td colspan="7" class="no-results">No suppliers match your search.</td></tr>`;

        updateCounts(suppliers);

    } catch(err){
        tableBody.innerHTML = `<tr><td colspan="7" class="no-results">${escapeHtml(err.message)}</td></tr>`;
    }
}

async function updateCounts(suppliers){
    let active = 0, pending = 0;

    suppliers.forEach(s => {
        if(s.status === 'active') active++;
        else pending++;
    });

    document.getElementById('totalCount').textContent = suppliers.length;
    document.getElementById('activeCount').textContent = active;
    document.getElementById('pendingCount').textContent = pending;

    // The "Total Orders" card now shows the real order count.
    try {
        const stats = await apiGet('dashboard', { action:'stats' });
        document.getElementById('totalOrdersCount').textContent = stats.totalOrders;
    } catch(err){
        // leave the card as it is if the request fails
    }
}

async function viewSupplier(id){
    try {
        const s = await apiGet('suppliers', { action:'get', id: id });
        alert(
            `Supplier: ${s.name}\n` +
            `Contact: ${s.contact_person}\n` +
            `Email: ${s.email}\n` +
            `Phone: ${s.phone}\n` +
            `Address: ${s.address || '-'}\n` +
            `Status: ${s.status === 'active' ? 'Active' : 'Pending'}`
        );
    } catch(err){
        showMessage(err.message, true);
    }
}

async function editSupplier(id){
    try {
        const s = await apiGet('suppliers', { action:'get', id: id });

        editingId = id;
        document.querySelector('.modal h3').textContent = 'Edit Supplier';
        document.getElementById('supName').value = s.name;
        document.getElementById('contactPerson').value = s.contact_person;
        document.getElementById('supEmail').value = s.email;
        document.getElementById('supPhone').value = s.phone;
        document.getElementById('supAddress').value = s.address || '';
        document.getElementById('supStatus').value = s.status;

        openModal();

    } catch(err){
        showMessage(err.message, true);
    }
}

async function deleteSupplier(id){
    if(!confirm('Remove this supplier?')) return;

    try {
        await apiPost('suppliers', { action:'delete', id: id });
        showMessage('Supplier deleted successfully.');
        renderTable();
    } catch(err){
        showMessage(err.message, true);
    }
}

form.addEventListener('submit', async function(e){
    e.preventDefault();
    clearErrors();

    const name = document.getElementById('supName').value.trim();
    const contact = document.getElementById('contactPerson').value.trim();
    const email = document.getElementById('supEmail').value.trim();
    const phone = document.getElementById('supPhone').value.trim();
    const address = document.getElementById('supAddress').value.trim();
    const status = document.getElementById('supStatus').value;

    let hasError = false;

    if(!name){
        document.getElementById('nameError').style.display = 'block';
        hasError = true;
    }
    if(!contact){
        document.getElementById('contactError').style.display = 'block';
        hasError = true;
    }
    if(!email || !isValidEmail(email)){
        document.getElementById('emailError').style.display = 'block';
        hasError = true;
    }
    if(!phone){
        document.getElementById('phoneError').style.display = 'block';
        hasError = true;
    }

    if(hasError) return;

    const payload = {
        action: editingId ? 'update' : 'create',
        name: name,
        contact_person: contact,
        email: email,
        phone: phone,
        address: address,
        status: status
    };

    if(editingId) payload.id = editingId;

    try {
        await apiPost('suppliers', payload);
        showMessage(editingId ? 'Supplier updated successfully.' : 'Supplier added successfully.');
        closeModal();
        renderTable();
    } catch(err){
        showMessage(err.message, true);
    }
});

// live search across all visible fields - handled by the database
searchInput.addEventListener('input', renderTable);

renderTable();

</script>

</body>
</html>
