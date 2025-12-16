<?php
session_start();
$conn = new mysqli("localhost", "root", "", "velvet_vouge_admin_1");

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$message = '';
$email = $_GET['email'] ?? '';
$token = $_GET['token'] ?? '';
$is_valid_token = false;

// --- STEP 1: Handle Password Reset Form Submission (after user clicks email link) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_password_submit'])) {
    $email = $_POST['email'];
    $token = $_POST['token'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    // Validate the token and check for expiration (e.g., within 1 hour)
    $stmt = $conn->prepare("SELECT id FROM password_resets WHERE email = ? AND token = ? AND created_at >= NOW() - INTERVAL 1 HOUR");
    $stmt->bind_param("ss", $email, $token);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        if ($new_password !== $confirm_password || strlen($new_password) < 8) {
            $message = "<div class='error-message'>Passwords do not match or are too short (min 8 characters).</div>";
        } else {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt_update = $conn->prepare("UPDATE users SET password_hash = ? WHERE email = ?");
            $stmt_update->bind_param("ss", $hashed_password, $email);

            if ($stmt_update->execute()) {
                // Delete the used token
                $stmt_delete = $conn->prepare("DELETE FROM password_resets WHERE email = ?");
                $stmt_delete->bind_param("s", $email);
                $stmt_delete->execute();
                
                $message = "<div class='success-message'>Password successfully changed! You can now log in.</div>";
                header("Location: Account.php?message=" . urlencode("Password successfully changed!"));
                exit();
            } else {
                $message = "<div class='error-message'>Failed to update password. Please try again.</div>";
            }
        }
    } else {
        $message = "<div class='error-message'>Invalid or expired password reset link.</div>";
    }
}

// --- STEP 2: Handle Email Submission (to send the link) ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['forgot_password'])) {
    $email_input = $conn->real_escape_string(trim($_POST['email']));
    
    if (empty($email_input) || !filter_var($email_input, FILTER_VALIDATE_EMAIL)) {
        $message = '<div class="error-message">Please enter a valid email address.</div>';
    } else {
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->bind_param("s", $email_input);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $token = bin2hex(random_bytes(32));
            $expires_at = date('Y-m-d H:i:s', strtotime('+1 hour'));
            $stmt_insert = $conn->prepare("INSERT INTO password_resets (email, token, expires_at) VALUES (?, ?, ?)");
            $stmt_insert->bind_param("sss", $email_input, $token, $expires_at);
            $stmt_insert->execute();

            // In a real application, you'd send an email here with a link like:
            // "http://yourwebsite.com/forgot-password.php?token=" . $token . "&email=" . urlencode($email_input)
            
            // For now, we'll simulate it and redirect with a message.
            $message = "<div class='success-message'>A password reset link has been sent to your email.</div><script>setTimeout(function(){ window.location.href='Account.php'; }, 5000);</script>";
        } else {
            $message = '<div class="success-message">If an account with that email exists, a password reset link has been sent. Please check your inbox.</div>';
        }
    }
}

// --- STEP 3: Display the correct form based on URL parameters ---
if (!empty($token) && !empty($email)) {
    $stmt = $conn->prepare("SELECT id FROM password_resets WHERE email = ? AND token = ? AND created_at >= NOW() - INTERVAL 1 HOUR");
    $stmt->bind_param("ss", $email, $token);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows === 1) {
        $is_valid_token = true;
    } else {
        $message = "<div class='error-message'>Invalid or expired password reset link.</div>";
    }
}

// --- Final HTML Output ---
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>VELVET VOGUE - Forgot Password</title>
    <style>
        /* Your existing CSS styles go here */
        .error-message { color: var(--error-color); margin-bottom: 15px; text-align: center; font-weight: 500; border: 1px solid var(--error-color); padding: 10px; border-radius: 5px; background-color: rgba(217, 4, 41, 0.05); }
        .success-message { color: var(--success-color); margin-bottom: 15px; text-align: center; font-weight: 500; border: 1px solid var(--success-color); padding: 10px; border-radius: 5px; background-color: rgba(40, 167, 69, 0.05); }
    </style>
</head>
<body>
    <div class="container">
        <h1>Forgot Password</h1>
        <?php if (!empty($message)): ?>
            <?= $message ?>
        <?php endif; ?>

        <?php if ($is_valid_token): ?>
            <form method="post" action="forgot-password.php">
                <input type="hidden" name="email" value="<?= htmlspecialchars($email); ?>">
                <input type="hidden" name="token" value="<?= htmlspecialchars($token); ?>">
                <input type="password" name="new_password" placeholder="New Password" required>
                <input type="password" name="confirm_password" placeholder="Confirm Password" required>
                <button type="submit" name="reset_password_submit">Reset Password</button>
            </form>
        <?php else: ?>
            <p>Enter your email to receive a password reset link.</p>
            <form method="post" action="forgot-password.php">
                <input type="email" name="email" placeholder="Email Address" required>
                <button type="submit" name="forgot_password">Send Reset Link</button>
            </form>
        <?php endif; ?>
    </div>
</body>
</html>
<?php $conn->close(); ?>