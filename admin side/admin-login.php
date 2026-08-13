<?php
session_start();
require_once '../includes/db.php';
require_once '../includes/auth.php';
require_once '../includes/helpers.php';

// 1. Already signed in as a manager or admin? Go to the dashboard.
if (is_logged_in() && is_manager()) {
    header("Location: admin-dashboard.php");
    exit();
}

// 2. Handle the login form
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $error = "Please enter both your email and password.";
    } else {
        $stmt = $conn->prepare("SELECT id, name, email, password, role FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($user && password_verify($password, $user['password'])) {

            // The management portal is for admins and Store Managers.
            if ($user['role'] !== 'admin' && $user['role'] !== 'manager') {
                $error = "This account does not have management access. Floor Staff should use the staff portal.";
            } else {
                login_user($user);
                log_activity('Management login', $user['email'] . ' signed in as ' . $user['role']);
                header("Location: admin-dashboard.php");
                exit();
            }

        } else {
            $error = "Invalid email or password.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>StockSync Admin Login</title>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

<style>

*{
    margin:0;
    padding:0;
    box-sizing:border-box;
    font-family:'Segoe UI',sans-serif;
}

body{
    min-height:100vh;
    display:flex;
    justify-content:center;
    align-items:center;
    background:#1a1f2b;
    padding:20px;
}

/* Background Shapes */

body::before{
    content:'';
    position:absolute;
    width:400px;
    height:400px;
    background:#f4c20d;
    border-radius:50%;
    top:-150px;
    left:-150px;
    opacity:0.08;
}

body::after{
    content:'';
    position:absolute;
    width:350px;
    height:350px;
    background:#f4c20d;
    border-radius:50%;
    bottom:-120px;
    right:-120px;
    opacity:0.08;
}

/* Login Card */

.login-card{
    position:relative;
    z-index:1;
    width:450px;
    background:#232937;
    border-radius:25px;
    padding:40px;
    box-shadow:0 10px 30px rgba(0,0,0,.35);
    border:1px solid #2f3646;
}

/* Admin Badge */

.admin-badge{
    width:90px;
    height:90px;
    margin:auto;
    background:#f4c20d1a;
    color:#f4c20d;
    border:3px solid #f4c20d;
    border-radius:50%;
    display:flex;
    justify-content:center;
    align-items:center;
    font-size:36px;
}

/* Logo */

.logo{
    text-align:center;
    margin-top:20px;
    margin-bottom:25px;
}

.logo h1{
    color:#f4c20d;
    font-size:34px;
}

.logo p{
    color:#8b93a7;
    margin-top:5px;
}

.logo span{
    display:inline-block;
    margin-top:10px;
    background:#f4c20d;
    color:#222;
    font-size:11px;
    font-weight:700;
    letter-spacing:1px;
    padding:4px 12px;
    border-radius:20px;
    text-transform:uppercase;
}

/* Form */

.form-group{
    margin-bottom:20px;
}

.form-group label{
    display:block;
    margin-bottom:8px;
    font-weight:600;
    color:#c7cddb;
}

.input-box{
    position:relative;
}

.input-box i{
    position:absolute;
    left:15px;
    top:15px;
    color:#8b93a7;
}

.input-box input{
    width:100%;
    padding:14px 14px 14px 45px;
    border:1px solid #3a4256;
    border-radius:12px;
    outline:none;
    font-size:15px;
    background:#1a1f2b;
    color:#f1f3f8;
}

.input-box input::placeholder{
    color:#5c6478;
}

.input-box input:focus{
    border-color:#f4c20d;
}

/* Options */

.options{
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-bottom:25px;
    font-size:14px;
    color:#c7cddb;
}

.options a{
    text-decoration:none;
    color:#f4c20d;
    font-weight:600;
}

/* Button */

.login-btn{
    width:100%;
    padding:14px;
    border:none;
    border-radius:12px;
    background:#f4c20d;
    color:#222;
    font-size:16px;
    font-weight:bold;
    cursor:pointer;
    transition:.3s;
}

.login-btn:hover{
    background:#e5b400;
}

/* Notice */

.notice{
    display:flex;
    align-items:flex-start;
    gap:10px;
    background:#f4c20d0f;
    border:1px solid #f4c20d33;
    border-radius:12px;
    padding:12px 14px;
    margin-bottom:25px;
    color:#c7cddb;
    font-size:13px;
}

.notice i{
    color:#f4c20d;
    margin-top:2px;
}

/* Error message */

.error-box{
    display:flex;
    align-items:flex-start;
    gap:10px;
    background:#dc26261a;
    border:1px solid #dc262655;
    border-radius:12px;
    padding:12px 14px;
    margin-bottom:20px;
    color:#fca5a5;
    font-size:13px;
}

.error-box i{
    color:#dc2626;
    margin-top:2px;
}

/* Back link */

.register{
    text-align:center;
    margin-top:20px;
    color:#8b93a7;
    font-size:14px;
}

.register a{
    text-decoration:none;
    color:#f4c20d;
    font-weight:bold;
}

/* Footer */

.footer{
    text-align:center;
    margin-top:20px;
    color:#5c6478;
    font-size:13px;
}

@media(max-width:500px){

.login-card{
    width:100%;
    padding:30px;
}

}

</style>
</head>
<body>

<div class="login-card">

    <!-- Admin Badge -->

    <div class="admin-badge">
        <i class="fas fa-user-shield"></i>
    </div>

    <!-- Logo -->

    <div class="logo">
        <h1>StockSync</h1>
        <p>Inventory Management System</p>
        <span>Management Portal</span>
    </div>

    <!-- Notice -->

    <div class="notice">
        <i class="fas fa-triangle-exclamation"></i>
        <span>For Administrators and Store Managers only. Floor Staff should use the staff portal. All login attempts are logged.</span>
    </div>

    <!-- Error message -->

    <?php if ($error !== ''): ?>
    <div class="error-box">
        <i class="fas fa-circle-exclamation"></i>
        <span><?php echo e($error); ?></span>
    </div>
    <?php endif; ?>

    <!-- Login Form -->

    <form action="admin-login.php" method="POST">

        <div class="form-group">

            <label>Email Address</label>

            <div class="input-box">
                <i class="fas fa-user-shield"></i>

                <input type="email"
                       name="email"
                       value="<?php echo e($_POST['email'] ?? ''); ?>"
                       placeholder="Enter your email"
                       required>
            </div>

        </div>

        <div class="form-group">

            <label>Password</label>

            <div class="input-box">
                <i class="fas fa-lock"></i>

                <input type="password"
                       name="password"
                       placeholder="Enter your password"
                       required>
            </div>

        </div>

        <div class="options">

            <label>
                <input type="checkbox" name="remember">
                Remember Me
            </label>

            <a href="#">Forgot Password?</a>

        </div>

        <button type="submit" class="login-btn">
            Sign In
        </button>

    </form>

    <div class="register">
        Need an admin account?
        <a href="admin-register.php">Register</a>
    </div>

    <div class="register">
        Floor Staff?
        <a href="../staff side/userlogin.php">Go to Staff Portal</a>
    </div>

    <div class="register">
        <a href="../index.php">&larr; Back to Home</a>
    </div>

    <div class="footer">
        © 2026 StockSync. All Rights Reserved.
    </div>

</div>

</body>
</html>
