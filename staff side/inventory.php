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
    background:#f5f6fa;
    color:#333;
}

.container{
    width:95%;
    margin:auto;
    padding:20px;
}

/* NAVBAR */

.navbar{
    background:#fff;
    padding:20px 30px;
    border-radius:20px;
    display:flex;
    justify-content:space-between;
    align-items:center;
    box-shadow:0 2px 10px rgba(0,0,0,0.05);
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
    border-radius:15px;
    display:flex;
    justify-content:center;
    align-items:center;
    color:#fff;
    font-size:24px;
}

.logo h2{
    color:#f4c20d;
}

.logo p{
    color:#777;
    font-size:14px;
}

.search{
    position:relative;
    width:400px;
}

.search input{
    width:100%;
    padding:14px 20px 14px 45px;
    border:1px solid #ddd;
    border-radius:12px;
    outline:none;
}

.search i{
    position:absolute;
    left:15px;
    top:15px;
    color:#999;
}

.nav-right{
    display:flex;
    align-items:center;
    gap:25px;
}

.notification{
    position:relative;
    font-size:20px;
}

.badge{
    position:absolute;
    top:-8px;
    right:-8px;
    width:18px;
    height:18px;
    background:#f4c20d;
    color:#fff;
    font-size:10px;
    border-radius:50%;
    display:flex;
    justify-content:center;
    align-items:center;
}

.user{
    display:flex;
    align-items:center;
    gap:10px;
}

.user img{
    width:45px;
    height:45px;
    border-radius:50%;
}

/* PAGE HEADER */

.page-header{
    margin-top:25px;
    display:flex;
    justify-content:space-between;
    align-items:center;
}

.page-header h1{
    font-size:32px;
}

.page-header p{
    color:#777;
    margin-top:5px;
}

.add-btn{
    background:#f4c20d;
    color:#000;
    border:none;
    padding:14px 24px;
    border-radius:12px;
    font-weight:600;
    cursor:pointer;
}

/* STATS */

.stats{
    margin-top:25px;
    display:grid;
    grid-template-columns:repeat(4,1fr);
    gap:20px;
}

.card{
    background:#fff;
    padding:25px;
    border-radius:20px;
    box-shadow:0 2px 10px rgba(0,0,0,.05);
}

.card-top{
    display:flex;
    justify-content:space-between;
    align-items:center;
}

.card i{
    color:#f4c20d;
    font-size:28px;
}

.card h2{
    margin-top:15px;
    font-size:34px;
}

.card p{
    color:#777;
}

/* TABLE */

.table-section{
    background:#fff;
    margin-top:25px;
    padding:25px;
    border-radius:20px;
    box-shadow:0 2px 10px rgba(0,0,0,.05);
}

.section-title{
    display:flex;
    justify-content:space-between;
    margin-bottom:20px;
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

.available{
    background:#dcfce7;
    color:#15803d;
    padding:5px 12px;
    border-radius:20px;
}

.low{
    background:#fee2e2;
    color:#dc2626;
    padding:5px 12px;
    border-radius:20px;
}

/* BOTTOM */

.bottom{
    margin-top:25px;
    display:grid;
    grid-template-columns:1fr 1fr;
    gap:20px;
}

.summary,
.alerts{
    background:#fff;
    padding:25px;
    border-radius:20px;
    box-shadow:0 2px 10px rgba(0,0,0,.05);
}

.summary-item{
    margin:20px 0;
}

.summary-item h2{
    color:#f4c20d;
}

.progress{
    width:100%;
    height:12px;
    background:#eee;
    border-radius:20px;
    overflow:hidden;
}

.progress span{
    display:block;
    width:75%;
    height:100%;
    background:#f4c20d;
}

.alert{
    padding:15px;
    background:#fff8df;
    border-left:5px solid #f4c20d;
    margin-bottom:15px;
    border-radius:10px;
}

/* RESPONSIVE */

@media(max-width:1000px){

.stats{
    grid-template-columns:repeat(2,1fr);
}

.bottom{
    grid-template-columns:1fr;
}

.search{
    display:none;
}

}

@media(max-width:700px){

.stats{
    grid-template-columns:1fr;
}

.navbar{
    flex-direction:column;
    gap:15px;
}

.page-header{
    flex-direction:column;
    gap:15px;
    text-align:center;
}

table{
    display:block;
    overflow-x:auto;
}

}

</style>
</head>
<body>
<?php $activePage = 'inventory'; include '../includes/staff-sidebar.php'; ?>


<div class="container">

    <!-- NAVBAR -->

    <div class="navbar">

        <div class="logo">
            <div class="logo-icon">
                <i class="fa-solid fa-cube"></i>
            </div>

            <div>
                <h2>StockSync</h2>
                <p>Inventory Management System</p>
            </div>
        </div>

        <div class="search">
            <i class="fa-solid fa-magnifying-glass"></i>
            <input type="text" placeholder="Search products...">
        </div>

        <div class="nav-right">

            <div class="notification">
                <a href="notification.php"><i class="fa-regular fa-bell"></i></a>
                <div class="badge">3</div>
            </div>

        

        </div>

    </div>

    <!-- HEADER -->

    <div class="page-header">

        <div>
            <h1>My Inventory</h1>
            <p>Manage products, stock levels and inventory records.</p>
        </div>

        <button class="add-btn">
            <i class="fa-solid fa-plus"></i>
            Add Product
        </button>

    </div>

    <!-- STATS -->

    <div class="stats">

        <div class="card">
            <div class="card-top">
                <span>Total Products</span>
                <i class="fa-solid fa-boxes-stacked"></i>
            </div>
            <h2 id="statTotal">0</h2>
            <p>All products</p>
        </div>

        <div class="card">
            <div class="card-top">
                <span>In Stock</span>
                <i class="fa-solid fa-check-circle"></i>
            </div>
            <h2 id="statInStock">0</h2>
            <p>Available products</p>
        </div>

        <div class="card">
            <div class="card-top">
                <span>Low Stock</span>
                <i class="fa-solid fa-triangle-exclamation"></i>
            </div>
            <h2 id="statLowStock">0</h2>
            <p>Need restocking</p>
        </div>

        <div class="card">
            <div class="card-top">
                <span>Inventory Value</span>
                <i class="fa-solid fa-warehouse"></i>
            </div>
            <h2 id="statValue">Rs 0</h2>
            <p>Total value</p>
        </div>

    </div>

    <!-- PRODUCT TABLE -->

    <div class="table-section">

        <div class="section-title">
            <h2>Inventory Details</h2>
        </div>

        <table>

            <tr>
                <th>Image</th>
<th>Product</th>
                <th>Category</th>
                <th>Stock</th>
                <th>Price</th>
                <th>Status</th>
            </tr>
            <tbody id="inventoryTableBody">
            </tbody>
        </table>

    </div>

    <!-- SUMMARY -->

    <div class="bottom">

        <div class="summary">

            <h2>Inventory Summary</h2>

            <div class="summary-item">
                <p>Quantity In Hand</p>
                <h2>10,458</h2>
            </div>

            <div class="summary-item">
                <p>Quantity To Receive</p>
                <h2>568</h2>
            </div>

            <div class="summary-item">
                <p>Inventory Health</p>
                <div class="progress">
                    <span></span>
                </div>
                <p style="margin-top:10px;">75% Healthy</p>
            </div>

        </div>

        <div class="alerts">

            <h2>Low Stock Alerts</h2>

            <div class="alert">
                Monitor - Only 15 units remaining.
            </div>

            <div class="alert">
                Printer Ink - Only 8 units remaining.
            </div>

            <div class="alert">
                External Hard Drive - Only 5 units remaining.
            </div>

        </div>

    </div>

</div>

<script>const LOGIN_PAGE = 'userlogin.php';</script>
<script src="../assets/js/api.js"></script>
<script>

/* Load the real inventory from the database */
async function renderInventory(){
    const tbody = document.getElementById('inventoryTableBody');

    try {
        const products = await apiGet('products');

        tbody.innerHTML = products.length ? products.map(p => `
            <tr>
                <td>${productThumb(p, "ui-thumb")}</td>
                <td>${escapeHtml(p.name)}</td>
                <td>${escapeHtml(p.category)}</td>
                <td>${p.stock}</td>
                <td>${formatMoney(p.price)}</td>
                <td><span class="${p.status_class === 'instock' ? 'available' : 'lowstock'}">${p.status_label}</span></td>
            </tr>
        `).join('') : `<tr><td colspan="6" style="text-align:center;padding:30px;color:#9ca3af;">No products found</td></tr>`;

        updateCards(products);

    } catch(err){
        tbody.innerHTML = `<tr><td colspan="6" style="text-align:center;padding:30px;color:#9ca3af;">${escapeHtml(err.message)}</td></tr>`;
    }
}

function updateCards(products){
    let inStock = 0, low = 0, value = 0;

    products.forEach(p => {
        if(p.status_class === 'instock') inStock++;
        else low++;
        value += Number(p.price) * Number(p.stock);
    });

    document.getElementById('statTotal').textContent = products.length;
    document.getElementById('statInStock').textContent = inStock;
    document.getElementById('statLowStock').textContent = low;
    document.getElementById('statValue').textContent = formatMoney(value);
}

renderInventory();

</script>
</body>
</html>