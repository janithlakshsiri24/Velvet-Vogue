<?php
session_start();

// Redirect if user is not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: Account.php");
    exit();
}

$conn = new mysqli("localhost", "root", "", "velvet_vouge_admin_1");

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Handle logout action
if (isset($_GET['action']) && $_GET['action'] == 'logout') {
    $_SESSION = array();
    session_destroy();
    header("Location: home.php");
    exit();
}

$is_logged_in = isset($_SESSION['user_id']);
$cart_count = isset($_SESSION['cart']) ? count($_SESSION['cart']) : 0;
$is_admin = isset($_SESSION['is_admin']) && $_SESSION['is_admin'] == 1;
$user_id = $_SESSION['user_id'] ?? null;

$order_id = $_GET['order_id'] ?? null;
$order_details = null;
$order_items = [];
$error_message = '';

if ($order_id) {
    // Fetch order details with a security check to ensure the user can only view their own order
    $order_sql = "SELECT o.*, u.full_name as customer_name, bd.full_name as billing_full_name, bd.email as billing_email, bd.phone_number as billing_phone, bd.street_address, bd.city, bd.country, pd.payment_method, pd.payment_status, pd.transaction_id
                  FROM orders o
                  LEFT JOIN users u ON o.user_id = u.id
                  LEFT JOIN billing_details bd ON o.billing_id = bd.billing_id
                  LEFT JOIN payment_details pd ON o.payment_id = pd.payment_id
                  WHERE o.order_id = ? AND o.user_id = ?";

    $stmt_order = $conn->prepare($order_sql);
    if ($stmt_order) {
        $stmt_order->bind_param("ii", $order_id, $user_id);
        $stmt_order->execute();
        $order_details = $stmt_order->get_result()->fetch_assoc();
        $stmt_order->close();
    } else {
        $error_message = "Error preparing order query: " . $conn->error;
    }

    if ($order_details) {
        // Fetch order items using the correct schema
        $items_sql = "SELECT oi.*, p.name as product_name, p.image_path, pv.size, pv.color
                      FROM order_items oi
                      JOIN product_variations pv ON oi.variation_id = pv.variation_id
                      JOIN products p ON pv.product_id = p.product_id
                      WHERE oi.order_id = ?";
        $stmt_items = $conn->prepare($items_sql);
        if ($stmt_items) {
            $stmt_items->bind_param("i", $order_id);
            $stmt_items->execute();
            $order_items = $stmt_items->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmt_items->close();
        } else {
            $error_message .= " Error preparing order items query: " . $conn->error;
        }
    } else {
        $error_message = "Order not found or you do not have permission to view it.";
    }
} else {
    $error_message = "No order ID provided.";
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>VELVET VOGUE - Track Order</title>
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
        .logout-btn { color: #dc3545 !important; font-size: 1.2rem; transition: color 0.3s ease; }
        .logout-btn:hover { color: var(--primary-color) !important; }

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

        /* Order Tracking Specific Styles */
        .order-tracking-section { padding: 60px 0; }
        .order-details-container { max-width: 800px; margin: 0 auto; background: var(--white-color); padding: 40px; border-radius: 12px; box-shadow: 0 5px 20px rgba(0,0,0,0.08); }
        .order-details-header { text-align: center; margin-bottom: 30px; border-bottom: 1px solid #ddd; padding-bottom: 20px; }
        .order-details-header h2 { font-size: 2.5rem; color: var(--dark-color); margin-bottom: 10px; }
        .order-details-header p { font-size: 1.1rem; color: var(--secondary-color); }
        .order-summary-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 30px; margin-bottom: 30px; }
        .order-summary-grid > div { padding: 20px; background-color: var(--light-color); border-radius: 8px; }
        .order-summary-grid h3 { font-size: 1.4rem; margin-bottom: 15px; }
        .order-summary-grid p { margin-bottom: 8px; }
        .order-items-list h3 { font-size: 1.4rem; margin-bottom: 15px; border-bottom: 1px solid #ddd; padding-bottom: 10px; }
        .order-item { display: flex; align-items: center; padding-bottom: 15px; margin-bottom: 15px; border-bottom: 1px dashed #eee; }
        .order-item:last-child { border-bottom: none; margin-bottom: 0; padding-bottom: 0; }
        .order-item-img { width: 70px; height: 70px; object-fit: cover; border-radius: 4px; margin-right: 15px; }
        .item-details { flex-grow: 1; }
        .item-details h4 { font-size: 1.1rem; color: var(--dark-color); }
        .item-details p { font-size: 0.9rem; color: var(--secondary-color); }
        .item-price { font-weight: 500; color: var(--primary-color); font-size: 1.1rem; }
        .order-total { display: flex; justify-content: space-between; margin-top: 20px; padding-top: 20px; border-top: 2px solid var(--primary-color); font-size: 1.5rem; font-weight: 700; }
        .order-total span:last-child { color: var(--primary-color); }
        .tracking-status { display: flex; align-items: center; justify-content: center; gap: 10px; background-color: var(--info-color); color: white; padding: 10px 20px; border-radius: 50px; margin-top: 30px; }
        .tracking-status i { font-size: 1.2rem; }
        .status-badge { padding: 5px 10px; border-radius: 5px; font-size: 0.85em; font-weight: 500; }
        .status-pending { background-color: var(--warning-color); color: #333; }
        .status-processing { background-color: var(--info-color); color: white; }
        .status-shipped { background-color: var(--primary-color); color: white; }
        .status-delivered { background-color: var(--success-color); color: white; }
        .status-cancelled { background-color: var(--danger-color); color: white; }
        .status-completed { background-color: var(--success-color); color: white; } /* For payment status */
        .status-failed { background-color: var(--danger-color); color: white; } /* For payment status */
        .error-message-box {
            background-color: var(--error-color);
            color: white;
            padding: 20px;
            border-radius: 8px;
            max-width: 600px;
            margin: 50px auto;
            font-size: 1.2rem;
            text-align: center;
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

        @media (max-width: 992px) {
            .order-summary-grid {
                grid-template-columns: 1fr;
            }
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
            .page-header h1 {
                font-size: 2.5rem;
            }
            .order-details-container {
                padding: 20px;
            }
            .order-details-header h2 {
                font-size: 2rem;
            }
            .order-details-header p {
                font-size: 1rem;
            }
            .order-summary-grid h3 {
                font-size: 1.2rem;
            }
            .order-summary-grid p {
                font-size: 0.9rem;
            }
            .order-item-img {
                width: 50px;
                height: 50px;
            }
            .item-details h4 {
                font-size: 1rem;
            }
            .item-details p {
                font-size: 0.85rem;
            }
            .order-total {
                font-size: 1.2rem;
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
                        <li><a href="home.php">Home</a></li>
                        <li><a href="shop.php">Shop</a></li>
                        <li><a href="categories.php">Categories</a></li>
                        <li><a href="blog.php">Blog</a></li>
                        <li><a href="about.php">About</a></li>
                        <li><a href="contact.php">Contact</a></li>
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

    <section class="page-header">
        <div class="container">
            <h1>Track Order</h1>
            <ul class="breadcrumb">
                <li><a href="home.php">Home</a></li>
                <li><span>Track Order</span></li>
            </ul>
        </div>
    </section>

    <main class="order-tracking-section container">
        <?php if ($error_message): ?>
            <div class="error-message-box">
                <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error_message); ?>
            </div>
        <?php elseif ($order_details): ?>
            <div class="order-details-container">
                <div class="order-details-header">
                    <h2>Order #<?php echo htmlspecialchars($order_details['order_id']); ?></h2>
                    <p>Order placed on <?php echo htmlspecialchars(date('F j, Y', strtotime($order_details['created_at']))); ?></p>
                    <div class="tracking-status">
                        <i class="fas fa-shipping-fast"></i>
                        <span>Order Status: <?= ucfirst(htmlspecialchars($order_details['order_status'])) ?></span>
                    </div>
                </div>

                <div class="order-summary-grid">
                    <div>
                        <h3>Customer Information</h3>
                        <p><strong>Name:</strong> <?= htmlspecialchars($order_details['customer_name'] ?? 'N/A') ?></p>
                        <p><strong>Email:</strong> <?= htmlspecialchars($order_details['billing_email'] ?? 'N/A') ?></p>
                        <p><strong>Phone:</strong> <?= htmlspecialchars($order_details['billing_phone'] ?? 'N/A') ?></p>
                    </div>
                    <div>
                        <h3>Shipping Details</h3>
                        <p><strong>Address:</strong> <?= htmlspecialchars($order_details['street_address'] ?? 'N/A') ?></p>
                        <p><strong>City:</strong> <?= htmlspecialchars($order_details['city'] ?? 'N/A') ?></p>
                        <p><strong>Country:</strong> <?= htmlspecialchars($order_details['country'] ?? 'N/A') ?></p>
                    </div>
                </div>

                <div class="order-items-list">
                    <h3>Items in Order</h3>
                    <?php foreach ($order_items as $item): ?>
                        <div class="order-item">
                            <img src="<?= htmlspecialchars($item['image_path'] ?? 'https://placehold.co/70x70') ?>" alt="<?= htmlspecialchars($item['product_name'] ?? 'Item') ?>" class="order-item-img">
                            <div class="item-details">
                                <h4><?php echo htmlspecialchars($item['product_name']); ?></h4>
                                <p>Qty: <?php echo htmlspecialchars($item['quantity']); ?> | Size: <?php echo htmlspecialchars($item['size']); ?> | Color: <?php echo htmlspecialchars($item['color']); ?></p>
                                <p>Price at Purchase: LKR <?php echo number_format($item['price_at_purchase'], 2); ?></p>
                            </div>
                            <span class="item-price">LKR <?php echo number_format($item['quantity'] * $item['price_at_purchase'], 2); ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="order-total">
                    <span>Order Total:</span>
                    <span>LKR <?= number_format($order_details['total_amount'], 2) ?></span>
                </div>
                
                <div style="text-align: center; margin-top: 40px;">
                    <a href="profile.php" class="btn">Return to Profile</a>
                </div>
            </div>
        <?php else: ?>
            <div class="error-message-box">
                <i class="fas fa-exclamation-circle"></i> Order details not found or you do not have permission to view this order.
            </div>
            <div style="text-align: center; margin-top: 20px;">
                <a href="profile.php" class="btn">Return to Profile</a>
            </div>
        <?php endif; ?>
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
                        <li><a href="shop.php">Shop</a></li>
                        <li><a href="about.php">About Us</a></li>
                        <li><a href="blog.php">Blog</a></li>
                        <li><a href="contact.php">Contact</a></li>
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
</body>
</html>