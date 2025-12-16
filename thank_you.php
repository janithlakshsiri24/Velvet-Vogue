<?php
session_start();

$conn = new mysqli("localhost", "root", "", "velvet_vouge_admin");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

if (!isset($_GET['order_id']) || !is_numeric($_GET['order_id'])) {
    header("Location: home.php");
    exit();
}

$order_id = (int)$_GET['order_id'];

// Corrected queries to use `orders.order_id` and `users.user_id`
$order_stmt = $conn->prepare("SELECT o.*, u.full_name, u.email FROM orders o
                              LEFT JOIN users u ON o.user_id = u.**user_id**
                              WHERE o.**order_id** = ?");
$order_stmt->bind_param("i", $order_id);
$order_stmt->execute();
$order_result = $order_stmt->get_result();

if ($order_result->num_rows === 0) {
    header("Location: home.php");
    exit();
}
$order = $order_result->fetch_assoc();

// Corrected JOIN condition to use `products.product_id`
$items_stmt = $conn->prepare("SELECT oi.*, p.name, p.image_path
                             FROM order_items oi
                             JOIN products p ON oi.product_id = p.**product_id**
                             WHERE oi.order_id = ?");
$items_stmt->bind_param("i", $order_id);
$items_stmt->execute();
$items_result = $items_stmt->get_result();
$order_items = $items_result->fetch_all(MYSQLI_ASSOC);

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Confirmation - VELVET VOGUE</title>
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
            --border-color: #e0e0e0;
            --success-color: #28a745;
            --font-serif: 'Playfair Display', serif;
            --font-sans: 'Roboto', sans-serif;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: var(--font-sans); background-color: var(--white-color); color: var(--secondary-color); line-height: 1.6; }
        .container { width: 90%; max-width: 1200px; margin: 0 auto; }
        h1, h2, h3 { font-family: var(--font-serif); color: var(--dark-color); }
        a { text-decoration: none; color: inherit; }

        header { background-color: rgba(255, 255, 255, 0.95); backdrop-filter: blur(10px); position: sticky; top: 0; z-index: 1000; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .header-container { display: flex; justify-content: space-between; align-items: center; height: 70px; }
        .logo-text { font-family: var(--font-serif); font-size: 24px; font-weight: 700; color: var(--dark-color); text-transform: uppercase; letter-spacing: 1.5px; }
        nav ul { display: flex; list-style: none; align-items: center; gap: 30px; }
        nav ul li a { color: var(--secondary-color); font-weight: 500; font-size: 16px; transition: color 0.3s ease; }
        nav ul li a:hover { color: var(--dark-color); }
        footer { background-color: var(--dark-color); color: #a0a0a0; padding: 80px 0 30px; margin-top: 100px; }
        .footer-container { display: grid; grid-template-columns: 2fr 1fr 1fr; gap: 50px; margin-bottom: 50px; }
        .footer-about .logo-text { color: var(--white-color); margin-bottom: 20px; }
        .footer-title { font-size: 1.2rem; margin-bottom: 20px; color: var(--white-color); }
        .footer-links { list-style: none; }
        .footer-bottom { text-align: center; padding-top: 30px; border-top: 1px solid #333; font-size: 14px; }
        
        .thank-you-section { text-align: center; padding: 80px 0; }
        .thank-you-container { max-width: 800px; margin: 0 auto; }
        .success-icon { font-size: 5rem; color: var(--success-color); margin-bottom: 20px; }
        .thank-you-container h1 { font-size: 2.8rem; margin-bottom: 15px; }
        .thank-you-container .subtitle { font-size: 1.1rem; max-width: 600px; margin: 0 auto 40px auto; }
        
        .order-summary {
            background-color: var(--light-color);
            border-radius: 8px;
            padding: 30px;
            text-align: left;
            margin-bottom: 40px;
        }
        .order-summary h2 { font-size: 2rem; margin-bottom: 20px; text-align: center; }
        .summary-details {
            display: flex;
            justify-content: space-between;
            flex-wrap: wrap;
            padding-bottom: 20px;
            margin-bottom: 20px;
            border-bottom: 1px solid var(--border-color);
            gap: 20px;
        }
        .summary-details p { margin: 0; }
        
        .order-items-list { margin-bottom: 20px; }
        .order-item {
            display: flex;
            align-items: center;
            gap: 20px;
            padding: 15px 0;
            border-bottom: 1px solid var(--border-color);
        }
        .order-item:last-child { border-bottom: none; padding-bottom: 0;}
        .item-image img { width: 70px; height: 70px; object-fit: cover; border-radius: 5px; }
        .item-details { flex-grow: 1; }
        .item-name { font-weight: 500; color: var(--dark-color); }
        .item-meta { font-size: 0.9em; color: var(--secondary-color); }
        .item-price { font-weight: 500; color: var(--dark-color); text-align: right; }

        .order-total { text-align: right; margin-top: 20px; padding-top: 20px; border-top: 2px solid var(--border-color); }
        .order-total p { font-size: 1.5rem; font-weight: bold; color: var(--dark-color); }

        .btn {
            display: inline-block;
            padding: 14px 35px;
            background-color: var(--primary-color);
            color: white;
            border: none;
            border-radius: 5px;
            font-weight: 500;
            font-size: 16px;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .btn:hover { background-color: #6a1ead; transform: translateY(-2px); }
    </style>
</head>
<body>
    <header>
        <div class="container header-container">
            <a href="home.php" class="logo-text">VELVET VOGUE</a>
            <nav>
                <ul>
                    <li><a href="home.php">Home</a></li>
                    <li><a href="shop.php">Shop</a></li>
                    <li><a href="profile.php">Account</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <main>
        <section class="thank-you-section">
            <div class="container thank-you-container">
                <div class="success-icon"><i class="fas fa-check-circle"></i></div>
                <h1>Thank You For Your Order!</h1>
                <p class="subtitle">Your order has been placed successfully. A confirmation email has been sent to <strong><?php echo htmlspecialchars($order['email']); ?></strong>.</p>

                <div class="order-summary">
                    <h2>Order Summary</h2>
                    <div class="summary-details">
                        <p><strong>Order Number:</strong> #<?php echo htmlspecialchars($order['order_id']); ?></p>
                        <p><strong>Order Date:</strong> <?php echo date('F j, Y', strtotime($order['created_at'])); ?></p>
                    </div>

                    <div class="order-items-list">
                        <?php foreach ($order_items as $item): ?>
                            <div class="order-item">
                                <div class="item-image">
                                    <img src="<?php echo htmlspecialchars($item['image_path'] ?: 'https://placehold.co/100x100/f0f0f0/ccc?text=Image'); ?>" alt="<?php echo htmlspecialchars($item['name']); ?>">
                                </div>
                                <div class="item-details">
                                    <div class="item-name"><?php echo htmlspecialchars($item['name']); ?></div>
                                    <div class="item-meta">Quantity: <?php echo $item['quantity']; ?></div>
                                </div>
                                <div class="item-price">LKR <?php echo number_format($item['price'] * $item['quantity'], 2); ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <div class="order-total">
                        <p>Total: LKR <?php echo number_format($order['total_amount'], 2); ?></p>
                    </div>
                </div>

                <a href="home.php" class="btn">Continue Shopping</a>
            </div>
        </section>
    </main>

    <footer>
        <div class="container footer-container">
            <div class="footer-about">
                <h3 class="logo-text" style="color: var(--white-color);">VELVET VOGUE</h3>
                <p>Redefining fashion with timeless elegance and contemporary style.</p>
            </div>
            <div>
                <h3 class="footer-title">Quick Links</h3>
                <ul class="footer-links" style="list-style:none; padding:0;">
                    <li><a href="home.php">Home</a></li>
                    <li><a href="shop.php">Shop</a></li>
                    <li><a href="about.php">About Us</a></li>
                </ul>
            </div>
            <div>
                <h3 class="footer-title">Customer Service</h3>
                <ul class="footer-links" style="list-style:none; padding:0;">
                    <li><a href="#">FAQs</a></li>
                    <li><a href="#">Shipping</a></li>
                    <li><a href="#">Returns</a></li>
                </ul>
            </div>
        </div>
        <div class="footer-bottom">
            <p>&copy; <?php echo date("Y"); ?> Velvet Vogue. All Rights Reserved.</p>
        </div>
    </footer>
</body>
</html>