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
<title>StockSync - Product Check</title>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

<style>

*{
margin:0;
padding:0;
box-sizing:border-box;
font-family:'Segoe UI',sans-serif;
}

body{
background:#f5f7fb;
color:#333;
}

.container{
width:95%;
margin:auto;
padding:20px;
}

/* HEADER */

.header{
background:#fff;
padding:20px 30px;
border-radius:20px;
display:flex;
justify-content:space-between;
align-items:center;
box-shadow:0 2px 10px rgba(0,0,0,.05);
}

.logo{
display:flex;
align-items:center;
gap:15px;
}

.logo-icon{
width:55px;
height:55px;
background:#f4c20d;
color:white;
display:flex;
align-items:center;
justify-content:center;
border-radius:15px;
font-size:24px;
}

.logo h2{
color:#f4c20d;
}

.logo p{
font-size:13px;
color:#777;
}

.header-icons{
display:flex;
gap:20px;
font-size:20px;
}

/* TITLE */

.page-title{
margin-top:25px;
background:white;
padding:25px;
border-radius:20px;
box-shadow:0 2px 10px rgba(0,0,0,.05);
}

.page-title h1{
margin-bottom:10px;
}

/* FILTERS */

.filters{
margin-top:25px;
background:white;
padding:20px;
border-radius:20px;
display:flex;
flex-wrap:wrap;
gap:15px;
align-items:center;
box-shadow:0 2px 10px rgba(0,0,0,.05);
}

.filters input,
.filters select{
padding:12px;
border:1px solid #ddd;
border-radius:10px;
outline:none;
}

.filters input{
flex:1;
min-width:250px;
}

.btn{
padding:12px 20px;
border:none;
border-radius:10px;
cursor:pointer;
font-weight:600;
}

.export-btn{
background:#e5e7eb;
}

.add-btn{
background:#f4c20d;
}

/* TABLE */

.table-section{
margin-top:25px;
background:white;
padding:20px;
border-radius:20px;
box-shadow:0 2px 10px rgba(0,0,0,.05);
overflow-x:auto;
}

table{
width:100%;
border-collapse:collapse;
}

th{
background:#fff8df;
padding:15px;
text-align:left;
}

td{
padding:15px;
border-bottom:1px solid #eee;
}

/* STATUS */

.available{
background:#dcfce7;
color:#15803d;
padding:6px 12px;
border-radius:20px;
font-size:13px;
}

.low-stock{
background:#fee2e2;
color:#dc2626;
padding:6px 12px;
border-radius:20px;
font-size:13px;
}

.out-stock{
background:#e5e7eb;
color:#555;
padding:6px 12px;
border-radius:20px;
font-size:13px;
}

/* ACTION BUTTONS */

.action-buttons{
display:flex;
gap:8px;
}

.view-btn{
background:#3b82f6;
color:white;
border:none;
padding:8px 12px;
border-radius:8px;
cursor:pointer;
}

.edit-btn{
background:#f4c20d;
color:black;
border:none;
padding:8px 12px;
border-radius:8px;
cursor:pointer;
}

.delete-btn{
background:#ef4444;
color:white;
border:none;
padding:8px 12px;
border-radius:8px;
cursor:pointer;
}

/* SUMMARY */

.summary{
margin-top:25px;
display:grid;
grid-template-columns:repeat(4,1fr);
gap:20px;
}

.card{
background:white;
padding:25px;
border-radius:20px;
text-align:center;
box-shadow:0 2px 10px rgba(0,0,0,.05);
}

.card i{
font-size:28px;
color:#f4c20d;
margin-bottom:10px;
}

.card h2{
font-size:32px;
}

/* RESPONSIVE */

@media(max-width:1000px){

.summary{
grid-template-columns:repeat(2,1fr);
}

}

@media(max-width:700px){

.summary{
grid-template-columns:1fr;
}

.filters{
flex-direction:column;
align-items:stretch;
}

.header{
flex-direction:column;
gap:15px;
}

}

</style>
</head>
<body>
<?php $activePage = 'lowstock'; include '../includes/staff-sidebar.php'; ?>


<div class="container">

<!-- HEADER -->

<div class="header">

<div class="logo">

<div class="logo-icon">
<i class="fas fa-boxes-stacked"></i>
</div>

<div>
<h2>StockSync</h2>
<p>Inventory Management System</p>
</div>

</div>


</div>

<!-- TITLE -->

<div class="page-title">
<h1>Product Check</h1>
<p>Monitor, manage and verify all inventory products.</p>
</div>

<!-- SUMMARY CARDS -->

<div class="summary">

<div class="card">
<i class="fas fa-box"></i>
<h2 id="statTotal">0</h2>
<p>Total Products</p>
</div>

<div class="card">
<i class="fas fa-check-circle"></i>
<h2 id="statInStock">0</h2>
<p>Available</p>
</div>

<div class="card">
<i class="fas fa-triangle-exclamation"></i>
<h2 id="statLowStock">0</h2>
<p>Low Stock</p>
</div>

<div class="card">
<i class="fas fa-xmark-circle"></i>
<h2 id="statOutStock">0</h2>
<p>Out of Stock</p>
</div>

</div>




<!-- TABLE -->

<div class="table-section">

<table>

<thead>

<tr>
<th>Product ID</th>
<th>Image</th>
<th>Product Name</th>
<th>Category</th>
<th>Supplier</th>
<th>Stock</th>
<th>Price</th>
<th>Status</th>
<th>Actions</th>
</tr>

</thead>

<tbody id="checkTableBody">
</tbody>

</table>

</div>

</div>

<script>const LOGIN_PAGE = 'userlogin.php';</script>
<script src="../assets/js/api.js"></script>
<script>

async function renderCheck(){
    const tbody = document.getElementById('checkTableBody');
    const searchEl = document.getElementById('searchInput');

    try {
        const products = await apiGet('products', { search: searchEl ? searchEl.value.trim() : '' });

        tbody.innerHTML = products.length ? products.map(p => `
            <tr>
                <td>${escapeHtml(p.code)}</td>
                <td>${productThumb(p, "ui-thumb")}</td>
                <td>${escapeHtml(p.name)}</td>
                <td>${escapeHtml(p.category)}</td>
                <td>${escapeHtml(p.supplier)}</td>
                <td>${p.stock}</td>
                <td>${formatMoney(p.price)}</td>
                <td><span class="status ${p.status_class}">${p.status_label}</span></td>
                <td><button class="view-btn" onclick="viewProduct(${p.id})">View</button></td>
            </tr>
        `).join('') : `<tr><td colspan="9" style="text-align:center;padding:30px;color:#9ca3af;">No products found</td></tr>`;

        let inStock = 0, low = 0, out = 0;
        products.forEach(p => {
            if(p.status_class === 'instock') inStock++;
            else if(p.status_class === 'lowstock') low++;
            else out++;
        });

        const set = (id, value) => { const el = document.getElementById(id); if(el) el.textContent = value; };
        set('statTotal', products.length);
        set('statInStock', inStock);
        set('statLowStock', low);
        set('statOutStock', out);

    } catch(err){
        tbody.innerHTML = `<tr><td colspan="9" style="text-align:center;padding:30px;color:#9ca3af;">${escapeHtml(err.message)}</td></tr>`;
    }
}

async function viewProduct(id){
    try {
        const p = await apiGet('products', { action:'get', id: id });
        alert(
            `Product: ${p.name}\n` +
            `Stock: ${p.stock}\n` +
            `Reorder level: ${p.reorder_level}\n` +
            `Price: Rs ${p.price}`
        );
    } catch(err){
        alert(err.message);
    }
}

const searchEl = document.getElementById('searchInput');
if(searchEl) searchEl.addEventListener('input', renderCheck);

renderCheck();

</script>
</body>
</html>