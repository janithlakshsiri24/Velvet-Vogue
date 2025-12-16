<?php
session_start();

$conn = new mysqli("localhost", "root", "", "velvet_vouge_admin_1");

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Handle add-to-cart action for logged-in users (from a product with variations)
// This code is kept for accessories or products without variations
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add' && isset($_SESSION['user_id'])) {
    $variation_id = isset($_POST['variation_id']) ? (int)$_POST['variation_id'] : null;
    $quantity = isset($_POST['quantity']) ? max(1, (int)$_POST['quantity']) : 1;
    
    if ($variation_id) {
        if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
            $_SESSION['cart'] = [];
        }
        
        if (isset($_SESSION['cart'][$variation_id])) {
            $_SESSION['cart'][$variation_id] += $quantity;
        } else {
            $_SESSION['cart'][$variation_id] = $quantity;
        }
        
        header("Location: cart.php");
        exit();
    }
}

// Handle logout action
if (isset($_GET['action']) && $_GET['action'] == 'logout') {
    $_SESSION = array();
    session_destroy();
    $_SESSION['status_message'] = "You have been successfully logged out.";
    header("Location: home.php");
    exit();
}

// Corrected queries to select products based on flags
$hot_deals = $conn->query("SELECT * FROM products WHERE is_hot_deal = 'yes' LIMIT 4");
$new_arrivals = $conn->query("SELECT * FROM products WHERE is_new_arrival = 'yes' LIMIT 4");
$top_products = $conn->query("SELECT * FROM products WHERE is_top_product = 'yes' LIMIT 4");

// Fetch categories for the new homepage section
$categories_result = $conn->query("SELECT * FROM categories ORDER BY name ASC");
if (!$categories_result) {
    error_log("SQL Error fetching categories for homepage: " . $conn->error);
    $categories_result = false;
}

$is_logged_in = isset($_SESSION['user_id']);
$cart_count = isset($_SESSION['cart']) ? count($_SESSION['cart']) : 0;
// We also need the is_admin variable to correctly render the header
$is_admin = isset($_SESSION['is_admin']) && $_SESSION['is_admin'] == 1;

// Prepare the status message from the session
$status_message = '';
if (isset($_SESSION['status_message'])) {
    $status_message = $_SESSION['status_message'];
    unset($_SESSION['status_message']); // Clear the message after displaying it
}

// Prepare success/error messages from other handlers like newsletter
$success_message = $_SESSION['success_message'] ?? null;
$error_message = $_SESSION['error_message'] ?? null;
unset($_SESSION['success_message']);
unset($_SESSION['error_message']);

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>VELVET VOGUE - Home</title>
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
            --font-serif: 'Playfair Display', serif;
            --font-sans: 'Roboto', sans-serif;
            --success-color: #28a745;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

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
        a {
            text-decoration: none;
            color: inherit;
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
            padding: 0 20px;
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
        
        .logo-text::after {
            display: none;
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

        .hero {
            background: linear-gradient(rgba(0, 0, 0, 0.5), rgba(0, 0, 0, 0.5)), url('https://images.unsplash.com/photo-1551488831-00ddcb6c6bd3?q=80&w=2070&auto=format&fit=crop') no-repeat center center/cover;
            height: 90vh;
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
            color: var(--white-color);
        }

        .hero-content h1 {
            font-size: 4.5rem;
            color: var(--white-color);
            margin-bottom: 20px;
            text-shadow: 2px 2px 10px rgba(0,0,0,0.5);
        }

        .hero-content p {
            font-size: 1.25rem;
            max-width: 600px;
            margin: 0 auto 40px;
            font-weight: 400;
        }

        .btn {
            display: inline-block;
            padding: 15px 35px;
            background-color: var(--primary-color);
            color: white;
            text-decoration: none;
            border-radius: 50px;
            font-weight: 500;
            font-size: 18px;
            transition: all 0.3s ease;
            border: 2px solid var(--primary-color);
            letter-spacing: 0.5px;
        }

        .btn:hover {
            background-color: transparent;
            color: var(--white-color);
            transform: translateY(-3px);
        }

        .section-container {
            padding: 80px 0;
            text-align: center;
        }
        
        .section-title-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 50px;
            border-bottom: 1px solid #ddd;
            padding-bottom: 15px;
        }

        .section-title {
            font-size: 2.8rem;
            margin: 0;
        }

        .view-all {
            font-size: 1rem;
            color: var(--primary-color);
            text-decoration: none;
            font-weight: 500;
            transition: text-decoration 0.3s ease;
        }

        .view-all:hover {
            text-decoration: underline;
        }

        .products-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(270px, 1fr));
            gap: 30px;
        }

        .product-card {
            background-color: var(--white-color);
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.07);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            position: relative;
            display: flex;
            flex-direction: column;
        }
        
        .product-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.1);
        }

        .product-image-container {
            position: relative;
            overflow: hidden;
            aspect-ratio: 1 / 1;
        }

        .product-img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }

        .product-info {
            padding: 25px;
            text-align: left;
            flex-grow: 1;
            display: flex;
            flex-direction: column;
        }

        .product-title {
            font-size: 1.25rem;
            font-weight: 700;
            margin-bottom: 10px;
        }

        .price-container {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 20px;
            font-size: 1.1rem;
        }

        .original-price {
            color: #999;
            text-decoration: line-through;
        }

        .offer-price {
            font-weight: 500;
            color: var(--primary-color);
        }
        
        .regular-price {
            font-weight: 500;
            color: var(--dark-color);
        }
        
        .discount-badge {
            position: absolute;
            top: 15px;
            left: 15px;
            background-color: var(--primary-color);
            color: white;
            padding: 5px 10px;
            border-radius: 4px;
            font-size: 0.8em;
            font-weight: 500;
        }

        .view-product-btn {
            display: block;
            width: 100%;
            padding: 12px;
            margin-top: auto;
            background-color: var(--dark-color);
            color: white;
            text-decoration: none;
            border-radius: 5px;
            font-weight: 500;
            font-size: 16px;
            text-align: center;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
        }
        
        .view-product-btn:hover {
            background-color: var(--primary-color);
        }
        
        /* New Styles for Category Cards Section */
        .category-grid-section {
            padding: 80px 0;
            text-align: center;
            background-color: var(--light-color);
        }
        
        .category-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 30px;
            justify-content: center;
        }
        
        .category-card {
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.07);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            text-decoration: none;
            color: var(--white-color);
            position: relative;
            min-height: 250px;
            background-size: cover;
            background-position: center;
            display: flex;
            align-items: flex-end; /* Align content to the bottom */
            justify-content: flex-start;
        }

        .category-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.15);
        }

        .category-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(to top, rgba(0,0,0,0.8) 0%, rgba(0,0,0,0) 50%);
            z-index: 1;
            transition: background 0.3s ease;
        }

        .category-card:hover::before {
            background: linear-gradient(to top, rgba(0,0,0,0.9) 0%, rgba(0,0,0,0) 50%);
        }

        .category-card-content {
            position: relative;
            z-index: 2;
            padding: 25px;
            width: 100%;
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            gap: 10px;
            transition: transform 0.3s ease;
        }

        .category-card:hover .category-card-content {
            transform: translateY(-5px);
        }
        
        .category-card-title {
            font-family: var(--font-serif);
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 0;
            color: var(--white-color);
        }
        
        .category-card-link {
            display: inline-block;
            padding: 10px 25px;
            background-color: var(--primary-color);
            color: white;
            border-radius: 5px;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s ease;
            opacity: 0;
            transform: translateY(10px);
        }

        .category-card:hover .category-card-link {
            opacity: 1;
            transform: translateY(0);
        }

        .category-card-link:hover {
            background-color: #6a1aab;
        }

        /* NEW: Newsletter Section Styling */
        .newsletter-section {
            background-color: var(--dark-color);
            color: var(--light-color);
            padding: 50px 0;
            text-align: center;
            border-bottom: 1px solid #333;
        }
        .newsletter-section h3 {
            font-family: var(--font-serif);
            color: var(--white-color);
            font-size: 2rem;
            margin-bottom: 10px;
        }
        .newsletter-section p {
            font-size: 1rem;
            margin-bottom: 25px;
        }
        .newsletter-form {
            display: flex;
            justify-content: center;
            gap: 10px;
            max-width: 500px;
            margin: 0 auto;
        }
        .newsletter-form input[type="email"] {
            flex-grow: 1;
            padding: 12px 15px;
            border: 1px solid #777; /* Stylish border */
            background-color: rgba(255,255,255,0.1); /* Semi-transparent background */
            color: white;
            border-radius: 5px;
            font-size: 1rem;
        }
        .newsletter-form input[type="email"]::placeholder {
            color: #ccc;
        }
        .newsletter-form input[type="email"]:focus {
            outline: none;
            border-color: var(--primary-color);
        }
        .newsletter-form button {
            padding: 12px 25px;
            border: none;
            background-color: var(--primary-color);
            color: white;
            border-radius: 5px;
            font-weight: 500;
            cursor: pointer;
            transition: background-color 0.3s ease;
        }
        .newsletter-form button:hover {
            background-color: #6a1aab;
        }
        /* Message alert styling */
        .alert-container {
            position: fixed;
            top: 20px;
            left: 50%;
            transform: translateX(-50%);
            width: 90%;
            max-width: 500px;
            z-index: 1000;
        }
        .alert {
            padding: 15px;
            border-radius: 5px;
            text-align: center;
            font-weight: 500;
            font-size: 1em;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            opacity: 1;
            transition: opacity 0.5s ease-in-out;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        .alert.fade-out {
            opacity: 0;
            pointer-events: none;
        }
        .alert-success {
            background-color: var(--success-color);
            color: white;
        }
        .alert-error {
            background-color: var(--error-color);
            color: white;
        }
        
        footer {
            background-color: var(--dark-color);
            color: #a0a0a0;
            padding: 0 0 30px;
        }
        
        .footer-container {
            display: grid;
            grid-template-columns: 2fr 1fr 1fr;
            gap: 50px;
            margin-bottom: 50px;
            padding: 80px 0;
        }

        .footer-about .logo-text {
            color: var(--white-color);
            margin-bottom: 20px;
        }

        .footer-about p {
            margin-bottom: 20px;
            line-height: 1.7;
        }

        .social-links a {
            color: #a0a0a0;
            font-size: 20px;
            text-decoration: none;
            margin-right: 20px;
            transition: color 0.3s ease;
        }
        .social-links a:hover {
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

        @media (max-width: 992px) {
            .footer-container {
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
            .hero-content h1 {
                font-size: 3rem;
            }
            .hero-content p {
                font-size: 1.1rem;
            }
            .category-grid-section {
                padding: 40px 0;
            }
            .category-card-title {
                font-size: 1.5rem;
            }
            .section-container {
                padding: 40px 0;
            }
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
                        <li><a href="home.php" class="active">Home</a></li>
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
                    <?php if ($is_logged_in && !$is_admin): ?>
                        <a href="profile.php" class="nav-icon" aria-label="Profile"><i class="fas fa-user"></i></a>
                        <a href="Account.php?action=logout" class="nav-icon logout-btn" aria-label="Logout"><i class="fas fa-sign-out-alt"></i></a>
                    <?php elseif ($is_logged_in && $is_admin): ?>
                        <a href="admin_dashboard.php" class="nav-icon" aria-label="Admin Dashboard"><i class="fas fa-user-shield"></i></a>
                        <a href="Account.php?action=logout" class="nav-icon logout-btn" aria-label="Logout"><i class="fas fa-sign-out-alt"></i></a>
                    <?php else: ?>
                        <a href="Account.php" class="nav-icon" aria-label="Account"><i class="fas fa-user"></i></a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </header>

    <?php 
    if (!empty($status_message) || !empty($success_message) || !empty($error_message)): ?>
        <div class="alert-container">
            <?php if (!empty($status_message)): ?>
                <div id="status-alert" class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?php echo htmlspecialchars($status_message); ?>
                </div>
            <?php endif; ?>
            <?php if (!empty($success_message)): ?>
                <div id="success-alert" class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?php echo htmlspecialchars($success_message); ?>
                </div>
            <?php endif; ?>
            <?php if (!empty($error_message)): ?>
                <div id="error-alert" class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo htmlspecialchars($error_message); ?>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <section class="hero">
        <div class="hero-content">
            <h1>Tell Your Story Through Your Style</h1>
            <p>Redefining elegance with premium essentials for the modern individual.</p>
            <a href="shop.php" class="btn">Discover the Collection</a>
        </div>
    </section>

    <section class="category-grid-section">
        <div class="container">
            <div class="section-title-container">
                <h2 class="section-title">Shop by Category</h2>
            </div>
            <div class="category-grid">
                <?php if ($categories_result && $categories_result->num_rows > 0): ?>
                    <?php while ($category = $categories_result->fetch_assoc()): ?>
                        <a href="shop.php?category[]=<?php echo urlencode($category['name']); ?>" 
                           class="category-card" 
                           style="background-image: url('<?php 
                                   $image_url = 'https://placehold.co/600x400/e0e0e0/4a4a4a?text=' . urlencode($category['name']);
                                   if ($category['name'] === 'Men\'s') {
                                       $image_url = 'uploads/Mens.jpg';
                                   } elseif ($category['name'] === 'Women\'s') {
                                       $image_url = 'uploads/Womens.jpg';
                                   } elseif ($category['name'] === 'Accessories') {
                                       $image_url = 'uploads/Accessories.jpg';
                                   } elseif ($category['name'] === 'Unisex') {
                                       $image_url = 'uploads/Unisex.jpg';
                                   }
                                   echo $image_url;
                               ?>');">
                            <div class="category-card-content">
                                <h2 class="category-card-title"><?php echo htmlspecialchars($category['name']); ?></h2>
                                <span class="category-card-link">View Collection</span>
                            </div>
                        </a>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p class="no-products-message" style="grid-column: 1 / -1;">No categories found.</p>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <section class="section-container">
        <div class="container">
            <div class="section-title-container">
                <h2 class="section-title">Hot Deals</h2>
                <a href="shop.php?category[]=hot-deals" class="view-all">View All</a>
            </div>
            <div class="products-grid">
                <?php
                if ($hot_deals->num_rows > 0) {
                    while ($product = $hot_deals->fetch_assoc()):
                ?>
                    <div class="product-card">
                        <div class="product-image-container">
                            <?php if ($product['discount_percentage'] > 0): ?>
                                <span class="discount-badge"><?php echo $product['discount_percentage']; ?>% OFF</span>
                            <?php endif; ?>
                            <img src="<?php echo htmlspecialchars($product['image_path']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>" class="product-img" onerror="this.src='https://placehold.co/600x700/e0e0e0/4a4a4a?text=Image+Not+Found';">
                        </div>
                        <div class="product-info">
                            <h3 class="product-title"><?php echo htmlspecialchars($product['name']); ?></h3>
                            <div class="price-container">
                                <?php if ($product['discount_percentage'] > 0): ?>
                                    <span class="original-price">Rs. <?php echo number_format($product['price'] / (1 - $product['discount_percentage'] / 100), 2); ?></span>
                                    <span class="offer-price">Rs. <?php echo number_format($product['price'], 2); ?></span>
                                <?php else: ?>
                                    <span class="regular-price">Rs. <?php echo number_format($product['price'], 2); ?></span>
                                <?php endif; ?>
                            </div>
                            <a href="view-product.php?id=<?= $product['product_id'] ?>" class="view-product-btn">View Product</a>
                        </div>
                    </div>
                <?php
                    endwhile;
                }
                ?>
            </div>
        </div>
    </section>

    <section class="section-container">
        <div class="container">
            <div class="section-title-container">
                <h2 class="section-title">New Arrivals</h2>
                <a href="shop.php?category[]=new-arrivals" class="view-all">View All</a>
            </div>
            <div class="products-grid">
                <?php
                if ($new_arrivals->num_rows > 0) {
                    while ($product = $new_arrivals->fetch_assoc()):
                ?>
                    <div class="product-card">
                        <div class="product-image-container">
                            <img src="<?php echo htmlspecialchars($product['image_path']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>" class="product-img" onerror="this.src='https://placehold.co/600x700/e0e0e0/4a4a4a?text=Image+Not+Found';">
                        </div>
                        <div class="product-info">
                            <h3 class="product-title"><?php echo htmlspecialchars($product['name']); ?></h3>
                            <div class="price-container">
                                <span class="regular-price">Rs. <?php echo number_format($product['price'], 2); ?></span>
                            </div>
                            <a href="view-product.php?id=<?= $product['product_id'] ?>" class="view-product-btn">View Product</a>
                        </div>
                    </div>
                <?php
                    endwhile;
                }
                ?>
            </div>
        </div>
    </section>

    <section class="section-container">
        <div class="container">
            <div class="section-title-container">
                <h2 class="section-title">Top Products</h2>
                <a href="shop.php?category[]=top-products" class="view-all">View All</a>
            </div>
            <div class="products-grid">
                <?php
                if ($top_products->num_rows > 0) {
                    while ($product = $top_products->fetch_assoc()):
                ?>
                    <div class="product-card">
                        <div class="product-image-container">
                            <img src="<?php echo htmlspecialchars($product['image_path']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>" class="product-img" onerror="this.src='https://placehold.co/600x700/e0e0e0/4a4a4a?text=Image+Not+Found';">
                        </div>
                        <div class="product-info">
                            <h3 class="product-title"><?php echo htmlspecialchars($product['name']); ?></h3>
                            <div class="price-container">
                                <span class="regular-price">Rs. <?php echo number_format($product['price'], 2); ?></span>
                            </div>
                            <a href="view-product.php?id=<?= $product['product_id'] ?>" class="view-product-btn">View Product</a>
                        </div>
                    </div>
                <?php
                    endwhile;
                }
                ?>
            </div>
        </div>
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
                    <div class="social-links">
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
        document.addEventListener('DOMContentLoaded', (event) => {
            const successAlert = document.getElementById('success-alert');
            const errorAlert = document.getElementById('error-alert');

            if (successAlert) {
                setTimeout(() => {
                    successAlert.classList.add('fade-out');
                    setTimeout(() => {
                        successAlert.style.display = 'none';
                    }, 500);
                }, 5000);
            }

            if (errorAlert) {
                setTimeout(() => {
                    errorAlert.classList.add('fade-out');
                    setTimeout(() => {
                        errorAlert.style.display = 'none';
                    }, 500);
                }, 5000);
            }
        });
    </script>
</body>
</html>