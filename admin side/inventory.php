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
<title>StockSync - Inventory</title>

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

.header-actions{
    display:flex;
    gap:10px;
}

.add-btn{
    background:#e6a11b;
    color:white;
    border:none;
    padding:12px 20px;
    border-radius:10px;
    cursor:pointer;
    font-size:15px;
}

.secondary-btn{
    background:white;
    color:#374151;
    border:1px solid #e5e7eb;
    padding:12px 20px;
    border-radius:10px;
    cursor:pointer;
    font-size:15px;
}

/* Search / filter row */

.filter-row{
    display:flex;
    gap:15px;
    margin-bottom:20px;
}

.search-box{
    background:white;
    padding:15px;
    border-radius:15px;
    flex:1;
}

.search-box input{
    width:100%;
    border:none;
    outline:none;
    font-size:16px;
}

.filter-select{
    background:white;
    border-radius:15px;
    padding:15px;
    border:none;
    font-size:15px;
    color:#374151;
    min-width:180px;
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
}

.card h4{
    color:#64748b;
}

.card h2{
    margin-top:10px;
}

.card.alert h2{
    color:#dc2626;
}

.card.warn h2{
    color:#b45309;
}

/* Table */

.table-container{
    background:white;
    border-radius:20px;
    padding:20px;
    overflow-x:auto;
}

table{
    width:100%;
    border-collapse:collapse;
}

table th{
    background:#f3e8c8;
    padding:15px;
    text-align:left;
    white-space:nowrap;
}

table td{
    padding:15px;
    border-bottom:1px solid #eee;
    white-space:nowrap;
}

.status{
    padding:6px 12px;
    border-radius:20px;
    font-size:13px;
}

.instock{
    background:#dcfce7;
    color:#15803d;
}

.lowstock{
    background:#fef3c7;
    color:#b45309;
}

.outstock{
    background:#fee2e2;
    color:#dc2626;
}

.qty-cell{
    font-weight:600;
}

.btn{
    border:none;
    padding:8px 12px;
    border-radius:8px;
    cursor:pointer;
}

.adjust{
    background:#3b82f6;
    color:white;
}

.history{
    background:#f3f4f6;
    color:#374151;
}

.no-results{
    text-align:center;
    color:#64748b;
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

.filter-row{
    flex-direction:column;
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
}

.modal-overlay.open{
    display:flex;
}

.modal{
    background:white;
    width:100%;
    max-width:420px;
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
    color:#64748b;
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
}

.form-group input:focus,
.form-group select:focus{
    border-color:#e6a11b;
}

.toggle-row{
    display:flex;
    gap:10px;
    margin-bottom:16px;
}

.toggle-btn{
    flex:1;
    padding:10px;
    border-radius:8px;
    border:1px solid #e5e7eb;
    background:white;
    color:#374151;
    cursor:pointer;
    font-size:14px;
}

.toggle-btn.active[data-type="in"]{
    background:#dcfce7;
    border-color:#15803d;
    color:#15803d;
}

.toggle-btn.active[data-type="out"]{
    background:#fee2e2;
    border-color:#dc2626;
    color:#dc2626;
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

</style>
</head>
<body>
<?php $activePage = 'inventory'; include '../includes/admin-sidebar.php'; ?>

<!-- Main Content -->

<div class="main">

<div class="navbar">
<h1>Inventory Management</h1>

<div class="profile">
<i class="fas fa-user-circle fa-2x"></i>
<span>Admin</span>
</div>
</div>

<div class="header">
<h2>Stock Overview</h2>

<div class="header-actions">
<button class="secondary-btn" id="exportBtn">
<i class="fas fa-download"></i>
Export
</button>
<button class="add-btn" id="openAdjustModal">
<i class="fas fa-right-left"></i>
Adjust Stock
</button>
</div>
</div>

<div class="filter-row">
<div class="search-box">
<input type="text" id="searchInput" placeholder="Search by product, ID or warehouse...">
</div>

<select class="filter-select" id="statusFilter">
<option value="all">All Statuses</option>
<option value="instock">In Stock</option>
<option value="lowstock">Low Stock</option>
<option value="outstock">Out of Stock</option>
</select>
</div>

<div class="cards">

<div class="card">
<h4>Total Stock Units</h4>
<h2 id="totalUnits">365</h2>
</div>

<div class="card">
<h4>Total SKUs</h4>
<h2 id="totalSkus">4</h2>
</div>

<div class="card warn">
<h4>Low Stock Items</h4>
<h2 id="lowStockCount">1</h2>
</div>

<div class="card alert">
<h4>Out of Stock Items</h4>
<h2 id="outStockCount">1</h2>
</div>

</div>

<div class="table-container">

<table>

<thead>
<tr>
<th>ID</th>
<th>Product Name</th>
<th>Warehouse</th>
<th>Quantity</th>
<th>Reorder Level</th>
<th>Last Updated</th>
<th>Status</th>
<th>Actions</th>
</tr>
</thead>

<tbody id="inventoryTableBody">
</tbody>

</table>

</div>

</div>

<!-- Adjust Stock Modal -->

<div class="modal-overlay" id="modalOverlay">
<div class="modal">
<h3>Adjust Stock</h3>
<div class="modal-sub">Record stock coming in or going out for a product.</div>

<form id="adjustForm">

<div class="form-group">
<label for="prodSelect">Product</label>
<select id="prodSelect"></select>
</div>

<div class="form-group">
<label>Adjustment Type</label>
<div class="toggle-row">
<button type="button" class="toggle-btn active" data-type="in">Stock In</button>
<button type="button" class="toggle-btn" data-type="out">Stock Out</button>
</div>
</div>

<div class="form-group">
<label for="adjustQty">Quantity</label>
<input type="number" id="adjustQty" min="1" placeholder="e.g. 25">
<div class="form-error" id="qtyError">Enter a valid quantity.</div>
</div>

<div class="form-group">
<label for="adjustReason">Reason (optional)</label>
<input type="text" id="adjustReason" placeholder="e.g. New shipment received">
</div>

<div class="modal-actions">
<button type="button" class="cancel-btn" id="closeAdjustModal">Cancel</button>
<button type="submit" class="save-btn">Save Adjustment</button>
</div>

</form>

</div>
</div>

<div class="toast" id="toast"><span id="toastMsg"></span></div>

<script>const LOGIN_PAGE = 'admin-login.php';</script>
<script src="../assets/js/api.js"></script>
<script>

const modalOverlay = document.getElementById('modalOverlay');
const openBtn = document.getElementById('openAdjustModal');
const closeBtn = document.getElementById('closeAdjustModal');
const form = document.getElementById('adjustForm');
const tableBody = document.getElementById('inventoryTableBody');
const searchInput = document.getElementById('searchInput');
const statusFilter = document.getElementById('statusFilter');
const prodSelect = document.getElementById('prodSelect');
const toggleBtns = document.querySelectorAll('.toggle-btn');

let adjustType = 'in';
let inventoryList = [];

function refreshProductSelect(){
    prodSelect.innerHTML = inventoryList.map(item =>
        `<option value="${item.id}">${escapeHtml(item.code)} - ${escapeHtml(item.name)}</option>`
    ).join('');
}

function openModal(){
    refreshProductSelect();
    modalOverlay.classList.add('open');
    document.getElementById('adjustQty').focus();
}

function closeModal(){
    modalOverlay.classList.remove('open');
    form.reset();
    setAdjustType('in');
    clearErrors();
}

function clearErrors(){
    document.querySelectorAll('.form-error').forEach(el => el.style.display = 'none');
}

function setAdjustType(type){
    adjustType = type;
    toggleBtns.forEach(btn => {
        btn.classList.toggle('active', btn.dataset.type === type);
    });
}

toggleBtns.forEach(btn => {
    btn.addEventListener('click', () => setAdjustType(btn.dataset.type));
});

openBtn.addEventListener('click', openModal);
closeBtn.addEventListener('click', closeModal);

modalOverlay.addEventListener('click', (e) => {
    if(e.target === modalOverlay) closeModal();
});

document.addEventListener('keydown', (e) => {
    if(e.key === 'Escape' && modalOverlay.classList.contains('open')) closeModal();
});

/* Draw the stock table from the database */
async function renderTable(){
    try {
        inventoryList = await apiGet('inventory', {
            search: searchInput.value.trim(),
            status: statusFilter.value
        });

        tableBody.innerHTML = inventoryList.length ? inventoryList.map(item => `
            <tr data-id="${item.id}" data-reorder="${item.reorder_level}">
                <td>${escapeHtml(item.code)}</td>
                <td>${escapeHtml(item.name)}</td>
                <td>${escapeHtml(item.warehouse)}</td>
                <td class="qty-cell">${item.stock}</td>
                <td>${item.reorder_level}</td>
                <td>${escapeHtml(item.last_updated)}</td>
                <td><span class="status ${item.status_class}">${item.status_label}</span></td>
                <td>
                    <button class="btn adjust" onclick="adjustProduct(${item.id})">Adjust</button>
                    <button class="btn history" onclick="showHistory(${item.id})">History</button>
                </td>
            </tr>
        `).join('') : `<tr><td colspan="8" class="no-results">No inventory items match your filters.</td></tr>`;

        updateCounts();

    } catch(err){
        tableBody.innerHTML = `<tr><td colspan="8" class="no-results">${escapeHtml(err.message)}</td></tr>`;
    }
}

function updateCounts(){
    let totalUnits = 0, low = 0, out = 0;

    inventoryList.forEach(item => {
        totalUnits += parseInt(item.stock, 10) || 0;
        if(item.status_class === 'lowstock') low++;
        else if(item.status_class === 'outstock') out++;
    });

    document.getElementById('totalUnits').textContent = totalUnits;
    document.getElementById('totalSkus').textContent = inventoryList.length;
    document.getElementById('lowStockCount').textContent = low;
    document.getElementById('outStockCount').textContent = out;
}

function adjustProduct(id){
    openModal();
    prodSelect.value = id;
}

/* Real stock movement history, straight from the database */
async function showHistory(id){
    try {
        const moves = await apiGet('inventory', { action:'history', product_id: id });

        if(!moves.length){
            alert('No stock movements recorded for this product yet.');
            return;
        }

        const lines = moves.map(m =>
            `${m.created_label}  ${m.type.toUpperCase()} ${m.quantity}` +
            (m.note ? `  (${m.note})` : '') +
            (m.user_name ? `  by ${m.user_name}` : '')
        ).join('\n');

        alert('Stock history:\n\n' + lines);

    } catch(err){
        showMessage(err.message, true);
    }
}

form.addEventListener('submit', async function(e){
    e.preventDefault();
    clearErrors();

    const qty = parseInt(document.getElementById('adjustQty').value, 10);

    if(isNaN(qty) || qty <= 0){
        document.getElementById('qtyError').style.display = 'block';
        return;
    }

    try {
        await apiPost('inventory', {
            action: 'adjust',
            product_id: prodSelect.value,
            type: adjustType,
            quantity: qty,
            note: document.getElementById('adjustReason').value.trim()
        });

        showMessage('Stock updated successfully.');
        closeModal();
        renderTable();

    } catch(err){
        showMessage(err.message, true);
    }
});

// search + status filter combined - both handled by the database
function applyFilters(){
    renderTable();
}

searchInput.addEventListener('input', applyFilters);
statusFilter.addEventListener('change', applyFilters);

// export the real inventory as CSV, generated by PHP
document.getElementById('exportBtn').addEventListener('click', () => {
    window.location.href = '../api/reports.php?action=export&type=inventory';
});

renderTable();

</script>

</body>
</html>
