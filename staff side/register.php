<?php
session_start();
require_once '../includes/db.php';
require_once '../includes/auth.php';
require_once '../includes/helpers.php';

// 1. Handle the registration form
$error   = "";
$success = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $name            = trim($_POST['full_name'] ?? '');
    $companyName     = trim($_POST['company_name'] ?? '');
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

            // 2. Save the profile picture if one was uploaded.
            $profilePath = null;

            if (isset($_FILES['profilePic']) && $_FILES['profilePic']['error'] === UPLOAD_ERR_OK) {
                $allowed  = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp'];
                $mimeType = mime_content_type($_FILES['profilePic']['tmp_name']);

                if (!isset($allowed[$mimeType])) {
                    $error = "Profile picture must be a JPG, PNG, GIF or WEBP image.";
                } elseif ($_FILES['profilePic']['size'] > 2 * 1024 * 1024) {
                    $error = "Profile picture must be smaller than 2 MB.";
                } else {
                    $uploadDir = __DIR__ . '/../uploads/profiles/';
                    $fileName  = 'user_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $allowed[$mimeType];

                    if (move_uploaded_file($_FILES['profilePic']['tmp_name'], $uploadDir . $fileName)) {
                        $profilePath = '../uploads/profiles/' . $fileName;
                    }
                }
            }

            if ($error === '') {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $role = 'user';

                $stmt = $conn->prepare(
                    "INSERT INTO users (name, email, password, role, profile_pic, company_name)
                     VALUES (?, ?, ?, ?, ?, ?)"
                );
                $stmt->bind_param("ssssss", $name, $email, $hash, $role, $profilePath, $companyName);

                if ($stmt->execute()) {
                    $newId = $stmt->insert_id;
                    $stmt->close();

                    log_activity('User registered', $email . ' created an account');
                    add_notification('info', 'Welcome to StockSync', 'Your account has been created successfully.', $newId);

                    // Sign the new user straight in.
                    login_user(['id' => $newId, 'name' => $name, 'role' => $role]);
                    header("Location: dashboard.php");
                    exit();
                } else {
                    $stmt->close();
                    $error = "Could not create the account. Please try again.";
                }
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
<title>StockSync Register</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<style>
*{ margin:0; padding:0; box-sizing:border-box; font-family:'Segoe UI',sans-serif; }
body{ min-height:100vh; display:flex; justify-content:center; align-items:center; background:#f5f7fb; padding:20px; position:relative; overflow-x:hidden; }
body::before{ content:''; position:absolute; width:400px; height:400px; background:#f4c20d; border-radius:50%; top:-150px; left:-150px; opacity:0.12; }
body::after{ content:''; position:absolute; width:350px; height:350px; background:#f4c20d; border-radius:50%; bottom:-120px; right:-120px; opacity:0.12; }
.login-card{ position:relative; z-index:1; width:450px; background:white; border-radius:25px; padding:40px; box-shadow:0 10px 30px rgba(0,0,0,.08); }
.profile-image{ width:110px; height:110px; margin:auto; border-radius:50%; overflow:hidden; border:4px solid #f4c20d; box-shadow:0 5px 15px rgba(0,0,0,.1); }
.profile-image img{ width:100%; height:100%; object-fit:cover; }
.upload-section{ text-align:center; margin-top:15px; }
.upload-btn{ background:#f4c20d; color:#222; padding:10px 18px; border-radius:10px; cursor:pointer; font-weight:600; display:inline-block; }
#profilePic{ display:none; }
.logo{ text-align:center; margin-top:20px; margin-bottom:25px; }
.logo h1{ color:#f4c20d; font-size:34px; }
.logo p{ color:#777; margin-top:5px; }
.form-group{ margin-bottom:20px; }
.form-group label{ display:block; margin-bottom:8px; font-weight:600; color:#444; }
.input-box{ position:relative; }
.input-box i{ position:absolute; left:15px; top:15px; color:#888; }
.input-box input{ width:100%; padding:14px 14px 14px 45px; border:1px solid #ddd; border-radius:12px; outline:none; font-size:15px; }
.input-box input:focus{ border-color:#f4c20d; }
.options{ display:flex; align-items:center; margin-bottom:25px; font-size:14px; color:#444; }
.options input{ margin-right:8px; }
.options a{ text-decoration:none; color:#f4c20d; font-weight:600; }
.login-btn{ width:100%; padding:14px; border:none; border-radius:12px; background:#f4c20d; color:#222; font-size:16px; font-weight:bold; cursor:pointer; transition:.3s; }
.login-btn:hover{ background:#e5b400; }
.register{ text-align:center; margin-top:20px; color:#666; }
.register a{ text-decoration:none; color:#f4c20d; font-weight:bold; }
.footer{ text-align:center; margin-top:20px; color:#999; font-size:13px; }
.hint{ font-size:12px; color:#999; margin-top:6px; }
.error-box{ display:flex; align-items:flex-start; gap:10px; background:#fee2e2; border:1px solid #fecaca; border-radius:12px; padding:12px 14px; margin-bottom:20px; color:#b91c1c; font-size:13px; }
.error-box i{ margin-top:2px; }
@media(max-width:500px){ .login-card{ width:100%; padding:30px; } }
</style>
</head>
<body>

<div class="login-card">

    <form action="register.php" method="POST" enctype="multipart/form-data">
        <div class="profile-image">
            <img id="previewImage" src="https://cdn-icons-png.flaticon.com/512/3135/3135715.png" alt="Profile">
        </div>

        <div class="upload-section">
            <label for="profilePic" class="upload-btn">
                <i class="fas fa-camera"></i> Upload Photo
            </label>
            <input type="file" id="profilePic" name="profilePic" accept="image/*">
        </div>

        <div class="logo">
            <h1>StockSync</h1>
            <p>Create your account</p>
        </div>

        <?php if ($error !== ''): ?>
        <div class="error-box">
            <i class="fas fa-circle-exclamation"></i>
            <span><?php echo e($error); ?></span>
        </div>
        <?php endif; ?>

        <div class="form-group">
            <label>Full Name</label>
            <div class="input-box">
                <i class="fas fa-user"></i>
                <input type="text" name="full_name" value="<?php echo e($_POST['full_name'] ?? ''); ?>" placeholder="Enter your full name" required>
            </div>
        </div>

        <div class="form-group">
            <label>Company Name</label>
            <div class="input-box">
                <i class="fas fa-building"></i>
                <input type="text" name="company_name" value="<?php echo e($_POST['company_name'] ?? ''); ?>" placeholder="Enter your company name">
            </div>
        </div>

        <div class="form-group">
            <label>Email Address</label>
            <div class="input-box">
                <i class="fas fa-envelope"></i>
                <input type="email" name="email" value="<?php echo e($_POST['email'] ?? ''); ?>" placeholder="Enter your email" required>
            </div>
            <div class="hint">Use a Gmail, Outlook, Yahoo, iCloud or other well-known email provider.</div>
        </div>

        <div class="form-group">
            <label>Password</label>
            <div class="input-box">
                <i class="fas fa-lock"></i>
                <input type="password" id="password" name="password" placeholder="Create a password" required>
            </div>
            <div class="hint">Use at least 8 characters, with a number and a symbol.</div>
        </div>

        <div class="form-group">
            <label>Confirm Password</label>
            <div class="input-box">
                <i class="fas fa-lock"></i>
                <input type="password" id="confirmPassword" name="confirmPassword" placeholder="Re-enter your password" required>
            </div>
        </div>

        <div class="options">
            <input type="checkbox" id="terms" required>
            <label for="terms" style="margin:0; font-weight:normal;">
                I agree to the <a href="#">Terms &amp; Conditions</a>
            </label>
        </div>

        <button type="submit" class="login-btn">Create Account</button>
    </form>

    <div class="register">
        Already have an account? <a href="userlogin.php">Login</a>
    </div>

    <div class="register">
        <a href="../index.php">&larr; Back to Home</a>
    </div>

    <div class="footer">
        © 2026 StockSync. All Rights Reserved.
    </div>
</div>

<script>
const profilePic = document.getElementById("profilePic");
profilePic.addEventListener("change", function(){
    const file = this.files[0];
    if(file){
        const reader = new FileReader();
        reader.onload = function(e){
            document.getElementById("previewImage").src = e.target.result;
        }
        reader.readAsDataURL(file);
    }
});

document.querySelector("form").addEventListener("submit", function(e){
    const password = document.getElementById("password").value;
    const confirmPassword = document.getElementById("confirmPassword").value;
    if(password !== confirmPassword){
        e.preventDefault();
        alert("Passwords do not match. Please try again.");
    }
});
</script>
</body>
</html>
