<?php
session_start();
$conn = new mysqli("localhost", "root", "", "velvet_vouge_admin_1");

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Initialize cart in session if it doesn't exist
if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Handle cart updates (for quantity, removal, and variation changes)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'update_quantity') {
        $variation_id = (int)$_POST['variation_id'];
        $new_quantity = (int)$_POST['quantity'];
        if ($new_quantity < 1) {
            $new_quantity = 1;
        }
        if (isset($_SESSION['cart'][$variation_id])) {
            $_SESSION['cart'][$variation_id] = $new_quantity;
        }
        echo json_encode(['success' => true]);
        exit();
    } elseif ($_POST['action'] === 'remove') {
        $variation_id = (int)$_POST['variation_id'];
        unset($_SESSION['cart'][$variation_id]);
        $_SESSION['status_message'] = "Item removed successfully.";
        header("Location: cart.php");
        exit();
    } elseif ($_POST['action'] === 'edit') {
        $old_variation_id = (int)$_POST['old_variation_id'];
        $new_variation_id = (int)$_POST['new_variation_id'];
        
        // Merge quantities if the new variation already exists in the cart
        if (isset($_SESSION['cart'][$new_variation_id])) {
            $new_quantity = ($_SESSION['cart'][$new_variation_id] ?? 0) + ($_SESSION['cart'][$old_variation_id] ?? 0);
            $_SESSION['cart'][$new_variation_id] = $new_quantity;
        } else {
            $_SESSION['cart'][$new_variation_id] = $_SESSION['cart'][$old_variation_id];
        }

        unset($_SESSION['cart'][$old_variation_id]);
        $_SESSION['status_message'] = "Item variation updated successfully.";
        header("Location: cart.php");
        exit();
    } elseif ($_POST['action'] === 'checkout_selected') {
        if (isset($_POST['selected_items']) && is_array($_POST['selected_items'])) {
            $_SESSION['checkout_items'] = $_POST['selected_items'];
            header("Location: checkout.php");
            exit();
        } else {
            $_SESSION['error_message'] = "Please select at least one item to proceed to checkout.";
            header("Location: cart.php");
            exit();
        }
    }
}

// Fetch all cart items from session
$cart_items = [];
$product_ids = [];
$all_variations = [];

if (!empty($_SESSION['cart'])) {
    $variation_ids = array_keys($_SESSION['cart']);
    if (!empty($variation_ids)) {
        $in_clause = implode(',', array_map('intval', $variation_ids));
        
        $sql = "SELECT p.product_id, p.name AS product_name, p.image_path, p.price, p.discount_percentage, pv.variation_id, pv.size, pv.color
                FROM product_variations pv
                JOIN products p ON pv.product_id = p.product_id
                WHERE pv.variation_id IN ($in_clause)";
        
        $result = $conn->query($sql);
        if ($result) {
            while ($item_data = $result->fetch_assoc()) {
                $quantity = $_SESSION['cart'][$item_data['variation_id']] ?? 1;
                $final_price = $item_data['price'] * (1 - ($item_data['discount_percentage'] / 100));
                $cart_items[] = [
                    'id' => $item_data['variation_id'],
                    'product_id' => $item_data['product_id'],
                    'name' => htmlspecialchars($item_data['product_name']),
                    'size' => htmlspecialchars($item_data['size']),
                    'color' => htmlspecialchars($item_data['color']),
                    'price' => $final_price,
                    'image_path' => htmlspecialchars($item_data['image_path']),
                    'quantity' => $quantity,
                ];
                $product_ids[] = $item_data['product_id'];
            }
        }
    }
}

// Fetch all variations for the products currently in the cart
if (!empty($product_ids)) {
    $in_clause = implode(',', array_unique($product_ids));
    $variations_query = $conn->query("SELECT * FROM product_variations WHERE product_id IN ($in_clause)");
    if ($variations_query) {
        while ($row = $variations_query->fetch_assoc()) {
            if (!isset($all_variations[$row['product_id']])) {
                $all_variations[$row['product_id']] = [];
            }
            $all_variations[$row['product_id']][] = $row;
        }
    }
}

$is_logged_in = isset($_SESSION['user_id']);
$cart_count = isset($_SESSION['cart']) ? count($_SESSION['cart']) : 0;
$is_admin = isset($_SESSION['is_admin']) && $_SESSION['is_admin'] == 1;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>VELVET VOGUE - Shopping Cart</title>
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
            --font-serif: 'Playfair Display', serif;
            --font-sans: 'Roboto', sans-serif;
            --success-color: #28a745;
            --error-color: #d90429;
            --warning-color: #ffc107;
            --velvet-burgundy: #800020;
            --velvet-navy: #000080;
            --velvet-emerald: #50c878;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: var(--font-sans); background-color: var(--light-color); color: var(--secondary-color); line-height: 1.6; }
        .container { width: 90%; max-width: 1200px; margin: 0 auto; }
        h1, h2, h3 { font-family: var(--font-serif); color: var(--dark-color); }
        header { background-color: rgba(255, 255, 255, 0.95); backdrop-filter: blur(10px); -webkit-backdrop-filter: blur(10px); position: sticky; top: 0; z-index: 1000; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .header-container { display: flex; justify-content: space-between; align-items: center; height: 70px; }
        .logo-text { font-family: var(--font-serif); font-size: 24px; font-weight: 700; color: var(--dark-color); text-transform: uppercase; letter-spacing: 1.5px; }
        nav ul { display: flex; list-style: none; align-items: center; gap: 30px; }
        nav ul li a { text-decoration: none; color: var(--secondary-color); font-weight: 500; font-size: 16px; transition: color 0.3s ease; position: relative; padding-bottom: 5px; }
        nav ul li a:after { content: ''; position: absolute; width: 0; height: 2px; bottom: 0; left: 50%; transform: translateX(-50%); background-color: var(--primary-color); transition: width 0.3s ease; }
        nav ul li a:hover:after, nav ul li a.active:after { width: 100%; }
        nav ul li a:hover, nav ul li a.active { color: var(--dark-color); }
        .nav-icon { font-size: 20px; position: relative; }
        .nav-icon:after { display: none; }
        .icon-badge { position: absolute; top: -5px; right: -10px; background-color: var(--primary-color); color: white; border-radius: 50%; width: 18px; height: 18px; font-size: 11px; display: flex; align-items: center; justify-content: center; font-weight: 500; }
        
        .page-header { background: linear-gradient(rgba(0, 0, 0, 0.5), rgba(0, 0, 0, 0.5)), url('https://images.unsplash.com/photo-1555529669-e69e7aa0ba9a?q=80&w=2070&auto=format&fit=crop') no-repeat center center/cover; padding: 80px 0; text-align: center; color: white; }
        .page-header h1 { font-size: 3.5rem; color: white; margin-bottom: 10px; }
        .breadcrumb { display: flex; justify-content: center; list-style: none; }
        .breadcrumb li a { color: #eee; text-decoration: none; }
        .breadcrumb li:after { content: '/'; margin: 0 10px; }
        .breadcrumb li:last-child:after { content: ''; }

        .cart-section { padding: 80px 0; }
        .cart-container { 
            display: grid; 
            grid-template-columns: 2.5fr 1fr; 
            gap: 30px; 
            align-items: start; 
        }
        .cart-items {
            background: var(--white-color);
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
        }
        .cart-items-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px 0 20px;
            border-bottom: 1px solid #e0e0e0;
            margin-bottom: 20px;
        }
        .cart-items-header h2 {
            margin: 0;
        }
        .select-all {
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 500;
        }
        .select-all input {
            width: 20px;
            height: 20px;
        }
        .cart-item-card {
            display: grid;
            grid-template-columns: 30px 1fr 100px;
            align-items: center;
            gap: 20px;
            margin-bottom: 20px;
            padding-bottom: 20px;
            border-bottom: 1px solid #e0e0e0;
            transition: opacity 0.3s ease;
        }
        .cart-item-card.deselected {
            opacity: 0.6;
        }
        .product-info {
            display: flex;
            align-items: center;
            gap: 20px;
        }
        .product-info img {
            width: 100px;
            height: 120px;
            object-fit: cover;
            border-radius: 8px;
        }
        .product-details {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }
        .product-details h3 {
            font-size: 1.2rem;
            margin: 0;
        }
        .product-details span {
            font-size: 0.9rem;
            color: #777;
        }
        .product-price {
            font-size: 1.1rem;
            font-weight: 500;
        }
        .cart-item-actions {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 10px;
        }
        .quantity-controls { 
            display: flex; 
            align-items: center; 
            border: 1px solid #ddd;
            border-radius: 4px;
        }
        .quantity-btn {
            background: none;
            border: none;
            padding: 5px 10px;
            cursor: pointer;
            font-size: 1rem;
            color: var(--secondary-color);
            transition: all 0.2s ease;
        }
        .quantity-btn:hover { background-color: #e0e0e0; }
        .quantity-input-field {
            width: 40px;
            text-align: center;
            border: none;
            padding: 5px;
            -moz-appearance: textfield;
        }
        .quantity-input-field::-webkit-outer-spin-button,
        .quantity-input-field::-webkit-inner-spin-button {
            -webkit-appearance: none;
            margin: 0;
        }
        .remove-item-btn {
            background: none;
            border: none;
            color: var(--error-color);
            font-size: 1.2rem;
            cursor: pointer;
            transition: color 0.2s ease;
        }
        .remove-item-btn:hover {
            color: #b00;
        }

        .cart-summary { 
            background: var(--white-color); 
            padding: 30px; 
            border-radius: 8px; 
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            position: sticky;
            top: 90px;
        }
        .cart-summary h2 { font-size: 1.8rem; margin-bottom: 20px; }
        .summary-row { display: flex; justify-content: space-between; margin-bottom: 15px; }
        .summary-total { font-size: 1.2rem; font-weight: 700; margin-top: 20px; padding-top: 20px; border-top: 1px solid #e0e0e0; }
        .checkout-btn {
            width: 100%;
            background-color: var(--velvet-emerald);
            color: white;
            padding: 15px;
            border-radius: 8px;
            text-align: center;
            text-decoration: none;
            font-weight: 700;
            transition: background-color 0.3s;
            border: none;
            cursor: pointer;
        }
        .checkout-btn:hover {
            background-color: #3b9e5d;
        }
        .empty-cart { text-align: center; padding: 80px 0; }
        .empty-cart i { font-size: 5rem; color: var(--velvet-burgundy); margin-bottom: 20px; }
        .empty-cart h2 { font-family: var(--font-serif); font-size: 2rem; margin-bottom: 15px; }
        .empty-cart p { color: #777; margin-bottom: 30px; }
        .btn { display: inline-block; padding: 12px 30px; background-color: var(--primary-color); color: white; text-decoration: none; border-radius: 50px; font-weight: 500; font-size: 16px; transition: all 0.3s ease; border: 2px solid var(--primary-color); text-align: center; }

        footer { background-color: var(--dark-color); color: #a0a0a0; padding: 80px 0 30px; }
        .footer-container { display: grid; grid-template-columns: 2fr 1fr 1fr; gap: 50px; margin-bottom: 50px; }
        .footer-about .logo-text { color: var(--white-color); margin-bottom: 20px; }
        .footer-about p { margin-bottom: 20px; line-height: 1.7; }
        .footer-social-links a { color: #a0a0a0; font-size: 20px; text-decoration: none; margin-right: 20px; transition: color 0.3s ease; }
        .footer-social-links a:hover { color: var(--primary-color); }
        .footer-title { font-size: 1.2rem; font-weight: 700; margin-bottom: 20px; color: var(--white-color); }
        .footer-links { list-style: none; }
        .footer-links li { margin-bottom: 12px; }
        .footer-links a { color: #a0a0a0; text-decoration: none; transition: color 0.3s ease; }
        .footer-links a:hover { color: var(--primary-color); }
        .footer-bottom { text-align: center; padding-top: 30px; border-top: 1px solid #333; font-size: 14px; }
        
        @media (max-width: 992px) { .cart-container { grid-template-columns: 1fr; } .footer-container { grid-template-columns: 1fr; } }
        @media (max-width: 768px) { .header-container { flex-direction: column; height: auto; padding: 15px 0; } nav ul { margin-top: 15px; flex-wrap: wrap; justify-content: center; gap: 15px 20px; } .page-header h1 { font-size: 2.5rem; }
            .cart-summary { position: static; margin-top: 30px; }
            .cart-item-card { grid-template-columns: 30px 1fr; }
            .cart-item-actions { flex-direction: row; justify-content: space-between; width: 100%; margin-top: 15px;}
            .product-info { align-items: flex-start; }
            .product-details { text-align: left; }
        }

        .continue-shopping-btn {
            margin-top: 20px;
            text-align: center;
        }

        /* ----- Custom Dropdown Styles (New) ----- */
        .custom-dropdown-container {
            position: relative;
            display: inline-block;
            font-size: 0.9rem;
            width: 120px;
        }
        .custom-dropdown-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 8px 12px;
            border: 1px solid #ccc;
            border-radius: 4px;
            background-color: var(--white-color);
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .custom-dropdown-header:hover {
            border-color: var(--primary-color);
        }
        .custom-dropdown-header span {
            text-transform: capitalize;
        }
        .custom-dropdown-header .fa-chevron-down {
            font-size: 0.8em;
            transition: transform 0.3s ease;
        }
        .custom-dropdown-container.open .custom-dropdown-header .fa-chevron-down {
            transform: rotate(180deg);
        }
        .custom-dropdown-menu {
            position: absolute;
            top: 100%;
            left: 0;
            width: 100%;
            margin-top: 5px;
            border: 1px solid #ccc;
            border-radius: 4px;
            background-color: var(--white-color);
            box-shadow: 0 5px 10px rgba(0,0,0,0.1);
            z-index: 500;
            display: none;
            flex-direction: column;
            max-height: 200px;
            overflow-y: auto;
        }
        .custom-dropdown-container.open .custom-dropdown-menu {
            display: flex;
        }
        .custom-dropdown-menu-item {
            padding: 10px 12px;
            cursor: pointer;
            text-transform: capitalize;
        }
        .custom-dropdown-menu-item:hover, .custom-dropdown-menu-item.selected {
            background-color: #f0f0f0;
        }
        .color-option {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .color-circle {
            width: 18px;
            height: 18px;
            border-radius: 50%;
            border: 1px solid #ddd;
            display: inline-block;
        }

        /* --- Custom Checkbox/Radio for Dropdowns (New) --- */
        .custom-dropdown-menu input[type="radio"] {
            display: none;
        }
        .custom-dropdown-menu label {
            display: block;
            cursor: pointer;
            padding: 8px 12px;
            white-space: nowrap;
        }
        .custom-dropdown-menu label:hover {
            background-color: #f4f4f4;
        }
        .custom-dropdown-menu input[type="radio"]:checked + label {
            background-color: var(--primary-color);
            color: var(--white-color);
        }
    </style>
</head>
<body>
    <header>
        <div class="container header-container">
            <div class="logo">
                <span class="logo-text">VELVET VOGUE</span>
            </div>
            <nav>
                <ul>
                    <li><a href="home.php">Home</a></li>
                    <li><a href="about.php">About Us</a></li>
                    <li><a href="contact.php">Contact</a></li>
                    <li><a href="shop.php">Shop</a></li>
                    <li>
                        <a href="cart.php" class="nav-icon active">
                            <i class="fas fa-shopping-cart"></i>
                            <span class="icon-badge"><?php echo $cart_count; ?></span>
                        </a>
                    </li>
                    <li>
                        <?php if ($is_logged_in): ?>
                            <a href="profile.php" class="nav-icon"><i class="fas fa-user"></i></a>
                        <?php else: ?>
                            <a href="Account.php" class="nav-icon"><i class="fas fa-user"></i></a>
                        <?php endif; ?>
                    </li>
                </ul>
            </nav>
        </div>
    </header>

    <section class="page-header">
        <div class="container">
            <h1>Shopping Cart</h1>
            <ul class="breadcrumb">
                <li><a href="home.php">Home</a></li>
                <li><span>Cart</span></li>
            </ul>
        </div>
    </section>

    <section class="cart-section container">
        <?php if (isset($_SESSION['error_message'])): ?>
            <div style="background-color: var(--error-color); color: white; padding: 15px; border-radius: 5px; margin-bottom: 20px;">
                <?= htmlspecialchars($_SESSION['error_message']); ?>
            </div>
            <?php unset($_SESSION['error_message']); ?>
        <?php endif; ?>

        <?php if (empty($cart_items)): ?>
            <div class="empty-cart">
                <i class="fas fa-shopping-cart"></i>
                <h2>Your cart is empty</h2>
                <p>Looks like you haven't added any items to your cart yet.</p>
                <a href="shop.php" class="btn">Shop Now</a>
            </div>
        <?php else: ?>
            <div class="cart-container">
                <div class="cart-items">
                    <div class="cart-items-header">
                        <h2>My Cart (<?php echo $cart_count; ?> items)</h2>
                        <label class="select-all">
                            <input type="checkbox" id="select-all-items" checked>
                            Select All
                        </label>
                    </div>
                    <form method="POST" action="checkout.php" id="checkout-form">
                        <input type="hidden" name="action" value="checkout_selected">
                        <div id="cart-item-list">
                            <?php foreach ($cart_items as $item): ?>
                                <div class="cart-item-card" data-variation-id="<?= $item['id'] ?>" data-product-id="<?= $item['product_id'] ?>" data-price="<?= $item['price'] ?>">
                                    <input type="checkbox" name="selected_items[]" value="<?= $item['id'] ?>" checked>
                                    <div class="product-info">
                                        <img src="<?php echo $item['image_path'] ?: 'https://placehold.co/100x120'; ?>" alt="<?php echo $item['name']; ?>">
                                        <div class="product-details">
                                            <h3><?php echo $item['name']; ?></h3>
                                            <span class="product-price">Rs. <?php echo number_format($item['price'], 2); ?></span>
                                            
                                            <div class="form-group inline">
                                                <label>Size:</label>
                                                <div class="custom-dropdown-container" data-dropdown-for="size_<?= $item['id'] ?>">
                                                    <div class="custom-dropdown-header">
                                                        <span><?= $item['size'] ?></span>
                                                        <i class="fas fa-chevron-down"></i>
                                                    </div>
                                                    <div class="custom-dropdown-menu">
                                                        <?php
                                                        $sizes = array_unique(array_column($all_variations[$item['product_id']] ?? [], 'size'));
                                                        foreach ($sizes as $size): ?>
                                                            <label>
                                                                <input type="radio" name="size_<?= $item['id'] ?>" value="<?= htmlspecialchars($size) ?>" <?= $item['size'] === $size ? 'checked' : '' ?> onchange="updateVariation(this)">
                                                                <?= htmlspecialchars($size) ?>
                                                            </label>
                                                        <?php endforeach; ?>
                                                    </div>
                                                </div>
                                            </div>
                                            
                                            <div class="form-group inline">
                                                <label>Color:</label>
                                                <div class="custom-dropdown-container" data-dropdown-for="color_<?= $item['id'] ?>">
                                                    <div class="custom-dropdown-header">
                                                        <span style="display:flex; align-items:center; gap:8px;">
                                                            <span class="color-circle" style="background-color: <?= $item['color'] ?>;"></span>
                                                            <?= $item['color'] ?>
                                                        </span>
                                                        <i class="fas fa-chevron-down"></i>
                                                    </div>
                                                    <div class="custom-dropdown-menu">
                                                        <?php
                                                        $colors = array_unique(array_column($all_variations[$item['product_id']] ?? [], 'color'));
                                                        foreach ($colors as $color): ?>
                                                            <label>
                                                                <input type="radio" name="color_<?= $item['id'] ?>" value="<?= htmlspecialchars($color) ?>" <?= $item['color'] === $color ? 'checked' : '' ?> onchange="updateVariation(this)">
                                                                <span class="color-option">
                                                                    <span class="color-circle" style="background-color: <?= htmlspecialchars($color) ?>;"></span>
                                                                    <?= htmlspecialchars($color) ?>
                                                                </span>
                                                            </label>
                                                        <?php endforeach; ?>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="cart-item-actions">
                                        <div class="quantity-controls">
                                            <button type="button" class="quantity-btn" onclick="updateQuantity(<?= $item['id'] ?>, -1)">-</button>
                                            <input type="number" name="quantity[<?php echo $item['id']; ?>]" value="<?php echo $item['quantity']; ?>" min="1" class="quantity-input-field" data-variation-id="<?= $item['id'] ?>">
                                            <button type="button" class="quantity-btn" onclick="updateQuantity(<?= $item['id'] ?>, 1)">+</button>
                                        </div>
                                        <button type="button" class="remove-item-btn" onclick="showRemoveConfirmation(<?= $item['id'] ?>)">
                                            <i class="fas fa-trash-alt"></i>
                                        </button>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </form>
                    <div class="continue-shopping-btn">
                         <a href="shop.php" class="btn">Continue Shopping</a>
                    </div>
                </div>
                
                <div class="cart-summary"><br>
                    <h2>Order Summary</h2>
                    <div class="summary-row">
                        <span>Subtotal (<span id="selected-items-count">0</span> items)</span>
                        <span id="subtotal-display">Rs. 0.00</span>
                    </div>
                    <div class="summary-row">
                        <span>Shipping Fee</span>
                        <span>Free</span>
                    </div>
                    <div class="summary-row summary-total">
                        <span>Total</span>
                        <span id="total-display">Rs. 0.00</span>
                    </div>
                    <button type="button" id="proceed-to-checkout-btn" class="checkout-btn">Proceed to Checkout</button>
                </div>
            </div>
        <?php endif; ?>
    </section>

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

    <script>
        const allVariations = <?php echo json_encode($all_variations); ?>;
        const cartItems = <?php echo json_encode($cart_items); ?>;

        function updateVariation(element) {
            const row = element.closest('.cart-item-card');
            const productId = row.dataset.productId;
            const oldVariationId = row.dataset.variationId;

            const newSize = row.querySelector('input[name="size_' + oldVariationId + '"]:checked').value;
            const newColor = row.querySelector('input[name="color_' + oldVariationId + '"]:checked').value;

            const productVariations = allVariations[productId] || [];
            const newVariation = productVariations.find(v => v.size === newSize && v.color === newColor);

            if (newVariation) {
                const newVariationId = newVariation.variation_id;
                if (newVariationId != oldVariationId) {
                    const form = document.createElement('form');
                    form.method = 'POST';
                    form.action = 'cart.php';
                    
                    const actionInput = document.createElement('input');
                    actionInput.type = 'hidden';
                    actionInput.name = 'action';
                    actionInput.value = 'edit';
                    
                    const oldIdInput = document.createElement('input');
                    oldIdInput.type = 'hidden';
                    oldIdInput.name = 'old_variation_id';
                    oldIdInput.value = oldVariationId;
                    
                    const newIdInput = document.createElement('input');
                    newIdInput.type = 'hidden';
                    newIdInput.name = 'new_variation_id';
                    newIdInput.value = newVariationId;

                    form.appendChild(actionInput);
                    form.appendChild(oldIdInput);
                    form.appendChild(newIdInput);
                    
                    document.body.appendChild(form);
                    form.submit();
                }
            } else {
                alert('The selected size and color combination is not available.');
                const oldItem = cartItems.find(i => i.id == oldVariationId);
                if(oldItem) {
                    row.querySelector(`input[name="size_${oldVariationId}"][value="${oldItem.size}"]`).checked = true;
                    row.querySelector(`input[name="color_${oldVariationId}"][value="${oldItem.color}"]`).checked = true;
                }
            }
        }

        function showRemoveConfirmation(variationId) {
            if (confirm("Are you sure you want to remove this item from your cart?")) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = 'cart.php';
                
                const actionInput = document.createElement('input');
                actionInput.type = 'hidden';
                actionInput.name = 'action';
                actionInput.value = 'remove';
                
                const idInput = document.createElement('input');
                idInput.type = 'hidden';
                idInput.name = 'variation_id';
                idInput.value = variationId;

                form.appendChild(actionInput);
                form.appendChild(idInput);
                
                document.body.appendChild(form);
                form.submit();
            }
        }
        
        function updateQuantity(variationId, change) {
            const input = document.querySelector(`.quantity-input-field[data-variation-id="${variationId}"]`);
            let newQuantity = parseInt(input.value) + change;
            if (newQuantity < 1) newQuantity = 1;
            input.value = newQuantity;
            
            const event = new Event('input', { bubbles: true });
            input.dispatchEvent(event);
        }

        document.addEventListener('DOMContentLoaded', () => {
            const checkoutBtn = document.getElementById('proceed-to-checkout-btn');
            const selectAllCheckbox = document.getElementById('select-all-items');
            const itemCheckboxes = document.querySelectorAll('#cart-item-list input[type="checkbox"]');
            const cartItemsList = document.getElementById('cart-item-list');
            const subtotalDisplay = document.getElementById('subtotal-display');
            const totalDisplay = document.getElementById('total-display');
            const selectedItemsCount = document.getElementById('selected-items-count');

            function updateSummary() {
                let subtotal = 0;
                let count = 0;
                itemCheckboxes.forEach(checkbox => {
                    const card = checkbox.closest('.cart-item-card');
                    const quantityInput = card.querySelector('.quantity-input-field');
                    const price = parseFloat(card.dataset.price);

                    if (checkbox.checked) {
                        subtotal += price * parseInt(quantityInput.value);
                        count++;
                        card.classList.remove('deselected');
                    } else {
                        card.classList.add('deselected');
                    }
                });

                subtotalDisplay.textContent = `Rs. ${subtotal.toFixed(2)}`;
                totalDisplay.textContent = `Rs. ${subtotal.toFixed(2)}`;
                selectedItemsCount.textContent = count;
                
                if (count === 0) {
                    checkoutBtn.disabled = true;
                    checkoutBtn.textContent = 'Select Items to Checkout';
                } else {
                    checkoutBtn.disabled = false;
                    checkoutBtn.textContent = `Proceed to Checkout (Rs. ${subtotal.toFixed(2)})`;
                }

                if (count === itemCheckboxes.length) {
                    selectAllCheckbox.checked = true;
                    selectAllCheckbox.indeterminate = false;
                } else if (count > 0) {
                    selectAllCheckbox.checked = false;
                    selectAllCheckbox.indeterminate = true;
                } else {
                    selectAllCheckbox.checked = false;
                    selectAllCheckbox.indeterminate = false;
                }
            }

            selectAllCheckbox.addEventListener('change', (e) => {
                itemCheckboxes.forEach(checkbox => {
                    checkbox.checked = e.target.checked;
                });
                updateSummary();
            });

            itemCheckboxes.forEach(checkbox => {
                checkbox.addEventListener('change', updateSummary);
            });

            cartItemsList.addEventListener('input', (e) => {
                if (e.target.classList.contains('quantity-input-field')) {
                    updateSummary();
                }
            });

            checkoutBtn.addEventListener('click', (e) => {
                const selectedItems = Array.from(itemCheckboxes).filter(cb => cb.checked).map(cb => cb.value);
                if (selectedItems.length === 0) {
                    alert('Please select at least one item to proceed to checkout.');
                    e.preventDefault();
                } else {
                    const form = document.createElement('form');
                    form.method = 'POST';
                    form.action = 'cart.php';
                    
                    const actionInput = document.createElement('input');
                    actionInput.type = 'hidden';
                    actionInput.name = 'action';
                    actionInput.value = 'checkout_selected';
                    form.appendChild(actionInput);

                    selectedItems.forEach(id => {
                        const input = document.createElement('input');
                        input.type = 'hidden';
                        input.name = 'selected_items[]';
                        input.value = id;
                        form.appendChild(input);
                    });
                    
                    document.body.appendChild(form);
                    form.submit();
                }
            });
            
            updateSummary();

            // Corrected New logic for custom dropdowns
            document.querySelectorAll('.custom-dropdown-header').forEach(header => {
                header.addEventListener('click', function(event) {
                    event.stopPropagation();
                    const dropdownContainer = this.closest('.custom-dropdown-container');
                    
                    // Close other dropdowns
                    document.querySelectorAll('.custom-dropdown-container.open').forEach(otherDropdown => {
                        if (otherDropdown !== dropdownContainer) {
                            otherDropdown.classList.remove('open');
                        }
                    });
                    
                    // Toggle the current dropdown
                    dropdownContainer.classList.toggle('open');
                });
            });

            document.addEventListener('click', function(event) {
                document.querySelectorAll('.custom-dropdown-container.open').forEach(dropdown => {
                    dropdown.classList.remove('open');
                });
            });

            document.querySelectorAll('.custom-dropdown-menu input[type="radio"]').forEach(radio => {
                radio.addEventListener('change', function() {
                    const dropdown = this.closest('.custom-dropdown-container');
                    const headerSpan = dropdown.querySelector('.custom-dropdown-header span');
                    const labelElement = this.closest('label');
                    
                    // Update header text based on selected option
                    if (dropdown.hasAttribute('data-dropdown-for') && dropdown.getAttribute('data-dropdown-for').startsWith('color_')) {
                        const selectedColor = this.value;
                        const selectedText = labelElement.querySelector('.color-option').innerText.trim();
                        headerSpan.innerHTML = `<span class="color-circle" style="background-color: ${selectedColor};"></span>${selectedText}`;
                    } else {
                        headerSpan.innerText = labelElement.innerText.trim();
                    }

                    // Close the dropdown after selection
                    dropdown.classList.remove('open');
                });
            });
        });
    </script>
</body>
</html>