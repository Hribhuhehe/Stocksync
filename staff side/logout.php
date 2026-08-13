<?php
require_once '../includes/db.php';
require_once '../includes/auth.php';
require_once '../includes/helpers.php';

// Handle the logout action when the Logout button is clicked
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['confirm_logout'])) {
    if (is_logged_in()) {
        log_activity('User logout', ($_SESSION['user_name'] ?? 'User') . ' signed out');
    }

    logout_user();
    header("Location: userlogin.php");
    exit();
}

$currentUser = current_user();
$user_pic = $currentUser['profile_pic'] ?? '';
if ($user_pic === '' || $user_pic === null) {
    $user_pic = 'https://cdn-icons-png.flaticon.com/512/3135/3135715.png';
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
*{ margin:0; padding:0; box-sizing:border-box; font-family:'Segoe UI',sans-serif; }
body{ min-height:100vh; display:flex; justify-content:center; align-items:center; background:#f5f7fb; padding:20px; }
body::before{ content:''; position:absolute; width:400px; height:400px; background:#f4c20d; border-radius:50%; top:-150px; left:-150px; opacity:0.12; }
body::after{ content:''; position:absolute; width:350px; height:350px; background:#f4c20d; border-radius:50%; bottom:-120px; right:-120px; opacity:0.12; }
.logout-container{ position:relative; z-index:1; background:white; width:450px; padding:40px; border-radius:25px; text-align:center; box-shadow:0 10px 30px rgba(0,0,0,.08); }
.profile-image{ width:90px; height:90px; margin:auto; border-radius:50%; overflow:hidden; border:4px solid #f4c20d; box-shadow:0 5px 15px rgba(0,0,0,.1); }
.profile-image img{ width:100%; height:100%; object-fit:cover; }
.logout-icon{ width:80px; height:80px; margin:20px auto; background:#fdf3d1; color:#f4c20d; border-radius:50%; display:flex; justify-content:center; align-items:center; font-size:32px; }
.logo h1{ color:#f4c20d; font-size:28px; margin-bottom:5px; }
.logo p{ color:#777; margin-bottom:25px; font-size:14px; }
h2{ color:#333; margin-bottom:10px; }
p.message{ color:#777; margin-bottom:30px; }
.btn-group{ display:flex; gap:15px; justify-content:center; }
.btn{ border:none; padding:14px 25px; border-radius:12px; cursor:pointer; font-size:15px; font-weight:600; flex:1; transition:.3s; text-decoration:none; display:inline-block; }
.cancel{ background:#f0f0f0; color:#444; }
.cancel:hover{ background:#e2e2e2; }
.logout{ background:#f4c20d; color:#222; }
.logout:hover{ background:#e5b400; }
.footer{ text-align:center; margin-top:25px; color:#999; font-size:13px; }
@media(max-width:500px){ .logout-container{ width:100%; padding:30px; } }
</style>
</head>
<body>

<div class="logout-container">
    <div class="profile-image">
        <img src="<?php echo e($user_pic); ?>" alt="Profile">
    </div>

    <div class="logo">
        <h1>StockSync</h1>
        <p>Inventory Management System</p>
    </div>

    <div class="logout-icon">
        <i class="fas fa-right-from-bracket"></i>
    </div>

    <h2>Logout Confirmation</h2>

    <p class="message">
        Are you sure you want to logout from your StockSync account?
    </p>

    <form method="POST" action="logout.php">
        <div class="btn-group">
            <a href="dashboard.php" class="btn cancel">Cancel</a>
            <button type="submit" name="confirm_logout" class="btn logout">Logout</button>
        </div>
    </form>

    <div class="footer">
        © 2026 StockSync. All Rights Reserved.
    </div>
</div>

</body>
</html>
