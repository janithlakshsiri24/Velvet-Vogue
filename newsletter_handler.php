<?php
session_start();

$conn = new mysqli("localhost", "root", "", "velvet_vouge_admin_1");

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['subscribe_newsletter'])) {
    $email = trim($_POST['email']);

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['error_message'] = "Please enter a valid email address.";
    } else {
        // Check if email already exists
        // AFTER
        $check_sql = "SELECT 1 FROM newsletter_subscribers WHERE email = ?";
        $stmt_check = $conn->prepare($check_sql);
        $stmt_check->bind_param("s", $email);
        $stmt_check->execute();
        $result_check = $stmt_check->get_result();

        if ($result_check->num_rows > 0) {
            $_SESSION['error_message'] = "This email is already subscribed.";
        } else {
            // Insert new subscriber
            $insert_sql = "INSERT INTO newsletter_subscribers (email) VALUES (?)";
            $stmt_insert = $conn->prepare($insert_sql);
            $stmt_insert->bind_param("s", $email);

            if ($stmt_insert->execute()) {
                $_SESSION['success_message'] = "Thank you for subscribing to our newsletter!";
            } else {
                $_SESSION['error_message'] = "An error occurred. Please try again.";
                error_log("Newsletter subscription failed: " . $stmt_insert->error);
            }
            $stmt_insert->close();
        }
        $stmt_check->close();
    }
    $conn->close();

    // Redirect the user back to the page they came from
    $redirect_url = $_SERVER['HTTP_REFERER'] ?? 'home.php';
    header("Location: {$redirect_url}");
    exit();
}