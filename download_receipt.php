<?php
// download_receipt.php
session_start();

require 'vendor/autoload.php';

use Dompdf\Dompdf;
use Knp\Snappy\Image;

$conn = new mysqli("localhost", "root", "", "velvet_vouge_admin_1");

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$order_id = $_GET['order_id'] ?? null;
$format = $_GET['format'] ?? 'pdf';

if (!$order_id) {
    die("No order ID provided.");
}

// Fetch order details
$order_sql = "SELECT o.*, u.full_name as customer_name, bd.full_name as billing_full_name, bd.email as billing_email, bd.phone_number as billing_phone, bd.street_address, bd.city, bd.country, pd.payment_method, pd.payment_status, pd.transaction_id
              FROM orders o
              JOIN users u ON o.user_id = u.id
              JOIN billing_details bd ON o.billing_id = bd.billing_id
              JOIN payment_details pd ON o.payment_id = pd.payment_id
              WHERE o.order_id = ?";

$stmt_order = $conn->prepare($order_sql);
if (!$stmt_order) {
    die("Error preparing order query: " . $conn->error);
}
$stmt_order->bind_param("i", $order_id);
$stmt_order->execute();
$order_result = $stmt_order->get_result();
$order_details = $order_result->fetch_assoc();
$stmt_order->close();

if (!$order_details) {
    die("Order not found or you do not have permission to view it.");
}

// Fetch order items using the correct schema
$items_sql = "SELECT oi.*, p.name as product_name, p.image_path, pv.size, pv.color
              FROM order_items oi
              JOIN product_variations pv ON oi.variation_id = pv.variation_id
              JOIN products p ON pv.product_id = p.product_id
              WHERE oi.order_id = ?";
$stmt_items = $conn->prepare($items_sql);
if (!$stmt_items) {
    die("Error preparing order items query: " . $conn->error);
}
$stmt_items->bind_param("i", $order_id);
$stmt_items->execute();
$order_items = $stmt_items->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt_items->close();

$conn->close();

// Start output buffering to capture the HTML for the receipt
ob_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Receipt</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=Roboto:wght@400;500&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Roboto', sans-serif; margin: 0; padding: 20px; color: #4a4a4a; line-height: 1.6; }
        .receipt-container {
            max-width: 800px;
            margin: 0 auto;
            background-color: #f4f4f4;
            padding: 40px;
            border-radius: 12px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        .header { text-align: center; margin-bottom: 30px; }
        .header h1 { color: #28a745; font-family: 'Playfair Display', serif; margin-bottom: 10px; font-size: 2.5rem; }
        .header p { font-size: 1.1rem; }
        .info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            margin-bottom: 30px;
            padding-top: 20px;
            border-top: 1px dashed #ddd;
        }
        .info-group h3 { font-family: 'Playfair Display', serif; color: #1a1a1a; font-size: 1.4rem; margin-bottom: 15px; }
        .info-group p { margin-bottom: 8px; font-size: 1rem; }
        .items-list {
            margin-top: 30px;
            padding-top: 30px;
            border-top: 1px dashed #ddd;
        }
        .items-list h3 { font-family: 'Playfair Display', serif; color: #1a1a1a; font-size: 1.4rem; margin-bottom: 15px; }
        .item {
            display: flex;
            align-items: center;
            margin-bottom: 15px;
            padding-bottom: 15px;
            border-bottom: 1px solid #eee;
        }
        .item-img { width: 70px; height: 70px; object-fit: cover; border-radius: 4px; margin-right: 15px; }
        .item-details { flex-grow: 1; }
        .item-details h4 { font-size: 1.1rem; color: #1a1a1a; margin-bottom: 5px; }
        .item-details p { font-size: 0.9rem; color: #4a4a4a; margin: 0; }
        .item-price { font-weight: 500; color: #8a2be2; font-size: 1.1rem; }
        .total {
            display: flex;
            justify-content: space-between;
            font-size: 1.5rem;
            font-weight: 700;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 2px solid #8a2be2;
            color: #1a1a1a;
        }
        .total span:last-child { color: #8a2be2; }
    </style>
</head>
<body>
    <div class="receipt-container">
        <div class="header">
            <h1>Order Receipt</h1>
            <p>Order #<strong><?= htmlspecialchars($order_details['order_id']) ?></strong></p>
        </div>

        <div class="info-grid">
            <div class="info-group">
                <h3>Billing Information</h3>
                <p><strong>Name:</strong> <?= htmlspecialchars($order_details['billing_full_name']) ?></p>
                <p><strong>Email:</strong> <?= htmlspecialchars($order_details['billing_email']) ?></p>
                <p><strong>Phone:</strong> <?= htmlspecialchars($order_details['billing_phone']) ?></p>
                <p><strong>Address:</strong> <?= htmlspecialchars($order_details['street_address'] . ', ' . $order_details['city'] . ', ' . $order_details['country']) ?></p>
            </div>
            <div class="info-group">
                <h3>Payment Information</h3>
                <p><strong>Method:</strong> <?= htmlspecialchars($order_details['payment_method']) ?></p>
                <p><strong>Status:</strong> <?= htmlspecialchars(ucfirst($order_details['payment_status'])) ?></p>
                <?php if (!empty($order_details['transaction_id'])): ?>
                    <p><strong>Transaction ID:</strong> <?= htmlspecialchars($order_details['transaction_id']) ?></p>
                <?php endif; ?>
            </div>
        </div>

        <div class="items-list">
            <h3>Items Ordered</h3>
            <?php foreach ($order_items as $item): ?>
                <div class="item">
                    <img src="<?= htmlspecialchars($item['image_path'] ?: 'https://placehold.co/70x70/e0e0e0/4a4a4a?text=Item') ?>" alt="<?= htmlspecialchars($item['product_name']) ?>" class="item-img">
                    <div class="item-details">
                        <h4><?= htmlspecialchars($item['product_name']) ?></h4>
                        <p>Qty: <?= htmlspecialchars($item['quantity']) ?> | Size: <?= htmlspecialchars($item['size']) ?> | Color: <?= htmlspecialchars($item['color']) ?></p>
                        <p>Price at Purchase: LKR <?= number_format($item['price_at_purchase'], 2) ?></p>
                    </div>
                    <span class="item-price">LKR <?= number_format($item['quantity'] * $item['price_at_purchase'], 2) ?></span>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="total">
            <span>Grand Total</span>
            <span>LKR <?= number_format($order_details['total_amount'], 2) ?></span>
        </div>
    </div>
</body>
</html>
<?php
$html = ob_get_clean(); // Get the HTML content
$filename = "order_receipt_" . $order_id;

if ($format === 'pdf') {
    $dompdf = new Dompdf();
    $dompdf->loadHtml($html);
    $dompdf->setPaper('A4', 'portrait');
    $dompdf->render();
    $dompdf->stream($filename . ".pdf", ["Attachment" => true]);
} elseif ($format === 'png') {
    // IMPORTANT: Update the path below to your wkhtmltoimage binary
    $snappy = new Image('/usr/local/bin/wkhtmltoimage'); 
    header('Content-Type: image/png');
    header('Content-Disposition: attachment; filename="' . $filename . '.png"');
    echo $snappy->getOutputFromHtml($html);
} else {
    echo "Invalid format specified.";
}