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
<title>StockSync - Products</title>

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
    overflow-y:auto;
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
}

/* Search */

.search-box{
    background:white;
    padding:15px;
    border-radius:15px;
    margin-bottom:20px;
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
}

.card h4{
    color:#64748b;
}

.card h2{
    margin-top:10px;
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
}

table td{
    padding:15px;
    border-bottom:1px solid #eee;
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

.btn{
    border:none;
    padding:8px 12px;
    border-radius:8px;
    cursor:pointer;
}

.edit{
    background:#3b82f6;
    color:white;
}

.delete{
    background:#ef4444;
    color:white;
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
    margin-bottom:20px;
    color:#111827;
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

.no-results{
    text-align:center;
    color:#64748b;
    padding:20px !important;
}

/* Product image */

.thumb{
    width:44px;
    height:44px;
    border-radius:8px;
    object-fit:cover;
    border:1px solid #e5e7eb;
    background:#f3e8c8;
    display:block;
}

.thumb-empty{
    width:44px;
    height:44px;
    border-radius:8px;
    border:1px solid #e5e7eb;
    background:#f3e8c8;
    color:#b45309;
    display:flex;
    align-items:center;
    justify-content:center;
    font-size:16px;
}

.form-group textarea{
    width:100%;
    padding:10px 12px;
    border:1px solid #e5e7eb;
    border-radius:8px;
    font-size:14px;
    font-family:inherit;
    outline:none;
    resize:vertical;
}

.form-group textarea:focus{
    border-color:#e6a11b;
}

.image-picker{
    display:flex;
    align-items:center;
    gap:14px;
}

.image-preview{
    width:70px;
    height:70px;
    border-radius:10px;
    border:1px solid #e5e7eb;
    background:#f3e8c8;
    color:#b45309;
    display:flex;
    align-items:center;
    justify-content:center;
    font-size:22px;
    overflow:hidden;
    flex-shrink:0;
}

.image-preview img{
    width:100%;
    height:100%;
    object-fit:cover;
}

#prodImage{ display:none; }

.upload-btn{
    display:inline-flex;
    align-items:center;
    gap:8px;
    background:#f3f4f6;
    color:#374151;
    border:1px solid #e5e7eb;
    padding:9px 14px;
    border-radius:8px;
    cursor:pointer;
    font-size:13px;
    font-weight:600;
}

.upload-btn:hover{
    background:#f3e8c8;
    color:#b45309;
}

.upload-hint{
    font-size:12px;
    color:#9ca3af;
    margin-top:6px;
}

/* Toast */

.toast{
    position:fixed;
    bottom:25px;
    right:25px;
    background:#111827;
    color:white;
    padding:14px 20px;
    border-radius:10px;
    font-size:14px;
    opacity:0;
    pointer-events:none;
    transition:.25s;
    z-index:2000;
}

.toast.show{
    opacity:1;
}

.toast.error{
    background:#dc2626;
}

</style>
</head>
<body>
<?php $activePage = 'product'; include '../includes/admin-sidebar.php'; ?>

<!-- Main Content -->

<div class="main">

<div class="navbar">
<h1>Products Management</h1>

<div class="profile">
<i class="fas fa-user-circle fa-2x"></i>
<span><?php echo e($currentUser['name']); ?></span>
</div>
</div>

<div class="header">
<h2>All Products</h2>

<button class="add-btn" id="openAddModal">
<i class="fas fa-plus"></i>
Add Product
</button>
</div>

<div class="search-box">
<input type="text" id="searchInput" placeholder="Search Products...">
</div>

<div class="cards">

<div class="card">
<h4>Total Products</h4>
<h2 id="totalCount">0</h2>
</div>

<div class="card">
<h4>In Stock</h4>
<h2 id="inStockCount">0</h2>
</div>

<div class="card">
<h4>Low Stock</h4>
<h2 id="lowStockCount">0</h2>
</div>

<div class="card">
<h4>Out of Stock</h4>
<h2 id="outStockCount">0</h2>
</div>

</div>

<div class="table-container">

<table>

<thead>
<tr>
<th>ID</th>
<th>Image</th>
<th>Product Name</th>
<th>Category</th>
<th>Price</th>
<th>Stock</th>
<th>Status</th>
<th>Actions</th>
</tr>
</thead>

<tbody id="productTableBody">
</tbody>

</table>

</div>

</div>

<!-- Add Product Modal -->

<div class="modal-overlay" id="modalOverlay">
<div class="modal">
<h3 id="modalTitle">Add New Product</h3>

<form id="addProductForm">

<div class="form-group">
<label for="prodName">Product Name</label>
<input type="text" id="prodName" placeholder="e.g. Wireless Headset">
<div class="form-error" id="nameError">Product name is required.</div>
</div>

<div class="form-group">
<label for="prodDescription">Description</label>
<textarea id="prodDescription" rows="2" placeholder="Short description shown to customers"></textarea>
</div>

<div class="form-group">
<label for="prodCategory">Category</label>
<select id="prodCategory"></select>
</div>

<div class="form-group">
<label for="prodSupplier">Supplier</label>
<select id="prodSupplier"></select>
</div>

<div class="form-group">
<label for="prodPrice">Price (Rs)</label>
<input type="number" id="prodPrice" min="0" placeholder="e.g. 1500">
<div class="form-error" id="priceError">Enter a valid price.</div>
</div>

<div class="form-group">
<label for="prodStock">Stock Quantity</label>
<input type="number" id="prodStock" min="0" placeholder="e.g. 50">
<div class="form-error" id="stockError">Enter a valid stock quantity.</div>
</div>

<div class="form-group">
<label for="prodReorder">Reorder Level</label>
<input type="number" id="prodReorder" min="0" value="10" placeholder="e.g. 10">
</div>

<div class="form-group">
<label for="prodImage">Product Image</label>
<div class="image-picker">
    <div class="image-preview" id="imagePreview"><i class="fas fa-image"></i></div>
    <div>
        <label for="prodImage" class="upload-btn">
            <i class="fas fa-upload"></i> Choose Image
        </label>
        <input type="file" id="prodImage" accept="image/*">
        <div class="upload-hint">JPG, PNG, GIF or WEBP &middot; up to 3MB</div>
    </div>
</div>
</div>

<div class="modal-actions">
<button type="button" class="cancel-btn" id="closeAddModal">Cancel</button>
<button type="submit" class="save-btn">Save Product</button>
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
const form = document.getElementById('addProductForm');
const tableBody = document.getElementById('productTableBody');
const searchInput = document.getElementById('searchInput');

let editingId = null;   // null = adding a new product, otherwise = id being edited

function openModal(){
    modalOverlay.classList.add('open');
    document.getElementById('prodName').focus();
}

function closeModal(){
    modalOverlay.classList.remove('open');
    form.reset();
    clearErrors();
    editingId = null;
    pendingImage = null;
    document.getElementById('imagePreview').innerHTML = '<i class="fas fa-image"></i>';
    document.getElementById('modalTitle').textContent = 'Add New Product';
}

function clearErrors(){
    document.querySelectorAll('.form-error').forEach(el => el.style.display = 'none');
}

openBtn.addEventListener('click', () => {
    editingId = null;
    document.getElementById('modalTitle').textContent = 'Add New Product';
    document.getElementById('prodReorder').value = 10;
    openModal();
});

closeBtn.addEventListener('click', closeModal);

modalOverlay.addEventListener('click', (e) => {
    if(e.target === modalOverlay) closeModal();
});

document.addEventListener('keydown', (e) => {
    if(e.key === 'Escape' && modalOverlay.classList.contains('open')) closeModal();
});

/* Fill the category and supplier dropdowns from the database */
async function loadDropdowns(){
    try {
        const [categories, suppliers] = await Promise.all([
            apiGet('categories'),
            apiGet('suppliers')
        ]);

        document.getElementById('prodCategory').innerHTML =
            categories.map(c => `<option value="${escapeHtml(c.name)}">${escapeHtml(c.name)}</option>`).join('');

        document.getElementById('prodSupplier').innerHTML =
            '<option value="">- none -</option>' +
            suppliers.map(s => `<option value="${escapeHtml(s.name)}">${escapeHtml(s.name)}</option>`).join('');

    } catch(err){
        showMessage(err.message, true);
    }
}

/* Draw the table from whatever the database returns */
async function renderTable(){
    try {
        const products = await apiGet('products', { search: searchInput.value.trim() });

        tableBody.innerHTML = products.length ? products.map(p => `
            <tr data-id="${p.id}">
                <td>${escapeHtml(p.code)}</td>
                <td>${p.image_url
                        ? `<img src="${escapeHtml(p.image_url)}" alt="" class="thumb" onerror="this.outerHTML='<div class=\'thumb-empty\'><i class=\'fas fa-image\'></i></div>'">`
                        : `<div class="thumb-empty"><i class="fas fa-image"></i></div>`}</td>
                <td>${escapeHtml(p.name)}</td>
                <td>${escapeHtml(p.category)}</td>
                <td>${formatMoney(p.price)}</td>
                <td>${p.stock}</td>
                <td><span class="status ${p.status_class}">${p.status_label}</span></td>
                <td>
                    <button class="btn edit" onclick="editProduct(${p.id})">Edit</button>
                    <button class="btn delete" onclick="deleteProduct(${p.id})">Delete</button>
                </td>
            </tr>
        `).join('') : `<tr><td colspan="8" class="no-results">No products match your search.</td></tr>`;

        updateCounts(products);

    } catch(err){
        tableBody.innerHTML = `<tr><td colspan="8" class="no-results">${escapeHtml(err.message)}</td></tr>`;
    }
}

function updateCounts(products){
    let inStock = 0, low = 0, out = 0;

    products.forEach(p => {
        if(p.status_class === 'instock') inStock++;
        else if(p.status_class === 'lowstock') low++;
        else if(p.status_class === 'outstock') out++;
    });

    document.getElementById('totalCount').textContent = products.length;
    document.getElementById('inStockCount').textContent = inStock;
    document.getElementById('lowStockCount').textContent = low;
    document.getElementById('outStockCount').textContent = out;
}

/* Open the modal pre-filled so a product can be edited */
async function editProduct(id){
    try {
        const p = await apiGet('products', { action:'get', id: id });

        editingId = id;
        document.getElementById('modalTitle').textContent = 'Edit Product';
        document.getElementById('prodName').value = p.name;
        document.getElementById('prodDescription').value = p.description || '';
        document.getElementById('prodCategory').value = p.category;
        document.getElementById('prodSupplier').value = p.supplier || '';
        document.getElementById('prodPrice').value = p.price;
        document.getElementById('prodStock').value = p.stock;
        document.getElementById('prodReorder').value = p.reorder_level;

        document.getElementById('imagePreview').innerHTML = p.image_url
            ? `<img src="${escapeHtml(p.image_url)}" alt="">`
            : '<i class="fas fa-image"></i>';

        openModal();

    } catch(err){
        showMessage(err.message, true);
    }
}

async function deleteProduct(id){
    if(!confirm('Are you sure you want to delete this product?')) return;

    try {
        await apiPost('products', { action:'delete', id: id });
        showMessage('Product deleted successfully.');
        renderTable();
    } catch(err){
        showMessage(err.message, true);
    }
}

form.addEventListener('submit', async function(e){
    e.preventDefault();
    clearErrors();

    const name = document.getElementById('prodName').value.trim();
    const description = document.getElementById('prodDescription').value.trim();
    const category = document.getElementById('prodCategory').value;
    const supplier = document.getElementById('prodSupplier').value;
    const price = parseFloat(document.getElementById('prodPrice').value);
    const stock = parseInt(document.getElementById('prodStock').value, 10);
    const reorder = parseInt(document.getElementById('prodReorder').value, 10);

    let hasError = false;

    if(!name){
        document.getElementById('nameError').style.display = 'block';
        hasError = true;
    }
    if(isNaN(price) || price < 0){
        document.getElementById('priceError').style.display = 'block';
        hasError = true;
    }
    if(isNaN(stock) || stock < 0){
        document.getElementById('stockError').style.display = 'block';
        hasError = true;
    }

    if(hasError) return;

    const payload = {
        action: editingId ? 'update' : 'create',
        name: name,
        description: description,
        category: category,
        supplier: supplier,
        price: price,
        stock: stock,
        reorder_level: isNaN(reorder) ? 10 : reorder
    };

    if(editingId) payload.id = editingId;

    try {
        const result = await apiPost('products', payload);

        // A new product gets its id back; an edit already has one.
        const productId = editingId || (result && result.id);

        if(pendingImage && productId){
            await uploadImage(productId, pendingImage);
        }

        showMessage(editingId ? 'Product updated successfully.' : 'Product added successfully.');
        closeModal();
        renderTable();
    } catch(err){
        showMessage(err.message, true);
    }
});

/* The picture is chosen first and sent once the product row exists,
   because the upload needs a product id to attach to. */
let pendingImage = null;

document.getElementById('prodImage').addEventListener('change', function(){
    const file = this.files[0];
    if(!file) return;

    if(file.size > 3 * 1024 * 1024){
        showMessage('Image must be under 3MB.', true);
        this.value = '';
        return;
    }

    pendingImage = file;

    const reader = new FileReader();
    reader.onload = e => {
        document.getElementById('imagePreview').innerHTML = `<img src="${e.target.result}" alt="">`;
    };
    reader.readAsDataURL(file);
});

async function uploadImage(productId, file){
    const formData = new FormData();
    formData.append('kind', 'product');
    formData.append('product_id', productId);
    formData.append('image', file);

    const response = await fetch('../api/upload.php', {
        method: 'POST',
        credentials: 'same-origin',
        body: formData
    });

    const result = await response.json();
    if(!result.success) throw new Error(result.message);
}

// simple live search across name/category/id - handled by the database
searchInput.addEventListener('input', renderTable);

loadDropdowns();
renderTable();

</script>

</body>
</html>
