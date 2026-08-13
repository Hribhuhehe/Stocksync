<?php
require_once '../includes/auth.php';
require_once '../includes/helpers.php';

// Any signed-in user may open this page.
require_login('userlogin.php');

$currentUser = current_user();

// Categories fill the filter dropdown.
$categories = [];
$res = $conn->query("SELECT name FROM categories WHERE status = 'Active' ORDER BY name ASC");
while ($row = $res->fetch_assoc()) {
    $categories[] = $row['name'];
}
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
    *{ box-sizing:border-box; margin:0; padding:0; }
    body{ background:var(--bg); }

    /* Filter bar, built from the same card + field styles as the rest */
    .filters{
        display:flex;
        gap:12px;
        margin-bottom:24px;
        flex-wrap:wrap;
    }
    .filters .search-field{
        flex:1;
        min-width:220px;
        position:relative;
    }
    .filters .search-field i{
        position:absolute;
        left:14px;
        top:50%;
        transform:translateY(-50%);
        color:var(--text-muted);
        font-size:14px;
    }
    .filters .search-field input{
        width:100%;
        padding:11px 13px 11px 40px;
        border:1px solid var(--border);
        border-radius:9px;
        font-size:14px;
        font-family:inherit;
        outline:none;
        background:#fff;
    }
    .filters .search-field input:focus{
        border-color:var(--gold);
        box-shadow:0 0 0 3px rgba(245,166,35,.15);
    }
    .filters select{
        padding:11px 13px;
        border:1px solid var(--border);
        border-radius:9px;
        font-size:14px;
        font-family:inherit;
        background:#fff;
        outline:none;
        cursor:pointer;
    }
    .filters select:focus{ border-color:var(--gold); }

    .result-count{
        font-size:13px;
        color:var(--text-secondary);
        margin-bottom:16px;
    }

    .stock-note{
        font-size:12px;
        color:var(--text-muted);
    }
</style>
</head>
<body>

<?php $activePage = 'products'; include '../includes/staff-sidebar.php'; ?>

<div class="ui-page">

    <div class="ui-page-head">
        <div>
            <h1>Products</h1>
            <p>Look up any product to see its details, stock level and history.</p>
        </div>
        <a href="lowstock.php" class="ui-btn ui-btn-secondary">
            <i class="fas fa-triangle-exclamation"></i> Low Stock Alerts
        </a>
    </div>

    <!-- Filters -->
    <div class="filters">
        <div class="search-field">
            <i class="fas fa-search"></i>
            <input type="text" id="searchInput" placeholder="Search products by name, code or supplier...">
        </div>

        <select id="categoryFilter">
            <option value="">All categories</option>
            <?php foreach ($categories as $category): ?>
                <option value="<?php echo e($category); ?>"><?php echo e($category); ?></option>
            <?php endforeach; ?>
        </select>

        <select id="stockFilter">
            <option value="all">All products</option>
            <option value="instock">In stock</option>
            <option value="lowstock">Low stock</option>
            <option value="outstock">Out of stock</option>
        </select>
    </div>

    <div class="result-count" id="resultCount"></div>

    <div id="productArea">
        <p style="color:var(--text-muted);">Loading products…</p>
    </div>

</div>

<div class="ui-toast" id="toast"><span id="toastMsg"></span></div>

<script>const LOGIN_PAGE = 'userlogin.php';</script>
<script src="../assets/js/api.js"></script>
<script>

const searchInput = document.getElementById('searchInput');
const categoryFilter = document.getElementById('categoryFilter');
const stockFilter = document.getElementById('stockFilter');

/* Draw the catalogue from the database */
async function renderProducts(){
    const area = document.getElementById('productArea');
    const count = document.getElementById('resultCount');

    try {
        let products = await apiGet('products', {
            search: searchInput.value.trim(),
            status: stockFilter.value
        });

        // Category is filtered here so one request covers every combination.
        const category = categoryFilter.value;
        if(category){
            products = products.filter(p => p.category === category);
        }

        count.textContent = products.length
            ? `${products.length} product${products.length === 1 ? '' : 's'} found`
            : '';

        if(!products.length){
            area.innerHTML = `
                <div class="ui-card">
                    <div class="ui-empty-state">
                        <i class="fas fa-box-open"></i>
                        <h3>No products found</h3>
                        <p>Try a different search or clear the filters.</p>
                        <button class="ui-btn ui-btn-secondary" onclick="resetFilters()">Clear filters</button>
                    </div>
                </div>`;
            return;
        }

        area.innerHTML = `<div class="ui-product-grid">` + products.map(p => `
            <div class="ui-product-card">
                <a href="productdetail.php?id=${p.id}" class="ui-product-media">
                    ${p.image_url
                        ? `<img src="${escapeHtml(p.image_url)}" alt="${escapeHtml(p.name)}"
                             onerror="this.outerHTML='<i class=\\'fas fa-box-open\\'></i>'">`
                        : `<i class="fas fa-box-open"></i>`}
                </a>

                <div class="ui-product-body">
                    <div class="ui-product-cat">${escapeHtml(p.category || 'Uncategorised')}</div>
                    <h3 class="ui-product-name">${escapeHtml(p.name)}</h3>
                    <span class="ui-status ${p.status_class}" style="align-self:flex-start;">${p.status_label}</span>
                    <div class="ui-product-price">${formatMoney(p.price)}</div>
                    <div class="stock-note">${p.stock} in stock</div>
                </div>

                <div class="ui-product-actions">
                    <a href="productdetail.php?id=${p.id}" class="ui-btn ui-btn-secondary ui-btn-sm">
                        <i class="fas fa-eye"></i> View Details
                    </a>
                    <a href="productdetail.php?id=${p.id}" class="ui-btn ui-btn-primary ui-btn-sm">
                        <i class="fas fa-pen-to-square"></i> Update Record
                    </a>
                </div>
            </div>
        `).join('') + `</div>`;

    } catch(err){
        area.innerHTML = `<div class="ui-card"><p style="color:var(--red);">${escapeHtml(err.message)}</p></div>`;
    }
}


function resetFilters(){
    searchInput.value = '';
    categoryFilter.value = '';
    stockFilter.value = 'all';
    renderProducts();
}

searchInput.addEventListener('input', renderProducts);
categoryFilter.addEventListener('change', renderProducts);
stockFilter.addEventListener('change', renderProducts);

renderProducts();

</script>
</body>
</html>
