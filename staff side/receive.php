<?php
require_once '../includes/auth.php';
require_once '../includes/helpers.php';

// Any signed-in member of staff may receive a delivery.
require_login('userlogin.php');

$currentUser = current_user();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="api-base" content="../api/">
<title>StockSync - Receive Product</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<style>
    *{ box-sizing:border-box; margin:0; padding:0; }
    body{ background:var(--bg); }

    .delivery-card{
        background:var(--card);
        border:1px solid var(--border);
        border-radius:var(--radius);
        padding:20px;
        margin-bottom:16px;
    }
    .delivery-head{
        display:flex;
        align-items:center;
        justify-content:space-between;
        gap:14px;
        flex-wrap:wrap;
        margin-bottom:14px;
    }
    .delivery-head h3{ font-size:16px; margin:0; }
    .delivery-head .meta{ font-size:13px; color:var(--text-secondary); margin-top:3px; }

    .lines{ border-top:1px solid var(--border); }
    .line{
        display:grid;
        grid-template-columns:1fr 110px 110px;
        gap:12px;
        align-items:center;
        padding:11px 0;
        border-bottom:1px solid var(--border);
        font-size:14px;
    }
    .line:last-child{ border-bottom:none; }
    .line .name{ font-weight:600; }
    .line .sub{ font-size:12px; color:var(--text-muted); }
    .line .label{ font-size:12px; color:var(--text-muted); display:block; margin-bottom:3px; }
    .line input{
        width:100%;
        padding:8px 10px;
        border:1px solid var(--border);
        border-radius:8px;
        font-size:14px;
        font-family:inherit;
        text-align:center;
        outline:none;
    }
    .line input:focus{ border-color:var(--gold); }
    .line-head{
        display:grid;
        grid-template-columns:1fr 110px 110px;
        gap:12px;
        padding:0 0 8px;
        font-size:12px;
        color:var(--text-muted);
        font-weight:600;
    }

    .delivery-actions{
        display:flex;
        gap:10px;
        justify-content:flex-end;
        margin-top:16px;
        padding-top:16px;
        border-top:1px solid var(--border);
    }

    @media(max-width:640px){
        .line, .line-head{ grid-template-columns:1fr 80px 80px; }
    }
</style>
</head>
<body>

<?php $activePage = 'receive'; include '../includes/staff-sidebar.php'; ?>

<div class="ui-page">

    <div class="ui-page-head">
        <div>
            <h1>Receive Product</h1>
            <p>Check in deliveries from suppliers. Receiving a delivery adds the units to stock.</p>
        </div>
        <a href="inventory.php" class="ui-btn ui-btn-secondary">
            <i class="fas fa-box"></i> View Stock Levels
        </a>
    </div>

    <div id="deliveryArea">
        <p style="color:var(--text-muted);">Loading deliveries…</p>
    </div>

</div>

<div class="ui-toast" id="toast"><span id="toastMsg"></span></div>

<script>const LOGIN_PAGE = 'userlogin.php';</script>
<script src="../assets/js/api.js"></script>
<script>

/* Show every restock order that is still waiting to arrive */
async function renderDeliveries(){
    const area = document.getElementById('deliveryArea');

    try {
        const orders = await apiGet('restock');
        const waiting = orders.filter(o => o.status === 'Pending' || o.status === 'Ordered');

        if(!waiting.length){
            area.innerHTML = `
                <div class="ui-card">
                    <div class="ui-empty-state">
                        <i class="fas fa-truck"></i>
                        <h3>No deliveries waiting</h3>
                        <p>When the Store Manager raises a restock order it will appear here, ready to check in.</p>
                        <a href="lowstock.php" class="ui-btn ui-btn-secondary">
                            <i class="fas fa-triangle-exclamation"></i> View Low Stock Alerts
                        </a>
                    </div>
                </div>`;
            return;
        }

        // Load the lines of each waiting order so they can be counted in.
        const detailed = await Promise.all(
            waiting.map(o => apiGet('restock', { action:'get', id: o.id }))
        );

        area.innerHTML = detailed.map(o => `
            <div class="delivery-card" data-order="${o.id}">
                <div class="delivery-head">
                    <div>
                        <h3>${escapeHtml(o.code)} &mdash; ${escapeHtml(o.supplier_name)}</h3>
                        <div class="meta">
                            Raised by ${escapeHtml(o.created_by_name || '-')}
                            ${o.expected_date ? ' &middot; expected ' + escapeHtml(o.expected_date) : ''}
                            &middot; <span class="ui-status ${o.status.toLowerCase()}">${escapeHtml(o.status)}</span>
                        </div>
                    </div>
                </div>

                <div class="line-head">
                    <span>Product</span>
                    <span style="text-align:center;">Ordered</span>
                    <span style="text-align:center;">Receiving</span>
                </div>

                <div class="lines">
                    ${o.items.map(i => `
                        <div class="line" data-item="${i.id}">
                            <div>
                                <div class="name">${escapeHtml(i.product_name)}</div>
                                <div class="sub">${escapeHtml(i.product_code || '-')} &middot; ${i.current_stock ?? 0} currently in stock</div>
                            </div>
                            <div style="text-align:center;"><strong>${i.quantity_ordered}</strong></div>
                            <div>
                                <input type="number" class="receive-qty" min="0"
                                       max="${i.quantity_ordered}" value="${i.quantity_ordered}">
                            </div>
                        </div>
                    `).join('')}
                </div>

                <div class="delivery-actions">
                    <button class="ui-btn ui-btn-secondary" onclick="receiveNone(${o.id})">
                        <i class="fas fa-xmark"></i> Not Arrived
                    </button>
                    <button class="ui-btn ui-btn-primary" onclick="receiveDelivery(${o.id}, this)">
                        <i class="fas fa-check"></i> Receive Into Stock
                    </button>
                </div>
            </div>
        `).join('');

    } catch(err){
        area.innerHTML = `<div class="ui-card"><p style="color:var(--red);">${escapeHtml(err.message)}</p></div>`;
    }
}

/* Send the quantities that actually turned up */
async function receiveDelivery(orderId, button){
    const card = document.querySelector(`.delivery-card[data-order="${orderId}"]`);
    const received = [];

    card.querySelectorAll('.line').forEach(line => {
        const quantity = parseInt(line.querySelector('.receive-qty').value, 10) || 0;
        if(quantity > 0){
            received.push({ item_id: line.dataset.item, quantity: quantity });
        }
    });

    if(!received.length){
        showMessage('Enter at least one quantity to receive.', true);
        return;
    }

    if(!confirm('Receive these quantities into stock? Stock levels will go up immediately.')) return;

    button.disabled = true;
    const original = button.innerHTML;
    button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Receiving…';

    try {
        await apiPost('restock', { action:'receive', id: orderId, received: received });
        showMessage('Delivery received. Stock has been updated.');
        renderDeliveries();

    } catch(err){
        showMessage(err.message, true);
        button.disabled = false;
        button.innerHTML = original;
    }
}

/* Nothing arrived - just clear the quantity boxes */
function receiveNone(orderId){
    const card = document.querySelector(`.delivery-card[data-order="${orderId}"]`);
    card.querySelectorAll('.receive-qty').forEach(input => input.value = 0);
    showMessage('Quantities cleared. Enter what actually arrived, then receive.');
}

renderDeliveries();

</script>
</body>
</html>
