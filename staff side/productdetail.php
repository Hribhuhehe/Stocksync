<?php
require_once '../includes/auth.php';
require_once '../includes/helpers.php';

// Any signed-in member of staff may open this page.
require_login('userlogin.php');

$currentUser = current_user();

// The product is loaded in PHP so the page has real content straight
// away, even before any JavaScript runs.
$productId = (int)($_GET['id'] ?? 0);

$stmt = $conn->prepare("SELECT * FROM products WHERE id = ?");
$stmt->bind_param("i", $productId);
$stmt->execute();
$product = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$product) {
    header("Location: products.php?error=notfound");
    exit();
}

$state = stock_status((int)$product['stock'], (int)$product['reorder_level']);

// Recent movements tell the story of how the stock got where it is.
$stmt = $conn->prepare(
    "SELECT m.*, u.name AS user_name
     FROM stock_movements m
     LEFT JOIN users u ON u.id = m.user_id
     WHERE m.product_id = ?
     ORDER BY m.id DESC
     LIMIT 8"
);
$stmt->bind_param("i", $productId);
$stmt->execute();
$result = $stmt->get_result();

$movements = [];
while ($row = $result->fetch_assoc()) {
    $movements[] = $row;
}
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="api-base" content="../api/">
<title>StockSync - <?php echo e($product['name']); ?></title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<style>
    *{ box-sizing:border-box; margin:0; padding:0; }
    body{ background:var(--bg); }

    .detail-grid{
        display:grid;
        grid-template-columns:minmax(260px, 380px) 1fr;
        gap:28px;
        align-items:start;
    }

    .detail-media{
        background:var(--card);
        border:1px solid var(--border);
        border-radius:var(--radius);
        height:320px;
        display:flex;
        align-items:center;
        justify-content:center;
        overflow:hidden;
    }
    .detail-media img{ width:100%; height:100%; object-fit:cover; }
    .detail-media .placeholder{
        display:flex; flex-direction:column; align-items:center; gap:10px;
        color:var(--gold-dark); opacity:.6;
    }
    .detail-media .placeholder i{ font-size:58px; }
    .detail-media .placeholder span{ font-size:13px; }

    .detail-cat{
        font-size:12px; text-transform:uppercase; letter-spacing:.5px;
        color:var(--text-muted); font-weight:600;
    }
    .detail-name{ font-size:26px; font-weight:800; margin:6px 0 10px; }

    .stock-figure{
        display:flex; align-items:baseline; gap:10px; margin:16px 0;
    }
    .stock-figure .num{ font-size:34px; font-weight:800; color:var(--text-primary); }
    .stock-figure .unit{ font-size:14px; color:var(--text-secondary); }

    .detail-meta{
        border-top:1px solid var(--border);
        border-bottom:1px solid var(--border);
        padding:16px 0; margin:18px 0;
        display:grid; grid-template-columns:repeat(2, 1fr); gap:14px;
    }
    .detail-meta div span{ display:block; font-size:12px; color:var(--text-muted); margin-bottom:3px; }
    .detail-meta div strong{ font-size:14px; font-weight:600; }

    .breadcrumb{ font-size:13px; color:var(--text-secondary); margin-bottom:18px; }
    .breadcrumb a{ color:var(--gold-dark); text-decoration:none; font-weight:600; }
    .breadcrumb a:hover{ text-decoration:underline; }

    .section{ margin-top:28px; }
    .section h2{ font-size:17px; margin-bottom:14px; }

    .move-row{
        display:flex; align-items:center; gap:12px;
        padding:11px 0; border-bottom:1px solid var(--border); font-size:14px;
    }
    .move-row:last-child{ border-bottom:none; }
    .move-badge{
        width:30px; height:30px; border-radius:8px;
        display:flex; align-items:center; justify-content:center;
        font-size:13px; flex-shrink:0;
    }
    .move-badge.in{ background:#DCFCE7; color:#15803D; }
    .move-badge.out{ background:#FEE2E2; color:#DC2626; }
    .move-row .grow{ flex:1; min-width:0; }
    .move-row .when{ font-size:12px; color:var(--text-muted); white-space:nowrap; }

    @media(max-width:820px){
        .detail-grid{ grid-template-columns:1fr; }
        .detail-media{ height:250px; }
    }
</style>
</head>
<body>

<?php $activePage = 'products'; include '../includes/staff-sidebar.php'; ?>

<div class="ui-page">

    <div class="breadcrumb">
        <a href="products.php">Products</a> &rsaquo; <?php echo e($product['name']); ?>
    </div>

    <div class="detail-grid">

        <!-- Product image -->
        <div class="detail-media">
            <?php if (!empty($product['image']) && is_file(__DIR__ . '/../' . $product['image'])): ?>
                <img src="../<?php echo e($product['image']); ?>" alt="<?php echo e($product['name']); ?>">
            <?php else: ?>
                <div class="placeholder">
                    <i class="fas fa-box-open"></i>
                    <span>No image available</span>
                </div>
            <?php endif; ?>
        </div>

        <!-- Product information -->
        <div>
            <div class="detail-cat"><?php echo e($product['category'] ?: 'Uncategorised'); ?></div>
            <h1 class="detail-name"><?php echo e($product['name']); ?></h1>

            <span class="ui-status <?php echo $state['cls']; ?>"><?php echo $state['label']; ?></span>

            <div class="stock-figure">
                <span class="num"><?php echo (int)$product['stock']; ?></span>
                <span class="unit">units in stock &middot; reorder at <?php echo (int)$product['reorder_level']; ?></span>
            </div>

            <p style="font-size:14px; line-height:1.7; color:var(--text-secondary);">
                <?php echo $product['description'] !== ''
                    ? e($product['description'])
                    : 'No description has been added for this product yet.'; ?>
            </p>

            <div class="detail-meta">
                <div>
                    <span>Product Code</span>
                    <strong><?php echo e($product['code']); ?></strong>
                </div>
                <div>
                    <span>Warehouse</span>
                    <strong><?php echo e($product['warehouse'] ?: '-'); ?></strong>
                </div>
                <div>
                    <span>Supplier</span>
                    <strong><?php echo e($product['supplier'] ?: '-'); ?></strong>
                </div>
                <div>
                    <span>Unit Price</span>
                    <strong>Rs <?php echo number_format((float)$product['price']); ?></strong>
                </div>
            </div>

            <div style="display:flex; gap:10px; flex-wrap:wrap;">
                <button class="ui-btn ui-btn-primary" onclick="openRecordForm()">
                    <i class="fas fa-pen-to-square"></i> Update Product Record
                </button>
                <a href="receive.php" class="ui-btn ui-btn-secondary">
                    <i class="fas fa-truck-ramp-box"></i> Receive Stock
                </a>
            </div>

            <!-- Update Product Record - the Floor Staff use case -->
            <div class="ui-card" id="recordForm" style="display:none; margin-top:20px;">
                <h3 style="font-size:15px; margin-bottom:14px;">Update Product Record</h3>

                <div class="ui-field">
                    <label for="fieldDescription">Description</label>
                    <textarea id="fieldDescription" rows="3"><?php echo e($product['description']); ?></textarea>
                </div>

                <div style="display:grid; grid-template-columns:1fr 1fr; gap:14px;">
                    <div class="ui-field">
                        <label for="fieldWarehouse">Warehouse</label>
                        <input type="text" id="fieldWarehouse" value="<?php echo e($product['warehouse']); ?>">
                    </div>
                    <div class="ui-field">
                        <label for="fieldReorder">Reorder Level</label>
                        <input type="number" id="fieldReorder" min="0" value="<?php echo (int)$product['reorder_level']; ?>">
                    </div>
                </div>

                <p style="font-size:12px; color:var(--text-muted); margin-bottom:14px;">
                    Pricing is managed by the Store Manager and cannot be changed here.
                </p>

                <div style="display:flex; gap:10px;">
                    <button class="ui-btn ui-btn-primary" onclick="saveRecord()">
                        <i class="fas fa-floppy-disk"></i> Save Changes
                    </button>
                    <button class="ui-btn ui-btn-secondary" onclick="closeRecordForm()">Cancel</button>
                </div>
            </div>
        </div>

    </div>

    <!-- Stock movement history -->
    <div class="section">
        <h2>Recent Stock Movement</h2>
        <div class="ui-card">
            <?php if (empty($movements)): ?>
                <p style="color:var(--text-muted); font-size:14px;">No stock movement recorded for this product yet.</p>
            <?php else: ?>
                <?php foreach ($movements as $move): ?>
                <div class="move-row">
                    <div class="move-badge <?php echo e($move['type']); ?>">
                        <i class="fas fa-arrow-<?php echo $move['type'] === 'in' ? 'down' : 'up'; ?>"></i>
                    </div>
                    <div class="grow">
                        <strong><?php echo $move['type'] === 'in' ? '+' : '-'; ?><?php echo (int)$move['quantity']; ?> units</strong>
                        <?php if ($move['note'] !== ''): ?>
                            &mdash; <?php echo e($move['note']); ?>
                        <?php endif; ?>
                        <?php if ($move['user_name']): ?>
                            <span style="color:var(--text-muted);">by <?php echo e($move['user_name']); ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="when"><?php echo e(date('M d, H:i', strtotime($move['created_at']))); ?></div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

</div>

<div class="ui-toast" id="toast"><span id="toastMsg"></span></div>

<script>const LOGIN_PAGE = 'userlogin.php';</script>
<script src="../assets/js/api.js"></script>
<script>

const PRODUCT_ID = <?php echo (int)$product['id']; ?>;

function openRecordForm(){
    document.getElementById('recordForm').style.display = '';
    document.getElementById('fieldDescription').focus();
}

function closeRecordForm(){
    document.getElementById('recordForm').style.display = 'none';
}

/* Save the operational fields a staff member is allowed to change */
async function saveRecord(){
    try {
        await apiPost('products', {
            action: 'update_record',
            id: PRODUCT_ID,
            description: document.getElementById('fieldDescription').value.trim(),
            warehouse: document.getElementById('fieldWarehouse').value.trim(),
            reorder_level: document.getElementById('fieldReorder').value
        });

        showMessage('Product record updated.');
        setTimeout(() => window.location.reload(), 800);

    } catch(err){
        showMessage(err.message, true);
    }
}

</script>
</body>
</html>
