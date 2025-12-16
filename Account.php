<?php

session_start();

$conn = new mysqli("localhost", "root", "", "velvet_vouge_admin_1");

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Initialize error and success messages
$login_error = '';
$info_message = ''; // For the new wishlist login message

// Get the current page view from the URL
$view = $_GET['view'] ?? '';

// Handle Logout
if (isset($_GET['action']) && $_GET['action'] == 'logout') {
    // Set the status message in a session before redirecting
    $_SESSION['status_message'] = "You have been successfully logged out.";
    
    // Unset all session variables
    $_SESSION = array();
    // Destroy the session
    session_destroy();
    
    // Redirect to home.php after logout
    header("Location: home.php");
    exit();
}

// Handle User Registration
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['register'])) {
    $username = $conn->real_escape_string(trim($_POST['register-username']));
    $email = $conn->real_escape_string(trim($_POST['register-email']));
    $full_name = $conn->real_escape_string(trim($_POST['register-full_name']));
    $phone_number = $conn->real_escape_string(trim($_POST['register-phone_number'] ?? ''));
    $town_city = $conn->real_escape_string(trim($_POST['register-town_city'] ?? ''));
    $shipping_address = $conn->real_escape_string(trim($_POST['register-shipping_address'] ?? ''));
    $zip_code = $conn->real_escape_string(trim($_POST['register-zip_code'] ?? ''));
    $password = $_POST['register-password'];
    $confirm_password = $_POST['register-confirm-password'];

    $errors = []; // Use an array to collect all errors

    // Field-specific validation
    if (empty($username)) {
        $errors['username'] = "Username is required.";
    }
    if (empty($full_name)) {
        $errors['full_name'] = "Full name is required.";
    }
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = "Invalid email format.";
    }

    // Password strength validation
$password_errors = []; // Array to hold all password-specific errors
if (strlen($password) < 12) {
    $password_errors[] = "be at least 12 characters long.";
}
if (!preg_match('/[A-Z]/', $password)) {
    $password_errors[] = "contain at least one uppercase letter.";
}
if (!preg_match('/[a-z]/', $password)) {
    $password_errors[] = "contain at least one lowercase letter.";
}
if (!preg_match('/[0-9]/', $password)) {
    $password_errors[] = "contain at least one number.";
}
if (!preg_match('/[^a-zA-Z0-9]/', $password)) {
    $password_errors[] = "contain at least one symbol.";
}

// If there are any password validation errors, combine them into one message.
if (!empty($password_errors)) {
    $errors['password'] = "Password must: " . implode(', ', $password_errors);
}

// Check for password match separately
if ($password !== $confirm_password) {
    $errors['confirm_password'] = "Passwords do not match.";
}

    // Check for existing user/email in the database
    if (empty($errors)) {
        $stmt_check = $conn->prepare("SELECT username, email FROM users WHERE username = ? OR email = ?");
        $stmt_check->bind_param("ss", $username, $email);
        $stmt_check->execute();
        $result_check = $stmt_check->get_result();
    
        if ($result_check->num_rows > 0) {
            $existing_user = $result_check->fetch_assoc();
            if (strcasecmp($existing_user['username'], $username) == 0) {
                $errors['username'] = "Username already exists.";
            }
            if (strcasecmp($existing_user['email'], $email) == 0) {
                $errors['email'] = "Email already exists.";
            }
        }
    }

    // Proceed with registration if there are no errors
    if (empty($errors)) {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $stmt_insert = $conn->prepare("INSERT INTO users (username, full_name, email, phone_number, town_city, shipping_address, zip_code, password_hash) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt_insert->bind_param("ssssssss", $username, $full_name, $email, $phone_number, $town_city, $shipping_address, $zip_code, $hashed_password);

        if ($stmt_insert->execute()) {
            $_SESSION['status_message'] = "Registration successful! You can now log in.";
            header("Location: Account.php");
            exit();
        } else {
            $register_error = "Registration failed. Please try again. " . $conn->error;
        }
    } else {
        // If there are errors, store them in the session to display after redirect
        $_SESSION['register_errors'] = $errors;
        $_SESSION['form_data'] = $_POST;
        header("Location: Account.php?view=register");
        exit();
    }
}

// Handle User Login
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['login'])) {
    $credential = $conn->real_escape_string(trim($_POST['login-credential']));
    $password = $_POST['login-password'];
    $redirect_url = $_GET['redirect'] ?? 'home.php';

    // MODIFICATION: Added "AND is_admin = 0" to the query to exclude admins.
    // Also selected the `is_admin` column to store in the session.
    $sql = "SELECT id, password_hash FROM users WHERE username = ? OR email = ?";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $credential, $credential);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();
        if (password_verify($password, $user['password_hash'])) {
            // Login successful, set session variables
            $_SESSION['user_id'] = $user['id'];
            
            $_SESSION['status_message'] = "You have been successfully logged in.";

            header("Location: " . $redirect_url);
            exit();
        } else {
            // Password was wrong
            $login_error = "Invalid username/email or password.";
        }
    } else {
        // No user found with that credential OR the found user was an admin
        $login_error = "Invalid username/email or password.";
    }
}

// Handle Forgot Password Request (Email Submission)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['forgot_password'])) {
    $email = $conn->real_escape_string(trim($_POST['email']));
    
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = '<div class="error-message"><i class="fas fa-exclamation-circle"></i> Please enter a valid email address.</div>';
    } else {
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $token = bin2hex(random_bytes(32));
            $expires_at = date('Y-m-d H:i:s', strtotime('+1 hour'));
            $stmt_insert = $conn->prepare("INSERT INTO password_resets (email, token, expires_at) VALUES (?, ?, ?)");
            $stmt_insert->bind_param("sss", $email, $token, $expires_at);
            $stmt_insert->execute();

            $message = '<div class="success-message"><i class="fas fa-check-circle"></i> A password reset link has been sent to your email. Please check your inbox.</div>';
        } else {
            $message = '<div class="success-message"><i class="fas fa-check-circle"></i> If an account with that email exists, a password reset link has been sent. Please check your inbox.</div>';
        }
    }
}

// Handle Password Reset Submission (After user clicks the link)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['reset_password_submit'])) {
    $email = $conn->real_escape_string(trim($_POST['email']));
    $token = $conn->real_escape_string(trim($_POST['token']));
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    if ($new_password !== $confirm_password) {
        $message = '<div class="error-message"><i class="fas fa-exclamation-circle"></i> Passwords do not match.</div>';
    } elseif (strlen($new_password) < 12) {
        $message = '<div class="error-message"><i class="fas fa-exclamation-circle"></i> Password must be at least 12 characters long.</div>';
    } elseif (!preg_match('/[A-Z]/', $new_password)) {
        $message = '<div class="error-message"><i class="fas fa-exclamation-circle"></i> Password must contain at least one uppercase letter.</div>';
    } elseif (!preg_match('/[a-z]/', $new_password)) {
        $message = '<div class="error-message"><i class="fas fa-exclamation-circle"></i> Password must contain at least one lowercase letter.</div>';
    } elseif (!preg_match('/[0-9]/', $new_password)) {
        $message = '<div class="error-message"><i class="fas fa-exclamation-circle"></i> Password must contain at least one number.</div>';
    } elseif (!preg_match('/[^a-zA-Z0-9]/', $new_password)) {
        $message = '<div class="error-message"><i class="fas fa-exclamation-circle"></i> Password must contain at least one symbol.</div>';
    } else {
        $stmt = $conn->prepare("SELECT id FROM password_resets WHERE email = ? AND token = ? AND expires_at >= NOW()");
        $stmt->bind_param("ss", $email, $token);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt_update = $conn->prepare("UPDATE users SET password_hash = ? WHERE email = ?");
            $stmt_update->bind_param("ss", $hashed_password, $email);

            if ($stmt_update->execute()) {
                $stmt_delete = $conn->prepare("DELETE FROM password_resets WHERE email = ?");
                $stmt_delete->bind_param("s", $email);
                $stmt_delete->execute();

                $message = '<div class="success-message">Your password has been successfully reset. You can now log in.</div>';
                header("Location: Account.php?message=" . urlencode($message));
                exit();
            } else {
                $message = '<div class="error-message"><i class="fas fa-exclamation-circle"></i> Failed to update password. Please try again.</div>';
            }
        } else {
            $message = '<div class="error-message"><i class="fas fa-exclamation-circle"></i> Invalid or expired reset link.</div>';
        }
    }
}

// Retrieve message from URL if redirected
if (isset($_GET['message'])) {
    $temp_message = urldecode($_GET['message']);
    if(strpos($temp_message, 'log in to') !== false) {
        $info_message = $temp_message;
    } else {
        $login_error = $temp_message;
    }
}

$is_logged_in = isset($_SESSION['user_id']);
$cart_count = isset($_SESSION['cart']) ? count($_SESSION['cart']) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>VELVET VOGUE - Account</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=Roboto:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="icon" type="image/png" href="uploads/vvlogo.png">
    <style>
        :root {
            --primary-color: #8a2be2;
            --secondary-color: #4a4a4a;
            --dark-color: #1a1a1a;
            --light-color: #f4f4f4;
            --white-color: #ffffff;
            --error-color: #d90429;
            --success-color: #28a745;
            --font-serif: 'Playfair Display', serif;
            --font-sans: 'Roboto', sans-serif;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: var(--font-sans); background-color: var(--light-color); color: var(--secondary-color); line-height: 1.6; }
        .container { width: 90%; max-width: 1200px; margin: 0 auto; }
        h1, h2, h3 { font-family: var(--font-serif); color: var(--dark-color); }
        header { background-color: rgba(255, 255, 255, 0.95); backdrop-filter: blur(10px); -webkit-backdrop-filter: blur(10px); position: sticky; top: 0; z-index: 1000; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .header-container { display: flex; justify-content: space-between; align-items: center; height: 70px; }
        .logo-text { font-family: var(--font-serif); font-size: 24px; font-weight: 700; color: var(--dark-color); text-transform: uppercase; letter-spacing: 1.5px; text-decoration: none; }
        .nav-links-icons-container { display: flex; align-items: center; gap: 30px; }
        nav ul { display: flex; list-style: none; align-items: center; gap: 30px; }
        nav ul li a { text-decoration: none; color: var(--secondary-color); font-weight: 500; font-size: 16px; transition: color 0.3s ease; position: relative; padding-bottom: 5px; }
        nav ul li a:after { content: ''; position: absolute; width: 0; height: 2px; bottom: 0; left: 50%; transform: translateX(-50%); background-color: var(--primary-color); transition: width 0.3s ease; }
        nav ul li a:hover:after, nav ul li a.active:after { width: 100%; }
        nav ul li a:hover, nav ul li a.active { color: var(--dark-color); }
        .nav-icons-container { display: flex; align-items: center; gap: 20px; }
        .nav-icon { font-size: 20px; position: relative; }
        .nav-icon:after { display: none; }
        .icon-badge { position: absolute; top: -5px; right: -10px; background-color: var(--primary-color); color: white; border-radius: 50%; width: 18px; height: 18px; font-size: 11px; display: flex; align-items: center; justify-content: center; font-weight: 500; }
        .page-header { background: linear-gradient(rgba(0, 0, 0, 0.4), rgba(0, 0, 0, 0.4)), url('https://www.inbiz.intesasanpaolo.com/content/dam/inbiz/immagini/inbiz-magazine/leaf-page/cybercrime/magazine-hero-1920_cybercrime.jpg') no-repeat center center/cover; padding: 120px 0; text-align: center; color: white; }
        .page-header h1 { font-size: 3.5rem; color: white; margin-bottom: 10px; }
        .breadcrumb { display: flex; justify-content: center; list-style: none; }
        .breadcrumb li a { color: #eee; text-decoration: none; }
        .breadcrumb li:after { content: '/'; margin: 0 10px; }
        .breadcrumb li:last-child:after { content: ''; }
        .auth-section { padding: 80px 0; }
        .auth-container { max-width: 550px; margin: 0 auto; background: var(--white-color); padding: 40px; border-radius: 12px; box-shadow: 0 10px 40px rgba(0,0,0,0.15); transition: all 0.3s ease; }
        .auth-tabs { display: flex; justify-content: center; border-bottom: none; margin-bottom: 30px; }
        .tab { flex: 1; text-align: center; padding: 15px; font-weight: 500; cursor: pointer; position: relative; color: var(--secondary-color); transition: color 0.3s ease; }
        .tab.active { color: var(--primary-color); }
        .tab:after { content: ''; position: absolute; bottom: -1px; left: 50%; transform: translateX(-50%); width: 50px; height: 3px; background: var(--primary-color); transition: width 0.3s ease; }
        .tab:not(.active):after { width: 0; }
        .auth-form { display: none; }
        .auth-form.active { display: block; }
        .form-group { margin-bottom: 20px; position: relative; }
        .form-group input { width: 100%; padding: 15px 15px 15px 45px; border: 1px solid #ddd; border-radius: 8px; font-size: 1rem; transition: all 0.3s ease; }
        .form-group input:focus { outline: none; border-color: var(--primary-color); box-shadow: 0 0 0 3px rgba(138, 43, 226, 0.1); }
        .input-group { position: relative; }
        .input-group .input-icon { position: absolute; top: 50%; left: 15px; transform: translateY(-50%); color: var(--secondary-color); font-size: 1rem; }
        .toggle-password { position: absolute; top: 50%; right: 15px; transform: translateY(-50%); cursor: pointer; color: var(--secondary-color); }
        .error-message { background-color: #fdecea; color: #d93025; padding: 12px 15px; margin-bottom: 15px; border: 1px solid #f5c2c0; border-radius: 6px; font-size: 14px; font-weight: 500; display: flex; align-items: center; gap: 10px; animation: fadeIn 0.3s ease-in-out; }
        .success-message { background-color: #d4edda; color: #155724; padding: 15px; border: 1px solid #c3e6cb; border-radius: 5px; text-align: center; margin: 20px auto; max-width: 800px; font-size: 1.1em; font-weight: bold; display: flex; align-items: center; justify-content: center; gap: 10px; box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1); animation: fadeIn 0.3s ease-in-out; }
        .info-message { background-color: #d4edda; color: #155724; padding: 15px; border: 1px solid #c3e6cb; border-radius: 5px; text-align: center; margin: 20px auto; max-width: 550px; font-size: 1.1em; font-weight: bold; display: flex; align-items: center; justify-content: center; gap: 10px; box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1); opacity: 1; transition: opacity 0.5s ease-in-out; }
        .info-message.fade-out { opacity: 0; pointer-events: none; }
        .btn { display: inline-block; padding: 15px 30px; background-color: var(--primary-color); color: white; text-decoration: none; border-radius: 50px; font-weight: 500; font-size: 16px; transition: all 0.3s ease; border: 2px solid var(--primary-color); text-align: center; width: 100%; cursor: pointer; position: relative; overflow: hidden; }
        .btn:before { content: ''; position: absolute; top: 0; left: -100%; width: 100%; height: 100%; background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent); transition: all 0.4s ease; }
        .btn:hover:before { left: 100%; }
        .btn:hover { background-color: transparent; color: var(--primary-color); }
        .form-footer { display: flex; justify-content: center; align-items: center; margin-top: 20px; }
        .form-footer a { color: var(--primary-color); text-decoration: none; transition: color 0.3s ease; }
        .form-footer a:hover { text-decoration: underline; }
        .user-profile { padding: 40px; background: linear-gradient(145deg, #ffffff, #f8f8f8); border-radius: 12px; box-shadow: 0 10px 25px rgba(0, 0, 0, 0.08); text-align: center; }
        .user-profile h2 { font-family: var(--font-serif); font-size: 2.5rem; color: var(--dark-color); margin-bottom: 10px; }
        .user-profile p { font-size: 1rem; color: var(--secondary-color); margin-bottom: 25px; }
        .user-profile .logout-btn { padding: 12px 30px; font-size: 1rem; }
        .newsletter-section { background-color: #1a1a1a; color: #f4f4f4; padding: 50px 0; text-align: center; border-bottom: 1px solid #333; }
        .newsletter-section h3 { font-family: 'Playfair Display', serif; color: #ffffff; font-size: 2rem; margin-bottom: 10px; }
        .newsletter-section p { font-family: 'Roboto', sans-serif; font-size: 1rem; margin-bottom: 25px; }
        .newsletter-form { display: flex; justify-content: center; gap: 10px; max-width: 500px; margin: 0 auto; }
        .newsletter-form input[type="email"] { flex-grow: 1; padding: 12px 15px; border: 1px solid #4a4a4a; background-color: #4a4a4a; color: white; border-radius: 5px; font-size: 1rem; }
        .newsletter-form input[type="email"]::placeholder { color: #ccc; }
        .newsletter-form button { padding: 12px 25px; border: none; background-color: #8a2be2; color: white; border-radius: 5px; font-weight: 500; cursor: pointer; transition: background-color 0.3s ease; }
        .newsletter-form button:hover { background-color: #6a1aab; }
        footer { background-color: var(--dark-color); color: #a0a0a0; padding: 0 0 30px; }
        .footer-container { display: grid; grid-template-columns: 2fr 1fr 1fr; gap: 50px; margin-bottom: 50px; padding: 80px 0; }
        .footer-about .logo-text { color: var(--white-color); margin-bottom: 20px; }
        .footer-about p { margin-bottom: 20px; line-height: 1.7; }
        .footer-social-links a { color: #a0a0a0; font-size: 20px; text-decoration: none; margin-right: 20px; transition: color 0.3s ease; }
        .footer-social-links a:hover { color: var(--primary-color); }
        .footer-title { font-size: 1.2rem; font-weight: 700; margin-bottom: 20px; color: var(--white-color); }
        .footer-links { list-style: none; padding: 0; }
        .footer-links li { margin-bottom: 12px; }
        .footer-links a { color: #a0a0a0; text-decoration: none; transition: color 0.3s ease; }
        .footer-links a:hover { color: var(--primary-color); }
        .footer-bottom { text-align: center; padding-top: 30px; border-top: 1px solid #333; font-size: 14px; }
        @media (max-width: 992px) { .footer-container { grid-template-columns: 1fr; } }
        @media (max-width: 768px) { .header-container { flex-direction: column; height: auto; padding: 15px 0; } .nav-links-icons-container { flex-direction: column; gap: 15px; } nav ul { margin-top: 15px; flex-wrap: wrap; justify-content: center; gap: 15px 20px; } .page-header h1 { font-size: 2.5rem; } .categories-grid { padding: 40px 0; } .category-card-title { font-size: 1.5rem; } .footer-container { padding: 40px 0; } }
    
        /* Add this inside your <style> tag */
#password-strength-list li,
#password-strength-list-reset li {
    color: #a9a9a9; /* Default color for unmet requirements */
    transition: all 0.3s ease;
    padding-left: 20px;
    position: relative;
}

#password-strength-list li::before,
#password-strength-list-reset li::before {
    content: '\f00d'; /* Font Awesome 'times' icon */
    font-family: 'Font Awesome 6 Free';
    font-weight: 900;
    position: absolute;
    left: 0;
    color: var(--error-color);
}

#password-strength-list li.valid,
#password-strength-list-reset li.valid {
    color: var(--success-color); /* Green color for met requirements */
}

#password-strength-list li.valid::before,
#password-strength-list-reset li.valid::before {
    content: '\f00c'; /* Font Awesome 'check' icon */
    color: var(--success-color);
}
    </style>
</head>
<body>
    <header>
        <div class="container header-container">
            <a href="home.php" class="logo-text">VELVET VOGUE</a>
            <div class="nav-links-icons-container">
                <nav>
                    <ul>
                        <li><a href="home.php">Home</a></li>
                        <li><a href="about.php">About</a></li>
                        <li><a href="contact.php">Contact</a></li>
                        <li><a href="shop.php">Shop</a></li>
                    </ul>
                </nav>
                <div class="nav-icons-container">
                    <a href="cart.php" class="nav-icon" aria-label="Cart">
                        <i class="fas fa-shopping-cart"></i>
                        <?php if ($cart_count > 0): ?>
                            <span class="icon-badge"><?= $cart_count ?></span>
                        <?php endif; ?>
                    </a>
                    <?php if ($is_logged_in): ?>
                        <a href="profile.php" class="nav-icon active" aria-label="Profile"><i class="fas fa-user"></i></a>
                        <a href="Account.php?action=logout" class="nav-icon logout-btn" aria-label="Logout"><i class="fas fa-sign-out-alt"></i></a>
                    <?php else: ?>
                        <a href="Account.php" class="nav-icon" aria-label="Account"><i class="fas fa-user"></i></a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </header>

    <section class="page-header">
        <div class="container">
            <h1><?php echo ($view === 'forgot' ? 'Forgot Password' : ($view === 'reset' ? 'Reset Password' : 'My Account')); ?></h1>
            <ul class="breadcrumb">
                <li><a href="home.php">Home</a></li>
                <li><span><?php echo ($view === 'forgot' ? 'Forgot Password' : ($view === 'reset' ? 'Reset Password' : 'Account')); ?></span></li>
            </ul>
        </div>
    </section>

    <section class="auth-section container">
        <?php if (!empty($info_message)): ?>
            <div id="info-message" class="info-message">
                <i class="fas fa-info-circle"></i>
                <?php echo htmlspecialchars($info_message); ?>
            </div>
        <?php endif; ?>
        <?php if (isset($_SESSION['status_message'])): ?>
            <div id="status-alert" class="success-message">
                <i class="fas fa-check-circle"></i>
                <?php echo htmlspecialchars($_SESSION['status_message']); ?>
            </div>
            <?php unset($_SESSION['status_message']); ?>
        <?php endif; ?>
        <?php if ($is_logged_in): ?>
            <div class="user-profile">
                <h2>Welcome!</h2>
                <p>You are already logged in as a user.</p>
                <a href="profile.php" class="btn" style="margin-top: 20px;">Go to My Profile</a>
                <a href="Account.php?action=logout" class="btn user-profile-logout-btn" style="background-color: var(--danger-color); border-color: var(--danger-color);">Logout</a>
            </div>
        <?php else: ?>
            
            <?php if ($view === 'forgot'): ?>
                <div class="auth-container">
                    <h2>Reset Your Password</h2>
                    <p style="text-align: center; margin-bottom: 20px;">Enter your email to receive a password reset link.</p>
                    <form method="POST" action="Account.php?view=forgot">
                        <div class="form-group input-group">
                            <i class="fas fa-envelope input-icon"></i>
                            <input type="email" name="email" placeholder="Email Address" required>
                        </div>
                        <button type="submit" name="forgot_password" class="btn">Send Reset Link</button>
                        <div class="form-footer">
                            <a href="Account.php">Go back to Login</a>
                        </div>
                    </form>
                </div>
            <?php elseif ($view === 'reset'): ?>
                <div class="auth-container">
                    <h2>Set a New Password</h2>
                    <?php 
                        $token = $_GET['token'] ?? '';
                        $email = $_GET['email'] ?? '';
                        
                        $is_token_valid = false;
                        if (!empty($token) && !empty($email)) {
                            $stmt = $conn->prepare("SELECT id FROM password_resets WHERE email = ? AND token = ? AND expires_at >= NOW()");
                            $stmt->bind_param("ss", $email, $token);
                            $stmt->execute();
                            $result = $stmt->get_result();
                            if ($result->num_rows === 1) {
                                $is_token_valid = true;
                            }
                        }
                    ?>
                    <?php if ($is_token_valid): ?>
                        <form method="POST" action="Account.php?view=reset&email=<?= urlencode($email); ?>&token=<?= htmlspecialchars($token); ?>">
                            <input type="hidden" name="email" value="<?= htmlspecialchars($email); ?>">
                            <input type="hidden" name="token" value="<?= htmlspecialchars($token); ?>">
                            <div class="form-group input-group">
                                <i class="fas fa-lock input-icon"></i>
                                <input type="password" name="new_password" id="new-password" placeholder="New Password" required>
                                <span class="toggle-password" onclick="togglePasswordVisibility('new-password')"><i class="fas fa-eye"></i></span>
                            </div>
                            <ul id="password-strength-list-reset">
                                <li id="length-reset">At least 12 characters</li>
                                <li id="uppercase-reset">At least one uppercase letter</li>
                                <li id="lowercase-reset">At least one lowercase letter</li>
                                <li id="number-reset">At least one number</li>
                                <li id="symbol-reset">At least one symbol</li>
                            </ul>
                            <div class="form-group input-group">
                                <i class="fas fa-lock input-icon"></i>
                                <input type="password" name="confirm_password" placeholder="Confirm Password" required>
                            </div>
                            <button type="submit" name="reset_password_submit" class="btn">Reset Password</button>
                        </form>
                    <?php else: ?>
                        <div class="error-message"><i class="fas fa-exclamation-circle"></i> Invalid or expired reset link.</div>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div id="auth-container" class="auth-container">
                    <div class="auth-tabs">
                        <div class="tab active" onclick="showForm('user-login')">User Login</div>
                        <div class="tab" onclick="showForm('user-register')">User Register</div>
                    </div>
                    <div id="user-login" class="auth-form active">
                        <?php if (!empty($login_error)): ?>
                            <div id="login-error-message" class="error-message">
                                <i class="fas fa-exclamation-circle"></i>
                                <?php echo htmlspecialchars($login_error); ?>
                            </div>
                        <?php endif; ?>
                        <form method="POST" action="Account.php?redirect=<?= urlencode($_GET['redirect'] ?? 'home.php'); ?>">
                            <div class="form-group input-group">
                                <i class="fas fa-user input-icon"></i>
                                <input type="text" name="login-credential" placeholder="Email Address / Username" required>
                            </div>
                            <div class="form-group input-group">
                                <i class="fas fa-lock input-icon"></i>
                                <input type="password" name="login-password" id="login-password" placeholder="Password" required>
                                <span class="toggle-password" onclick="togglePasswordVisibility('login-password')"><i class="fas fa-eye"></i></span>
                            </div>
                            <button type="submit" name="login" class="btn">Login</button>
                            <div class="form-footer">
                                <a href="Account.php?view=forgot">Forgot Password?</a>
                            </div>
                        </form>
                    </div>
                    <div id="user-register" class="auth-form">
                        <?php 
                        // Retrieve errors and form data from session
                        $errors = $_SESSION['register_errors'] ?? [];
                        $formData = $_SESSION['form_data'] ?? [];
                        unset($_SESSION['register_errors']);
                        unset($_SESSION['form_data']);
                        ?>
                        <form method="POST" action="Account.php">
                            <div class="form-group input-group">
                                <i class="fas fa-user input-icon"></i>
                                <input type="text" name="register-username" placeholder="Username" required value="<?= htmlspecialchars($formData['register-username'] ?? ''); ?>">
                                <?php if (isset($errors['username'])): ?><div class="error-message"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($errors['username']); ?></div><?php endif; ?>
                            </div>
                            <div class="form-group input-group">
                                <i class="fas fa-envelope input-icon"></i>
                                <input type="email" name="register-email" id="register-email" placeholder="Email Address" required value="<?= htmlspecialchars($formData['register-email'] ?? ''); ?>">
                                <?php if (isset($errors['email'])): ?><div class="error-message"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($errors['email']); ?></div><?php endif; ?>
                            </div>
                            <div class="form-group input-group">
                                <i class="fas fa-user-circle input-icon"></i>
                                <input type="text" name="register-full_name" placeholder="Full Name" required value="<?= htmlspecialchars($formData['register-full_name'] ?? ''); ?>">
                                <?php if (isset($errors['full_name'])): ?><div class="error-message"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($errors['full_name']); ?></div><?php endif; ?>
                            </div>
                            <div class="form-group input-group">
                                <i class="fas fa-phone input-icon"></i>
                                <input type="tel" name="register-phone_number" id="register-phone" placeholder="Phone Number (e.g., +94771234567)" pattern="^\+947\d{8}$" title="Phone number must start with +947 and have 8 digits." value="<?= htmlspecialchars($formData['register-phone_number'] ?? ''); ?>">
                                <?php if (isset($errors['phone_number'])): ?><div class="error-message"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($errors['phone_number']); ?></div><?php endif; ?>
                            </div>
                            <div class="form-group input-group">
                                <i class="fas fa-city input-icon"></i>
                                <input type="text" name="register-town_city" placeholder="Town/City" value="<?= htmlspecialchars($formData['register-town_city'] ?? ''); ?>">
                            </div>
                            <div class="form-group input-group">
                                <i class="fas fa-map-marker-alt input-icon"></i>
                                <input type="text" name="register-shipping_address" placeholder="Shipping Address" value="<?= htmlspecialchars($formData['register-shipping_address'] ?? ''); ?>">
                            </div>
                            <div class="form-group input-group">
                                <i class="fas fa-thumbtack input-icon"></i>
                                <input type="text" name="register-zip_code" placeholder="Zip Code" value="<?= htmlspecialchars($formData['register-zip_code'] ?? ''); ?>">
                            </div>
                            <div class="form-group input-group">
                                <i class="fas fa-lock input-icon"></i>
                                <input type="password" name="register-password" id="register-password" placeholder="Password (min 12 characters)" required>
                                <span class="toggle-password" onclick="togglePasswordVisibility('register-password')"><i class="fas fa-eye"></i></span>
                            </div>
                            <ul id="password-strength-list">
                                <li id="length">At least 12 characters</li>
                                <li id="uppercase">At least one uppercase letter</li>
                                <li id="lowercase">At least one lowercase letter</li>
                                <li id="number">At least one number</li>
                                <li id="symbol">At least one symbol</li>
                            </ul>
                            <div class="form-group input-group">
                                <i class="fas fa-lock input-icon"></i>
                                <input type="password" name="register-confirm-password" placeholder="Confirm Password" required>
                            </div>
                            <button type="submit" name="register" class="btn">Register</button>
                        </form>
                    </div>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </section>

    <footer>
        <div class="newsletter-section">
            <div class="container">
                <h3>Join Our Newsletter</h3>
                <p>Get exclusive updates on new arrivals and special offers.</p>
                <form action="newsletter_handler.php" method="POST" class="newsletter-form">
                    <input type="email" name="email" placeholder="Enter your email address" required>
                    <button type="submit" name="subscribe_newsletter">Subscribe</button>
                </form>
            </div>
        </div>
        <div class="container">
            <div class="footer-container">
                <div class="footer-about">
                    <h3 class="logo-text">VELVET VOGUE</h3>
                    <p>Redefining fashion with timeless elegance and contemporary style. Committed to quality and sustainable practices.</p>
                    <div class="footer-social-links">
                        <a href="#" aria-label="Facebook"><i class="fab fa-facebook-f"></i></a>
                        <a href="#" aria-label="Twitter"><i class="fab fa-twitter"></i></a>
                        <a href="#" aria-label="Instagram"><i class="fab fa-instagram"></i></a>
                        <a href="#" aria-label="Pinterest"><i class="fab fa-pinterest-p"></i></a>
                    </div>
                </div>
                <div>
                    <h3 class="footer-title">Quick Links</h3>
                    <ul class="footer-links">
                        <li><a href="home.php">Home</a></li>
                        <li><a href="about.php">About Us</a></li>
                        <li><a href="contact.php">Contact</a></li>
                        <li><a href="shop.php">Shop</a></li>
                        <li><a href="categories.php">Categories</a></li>
                        <li><a href="blog.php">Blog</a></li>
                    </ul>
                </div>
                <div>
                    <h3 class="footer-title">Customer Service</h3>
                    <ul class="footer-links">
                        <li><a href="faq.php">FAQs</a></li>
                        <li><a href="shipping-policy.php">Shipping</a></li>
                        <li><a href="return-policy.php">Returns</a></li>
                        <li><a href="privacy-policy.php">Privacy Policy</a></li>
                        <li><a href="terms-conditions.php">Terms</a></li>
                    </ul>
                </div>
            </div>
            <div class="footer-bottom">
                <p>© <?php echo date("Y"); ?> Velvet Vogue. All Rights Reserved.</p>
            </div>
        </div>
    </footer>

    <script>
        const userLoginTab = document.querySelector('.tab[onclick="showForm(\'user-login\')"]');
        const userRegisterTab = document.querySelector('.tab[onclick="showForm(\'user-register\')"]');
        const userLoginForm = document.getElementById('user-login');
        const userRegisterForm = document.getElementById('user-register');
        
        // Password strength checker elements for Register form
        const passwordInputRegister = document.getElementById('register-password');
        const strengthListRegister = document.getElementById('password-strength-list');
        // Check if elements exist before trying to access them
        const lengthItemRegister = strengthListRegister ? strengthListRegister.querySelector('#length') : null;
        const uppercaseItemRegister = strengthListRegister ? strengthListRegister.querySelector('#uppercase') : null;
        const lowercaseItemRegister = strengthListRegister ? strengthListRegister.querySelector('#lowercase') : null;
        const numberItemRegister = strengthListRegister ? strengthListRegister.querySelector('#number') : null;
        const symbolItemRegister = strengthListRegister ? strengthListRegister.querySelector('#symbol') : null;

        // Password strength checker elements for Reset Password form
        const passwordInputReset = document.getElementById('new-password');
        const strengthListReset = document.getElementById('password-strength-list-reset');
        // Check if elements exist before trying to access them
        const lengthItemReset = strengthListReset ? strengthListReset.querySelector('#length-reset') : null;
        const uppercaseItemReset = strengthListReset ? strengthListReset.querySelector('#uppercase-reset') : null;
        const lowercaseItemReset = strengthListReset ? strengthListReset.querySelector('#lowercase-reset') : null;
        const numberItemReset = strengthListReset ? strengthListReset.querySelector('#number-reset') : null;
        const symbolItemReset = strengthListReset ? strengthListReset.querySelector('#symbol-reset') : null;


        function showForm(formId) {
            if (formId === 'user-login') {
                userLoginForm.classList.add('active');
                userRegisterForm.classList.remove('active');
                if(userLoginTab) userLoginTab.classList.add('active');
                if(userRegisterTab) userRegisterTab.classList.remove('active');
            } else if (formId === 'user-register') {
                userLoginForm.classList.remove('active');
                userRegisterForm.classList.add('active');
                if(userLoginTab) userLoginTab.classList.remove('active');
                if(userRegisterTab) userRegisterTab.classList.add('active');
            }
        }

        function validatePassword(password, strengthList) {
            if (!strengthList) return;
            
            const hasLength = password.length >= 12;
            const hasUppercase = /[A-Z]/.test(password);
            const hasLowercase = /[a-z]/.test(password);
            const hasNumber = /[0-9]/.test(password);
            const hasSymbol = /[^a-zA-Z0-9]/.test(password);

            const checks = [
                { element: strengthList.querySelector('#length'), isValid: hasLength },
                { element: strengthList.querySelector('#uppercase'), isValid: hasUppercase },
                { element: strengthList.querySelector('#lowercase'), isValid: hasLowercase },
                { element: strengthList.querySelector('#number'), isValid: hasNumber },
                { element: strengthList.querySelector('#symbol'), isValid: hasSymbol }
            ];

            checks.forEach(check => {
                if (check.element) {
                    if (check.isValid) {
                        check.element.classList.add('valid');
                    } else {
                        check.element.classList.remove('valid');
                    }
                }
            });
        }
        
        // Listen for input on the password fields
        if (passwordInputRegister) {
            passwordInputRegister.addEventListener('keyup', (event) => {
                validatePassword(event.target.value, strengthListRegister);
            });
        }
        if (passwordInputReset) {
            passwordInputReset.addEventListener('keyup', (event) => {
                validatePassword(event.target.value, strengthListReset);
            });
        }

        window.onload = function() {
            // Function to make messages disappear after 5 seconds
            function setupMessageTimeout() {
                const messages = document.querySelectorAll('.info-message, .temp-message, .error-message, .success-message');
                messages.forEach(msg => {
                    setTimeout(() => {
                        msg.classList.add('fade-out');
                        setTimeout(() => {
                            msg.style.display = 'none';
                        }, 500); // Wait for the fade-out transition
                    }, 5000);
                });
            }

            // Call the function on page load
            setupMessageTimeout();
        };

        function isLoggedIn() {
            return <?php echo isset($_SESSION['user_id']) ? 'true' : 'false'; ?>;
        }

        function togglePasswordVisibility(id) {
            const input = document.getElementById(id);
            const icon = input.nextElementSibling.querySelector('i');
            if (input.type === "password") {
                input.type = "text";
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                input.type = "password";
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        }
    </script>
</body>
</html>