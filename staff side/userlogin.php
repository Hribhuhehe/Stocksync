<?php
session_start();
require_once '../includes/db.php';
require_once '../includes/auth.php';
require_once '../includes/helpers.php';

// 1. Already signed in? Send them where they belong.
if (is_logged_in()) {
    if (is_manager()) {
        header("Location: ../admin side/admin-dashboard.php");
    } else {
        header("Location: dashboard.php");
    }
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
            login_user($user);
            log_activity('User login', $user['email'] . ' signed in');

            // Managers and admins go to the management portal,
            // Floor Staff stay here.
            if ($user['role'] === 'admin' || $user['role'] === 'manager') {
                header("Location: ../admin side/admin-dashboard.php");
            } else {
                header("Location: dashboard.php");
            }
            exit();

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
<title>StockSync Login</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<style>
*{ margin:0; padding:0; box-sizing:border-box; font-family:'Segoe UI',sans-serif; }
body{ min-height:100vh; display:flex; justify-content:center; align-items:center; background:#f5f7fb; padding:20px; position:relative; overflow-x:hidden; }
body::before{ content:''; position:absolute; width:400px; height:400px; background:#f4c20d; border-radius:50%; top:-150px; left:-150px; opacity:0.12; }
body::after{ content:''; position:absolute; width:350px; height:350px; background:#f4c20d; border-radius:50%; bottom:-120px; right:-120px; opacity:0.12; }
.login-card{ position:relative; z-index:1; width:450px; background:white; border-radius:25px; padding:40px; box-shadow:0 10px 30px rgba(0,0,0,.08); }
.profile-image{ width:110px; height:110px; margin:auto; border-radius:50%; overflow:hidden; border:4px solid #f4c20d; box-shadow:0 5px 15px rgba(0,0,0,.1); }
.profile-image img{ width:100%; height:100%; object-fit:cover; }
.logo{ text-align:center; margin-top:20px; margin-bottom:25px; }
.logo h1{ color:#f4c20d; font-size:34px; }
.logo p{ color:#777; margin-top:5px; }
.form-group{ margin-bottom:20px; }
.form-group label{ display:block; margin-bottom:8px; font-weight:600; color:#444; }
.input-box{ position:relative; }
.input-box i{ position:absolute; left:15px; top:15px; color:#888; }
.input-box input{ width:100%; padding:14px 14px 14px 45px; border:1px solid #ddd; border-radius:12px; outline:none; font-size:15px; }
.input-box input:focus{ border-color:#f4c20d; }
.options{ display:flex; justify-content:space-between; align-items:center; margin-bottom:25px; font-size:14px; }
.options a{ text-decoration:none; color:#f4c20d; font-weight:600; }
.login-btn{ width:100%; padding:14px; border:none; border-radius:12px; background:#f4c20d; color:#222; font-size:16px; font-weight:bold; cursor:pointer; transition:.3s; }
.login-btn:hover{ background:#e5b400; }
.register{ text-align:center; margin-top:20px; color:#666; }
.register a{ text-decoration:none; color:#f4c20d; font-weight:bold; }
.footer{ text-align:center; margin-top:20px; color:#999; font-size:13px; }
.error-box{ display:flex; align-items:flex-start; gap:10px; background:#fee2e2; border:1px solid #fecaca; border-radius:12px; padding:12px 14px; margin-bottom:20px; color:#b91c1c; font-size:13px; }
.error-box i{ margin-top:2px; }
@media(max-width:500px){ .login-card{ width:100%; padding:30px; } }
</style>
</head>
<body>

<div class="login-card">
    <div class="profile-image">
        <img id="previewImage" src="https://cdn-icons-png.flaticon.com/512/3135/3135715.png" alt="Profile">
    </div>

    <div class="logo">
        <h1>StockSync</h1>
        <p>Staff Portal</p>
    </div>

    <?php if ($error !== ''): ?>
    <div class="error-box">
        <i class="fas fa-circle-exclamation"></i>
        <span><?php echo e($error); ?></span>
    </div>
    <?php endif; ?>

    <form action="userlogin.php" method="POST">
        <div class="form-group">
            <label>Email Address</label>
            <div class="input-box">
                <i class="fas fa-envelope"></i>
                <input type="email" name="email" value="<?php echo e($_POST['email'] ?? ''); ?>" placeholder="Enter your email" required>
            </div>
        </div>

        <div class="form-group">
            <label>Password</label>
            <div class="input-box">
                <i class="fas fa-lock"></i>
                <input type="password" name="password" placeholder="Enter your password" required>
            </div>
        </div>

        <div class="options">
            <label>
                <input type="checkbox" name="remember"> Remember Me
            </label>
            <a href="#">Forgot Password?</a>
        </div>

        <button type="submit" class="login-btn">Login</button>
    </form>

    <div class="register">
        Don't have an account? <a href="register.php">Register</a>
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
