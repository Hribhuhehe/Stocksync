<?php
require_once '../includes/db.php';
require_once '../includes/auth.php';
require_once '../includes/helpers.php';

// Handle the logout action when the Logout button is clicked
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['confirm_logout'])) {
    if (is_logged_in()) {
        log_activity('Admin logout', ($_SESSION['user_name'] ?? 'Admin') . ' signed out');
    }

    logout_user();
    header("Location: admin-login.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>StockSync - Logout</title>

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
    height:100vh;
    display:flex;
    justify-content:center;
    align-items:center;
}

.logout-container{
    background:white;
    width:450px;
    padding:40px;
    border-radius:20px;
    text-align:center;
    box-shadow:0 5px 20px rgba(0,0,0,0.08);
}

.logout-icon{
    width:100px;
    height:100px;
    margin:auto;
    background:#fee2e2;
    color:#dc2626;
    border-radius:50%;
    display:flex;
    justify-content:center;
    align-items:center;
    font-size:40px;
    margin-bottom:20px;
}

h2{
    color:#1f2937;
    margin-bottom:10px;
}

p{
    color:#6b7280;
    margin-bottom:30px;
}

.btn-group{
    display:flex;
    gap:15px;
    justify-content:center;
}

.btn{
    border:none;
    padding:12px 25px;
    border-radius:10px;
    cursor:pointer;
    font-size:15px;
    font-weight:600;
    text-decoration:none;
}

.cancel{
    background:#e5e7eb;
    color:#374151;
    display:inline-block;
}

.cancel:hover{
    background:#d1d5db;
}

.logout{
    background:#dc2626;
    color:white;
}

.logout:hover{
    background:#b91c1c;
}

</style>
</head>
<body>

<div class="logout-container">

    <div class="logout-icon">
        <i class="fas fa-sign-out-alt"></i>
    </div>

    <h2>Logout Confirmation</h2>

    <p>
        Are you sure you want to logout from the StockSync Inventory Management System?
    </p>

    <form method="POST" action="admin-logout.php">
        <div class="btn-group">
            <a href="admin-dashboard.php" class="btn cancel">
                Cancel
            </a>

            <button type="submit" name="confirm_logout" class="btn logout">
                Logout
            </button>
        </div>
    </form>

</div>

</body>
</html>
