<?php 
ini_set('display_errors', 1); 
error_reporting(E_ALL); 

session_start(); 

// Redirect if user is not logged in 
if (!isset($_SESSION['user_id'])) { 
    header("Location: Account.php?redirect=checkout.php"); 
    exit(); 
} 

// Handle removing a coupon 
if (isset($_GET['action']) && $_GET['action'] == 'remove_coupon') { 
    unset($_SESSION['coupon']); 
    $_SESSION['success_message'] = "Coupon removed."; 
    header("Location: checkout.php"); 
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

// Handle "Buy Now" request: Clear the cart and add the single item 
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['buy_now'])) { 
    $variation_id = isset($_GET['variation_id']) ? (int)$_GET['variation_id'] : 0; 
    $quantity = isset($_GET['quantity']) ? max(1, (int)$_GET['quantity']) : 1; 
     
    if ($variation_id > 0) { 
        $_SESSION['cart'] = [$variation_id => $quantity]; 
    } 
} 

// Handle Coupon Application 
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['apply_coupon'])) { 
    $coupon_code = trim($conn->real_escape_string($_POST['coupon_code'])); 
     
    $coupon_sql = "SELECT * FROM discount_codes WHERE code = ? AND (expiry_date IS NULL OR expiry_date >= CURDATE())"; 
    $stmt_coupon = $conn->prepare($coupon_sql); 
    $stmt_coupon->bind_param("s", $coupon_code); 
    $stmt_coupon->execute(); 
    $coupon_result = $stmt_coupon->get_result(); 
    $coupon_details = $coupon_result->fetch_assoc(); 
    $stmt_coupon->close(); 

    if ($coupon_details) { 
        $_SESSION['coupon'] = [ 
            'code' => $coupon_details['code'], 
            'type' => $coupon_details['type'], 
            'value' => $coupon_details['value'] 
        ]; 
        $_SESSION['success_message'] = "Coupon code '{$coupon_code}' applied successfully!"; 
    } else { 
        unset($_SESSION['coupon']); 
        $_SESSION['error_message'] = "Invalid or expired coupon code."; 
    } 
     
    header("Location: checkout.php"); 
    exit(); 
} 

// Check for selected items from cart.php to populate checkout 
$checkout_items = []; 
$total_amount = 0; 
$checkout_variation_ids = []; 

if (isset($_SESSION['checkout_items']) && !empty($_SESSION['checkout_items'])) { 
    $checkout_variation_ids = $_SESSION['checkout_items']; 
} elseif (isset($_SESSION['cart']) && !empty($_SESSION['cart'])) { 
    $checkout_variation_ids = array_keys($_SESSION['cart']); 
} 

// Fetch user details to pre-fill the form 
$user_details = null; 
if (isset($_SESSION['user_id'])) { 
    $user_id = $_SESSION['user_id']; 
    $user_sql = "SELECT full_name, email, phone_number, shipping_address, town_city, zip_code FROM users WHERE id = ?"; 
    $stmt_user = $conn->prepare($user_sql); 
    $stmt_user->bind_param("i", $user_id); 
    $stmt_user->execute(); 
    $user_result = $stmt_user->get_result(); 
    $user_details = $user_result->fetch_assoc(); 
    $stmt_user->close(); 
} 

// Fetch only the selected items from the database 
if (!empty($checkout_variation_ids)) { 
    $in_clause = implode(',', array_map('intval', $checkout_variation_ids)); 
     
    $sql = "SELECT p.product_id, p.name AS product_name, p.image_path, p.price, p.discount_percentage, 
                   pv.variation_id, pv.size, pv.color 
            FROM product_variations pv 
            JOIN products p ON pv.product_id = p.product_id 
            WHERE pv.variation_id IN ($in_clause)"; 
     
    $result = $conn->query($sql); 

    if ($result && $result->num_rows > 0) { 
        while ($item_data = $result->fetch_assoc()) { 
            $quantity = $_SESSION['cart'][$item_data['variation_id']] ?? 1; 
             
            $final_price = $item_data['price'] * (1 - ($item_data['discount_percentage'] / 100)); 
            $subtotal = $final_price * $quantity; 
             
            $checkout_items[] = [ 
                'id' => $item_data['variation_id'], 
                'product_id' => $item_data['product_id'], 
                'name' => htmlspecialchars_decode($item_data['product_name']), 
                'size' => htmlspecialchars($item_data['size']), 
                'color' => htmlspecialchars($item_data['color']), 
                'price' => $final_price, 
                'image_path' => htmlspecialchars($item_data['image_path']), 
                'quantity' => $quantity, 
                'subtotal' => $subtotal 
            ]; 
            $total_amount += $subtotal; 
        } 
    } 
} 

// Calculate totals with shipping fee 
$shipping_fee = 400.00; // Standard shipping fee for Sri Lanka (LKR) 
$subtotal_with_shipping = $total_amount + $shipping_fee; 
$discount_amount = 0; 
$final_total = $subtotal_with_shipping; 

if (isset($_SESSION['coupon'])) { 
    $coupon = $_SESSION['coupon']; 
    if ($coupon['type'] === 'percentage') { 
        $discount_amount = $total_amount * ($coupon['value'] / 100); 
    } elseif ($coupon['type'] === 'fixed') { 
        $discount_amount = $coupon['value']; 
    } 
    $discount_amount = min($subtotal_with_shipping, $discount_amount); 
    $final_total = $subtotal_with_shipping - $discount_amount; 
    if ($final_total < 0) { 
        $final_total = 0; 
    } 
} 

// Handle "Place Order" submission 
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['place_order'])) { 
    $full_name = $conn->real_escape_string($_POST['full_name']); 
    $email = $conn->real_escape_string($_POST['email']); 
    $phone_number = $conn->real_escape_string($_POST['phone_number']); 
    $street_address = $conn->real_escape_string($_POST['street_address']); 
    $city = $conn->real_escape_string($_POST['city']); 
    $country = "Sri Lanka"; 
    $payment_method_type = $conn->real_escape_string($_POST['payment_method']); 
     
    $transaction_id = 'ORD_' . uniqid(); 
    $payment_status = 'pending'; 

    $user_id = $_SESSION['user_id']; 
     
    $conn->begin_transaction(); 

    try { 
        $billing_sql = "INSERT INTO billing_details (user_id, full_name, email, phone_number, street_address, city, country) VALUES (?, ?, ?, ?, ?, ?, ?)"; 
        $stmt_billing = $conn->prepare($billing_sql); 
        if (!$stmt_billing) throw new Exception("Billing details prepare failed: " . $conn->error); 
        $stmt_billing->bind_param("issssss", $user_id, $full_name, $email, $phone_number, $street_address, $city, $country); 
        if (!$stmt_billing->execute()) throw new Exception("Billing details execute failed: " . $stmt_billing->error); 
        $billing_id = $conn->insert_id; 
        $stmt_billing->close(); 

        $order_sql = "INSERT INTO orders (user_id, billing_id, total_amount, order_status, created_at) VALUES (?, ?, ?, ?, NOW())"; 
        $stmt_order = $conn->prepare($order_sql); 
        if (!$stmt_order) throw new Exception("Order prepare failed: " . $conn->error); 
        $stmt_order->bind_param("iids", $user_id, $billing_id, $final_total, $payment_status); 
        if (!$stmt_order->execute()) throw new Exception("Order execute failed: " . $stmt_order->error); 
        $order_id = $conn->insert_id; 
        $stmt_order->close(); 
         
        $payment_sql = "INSERT INTO payment_details (order_id, payment_method, payment_status, transaction_id, created_at) VALUES (?, ?, ?, ?, NOW())"; 
        $stmt_payment = $conn->prepare($payment_sql); 
        if (!$stmt_payment) throw new Exception("Payment details prepare failed: " . $conn->error); 
        $stmt_payment->bind_param("isss", $order_id, $payment_method_type, $payment_status, $transaction_id); 
        if (!$stmt_payment->execute()) throw new Exception("Payment details execute failed: " . $stmt_payment->error); 
        $payment_id = $conn->insert_id; 
        $stmt_payment->close(); 

        $update_order_sql = "UPDATE orders SET payment_id = ?, order_status = ? WHERE order_id = ?"; 
        $stmt_update_order = $conn->prepare($update_order_sql); 
        if (!$stmt_update_order) throw new Exception("Update order prepare failed: " . $conn->error); 
        $stmt_update_order->bind_param("isi", $payment_id, $payment_status, $order_id); 
        if (!$stmt_update_order->execute()) throw new Exception("Update order execute failed: " . $stmt_update_order->error); 
        $stmt_update_order->close(); 

        $order_item_sql = "INSERT INTO order_items (order_id, product_id, variation_id, quantity, price_at_purchase) VALUES (?, ?, ?, ?, ?)"; 
        $stmt_item = $conn->prepare($order_item_sql); 
        if (!$stmt_item) throw new Exception("Order item prepare failed: " . $conn->error); 
         
        foreach ($checkout_items as $item) { 
            $product_id = $item['product_id']; 
            $variation_id = $item['id']; 
            $quantity = $item['quantity']; 
            $price_at_purchase = $item['price']; 

            $stmt_item->bind_param("iiiid", $order_id, $product_id, $variation_id, $quantity, $price_at_purchase); 
            if (!$stmt_item->execute()) throw new Exception("Order item execute failed: " . $stmt_item->error); 
        } 
        $stmt_item->close(); 

        $conn->commit(); 
        unset($_SESSION['cart']); 
        unset($_SESSION['checkout_items']); 
        unset($_SESSION['coupon']); 
        $_SESSION['success_message'] = "Your order has been placed successfully! Order ID: #" . $order_id; 
        header("Location: order_confirmation.php?order_id=" . $order_id); 
        exit(); 

    } catch (Exception $e) { 
        $conn->rollback(); 
        $_SESSION['error_message'] = "Error placing order: " . $e->getMessage(); 
        header("Location: checkout.php"); 
        exit(); 
    } 
} 

$is_logged_in = isset($_SESSION['user_id']); 
$cart_count = isset($_SESSION['cart']) ? count($_SESSION['cart']) : 0; 
$is_admin = isset($_SESSION['is_admin']) && $_SESSION['is_admin'] == 1; 

$conn->close(); 
?> 

<!DOCTYPE html> 
<html lang="en"> 
<head> 
    <meta charset="UTF-8"> 
    <meta name="viewport" content="width=device-width, initial-scale=1.0"> 
    <title>VELVET VOGUE - Checkout</title> 
    <link rel="preconnect" href="https://fonts.googleapis.com"> 
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin> 
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=Roboto:wght@400;500&display=swap" rel="stylesheet"> 
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"> 
    <link rel="icon" type="image/png" href="Uploads/vvlogo.png"> 
     
    <style> 
        :root { 
            --primary-color: #8a2be2; 
            --secondary-color: #4a4a4a; 
            --dark-color: #1a1a1a; 
            --light-color: #f4f4f4; 
            --white-color: #ffffff; 
            --error-color: #d90429; 
            --success-color: #28a745; 
            --font-serif: 'Playfair Display', serif; 
            --font-sans: 'Roboto', sans-serif; 
            --velvet-emerald: #50c878; 
            --velvet-purple: #6a1aab; /* Deepened velvet purple for buttons */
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
        h1, h2, h3, h4 { 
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
         
        .page-header { 
            background: linear-gradient(rgba(0, 0, 0, 0.5), rgba(0, 0, 0, 0.5)), url('https://images.unsplash.com/photo-1555529712-9c32305541e2?q=80&w=2070&auto=format&fit=crop') no-repeat center center/cover; 
            height: 25vh; 
            display: flex; 
            align-items: center; 
            justify-content: center; 
            text-align: center; 
            color: var(--white-color); 
            margin-bottom: 30px; 
        } 
        .page-header h1 { 
            font-size: 2.8rem; 
            color: var(--white-color); 
            margin-bottom: 8px; 
            text-shadow: 2px 2px 8px rgba(0,0,0,0.5); 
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
            font-size: 0.9rem; 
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
            margin: 0 8px; 
            color: #ccc; 
        } 
        .breadcrumb li span { 
            color: var(--primary-color); 
            font-weight: 500; 
        } 

        /* Checkout Specific Styles */
        .checkout-section { 
            padding: 30px 0; 
            background: linear-gradient(to bottom, var(--light-color), #f9f5ff); 
        } 
        .checkout-grid { 
            display: grid; 
            grid-template-columns: 1.5fr 1fr; 
            gap: 30px; 
            align-items: start; 
        } 
        .billing-details, .payment-methods, .order-summary { 
            background-color: var(--white-color); 
            padding: 25px; 
            border-radius: 12px; 
            box-shadow: 0 8px 20px rgba(0,0,0,0.08); 
            margin-bottom: 25px; 
            transition: transform 0.3s ease; 
        } 
        .billing-details:hover, .payment-methods:hover, .order-summary:hover { 
            transform: translateY(-5px); 
        } 
        .billing-details h2, .payment-methods h2, .order-summary h2 { 
            font-size: 1.6rem; 
            margin-bottom: 20px; 
            border-bottom: 2px solid var(--primary-color); 
            padding-bottom: 10px; 
            color: var(--primary-color); 
        } 
        .form-group { 
            position: relative; 
            margin-bottom: 20px; 
        } 
        .form-group .form-control { 
            width: 100%; 
            padding: 14px 20px 14px 50px; 
            border: 1px solid #ddd; 
            border-radius: 8px; 
            font-size: 1rem; 
            background-color: #fafafa; 
            transition: all 0.3s ease; 
        } 
        .form-group .form-control:focus { 
            border-color: var(--primary-color); 
            box-shadow: 0 0 0 4px rgba(138, 43, 226, 0.15); 
            outline: none; 
            background-color: var(--white-color); 
        } 
        .form-group .input-icon { 
            position: absolute; 
            left: 20px; 
            top: 50%; 
            transform: translateY(-50%); 
            color: #999; 
            font-size: 1.1rem; 
        } 
        .form-group .form-control:focus + .input-icon { 
            color: var(--primary-color); 
        } 
        .form-group label { 
            display: none; 
        } 
        .form-group.float-label label { 
            position: absolute; 
            top: 50%; 
            left: 50px; 
            transform: translateY(-50%); 
            color: #888; 
            pointer-events: none; 
            transition: all 0.2s ease-in-out; 
            background-color: transparent; 
            padding: 0 6px; 
            font-size: 0.95rem; 
        } 
        .form-group.float-label input:focus ~ label, 
        .form-group.float-label input:not(:placeholder-shown) ~ label { 
            top: -10px; 
            left: 45px; 
            font-size: 0.75rem; 
            color: var(--primary-color); 
            background-color: var(--white-color); 
            padding: 0 4px; 
        } 

        /* Payment Methods */
        .payment-option { 
            display: flex; 
            align-items: center; 
            margin-bottom: 12px; 
            padding: 12px; 
            border: 2px solid #e5e5e5; 
            border-radius: 8px; 
            transition: all 0.3s ease; 
            cursor: pointer; 
        } 
        .payment-option.active { 
            border-color: var(--primary-color); 
            background-color: rgba(138, 43, 226, 0.05); 
            box-shadow: 0 0 0 3px rgba(138, 43, 226, 0.15); 
        } 
        .payment-option:hover { 
            border-color: var(--primary-color); 
            background-color: rgba(138, 43, 226, 0.03); 
        } 
        .payment-option input[type="radio"] { 
            margin-right: 12px; 
            transform: scale(1.3); 
            accent-color: var(--primary-color); 
        } 
        .payment-option label { 
            flex-grow: 1; 
            margin-bottom: 0; 
            font-weight: 500; 
            font-size: 0.95rem; 
            cursor: pointer; 
            display: flex; 
            align-items: center; 
            gap: 8px; 
        } 
        .payment-option label img { 
            height: 22px; 
        } 

        /* Coupon Form */
        .coupon-form-container { 
            margin-top: 20px; 
            padding-top: 20px; 
            border-top: 1px solid #e5e5e5; 
        } 
        .coupon-form-container h3 { 
            font-family: var(--font-sans); 
            font-size: 1.1rem; 
            font-weight: 600; 
            margin-bottom: 15px; 
            color: var(--dark-color); 
        } 
        .coupon-form { 
            display: flex; 
            align-items: center; 
            gap: 12px; 
        } 
        .coupon-form .form-group { 
            flex-grow: 1; 
            margin-bottom: 0; 
        } 
        .coupon-form .form-control { 
            padding: 12px 20px 12px 50px; 
            border-radius: 50px; 
            border: 1px solid #ddd; 
            background-color: #fafafa; 
            transition: all 0.3s ease; 
        } 
        .coupon-form .form-control:focus { 
            border-color: var(--primary-color); 
            box-shadow: 0 0 0 3px rgba(138, 43, 226, 0.15); 
            background-color: var(--white-color); 
        } 
        .coupon-form .input-icon { 
            left: 20px; 
            color: #999; 
        } 
        .coupon-form .form-control:focus + .input-icon { 
            color: var(--primary-color); 
        } 
        .coupon-form .form-group.float-label label { 
            left: 50px; 
        } 
        .coupon-form .form-group.float-label input:focus ~ label, 
        .coupon-form .form-group.float-label input:not(:placeholder-shown) ~ label { 
            top: -10px; 
            left: 45px; 
            font-size: 0.75rem; 
            color: var(--primary-color); 
            background-color: var(--white-color); 
        } 
        .coupon-apply-btn { 
            padding: 12px 30px; 
            border: none; 
            background: var(--velvet-purple); /* Updated to velvet purple */
            color: white; 
            border-radius: 50px; 
            font-weight: 600; 
            font-size: 0.95rem; 
            cursor: pointer; 
            transition: all 0.3s ease; 
            position: relative; 
            overflow: hidden; 
            box-shadow: 0 4px 12px rgba(106, 26, 171, 0.3); 
        } 
        .coupon-apply-btn:hover { 
            background: #5b1698; /* Slightly darker velvet purple for hover */
            transform: translateY(-2px); 
            box-shadow: 0 6px 16px rgba(106, 26, 171, 0.4); 
        } 
        .coupon-apply-btn:active { 
            transform: translateY(0); 
            box-shadow: 0 2px 6px rgba(106, 26, 171, 0.2); 
        } 
        .coupon-apply-btn:disabled { 
            background: #ccc; 
            cursor: not-allowed; 
            transform: none; 
            box-shadow: none; 
        } 
        .coupon-apply-btn::before { 
            content: ''; 
            position: absolute; 
            top: 50%; 
            left: 50%; 
            width: 0; 
            height: 0; 
            background: rgba(255,255,255,0.2); 
            border-radius: 50%; 
            transform: translate(-50%, -50%); 
            transition: width 0.5s ease, height 0.5s ease; 
        } 
        .coupon-apply-btn:hover::before { 
            width: 200px; 
            height: 200px; 
        } 

        /* Order Summary */
        .order-item { 
            display: flex; 
            align-items: center; 
            margin-bottom: 12px; 
            padding-bottom: 12px; 
            border-bottom: 1px solid #e5e5e5; 
            transition: background-color 0.3s ease; 
        } 
        .order-item:hover { 
            background-color: rgba(138, 43, 226, 0.03); 
            border-radius: 6px; 
        } 
        .order-item:last-child { 
            border-bottom: none; 
            margin-bottom: 0; 
            padding-bottom: 0; 
        } 
        .order-item-img { 
            width: 70px; 
            height: 70px; 
            object-fit: cover; 
            border-radius: 6px; 
            margin-right: 15px; 
            border: 1px solid #eee; 
        } 
        .order-item-details { 
            flex-grow: 1; 
            text-align: left; 
        } 
        .order-item-details h4 { 
            font-size: 1.1rem; 
            margin-bottom: 6px; 
            color: var(--dark-color); 
        } 
        .order-item-details p { 
            font-size: 0.85rem; 
            color: var(--secondary-color); 
            margin-bottom: 4px; 
        } 
        .order-item span { 
            font-weight: 600; 
            color: var(--primary-color); 
        } 
        .order-summary-total { 
            display: flex; 
            justify-content: space-between; 
            font-size: 1rem; 
            font-weight: 500; 
            margin-top: 12px; 
            padding: 8px 0; 
            color: var(--dark-color); 
        } 
        .order-summary-total.final { 
            font-size: 1.2rem; 
            font-weight: 700; 
            margin-top: 15px; 
            padding-top: 15px; 
            border-top: 2px solid var(--primary-color); 
        } 
        .order-summary-total span:last-child { 
            font-weight: 600; 
        } 
        .order-summary-total.final span:last-child { 
            color: var(--primary-color); 
        } 
        .discount-row { 
            color: var(--success-color); 
            /*font-style: italic; */
        } 
        .place-order-btn { 
            display: block; 
            width: 100%; 
            padding: 15px; 
            background: var(--velvet-purple); /* Updated to velvet purple */
            color: white; 
            text-decoration: none; 
            border-radius: 50px; 
            font-weight: 600; 
            font-size: 1.1rem; 
            border: none; 
            cursor: pointer; 
            margin-top: 25px; 
            transition: all 0.3s ease; 
            position: relative; 
            overflow: hidden; 
            box-shadow: 0 4px 12px rgba(106, 26, 171, 0.3); 
        } 
        .place-order-btn:hover { 
            background: #5b1698; /* Slightly darker velvet purple for hover */
            transform: translateY(-2px); 
            box-shadow: 0 6px 16px rgba(106, 26, 171, 0.4); 
        } 
        .place-order-btn:active { 
            transform: translateY(0); 
            box-shadow: 0 2px 6px rgba(106, 26, 171, 0.2); 
        } 
        .place-order-btn:disabled { 
            background: #ccc; 
            cursor: not-allowed; 
            transform: none; 
            box-shadow: none; 
        } 
        .place-order-btn::before { 
            content: ''; 
            position: absolute; 
            top: 50%; 
            left: 50%; 
            width: 0; 
            height: 0; 
            background: rgba(255,255,255,0.2); 
            border-radius: 50%; 
            transform: translate(-50%, -50%); 
            transition: width 0.5s ease, height 0.5s ease; 
        } 
        .place-order-btn:hover::before { 
            width: 300px; 
            height: 300px; 
        } 

        .return-to-cart-btn { 
            display: inline-flex; 
            align-items: center; 
            padding: 10px 20px; 
            margin-top: 15px; 
            background-color: var(--secondary-color); 
            color: white; 
            text-decoration: none; 
            border-radius: 8px; 
            font-weight: 500; 
            font-size: 0.95rem; 
            transition: all 0.3s ease; 
        } 
        .return-to-cart-btn:hover { 
            background-color: #333; 
            transform: translateY(-2px); 
        } 

        /* Utility Classes */
        .hidden { display: none; } 
        .text-center { text-align: center; } 
        .alert { 
            padding: 15px; 
            border-radius: 8px; 
            margin-bottom: 20px; 
            display: flex; 
            align-items: center; 
            gap: 10px; 
        } 
        .alert-success { 
            background-color: rgba(40, 167, 69, 0.1); 
            color: var(--success-color); 
            border: 1px solid var(--success-color); 
        } 
        .alert-error { 
            background-color: rgba(217, 4, 41, 0.1); 
            color: var(--error-color); 
            border: 1px solid var(--error-color); 
        } 
        .alert i { 
            font-size: 1.2rem; 
        } 

        /* Footer styles */ 
        footer { 
            background-color: var(--dark-color); 
            color: #a0a0a0; 
            padding: 80px 0 30px; 
            margin-top: 40px; 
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
        .footer-links { list-style: none; padding: 0; } 
        .footer-links li { margin-bottom: 12px; } 
        .footer-links a { 
            color: #a0a0a0; 
            text-decoration: none; 
            transition: color 0.3s ease; 
        } 
        .footer-links a:hover { color: var(--primary-color); } 
        .footer-bottom { 
            text-align: center; 
            padding-top: 30px; 
            border-top: 1px solid #333; 
            font-size: 14px; 
        } 

        @media (max-width: 992px) { 
            .checkout-grid { 
                grid-template-columns: 1fr; 
            } 
            .order-summary { 
                position: static; 
                margin-top: 20px; 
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
            .page-header h1 { 
                font-size: 2rem; 
            } 
            .billing-details, .payment-methods, .order-summary { 
                padding: 20px; 
            } 
            .coupon-form { 
                flex-direction: column; 
                gap: 12px; 
            } 
            .coupon-apply-btn { 
                width: 100%; 
                padding: 12px; 
            } 
            .page-header { 
                height: 20vh; 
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
                        <a href="home.php?action=logout" class="nav-icon" aria-label="Logout"><i class="fas fa-sign-out-alt"></i></a> 
                    <?php else: ?> 
                        <a href="Account.php" class="nav-icon" aria-label="Account"><i class="fas fa-user"></i></a> 
                    <?php endif; ?> 
                </div> 
            </div> 
        </div> 
    </header> 

    <section class="page-header"> 
        <div class="container"> 
            <h1>Checkout</h1> 
            <ul class="breadcrumb"> 
                <li><a href="home.php">Home</a></li> 
                <li><a href="cart.php">Cart</a></li> 
                <li><span>Checkout</span></li> 
            </ul> 
        </div> 
    </section> 

    <main class="checkout-section container"> 
        <?php if (isset($_SESSION['error_message'])): ?> 
            <div class="alert alert-error"> 
                <i class="fas fa-exclamation-circle"></i> 
                <?php echo htmlspecialchars($_SESSION['error_message']); unset($_SESSION['error_message']); ?> 
            </div> 
        <?php endif; ?> 
        <?php if (isset($_SESSION['success_message'])): ?> 
            <div class="alert alert-success"> 
                <i class="fas fa-check-circle"></i> 
                <?php echo htmlspecialchars($_SESSION['success_message']); unset($_SESSION['success_message']); ?> 
            </div> 
        <?php endif; ?> 

        <?php if (empty($checkout_items)): ?> 
            <div class="text-center" style="padding: 40px;"> 
                <h3 style="color: var(--secondary-color); font-size: 1.5rem;">No items selected for checkout.</h3> 
                <p style="margin: 15px 0;">Please go back to your <a href="cart.php" style="color: var(--primary-color); text-decoration: underline;">cart</a> to select items.</p> 
            </div> 
        <?php else: ?> 
            <form action="checkout.php" method="POST" id="checkout-form"> 
                <div class="checkout-grid"> 
                    <div class="billing-payment-column"> 
                        <div class="billing-details"> 
                            <h2>Billing Details</h2> 
                            <div class="form-group float-label"> 
                                <i class="fas fa-user input-icon"></i> 
                                <input type="text" id="full_name" name="full_name" class="form-control" placeholder=" " value="<?= htmlspecialchars($user_details['full_name'] ?? '') ?>" required> 
                                <label for="full_name">Full Name</label> 
                            </div> 
                            <div class="form-group float-label"> 
                                <i class="fas fa-envelope input-icon"></i> 
                                <input type="email" id="email" name="email" class="form-control" placeholder=" " value="<?= htmlspecialchars($user_details['email'] ?? '') ?>" required> 
                                <label for="email">Email Address</label> 
                            </div> 
                            <div class="form-group float-label"> 
                                <i class="fas fa-phone input-icon"></i> 
                                <input type="tel" id="phone_number" name="phone_number" class="form-control" placeholder=" " value="<?= htmlspecialchars($user_details['phone_number'] ?? '') ?>" pattern="^\+947\d{8}$" title="Phone number must start with +947 and have 8 digits." required> 
                                <label for="phone_number">Phone Number</label> 
                            </div> 
                            <div class="form-group float-label"> 
                                <i class="fas fa-map-marker-alt input-icon"></i> 
                                <input type="text" id="street_address" name="street_address" class="form-control" placeholder=" " value="<?= htmlspecialchars($user_details['shipping_address'] ?? '') ?>" required> 
                                <label for="street_address">Street Address</label> 
                            </div> 
                            <div class="form-group float-label"> 
                                <i class="fas fa-city input-icon"></i> 
                                <input type="text" id="city" name="city" class="form-control" placeholder=" " value="<?= htmlspecialchars($user_details['town_city'] ?? '') ?>" required> 
                                <label for="city">City</label> 
                            </div> 
                            <input type="hidden" name="country" value="Sri Lanka"> 
                            <a href="cart.php" class="return-to-cart-btn"> 
                                <i class="fas fa-arrow-left" style="margin-right: 8px;"></i> Return to Cart 
                            </a> 
                        </div> 

                        <div class="payment-methods"> 
                            <h2>Payment Method</h2> 
                            <div class="form-group"> 
                                <div class="payment-option" data-payment="Credit Card"> 
                                    <input type="radio" id="payment_credit_card" name="payment_method" value="Credit Card" required> 
                                    <label for="payment_credit_card"> 
                                        <i class="fas fa-credit-card"></i> Credit Card 
                                    </label> 
                                </div> 
                                <div id="credit_card_form" class="hidden" style="margin-top: 12px; padding: 15px; background-color: #f9f9f9; border-radius: 8px;"> 
                                    <div class="form-group float-label"> 
                                        <i class="far fa-credit-card input-icon"></i> 
                                        <input type="text" id="card_number" name="card_number" class="form-control" placeholder=" " required disabled> 
                                        <label for="card_number">Card Number</label> 
                                    </div> 
                                    <div class="form-group float-label"> 
                                        <i class="fas fa-calendar-alt input-icon"></i> 
                                        <input type="text" id="expiry_date" name="expiry_date" class="form-control" placeholder=" " required disabled> 
                                        <label for="expiry_date">Expiry Date (MM/YY)</label> 
                                    </div> 
                                    <div class="form-group float-label"> 
                                        <i class="fas fa-lock input-icon"></i> 
                                        <input type="text" id="cvc" name="cvc" class="form-control" placeholder=" " required disabled> 
                                        <label for="cvc">CVC</label> 
                                    </div> 
                                </div> 
                                <div class="payment-option" data-payment="Koko"> 
                                    <input type="radio" id="payment_koko" name="payment_method" value="Koko" required> 
                                    <label for="payment_koko"> 
                                        <img src="https://assets-global.website-files.com/62490b0e515d0e2e921d7465/62575c9176395b0e5271a396_Koko%20Logo.svg" alt="Koko Icon" style="height: 22px;"> Koko - Pay in 3 installments 
                                    </label> 
                                </div> 
                                <div class="payment-option" data-payment="Mintpay"> 
                                    <input type="radio" id="payment_mintpay" name="payment_method" value="Mintpay" required> 
                                    <label for="payment_mintpay"> 
                                        <img src="https://www.mintpay.lk/wp-content/uploads/2021/08/logo_small.png" alt="Mintpay Icon" style="height: 22px;"> Mintpay - Buy Now, Pay Later 
                                    </label> 
                                </div> 
                                <div class="payment-option" data-payment="Bank Transfer"> 
                                    <input type="radio" id="payment_bank_transfer" name="payment_method" value="Bank Transfer" required> 
                                    <label for="payment_bank_transfer"> 
                                        <i class="fas fa-university"></i> Bank Transfer 
                                    </label> 
                                </div> 
                            </div> 
                        </div> 
                    </div> 

                    <div class="order-summary"> 
                        <h2>Your Order</h2> 
                        <?php foreach ($checkout_items as $item): ?> 
                            <div class="order-item"> 
                                <img src="/<?= ltrim(htmlspecialchars($item['image_path']), '/') ?>" alt="<?= htmlspecialchars($item['name']) ?>" class="order-item-img"> 
                                <div class="order-item-details"> 
                                    <h4><?= htmlspecialchars_decode($item['name']) ?></h4> 
                                    <p>Size: <?= $item['size'] ?></p> 
                                    <p>Color: <?= $item['color'] ?></p> 
                                    <p>Quantity: <?= $item['quantity'] ?></p> 
                                </div> 
                                <span>LKR <?= number_format($item['subtotal'], 2) ?></span> 
                            </div> 
                        <?php endforeach; ?> 
                         
                        <div class="coupon-form-container"> 
                            <h3>Apply Discount Code</h3>  
                                <div class="form-group float-label"> 
                                    <i class="fas fa-ticket-alt input-icon"></i> 
                                    <input type="text" name="coupon_code" id="coupon_code" class="form-control" placeholder=" " value="<?= htmlspecialchars($_SESSION['coupon']['code'] ?? '') ?>"> 
                                    <label for="coupon_code">Enter coupon code</label> 
                                </div> 
                                <button type="submit" name="apply_coupon" value="1" class="coupon-apply-btn">Apply</button>  
                        </div> 
                         
                        <div class="order-summary-total"> 
                            <span>Subtotal</span> 
                            <span>LKR <?= number_format($total_amount, 2) ?></span> 
                        </div> 
                        <div class="order-summary-total"> 
                            <span>Shipping</span> 
                            <span>LKR <?= number_format($shipping_fee, 2) ?></span> 
                        </div> 
                        <?php if (isset($_SESSION['coupon'])): ?> 
                            <div class="order-summary-total discount-row"> 
                                <span> 
                                    Discount (<?= htmlspecialchars($_SESSION['coupon']['code']) ?>) 
                                    <a href="checkout.php?action=remove_coupon" style="color: var(--error-color); text-decoration: none; font-size: 0.8rem; margin-left: 5px;">[Remove]</a> 
                                </span> 
                                <span>- LKR <?= number_format($discount_amount, 2) ?></span> 
                            </div> 
                        <?php endif; ?> 
                        <div class="order-summary-total final"> 
                            <span>Total</span> 
                            <span>LKR <?= number_format($final_total, 2) ?></span> 
                        </div> 
                        <button type="submit" name="place_order" class="place-order-btn">Place Order</button> 
                    </div> 
                </div> 
            </form> 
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
        document.addEventListener('DOMContentLoaded', function() { 
            const paymentMethodRadios = document.querySelectorAll('input[name="payment_method"]'); 
            const checkoutForm = document.getElementById('checkout-form'); 
            const creditCardForm = document.getElementById('credit_card_form'); 
             
            function togglePaymentFields() { 
                document.querySelectorAll('.payment-option').forEach(opt => opt.classList.remove('active')); 
                const selectedMethod = document.querySelector('input[name="payment_method"]:checked'); 
                 
                if (selectedMethod) { 
                    const selectedPayment = selectedMethod.closest('.payment-option'); 
                    selectedPayment.classList.add('active'); 
                     
                    if (selectedPayment.dataset.payment === 'Credit Card') { 
                        creditCardForm.classList.remove('hidden'); 
                        creditCardForm.querySelectorAll('input').forEach(input => input.disabled = false); 
                    } else { 
                        creditCardForm.classList.add('hidden'); 
                        creditCardForm.querySelectorAll('input').forEach(input => input.disabled = true); 
                    } 
                } 
            } 

            paymentMethodRadios.forEach(radio => radio.addEventListener('change', togglePaymentFields)); 
             
            const firstRadio = document.querySelector('input[name="payment_method"]'); 
            if (firstRadio) { 
                firstRadio.checked = true; 
                togglePaymentFields(); 
            } 

            document.querySelectorAll('.form-group.float-label input').forEach(input => { 
                if (input.value) { 
                    input.closest('.form-group.float-label').classList.add('active'); 
                } 
                input.addEventListener('focus', function() { 
                    this.closest('.form-group.float-label').classList.add('active'); 
                }); 
                input.addEventListener('blur', function() { 
                    if (!this.value) { 
                        this.closest('.form-group.float-label').classList.remove('active'); 
                    } 
                }); 
            }); 
        }); 
    </script> 
</body> 
</html>