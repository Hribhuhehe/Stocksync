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
<title>StockSync - Stock Audit</title>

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
}

.main{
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

.add-btn:hover{ background:#d18f0f; }

.btn-secondary{
    background:#fff;
    color:#374151;
    border:1px solid #e5e7eb;
    padding:12px 20px;
    border-radius:10px;
    cursor:pointer;
    font-size:15px;
    font-weight:600;
    display:inline-flex;
    align-items:center;
    gap:8px;
}

.btn-secondary:hover{ background:#f3e8c8; color:#b45309; }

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

.card h4{ color:#6b7280; margin-bottom:10px; }
.card h2{ color:#111827; font-size:32px; }

/* Table */

.table-container{
    background:white;
    padding:20px;
    border-radius:20px;
    overflow-x:auto;
    box-shadow:0 2px 10px rgba(0,0,0,0.05);
    margin-bottom:25px;
}

.table-container h3{
    margin-bottom:16px;
    color:#111827;
    font-size:16px;
}

table{ width:100%; border-collapse:collapse; }

table th{
    background:#f3e8c8;
    color:#374151;
    padding:14px 15px;
    text-align:left;
    font-size:13px;
}

table td{
    padding:13px 15px;
    border-bottom:1px solid #eee;
    font-size:14px;
}

tr:hover{ background:#fafafa; }

.status{
    padding:6px 12px;
    border-radius:20px;
    font-size:12px;
    font-weight:600;
}

.status.inprogress{ background:#dbeafe; color:#1d4ed8; }
.status.completed{ background:#dcfce7; color:#15803d; }
.status.cancelled{ background:#fee2e2; color:#dc2626; }

.btn{
    border:none;
    padding:8px 12px;
    border-radius:8px;
    cursor:pointer;
    color:white;
    margin-right:4px;
}

.view{ background:#10b981; }
.edit{ background:#3b82f6; }
.delete{ background:#ef4444; }

/* Count sheet */

.count-input{
    width:90px;
    padding:8px 10px;
    border:1px solid #e5e7eb;
    border-radius:8px;
    font-size:14px;
    font-family:inherit;
    outline:none;
    text-align:center;
}

.count-input:focus{ border-color:#e6a11b; }

.diff{
    font-weight:700;
    font-size:14px;
}

.diff.zero{ color:#9ca3af; }
.diff.plus{ color:#15803d; }
.diff.minus{ color:#dc2626; }

.audit-banner{
    background:#fff;
    border:1px solid #e5e7eb;
    border-left:4px solid #e6a11b;
    border-radius:12px;
    padding:18px 22px;
    margin-bottom:22px;
    display:flex;
    justify-content:space-between;
    align-items:center;
    gap:16px;
    flex-wrap:wrap;
}

.audit-banner h3{ color:#111827; margin-bottom:4px; }
.audit-banner p{ color:#6b7280; font-size:14px; }
.audit-banner .actions{ display:flex; gap:10px; }

.empty{
    text-align:center;
    padding:40px 20px;
    color:#9ca3af;
}

.note-input{
    width:100%;
    padding:8px 10px;
    border:1px solid #e5e7eb;
    border-radius:8px;
    font-size:13px;
    font-family:inherit;
    outline:none;
}

.note-input:focus{ border-color:#e6a11b; }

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

.toast.show{ opacity:1; }
.toast.error{ background:#dc2626; }

@media(max-width:768px){
    .main{ padding:15px; }
    .header{ flex-direction:column; gap:15px; align-items:flex-start; }
}

</style>
</head>
<body>

<?php $activePage = 'audit'; include '../includes/admin-sidebar.php'; ?>

<div class="main">

<div class="navbar">
    <h1>Stock Audit</h1>
    <div class="profile">
        <i class="fas fa-user-circle fa-2x"></i>
        <span><?php echo e($currentUser['name']); ?></span>
    </div>
</div>

<!-- The audit currently being counted, if there is one -->
<div id="activeAuditArea"></div>

<!-- Summary -->
<div class="cards">
    <div class="card">
        <h4>Total Audits</h4>
        <h2 id="statTotal">0</h2>
    </div>
    <div class="card">
        <h4>Completed</h4>
        <h2 id="statCompleted">0</h2>
    </div>
    <div class="card">
        <h4>In Progress</h4>
        <h2 id="statOpen">0</h2>
    </div>
    <div class="card">
        <h4>Discrepancies Found</h4>
        <h2 id="statDiscrepancies">0</h2>
    </div>
</div>

<!-- Audit history -->
<div class="table-container">
    <div class="header" style="margin-bottom:16px;">
        <h2 style="font-size:17px;">Audit History</h2>
        <button class="add-btn" onclick="startAudit()">
            <i class="fas fa-clipboard-check"></i> Start New Audit
        </button>
    </div>

    <table>
        <thead>
            <tr>
                <th>Audit ID</th>
                <th>Performed By</th>
                <th>Items Counted</th>
                <th>Discrepancies</th>
                <th>Started</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody id="auditTableBody"></tbody>
    </table>
</div>

</div>

<div class="toast" id="toast"><span id="toastMsg"></span></div>

<script>const LOGIN_PAGE = 'admin-login.php';</script>
<script src="../assets/js/api.js"></script>
<script>

let activeAudit = null;

/* ---------- Audit history ---------- */

async function renderAudits(){
    const tbody = document.getElementById('auditTableBody');

    try {
        const audits = await apiGet('audits');

        tbody.innerHTML = audits.length ? audits.map(a => `
            <tr>
                <td>${escapeHtml(a.code)}</td>
                <td>${escapeHtml(a.performed_by_name || '-')}</td>
                <td>${a.total_items}</td>
                <td>${a.discrepancies}</td>
                <td>${escapeHtml(a.started_at.substring(0, 16))}</td>
                <td><span class="status ${a.status.toLowerCase().replace(/\s/g, '')}">${escapeHtml(a.status)}</span></td>
                <td>
                    <button class="btn view" onclick="viewAudit(${a.id})" title="View report"><i class="fas fa-eye"></i></button>
                    ${a.status === 'In Progress'
                        ? `<button class="btn edit" onclick="openAudit(${a.id})" title="Continue counting"><i class="fas fa-pen"></i></button>`
                        : ''}
                    ${a.status !== 'Completed'
                        ? `<button class="btn delete" onclick="deleteAudit(${a.id})" title="Delete"><i class="fas fa-trash"></i></button>`
                        : ''}
                </td>
            </tr>
        `).join('') : `<tr><td colspan="7" class="empty">No audits have been run yet</td></tr>`;

        document.getElementById('statTotal').textContent = audits.length;
        document.getElementById('statCompleted').textContent = audits.filter(a => a.status === 'Completed').length;
        document.getElementById('statOpen').textContent = audits.filter(a => a.status === 'In Progress').length;
        document.getElementById('statDiscrepancies').textContent =
            audits.reduce((sum, a) => sum + (parseInt(a.discrepancies) || 0), 0);

        // If one is still open, load its count sheet straight away.
        const open = audits.find(a => a.status === 'In Progress');
        if(open){
            openAudit(open.id);
        } else {
            activeAudit = null;
            document.getElementById('activeAuditArea').innerHTML = '';
        }

    } catch(err){
        tbody.innerHTML = `<tr><td colspan="7" class="empty">${escapeHtml(err.message)}</td></tr>`;
    }
}

/* ---------- Start an audit (step 1 of the scenario) ---------- */

async function startAudit(){
    const note = prompt('Give this audit a short note (optional):', '');
    if(note === null) return;

    try {
        const result = await apiPost('audits', { action:'start', note: note });
        showMessage('Audit ' + result.code + ' started with ' + result.total_items + ' products.');
        renderAudits();
    } catch(err){
        showMessage(err.message, true);
    }
}

/* ---------- The count sheet (steps 5-8) ---------- */

async function openAudit(id){
    try {
        activeAudit = await apiGet('audits', { action:'get', id: id });
        renderCountSheet();
    } catch(err){
        showMessage(err.message, true);
    }
}

function renderCountSheet(){
    const area = document.getElementById('activeAuditArea');
    const a = activeAudit;

    const rows = a.items.map(i => `
        <tr data-item="${i.id}">
            <td>${escapeHtml(i.product_code || '-')}</td>
            <td>${escapeHtml(i.product_name)}</td>
            <td>${escapeHtml(i.warehouse || '-')}</td>
            <td><strong>${i.system_count}</strong></td>
            <td>
                <input type="number" class="count-input" min="0"
                       value="${i.physical_count === null ? '' : i.physical_count}"
                       data-system="${i.system_count}"
                       oninput="updateDiff(this)">
            </td>
            <td><span class="diff ${diffClass(i.physical_count, i.system_count)}">${diffText(i.physical_count, i.system_count)}</span></td>
            <td><input type="text" class="note-input" value="${escapeHtml(i.note || '')}" placeholder="Reason, if any"></td>
        </tr>
    `).join('');

    area.innerHTML = `
        <div class="audit-banner">
            <div>
                <h3>Audit ${escapeHtml(a.code)} is in progress</h3>
                <p>Enter the physical count you find on the shelf for each product. Leave a box empty if you have not counted it yet.</p>
            </div>
            <div class="actions">
                <button class="btn-secondary" onclick="saveCounts()"><i class="fas fa-floppy-disk"></i> Save Progress</button>
                <button class="btn-secondary" onclick="cancelAudit()"><i class="fas fa-xmark"></i> Cancel Audit</button>
                <button class="add-btn" onclick="completeAudit()"><i class="fas fa-check"></i> Complete &amp; Update Stock</button>
            </div>
        </div>

        <div class="table-container">
            <h3>Count Sheet &mdash; ${a.items.length} products</h3>
            <table>
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Product</th>
                        <th>Warehouse</th>
                        <th>System Count</th>
                        <th>Physical Count</th>
                        <th>Discrepancy</th>
                        <th>Note</th>
                    </tr>
                </thead>
                <tbody>${rows}</tbody>
            </table>
        </div>`;
}

/* Work out the difference live as the manager types */
function updateDiff(input){
    const row = input.closest('tr');
    const cell = row.querySelector('.diff');
    const system = parseInt(input.dataset.system, 10) || 0;

    if(input.value === ''){
        cell.textContent = '-';
        cell.className = 'diff zero';
        return;
    }

    const physical = parseInt(input.value, 10) || 0;
    const difference = physical - system;

    cell.textContent = difference === 0 ? '0' : (difference > 0 ? '+' + difference : String(difference));
    cell.className = 'diff ' + (difference === 0 ? 'zero' : (difference > 0 ? 'plus' : 'minus'));
}

function diffText(physical, system){
    if(physical === null) return '-';
    const d = physical - system;
    return d === 0 ? '0' : (d > 0 ? '+' + d : String(d));
}

function diffClass(physical, system){
    if(physical === null) return 'zero';
    const d = physical - system;
    return d === 0 ? 'zero' : (d > 0 ? 'plus' : 'minus');
}

/* Collect what is on screen and send it to the server */
function collectCounts(){
    const counts = [];

    document.querySelectorAll('#activeAuditArea tr[data-item]').forEach(row => {
        counts.push({
            item_id: row.dataset.item,
            physical_count: row.querySelector('.count-input').value,
            note: row.querySelector('.note-input').value.trim()
        });
    });

    return counts;
}

async function saveCounts(){
    try {
        await apiPost('audits', {
            action: 'save_counts',
            audit_id: activeAudit.id,
            counts: collectCounts()
        });
        showMessage('Counts saved. You can come back to this audit later.');
    } catch(err){
        showMessage(err.message, true);
    }
}

/* ---------- Complete (steps 9-11) ---------- */

async function completeAudit(){
    if(!confirm('Complete this audit?\n\nEvery counted product will have its stock corrected to the physical count you entered. This cannot be undone.')) return;

    try {
        // Save first so nothing typed is lost.
        await apiPost('audits', {
            action: 'save_counts',
            audit_id: activeAudit.id,
            counts: collectCounts()
        });

        const result = await apiPost('audits', { action:'complete', audit_id: activeAudit.id });
        showMessage('Audit completed. ' + result.corrected + ' product(s) corrected.');
        renderAudits();

    } catch(err){
        showMessage(err.message, true);
    }
}

async function cancelAudit(){
    if(!confirm('Cancel this audit? No stock will be changed.')) return;

    try {
        await apiPost('audits', { action:'cancel', audit_id: activeAudit.id });
        showMessage('Audit cancelled.');
        renderAudits();
    } catch(err){
        showMessage(err.message, true);
    }
}

async function deleteAudit(id){
    if(!confirm('Delete this audit?')) return;

    try {
        await apiPost('audits', { action:'delete', audit_id: id });
        showMessage('Audit deleted.');
        renderAudits();
    } catch(err){
        showMessage(err.message, true);
    }
}

/* ---------- The finished report ---------- */

async function viewAudit(id){
    try {
        const a = await apiGet('audits', { action:'get', id: id });

        const problems = a.items.filter(i => i.physical_count !== null && Number(i.discrepancy) !== 0);

        const lines = problems.length
            ? problems.map(i =>
                `  ${i.product_name}: system ${i.system_count}, counted ${i.physical_count}` +
                ` (${Number(i.discrepancy) > 0 ? '+' : ''}${i.discrepancy})` +
                (i.note ? ` - ${i.note}` : '')
              ).join("\n")
            : '  No discrepancies found.';

        alert(
            "Stock Audit Report: " + a.code +
            "\nStatus: " + a.status +
            "\nPerformed by: " + (a.performed_by_name || '-') +
            "\nStarted: " + a.started_at +
            (a.completed_at ? "\nCompleted: " + a.completed_at : '') +
            "\nProducts covered: " + a.total_items +
            "\nDiscrepancies: " + a.discrepancies +
            "\n\nDiscrepancy detail:\n" + lines +
            (a.note ? "\n\nNote: " + a.note : '')
        );
    } catch(err){
        showMessage(err.message, true);
    }
}

renderAudits();

</script>
</body>
</html>
