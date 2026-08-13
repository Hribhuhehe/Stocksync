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
<title>StockSync - Restock Orders</title>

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
}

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
    display:inline-flex;
    align-items:center;
    gap:8px;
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
    text-transform:capitalize;
}

.completed{
    background:#dcfce7;
    color:#15803d;
}

.pending{
    background:#fef3c7;
    color:#b45309;
}

.cancelled{
    background:#fee2e2;
    color:#dc2626;
}

/* Buttons */

.btn{
    border:none;
    padding:8px 12px;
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

/* ---------- Modal ---------- */

.modal-overlay{
    display:none;
    position:fixed;
    inset:0;
    background:rgba(26,29,35,0.5);
    align-items:center;
    justify-content:center;
    z-index:1000;
    padding:20px;
}

.modal-overlay.open{ display:flex; }

.modal-box{
    background:var(--card);
    width:100%;
    max-width:460px;
    border-radius:16px;
    padding:28px 28px 24px;
    box-shadow:0 20px 60px rgba(0,0,0,0.25);
    animation:modalIn .18s ease-out;
}

@keyframes modalIn{
    from{ opacity:0; transform:translateY(-10px) scale(0.98); }
    to{ opacity:1; transform:translateY(0) scale(1); }
}

.modal-head{
    display:flex;
    align-items:center;
    justify-content:space-between;
    margin-bottom:22px;
}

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

.form-row{
    display:grid;
    grid-template-columns:1fr 1fr;
    gap:14px;
}

.form-group{ margin-bottom:16px; }

.form-group label{
    display:block;
    font-size:13px;
    font-weight:700;
    margin-bottom:6px;
    color:var(--text-primary);
}

.form-group input,
.form-group select{
    width:100%;
    padding:11px 13px;
    border-radius:9px;
    border:1px solid var(--border);
    font-size:14px;
    font-family:inherit;
    color:var(--text-primary);
    background:#fff;
}

.form-group input:focus,
.form-group select:focus{
    outline:none;
    border-color:var(--gold);
    box-shadow:0 0 0 3px rgba(245,166,35,0.15);
}

.modal-actions{
    display:flex;
    gap:10px;
    margin-top:22px;
}

.btn-secondary{
    flex:1;
    background:#fff;
    color:var(--text-primary);
    border:1px solid var(--border);
    padding:12px 20px;
    border-radius:9px;
    font-size:14px;
    font-weight:700;
    cursor:pointer;
}

.btn-secondary:hover{ background:var(--bg); }

.modal-actions .add-btn{
    flex:1;
    justify-content:center;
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
    align-items:flex-start;
    gap:15px;
}

.form-row{
    grid-template-columns:1fr;
}
}

/* Action buttons - kept on one line in every table */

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

/* Restock line builder */

.line-builder{
    display:grid;
    grid-template-columns:1fr 90px auto;
    gap:8px;
    align-items:center;
}

.link-btn{
    background:none;
    border:none;
    color:#e6a11b;
    font-size:13px;
    font-weight:600;
    cursor:pointer;
    padding:8px 0 0;
    display:inline-flex;
    align-items:center;
    gap:6px;
}

.link-btn:hover{ text-decoration:underline; }

.lines-wrap{
    border:1px solid #e5e7eb;
    border-radius:10px;
    overflow:hidden;
    margin-bottom:14px;
}

.lines-table{ width:100%; border-collapse:collapse; font-size:13px; }
.lines-table th{ background:#f9fafb; padding:9px 12px; text-align:left; font-weight:600; color:#6b7280; }
.lines-table td{ padding:9px 12px; border-top:1px solid #f3f4f6; }
.lines-empty{ text-align:center; color:#9ca3af; padding:18px !important; }

.line-remove{
    background:none;
    border:none;
    color:#ef4444;
    cursor:pointer;
    font-size:14px;
}

.order-total{
    display:flex;
    justify-content:space-between;
    align-items:center;
    padding:12px 14px;
    background:#f3e8c8;
    border-radius:10px;
    margin-bottom:16px;
    font-size:15px;
}

.status.received{ background:#dcfce7; color:#15803d; }
.status.ordered{ background:#dbeafe; color:#1d4ed8; }
.status.pending{ background:#fef3c7; color:#b45309; }
.status.cancelled{ background:#fee2e2; color:#dc2626; }
</style>

</head>
<body>
<?php $activePage = 'restock'; include '../includes/admin-sidebar.php'; ?>

<!-- Main Content -->

<div class="main">

<div class="navbar">
<h1>Restock Orders</h1>

<div class="profile">
<i class="fas fa-user-circle fa-2x"></i>
<span>Admin</span>
</div>
</div>

<!-- Header -->

<div class="header">
    <h2>All Restock Orders</h2>

    <button class="add-btn" onclick="openOrderModal()">
        <i class="fas fa-plus"></i>
        Create Order
    </button>
</div>

<!-- Search -->

<div class="search-box">
    <input type="text" id="searchInput" placeholder="Search restock orders..." oninput="filterOrders()">
</div>

<!-- Statistics -->

<div class="cards">

    <div class="card">
        <h4>Total Restock Orders</h4>
        <h2 id="statTotal">0</h2>
    </div>

    <div class="card">
        <h4>Received</h4>
        <h2 id="statReceived">0</h2>
    </div>

    <div class="card">
        <h4>Pending</h4>
        <h2 id="statPending">0</h2>
    </div>

    <div class="card">
        <h4>Ordered</h4>
        <h2 id="statOrdered">0</h2>
    </div>

</div>

<!-- Orders Table -->

<div class="table-container">

<table>

<thead>
<tr>
    <th>Order ID</th>
    <th>Supplier</th>
    <th>Items</th>
    <th>Units</th>
    <th>Total Cost</th>
    <th>Expected</th>
    <th>Status</th>
    <th>Actions</th>
</tr>
</thead>

<tbody id="orderTableBody">
</tbody>

</table>

</div>

</div>

<!-- Create Order Modal -->
<div class="modal-overlay" id="orderModalOverlay">
  <div class="modal-box" style="max-width:640px;">
    <div class="modal-head">
      <h3>Raise Restock Order</h3>
      <button class="modal-close" onclick="closeOrderModal()"><i class="ti ti-x"></i></button>
    </div>

    <form id="orderForm" onsubmit="return handleAddOrder(event)">

      <div class="form-row">
        <div class="form-group">
          <label for="orderSupplier">Supplier</label>
          <select id="orderSupplier" required></select>
        </div>

        <div class="form-group">
          <label for="orderExpected">Expected Delivery</label>
          <input type="date" id="orderExpected">
        </div>
      </div>

      <div class="form-group">
        <label>Products to Order</label>
        <div class="line-builder">
          <select id="lineProduct"></select>
          <input type="number" id="lineQty" min="1" value="1" placeholder="Qty">
          <button type="button" class="btn-secondary" onclick="addLine()">
            <i class="fas fa-plus"></i> Add
          </button>
        </div>
        <button type="button" class="link-btn" onclick="fillFromLowStock()">
          <i class="fas fa-wand-magic-sparkles"></i> Fill from low-stock suggestions
        </button>
      </div>

      <div class="lines-wrap">
        <table class="lines-table">
          <thead>
            <tr>
              <th>Product</th>
              <th>Qty</th>
              <th>Unit Cost</th>
              <th>Subtotal</th>
              <th></th>
            </tr>
          </thead>
          <tbody id="lineTableBody">
            <tr><td colspan="5" class="lines-empty">No products added yet</td></tr>
          </tbody>
        </table>
      </div>

      <div class="order-total">
        <span>Estimated Total</span>
        <strong id="orderTotal">Rs 0</strong>
      </div>

      <div class="form-group">
        <label for="orderNote">Note (optional)</label>
        <input type="text" id="orderNote" placeholder="e.g. urgent restock before the weekend">
      </div>

      <div class="modal-actions">
        <button type="button" class="btn-secondary" onclick="closeOrderModal()">Cancel</button>
        <button type="submit" class="add-btn"><i class="fas fa-paper-plane"></i> Raise Order</button>
      </div>
    </form>
  </div>
</div>


<div class="toast" id="toast"><span id="toastMsg"></span></div>

<script>const LOGIN_PAGE = 'admin-login.php';</script>
<script src="../assets/js/api.js"></script>
<script>

let supplierList = [];
let productList  = [];
let orderLines   = [];   // what is being ordered, built up in the modal

/* ---------- The list of restock orders ---------- */

async function renderOrders(){
    const tbody = document.getElementById("orderTableBody");

    try {
        const orders = await apiGet('restock', {
            search: document.getElementById("searchInput").value.trim()
        });

        tbody.innerHTML = orders.length ? orders.map(o => `
        <tr>
            <td>${escapeHtml(o.code)}</td>
            <td>${escapeHtml(o.supplier_name)}</td>
            <td>${o.item_count}</td>
            <td>${o.total_units}</td>
            <td>${formatMoney(o.total_cost)}</td>
            <td>${o.expected_date ? escapeHtml(o.expected_date) : '-'}</td>
            <td><span class="status ${o.status.toLowerCase()}">${escapeHtml(o.status)}</span></td>
            <td class="actions-cell">
                <div class="actions">
                    <button class="btn view" onclick="viewOrder(${o.id})" title="View"><i class="fas fa-eye"></i></button>
                    ${o.status === 'Pending' || o.status === 'Ordered'
                        ? `<button class="btn edit" onclick="receiveOrder(${o.id})" title="Receive stock"><i class="fas fa-truck-ramp-box"></i></button>`
                        : ''}
                    ${o.status !== 'Received'
                        ? `<button class="btn delete" onclick="deleteOrder(${o.id})" title="Delete"><i class="fas fa-trash"></i></button>`
                        : ''}
                </div>
            </td>
        </tr>
        `).join('') : `<tr><td colspan="8" style="text-align:center;padding:30px;color:#9ca3af;">No restock orders yet</td></tr>`;

        updateStats(orders);

    } catch(err){
        tbody.innerHTML = `<tr><td colspan="8" style="text-align:center;padding:30px;color:#9ca3af;">${escapeHtml(err.message)}</td></tr>`;
    }
}

function updateStats(orders){
    document.getElementById("statTotal").textContent = orders.length;
    document.getElementById("statReceived").textContent = orders.filter(o => o.status === "Received").length;
    document.getElementById("statPending").textContent = orders.filter(o => o.status === "Pending").length;
    document.getElementById("statOrdered").textContent = orders.filter(o => o.status === "Ordered").length;
}

function filterOrders(){ renderOrders(); }

/* ---------- View / receive / delete ---------- */

async function viewOrder(id){
    try {
        const o = await apiGet('restock', { action:'get', id: id });

        const lines = o.items.map(i =>
            `  ${i.product_name}  ordered ${i.quantity_ordered}` +
            (Number(i.quantity_received) > 0 ? `, received ${i.quantity_received}` : '') +
            `  @ Rs ${i.unit_cost}`
        ).join("\n");

        alert(
            "Restock Order: " + o.code +
            "\nSupplier: " + o.supplier_name +
            "\nStatus: " + o.status +
            "\nRaised by: " + (o.created_by_name || '-') +
            "\nExpected: " + (o.expected_date || '-') +
            (o.received_by_name ? "\nReceived by: " + o.received_by_name : '') +
            "\n\nItems:\n" + lines +
            "\n\nTotal cost: Rs " + o.total_cost +
            (o.note ? "\nNote: " + o.note : '')
        );
    } catch(err){
        showMessage(err.message, true);
    }
}

async function receiveOrder(id){
    if(!confirm('Receive the full ordered quantity into stock?\n\nThis will increase the stock of every product on this order.')) return;

    try {
        const result = await apiPost('restock', { action:'receive', id: id });
        showMessage('Stock received successfully.');
        renderOrders();
    } catch(err){
        showMessage(err.message, true);
    }
}

async function deleteOrder(id){
    if(!confirm("Delete this restock order?")) return;

    try {
        await apiPost('restock', { action:'delete', id: id });
        showMessage('Restock order deleted.');
        renderOrders();
    } catch(err){
        showMessage(err.message, true);
    }
}

/* ---------- Building a new order ---------- */

async function loadPickers(){
    try {
        [supplierList, productList] = await Promise.all([
            apiGet('suppliers'),
            apiGet('products')
        ]);

        document.getElementById('orderSupplier').innerHTML =
            '<option value="">- choose a supplier -</option>' +
            supplierList.map(s => `<option value="${s.id}">${escapeHtml(s.name)}</option>`).join('');

        document.getElementById('lineProduct').innerHTML =
            productList.map(p =>
                `<option value="${p.id}">${escapeHtml(p.name)} (${p.stock} in stock)</option>`
            ).join('');

    } catch(err){
        showMessage(err.message, true);
    }
}

function addLine(productId, quantity){
    const id = productId || document.getElementById('lineProduct').value;
    const qty = parseInt(quantity || document.getElementById('lineQty').value, 10) || 0;

    if(!id || qty <= 0){
        showMessage('Choose a product and a quantity.', true);
        return;
    }

    const product = productList.find(p => String(p.id) === String(id));
    if(!product) return;

    // Adding the same product again just tops up its quantity.
    const existing = orderLines.find(l => String(l.product_id) === String(id));
    if(existing){
        existing.quantity += qty;
    } else {
        const cost = Number(product.cost_price) > 0 ? Number(product.cost_price) : Number(product.price);
        orderLines.push({
            product_id: product.id,
            name: product.name,
            quantity: qty,
            cost: cost
        });
    }

    document.getElementById('lineQty').value = 1;
    renderLines();
}

function removeLine(productId){
    orderLines = orderLines.filter(l => String(l.product_id) !== String(productId));
    renderLines();
}

function renderLines(){
    const tbody = document.getElementById('lineTableBody');

    if(!orderLines.length){
        tbody.innerHTML = `<tr><td colspan="5" class="lines-empty">No products added yet</td></tr>`;
        document.getElementById('orderTotal').textContent = formatMoney(0);
        return;
    }

    let total = 0;

    tbody.innerHTML = orderLines.map(l => {
        const subtotal = l.quantity * l.cost;
        total += subtotal;
        return `
        <tr>
            <td>${escapeHtml(l.name)}</td>
            <td>${l.quantity}</td>
            <td>${formatMoney(l.cost)}</td>
            <td>${formatMoney(subtotal)}</td>
            <td><button type="button" class="line-remove" onclick="removeLine(${l.product_id})"><i class="fas fa-xmark"></i></button></td>
        </tr>`;
    }).join('');

    document.getElementById('orderTotal').textContent = formatMoney(total);
}

/* Pre-fill the order with everything that is below its reorder level */
async function fillFromLowStock(){
    try {
        const suggestions = await apiGet('restock', { action:'suggest' });

        if(!suggestions.length){
            showMessage('Nothing is below its reorder level right now.');
            return;
        }

        suggestions.forEach(s => addLine(s.id, s.suggested_quantity));
        showMessage(suggestions.length + ' low-stock product(s) added.');

    } catch(err){
        showMessage(err.message, true);
    }
}

/* ---------- Modal controls ---------- */

const orderOverlay = document.getElementById('orderModalOverlay');

function openOrderModal(){
    orderLines = [];
    renderLines();
    document.getElementById('orderForm').reset();
    orderOverlay.classList.add('open');
    document.getElementById('orderSupplier').focus();
}

function closeOrderModal(){
    orderOverlay.classList.remove('open');
    orderLines = [];
}

orderOverlay.addEventListener('click', function(e){
    if(e.target === orderOverlay) closeOrderModal();
});

document.addEventListener('keydown', function(e){
    if(e.key === 'Escape' && orderOverlay.classList.contains('open')) closeOrderModal();
});

async function handleAddOrder(e){
    e.preventDefault();

    const supplierId = document.getElementById('orderSupplier').value;

    if(!supplierId){
        showMessage('Please choose a supplier.', true);
        return false;
    }
    if(!orderLines.length){
        showMessage('Add at least one product to the order.', true);
        return false;
    }

    try {
        const result = await apiPost('restock', {
            action: 'create',
            supplier_id: supplierId,
            expected_date: document.getElementById('orderExpected').value,
            note: document.getElementById('orderNote').value.trim(),
            items: orderLines.map(l => ({ product_id: l.product_id, quantity: l.quantity }))
        });

        showMessage('Restock order ' + result.code + ' created.');
        closeOrderModal();
        renderOrders();

    } catch(err){
        showMessage(err.message, true);
    }

    return false;
}

document.getElementById("searchInput").addEventListener('input', renderOrders);

loadPickers();
renderOrders();

</script>
</body>
</html>
