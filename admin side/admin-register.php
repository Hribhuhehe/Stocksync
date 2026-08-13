<?php
session_start();
require_once '../includes/db.php';
require_once '../includes/auth.php';
require_once '../includes/helpers.php';

// 1. Handle the registration form
$error   = "";
$success = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $name            = trim($_POST['name'] ?? '');
    $email           = trim($_POST['email'] ?? '');
    $password        = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirmPassword'] ?? '';

    if ($name === '' || $email === '' || $password === '') {
        $error = "Please fill in all the required fields.";

    } elseif (($emailProblem = check_email_allowed($email)) !== '') {
        $error = $emailProblem;

    } elseif (strlen($password) < 8) {
        $error = "Password must be at least 8 characters long.";

    } elseif ($password !== $confirmPassword) {
        $error = "Passwords do not match. Please try again.";

    } else {
        // Make sure the email is not already registered.
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $exists = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($exists) {
            $error = "That email is already registered.";
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $role = 'admin';

            $stmt = $conn->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("ssss", $name, $email, $hash, $role);

            if ($stmt->execute()) {
                $stmt->close();
                log_activity('Admin registered', $email . ' created an admin account');
                $success = "Admin account created successfully. You can now sign in.";
            } else {
                $stmt->close();
                $error = "Could not create the account. Please try again.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>StockSync Admin Register</title>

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

/* Register Card */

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

.hint{
    margin-top:6px;
    font-size:12px;
    color:#5c6478;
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
    margin-top:5px;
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

/* Messages */

.error-box,
.success-box{
    display:flex;
    align-items:flex-start;
    gap:10px;
    border-radius:12px;
    padding:12px 14px;
    margin-bottom:20px;
    font-size:13px;
}

.error-box{
    background:#dc26261a;
    border:1px solid #dc262655;
    color:#fca5a5;
}

.error-box i{
    color:#dc2626;
    margin-top:2px;
}

.success-box{
    background:#16a34a1a;
    border:1px solid #16a34a55;
    color:#86efac;
}

.success-box i{
    color:#16a34a;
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
        <p>Create an administrator account</p>
        <span>Admin Panel</span>
    </div>

    <!-- Notice -->

    <div class="notice">
        <i class="fas fa-triangle-exclamation"></i>
        <span>Admin accounts have full access to products, orders, suppliers and users.</span>
    </div>

    <!-- Messages -->

    <?php if ($error !== ''): ?>
    <div class="error-box">
        <i class="fas fa-circle-exclamation"></i>
        <span><?php echo e($error); ?></span>
    </div>
    <?php endif; ?>

    <?php if ($success !== ''): ?>
    <div class="success-box">
        <i class="fas fa-circle-check"></i>
        <span><?php echo e($success); ?></span>
    </div>
    <?php endif; ?>

    <!-- Register Form -->

    <form action="admin-register.php" method="POST">

        <div class="form-group">

            <label>Full Name</label>

            <div class="input-box">
                <i class="fas fa-user"></i>

                <input type="text"
                       name="name"
                       value="<?php echo e($_POST['name'] ?? ''); ?>"
                       placeholder="Enter your full name"
                       required>
            </div>

        </div>

        <div class="form-group">

            <label>Email Address</label>

            <div class="input-box">
                <i class="fas fa-envelope"></i>

                <input type="email"
                       name="email"
                       value="<?php echo e($_POST['email'] ?? ''); ?>"
                       placeholder="Enter your email"
                       required>
            </div>
            <div class="hint">Use a Gmail, Outlook, Yahoo, iCloud or other well-known email provider.</div>

        </div>

        <div class="form-group">

            <label>Password</label>

            <div class="input-box">
                <i class="fas fa-lock"></i>

                <input type="password"
                       name="password"
                       placeholder="Create a password"
                       required>
            </div>

            <div class="hint">Use at least 8 characters.</div>

        </div>

        <div class="form-group">

            <label>Confirm Password</label>

            <div class="input-box">
                <i class="fas fa-lock"></i>

                <input type="password"
                       name="confirmPassword"
                       placeholder="Re-enter your password"
                       required>
            </div>

        </div>

        <button type="submit" class="login-btn">
            Create Admin Account
        </button>

    </form>

    <div class="register">
        Already have an account?
        <a href="admin-login.php">Login</a>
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
