<?php
session_start();

// Redirect if user is not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: Account.php");
    exit();
}

$conn = new mysqli("localhost", "root", "", "velvet_vouge_admin_1");

if ($conn->connect_error) {
    // Log the connection error, but don't display it to the user
    error_log("Connection failed: " . $conn->connect_error);
    die("An error occurred. Please try again later.");
}

// Handle logout action
if (isset($_GET['action']) && $_GET['action'] == 'logout') {
    $_SESSION = array();
    session_destroy();
    // Set the status message before redirecting
    $_SESSION['status_message'] = "You have been successfully logged out.";
    header("Location: home.php");
    exit();
}

$is_logged_in = isset($_SESSION['user_id']);
$cart_count = isset($_SESSION['cart']) ? count($_SESSION['cart']) : 0;
$user_id = $_SESSION['user_id'];
$is_admin = isset($_SESSION['is_admin']) && $_SESSION['is_admin'] == 1;

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $phone_number = trim($_POST['phone_number']);
    $town_city = trim($_POST['town_city']);
    $shipping_address = trim($_POST['shipping_address']);
    $zip_code = trim($_POST['zip_code']);

    // Server-side validation for email and phone number
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['error_message'] = "Invalid email format.";
        header("Location: profile.php");
        exit();
    }
    // Added a check for empty phone number to make it optional
    if (!empty($phone_number) && !preg_match('/^\+947\d{8}$/', $phone_number)) {
        $_SESSION['error_message'] = "Phone number must start with +947 and have 8 digits.";
        header("Location: profile.php");
        exit();
    }

    $update_sql = "UPDATE users SET full_name = ?, email = ?, phone_number = ?, town_city = ?, shipping_address = ?, zip_code = ? WHERE id = ?";
    $stmt_update = $conn->prepare($update_sql);
    if ($stmt_update) {
        $stmt_update->bind_param("ssssssi", $full_name, $email, $phone_number, $town_city, $shipping_address, $zip_code, $user_id);
        if ($stmt_update->execute()) {
            $_SESSION['success_message'] = "Profile updated successfully! ✅";
        } else {
            error_log("Error updating profile: " . $stmt_update->error);
            $_SESSION['error_message'] = "Error updating profile. Please try again.";
        }
        $stmt_update->close();
    } else {
        error_log("Error preparing update statement: " . $conn->error);
        $_SESSION['error_message'] = "An unexpected error occurred. Please try again.";
    }
    header("Location: profile.php");
    exit();
}

// Fetch user details
$user_details = null;
$user_sql = "SELECT id, full_name, email, phone_number, town_city, shipping_address, zip_code FROM users WHERE id = ?";
$stmt_user = $conn->prepare($user_sql);
if ($stmt_user) {
    $stmt_user->bind_param("i", $user_id);
    $stmt_user->execute();
    $user_result = $stmt_user->get_result();
    $user_details = $user_result->fetch_assoc();
    $stmt_user->close();
} else {
    error_log("SQL Error fetching user details: " . $conn->error);
}

// Fetch user's orders
$user_orders = [];
$orders_sql = "SELECT o.order_id, o.total_amount, o.order_status, o.created_at,
                     pd.payment_method, pd.payment_status
              FROM orders o
              LEFT JOIN payment_details pd ON o.payment_id = pd.payment_id
              WHERE o.user_id = ? ORDER BY o.created_at DESC";
$stmt_orders = $conn->prepare($orders_sql);
if ($stmt_orders) {
    $stmt_orders->bind_param("i", $user_id);
    $stmt_orders->execute();
    $user_orders = $stmt_orders->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt_orders->close();
} else {
    error_log("SQL Error fetching user orders: " . $conn->error);
}

// Fetch user's wishlist items
$user_wishlist = [];
if (isset($_SESSION['user_id'])) {
    $wishlist_sql = "SELECT p.product_id, p.name, p.image_path, p.price, p.discount_percentage FROM wishlist w JOIN products p ON w.product_id = p.product_id WHERE w.user_id = ?";
    $stmt_wishlist = $conn->prepare($wishlist_sql);
    $stmt_wishlist->bind_param("i", $_SESSION['user_id']);
    $stmt_wishlist->execute();
    $wishlist_result = $stmt_wishlist->get_result();
    while ($row = $wishlist_result->fetch_assoc()) {
        $user_wishlist[] = $row;
    }
    $stmt_wishlist->close();
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>VELVET VOGUE - My Profile</title>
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
            --success-color: #28a745;
            --error-color: #d90429;
            --font-serif: 'Playfair Display', serif;
            --font-sans: 'Roboto', sans-serif;
            --warning-color: #ffc107;
            --info-color: #17a2b8;
            --danger-color: #dc3545;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: var(--font-sans);
            background-color: var(--light-color);
            color: var(--secondary-color);
            line-height: 1.6;
        }
        .container {
            width: 90%;
            max-width: 1200px;
            margin: 0 auto;
        }
        h1, h2, h3 {
            font-family: var(--font-serif);
            color: var(--dark-color);
        }
        header {
            background-color: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            position: sticky;
            top: 0;
            z-index: 1000;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        .header-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            height: 70px;
        }
        .logo-text {
            font-family: var(--font-serif);
            font-size: 24px;
            font-weight: 700;
            color: var(--dark-color);
            text-transform: uppercase;
            letter-spacing: 1.5px;
            text-decoration: none;
        }
        .nav-links-icons-container {
            display: flex;
            align-items: center;
            gap: 30px;
        }
        nav ul {
            display: flex;
            list-style: none;
            align-items: center;
            gap: 30px;
        }
        nav ul li a {
            text-decoration: none;
            color: var(--secondary-color);
            font-weight: 500;
            font-size: 16px;
            transition: color 0.3s ease;
            position: relative;
            padding-bottom: 5px;
        }
        nav ul li a:after {
            content: '';
            position: absolute;
            width: 0;
            height: 2px;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            background-color: var(--primary-color);
            transition: width 0.3s ease;
        }
        nav ul li a:hover:after, nav ul li a.active:after {
            width: 100%;
        }
        nav ul li a:hover, nav ul li a.active {
            color: var(--dark-color);
        }
        .nav-icons-container {
            display: flex;
            align-items: center;
            gap: 20px;
        }
        .nav-icon {
            font-size: 20px;
            position: relative;
        }
        .nav-icon:after {
            display: none;
        }
        .icon-badge {
            position: absolute;
            top: -5px;
            right: -10px;
            background-color: var(--primary-color);
            color: white;
            border-radius: 50%;
            width: 18px;
            height: 18px;
            font-size: 11px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 500;
        }
        .logout-btn {
            color: #dc3545 !important;
            font-size: 1.2rem;
            transition: color 0.3s ease;
        }
        .logout-btn:hover {
            color: var(--primary-color) !important;
        }

        /* Page Header */
        .page-header {
            background: linear-gradient(rgba(0, 0, 0, 0.5), rgba(0, 0, 0, 0.5)), url('https://images.unsplash.com/photo-1555529712-9c32305541e2?q=80&w=2070&auto=format&fit=crop') no-repeat center center/cover;
            height: 30vh;
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
            color: var(--white-color);
            margin-bottom: 40px;
        }
        .page-header h1 {
            font-size: 3.5rem;
            color: var(--white-color);
            margin-bottom: 10px;
            text-shadow: 2px 2px 10px rgba(0,0,0,0.5);
        }
        .breadcrumb {
            display: flex;
            justify-content: center;
            list-style: none;
            padding: 0;
            margin: 0;
        }
        .breadcrumb li {
            display: flex;
            align-items: center;
            font-size: 0.95rem;
        }
        .breadcrumb li a {
            color: #eee;
            text-decoration: none;
            transition: color 0.3s ease;
        }
        .breadcrumb li a:hover {
            color: var(--primary-color);
        }
        .breadcrumb li:not(:last-child)::after {
            content: '/';
            margin: 0 10px;
            color: #ccc;
        }
        .breadcrumb li span {
            color: var(--primary-color);
            font-weight: 500;
        }

        /* Profile Specific Styles */
        .profile-section {
            padding: 60px 0;
        }
        .profile-grid {
            display: grid;
            grid-template-columns: 1fr 2fr;
            gap: 40px;
            align-items: flex-start;
        }
        .profile-card {
            background-color: var(--white-color);
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
        }
        .profile-sidebar h2, .profile-content h2 {
            font-size: 1.8rem;
            margin-bottom: 25px;
            border-bottom: 1px solid #ddd;
            padding-bottom: 15px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .profile-info-list {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        .profile-info-list li {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 15px;
            font-size: 1.1rem;
        }
        .profile-info-list li .icon {
            color: var(--primary-color);
            font-size: 1.2em;
        }
        .edit-profile-btn {
            background-color: var(--primary-color);
            color: var(--white-color);
            border: none;
            padding: 8px 15px;
            border-radius: 5px;
            font-size: 0.9rem;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .edit-profile-btn:hover {
            background-color: #6a1aab;
        }
        .profile-form .form-group {
            margin-bottom: 15px;
            display: flex;
            align-items: center;
        }
        .profile-form label {
            width: 150px;
            min-width: 150px;
            font-weight: 500;
            color: var(--dark-color);
        }
        .profile-form .form-control {
            flex-grow: 1;
            padding: 10px 12px;
            border: 1px solid #ccc;
            border-radius: 6px;
            font-size: 1rem;
        }
        .profile-form .form-control:focus {
             border-color: var(--primary-color);
             box-shadow: 0 0 0 3px rgba(138, 43, 226, 0.2);
             outline: none;
        }
        .profile-form .btn-primary {
            background-color: var(--primary-color);
            color: white;
            border: 2px solid var(--primary-color);
            padding: 10px 20px;
            border-radius: 50px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-right: 10px;
        }
        .profile-form .btn-primary:hover {
            background-color: transparent;
            color: var(--primary-color);
        }
        .profile-form .btn-danger {
            background-color: var(--danger-color);
            color: white;
            border: 2px solid var(--danger-color);
            padding: 10px 20px;
            border-radius: 50px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        .profile-form .btn-danger:hover {
            background-color: transparent;
            color: var(--danger-color);
        }

        /* Tabs for profile sections */
        .profile-tabs {
            display: flex;
            border-bottom: 2px solid #ddd;
            margin-bottom: 30px;
        }
        .profile-tab {
            padding: 15px 25px;
            cursor: pointer;
            font-size: 1.1rem;
            font-weight: 500;
            color: #777;
            position: relative;
            transition: color 0.3s ease;
        }
        .profile-tab:hover {
            color: var(--dark-color);
        }
        .profile-tab.active {
            color: var(--primary-color);
            font-weight: 700;
        }
        .profile-tab.active::after {
            content: '';
            position: absolute;
            bottom: -2px;
            left: 0;
            width: 100%;
            height: 2px;
            background-color: var(--primary-color);
        }
        .tab-content {
            display: none;
        }
        .tab-content.active {
            display: block;
        }


        /* Order History Table */
        .order-list table {
            width: 100%;
            border-collapse: collapse;
        }
        .order-list th, .order-list td {
            padding: 15px;
            border-bottom: 1px solid #eee;
            text-align: left;
        }
        .order-list th {
            background-color: #e0e0e0;
            font-weight: 500;
            color: var(--dark-color);
        }
        .status-badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.85em;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: var(--white-color);
        }
        .status-pending { background-color: var(--warning-color); color: #333; }
        .status-processing { background-color: #5bc0de; }
        .status-shipped { background-color: #0d6efd; }
        .status-delivered, .status-completed { background-color: var(--success-color); }
        .status-cancelled, .status-failed { background-color: var(--danger-color); }
        .status-pending_payment { background-color: var(--warning-color); color: #333; }

        .btn-track-order {
            background: none;
            border: 1px solid var(--primary-color);
            color: var(--primary-color);
            padding: 8px 15px;
            border-radius: 50px;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s ease;
            display: inline-block;
            text-align: center;
            min-width: 120px;
            box-sizing: border-box;
        }
        .btn-track-order:hover {
            background-color: var(--primary-color);
            color: white;
        }

        /* Empty state for orders */
        .empty-orders, .empty-wishlist {
            text-align: center;
            padding: 60px 0;
        }
        .empty-orders i, .empty-wishlist i {
            font-size: 4rem;
            color: #ccc;
            margin-bottom: 20px;
        }
        .empty-orders h3, .empty-wishlist h3 {
            font-size: 1.5rem;
            color: #777;
            margin-bottom: 15px;
        }
        .empty-orders .btn, .empty-wishlist .btn {
            background-color: var(--primary-color);
            color: white;
            border: none;
            padding: 12px 25px;
            border-radius: 50px;
            font-weight: 500;
            text-decoration: none;
            transition: all 0.3s ease;
        }
        .empty-orders .btn:hover, .empty-wishlist .btn:hover {
            background-color: #6a1aab;
        }
        
        .products-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
        }
        
        /* Wishlist-specific styles */
        .wishlist-item-card {
            background-color: var(--white-color);
            border-radius: 8px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.07);
            overflow: hidden;
            display: flex;
            flex-direction: column;
            position: relative;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .wishlist-item-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
        }

        .wishlist-item-card .product-image-container {
            position: relative;
            aspect-ratio: 3 / 4;
            overflow: hidden;
        }

        .wishlist-item-card .product-img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .wishlist-item-card .product-info {
            padding: 15px;
            text-align: left;
            flex-grow: 1;
            display: flex;
            flex-direction: column;
        }
        
        .wishlist-item-card .product-title {
            font-size: 1.1rem;
            font-weight: 700;
            margin: 0 0 5px;
        }
        
        .wishlist-item-card .price-container {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 10px;
        }

        .wishlist-item-card .price-container .original-price {
            color: #999;
            text-decoration: line-through;
        }

        .wishlist-item-card .price-container .offer-price, 
        .wishlist-item-card .price-container .regular-price {
            font-weight: 700;
            color: var(--primary-color);
        }

        .wishlist-item-card .actions {
            position: absolute;
            top: 10px;
            right: 10px;
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .wishlist-item-card:hover .actions {
            opacity: 1;
        }
        
        .wishlist-item-card .remove-btn {
            background-color: rgba(255, 255, 255, 0.8);
            border: none;
            width: 35px;
            height: 35px;
            border-radius: 50%;
            font-size: 1rem;
            color: var(--danger-color);
            cursor: pointer;
            backdrop-filter: blur(5px);
            -webkit-backdrop-filter: blur(5px);
            transition: all 0.3s ease;
        }

        .wishlist-item-card .remove-btn:hover {
            background-color: var(--danger-color);
            color: white;
        }
        
        .wishlist-item-card .add-to-cart-btn {
            display: inline-block;
            width: 100%;
            padding: 10px;
            margin-top: auto;
            background-color: var(--primary-color);
            color: white;
            text-align: center;
            text-decoration: none;
            border-radius: 5px;
            font-weight: 500;
            transition: background-color 0.3s ease;
        }
        
        .wishlist-item-card .add-to-cart-btn:hover {
            background-color: #6a1aab;
        }

        /* Footer styles */
        footer {
            background-color: var(--dark-color);
            color: #a0a0a0;
            padding: 80px 0 30px;
        }
        .footer-container {
            display: grid;
            grid-template-columns: 2fr 1fr 1fr;
            gap: 50px;
            margin-bottom: 50px;
        }
        .footer-about .logo-text {
            color: var(--white-color);
            margin-bottom: 20px;
        }
        .footer-about p {
            margin-bottom: 20px;
            line-height: 1.7;
        }
        .footer-social-links a {
            color: #a0a0a0;
            font-size: 20px;
            text-decoration: none;
            margin-right: 20px;
            transition: color 0.3s ease;
        }
        .footer-social-links a:hover {
            color: var(--primary-color);
        }
        .footer-title {
            font-size: 1.2rem;
            font-weight: 700;
            margin-bottom: 20px;
            color: var(--white-color);
        }
        .footer-links {
            list-style: none;
            padding: 0;
        }
        .footer-links li {
            margin-bottom: 12px;
        }
        .footer-links a {
            color: #a0a0a0;
            text-decoration: none;
            transition: color 0.3s ease;
        }
        .footer-links a:hover {
            color: var(--primary-color);
        }
        .footer-bottom {
            text-align: center;
            padding-top: 30px;
            border-top: 1px solid #333;
            font-size: 14px;
        }

        /* Media Queries for Responsive Design */
        @media (max-width: 992px) {
            .profile-grid {
                grid-template-columns: 1fr;
            }
        }
        @media (max-width: 768px) {
            .header-container {
                flex-direction: column;
                height: auto;
                padding: 15px 0;
            }
            nav ul {
                margin-top: 15px;
                flex-wrap: wrap;
                justify-content: center;
                gap: 15px 20px;
            }
            .page-header h1 {
                font-size: 2.5rem;
            }
            .profile-card {
                padding: 20px;
            }
            .profile-sidebar h2, .profile-content h2 {
                font-size: 1.5rem;
            }
            .profile-form label {
                width: 100%;
                margin-bottom: 5px;
            }
            .profile-form .form-group {
                flex-direction: column;
                align-items: flex-start;
            }
            .order-list table, .order-list thead {
                display: block;
            }
            .order-list thead tr {
                position: absolute;
                top: -9999px;
                left: -9999px;
            }
            .order-list tr {
                display: flex;
                flex-direction: column;
                margin-bottom: 20px;
                border: 1px solid #eee;
                border-radius: 8px;
                padding: 15px;
            }
            .order-list td {
                border-bottom: none;
                text-align: right;
                position: relative;
                padding-left: 50%;
            }
            .order-list td::before {
                content: attr(data-label);
                position: absolute;
                left: 15px;
                width: 45%;
                padding-right: 10px;
                white-space: nowrap;
                font-weight: 500;
                text-align: left;
            }
        }

        /* Added Modal Styles for smoother transitions */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            overflow: auto;
            background-color: rgba(0, 0, 0, 0.4);
            align-items: center;
            justify-content: center;
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .modal.show {
            opacity: 1;
        }

        .modal-content {
            background-color: #fff;
            padding: 30px;
            border-radius: 10px;
            text-align: center;
            max-width: 400px;
            width: 90%;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.2);
            transform: translateY(-20px);
            transition: transform 0.3s ease;
        }

        .modal.show .modal-content {
            transform: translateY(0);
        }

        .modal-content i {
            font-size: 3rem;
            color: var(--danger-color);
            margin-bottom: 15px;
        }

        .modal-content h3 {
            font-size: 1.5rem;
            margin-bottom: 10px;
        }

        .modal-content p {
            margin-bottom: 20px;
            color: var(--secondary-color);
        }

        .modal-buttons {
            display: flex;
            justify-content: center;
            gap: 15px;
        }

        .modal-buttons .btn {
            padding: 10px 20px;
            border-radius: 50px;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .modal-buttons .btn-remove {
            background-color: var(--danger-color);
            color: var(--white-color);
            border: 2px solid var(--danger-color);
        }

        .modal-buttons .btn-remove:hover {
            background-color: transparent;
            color: var(--danger-color);
        }

        .modal-buttons .btn-cancel {
            background-color: transparent;
            color: var(--secondary-color);
            border: 2px solid #ccc;
        }

        .modal-buttons .btn-cancel:hover {
            background-color: #f0f0f0;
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
                        <a href="home.php?action=logout" class="nav-icon logout-btn" aria-label="Logout"><i class="fas fa-sign-out-alt"></i></a>
                    <?php else: ?>
                        <a href="Account.php" class="nav-icon" aria-label="Account"><i class="fas fa-user"></i></a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </header>

    <section class="page-header">
        <div class="container">
            <h1>My Profile</h1>
            <ul class="breadcrumb">
                <li><a href="home.php">Home</a></li>
                <li><span>My Profile</span></li>
            </ul>
        </div>
    </section>

    <main class="profile-section container">
        <div class="profile-grid">
            <div class="profile-sidebar profile-card" id="profile-details">
                <div class="profile-tabs">
                    <span class="profile-tab active" onclick="showTab('account-details-tab')">Account Details</span>
                    <span class="profile-tab" onclick="showTab('wishlist-tab')">Wishlist</span>
                </div>
                
                <div id="account-details-tab" class="tab-content active">
                    <h2>Account Details <button class="edit-profile-btn" onclick="toggleEditMode(true)">Edit Profile</button></h2>
                    <?php if (isset($user_details)): ?>
                        <div id="read-only-view">
                            <ul class="profile-info-list">
                                <li><i class="fas fa-user-circle icon"></i> <strong>Full Name:</strong> <span><?= htmlspecialchars($user_details['full_name']) ?></span></li>
                                <li><i class="fas fa-envelope icon"></i> <strong>Email:</strong> <span><?= htmlspecialchars($user_details['email']) ?></span></li>
                                <li><i class="fas fa-phone-alt icon"></i> <strong>Phone:</strong> <span><?= htmlspecialchars($user_details['phone_number'] ?? 'Not set') ?></span></li>
                                <li><i class="fas fa-city icon"></i> <strong>Town/City:</strong> <span><?= htmlspecialchars($user_details['town_city'] ?? 'Not set') ?></span></li>
                                <li><i class="fas fa-map-marked-alt icon"></i> <strong>Shipping Address:</strong> <span><?= htmlspecialchars($user_details['shipping_address'] ?? 'Not set') ?></span></li>
                                <li><i class="fas fa-mail-bulk icon"></i> <strong>Zip Code:</strong> <span><?= htmlspecialchars($user_details['zip_code'] ?? 'Not set') ?></span></li>
                            </ul>
                        </div>
                        <form method="POST" action="profile.php" class="profile-form" id="edit-form" style="display:none;">
                            <?php if (isset($_SESSION['success_message'])): ?>
                                <div id="profile-success-alert" class="status-badge" style="background-color: var(--success-color); margin-bottom: 15px;"><?= htmlspecialchars($_SESSION['success_message']); ?></div>
                                <?php unset($_SESSION['success_message']); ?>
                            <?php endif; ?>
                            <?php if (isset($_SESSION['error_message'])): ?>
                                <div id="profile-error-alert" class="status-badge" style="background-color: var(--danger-color); margin-bottom: 15px;"><?= htmlspecialchars($_SESSION['error_message']); ?></div>
                                <?php unset($_SESSION['error_message']); ?>
                            <?php endif; ?>

                            <div class="form-group">
                                <label for="full_name_edit">Full Name:</label>
                                <input type="text" id="full_name_edit" name="full_name" class="form-control" value="<?= htmlspecialchars($user_details['full_name']) ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="email_edit">Email:</label>
                                <input type="email" id="email_edit" name="email" class="form-control" value="<?= htmlspecialchars($user_details['email']) ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="phone_number_edit">Phone Number:</label>
                                <input type="tel" id="phone_number_edit" name="phone_number" class="form-control" value="<?= htmlspecialchars($user_details['phone_number'] ?? '') ?>" pattern="^\+947\d{8}$" title="Phone number must start with +947 and have 8 digits.">
                            </div>
                            <div class="form-group">
                                <label for="town_city_edit">Town/City:</label>
                                <input type="text" id="town_city_edit" name="town_city" class="form-control" value="<?= htmlspecialchars($user_details['town_city'] ?? '') ?>">
                            </div>
                            <div class="form-group">
                                <label for="shipping_address_edit">Shipping Address:</label>
                                <input type="text" id="shipping_address_edit" name="shipping_address" class="form-control" value="<?= htmlspecialchars($user_details['shipping_address'] ?? '') ?>">
                            </div>
                            <div class="form-group">
                                <label for="zip_code_edit">Zip Code:</label>
                                <input type="text" id="zip_code_edit" name="zip_code" class="form-control" value="<?= htmlspecialchars($user_details['zip_code'] ?? '') ?>">
                            </div>
                            <div style="display: flex; justify-content: flex-start; gap: 10px; margin-top: 20px;">
                                <button type="submit" name="update_profile" class="btn-primary">Save Changes</button>
                                <button type="button" class="btn-danger" onclick="toggleEditMode(false)">Cancel</button>
                            </div>
                        </form>
                    <?php else: ?>
                        <p>User details not found.</p>
                    <?php endif; ?>
                </div>

                <div id="wishlist-tab" class="tab-content">
                    <h2>My Wishlist</h2>
                    <?php if (!empty($user_wishlist)): ?>
                        <div class="products-grid">
                            <?php foreach ($user_wishlist as $product): ?>
                                <div class="wishlist-item-card" data-product-id="<?= $product['product_id'] ?>">
                                    <div class="product-image-container">
                                        <img src="<?= htmlspecialchars($product['image_path']) ?>" alt="<?= htmlspecialchars($product['name']) ?>" class="product-img">
                                        <div class="actions">
                                            <button class="remove-btn">
                                                <i class="fas fa-trash-alt"></i>
                                            </button>
                                        </div>
                                    </div>
                                    <div class="product-info">
                                        <h3 class="product-title"><?= htmlspecialchars($product['name']) ?></h3>
                                        <div class="price-container">
                                            <?php if ($product['discount_percentage'] > 0): ?>
                                                <span class="original-price">Rs. <?php echo number_format($product['price'] / (1 - $product['discount_percentage'] / 100), 2); ?></span>
                                                <span class="offer-price">Rs. <?php echo number_format($product['price'], 2); ?></span>
                                            <?php else: ?>
                                                <span class="regular-price">Rs. <?php echo number_format($product['price'], 2); ?></span>
                                            <?php endif; ?>
                                        </div>
                                        <a href="view-product.php?id=<?= $product['product_id'] ?>" class="add-to-cart-btn">View Product</a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="empty-wishlist">
                            <i class="far fa-heart"></i>
                            <h3>Your wishlist is empty.</h3>
                            <p>Save your favorite items here to find them later.</p><br>
                            <a href="shop.php" class="btn">Start Shopping</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="profile-content profile-card">
                <h2>My Orders</h2>
                <?php if (!empty($user_orders)): ?>
                    <div class="order-list">
                        <table>
                            <thead>
                                <tr>
                                    <th>Order ID</th>
                                    <th>Date</th>
                                    <th>Amount</th>
                                    <th>Status</th>
                                    <th>Payment</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($user_orders as $order): ?>
                                    <tr>
                                        <td data-label="Order ID">#<?= htmlspecialchars($order['order_id']) ?></td>
                                        <td data-label="Date"><?= htmlspecialchars(date('Y-m-d', strtotime($order['created_at']))) ?></td>
                                        <td data-label="Amount">Rs. <?= number_format($order['total_amount'], 2) ?></td>
                                        <td data-label="Status">
                                            <?php
                                                $status = strtolower($order['order_status']);
                                                $status_class = '';
                                                $status_icon = '';
                                                switch ($status) {
                                                    case 'pending': $status_class = 'status-pending'; $status_icon = '<i class="fas fa-clock"></i>'; break;
                                                    case 'processing': $status_class = 'status-processing'; $status_icon = '<i class="fas fa-sync-alt"></i>'; break;
                                                    case 'shipped': $status_class = 'status-shipped'; $status_icon = '<i class="fas fa-shipping-fast"></i>'; break;
                                                    case 'delivered': $status_class = 'status-delivered'; $status_icon = '<i class="fas fa-check-circle"></i>'; break;
                                                    case 'completed': $status_class = 'status-completed'; $status_icon = '<i class="fas fa-check-circle"></i>'; break;
                                                    case 'cancelled': $status_class = 'status-cancelled'; $status_icon = '<i class="fas fa-times-circle"></i>'; break;
                                                    case 'payment failed': $status_class = 'status-failed'; $status_icon = '<i class="fas fa-exclamation-triangle"></i>'; break;
                                                    default: $status_class = 'status-info'; $status_icon = '<i class="fas fa-info-circle"></i>'; break;
                                                }
                                            ?>
                                            <span class="status-badge <?= $status_class ?>"><?= $status_icon ?> <?= ucfirst(htmlspecialchars($order['order_status'])) ?></span>
                                        </td>
                                        <td data-label="Payment">
                                            <?php
                                                $payment_status = strtolower($order['payment_status']);
                                                $payment_class = '';
                                                $payment_icon = '';
                                                switch ($payment_status) {
                                                    case 'completed': $payment_class = 'status-completed'; $payment_icon = '<i class="fas fa-check-circle"></i>'; break;
                                                    case 'pending': $payment_class = 'status-pending_payment'; $payment_icon = '<i class="fas fa-hourglass-half"></i>'; break;
                                                    case 'failed': $payment_class = 'status-failed'; $payment_icon = '<i class="fas fa-times-circle"></i>'; break;
                                                    default: $payment_class = 'status-info'; $payment_icon = '<i class="fas fa-info-circle"></i>'; break;
                                                }
                                            ?>
                                            <span class="status-badge <?= $payment_class ?>"><?= $payment_icon ?> <?= ucfirst(htmlspecialchars($order['payment_status'])) ?></span>
                                        </td>
                                        <td data-label="Action">
                                            <a href="order_tracking.php?order_id=<?= $order['order_id'] ?>" class="btn-track-order">Track Order</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="empty-orders">
                        <i class="fas fa-box-open"></i>
                        <h3>You haven't placed any orders yet.</h3>
                        <p>Your fashion journey awaits! Discover our latest collections and find your perfect style.</p><br>
                        <a href="shop.php" class="btn" style="text-decoration:none;">Start Shopping</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <footer>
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
    
    <div id="remove-wishlist-modal" class="modal">
        <div class="modal-content">
            <i class="fas fa-trash-alt"></i>
            <h3>Remove from Wishlist?</h3>
            <p>Are you sure you want to remove this item from your wishlist?</p>
            <div class="modal-buttons">
                <button class="btn btn-remove" id="confirm-remove-btn">Remove</button>
                <button class="btn btn-cancel" onclick="cancelRemoval()">Cancel</button>
            </div>
        </div>
    </div>
    
    <script>
        function showTab(tabId) {
            document.querySelectorAll('.profile-tab').forEach(tab => tab.classList.remove('active'));
            document.querySelectorAll('.tab-content').forEach(content => content.classList.remove('active'));
            document.querySelector(`[onclick="showTab('${tabId}')"]`).classList.add('active');
            document.getElementById(tabId).classList.add('active');
        }

        function toggleEditMode(isEdit) {
            const readOnlyView = document.getElementById('read-only-view');
            const editForm = document.getElementById('edit-form');
            const editButton = document.querySelector('.edit-profile-btn');

            if (isEdit) {
                readOnlyView.style.display = 'none';
                editForm.style.display = 'block';
                editButton.style.display = 'none';
            } else {
                readOnlyView.style.display = 'block';
                editForm.style.display = 'none';
                editButton.style.display = 'inline-block';
            }
        }

        document.querySelectorAll('.remove-btn').forEach(button => {
            button.addEventListener('click', function(event) {
                event.preventDefault();

                const productId = this.closest('.wishlist-item-card').dataset.productId;
                const modal = document.getElementById('remove-wishlist-modal');
                const confirmBtn = document.getElementById('confirm-remove-btn');

                confirmBtn.dataset.productId = productId;
                
                modal.style.display = 'flex';
                setTimeout(() => modal.classList.add('show'), 10);
            });
        });

        function confirmRemoval() {
            const confirmBtn = document.getElementById('confirm-remove-btn');
            const productId = confirmBtn.dataset.productId;
            
            if (!productId) {
                console.error("Error: Product ID not found for removal.");
                cancelRemoval();
                return;
            }

            const url = 'wishlist_handler.php';
            const formData = new FormData();
            formData.append('action', 'remove');
            formData.append('product_id', productId);

            fetch(url, {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const productCard = document.querySelector(`.wishlist-item-card[data-product-id="${productId}"]`);
                    if (productCard) {
                        productCard.style.opacity = '0';
                        setTimeout(() => productCard.remove(), 300);
                    }
                    
                    cancelRemoval();
                    
                    setTimeout(() => {
                        const wishlistContainer = document.querySelector('#wishlist-tab .products-grid');
                        if (!wishlistContainer || wishlistContainer.children.length === 0) {
                             document.getElementById('wishlist-tab').innerHTML = `
                                <h2>My Wishlist</h2>
                                <div class="empty-wishlist">
                                    <i class="far fa-heart"></i>
                                    <h3>Your wishlist is empty.</h3>
                                    <p>Save your favorite items here to find them later.</p>
                                    <a href="shop.php" class="btn">Start Shopping</a>
                                </div>
                            `;
                        }
                    }, 300);
                } else {
                    alert(data.message);
                    cancelRemoval();
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert("An unexpected error occurred. Please try again.");
                cancelRemoval();
            });
        }

        function cancelRemoval() {
            const modal = document.getElementById('remove-wishlist-modal');
            modal.classList.remove('show');
            setTimeout(() => modal.style.display = 'none', 300); 
        }
        
        document.getElementById('confirm-remove-btn').addEventListener('click', confirmRemoval);

        document.addEventListener('DOMContentLoaded', (event) => {
            const successAlert = document.getElementById('profile-success-alert');
            const errorAlert = document.getElementById('profile-error-alert');

            if (successAlert) {
                setTimeout(() => {
                    successAlert.style.opacity = '0';
                    setTimeout(() => { successAlert.style.display = 'none'; }, 500);
                }, 5000);
            }
            if (errorAlert) {
                setTimeout(() => {
                    errorAlert.style.opacity = '0';
                    setTimeout(() => { errorAlert.style.display = 'none'; }, 500);
                }, 5000);
            }
            
            document.getElementById('account-details-tab').classList.add('active');
        });
    </script>
</body>
</html>