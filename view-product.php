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
    header("Location: home.php");
    exit();
}

// Get product ID from URL
$product_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($product_id === 0) {
    header("Location: shop.php");
    exit();
}

// Handle review submission with image upload
$review_message = '';
$review_error = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review'])) {
    if (!isset($_SESSION['user_id'])) {
        $review_message = "You must be logged in to submit a review.";
        $review_error = true;
    } else {
        $rating = (int)$_POST['rating'];
        $review_text = trim($_POST['review_text']);
        $user_id = $_SESSION['user_id'];
        $image_path = null;

        // Validate rating and review text
        if ($rating < 1 || $rating > 5) {
            $review_message = "Please select a valid rating between 1 and 5.";
            $review_error = true;
        } elseif (empty($review_text)) {
            $review_message = "Review text cannot be empty.";
            $review_error = true;
        } else {
            // Handle image upload
            if (isset($_FILES['review_image']) && $_FILES['review_image']['error'] === UPLOAD_ERR_OK) {
                $allowed_types = ['image/jpeg', 'image/png', 'image/jpg'];
                $max_size = 5 * 1024 * 1024; // 5MB
                $file_type = $_FILES['review_image']['type'];
                $file_size = $_FILES['review_image']['size'];
                $file_tmp = $_FILES['review_image']['tmp_name'];
                $file_name = $_FILES['review_image']['name'];
                $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
                $unique_file_name = 'review_' . uniqid() . '.' . $file_ext;
                $upload_dir = 'Uploads/reviews/';
                $upload_path = $upload_dir . $unique_file_name;

                // Create uploads/reviews directory if it doesn't exist
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0755, true);
                }

                // Validate file type and size
                if (!in_array($file_type, $allowed_types)) {
                    $review_message = "Only JPG, JPEG, and PNG files are allowed.";
                    $review_error = true;
                } elseif ($file_size > $max_size) {
                    $review_message = "Image file size must be less than 5MB.";
                    $review_error = true;
                } else {
                    // Move uploaded file to destination
                    if (move_uploaded_file($file_tmp, $upload_path)) {
                        $image_path = $upload_path;
                    } else {
                        $review_message = "Failed to upload image. Please try again.";
                        $review_error = true;
                    }
                }
            } elseif (isset($_FILES['review_image']) && $_FILES['review_image']['error'] !== UPLOAD_ERR_NO_FILE) {
                $review_message = "Error uploading image: " . $_FILES['review_image']['error'];
                $review_error = true;
            }

            if (!$review_error) {
                // Check if user has already reviewed this product
                $check_sql = "SELECT review_id FROM product_reviews WHERE product_id = ? AND user_id = ?";
                $stmt_check = $conn->prepare($check_sql);
                $stmt_check->bind_param("ii", $product_id, $user_id);
                $stmt_check->execute();
                $result_check = $stmt_check->get_result();
                if ($result_check->num_rows > 0) {
                    $review_message = "You have already reviewed this product.";
                    $review_error = true;
                } else {
                    // Insert review with image path
                    $insert_sql = "INSERT INTO product_reviews (product_id, user_id, rating, review_text, image_path, status) VALUES (?, ?, ?, ?, ?, 'pending')";
                    $stmt_insert = $conn->prepare($insert_sql);
                    $stmt_insert->bind_param("iiiss", $product_id, $user_id, $rating, $review_text, $image_path);
                    
                    if ($stmt_insert->execute()) {
                        $review_message = "Thank you for your review! It is pending approval.";
                        $review_error = false;
                    } else {
                        $review_message = "An error occurred. Please try again.";
                        $review_error = true;
                        error_log("Review submission failed: " . $stmt_insert->error);
                    }
                    $stmt_insert->close();
                }
                $stmt_check->close();
            }
        }
    }
}

// Handle add-to-cart or buy-now action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && !isset($_POST['submit_review'])) {
    if (!isset($_SESSION['user_id'])) {
        header("Location: Account.php?redirect=view-product.php&id=" . $product_id);
        exit();
    }

    $variation_id = isset($_POST['variation_id']) ? (int)$_POST['variation_id'] : 0;
    $quantity = isset($_POST['quantity']) ? max(1, (int)$_POST['quantity']) : 1;
    $action = $_POST['action'];

    $stmt = $conn->prepare("SELECT stock_quantity FROM product_variations WHERE variation_id = ? AND product_id = ?");
    $stmt->bind_param("ii", $variation_id, $product_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $variation = $result->fetch_assoc();

    if ($variation && $variation['stock_quantity'] >= $quantity) {
        if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
            $_SESSION['cart'] = [];
        }

        if (isset($_SESSION['cart'][$variation_id])) {
            $_SESSION['cart'][$variation_id] += $quantity;
        } else {
            $_SESSION['cart'][$variation_id] = $quantity;
        }
        
        if ($action === 'buy_now') {
            header("Location: checkout.php?buy_now=1&variation_id=" . $variation_id . "&quantity=" . $quantity);
        } else {
            header("Location: cart.php");
        }
        exit();
    } else {
        $_SESSION['error_message'] = "Selected item is out of stock or invalid.";
        header("Location: view-product.php?id=" . $product_id);
        exit();
    }
}

// Fetch product details
$stmt_product = $conn->prepare("SELECT p.*, c.name AS category_name, c.category_id FROM products p 
                                  JOIN product_categories pc ON p.product_id = pc.product_id
                                  JOIN categories c ON pc.category_id = c.category_id
                                  WHERE p.product_id = ? LIMIT 1");
$stmt_product->bind_param("i", $product_id);
$stmt_product->execute();
$product = $stmt_product->get_result()->fetch_assoc();

if (!$product) {
    header("Location: shop.php");
    exit();
}

// Fetch related products from the same category
$related_products = [];
if ($product) {
    $category_id = $product['category_id'];
    $stmt_related = $conn->prepare("
        SELECT p.product_id, p.name, p.price, p.image_path
        FROM products p
        JOIN product_categories pc ON p.product_id = pc.product_id
        WHERE pc.category_id = ? AND p.product_id != ?
        ORDER BY RAND()
        LIMIT 4
    ");
    $stmt_related->bind_param("ii", $category_id, $product_id);
    $stmt_related->execute();
    $related_result = $stmt_related->get_result();
    while ($row = $related_result->fetch_assoc()) {
        $related_products[] = $row;
    }
    $stmt_related->close();
}

// Check if the product is an accessory
$is_accessory = ($product['category_name'] === 'Accessories');

// Fetch all variations for the product
$stmt_variations = $conn->prepare("SELECT * FROM product_variations WHERE product_id = ?");
$stmt_variations->bind_param("i", $product_id);
$stmt_variations->execute();
$variations_result = $stmt_variations->get_result();
$variations = [];
while ($row = $variations_result->fetch_assoc()) {
    $variations[] = $row;
}

// Group variations by size and color for display
$sizes = array_unique(array_column($variations, 'size'));
$colors = array_unique(array_column($variations, 'color'));

// Fetch reviews for the product
$reviews_sql = "SELECT pr.rating, pr.review_text, pr.created_at, pr.image_path, u.full_name 
                FROM product_reviews pr 
                JOIN users u ON pr.user_id = u.id 
                WHERE pr.product_id = ? AND pr.status = 'approved' 
                ORDER BY pr.created_at DESC";
$stmt_reviews = $conn->prepare($reviews_sql);
$stmt_reviews->bind_param("i", $product_id);
$stmt_reviews->execute();
$reviews = $stmt_reviews->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt_reviews->close();

// Calculate average rating
$average_rating = 0;
$review_count = count($reviews);
if ($review_count > 0) {
    $total_rating = array_sum(array_column($reviews, 'rating'));
    $average_rating = $total_rating / $review_count;
}

// Prepare variables for social sharing
$product_url = "https://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]";
$encoded_product_url = urlencode($product_url);
$encoded_product_name = urlencode($product['name']);
$product_image_full_url = "https://$_SERVER[HTTP_HOST]/" . ltrim($product['image_path'], '/');
$encoded_product_image_url = urlencode($product_image_full_url);

// Header and footer details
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
    <title>VELVET VOGUE - <?php echo htmlspecialchars($product['name']); ?></title>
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
            --star-color: #ffc107;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: var(--font-sans); background-color: var(--white-color); color: var(--secondary-color); line-height: 1.6; }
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

        .product-page-section { padding: 80px 0; }
        .product-details-container { display: grid; grid-template-columns: 1fr 1fr; gap: 60px; }
        .product-image { max-width: 100%; height: auto; object-fit: cover; border-radius: 8px; box-shadow: 0 10px 20px rgba(0,0,0,0.1); }
        .product-info-panel { display: flex; flex-direction: column; }
        .product-info-panel h1 { font-size: 2.5rem; margin-bottom: 10px; }
        .product-info-panel .price { font-size: 2rem; color: var(--primary-color); font-weight: 700; margin-bottom: 20px; }
        .product-info-panel .price .original-price { font-size: 1.2rem; color: #999; text-decoration: line-through; margin-left: 10px; }
        .product-description p { margin-bottom: 20px; line-height: 1.8; color: var(--secondary-color); }

        /* Product options styling */
        .product-options .option-group { margin-bottom: 25px; }
        .product-options .option-group .option-buttons { display: flex; flex-wrap: wrap; gap: 10px; }
        .size-option { padding: 8px 15px; border: 1px solid #ccc; border-radius: 20px; cursor: pointer; transition: all 0.3s ease; display: inline-block; background-color: #f4f4f4; color: var(--secondary-color); }
        .size-option.active { background-color: var(--primary-color); color: var(--white-color); border-color: var(--primary-color); }
        .size-label-container { display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; }
        .size-label-container label { margin-bottom: 0; }
        #open-size-guide { font-size: 0.9rem; color: var(--primary-color); text-decoration: none; font-weight: 500; }
        #open-size-guide:hover { text-decoration: underline; }
        #open-size-guide i { margin-left: 4px; }

        /* Color swatches */
        .color-swatch { width: 35px; height: 35px; border-radius: 50%; border: 2px solid transparent; cursor: pointer; transition: all 0.2s ease; position: relative; box-shadow: 0 0 0 1px black; }
        .color-swatch:hover { border-color: var(--primary-color); }
        .color-swatch.active { border-color: var(--primary-color); box-shadow: 0 0 0 2px var(--primary-color); }
        .color-swatch.disabled { cursor: not-allowed; opacity: 0.6; box-shadow: 0 0 0 1px #a0a0a0; }

        .quantity-selector { display: flex; align-items: center; gap: 10px; margin-bottom: 20px; }
        .quantity-selector button { width: 35px; height: 35px; font-size: 1.2rem; border: 1px solid #ccc; background-color: #f8f8f8; cursor: pointer; border-radius: 50%; }
        .quantity-selector input { width: 50px; text-align: center; border: 1px solid #ccc; padding: 5px; border-radius: 5px; }
        .stock-info { margin-bottom: 20px; font-weight: 500; }
        .stock-info.in-stock { color: var(--success-color); }
        .stock-info.out-of-stock { color: var(--error-color); }

        .action-buttons { display: flex; gap: 20px; }
        .action-buttons .btn { flex-grow: 1; padding: 15px; text-align: center; font-weight: 600; font-size: 1rem; border-radius: 50px; text-decoration: none; transition: background-color 0.3s ease, color 0.3s ease; }
        .action-buttons .btn.add-to-cart-btn { background-color: var(--dark-color); color: var(--white-color); border: none; }
        .action-buttons .btn.add-to-cart-btn:hover { background-color: var(--primary-color); }
        .action-buttons .btn.buy-now-btn { background-color: var(--primary-color); color: var(--white-color); border: none; }
        .action-buttons .btn.buy-now-btn:hover { background-color: #6a1aab; }

        .social-share { margin-top: 30px; display: flex; align-items: center; gap: 15px; }
        .social-share h4 { margin: 0; font-size: 1rem; font-weight: 500; font-family: var(--font-sans); }
        .social-share a { color: var(--secondary-color); font-size: 24px; text-decoration: none; transition: color 0.3s ease, transform 0.3s ease; }
        .social-share a:hover { color: var(--primary-color); transform: translateY(-2px); }

        /* Reviews Section Styles */
        .reviews-section { padding: 60px 0; margin-top: 40px; border-top: 1px solid #ddd; }
        .reviews-header { text-align: center; margin-bottom: 40px; }
        .reviews-header h2 { font-size: 2.5rem; margin-bottom: 10px; }
        .rating-summary { display: flex; align-items: center; justify-content: center; gap: 15px; margin-bottom: 20px; }
        .rating-summary .stars { color: var(--star-color); font-size: 1.5rem; }
        .rating-summary span { font-size: 1.1rem; }
        .review-list { display: flex; flex-direction: column; gap: 20px; }
        .review-card { background-color: var(--light-color); padding: 20px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .review-card .review-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; }
        .review-card .reviewer-name { font-weight: 700; color: var(--dark-color); }
        .review-card .review-date { font-size: 0.9rem; color: #777; }
        .review-card .review-rating { color: var(--star-color); font-size: 1rem; margin-bottom: 10px; }
        .review-card p { font-size: 1rem; }
        .review-image { max-width: 150px; height: auto; border-radius: 8px; margin-top: 10px; object-fit: cover; border: 1px solid #ddd; }

        .review-form-container { background-color: var(--light-color); padding: 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); margin-top: 30px; }
        .review-form-container h3 { margin-bottom: 20px; }
        .review-form-container .form-group { margin-bottom: 15px; }
        .review-form-container textarea { width: 100%; height: 100px; padding: 10px; border: 1px solid #ccc; border-radius: 5px; resize: vertical; }
        .review-form-container .rating-input { display: inline-block; unicode-bidi: bidi-override; direction: rtl; text-align: left; }
        .rating-input > input { display: none; }
        .rating-input > label { font-size: 2rem; color: #ccc; cursor: pointer; }
        .rating-input > label:hover, .rating-input > label:hover ~ label, .rating-input > input:checked ~ label { color: var(--star-color); }
        .review-form-container .file-input-label { display: inline-block; padding: 10px 20px; background-color: var(--primary-color); color: var(--white-color); border-radius: 5px; cursor: pointer; transition: background-color 0.3s ease; }
        .review-form-container .file-input-label:hover { background-color: #6a1aab; }
        .review-form-container input[type="file"] { display: none; }
        .review-form-container .file-input-info { font-size: 0.85rem; color: #777; margin-top: 5px; }

        .submit-review-btn { background-color: var(--primary-color); color: var(--white-color); border: none; padding: 12px 30px; border-radius: 50px; font-weight: 500; cursor: pointer; transition: all 0.3s ease; }
        .submit-review-btn:hover { background-color: #6a1aab; }
        
        /* Related Products Section Styles */
        .related-products-section { padding: 60px 0; border-top: 1px solid #ddd; }
        .related-products-section h2 { text-align: center; font-size: 2.5rem; margin-bottom: 40px; }
        .related-products-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 30px; }
        .related-product-card { background-color: var(--white-color); border-radius: 8px; overflow: hidden; box-shadow: 0 4px 15px rgba(0,0,0,0.08); transition: transform 0.3s ease, box-shadow 0.3s ease; display: flex; flex-direction: column; }
        .related-product-card:hover { transform: translateY(-5px); box-shadow: 0 8px 25px rgba(0,0,0,0.12); }
        .related-product-card a { text-decoration: none; color: var(--dark-color); display: flex; flex-direction: column; flex-grow: 1; }
        .related-product-card img { width: 100%; height: 300px; object-fit: cover; }
        .related-product-card .card-content { padding: 15px; flex-grow: 1; display: flex; flex-direction: column; justify-content: space-between; }
        .related-product-card h3 { font-family: var(--font-sans); font-size: 1rem; font-weight: 600; margin: 0 0 10px 0; }
        .related-product-card .price { font-size: 1.1rem; font-weight: 700; color: var(--primary-color); margin: 0; }

        /* Size Guide Modal Styles */
        .modal-overlay { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background-color: rgba(0, 0, 0, 0.6); display: none; justify-content: center; align-items: center; z-index: 2000; opacity: 0; transition: opacity 0.3s ease; }
        .modal-overlay.active { display: flex; opacity: 1; }
        .modal-content { background-color: var(--white-color); padding: 30px 40px; border-radius: 8px; box-shadow: 0 5px 20px rgba(0,0,0,0.2); max-width: 500px; width: 90%; position: relative; transform: translateY(-20px); transition: transform 0.3s ease; }
        .modal-overlay.active .modal-content { transform: translateY(0); }
        .close-modal { position: absolute; top: 10px; right: 15px; font-size: 2.5rem; font-weight: 300; color: #aaa; background: none; border: none; cursor: pointer; line-height: 1; }
        .close-modal:hover { color: var(--dark-color); }
        .modal-content h2 { margin-top: 0; margin-bottom: 15px; }
        .modal-content p { font-size: 0.9rem; color: var(--secondary-color); margin-bottom: 20px; }
        .size-chart { width: 100%; border-collapse: collapse; }
        .size-chart th, .size-chart td { border: 1px solid #ddd; padding: 12px; text-align: center; }
        .size-chart th { background-color: var(--light-color); font-weight: 500; }

        .return-link-container { margin-top: 40px; text-align: center; display: flex; justify-content: center; gap: 20px; }
        .return-link, .back-to-home-link { display: inline-flex; align-items: center; gap: 8px; text-decoration: none; color: var(--secondary-color); font-weight: 500; transition: color 0.3s ease; }
        .return-link:hover, .back-to-home-link:hover { color: var(--primary-color); }

        /* Footer Styles */
        footer { background-color: var(--dark-color); color: #a0a0a0; padding: 80px 0 30px; margin-top: 60px; }
        .footer-container { display: grid; grid-template-columns: 2fr 1fr 1fr; gap: 50px; margin-bottom: 50px; }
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
            .product-details-container { grid-template-columns: 1fr; }
            .footer-container { grid-template-columns: 1fr; }
            .review-image { max-width: 100px; }
        }
        @media (max-width: 768px) {
            .header-container { flex-direction: column; height: auto; padding: 15px 0; }
            nav ul { margin-top: 15px; flex-wrap: wrap; justify-content: center; gap: 15px 20px; }
            .product-info-panel h1 { font-size: 2rem; }
            .product-info-panel .price { font-size: 1.5rem; }
            .review-image { max-width: 80px; }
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
                    <?php if ($is_logged_in && !$is_admin): ?>
                        <a href="profile.php" class="nav-icon active" aria-label="Profile"><i class="fas fa-user"></i></a>
                        <a href="home.php?action=logout" class="nav-icon logout-btn" aria-label="Logout"><i class="fas fa-sign-out-alt"></i></a>
                    <?php elseif ($is_logged_in && $is_admin): ?>
                        <a href="admin_dashboard.php" class="nav-icon active" aria-label="Admin Dashboard"><i class="fas fa-user-shield"></i></a>
                        <a href="home.php?action=logout" class="nav-icon logout-btn" aria-label="Logout"><i class="fas fa-sign-out-alt"></i></a>
                    <?php else: ?>
                        <a href="Account.php" class="nav-icon" aria-label="Account"><i class="fas fa-user"></i></a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </header>

    <main>
        <section class="product-page-section">
            <div class="container product-details-container">
                <div class="product-image-section">
                    <img src="<?php echo htmlspecialchars($product['image_path'] ?: 'https://placehold.co/600x700/e0e0e0/4a4a4a?text=Image+Not+Found'); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>" class="product-image">
                </div>
                <div class="product-info-panel">
                    <h1><?php echo htmlspecialchars($product['name']); ?></h1>
                    
                    <div class="rating-summary" style="justify-content: flex-start; margin-bottom: 20px;">
                        <span class="stars">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                <i class="fas fa-star <?= ($i <= floor($average_rating)) ? '' : 'fa-star-o' ?>"></i>
                            <?php endfor; ?>
                        </span>
                        <span>(<?= number_format($average_rating, 1) ?>) | <?= $review_count ?> reviews</span>
                    </div>

                    <?php if ($product['discount_percentage'] > 0): ?>
                        <div class="price">
                            LKR <?php echo number_format($product['price'], 2); ?>
                            <span class="original-price">LKR <?php echo number_format($product['price'] / (1 - $product['discount_percentage'] / 100), 2); ?></span>
                        </div>
                    <?php else: ?>
                        <div class="price">LKR <?php echo number_format($product['price'], 2); ?></div>
                    <?php endif; ?>

                    <div class="product-description">
                        <p><?php echo htmlspecialchars($product['description']); ?></p>
                    </div>

                    <?php if (isset($_SESSION['error_message'])): ?>
                        <div style="background-color: var(--error-color); color: white; padding: 10px; border-radius: 5px; margin-bottom: 20px;">
                            <?= htmlspecialchars($_SESSION['error_message']) ?>
                        </div>
                        <?php unset($_SESSION['error_message']); ?>
                    <?php endif; ?>

                    <form method="POST" action="view-product.php?id=<?php echo $product['product_id']; ?>">
                        <input type="hidden" name="action" id="action-input">
                        <input type="hidden" name="variation_id" id="variation-id-input">
                        <input type="hidden" name="product_id" value="<?php echo $product['product_id']; ?>">

                        <div class="product-options">
                            <?php if (!$is_accessory): ?>
                            <div class="option-group">
                                <div class="size-label-container">
                                    <label>Size:</label>
                                    <a href="#" id="open-size-guide">Size Guide <i class="fas fa-ruler-horizontal"></i></a>
                                </div>
                                <div class="option-buttons" id="size-options">
                                    <?php foreach ($sizes as $size): ?>
                                        <span class="option-btn size-option" data-size="<?php echo htmlspecialchars($size); ?>"><?= htmlspecialchars($size); ?></span>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <?php endif; ?>

                            <?php if ($is_accessory || count($colors) > 1): ?>
                            <div class="option-group">
                                <label>Color:</label>
                                <div class="option-buttons" id="color-options">
                                    <?php foreach ($colors as $color): ?>
                                        <?php 
                                            $color_code = '';
                                            switch (strtolower($color)) {
                                                case 'black/yellow': $color_code = 'linear-gradient(to right, black 50%, yellow 50%)'; break;
                                                case 'blue/yellow': $color_code = 'linear-gradient(to right, #001f3f 50%, #f7dc6f 50%)'; break;
                                                case 'red/white': $color_code = 'linear-gradient(to right, red 50%, white 50%)'; break;
                                                case 'red': $color_code = '#ff0000'; break;
                                                case 'blue': $color_code = '#0000ff'; break;
                                                case 'green': $color_code = '#008000'; break;
                                                case 'black': $color_code = '#000000'; break;
                                                case 'white': $color_code = '#ffffff'; break;
                                                case 'purple': $color_code = '#800080'; break;
                                                case 'brown': $color_code = '#a52a2a'; break;
                                                default: $color_code = strtolower($color); break;
                                            }
                                        ?>
                                        <span class="color-swatch" style="background: <?= $color_code ?>;" data-color="<?php echo htmlspecialchars($color); ?>"></span>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>

                        <div class="quantity-selector">
                            <button type="button" class="minus-btn">-</button>
                            <input type="number" name="quantity" value="1" min="1" max="100" class="quantity-input" readonly>
                            <button type="button" class="plus-btn">+</button>
                        </div>

                        <p class="stock-info" id="stock-display">Please select an option to check stock.</p>

                        <div class="action-buttons">
                            <button type="submit" class="btn add-to-cart-btn" id="add-to-cart-btn" disabled>Add to Cart</button>
                            <button type="submit" class="btn buy-now-btn" id="buy-now-btn" disabled>Buy Now</button>
                        </div>
                    </form>

                    <div class="social-share">
                        <h4>Share:</h4>
                        <a href="https://www.facebook.com/sharer/sharer.php?u=<?php echo $encoded_product_url; ?>" target="_blank" aria-label="Share on Facebook"><i class="fab fa-facebook-f"></i></a>
                        <a href="https://api.whatsapp.com/send?text=<?php echo urlencode('Check out this product: ' . $product['name'] . ' - ' . $product_url); ?>" data-action="share/whatsapp/share" target="_blank" aria-label="Share on WhatsApp"><i class="fab fa-whatsapp"></i></a>
                        <a href="https://pinterest.com/pin/create/button/?url=<?php echo $encoded_product_url; ?>&media=<?php echo $encoded_product_image_url; ?>&description=<?php echo $encoded_product_name; ?>" target="_blank" aria-label="Pin on Pinterest"><i class="fab fa-pinterest-p"></i></a>
                        <a href="https://www.instagram.com/" target="_blank" aria-label="Share on Instagram"><i class="fab fa-instagram"></i></a>
                    </div>
                </div>
            </div>
        </section>

        <section class="reviews-section container">
            <div class="reviews-header">
                <h2>Customer Reviews</h2>
            </div>

            <div class="review-list">
                <?php if ($review_count > 0): ?>
                    <?php foreach ($reviews as $review): ?>
                        <div class="review-card">
                            <div class="review-header">
                                <span class="reviewer-name"><?= htmlspecialchars($review['full_name']) ?></span>
                                <span class="review-date"><?= htmlspecialchars(date('F j, Y', strtotime($review['created_at']))) ?></span>
                            </div>
                            <div class="review-rating">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <i class="fas fa-star <?= ($i <= $review['rating']) ? '' : 'fa-star-o' ?>"></i>
                                <?php endfor; ?>
                            </div>
                            <p><?= htmlspecialchars($review['review_text']) ?></p>
                            <?php if ($review['image_path']): ?>
                                <img src="/<?= ltrim(htmlspecialchars($review['image_path']), '/') ?>" alt="Review Image" class="review-image">
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p style="text-align: center;">There are no reviews for this product yet. Be the first to leave one!</p>
                <?php endif; ?>
            </div>

            <?php if ($is_logged_in): ?>
                <div class="review-form-container">
                    <h3>Write a Review</h3>
                    <?php if ($review_message): ?>
                        <div style="padding: 10px; margin-bottom: 15px; border-radius: 5px; color: white; background-color: <?= $review_error ? 'var(--error-color)' : 'var(--success-color)' ?>;">
                            <?= htmlspecialchars($review_message) ?>
                        </div>
                    <?php endif; ?>
                    <form action="view-product.php?id=<?= $product_id ?>" method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="submit_review" value="1">
                        <div class="form-group">
                            <label class="form-label">Your Rating</label>
                            <div class="rating-input">
                                <input type="radio" id="star5" name="rating" value="5" required /><label for="star5" title="5 stars"><i class="fas fa-star"></i></label>
                                <input type="radio" id="star4" name="rating" value="4" /><label for="star4" title="4 stars"><i class="fas fa-star"></i></label>
                                <input type="radio" id="star3" name="rating" value="3" /><label for="star3" title="3 stars"><i class="fas fa-star"></i></label>
                                <input type="radio" id="star2" name="rating" value="2" /><label for="star2" title="2 stars"><i class="fas fa-star"></i></label>
                                <input type="radio" id="star1" name="rating" value="1" /><label for="star1" title="1 star"><i class="fas fa-star"></i></label>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="review_text" class="form-label">Your Review</label>
                            <textarea name="review_text" id="review_text" required></textarea>
                        </div>
                        <div class="form-group">
                            <label for="review_image" class="file-input-label">Upload Image</label>
                            <input type="file" name="review_image" id="review_image" accept="image/jpeg,image/png,image/jpg">
                            <p class="file-input-info">Optional: Upload a photo (JPG, PNG, max 5MB)</p>
                        </div>
                        <button type="submit" class="submit-review-btn">Submit</button>
                    </form>
                </div>
            <?php else: ?>
                <div class="review-form-container" style="text-align: center;">
                    <p>Please <a href="Account.php" style="color: var(--primary-color); text-decoration: underline;">log in</a> to write a review.</p>
                </div>
            <?php endif; ?>
        </section>

        <section class="related-products-section container">
            <h2>You Might Also Like</h2>
            <div class="related-products-grid">
                <?php if (!empty($related_products)): ?>
                    <?php foreach ($related_products as $related_product): ?>
                        <div class="related-product-card">
                            <a href="view-product.php?id=<?php echo $related_product['product_id']; ?>">
                                <img src="<?php echo htmlspecialchars($related_product['image_path'] ?: 'https://placehold.co/300x400/e0e0e0/4a4a4a?text=Image'); ?>" alt="<?php echo htmlspecialchars($related_product['name']); ?>">
                                <div class="card-content">
                                    <h3><?php echo htmlspecialchars($related_product['name']); ?></h3>
                                    <p class="price">LKR <?php echo number_format($related_product['price'], 2); ?></p>
                                </div>
                            </a>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p style="text-align: center; grid-column: 1 / -1;">No related products found in this category.</p>
                <?php endif; ?>
            </div>
        </section>

        <div class="return-link-container">
            <a href="shop.php" class="return-link">
                <i class="fas fa-arrow-left"></i>
                Continue Shopping
            </a>
            <a href="home.php" class="back-to-home-link">
                <i class="fas fa-home"></i>
                Back to Home
            </a>
        </div>
    </main>
    
    <div id="size-guide-modal" class="modal-overlay">
        <div class="modal-content">
            <button class="close-modal">&times;</button>
            <h2>Size Guide</h2>
            <p>Measurements are in centimeters (cm). This is a general guide, and sizes may vary between items.</p>
            <table class="size-chart">
                <thead>
                    <tr>
                        <th>Size</th>
                        <th>Chest</th>
                        <th>Waist</th>
                        <th>Length</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>S</td>
                        <td>92-97</td>
                        <td>76-81</td>
                        <td>69</td>
                    </tr>
                    <tr>
                        <td>M</td>
                        <td>98-102</td>
                        <td>82-86</td>
                        <td>71</td>
                    </tr>
                    <tr>
                        <td>L</td>
                        <td>103-107</td>
                        <td>87-91</td>
                        <td>73</td>
                    </tr>
                    <tr>
                        <td>XL</td>
                        <td>108-112</td>
                        <td>92-96</td>
                        <td>75</td>
                    </tr>
                </tbody>
            </table>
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
        const variations = <?php echo json_encode($variations); ?>;
        const isAccessory = <?php echo json_encode($is_accessory); ?>;
        const sizeOptions = document.querySelectorAll('.size-option');
        const colorOptions = document.querySelectorAll('.color-swatch');
        const quantityInput = document.querySelector('.quantity-input');
        const stockDisplay = document.getElementById('stock-display');
        const addToCartBtn = document.getElementById('add-to-cart-btn');
        const buyNowBtn = document.getElementById('buy-now-btn');
        const actionInput = document.getElementById('action-input');
        const variationIdInput = document.getElementById('variation-id-input');
        
        let selectedSize = isAccessory ? 'One Size' : null;
        let selectedColor = null;
        let currentStock = 0;

        function updateOptions() {
            let selectedVariation = null;

            if (isAccessory) {
                if (selectedColor) {
                    selectedVariation = variations.find(v => v.color === selectedColor);
                }
            } else {
                if (selectedSize && selectedColor) {
                    selectedVariation = variations.find(v => v.size === selectedSize && v.color === selectedColor);
                }
            }

            if (selectedVariation) {
                currentStock = selectedVariation.stock_quantity;
                variationIdInput.value = selectedVariation.variation_id;
                stockDisplay.textContent = `In Stock: ${currentStock}`;
                stockDisplay.className = 'stock-info in-stock';
                if (currentStock > 0) {
                    addToCartBtn.disabled = false;
                    buyNowBtn.disabled = false;
                } else {
                    addToCartBtn.disabled = true;
                    buyNowBtn.disabled = true;
                    stockDisplay.textContent = 'Out of Stock';
                    stockDisplay.className = 'stock-info out-of-stock';
                }
            } else {
                currentStock = 0;
                variationIdInput.value = '';
                if ( (selectedSize || isAccessory) && selectedColor) {
                   stockDisplay.textContent = 'This combination is not available.';
                   stockDisplay.className = 'stock-info out-of-stock';
                } else {
                   stockDisplay.textContent = 'Please select options to check stock.';
                   stockDisplay.className = 'stock-info';
                }
                addToCartBtn.disabled = true;
                buyNowBtn.disabled = true;
            }
            quantityInput.value = 1;
        }

        sizeOptions.forEach(btn => {
            btn.addEventListener('click', () => {
                sizeOptions.forEach(b => b.classList.remove('active'));
                btn.classList.add('active');
                selectedSize = btn.dataset.size;
                updateOptions();
            });
        });

        colorOptions.forEach(swatch => {
            swatch.addEventListener('click', () => {
                colorOptions.forEach(s => s.classList.remove('active'));
                swatch.classList.add('active');
                selectedColor = swatch.dataset.color;
                updateOptions();
            });
        });
        
        document.querySelector('.minus-btn').addEventListener('click', () => {
            if (quantityInput.value > 1) {
                quantityInput.value = parseInt(quantityInput.value) - 1;
            }
        });

        document.querySelector('.plus-btn').addEventListener('click', () => {
            if (parseInt(quantityInput.value) < currentStock) {
                quantityInput.value = parseInt(quantityInput.value) + 1;
            }
        });

        addToCartBtn.addEventListener('click', () => {
            actionInput.value = 'add_to_cart';
        });

        buyNowBtn.addEventListener('click', () => {
            actionInput.value = 'buy_now';
        });

        document.addEventListener('DOMContentLoaded', () => {
            if (isAccessory) {
                const firstColor = document.querySelector('.color-swatch');
                if (firstColor) {
                    firstColor.click();
                }
            }
        });

        // Size Guide Modal Logic
        const openGuideBtn = document.getElementById('open-size-guide');
        const sizeGuideModal = document.getElementById('size-guide-modal');
        
        if(openGuideBtn && sizeGuideModal) {
            const closeGuideBtn = sizeGuideModal.querySelector('.close-modal');

            openGuideBtn.addEventListener('click', (e) => {
                e.preventDefault();
                sizeGuideModal.classList.add('active');
            });

            closeGuideBtn.addEventListener('click', () => {
                sizeGuideModal.classList.remove('active');
            });

            sizeGuideModal.addEventListener('click', (e) => {
                if (e.target === sizeGuideModal) {
                    sizeGuideModal.classList.remove('active');
                }
            });
        }
    </script>
</body>
</html>