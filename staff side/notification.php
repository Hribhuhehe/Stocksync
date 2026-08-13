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
<title>StockSync Notifications</title>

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
padding:25px;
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

.header h1{
font-size:30px;
}

.notification-count{
background:#f4c20d;
color:#fff;
padding:8px 14px;
border-radius:50px;
font-weight:bold;
}

/* FILTERS */

.filters{
margin-top:25px;
display:flex;
gap:15px;
flex-wrap:wrap;
}

.filter-btn{
padding:12px 20px;
border:none;
border-radius:12px;
background:#fff;
cursor:pointer;
font-weight:600;
box-shadow:0 2px 8px rgba(0,0,0,.05);
}

.filter-btn.active{
background:#f4c20d;
color:#fff;
}

/* NOTIFICATION CARDS */

.notifications{
margin-top:25px;
display:flex;
flex-direction:column;
gap:15px;
}

.notification-card{
background:#fff;
padding:20px;
border-radius:18px;
display:flex;
justify-content:space-between;
align-items:center;
box-shadow:0 2px 10px rgba(0,0,0,.05);
transition: all 0.3s ease;
}

.notification-card:hover{
transform:translateY(-3px);
}

.notification-card.is-read {
opacity: 0.65;
background: #fafafa;
}

.left{
display:flex;
align-items:center;
gap:20px;
}

.icon{
width:60px;
height:60px;
border-radius:50%;
display:flex;
justify-content:center;
align-items:center;
font-size:24px;
}

.low-stock{
background:#fff3cd;
color:#f4b400;
}

.order{
background:#dbeafe;
color:#2563eb;
}

.success{
background:#dcfce7;
color:#16a34a;
}

.report{
background:#f3e8ff;
color:#9333ea;
}

.content h3{
margin-bottom:5px;
}

.content p{
color:#777;
}

.time{
font-size:13px;
color:#999;
margin-top:5px;
}

.actions{
display:flex;
gap:10px;
}

.btn{
border:none;
padding:10px 16px;
border-radius:10px;
cursor:pointer;
font-weight:600;
transition: background 0.2s ease;
}

.read{
background:#f4c20d;
color:white;
}

.read.is-read-btn {
background:#e2e8f0;
color:#64748b;
cursor:default;
}

.delete{
background:#ef4444;
color:white;
}

.delete:hover{
background:#dc2626;
}

/* SUMMARY */

.summary{
margin-top:25px;
display:grid;
grid-template-columns:repeat(4,1fr);
gap:20px;
}

.summary-card{
background:white;
padding:25px;
border-radius:18px;
text-align:center;
box-shadow:0 2px 10px rgba(0,0,0,.05);
}

.summary-card i{
font-size:28px;
color:#f4c20d;
margin-bottom:10px;
}

.summary-card h2{
font-size:32px;
}

/* RESPONSIVE */

@media(max-width:900px){

.summary{
grid-template-columns:repeat(2,1fr);
}

.notification-card{
flex-direction:column;
align-items:flex-start;
gap:15px;
}

}

@media(max-width:600px){

.summary{
grid-template-columns:1fr;
}

}

</style>
</head>
<body>
<?php $activePage = 'notification'; include '../includes/staff-sidebar.php'; ?>


<div class="container">

<div class="header">
<h1>
<i class="fa-regular fa-bell"></i>
 Notifications
</h1>

<div class="notification-count" id="unreadBadge">
0 New Alerts
</div>
</div>

<!-- SUMMARY -->

<div class="summary">

<div class="summary-card">
<i class="fa-solid fa-bell"></i>
<h2 id="totalCount">0</h2>
<p>Total Notifications</p>
</div>

<div class="summary-card">
<i class="fa-solid fa-triangle-exclamation"></i>
<h2 id="lowCount">0</h2>
<p>Low Stock Alerts</p>
</div>

<div class="summary-card">
<i class="fa-solid fa-cart-shopping"></i>
<h2 id="orderCount">0</h2>
<p>Order Updates</p>
</div>

<div class="summary-card">
<i class="fa-solid fa-file-lines"></i>
<h2 id="reportCount">0</h2>
<p>Reports Generated</p>
</div>

</div>

<!-- FILTERS -->

<div class="filters">
<button class="filter-btn active">All</button>
</div>

<!-- NOTIFICATIONS -->

<div class="notifications" id="notificationsList">
</div>

</div>

<script>const LOGIN_PAGE = 'userlogin.php';</script>
<script src="../assets/js/api.js"></script>
<script>

/* Notifications are stored in the database */

function iconClassFor(type){
    if(type === 'low') return 'low-stock';
    if(type === 'order') return 'order';
    if(type === 'success') return 'success';
    return 'report';
}

function iconFor(type){
    if(type === 'low') return 'fa-triangle-exclamation';
    if(type === 'order') return 'fa-cart-shopping';
    if(type === 'success') return 'fa-circle-check';
    return 'fa-file-lines';
}

async function renderNotifications(){
    const list = document.getElementById('notificationsList');

    try {
        const items = await apiGet('notifications');

        list.innerHTML = items.length ? items.map(n => `
            <div class="notification-card ${n.is_read ? 'read' : ''}" data-id="${n.id}">
                <div class="left">
                    <div class="icon ${iconClassFor(n.type)}">
                        <i class="fa-solid ${iconFor(n.type)}"></i>
                    </div>
                    <div class="content">
                        <h3>${escapeHtml(n.title)}</h3>
                        <p>${escapeHtml(n.message)}</p>
                        <div class="time">${escapeHtml(n.time_label)}</div>
                    </div>
                </div>
                <div class="actions">
                    ${n.is_read ? '' : `<button onclick="markAsRead(${n.id})">Mark as read</button>`}
                    <button onclick="removeNotification(${n.id})">Delete</button>
                </div>
            </div>
        `).join('') : `<p style="text-align:center;padding:30px;color:#9ca3af;">No notifications yet</p>`;

        updateSummary(items);

    } catch(err){
        list.innerHTML = `<p style="text-align:center;padding:30px;color:#9ca3af;">${escapeHtml(err.message)}</p>`;
    }
}

function updateSummary(items){
    const unread = items.filter(n => !n.is_read).length;

    document.getElementById('unreadBadge').textContent = unread + ' New Alerts';
    document.getElementById('totalCount').textContent = items.length;
    document.getElementById('lowCount').textContent = items.filter(n => n.type === 'low').length;
    document.getElementById('orderCount').textContent = items.filter(n => n.type === 'order').length;
    document.getElementById('reportCount').textContent = items.filter(n => n.type === 'info').length;
}

async function markAsRead(id){
    try {
        await apiPost('notifications', { action:'mark_read', id: id });
        renderNotifications();
    } catch(err){
        alert(err.message);
    }
}

async function removeNotification(id){
    try {
        await apiPost('notifications', { action:'delete', id: id });
        renderNotifications();
    } catch(err){
        alert(err.message);
    }
}

renderNotifications();

</script>
</body>
</html>
