<?php
session_start();
$conn = new mysqli("localhost", "root", "", "velvet_vouge_admin_1");

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Handle logout action
if (isset($_GET['action']) && $_GET['action'] == 'logout') {
    $_SESSION = array();
    session_destroy();
    // Set status message for the home page to show
    session_start();
    $_SESSION['status_message'] = "You have been successfully logged out.";
    header("Location: home.php");
    exit();
}

// Get filter values from GET parameters
$selected_categories = $_GET['category'] ?? [];
$selected_sizes = $_GET['size'] ?? [];
$selected_price_range = $_GET['price_range'] ?? 'All';
$page_title = "Our Collection";

// Build the SQL query dynamically
$sql = "SELECT DISTINCT p.*, c.name as category_name
        FROM products p
        LEFT JOIN product_categories pc ON p.product_id = pc.product_id
        LEFT JOIN categories c ON pc.category_id = c.category_id
        WHERE 1";

// Prepare for dynamic parameter binding
$params = [];
$types = '';

// Handle special "hot-deals", "new-arrivals", and "top-products" cases
if (in_array('hot-deals', $selected_categories)) {
    $sql .= " AND p.is_hot_deal = 'yes'";
    $page_title = "Hot Deals";
} elseif (in_array('new-arrivals', $selected_categories)) {
    $sql .= " AND p.is_new_arrival = 'yes'";
    $page_title = "New Arrivals";
} elseif (in_array('top-products', $selected_categories)) {
    $sql .= " AND p.is_top_product = 'yes'";
    $page_title = "Top Products";
} else {
    // Handle standard category filters with prepared statements for security
    if (!empty($selected_categories)) {
        $category_placeholders = implode(',', array_fill(0, count($selected_categories), '?'));
        $sql .= " AND c.name IN ($category_placeholders)";
        $types .= str_repeat('s', count($selected_categories));
        $params = array_merge($params, $selected_categories);
    }
}

// Handle size filters
if (!empty($selected_sizes)) {
    $size_placeholders = implode(',', array_fill(0, count($selected_sizes), '?'));
    $sql .= " AND p.product_id IN (SELECT DISTINCT product_id FROM product_variations WHERE size IN ($size_placeholders))";
    $types .= str_repeat('s', count($selected_sizes));
    $params = array_merge($params, $selected_sizes);
}

// Handle price range filter
if ($selected_price_range != 'All') {
    switch ($selected_price_range) {
        case '0-6999': $sql .= " AND p.price BETWEEN 0 AND 6999"; break;
        case '7000-14999': $sql .= " AND p.price BETWEEN 7000 AND 14999"; break;
        case '15000-24999': $sql .= " AND p.price BETWEEN 15000 AND 24999"; break;
        case '25000+': $sql .= " AND p.price >= 25000"; break;
    }
}

$sql .= " ORDER BY p.product_id DESC";

// Execute the final query with prepared statements
$stmt = $conn->prepare($sql);
if ($stmt) {
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $products_result = $stmt->get_result();
} else {
    error_log("SQL Error in shop.php product fetch: " . $conn->error . " Query: " . $sql);
    $products_result = false;
}

// Fetch categories for filter display
$categories_result = $conn->query("SELECT name FROM categories ORDER BY name ASC");
$all_categories = [];
if ($categories_result) {
    while ($row = $categories_result->fetch_assoc()) {
        $all_categories[] = $row['name'];
    }
}

$user_wishlist = [];
if (isset($_SESSION['user_id'])) {
    $wishlist_sql = "SELECT product_id FROM wishlist WHERE user_id = ?";
    $stmt_wishlist = $conn->prepare($wishlist_sql);
    if ($stmt_wishlist) {
        $stmt_wishlist->bind_param("i", $_SESSION['user_id']);
        $stmt_wishlist->execute();
        $wishlist_result = $stmt_wishlist->get_result();
        while ($row = $wishlist_result->fetch_assoc()) {
            $user_wishlist[] = $row['product_id'];
        }
        $stmt_wishlist->close();
    }
}

$is_logged_in = isset($_SESSION['user_id']);
$cart_count = isset($_SESSION['cart']) ? count($_SESSION['cart']) : 0;
$is_admin = isset($_SESSION['is_admin']) && $_SESSION['is_admin'] == 1;
$wishlist_count = count($user_wishlist);

// Check for any status messages passed in the session
$status_message = $_SESSION['status_message'] ?? null;
unset($_SESSION['status_message']);

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>VELVET VOGUE - Shop</title>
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

        /* All your other CSS goes here... */
        /* For brevity, only the NEW CSS is added below. The rest is unchanged. */

        /* --- NEW CSS FOR STATUS MESSAGES --- */
        .status-message-container {
            position: fixed;
            top: 90px; /* Position below header */
            left: 50%;
            transform: translateX(-50%);
            z-index: 2000;
            width: auto;
            max-width: 90%;
        }
        .status-message {
            padding: 15px 25px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.15);
            opacity: 1;
            transform: translateY(0);
            transition: opacity 0.5s ease, transform 0.5s ease;
        }
        .status-message.fade-out {
            opacity: 0;
            transform: translateY(-20px);
        }
        .status-message.info {
            background-color: #d1ecf1;
            color: #0c5460;
            border: 1px solid #bee5eb;
        }
        .status-message.success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .status-message.error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        .status-message i {
            font-size: 1.2rem;
        }
        
        /* Your existing CSS from the original file should be here */
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: var(--font-sans); background-color: var(--white-color); color: var(--secondary-color); line-height: 1.6; }
        .container { width: 90%; max-width: 1200px; margin: 0 auto; }
        h1, h2, h3 { font-family: var(--font-serif); color: var(--dark-color); }
        header { background-color: rgba(255, 255, 255, 0.95); backdrop-filter: blur(10px); -webkit-backdrop-filter: blur(10px); position: sticky; top: 0; z-index: 1000; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .header-container { display: flex; justify-content: space-between; align-items: center; height: 70px; }
        .logo-text { font-family: var(--font-serif); font-size: 24px; font-weight: 700; color: var(--dark-color); text-transform: uppercase; letter-spacing: 1.5px; text-decoration: none; }
        .logo-text::after { display: none; }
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
        .logout-btn { color: #dc3545 !important; font-size: 1.2rem; transition: color 0.3s ease; }
        .logout-btn:hover { color: var(--primary-color) !important; }
        .shop-hero { background: linear-gradient(rgba(0, 0, 0, 0.5), rgba(0, 0, 0, 0.5)), url('https://images.unsplash.com/photo-1583316174775-bd6dc0e9f298?q=80&w=1170&auto=format&fit=crop&ixlib=rb-4.1.0&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop') no-repeat center center/cover; height: 40vh; display: flex; align-items: center; justify-content: center; text-align: center; color: var(--white-color); }
        .shop-hero-content h1 { font-size: 3.5rem; color: var(--white-color); margin-bottom: 10px; text-shadow: 2px 2px 10px rgba(0,0,0,0.5); }
        .shop-hero-content p { font-size: 1.1rem; max-width: 600px; margin: 0 auto; font-weight: 400; }
        .section-container { padding: 50px 0; text-align: center; }
        .section-title { font-size: 2.8rem; margin-bottom: 50px; }
        .products-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(270px, 1fr)); gap: 30px; }
        .product-card { background-color: var(--white-color); border-radius: 8px; overflow: hidden; box-shadow: 0 5px 15px rgba(0,0,0,0.07); transition: transform 0.3s ease, box-shadow 0.3s ease; position: relative; display: flex; flex-direction: column; }
        .product-card:hover { transform: translateY(-10px); box-shadow: 0 15px 30px rgba(0,0,0,0.1); }
        .product-image-container { position: relative; overflow: hidden; aspect-ratio: 1 / 1; }
        .product-img { width: 100%; height: 100%; object-fit: cover; display: block; }
        .product-card .actions { position: absolute; top: 15px; right: 15px; display: flex; flex-direction: column; gap: 10px; opacity: 0; transition: opacity 0.3s ease; }
        .product-card:hover .actions { opacity: 1; }
        .actions .action-btn { background-color: rgba(255, 255, 255, 0.8); border: none; width: 40px; height: 40px; border-radius: 50%; font-size: 1.2em; color: var(--primary-color); cursor: pointer; backdrop-filter: blur(5px); -webkit-backdrop-filter: blur(5px); transition: all 0.3s ease; }
        .actions .action-btn:hover { background-color: var(--primary-color); color: white; }
        .product-info { padding: 25px; text-align: left; flex-grow: 1; display: flex; flex-direction: column; }
        .product-category { font-size: 0.85rem; color: #999; text-transform: uppercase; margin-bottom: 5px; }
        .product-title { font-size: 1.25rem; font-weight: 700; margin-bottom: 10px; }
        .price-container { display: flex; align-items: center; gap: 10px; margin-bottom: 20px; font-size: 1.1rem; }
        .original-price { color: #999; text-decoration: line-through; }
        .offer-price, .regular-price { font-weight: 500; color: var(--dark-color); }
        .badge-container { position: absolute; top: 15px; left: 15px; display: flex; flex-direction: column; gap: 5px; }
        .discount-badge, .hot-deal-badge, .new-arrival-badge, .top-product-badge { background-color: var(--primary-color); color: white; padding: 5px 10px; border-radius: 4px; font-size: 0.8em; font-weight: 500; }
        .add-to-cart-btn { display: block; width: 100%; padding: 12px; margin-top: auto; background-color: var(--dark-color); color: white; text-decoration: none; border-radius: 5px; font-weight: 500; font-size: 16px; text-align: center; transition: all 0.3s ease; border: none; cursor: pointer; }
        .add-to-cart-btn:hover { background-color: var(--primary-color); }
        .shop-content { display: flex; gap: 40px; align-items: flex-start; }
        .filters-container { min-width: 250px; max-width: 250px; padding: 20px; border: 1px solid #e0e0e0; border-radius: 8px; background-color: var(--light-color); position: sticky; top: 100px; transition: all 0.3s ease; }
        .filters-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
        .filters-header h3 { font-size: 1.5rem; margin: 0; }
        .filter-group { margin-bottom: 25px; }
        .filter-group h4 { font-family: var(--font-sans); font-size: 1rem; text-transform: uppercase; letter-spacing: 1px; font-weight: 700; color: var(--dark-color); margin-bottom: 10px; }
        .filter-options { display: flex; flex-direction: column; gap: 8px; text-align: left; }
        .filter-options label { display: block; font-size: 0.95rem; cursor: pointer; transition: color 0.2s ease; position: relative; }
        .filter-options label:hover { color: var(--primary-color); }
        .filter-options input[type="checkbox"], .filter-options input[type="radio"] { margin-right: 8px; accent-color: var(--primary-color); }
        .reset-btn { display: inline-block; padding: 8px 15px; border: 1px solid var(--primary-color); background-color: var(--white-color); color: var(--primary-color); border-radius: 5px; text-align: center; text-decoration: none; cursor: pointer; transition: all 0.3s ease; font-weight: 500; }
        .reset-btn:hover { background-color: var(--primary-color); color: white; }
        .product-list-container { flex-grow: 1; }
        .filter-toggle-btn { display: none; width: 100%; padding: 12px; margin-bottom: 20px; background-color: var(--primary-color); color: white; border: none; border-radius: 5px; font-size: 1rem; font-weight: 500; cursor: pointer; }
        .modal { display: none; position: fixed; z-index: 2000; left: 0; top: 0; width: 100%; height: 100%; overflow: auto; background-color: rgba(0, 0, 0, 0.6); backdrop-filter: blur(5px); -webkit-backdrop-filter: blur(5px); padding-top: 50px; }
        .modal-content { background-color: #fefefe; margin: 5% auto; padding: 30px; border: 1px solid #888; width: 90%; max-width: 900px; border-radius: 8px; box-shadow: 0 10px 20px rgba(0, 0, 0, 0.2); position: relative; animation: fadeIn 0.3s ease-in-out; display: flex; flex-direction: column; }
        .modal-close-btn { color: #aaa; position: absolute; top: 15px; right: 25px; font-size: 32px; font-weight: bold; cursor: pointer; transition: color 0.3s; }
        .modal-close-btn:hover, .modal-close-btn:focus { color: var(--primary-color); }
        .quick-view-info { display: flex; flex-direction: column; gap: 30px; }
        .quick-view-info .product-image { width: 100%; max-width: 400px; border-radius: 8px; object-fit: cover; }
        .quick-view-details h2 { font-size: 2.5rem; margin-bottom: 10px; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(-20px); } to { opacity: 1; transform: translateY(0); } }
        @media (min-width: 768px) { .quick-view-info { flex-direction: row; align-items: flex-start; } }
        .variation-selection { margin-top: 20px; }
        .variation-group { margin-bottom: 20px; }
        .variation-group h4 { font-size: 1.1rem; margin-bottom: 10px; }
        .variation-options { display: flex; flex-wrap: wrap; gap: 10px; }
        .variation-btn { padding: 10px 20px; border: 1px solid #ccc; background-color: #f4f4f4; color: var(--secondary-color); border-radius: 5px; cursor: pointer; transition: all 0.2s ease; }
        .variation-btn:hover:not(.disabled) { border-color: var(--primary-color); color: var(--primary-color); }
        .variation-btn.selected { background-color: var(--primary-color); color: white; border-color: var(--primary-color); }
        .variation-btn.disabled { background-color: #e0e0e0; color: #a0a0a0; text-decoration: line-through; cursor: not-allowed; border-color: #e0e0e0; }
        .color-swatch { width: 35px; height: 35px; border-radius: 50%; border: 2px solid transparent; cursor: pointer; transition: all 0.2s ease; position: relative; box-shadow: 0 0 0 1px black; }
        .color-swatch:hover:not(.disabled) { border-color: var(--primary-color); }
        .color-swatch.selected { border-color: var(--primary-color); box-shadow: 0 0 0 2px var(--primary-color); }
        .color-swatch.disabled:after { content: ''; position: absolute; top: 50%; left: 50%; width: 100%; height: 2px; background-color: #a0a0a0; transform: translate(-50%, -50%) rotate(45deg); }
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
        .social-links a { color: #a0a0a0; font-size: 20px; text-decoration: none; margin-right: 20px; transition: color 0.3s ease; }
        .social-links a:hover { color: var(--primary-color); }
        .footer-title { font-size: 1.2rem; font-weight: 700; margin-bottom: 20px; color: var(--white-color); }
        .footer-links { list-style: none; padding: 0; }
        .footer-links li { margin-bottom: 12px; }
        .footer-links a { color: #a0a0a0; text-decoration: none; transition: color 0.3s ease; }
        .footer-links a:hover { color: var(--primary-color); }
        .footer-bottom { text-align: center; padding-top: 30px; border-top: 1px solid #333; font-size: 14px; }
        @media (max-width: 992px) { .footer-container { grid-template-columns: 1fr; } }
        @media (max-width: 768px) { .header-container { flex-direction: column; height: auto; padding: 15px 0; } nav ul { margin-top: 15px; flex-wrap: wrap; justify-content: center; gap: 15px 20px; } .shop-hero-content h1 { font-size: 2.5rem; } .shop-hero-content p { font-size: 1rem; } .shop-content { flex-direction: column; } .filters-container { position: static; min-width: 100%; max-width: 100%; border: none; padding: 0; background-color: transparent; display: none; } .filters-container.active { display: block; } .filter-toggle-btn { display: block; } .filter-group { background-color: var(--light-color); border: 1px solid #e0e0e0; border-radius: 8px; padding: 15px; margin-bottom: 15px; } }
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
                        <li><a href="shop.php" class="active">Shop</a></li>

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
                        <a href="profile.php" class="nav-icon" aria-label="Profile"><i class="fas fa-user"></i></a>
                        <a href="home.php?action=logout" class="nav-icon logout-btn" aria-label="Logout"><i class="fas fa-sign-out-alt"></i></a>
                    <?php else: ?>
                        <a href="Account.php" class="nav-icon" aria-label="Account"><i class="fas fa-user"></i></a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </header>

    <div class="status-message-container"></div>
    
    <section class="shop-hero">
        <div class="shop-hero-content">
            <h1><?php echo $page_title; ?></h1>
            <p>Home / Shop</p>
        </div>
    </section>

    <main class="section-container">
        <div class="container shop-content">
            <button class="filter-toggle-btn">
                <i class="fas fa-sliders-h"></i> Filters
            </button>
            <form id="filterForm" action="shop.php" method="GET" class="filters-container">
                <div class="filters-header">
                    <h3>Filters</h3>
                    <a href="shop.php" class="reset-btn">Reset</a>
                </div>
                
                <div class="filter-group">
                    <h4>Categories</h4>
                    <div class="filter-options">
                        <label>
                            <input type="checkbox" name="category[]" value="hot-deals" <?= in_array('hot-deals', $selected_categories) ? 'checked' : '' ?>> Hot Deals
                        </label>
                        <label>
                            <input type="checkbox" name="category[]" value="new-arrivals" <?= in_array('new-arrivals', $selected_categories) ? 'checked' : '' ?>> New Arrivals
                        </label>
                        <label>
                            <input type="checkbox" name="category[]" value="top-products" <?= in_array('top-products', $selected_categories) ? 'checked' : '' ?>> Top Products
                        </label>
                        <?php foreach($all_categories as $category): ?>
                            <label>
                                <input type="checkbox" name="category[]" value="<?= htmlspecialchars($category) ?>" <?= in_array($category, $selected_categories) ? 'checked' : '' ?>> <?= htmlspecialchars($category) ?>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="filter-group">
                    <h4>Size</h4>
                    <div class="filter-options">
                        <?php
                            $sizes = ['XS', 'S', 'M', 'L', 'XL', 'XXL', 'One Size'];
                            foreach($sizes as $size):
                        ?>
                            <label>
                                <input type="checkbox" name="size[]" value="<?= htmlspecialchars($size) ?>" <?= in_array($size, $selected_sizes) ? 'checked' : '' ?>> <?= htmlspecialchars($size) ?>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="filter-group">
                    <h4>Price Range</h4>
                    <div class="filter-options">
                        <?php
                            $price_ranges = [
                                'All' => 'LKR All',
                                '0-6999' => 'LKR 0 - 6,999',
                                '7000-14999' => 'LKR 7,000 - 14,999',
                                '15000-24999' => 'LKR 15,000 - 24,999',
                                '25000+' => 'LKR 25,000+'
                            ];
                            foreach($price_ranges as $value => $label):
                        ?>
                            <label>
                                <input type="radio" name="price_range" value="<?= htmlspecialchars($value) ?>" <?= ($selected_price_range == $value) ? 'checked' : '' ?>> <?= htmlspecialchars($label) ?>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>
                <button type="submit" class="add-to-cart-btn" style="display:block; width:100%;">Apply Filters</button>
            </form>

            <div class="product-list-container">
                <div class="products-grid">
                    <?php if ($products_result && $products_result->num_rows > 0): ?>
                        <?php while ($product = $products_result->fetch_assoc()): ?>
                            <div class="product-card">
                                <div class="product-image-container">
                                    <div class="badge-container">
                                        <?php if ($product['is_hot_deal'] === 'yes'): ?>
                                            <span class="hot-deal-badge">🔥 Hot Deal</span>
                                        <?php endif; ?>
                                        <?php if ($product['is_new_arrival'] === 'yes'): ?>
                                            <span class="new-arrival-badge">✨ New Arrival</span>
                                        <?php endif; ?>
                                        <?php if ($product['is_top_product'] === 'yes'): ?>
                                            <span class="top-product-badge">⭐ Top Product</span>
                                        <?php endif; ?>
                                        <?php if ($product['discount_percentage'] > 0): ?>
                                            <span class="discount-badge"><?php echo $product['discount_percentage']; ?>% OFF</span>
                                        <?php endif; ?>
                                    </div>
                                    <img src="<?php echo htmlspecialchars($product['image_path'] ?: 'https://placehold.co/600x700/e0e0e0/4a4a4a?text=Image+Not+Found'); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>" class="product-img">
                                    <div class="actions">
                                        <button class="action-btn wishlist-btn" data-product-id="<?= $product['product_id'] ?>" data-in-wishlist="<?= in_array($product['product_id'], $user_wishlist) ? 'true' : 'false' ?>">
                                            <i class="fa-heart <?= in_array($product['product_id'], $user_wishlist) ? 'fas' : 'far' ?>"></i>
                                        </button>
                                        <button class="action-btn quick-view-btn" data-product-id="<?= $product['product_id'] ?>">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                    </div>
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
                                    <a href="view-product.php?id=<?= $product['product_id'] ?>" class="add-to-cart-btn">View Product</a>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <p class="no-products-message">No products found matching your selection.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>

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
    <div id="quick-view-modal" class="modal">
        <div class="modal-content">
            <span id="quick-view-close" class="modal-close-btn">&times;</span>
            <div id="quick-view-content" class="quick-view-info">
            </div>
        </div>
    </div>
    <script>
        document.addEventListener('DOMContentLoaded', (event) => {
            const is_logged_in = <?= json_encode($is_logged_in); ?>;
            const shopUrl = window.location.href;

             // --- NEW JAVASCRIPT: Function to show styled messages ---
            const statusMessageContainer = document.querySelector('.status-message-container');

            function showStatusMessage(message, type = 'info') {
                const messageDiv = document.createElement('div');
                messageDiv.className = `status-message ${type}`;
                
                let iconClass = 'fas fa-info-circle';
                if (type === 'success') iconClass = 'fas fa-check-circle';
                if (type === 'error') iconClass = 'fas fa-exclamation-circle';

                messageDiv.innerHTML = `<i class="${iconClass}"></i> ${message}`;
                statusMessageContainer.appendChild(messageDiv);

                setTimeout(() => {
                    messageDiv.classList.add('fade-out');
                    setTimeout(() => {
                        messageDiv.remove();
                    }, 500); // Wait for fade-out animation
                }, 5000); // 5 seconds
            }

            // --- Check for a status message from PHP (e.g., from logout) ---
            const statusMessage = <?= json_encode($status_message); ?>;
            if (statusMessage) {
                showStatusMessage(statusMessage, 'success');
            }

            // Mobile filter toggle
            const filterToggleBtn = document.querySelector('.filter-toggle-btn');
            const filtersContainer = document.querySelector('.filters-container');
            filterToggleBtn.addEventListener('click', () => {
                filtersContainer.classList.toggle('active');
            });

            // Wishlist functionality (AJAX)
            document.querySelectorAll('.wishlist-btn').forEach(btn => {
                btn.addEventListener('click', function(e) {
                    e.preventDefault();
                    
                    if (!is_logged_in) {
                        // --- MODIFICATION: Replaced alert() with showStatusMessage() ---
                        showStatusMessage('Please log in to add items to your wishlist.', 'error');
                        setTimeout(() => {
                            window.location.href = `Account.php?redirect=${encodeURIComponent(shopUrl)}`;
                        }, 1500); // Wait 1.5 seconds before redirecting
                        return;
                    }

                    const productId = this.dataset.productId;
                    const isInWishlist = this.dataset.inWishlist === 'true';
                    const icon = this.querySelector('i');
                    const url = 'wishlist_handler.php';
                    const action = isInWishlist ? 'remove' : 'add';

                    fetch(url, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: `action=${action}&product_id=${productId}`
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            if (action === 'add') {
                                icon.classList.remove('far');
                                icon.classList.add('fas');
                                this.dataset.inWishlist = 'true';
                                showStatusMessage(data.message, 'success');
                            } else {
                                icon.classList.remove('fas');
                                icon.classList.add('far');
                                this.dataset.inWishlist = 'false';
                                showStatusMessage(data.message, 'info');
                            }
                        } else {
                            showStatusMessage(data.message, 'error');
                        }
                    })
                    .catch(error => console.error('Error:', error));
                });
            });
            
            // Quick View functionality (AJAX) - Unchanged from original code
            const quickViewModal = document.getElementById('quick-view-modal');
            const quickViewContent = document.getElementById('quick-view-content');
            const quickViewCloseBtn = document.getElementById('quick-view-close');

            document.querySelectorAll('.quick-view-btn').forEach(button => {
                button.addEventListener('click', function() {
                    const productId = this.dataset.productId;
                    
                    fetch(`quick_view.php?product_id=${productId}`)
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                const product = data.product;
                                
                                const colors = product.colors;
                                const sizes = product.sizes;

                                let variationsHtml = '';
                                if (colors.length > 0 || sizes.length > 0) {
                                    variationsHtml += `
                                        <div class="variation-selection">
                                    `;
                                    
                                    if (colors.length > 0) {
                                        variationsHtml += `
                                            <div class="variation-group">
                                                <h4>Color:</h4>
                                                <div class="variation-options">
                                        `;
                                        colors.forEach(color => {
                                            const colorCode = getColorCode(color);
                                            variationsHtml += `<div class="color-swatch" style="background-color: ${colorCode};" data-color="${color}" title="${color}"></div>`;
                                        });
                                        variationsHtml += `
                                                </div>
                                            </div>
                                        `;
                                    }

                                    if (sizes.length > 0) {
                                        variationsHtml += `
                                            <div class="variation-group">
                                                <h4>Size:</h4>
                                                <div class="variation-options">
                                        `;
                                        sizes.forEach(size => {
                                            variationsHtml += `<button class="variation-btn" data-size="${size}">${size}</button>`;
                                        });
                                        variationsHtml += `
                                                </div>
                                            </div>
                                        `;
                                    }

                                    variationsHtml += `</div>`;
                                } else {
                                    variationsHtml = `<p>No variations available.</p>`;
                                }

                                const html = `
                                    <div style="display: flex; flex-direction: column; gap: 20px;">
                                        <div style="text-align: center;">
                                            <h2>${product.name}</h2>
                                        </div>
                                        <div class="quick-view-info">
                                            <img src="${product.image_path}" alt="${product.name}" class="product-image">
                                            <div class="quick-view-details">
                                                <p>${product.description}</p>
                                                <div class="price-container">
                                                    ${product.discount > 0 ? `<span class="original-price">Rs. ${product.original_price}</span>` : ''}
                                                    <span class="${product.discount > 0 ? 'offer-price' : 'regular-price'}">Rs. ${product.price}</span>
                                                </div>
                                                ${variationsHtml}
                                                <a href="view-product.php?id=${product.id}" class="add-to-cart-btn">View Full Product Details</a>
                                            </div>
                                        </div>
                                    </div>
                                `;
                                
                                quickViewContent.innerHTML = html;
                                quickViewModal.style.display = 'block';

                            } else {
                                alert(data.message);
                            }
                        })
                        .catch(error => console.error('Error:', error));
                });
            });

            quickViewCloseBtn.onclick = function() {
                quickViewModal.style.display = 'none';
            }

            window.onclick = function(event) {
                if (event.target == quickViewModal) {
                    quickViewModal.style.display = 'none';
                }
            }

            function getColorCode(colorName) {
                switch (colorName.toLowerCase()) {
                    case 'black/yellow': return 'linear-gradient(to right, black 50%, yellow 50%)';
                    case 'blue/yellow': return 'linear-gradient(to right, #001f3f 50%, #f7dc6f 50%)';
                    case 'red/white': return 'linear-gradient(to right, red 50%, white 50%)';
                    case 'red': return '#ff0000';
                    case 'blue': return '#0000ff';
                    case 'green': return '#008000';
                    case 'black': return '#000000';
                    case 'white': return '#ffffff';
                    case 'purple': return '#800080';
                    case 'brown': return '#a52a2a';
                    default: return colorName.toLowerCase();
                }
            }
        });
    </script>
</body>
</html> 