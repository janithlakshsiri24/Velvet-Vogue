<?php
session_start(); // <-- This line is crucial and must be at the very top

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

$order_id = $_GET['order_id'] ?? null;
$order_details = null;
$billing_details = null;
$payment_details = null;
$order_items = [];
$error_message = '';

if ($order_id && isset($_SESSION['user_id'])) {
    // Fetch order details with a security check to ensure the user can only view their own order
    $order_sql = "SELECT o.*, u.full_name as customer_name, bd.full_name as billing_full_name, bd.email as billing_email, bd.phone_number as billing_phone, bd.street_address, bd.city, bd.country, pd.payment_method, pd.payment_status, pd.transaction_id
                  FROM orders o
                  JOIN users u ON o.user_id = u.id
                  LEFT JOIN billing_details bd ON o.billing_id = bd.billing_id
                  LEFT JOIN payment_details pd ON o.payment_id = pd.payment_id
                  WHERE o.order_id = ? AND o.user_id = ?";

    $stmt_order = $conn->prepare($order_sql);
    if ($stmt_order) {
        $stmt_order->bind_param("ii", $order_id, $_SESSION['user_id']);
        $stmt_order->execute();
        $order_result = $stmt_order->get_result();
        $order_details = $order_result->fetch_assoc();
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

        // Assigning fetched details to variables
        $billing_details = [
            'full_name' => $order_details['billing_full_name'],
            'email' => $order_details['billing_email'],
            'phone_number' => $order_details['billing_phone'],
            'street_address' => $order_details['street_address'],
            'city' => $order_details['city'],
            'country' => $order_details['country']
        ];
        $payment_details = [
            'payment_method' => $order_details['payment_method'],
            'payment_status' => $order_details['payment_status'],
            'transaction_id' => $order_details['transaction_id']
        ];
    } else {
        $error_message = "Order not found or you do not have permission to view it.";
    }
} else {
    $error_message = "No order ID or user ID provided.";
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>VELVET VOGUE - Order Confirmation</title>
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
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: var(--font-sans); background-color: var(--light-color); color: var(--secondary-color); line-height: 1.6; }
        .container { width: 90%; max-width: 1200px; margin: 0 auto; }
        h1, h2, h3 { font-family: var(--font-serif); color: var(--dark-color); }
        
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

        /* Order Confirmation Specific Styles */
        .receipt-section { padding: 60px 0; background-color: var(--white-color); }
        .receipt-card { background-color: var(--light-color); padding: 40px; border-radius: 12px; box-shadow: 0 10px 30px rgba(0,0,0,0.08); max-width: 800px; margin: 0 auto; }
        .receipt-header { text-align: center; margin-bottom: 20px; }
        .receipt-icon { font-size: 4rem; color: var(--success-color); margin-bottom: 25px; }
        .receipt-header h2 { font-size: 2.5rem; color: var(--success-color); }
        .receipt-header p { font-size: 1.1rem; color: var(--secondary-color); }
        
        .info-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 30px; margin-top: 30px; padding-top: 30px; border-top: 1px dashed #ddd; }
        .info-group h3 { font-size: 1.4rem; color: var(--dark-color); margin-bottom: 10px; }
        .info-group p { font-size: 1rem; margin-bottom: 5px; }
        .info-group i { color: var(--primary-color); width: 25px; text-align: center; }

        .items-table { width: 100%; border-collapse: collapse; margin-top: 30px; }
        .items-table th, .items-table td { padding: 15px; text-align: left; border-bottom: 1px solid #ddd; }
        .items-table th { background-color: #e0e0e0; font-weight: 500; }
        .items-table tr:last-child td { border-bottom: none; }
        .item-row img { width: 60px; height: 60px; object-fit: cover; border-radius: 4px; vertical-align: middle; margin-right: 10px; }
        .item-details h4 { margin: 0; font-size: 1.1rem; }
        .item-details p { margin: 0; font-size: 0.9rem; color: var(--secondary-color); }

        .totals-section { width: 100%; max-width: 300px; margin-top: 20px; float: right; }
        .totals-row { display: flex; justify-content: space-between; padding: 10px 0; border-bottom: 1px dashed #ddd; }
        .totals-row:last-child { border-bottom: 2px solid var(--primary-color); font-weight: 700; font-size: 1.2rem; }
        .totals-row span:last-child { color: var(--dark-color); }
        .totals-row.grand-total span:last-child { color: var(--primary-color); }

        .actions { text-align: center; padding-top: 20px; clear: both; }
        .btn { display: inline-block; padding: 12px 25px; margin: 10px; font-weight: 500; text-decoration: none; border-radius: 50px; transition: all 0.3s ease; }
        .btn-primary { background-color: var(--primary-color); color: var(--white-color); border: 2px solid var(--primary-color); }
        .btn-primary:hover { background-color: transparent; color: var(--primary-color); }
        .btn-secondary { background-color: transparent; color: var(--secondary-color); border: 2px solid var(--secondary-color); }
        .btn-secondary:hover { background-color: var(--secondary-color); color: var(--white-color); }
        
        /* Modal for Export Preview */
        .modal { display: none; position: fixed; z-index: 1001; left: 0; top: 0; width: 100%; height: 100%; overflow: auto; background-color: rgba(0,0,0,0.6); }
        .modal-content { background-color: #fefefe; margin: 5% auto; padding: 20px; border: 1px solid #888; width: 80%; max-width: 700px; border-radius: 10px; position: relative; }
        .close-btn { color: #aaa; float: right; font-size: 28px; font-weight: bold; }
        .close-btn:hover, .close-btn:focus { color: black; text-decoration: none; cursor: pointer; }
        .modal-preview { margin-top: 20px; text-align: center; }
        #preview-image { max-width: 100%; height: auto; border: 1px solid #ddd; }
        
        @media (max-width: 768px) {
            .info-grid { grid-template-columns: 1fr; }
            .totals-section { float: none; margin: 20px auto 0; }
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
        .footer-bottom {
            text-align: center;
            padding-top: 30px;
            border-top: 1px solid #333;
            font-size: 14px;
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
                        <li><a href="categories.php">Categories</a></li>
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
            <h1>Order Confirmation</h1>
            <ul class="breadcrumb">
                <li><a href="home.php">Home</a></li>
                <li><a href="shop.php">Shop</a></li>
                <li><span>Order Confirmation</span></li>
            </ul>
        </div>
    </section>

    <main class="receipt-section container">
        <?php if ($error_message): ?>
            <div class="error-message-box">
                <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error_message); ?>
            </div>
            <a href="shop.php" class="btn btn-primary">Continue Shopping</a>
        <?php elseif ($order_details): ?>
            <div class="receipt-card" id="receiptCard">
                <div class="receipt-header">
                    <i class="fas fa-check-circle receipt-icon"></i>
                    <h2>Order Confirmed!</h2>
                    <p>Thank you for your purchase, <strong><?php echo htmlspecialchars($order_details['customer_name']); ?></strong>!</p>
                    <p>Your order #<strong><?php echo htmlspecialchars($order_details['order_id']); ?></strong> has been placed.</p>
                    <p>You will receive an email confirmation shortly.</p>
                </div>

                <div class="info-grid">
                    <div class="info-group">
                        <h3>Billing Information</h3>
                        <?php if ($billing_details): ?>
                            <p><i class="fas fa-user"></i> <strong>Name:</strong> <?php echo htmlspecialchars($billing_details['full_name']); ?></p>
                            <p><i class="fas fa-envelope"></i> <strong>Email:</strong> <?php echo htmlspecialchars($billing_details['email']); ?></p>
                            <p><i class="fas fa-phone"></i> <strong>Phone:</strong> <?php echo htmlspecialchars($billing_details['phone_number']); ?></p>
                            <p><i class="fas fa-map-marker-alt"></i> <strong>Address:</strong> <?php echo htmlspecialchars($billing_details['street_address'] . ', ' . $billing_details['city'] . ', ' . $billing_details['country']); ?></p>
                        <?php else: ?>
                            <p>Billing details not found.</p>
                        <?php endif; ?>
                    </div>
                    <div class="info-group">
                        <h3>Payment Details</h3>
                        <?php if ($payment_details): ?>
                            <p><i class="fas fa-credit-card"></i> <strong>Method:</strong> <?php echo htmlspecialchars($payment_details['payment_method']); ?></p>
                            <p><i class="fas fa-info-circle"></i> <strong>Status:</strong> <span style="color: <?php echo ($payment_details['payment_status'] == 'completed') ? 'var(--success-color)' : 'orange'; ?>; font-weight: 500;"><?php echo ucfirst(htmlspecialchars($payment_details['payment_status'])); ?></span></p>
                            <p><i class="fas fa-receipt"></i> <strong>Order Date:</strong> <?php echo htmlspecialchars(date('M d, Y', strtotime($order_details['created_at']))); ?></p>
                            <?php if (!empty($payment_details['transaction_id'])): ?>
                                <p><i class="fas fa-id-badge"></i> <strong>Transaction ID:</strong> <?php echo htmlspecialchars($payment_details['transaction_id']); ?></p>
                            <?php endif; ?>
                        <?php else: ?>
                            <p>Payment details not found.</p>
                        <?php endif; ?>
                    </div>
                </div><br>

                <div class="items-list">
                    <h3>Order Summary</h3>
                    <table class="items-table">
                        <thead>
                            <tr>
                                <th>Item</th>
                                <th>Price</th>
                                <th>Qty</th>
                                <th>Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $subtotal = 0;
                            foreach ($order_items as $item):
                                $item_subtotal = $item['price_at_purchase'] * $item['quantity'];
                                $subtotal += $item_subtotal;
                            ?>
                                <tr class="item-row">
                                    <td>
                                        <img src="<?= htmlspecialchars($item['image_path'] ?: 'https://placehold.co/70x70/e0e0e0/4a4a4a?text=Item') ?>" alt="<?= htmlspecialchars($item['product_name']) ?>">
                                        <div class="item-details">
                                            <h4><?= htmlspecialchars($item['product_name']) ?></h4>
                                            <p>Size: <?= htmlspecialchars($item['size']) ?>, Color: <?= htmlspecialchars($item['color']) ?></p>
                                        </div>
                                    </td>
                                    <td>LKR <?= number_format($item['price_at_purchase'], 2) ?></td>
                                    <td><?= htmlspecialchars($item['quantity']) ?></td>
                                    <td>LKR <?= number_format($item_subtotal, 2) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div class="totals-section">
                    <div class="totals-row">
                        <span>Subtotal:</span>
                        <span>LKR <?= number_format($subtotal, 2) ?></span>
                    </div>
                    <div class="totals-row">
                        <span>Shipping:</span>
                        <span>LKR <?= number_format($order_details['shipping_amount'] ?? 0, 2) ?></span>
                    </div>
                    <div class="totals-row">
                        <span>Tax:</span>
                        <span>LKR <?= number_format($order_details['tax_amount'] ?? 0, 2) ?></span>
                    </div>
                    <div class="totals-row grand-total">
                        <span>Grand Total:</span>
                        <span>LKR <?= number_format($order_details['total_amount'], 2) ?></span>
                    </div>
                </div>

                <div class="actions">
                    <button id="trackOrderBtn" class="btn btn-primary">
                        <i class="fas fa-truck"></i> Track Order
                    </button>
                    <a href="shop.php" class="btn btn-secondary">
                        <i class="fas fa-shopping-bag"></i> Continue Shopping
                    </a>
                    <button id="downloadPdfBtn" class="btn btn-secondary">
                        <i class="fas fa-file-pdf"></i> Download PDF
                    </button>
                    <button id="downloadImgBtn" class="btn btn-secondary">
                        <i class="fas fa-image"></i> Save as Image
                    </button>
                </div>
            </div>
        <?php endif; ?>
    </main>
    
    <div id="exportModal" class="modal">
        <div class="modal-content">
            <span class="close-btn">&times;</span>
            <div class="modal-preview">
                <h3>Preview</h3>
                <img id="preview-image" src="" alt="Receipt Preview">
            </div>
            <div class="actions">
                <button id="confirmDownloadBtn" class="btn btn-primary">Download</button>
            </div>
        </div>
    </div>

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
                        <li><a href="contact.php">Contact</a></li>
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

    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.9.3/html2pdf.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const receiptCard = document.querySelector('.receipt-card');
            const modal = document.getElementById('exportModal');
            const previewImage = document.getElementById('preview-image');
            const closeBtn = document.querySelector('.close-btn');
            const downloadPdfBtn = document.getElementById('downloadPdfBtn');
            const downloadImgBtn = document.getElementById('downloadImgBtn');
            const confirmDownloadBtn = document.getElementById('confirmDownloadBtn');
            const trackOrderBtn = document.getElementById('trackOrderBtn');

            let exportFormat = '';
            
            const brandFooter = `
                <div style="text-align: center; margin-top: 20px; font-size: 12px; color: #888;">
                    VELVET VOGUE | Order ID: <?= htmlspecialchars($order_details['order_id'] ?? 'N/A') ?> | Date: <?= htmlspecialchars(date('M d, Y')) ?>
                </div>
            `;

            function openModal(format, dataUrl) {
                previewImage.src = dataUrl;
                exportFormat = format;
                modal.style.display = 'block';
            }

            function generateExportCanvas() {
                return new Promise(resolve => {
                    const receiptCardClone = receiptCard.cloneNode(true);
                    
                    const actionsDiv = receiptCardClone.querySelector('.actions');
                    if (actionsDiv) {
                        actionsDiv.style.display = 'none';
                    }

                    receiptCardClone.style.position = 'absolute';
                    receiptCardClone.style.left = '-9999px';
                    document.body.appendChild(receiptCardClone);

                    html2canvas(receiptCardClone, { scale: 2 }).then(canvas => {
                        document.body.removeChild(receiptCardClone);
                        resolve(canvas);
                    });
                });
            }

            downloadImgBtn.addEventListener('click', () => {
                generateExportCanvas().then(canvas => {
                    const dataUrl = canvas.toDataURL('image/png');
                    openModal('png', dataUrl);
                });
            });

            downloadPdfBtn.addEventListener('click', () => {
                generateExportCanvas().then(canvas => {
                    const dataUrl = canvas.toDataURL('image/png');
                    openModal('pdf', dataUrl);
                });
            });

            confirmDownloadBtn.addEventListener('click', () => {
                if (exportFormat === 'png') {
                    const link = document.createElement('a');
                    link.href = previewImage.src;
                    link.download = 'VelvetVogue_Receipt_<?= htmlspecialchars($order_details['order_id'] ?? 'N/A') ?>.png';
                    document.body.appendChild(link);
                    link.click();
                    document.body.removeChild(link);
                } else if (exportFormat === 'pdf') {
                    const elementForPdf = document.createElement('div');
                    elementForPdf.innerHTML = receiptCard.innerHTML + brandFooter;
                    const actionsDivInPdfElement = elementForPdf.querySelector('.actions');
                    if (actionsDivInPdfElement) {
                        actionsDivInPdfElement.style.display = 'none';
                    }
                    html2pdf().from(elementForPdf).save('VelvetVogue_Receipt_<?= htmlspecialchars($order_details['order_id'] ?? 'N/A') ?>.pdf');
                }
                modal.style.display = 'none';
            });
            
            closeBtn.addEventListener('click', () => {
                modal.style.display = 'none';
            });
            
            window.addEventListener('click', (event) => {
                if (event.target === modal) {
                    modal.style.display = 'none';
                }
            });

            // Corrected redirection for the "Track Order" button
            trackOrderBtn.addEventListener('click', () => {
                window.location.href = `order_tracking.php?order_id=<?= htmlspecialchars($order_id) ?>`;
            });
        });
    </script>
</body>
</html>