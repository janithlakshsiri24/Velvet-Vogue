<?php
session_start();

// Database connection
$conn = new mysqli("localhost", "root", "", "velvet_vouge_admin_1");

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$login_error_message = '';

// Handle Admin Login POST request
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['admin-login'])) {
    
    $credential = $conn->real_escape_string(trim($_POST['admin-credential']));
    $password = $_POST['admin-password'];

    $sql = "SELECT id, password_hash FROM admins WHERE email = ? OR username = ?";
    $stmt = $conn->prepare($sql);
    
    if ($stmt) {
        $stmt->bind_param("ss", $credential, $credential);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $admin = $result->fetch_assoc();

            if (password_verify($password, $admin['password_hash'])) {
                
                $update_sql = "UPDATE admins SET last_login = NOW() WHERE id = ?";
                $update_stmt = $conn->prepare($update_sql);
                $update_stmt->bind_param("i", $admin['id']);
                $update_stmt->execute();
                $update_stmt->close();
                
                $_SESSION['admin_id'] = $admin['id'];
                $_SESSION['admin_loggedin'] = true;
                
                header("Location: admin_dashboard.php");
                exit();
            } else {
                $login_error_message = "Invalid credentials. Please try again.";
            }
        } else {
            $login_error_message = "Invalid credentials. Please try again.";
        }
        $stmt->close();
    } else {
        $login_error_message = "An error occurred. Please try again later.";
    }
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Velvet Vogue - Admin Login</title>
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=Roboto:wght@400;500&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&display=swap" rel="stylesheet">
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <link rel="icon" type="image/png" href="uploads/vvlogo.png">

    <style>
        :root {
            --velvet-dark: #5B2588; /* A deep, rich velvet purple */
            --velvet-light: #9C51D2; /* A brighter, more vibrant velvet purple */
            --velvet-accent: #E0BBE4; /* A soft, complementary lavender/pink */
            --velvet-text-dark: #333333;
            --velvet-text-light: #6A6A6A;
            --background-light: #F8F4FA; /* Very light purple-ish background */
            --white: #FFFFFF;
            --error-color: #D32F2F;
            --error-background: #FFEBEE;
            
            --font-display: 'Playfair Display', serif;
            --font-body: 'Montserrat', sans-serif;
            
            --card-radius: 20px;
            --shadow-light: 0 5px 15px rgba(0, 0, 0, 0.08);
            --shadow-medium: 0 10px 30px rgba(0, 0, 0, 0.12);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: var(--font-body);
            background-color: var(--background-light);
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 20px;
            color: var(--velvet-text-dark);
            overflow: hidden; /* To manage the abstract shapes */
            position: relative;
        }

        /* Abstract background shapes */
        .bg-shape-1, .bg-shape-2, .bg-shape-3 {
            position: absolute;
            border-radius: 50%;
            z-index: -1;
            opacity: 0.2;
            filter: blur(100px);
        }
        .bg-shape-1 {
            width: 300px; height: 300px;
            background: linear-gradient(135deg, var(--velvet-light), var(--velvet-accent));
            top: -100px; left: -100px;
        }
        .bg-shape-2 {
            width: 400px; height: 400px;
            background: linear-gradient(45deg, var(--velvet-dark), var(--velvet-light));
            bottom: -150px; right: -150px;
        }
        .bg-shape-3 {
             width: 200px; height: 200px;
             background-color: rgba(255, 255, 255, 0.4);
             border-radius: var(--card-radius); transform: rotate(25deg);
             top: 20%; right: 15%; opacity: 0.5;
        }

        .container {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            width: 100%;
            max-width: 1000px;
            box-shadow: var(--shadow-medium);
            border-radius: var(--card-radius);
            z-index: 10;
        }

        /* Login Card */
        .login-card {
            background-color: var(--white);
            padding: 50px;
            border-radius: var(--card-radius);
            box-shadow: var(--shadow-light);
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: flex-start;
            min-height: 550px;
        }

        .login-header { margin-bottom: 40px; text-align: left; width: 100%; }
        .login-header .logo { width: 60px; height: 60px; object-fit: contain; margin-bottom: 15px; }
        .login-header h1 { font-family: var(--font-display); font-size: 2.8rem; font-weight: 700; color: var(--velvet-dark); margin-bottom: 5px; }
        .login-header p { font-size: 1rem; color: var(--velvet-text-light); }

        .form-group { margin-bottom: 25px; position: relative; width: 100%; }
        .input-icon { position: absolute; left: 20px; top: 50%; transform: translateY(-50%); color: var(--velvet-accent); font-size: 1.1rem; pointer-events: none; }
        .form-group input { width: 100%; padding: 18px 20px 18px 55px; border: 1px solid #E0E0E0; border-radius: 12px; font-size: 1rem; color: var(--velvet-text-dark); transition: all 0.3s ease; background-color: #FDFBFF; }
        .form-group input::placeholder { color: #B0B0B0; }
        .form-group input:focus { outline: none; border-color: var(--velvet-light); box-shadow: 0 0 0 4px rgba(156, 81, 210, 0.1); background-color: var(--white); }

        .login-options { display: flex; justify-content: flex-end; align-items: center; width: 100%; margin-bottom: 30px; font-size: 0.9rem; }
        .forgot-password { color: var(--velvet-light); text-decoration: none; transition: color 0.3s ease; font-weight: 500; }
        .forgot-password:hover { color: var(--velvet-dark); }

        .btn-login { width: 100%; padding: 18px 25px; background: linear-gradient(90deg, var(--velvet-dark) 0%, var(--velvet-light) 100%); color: var(--white); border: none; border-radius: 12px; font-size: 1.1rem; font-weight: 600; cursor: pointer; transition: all 0.3s ease; box-shadow: 0 8px 20px rgba(91, 37, 136, 0.2); display: flex; justify-content: center; align-items: center; }
        .btn-login:hover { transform: translateY(-3px); box-shadow: 0 12px 25px rgba(91, 37, 136, 0.3); }
        .btn-login i { margin-left: 10px; }

        .terms-text { font-size: 0.75rem; color: var(--velvet-text-light); text-align: center; margin-top: 30px; line-height: 1.4; }
        .terms-text a { color: var(--velvet-light); text-decoration: none; font-weight: 500; }
        .terms-text a:hover { text-decoration: underline; }

        /* Information Card */
        .info-card { background: linear-gradient(160deg, var(--velvet-light) 0%, var(--velvet-dark) 100%); padding: 50px; border-radius: var(--card-radius); box-shadow: var(--shadow-light); color: var(--white); display: flex; flex-direction: column; justify-content: space-between; position: relative; overflow: hidden; min-height: 550px; }
        .info-card::before, .info-card::after { content: ''; position: absolute; z-index: 0; background: rgba(255, 255, 255, 0.05); border-radius: 50%; }
        .info-card::before { top: -20%; right: -20%; width: 150px; height: 150px; }
        .info-card::after { bottom: -10%; left: -10%; width: 200px; height: 200px; border-radius: var(--card-radius); transform: rotate(-45deg); }

        .info-card-content { position: relative; z-index: 1; }
        .info-card h3 { font-family: var(--font-display); font-size: 2.5rem; font-weight: 700; margin-bottom: 10px; line-height: 1.2; text-shadow: 1px 1px 3px rgba(0,0,0,0.1); }
        .info-card .tagline { font-size: 1.1rem; font-weight: 400; opacity: 0.9; margin-bottom: 40px; }

        .info-detail { margin-top: 20px; font-size: 1rem; display: flex; align-items: center; opacity: 0.9; }
        .info-detail i { margin-right: 15px; font-size: 1.3rem; }
        .info-detail strong { display: block; font-size: 1.2rem; margin-bottom: 5px; font-weight: 600; }
        .info-detail span { font-size: 0.9rem; opacity: 0.8; }

        .info-footer { margin-top: 50px; position: relative; z-index: 1; text-align: center; }
        
        /***** FIX IS HERE *****/
        .info-footer .logo-bottom { 
            width: 100px; 
            filter: brightness(0) invert(1); /* This CSS makes your logo appear white */
            opacity: 0.8; 
        }
        .info-footer p { font-size: 0.8rem; opacity: 0.7; margin-top: 10px; }

        /* Error Message Styling */
        .error-message { background-color: var(--error-background); color: var(--error-color); border: 1px solid var(--error-color); padding: 12px 15px; margin-bottom: 25px; border-radius: 10px; display: flex; align-items: center; font-weight: 500; font-size: 0.95rem; }
        .error-message i { margin-right: 10px; font-size: 1.1rem; }

        /* Responsive */
        @media (max-width: 992px) {
            .container { grid-template-columns: 1fr; max-width: 500px; }
            .info-card { display: none; }
            .login-card { padding: 40px; min-height: auto; }
            .login-header h1 { font-size: 2.5rem; }
            .bg-shape-1, .bg-shape-2, .bg-shape-3 { opacity: 0.1; }
        }
        @media (max-width: 576px) {
            .login-card { padding: 30px 20px; }
            .login-header h1 { font-size: 2.2rem; }
            .form-group input { padding: 15px 15px 15px 50px; }
            .input-icon { left: 15px; }
        }
    </style>
</head>
<body>
    
    <div class="bg-shape-1"></div>
    <div class="bg-shape-2"></div>
    <div class="bg-shape-3"></div>

    <div class="container">
        <div class="login-card">
            <div class="login-header">
                <img src="uploads/vvlogo.png" alt="Velvet Vogue Logo" class="logo">
                <h1>Log in</h1>
                <p>Welcome back, Administrator.</p>
            </div>

            <?php if (!empty($login_error_message)): ?>
                <div class="error-message">
                    <i class="fas fa-exclamation-triangle"></i>
                    <?php echo htmlspecialchars($login_error_message); ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="admin_login.php" novalidate>
                <div class="form-group">
                    <i class="fas fa-envelope input-icon"></i>
                    <input type="text" name="admin-credential" placeholder="Email or Username" required autocomplete="username">
                </div>
                <div class="form-group">
                    <i class="fas fa-lock input-icon"></i>
                    <input type="password" name="admin-password" placeholder="Password" required autocomplete="current-password">
                </div>
                <div class="login-options">
                    <a href="#" class="forgot-password">Forgot password?</a>
                </div>
                <button type="submit" name="admin-login" class="btn-login">
                    LOGIN <i class="fas fa-arrow-right"></i>
                </button>
            </form>

            <p class="terms-text">
                By logging in, you agree to Velvet Vogue's <a href="#">Terms & Conditions</a> and <a href="#">Privacy Policy</a>.
            </p>
        </div>

        <div class="info-card">
            <div class="info-card-content">
                <h3>Admin Portal</h3>
                <p class="tagline">Manage your fashion empire with elegance and precision.</p>

                <div class="info-detail">
                    <i class="fas fa-chart-line"></i>
                    <div>
                        <strong>Real-time Analytics</strong>
                        <span>Monitor sales, inventory, and customer trends.</span>
                    </div>
                </div>

                <div class="info-detail">
                    <i class="fas fa-box-open"></i>
                    <div>
                        <strong>Product Management</strong>
                        <span>Effortlessly update new collections and stock.</span>
                    </div>
                </div>

                <div class="info-detail">
                    <i class="fas fa-users-cog"></i>
                    <div>
                        <strong>User Control</strong>
                        <span>Oversee customer accounts and admin roles.</span>
                    </div>
                </div>
            </div>
            <div class="info-footer">
                <img src="uploads/vvlogo.png" alt="Velvet Vogue Logo" class="logo-bottom">
                <p>&copy; <?php echo date("Y"); ?> Velvet Vogue. All rights reserved.</p>
            </div>
        </div>
    </div>
</body>
</html>