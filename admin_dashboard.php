```php
<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

session_start();

// Handle Logout Action
if (isset($_GET['action']) && $_GET['action'] == 'logout') {
    $_SESSION = array();
    session_destroy();
    header("Location: admin_login.php");
    exit();
}

// ==================================================================
// CHANGE 1: UPDATED SESSION CHECK
// Check if the admin is logged in
if (!isset($_SESSION['admin_loggedin']) || $_SESSION['admin_loggedin'] !== true) {
    header("Location: admin_login.php");
    exit();
}
// ==================================================================

$conn = new mysqli("localhost", "root", "", "velvet_vouge_admin_1");

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Handle Category Operations
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_category'])) {
    $name = $conn->real_escape_string($_POST['category_name']);
    $sql = "INSERT INTO categories (name) VALUES (?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $name);
    if ($stmt->execute()) {
        $_SESSION['success_message'] = "Category added successfully!";
    } else {
        $_SESSION['error_message'] = "Error adding category: " . $stmt->error;
    }
    $stmt->close();
    header("Location: admin_dashboard.php?page=manage_categories");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_category'])) {
    $id = (int)$_POST['category_id'];
    $name = $conn->real_escape_string($_POST['category_name']);
    $sql = "UPDATE categories SET name = ? WHERE category_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("si", $name, $id);
    if ($stmt->execute()) {
        $_SESSION['success_message'] = "Category updated successfully!";
    } else {
        $_SESSION['error_message'] = "Error updating category: " . $stmt->error;
    }
    $stmt->close();
    header("Location: admin_dashboard.php?page=manage_categories");
    exit();
}

if (isset($_GET['delete_category'])) {
    $id = (int)$_GET['delete_category'];
    $sql = "DELETE FROM categories WHERE category_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        $_SESSION['success_message'] = "Category deleted successfully!";
    } else {
        $_SESSION['error_message'] = "Error deleting category: " . $stmt->error;
    }
    $stmt->close();
    header("Location: admin_dashboard.php?page=manage_categories");
    exit();
}

// Handle Product Operations
if ($_SERVER['REQUEST_METHOD'] == 'POST' && (isset($_POST['add_product']) || isset($_POST['update_product']))) {
    $product_id = isset($_POST['update_product']) ? (int)$_POST['product_id'] : null;
    $name = $conn->real_escape_string($_POST['name']);
    $description = $conn->real_escape_string($_POST['description']);
    $price = $conn->real_escape_string($_POST['price']);
    $is_new_arrival = $conn->real_escape_string($_POST['is_new_arrival']);
    $is_top_product = $conn->real_escape_string($_POST['is_top_product']);
    $is_hot_deal = $conn->real_escape_string($_POST['is_hot_deal']);
    $discount_percentage = $conn->real_escape_string($_POST['discount_percentage']);
    $categories = isset($_POST['categories']) ? $_POST['categories'] : [];
    $guide_id = isset($_POST['guide_id']) && !empty($_POST['guide_id']) ? (int)$_POST['guide_id'] : null;

    $image_path = '';
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $target_dir = "Uploads/";
        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        $file_ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        $unique_file_name = 'product_' . uniqid() . '.' . $file_ext;
        $target_file = $target_dir . $unique_file_name;
        if (move_uploaded_file($_FILES['image']['tmp_name'], $target_file)) {
            $image_path = $target_file;
        }
    } else if (isset($_POST['current_image_path'])) {
        $image_path = $_POST['current_image_path'];
    }

    if ($product_id) { // Update product
        $sql = "UPDATE products SET name = ?, description = ?, price = ?, image_path = ?, is_new_arrival = ?, is_top_product = ?, is_hot_deal = ?,
        discount_percentage = ?, guide_id = ? WHERE product_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssdssssdii", $name, $description, $price, $image_path, $is_new_arrival, $is_top_product, $is_hot_deal, $discount_percentage,
        $guide_id, $product_id);
    } else { // Add product
        $sql = "INSERT INTO products (name, description, price, image_path, is_new_arrival, is_top_product, is_hot_deal, discount_percentage, guide_id) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssdssssdi", $name, $description, $price, $image_path, $is_new_arrival, $is_top_product, $is_hot_deal, $discount_percentage, $guide_id);
    }

    if ($stmt->execute()) {
        if (!$product_id) {
            $product_id = $conn->insert_id;
            $_SESSION['success_message'] = "Product added successfully!";
        } else {
            $_SESSION['success_message'] = "Product updated successfully!";
            $conn->query("DELETE FROM product_categories WHERE product_id = $product_id");
        }

        foreach ($categories as $category_id) {
            $category_id = (int)$category_id;
            $conn->query("INSERT INTO product_categories (product_id, category_id) VALUES ($product_id, $category_id)");
        }
        
        header("Location: admin_dashboard.php?page=manage_products");
        exit();
    } else {
        $_SESSION['error_message'] = "Error: " . $stmt->error;
        header("Location: admin_dashboard.php?page=manage_products");
        exit();
    }
    $stmt->close();
}

if (isset($_GET['delete_product'])) {
    $id = (int)$_GET['delete_product'];
    $conn->query("DELETE FROM products WHERE product_id = $id");
    $_SESSION['success_message'] = "Product deleted successfully!";
    header("Location: admin_dashboard.php?page=manage_products");
    exit();
}

// Handle Variation Delete
if (isset($_GET['page']) && $_GET['page'] == 'manage_variations' && isset($_GET['delete_variation']) && isset($_GET['product_id'])) {
    $variation_id = (int)$_GET['delete_variation'];
    $variation_product_id = (int)$_GET['product_id'];
    $sql = "DELETE FROM product_variations WHERE variation_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $variation_id);
    if ($stmt->execute()) {
        $_SESSION['success_message'] = "Variation deleted successfully!";
    } else {
        $_SESSION['error_message'] = "Error deleting variation: " . $stmt->error;
    }
    $stmt->close();
    header("Location: admin_dashboard.php?page=manage_variations&product_id=" . $variation_product_id);
    exit();
}

// START: Redesigned Variations Management Logic
// Handle defining the available options (attributes) and generating variations
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['define_attributes'])) {
    $product_id = (int)$_POST['product_id'];
    
    // Delete old attributes for this product
    $delete_stmt = $conn->prepare("DELETE FROM product_attributes WHERE product_id = ?");
    $delete_stmt->bind_param("i", $product_id);
    $delete_stmt->execute();
    $delete_stmt->close();
    
    $insert_stmt = $conn->prepare("INSERT INTO product_attributes (product_id, attribute_type, attribute_value) VALUES (?, ?, ?)");

    // Process Sizes
    $sizes = array_map('trim', explode(',', $_POST['available_sizes']));
    foreach ($sizes as $size) {
        if (!empty($size)) {
            $type = 'size';
            $insert_stmt->bind_param("iss", $product_id, $type, $size);
            $insert_stmt->execute();
        }
    }
    
    // Process Colors
    $colors = array_map('trim', explode(',', $_POST['available_colors']));
    foreach ($colors as $color) {
        if (!empty($color)) {
            $type = 'color';
            $insert_stmt->bind_param("iss", $product_id, $type, $color);
            $insert_stmt->execute();
        }
    }
    
    $insert_stmt->close();

    // Handle default stock and generate variations
    $default_stock = (int)($_POST['default_stock'] ?? 0);
    
    // Delete old variations for this product
    $delete_var_stmt = $conn->prepare("DELETE FROM product_variations WHERE product_id = ?");
    $delete_var_stmt->bind_param("i", $product_id);
    $delete_var_stmt->execute();
    $delete_var_stmt->close();
    
    // Generate new variations if default_stock is provided
    if ($default_stock >= 0) {
        $insert_var_stmt = $conn->prepare("INSERT INTO product_variations (product_id, size, color, stock_quantity) VALUES (?, ?, ?, ?)");
        foreach ($sizes as $size) {
            if (!empty($size)) {
                foreach ($colors as $color) {
                    if (!empty($color)) {
                        $insert_var_stmt->bind_param("issi", $product_id, $size, $color, $default_stock);
                        $insert_var_stmt->execute();
                    }
                }
            }
        }
        $insert_var_stmt->close();
    }
    
    $_SESSION['success_message'] = "Product options saved successfully! Variations generated with default stock quantity of " . $default_stock . ".";
    header("Location: admin_dashboard.php?page=manage_variations&product_id=" . $product_id);
    exit();
}
// END: Redesigned Variations Management Logic

// Handle Size Guide Operations
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_size_guide'])) {
    $title = $conn->real_escape_string($_POST['title']);
    $content = $conn->real_escape_string($_POST['content']);
    $sql = "INSERT INTO size_guides (title, content) VALUES (?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $title, $content);
    $stmt->execute();
    $stmt->close();
    $_SESSION['success_message'] = "Size guide added successfully!";
    header("Location: admin_dashboard.php?page=manage_size_guides");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_size_guide'])) {
    $guide_id = (int)$_POST['guide_id'];
    $title = $conn->real_escape_string($_POST['title']);
    $content = $conn->real_escape_string($_POST['content']);
    $sql = "UPDATE size_guides SET title = ?, content = ? WHERE guide_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssi", $title, $content, $guide_id);
    $stmt->execute();
    $stmt->close();
    $_SESSION['success_message'] = "Size guide updated successfully!";
    header("Location: admin_dashboard.php?page=manage_size_guides");
    exit();
}

if (isset($_GET['delete_size_guide'])) {
    $id = (int)$_GET['delete_size_guide'];
    // Before deleting, un-assign this guide from any products using it
    $conn->query("UPDATE products SET guide_id = NULL WHERE guide_id = $id");
    
    $sql = "DELETE FROM size_guides WHERE guide_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        $_SESSION['success_message'] = "Size guide deleted successfully!";
    } else {
        $_SESSION['error_message'] = "Error deleting size guide: " . $stmt->error;
    }
    $stmt->close();
    header("Location: admin_dashboard.php?page=manage_size_guides");
    exit();
}

// Handle Related Products
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['manage_related_products'])) {
    $product_id = (int)$_POST['product_id'];
    $related_products = isset($_POST['related_products']) ? $_POST['related_products'] : [];

    $conn->query("DELETE FROM related_products WHERE product_id = $product_id");

    foreach ($related_products as $related_product_id) {
        $related_product_id = (int)$related_product_id;
        $conn->query("INSERT INTO related_products (product_id, related_product_id) VALUES ($product_id, $related_product_id)");
    }
    $_SESSION['success_message'] = "Related products updated successfully!";
    header("Location: admin_dashboard.php?page=manage_recommendations&product_id=$product_id");
    exit();
}

// Handle Discount Codes
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_discount_code'])) {
    $code = $conn->real_escape_string($_POST['code']);
    $type = $conn->real_escape_string($_POST['type']);
    $value = (float)$_POST['value'];
    $expiry_date = $_POST['expiry_date'] ? $conn->real_escape_string($_POST['expiry_date']) : null;
    $max_uses = (int)($_POST['max_uses'] ?? 0); // Patched

    $sql = "INSERT INTO discount_codes (code, type, value, expiry_date, max_uses, used_count) VALUES (?, ?, ?, ?, ?, 0)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssdsi", $code, $type, $value, $expiry_date, $max_uses);
    if ($stmt->execute()) {
        $_SESSION['success_message'] = "Discount code added successfully!";
    } else {
        $_SESSION['error_message'] = "Error adding discount code: " . $stmt->error;
    }
    $stmt->close();
    header("Location: admin_dashboard.php?page=manage_discounts");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_discount_code'])) {
    $discount_id = (int)($_POST['discount_id'] ?? 0); // Patched
    $code = $conn->real_escape_string($_POST['code']);
    $type = $conn->real_escape_string($_POST['type']);
    $value = (float)$_POST['value'];
    $expiry_date = $_POST['expiry_date'] ? $conn->real_escape_string($_POST['expiry_date']) : null;
    $max_uses = (int)$_POST['max_uses'] ?? 0; // Patched

    $sql = "UPDATE discount_codes SET code = ?, type = ?, value = ?, expiry_date = ?, max_uses = ? WHERE discount_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssdsii", $code, $type, $value, $expiry_date, $max_uses, $discount_id);
    if ($stmt->execute()) {
        $_SESSION['success_message'] = "Discount code updated successfully!";
    } else {
        $_SESSION['error_message'] = "Error updating discount code: " . $stmt->error;
    }
    $stmt->close();
    header("Location: admin_dashboard.php?page=manage_discounts");
    exit();
}

if (isset($_GET['delete_discount_code'])) {
    $id = (int)($_GET['delete_discount_code'] ?? 0); // Patched
    $sql = "DELETE FROM discount_codes WHERE discount_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        $_SESSION['success_message'] = "Discount code deleted successfully!";
    } else {
        $_SESSION['error_message'] = "Error deleting discount code: " . $stmt->error;
    }
    $stmt->close();
    header("Location: admin_dashboard.php?page=manage_discounts");
    exit();
}

// Handle Newsletter Subscribers
if (isset($_GET['blacklist_subscriber'])) {
    $id = (int)($_GET['blacklist_subscriber'] ?? 0); // Patched
    $sql = "UPDATE newsletter_subscribers SET is_blacklisted = 1 WHERE subscriber_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        $_SESSION['success_message'] = "Subscriber blacklisted successfully!";
    } else {
        $_SESSION['error_message'] = "Error blacklisting subscriber: " . $stmt->error;
    }
    $stmt->close();
    header("Location: admin_dashboard.php?page=newsletter_subscribers");
    exit();
}

if (isset($_GET['export_subscribers'])) {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="subscribers_export.csv"');
    $output = fopen('php://output', 'w');
    fputcsv($output, ['ID', 'Email', 'Subscribed At', 'Blacklisted']);
    $subscribers = $conn->query("SELECT subscriber_id, email, subscribed_at, is_blacklisted FROM newsletter_subscribers");
    while ($row = $subscribers->fetch_assoc()) {
        fputcsv($output, [
            $row['subscriber_id'] ?? '',
            $row['email'] ?? '',
            $row['subscribed_at'] ?? '',
            ($row['is_blacklisted'] ?? 0) ? 'Yes' : 'No'
        ]);
    }
    fclose($output);
    exit();
}

// Handle Social Media Settings
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_social_settings'])) {
    $social_settings = [
        'facebook' => isset($_POST['facebook']) ? 1 : 0,
        'whatsapp' => isset($_POST['whatsapp']) ? 1 : 0,
        'pinterest' => isset($_POST['pinterest']) ? 1 : 0,
        'instagram' => isset($_POST['instagram']) ? 1 : 0
    ];
    file_put_contents('social_settings.json', json_encode($social_settings));
    $_SESSION['success_message'] = "Social media settings updated successfully!";
    header("Location: admin_dashboard.php?page=social_settings");
    exit();
}

// Handle Order Status Update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_order_status'])) {
    $order_id = (int)$_POST['order_id'];
    $new_status = $conn->real_escape_string($_POST['new_status']);
    $notes = $conn->real_escape_string($_POST['notes']);
    
    // ==================================================================
    // CHANGE 2: USE CORRECT ADMIN SESSION VARIABLE
    $admin_id = $_SESSION['admin_id']; // Use the correct admin session variable
    // ==================================================================

    $current_order_status_query = $conn->query("SELECT order_status FROM orders WHERE order_id = $order_id");
    $current_order_status_row = $current_order_status_query->fetch_assoc();
    $old_status = $current_order_status_row['order_status'];

    $update_sql = "UPDATE orders SET order_status = ? WHERE order_id = ?";
    $stmt_update = $conn->prepare($update_sql);
    $stmt_update->bind_param("si", $new_status, $order_id);
    $stmt_update->execute();
    $stmt_update->close();

    $history_sql = "INSERT INTO order_history (order_id, status_old, status_new, changed_by_admin_id, notes) VALUES (?, ?, ?, ?, ?)";
    $stmt_history = $conn->prepare($history_sql);
    $stmt_history->bind_param("issis", $order_id, $old_status, $new_status, $admin_id, $notes);
    $stmt_history->execute();
    $stmt_history->close();

    $_SESSION['success_message'] = "Order #{$order_id} status updated to " . ucfirst($new_status) . "!";
    header("Location: admin_dashboard.php?page=orders");
    exit();
}

// Handle Review Management
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['manage_review_action'])) {
    $review_id = (int)$_POST['review_id'];
    $action = $_POST['manage_review_action'];

    if ($action === 'approve') {
        $sql = "UPDATE product_reviews SET status = 'approved' WHERE review_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $review_id);
        $stmt->execute();
        $_SESSION['success_message'] = "Review #{$review_id} approved!";
    } elseif ($action === 'reject') {
        $sql = "UPDATE product_reviews SET status = 'rejected' WHERE review_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $review_id);
        $stmt->execute();
        $_SESSION['success_message'] = "Review #{$review_id} rejected!";
    } elseif ($action === 'delete') {
        $review_query = $conn->query("SELECT image_path FROM product_reviews WHERE review_id = $review_id");
        if ($review_query && $review_row = $review_query->fetch_assoc()) {
            if ($review_row['image_path'] && file_exists($review_row['image_path'])) {
                unlink($review_row['image_path']);
            }
        }
        $sql = "DELETE FROM product_reviews WHERE review_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $review_id);
        $stmt->execute();
        $_SESSION['success_message'] = "Review #{$review_id} deleted.";
    } elseif ($action === 'edit') {
        $review_text = $conn->real_escape_string($_POST['review_text']);
        $rating = (int)$_POST['rating'];
        $sql = "UPDATE product_reviews SET review_text = ?, rating = ? WHERE review_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sii", $review_text, $rating, $review_id);
        $stmt->execute();
        $_SESSION['success_message'] = "Review #{$review_id} updated.";
    }
    
    if (isset($stmt)) $stmt->close();
    header("Location: admin_dashboard.php?page=manage_reviews");
    exit();
}

// Fetch data for different pages
$page = isset($_GET['page']) ? $_GET['page'] : 'dashboard';

$products_result = $conn->query("
    SELECT 
        p.*, 
        GROUP_CONCAT(c.name SEPARATOR ', ') as categories_names, 
        sg.title as size_guide_title 
    FROM products p 
    LEFT JOIN product_categories pc ON p.product_id = pc.product_id 
    LEFT JOIN categories c ON pc.category_id = c.category_id 
    LEFT JOIN size_guides sg ON p.guide_id = sg.guide_id 
    GROUP BY p.product_id 
    ORDER BY p.product_id DESC
");

$categories_result = $conn->query("SELECT * FROM categories ORDER BY name ASC");
$users_result = $conn->query("SELECT id, full_name, email, phone_number, town_city, shipping_address, zip_code FROM users");
$orders_result = $conn->query("SELECT o.*, u.full_name, bd.full_name as billing_full_name, bd.email as billing_email, bd.phone_number as billing_phone, bd.street_address, bd.city, bd.country, pd.payment_method, pd.payment_status, pd.transaction_id FROM orders o LEFT JOIN users u ON o.user_id = u.id LEFT JOIN billing_details bd ON o.billing_id = bd.billing_id LEFT JOIN payment_details pd ON o.payment_id = pd.payment_id ORDER BY o.order_id DESC");
$inquiries_result = $conn->query("SELECT * FROM inquiries ORDER BY id DESC");
$size_guides_result = $conn->query("SELECT * FROM size_guides ORDER BY created_at DESC");
$discount_codes_result = $conn->query("SELECT * FROM discount_codes ORDER BY created_at DESC");
$subscribers_result = $conn->query("SELECT * FROM newsletter_subscribers ORDER BY subscribed_at DESC");

// ==================================================================
// CHANGE 3.1: FETCH ADMIN NAMES FROM 'admins' TABLE
$admin_names_map = [];
// Fetch names from the new 'admins' table
$admin_users_query = $conn->query("SELECT id, username FROM admins");
while ($admin_user = $admin_users_query->fetch_assoc()) {
    $admin_names_map[$admin_user['id']] = $admin_user['username'];
}
// ==================================================================

$order_history_result = false;
if ($page == 'view_order_history' && isset($_GET['order_id'])) {
    $view_order_id = (int)$_GET['order_id'];
    // ==================================================================
    // CHANGE 3.2: JOIN WITH 'admins' TABLE FOR ORDER HISTORY
    // Join with the 'admins' table instead of 'users'
    $order_history_result = $conn->query("SELECT oh.*, a.username as admin_name FROM order_history oh LEFT JOIN admins a ON oh.changed_by_admin_id = a.id WHERE oh.order_id = $view_order_id ORDER BY oh.change_timestamp ASC");
    // ==================================================================
    $main_order_details_query = $conn->query("SELECT o.*, u.full_name, pd.payment_method, pd.payment_status FROM orders o LEFT JOIN users u ON o.user_id = u.id LEFT JOIN payment_details pd ON o.payment_id = pd.payment_id WHERE o.order_id = $view_order_id");
    $main_order_details = $main_order_details_query ? $main_order_details_query->fetch_assoc() : null;
}

// For product edit form
$edit_product = null;
if ($page == 'manage_products' && isset($_GET['edit_product'])) {
    $edit_product_id = (int)$_GET['edit_product'];
    $edit_query = $conn->query("
        SELECT p.*, GROUP_CONCAT(pc.category_id) as selected_category_ids
        FROM products p 
        LEFT JOIN product_categories pc ON p.product_id = pc.product_id 
        WHERE p.product_id = $edit_product_id 
        GROUP BY p.product_id
    ");
    if ($edit_query && $edit_query->num_rows > 0) {
        $edit_product = $edit_query->fetch_assoc();
        $edit_product['selected_category_ids'] = $edit_product['selected_category_ids'] ? explode(',', $edit_product['selected_category_ids']) : [];
    }
}

// START: Data Fetching for New Variations Page
$variation_product_id = null;
$product_name = '';
$product_attributes_string = ['sizes' => '', 'colors' => ''];
$product_attributes_array = ['sizes' => [], 'colors' => []];
$product_variations = [];
if ($page == 'manage_variations' && isset($_GET['product_id'])) {
    $variation_product_id = (int)$_GET['product_id'];

    // Fetch product name
    $product_name_query = $conn->query("SELECT name FROM products WHERE product_id = $variation_product_id");
    $product_name_row = $product_name_query->fetch_assoc();
    $product_name = $product_name_row ? $product_name_row['name'] : '';

    // 1. Fetch defined attributes (sizes and colors)
    $attr_sql = "SELECT attribute_type, attribute_value FROM product_attributes WHERE product_id = ?";
    $stmt_attr = $conn->prepare($attr_sql);
    $stmt_attr->bind_param("i", $variation_product_id);
    $stmt_attr->execute();
    $attr_result = $stmt_attr->get_result();
    while($row = $attr_result->fetch_assoc()) {
        if ($row['attribute_type'] == 'size') {
            $product_attributes_array['sizes'][] = $row['attribute_value'];
        } elseif ($row['attribute_type'] == 'color') {
            $product_attributes_array['colors'][] = $row['attribute_value'];
        }
    }
    $stmt_attr->close();
    $product_attributes_string['sizes'] = implode(', ', $product_attributes_array['sizes']);
    $product_attributes_string['colors'] = implode(', ', $product_attributes_array['colors']);

    // 2. Fetch existing variations
    $stock_sql = "SELECT variation_id, size, color, stock_quantity FROM product_variations WHERE product_id = ?";
    $stmt_stock = $conn->prepare($stock_sql);
    $stmt_stock->bind_param("i", $variation_product_id);
    $stmt_stock->execute();
    $stock_result = $stmt_stock->get_result();
    while($row = $stock_result->fetch_assoc()) {
        $product_variations[] = $row;
    }
    $stmt_stock->close();
}
// END: Data Fetching for New Variations Page

// For size guide edit form
$edit_size_guide = null;
if ($page == 'manage_size_guides' && isset($_GET['edit_size_guide'])) {
    $edit_guide_id = (int)$_GET['edit_size_guide'];
    $edit_size_guide_query = $conn->query("SELECT * FROM size_guides WHERE guide_id = $edit_guide_id");
    if ($edit_size_guide_query && $edit_size_guide_query->num_rows > 0) {
        $edit_size_guide = $edit_size_guide_query->fetch_assoc();
    }
}

// For discount code edit form
$edit_discount_code = null;
if ($page == 'manage_discounts' && isset($_GET['edit_discount_code'])) {
    $edit_discount_id = (int)$_GET['edit_discount_code'];
    $edit_discount_query = $conn->query("SELECT * FROM discount_codes WHERE discount_id = $edit_discount_id");
    if ($edit_discount_query && $edit_discount_query->num_rows > 0) {
        $edit_discount_code = $edit_discount_query->fetch_assoc();
    }
}

// For related products
$related_products_data = [];
if ($page == 'manage_recommendations' && (isset($_GET['product_id']) || isset($_POST['product_id']))) {
    $selected_product_id = (int)($_GET['product_id'] ?? $_POST['product_id']);
    $related_products_query = $conn->query("SELECT related_product_id FROM related_products WHERE product_id = $selected_product_id");
    while ($row = $related_products_query->fetch_assoc()) {
        $related_products_data[] = $row['related_product_id'];
    }
}


// Fetch reviews for the review management page
if ($page == 'manage_reviews') {
    $reviews_sql = "SELECT pr.*, u.full_name, p.name as product_name 
                                FROM product_reviews pr
                                JOIN users u ON pr.user_id = u.id
                                JOIN products p ON pr.product_id = p.product_id
                                ORDER BY pr.created_at DESC";
    $reviews_result = $conn->query($reviews_sql);
}

// Load social media settings
$social_settings = file_exists('social_settings.json') ? json_decode(file_get_contents('social_settings.json'), true) : [
    'facebook' => 1,
    'whatsapp' => 1,
    'pinterest' => 1,
    'instagram' => 1
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Velvet Vogue</title>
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
            --font-serif: 'Playfair Display', serif;
            --font-sans: 'Roboto', sans-serif;
            --success-color: #28a745;
            --warning-color: #ffc107;
            --info-color: #17a2b8;
            --danger-color: #dc3545;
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
            display: flex;
        }

        /* 1. Layout & Structure */
        .sidebar {
            width: 260px;
            background-color: var(--dark-color);
            color: var(--light-color);
            position: fixed;
            height: 100%;
            overflow-y: auto;
        }
        
        .sidebar-header {
            padding: 20px;
            text-align: center;
            border-bottom: 1px solid #333;
        }
        
        .sidebar-header h2 {
            color: var(--white-color);
            font-family: var(--font-serif);
            white-space: nowrap;
        }
        
        .sidebar-menu {
            list-style: none;
            padding: 0;
            margin: 0;
            flex-grow: 1;
        }

        .sidebar-menu a {
            display: flex;
            align-items: center;
            color: #ccc;
            text-decoration: none;
            padding: 15px 20px;
            transition: all 0.3s ease;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .sidebar-menu a:hover,
        .sidebar-menu a.active {
            background-color: var(--primary-color);
            color: var(--white-color);
        }

        .sidebar-menu a i {
            width: 25px;
            text-align: center;
            margin-right: 15px;
            font-size: 18px;
        }
        
        .main-content {
            flex-grow: 1;
            padding: 30px;
            margin-left: 260px;
            transition: margin-left 0.3s ease;
        }
        
        /* 2. Visual Enhancements */
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }
        
        .header h1 {
            font-size: 2rem;
            font-family: var(--font-serif);
        }
        
        .notifications-icon {
            font-size: 1.5rem;
            color: var(--secondary-color);
            position: relative;
            cursor: pointer;
        }

        .notifications-icon .notification-badge {
            position: absolute;
            top: -5px;
            right: -5px;
            background-color: var(--danger-color);
            color: white;
            border-radius: 50%;
            padding: 4px;
            font-size: 10px;
            width: 20px;
            height: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        /* 3. Dashboard Components */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: var(--white-color);
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            display: flex;
            align-items: center;
            gap: 20px;
            transition: transform 0.2s ease;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
        }
        
        .stat-card .icon-container {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            background-color: var(--light-color);
            color: var(--primary-color);
            font-size: 24px;
        }

        .stat-card .content h3 {
            font-size: 1.1rem;
            margin: 0;
            color: var(--secondary-color);
        }

        .stat-card .content p {
            font-size: 2.2rem;
            font-weight: 700;
            color: var(--dark-color);
            margin: 0;
        }
        
        .card {
            background: var(--white-color);
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            margin-bottom: 30px;
        }
        
        .card h2 {
            font-family: var(--font-serif);
            margin-bottom: 20px;
        }
        
        .table-responsive {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0 10px;
            min-width: 700px;
        }
        
        thead th {
            background-color: transparent;
            font-weight: 500;
            color: #999;
            text-transform: uppercase;
            font-size: 0.9em;
            padding-bottom: 10px;
        }
        
        tbody tr {
            background-color: #fff;
            border-radius: 8px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
            transition: all 0.2s ease;
        }

        tbody tr:hover {
            background-color: var(--light-color);
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }

        th, td {
            padding: 15px;
            border: none;
            text-align: left;
            vertical-align: middle;
        }
        
        td:first-child {
            border-top-left-radius: 8px;
            border-bottom-left-radius: 8px;
        }
        
        td:last-child {
            border-top-right-radius: 8px;
            border-bottom-right-radius: 8px;
        }

        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 500;
        }
        
        .form-control {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 8px;
            transition: border-color 0.2s ease;
        }
        
        .form-control:focus {
            outline: none;
            border-color: var(--primary-color);
        }
        
        .btn {
            display: inline-block;
            padding: 10px 20px;
            background-color: var(--primary-color);
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 500;
            border: none;
            transition: background-color 0.2s ease;
            cursor: pointer;
        }
        
        .btn:hover {
            background-color: #6a1aab;
        }
        
        .btn-danger {
            background-color: var(--danger-color);
        }
        
        .btn-danger:hover {
            background-color: #c9302c;
        }
        
        .btn-success {
            background-color: var(--success-color);
        }
        
        .btn-success:hover {
            background-color: #218838;
        }
        
        .btn-info {
            background-color: var(--info-color);
        }
        
        .btn-info:hover {
            background-color: #138496;
        }
        .btn-warning {
            background-color: var(--warning-color);
        }
        
        .btn-warning:hover {
            background-color: #e0a800;
        }

        .btn-secondary {
            background-color: #6c757d;
            border-color: #6c757d;
        }
        
        .btn-secondary:hover {
            background-color: #5a6268;
        }

        .status-badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.85em;
            font-weight: 500;
            display: inline-block;
            text-transform: capitalize;
        }
        
        .status-pending { background-color: #fff3cd; color: #856404; }
        .status-processing { background-color: #d1ecf1; color: #0c5460; }
        .status-shipped { background-color: #e2e3e5; color: #383d41; }
        .status-delivered { background-color: #d4edda; color: #155724; }
        .status-cancelled { background-color: #f8d7da; color: #721c24; }
        .status-approved { background-color: #d4edda; color: #155724; }
        .status-rejected { background-color: #f8d7da; color: #721c24; }

        .alert-success {
            background-color: #d4edda;
            color: #155724;
            padding: 15px;
            border: 1px solid #c3e6cb;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        
        .alert-error {
            background-color: #f8d7da;
            color: #721c24;
            padding: 15px;
            border: 1px solid #f5c6cb;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        /* Order History Specific Styles */
        .order-history-timeline {
            border-left: 2px solid #e0e0e0;
            padding-left: 20px;
            margin-top: 20px;
        }
        
        .timeline-item {
            position: relative;
            margin-bottom: 25px;
            padding-bottom: 15px;
        }
        
        .timeline-item::before {
            content: '';
            position: absolute;
            left: -28px;
            top: 0;
            width: 14px;
            height: 14px;
            border-radius: 50%;
            background-color: var(--primary-color);
            border: 3px solid var(--white-color);
        }
        
        .timeline-item h4 {
            font-size: 1rem;
            color: var(--dark-color);
            margin-bottom: 5px;
        }
        
        .timeline-item p {
            font-size: 0.9rem;
            color: var(--secondary-color);
        }
        
        .timeline-item .timestamp {
            font-size: 0.8em;
            color: #999;
            margin-top: 5px;
        }
        
        .order-history-details-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 1px solid #ddd;
        }

        /* Review Image Styles */
        .review-image {
            max-width: 100px;
            height: auto;
            border-radius: 8px;
            border: 1px solid #ddd;
            margin-top: 10px;
        }

        /* Form Grid for Size Guides */
        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        @media (max-width: 768px) {
            .form-grid {
                grid-template-columns: 1fr;
            }
        }

        /* 4. Mobile-Friendly Design */
        @media (max-width: 768px) {
            .sidebar {
                width: 100%;
                height: auto;
                position: static;
                flex-direction: row;
                justify-content: space-between;
                align-items: center;
                padding: 10px 20px;
            }
            .sidebar-header {
                padding: 0;
                border: none;
            }
            .sidebar-header h2 {
                font-size: 1.5rem;
            }
            .sidebar-menu {
                display: none;
                flex-direction: column;
                width: 100%;
                background-color: var(--dark-color);
                position: absolute;
                top: 60px;
                left: 0;
                z-index: 999;
            }
            .sidebar-menu.show {
                display: flex;
            }
            .main-content {
                padding: 20px;
                margin-left: 0;
            }
            .stats-grid {
                grid-template-columns: 1fr;
            }
            .order-history-details-grid {
                grid-template-columns: 1fr;
            }
            .table-responsive {
                overflow-x: auto;
            }
        }
    </style>
</head>
<body>
    <div class="sidebar">
        <div class="sidebar-header">
            <h2>VELVET VOGUE</h2>
        </div>
        <nav class="sidebar-menu">
            <a href="?page=dashboard" class="<?= $page == 'dashboard' ? 'active' : '' ?>"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
            <a href="?page=manage_products" class="<?= $page == 'manage_products' ? 'active' : '' ?>"><i class="fas fa-box"></i> Manage Products</a>
            <a href="?page=manage_categories" class="<?= $page == 'manage_categories' ? 'active' : '' ?>"><i class="fas fa-tags"></i> Manage Categories</a>
            <a href="?page=manage_variations" class="<?= $page == 'manage_variations' ? 'active' : '' ?>"><i class="fas fa-puzzle-piece"></i> Manage Variations</a>
            <a href="?page=manage_size_guides" class="<?= $page == 'manage_size_guides' ? 'active' : '' ?>"><i class="fas fa-ruler-horizontal"></i> Manage Size Guides</a>
            <a href="?page=manage_recommendations" class="<?= $page == 'manage_recommendations' ? 'active' : '' ?>"><i class="fas fa-thumbs-up"></i> Manage Recommendations</a>
            <a href="?page=manage_discounts" class="<?= $page == 'manage_discounts' ? 'active' : '' ?>"><i class="fas fa-ticket-alt"></i> Manage Discounts</a>
            <a href="?page=newsletter_subscribers" class="<?= $page == 'newsletter_subscribers' ? 'active' : '' ?>"><i class="fas fa-envelope-open-text"></i> Newsletter Subscribers</a>
            <a href="?page=manage_reviews" class="<?= $page == 'manage_reviews' ? 'active' : '' ?>"><i class="fas fa-star-half-alt"></i> Manage Reviews</a>
            <a href="?page=social_settings" class="<?= $page == 'social_settings' ? 'active' : '' ?>"><i class="fas fa-share-alt"></i> Social Settings</a>
            <a href="?page=users" class="<?= $page == 'users' ? 'active' : '' ?>"><i class="fas fa-users"></i> Users</a>
            <a href="?page=orders" class="<?= $page == 'orders' ? 'active' : '' ?>"><i class="fas fa-shopping-cart"></i> Orders</a>
            <a href="?page=customer_inquiries" class="<?= $page == 'customer_inquiries' ? 'active' : '' ?>"><i class="fas fa-envelope"></i> Inquiries</a>
            <a href="?action=logout"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </nav>
    </div>

    <main class="main-content">
        <header class="header">
            <h1><?php echo ucfirst(str_replace('_', ' ', $page)); ?></h1>
            <div class="notifications-icon">
                <i class="fas fa-bell"></i>
                <?php 
                $pending_inquiries_count = $conn->query("SELECT COUNT(*) FROM inquiries WHERE status = 'new'")->fetch_row()[0];
                $pending_reviews_count = $conn->query("SELECT COUNT(*) FROM product_reviews WHERE status = 'pending'")->fetch_row()[0];
                $total_notifications = $pending_inquiries_count + $pending_reviews_count;
                if ($total_notifications > 0): 
                ?>
                <span class="notification-badge"><?= $total_notifications ?></span>
                <?php endif; ?>
            </div>
        </header>

        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="alert-success">
                <?= htmlspecialchars($_SESSION['success_message']); ?>
            </div>
            <?php unset($_SESSION['success_message']); ?>
        <?php endif; ?>
        <?php if (isset($_SESSION['error_message'])): ?>
            <div class="alert-error">
                <?= htmlspecialchars($_SESSION['error_message']); ?>
            </div>
            <?php unset($_SESSION['error_message']); ?>
        <?php endif; ?>

        <?php if ($page == 'dashboard'): ?>
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="icon-container"><i class="fas fa-box-open"></i></div>
                    <div class="content"><h3>Total Products</h3><p><?= $products_result->num_rows ?></p></div>
                </div>
                <div class="stat-card">
                    <div class="icon-container"><i class="fas fa-users"></i></div>
                    <div class="content"><h3>Total Users</h3><p><?= $users_result->num_rows ?></p></div>
                </div>
                <div class="stat-card">
                    <div class="icon-container"><i class="fas fa-shopping-cart"></i></div>
                    <div class="content"><h3>Total Orders</h3><p><?= $orders_result->num_rows ?></p></div>
                </div>
                <div class="stat-card">
                    <div class="icon-container"><i class="fas fa-envelope"></i></div>
                    <div class="content"><h3>Pending Inquiries</h3><p><?= $pending_inquiries_count ?></p></div>
                </div>
                <div class="stat-card">
                    <div class="icon-container"><i class="fas fa-star"></i></div>
                    <div class="content"><h3>Pending Reviews</h3><p><?= $pending_reviews_count ?></p></div>
                </div>
            </div>
            <div class="card">
                <h2>Recent Orders</h2>
                <div class="table-responsive">
                    <table>
                        <thead><tr><th>Order ID</th><th>Customer</th><th>Amount</th><th>Status</th></tr></thead>
                        <tbody>
                            <?php $orders_result->data_seek(0); while ($order = $orders_result->fetch_assoc()): ?>
                                <tr>
                                    <td>#<?= htmlspecialchars($order['order_id'] ?? '') ?></td>
                                    <td><?= htmlspecialchars(($order['full_name'] ?? $order['billing_full_name']) ?? '') ?></td>
                                    <td>Rs. <?= number_format($order['total_amount'] ?? 0, 2) ?></td>
                                    <td><span class="status-badge status-<?= strtolower($order['order_status'] ?? '') ?>"><?= ucfirst(htmlspecialchars($order['order_status'] ?? '')) ?></span></td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php elseif ($page == 'manage_products'): ?>
            <div class="card">
                <h2><?= $edit_product ? 'Edit Product' : 'Add New Product' ?></h2><br>
                <form method="post" enctype="multipart/form-data">
                    <?php if ($edit_product): ?>
                        <input type="hidden" name="product_id" value="<?= $edit_product['product_id'] ?>">
                        <input type="hidden" name="current_image_path" value="<?= htmlspecialchars($edit_product['image_path'] ?? '') ?>">
                    <?php endif; ?>
                    <div class="form-grid">
                        <div class="form-group"><label>Name</label><input type="text" class="form-control" name="name" value="<?= htmlspecialchars($edit_product['name'] ?? '') ?>" required></div>
                        <div class="form-group"><label>Price</label><input type="number" step="0.01" class="form-control" name="price" value="<?= htmlspecialchars($edit_product['price'] ?? '') ?>" required></div>
                    </div>
                    <div class="form-group"><label>Description</label><textarea class="form-control" name="description" required><?= htmlspecialchars($edit_product['description'] ?? '') ?></textarea></div>
                    <div class="form-grid">
                        <div class="form-group">
                            <label>Image</label>
                            <?php if ($edit_product && !empty($edit_product['image_path'])): ?>
                                <img src="<?= htmlspecialchars($edit_product['image_path']) ?>" alt="Current Image" width="100" style="margin-bottom: 10px; display: block;">
                                <p>Upload new image to replace current one:</p>
                            <?php endif; ?>
                            <input type="file" class="form-control" name="image" accept="image/jpeg,image/png,image/jpg">
                        </div>
                        <div class="form-group">
                            <label>Size Guide</label>
                            <select name="guide_id" class="form-control">
                                <option value="">None (No Size Guide)</option>
                                <?php
                                $all_guides_result = $conn->query("SELECT guide_id, title FROM size_guides ORDER BY title ASC");
                                while ($sg = $all_guides_result->fetch_assoc()): ?>
                                    <option value="<?= $sg['guide_id'] ?>" <?= ($edit_product && isset($edit_product['guide_id']) && $edit_product['guide_id'] == $sg['guide_id']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($sg['title']) ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                    </div>
                    <div class="form-grid">
                        <div class="form-group">
                            <label>New Arrival</label>
                            <select name="is_new_arrival" class="form-control">
                                <option value="yes" <?= (isset($edit_product['is_new_arrival']) && $edit_product['is_new_arrival'] == 'yes') ? 'selected' : '' ?>>Yes</option>
                                <option value="no" <?= (!isset($edit_product['is_new_arrival']) || $edit_product['is_new_arrival'] == 'no') ? 'selected' : '' ?>>No</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Top Product</label>
                            <select name="is_top_product" class="form-control">
                                <option value="yes" <?= (isset($edit_product['is_top_product']) && $edit_product['is_top_product'] == 'yes') ? 'selected' : '' ?>>Yes</option>
                                <option value="no" <?= (!isset($edit_product['is_top_product']) || $edit_product['is_top_product'] == 'no') ? 'selected' : '' ?>>No</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-grid">
                        <div class="form-group">
                            <label>Hot Deal</label>
                            <select name="is_hot_deal" class="form-control">
                                <option value="yes" <?= (isset($edit_product['is_hot_deal']) && $edit_product['is_hot_deal'] == 'yes') ? 'selected' : '' ?>>Yes</option>
                                <option value="no" <?= (!isset($edit_product['is_hot_deal']) || $edit_product['is_hot_deal'] == 'no') ? 'selected' : '' ?>>No</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Discount (%)</label>
                            <input type="number" class="form-control" name="discount_percentage" value="<?= htmlspecialchars($edit_product['discount_percentage'] ?? '0') ?>">
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Categories</label>
                        <select name="categories[]" class="form-control" multiple required>
                            <?php 
                            $categories_result->data_seek(0); 
                            while ($cat = $categories_result->fetch_assoc()): 
                                $selected = '';
                                if ($edit_product && in_array($cat['category_id'], $edit_product['selected_category_ids'])) {
                                    $selected = 'selected';
                                }
                            ?>
                                <option value="<?= $cat['category_id'] ?>" <?= $selected ?>><?= htmlspecialchars($cat['name']) ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <button type="submit" name="<?= $edit_product ? 'update_product' : 'add_product' ?>" class="btn"><?= $edit_product ? 'Update Product' : 'Add Product' ?></button>
                    <?php if ($edit_product): ?>
                        <a href="?page=manage_products" class="btn btn-secondary">Cancel Edit</a>
                    <?php endif; ?>
                </form>
            </div>
            <div class="card">
                <h2>Product List</h2>
                <div class="table-responsive">
                    <table>
                        <thead><tr><th>Image</th><th>Name</th><th>Price</th><th>Categories</th><th>Size Guide</th><th>Actions</th></tr></thead>
                        <tbody>
                            <?php $products_result->data_seek(0); while ($row = $products_result->fetch_assoc()): ?>
                                <tr>
                                    <td><img src="<?= htmlspecialchars($row['image_path'] ?? 'https://via.placeholder.com/50') ?>" alt="" width="50" style="border-radius: 5px;"></td>
                                    <td><?= htmlspecialchars($row['name'] ?? '') ?></td>
                                    <td>Rs. <?= number_format($row['price'] ?? 0, 2) ?></td>
                                    <td><?= htmlspecialchars($row['categories_names'] ?? '') ?></td>
                                    <td><?= htmlspecialchars($row['size_guide_title'] ?? 'None') ?></td>
                                    <td>
                                        <a href="?page=manage_products&edit_product=<?= $row['product_id'] ?? '' ?>" class="btn btn-info" style="padding: 8px 12px;">Edit</a>
                                        <a href="?page=manage_products&delete_product=<?= $row['product_id'] ?? '' ?>" class="btn btn-danger" style="padding: 8px 12px;" onclick="return confirm('Are you sure?')">Delete</a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php elseif ($page == 'manage_categories'): ?>
            <div class="card">
                <h2>Add New Product Category</h2><br>
                <form method="post" class="add-category-form">
                    <div class="form-group">
                        <label for="category_name">Category Name</label>
                        <input type="text" id="category_name" name="category_name" class="form-control" required>
                    </div>
                    <button type="submit" name="add_category" class="btn btn-success">Add Category</button>
                </form>
            </div>
            <div class="card">
                <h2>Category List</h2>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $categories_result->data_seek(0); while ($cat = $categories_result->fetch_assoc()): ?>
                                <tr>
                                    <td><?= htmlspecialchars($cat['category_id'] ?? '') ?></td>
                                    <td>
                                        <form method="post" style="display:inline-flex; gap:10px;">
                                            <input type="hidden" name="category_id" value="<?= $cat['category_id'] ?? '' ?>">
                                            <input type="text" name="category_name" value="<?= htmlspecialchars($cat['name'] ?? '') ?>" class="form-control" style="width: auto;">
                                            <button type="submit" name="update_category" class="btn">Update</button>
                                        </form>
                                    </td>
                                    <td>
                                        <a href="?page=manage_categories&delete_category=<?= $cat['category_id'] ?? '' ?>" class="btn btn-danger" style="padding: 8px 12px;" onclick="return confirm('Are you sure?')">Delete</a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php elseif ($page == 'manage_variations'): ?>
            <div class="card">
                <h2>Manage Product Variations</h2>
                <form method="get">
                    <input type="hidden" name="page" value="manage_variations">
                    <div class="form-group">
                        <label for="product_id_selector">Select a Product</label>
                        <select name="product_id" id="product_id_selector" class="form-control" onchange="this.form.submit()">
                            <option value="">-- Choose a Product --</option>
                            <?php 
                            $products_list_result = $conn->query("SELECT product_id, name FROM products ORDER BY name ASC");
                            while ($product_item = $products_list_result->fetch_assoc()): ?>
                                <option value="<?= $product_item['product_id'] ?>" <?= ($variation_product_id == $product_item['product_id']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($product_item['name']) ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                </form>
            </div>

            <?php if ($variation_product_id): ?>
                <div class="card">
                    <h3>Define Available Options & Generate Variations</h3>
                    <p>Enter comma-separated values for sizes and colors available for this product. Specify a default stock quantity to automatically set for all generated variations.</p><br>
                    <form method="post">
                        <input type="hidden" name="product_id" value="<?= $variation_product_id ?>">
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="available_sizes">Available Sizes</label>
                                <input type="text" id="available_sizes" name="available_sizes" class="form-control" placeholder="e.g., S, M, L, XL" value="<?= htmlspecialchars($product_attributes_string['sizes']) ?>">
                            </div>
                            <div class="form-group">
                                <label for="available_colors">Available Colors</label>
                                <input type="text" id="available_colors" name="available_colors" class="form-control" placeholder="e.g., Red, Blue, Black" value="<?= htmlspecialchars($product_attributes_string['colors']) ?>">
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="default_stock">Default Stock Quantity</label>
                            <input type="number" id="default_stock" name="default_stock" class="form-control" min="0" value="0" placeholder="e.g., 10">
                        </div>
                        <button type="submit" name="define_attributes" class="btn btn-success">Save Options & Generate Variations</button>
                    </form>
                </div>

                <div class="card">
                    <h3>Current Variations for <?= htmlspecialchars($product_name) ?></h3>
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>Size</th>
                                    <th>Color</th>
                                    <th>Stock Quantity</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($product_variations)): ?>
                                    <?php foreach ($product_variations as $var): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($var['size']) ?></td>
                                            <td><?= htmlspecialchars($var['color']) ?></td>
                                            <td><?= $var['stock_quantity'] ?></td>
                                            <td>
                                                <a href="?page=manage_variations&product_id=<?= $variation_product_id ?>&delete_variation=<?= $var['variation_id'] ?>" class="btn btn-danger" style="padding: 8px 12px;" onclick="return confirm('Are you sure you want to delete this variation?')">Delete</a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="4">No variations yet. Define options above to generate.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endif; ?>

        <?php elseif ($page == 'manage_size_guides'): ?>
            <div class="card">
                <h2><?= $edit_size_guide ? 'Edit Size Guide' : 'Add New Size Guide' ?></h2><br>
                <form method="post">
                    <?php if ($edit_size_guide): ?>
                        <input type="hidden" name="guide_id" value="<?= $edit_size_guide['guide_id'] ?>">
                    <?php endif; ?>
                    <div class="form-group">
                        <label for="title">Title</label>
                        <input type="text" id="title" name="title" class="form-control" value="<?= htmlspecialchars($edit_size_guide['title'] ?? '') ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="content">Content (HTML)</label>
                        <textarea id="content" name="content" class="form-control" rows="10" required><?= htmlspecialchars($edit_size_guide['content'] ?? '') ?></textarea>
                    </div>
                    <button type="submit" name="<?= $edit_size_guide ? 'update_size_guide' : 'add_size_guide' ?>" class="btn"><?= $edit_size_guide ? 'Update Size Guide' : 'Add Size Guide' ?></button>
                    <?php if ($edit_size_guide): ?>
                        <a href="?page=manage_size_guides" class="btn btn-secondary">Cancel Edit</a>
                    <?php endif; ?>
                </form>
            </div>
            <div class="card">
                <h2>Size Guides List</h2>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Title</th>
                                <th>Created At</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $size_guides_result->data_seek(0); while ($sg = $size_guides_result->fetch_assoc()): ?>
                                <tr>
                                    <td><?= htmlspecialchars($sg['guide_id'] ?? '') ?></td>
                                    <td><?= htmlspecialchars($sg['title'] ?? '') ?></td>
                                    <td><?= htmlspecialchars(date('Y-m-d', strtotime($sg['created_at'] ?? ''))) ?></td>
                                    <td>
                                        <a href="?page=manage_size_guides&edit_size_guide=<?= $sg['guide_id'] ?? '' ?>" class="btn btn-info" style="padding: 8px 12px;">Edit</a>
                                        <a href="?page=manage_size_guides&delete_size_guide=<?= $sg['guide_id'] ?? '' ?>" class="btn btn-danger" style="padding: 8px 12px;" onclick="return confirm('Are you sure?')">Delete</a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php elseif ($page == 'manage_recommendations'): ?>
            <div class="card">
                <h2>Manage Related Products</h2><br>
                <form method="post" action="?page=manage_recommendations">
                    <div class="form-group">
                        <label for="product_id">Select Product</label>
                        <select name="product_id" id="product_id" class="form-control" required onchange="this.form.submit()">
                            <option value="">Select a product to configure</option>
                            <?php 
                            $products_list_result = $conn->query("SELECT product_id, name FROM products ORDER BY name ASC");
                            while ($product_item = $products_list_result->fetch_assoc()): ?>
                                <option value="<?= $product_item['product_id'] ?>" <?= (isset($selected_product_id) && $selected_product_id == $product_item['product_id']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($product_item['name']) ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <?php if (isset($selected_product_id)): ?>
                        <div class="form-group">
                            <label>Select Related Products</label>
                            <select name="related_products[]" class="form-control" multiple size="10">
                                <?php 
                                $products_list_result->data_seek(0);
                                while ($product_item = $products_list_result->fetch_assoc()): 
                                    if ($product_item['product_id'] != $selected_product_id): ?>
                                        <option value="<?= $product_item['product_id'] ?>" <?= in_array($product_item['product_id'], $related_products_data) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($product_item['name']) ?>
                                        </option>
                                    <?php endif; ?>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <button type="submit" name="manage_related_products" class="btn">Update Related Products</button>
                    <?php endif; ?>
                </form>
            </div>
        <?php elseif ($page == 'manage_discounts'): ?>
            <div class="card">
                <h2><?= $edit_discount_code ? 'Edit Discount Code' : 'Add New Discount Code' ?></h2><br>
                <form method="post">
                    <?php if ($edit_discount_code): ?>
                        <input type="hidden" name="discount_id" value="<?= $edit_discount_code['discount_id'] ?>">
                    <?php endif; ?>
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="code">Code</label>
                            <input type="text" id="code" name="code" class="form-control" value="<?= htmlspecialchars($edit_discount_code['code'] ?? '') ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="type">Type</label>
                            <select id="type" name="type" class="form-control" required>
                                <option value="percentage" <?= (isset($edit_discount_code['type']) && $edit_discount_code['type'] == 'percentage') ? 'selected' : '' ?>>Percentage</option>
                                <option value="fixed" <?= (isset($edit_discount_code['type']) && $edit_discount_code['type'] == 'fixed') ? 'selected' : '' ?>>Fixed Amount</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="value">Value</label>
                            <input type="number" step="0.01" id="value" name="value" class="form-control" value="<?= htmlspecialchars($edit_discount_code['value'] ?? '') ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="expiry_date">Expiry Date</label>
                            <input type="date" id="expiry_date" name="expiry_date" class="form-control" value="<?= htmlspecialchars($edit_discount_code['expiry_date'] ?? '') ?>">
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="max_uses">Max Uses (0 for unlimited)</label>
                        <input type="number" id="max_uses" name="max_uses" class="form-control" value="<?= htmlspecialchars($edit_discount_code['max_uses'] ?? '0') ?>">
                    </div>
                    <button type="submit" name="<?= $edit_discount_code ? 'update_discount_code' : 'add_discount_code' ?>" class="btn"><?= $edit_discount_code ? 'Update Discount Code' : 'Add Discount Code' ?></button>
                    <?php if ($edit_discount_code): ?>
                        <a href="?page=manage_discounts" class="btn btn-secondary">Cancel Edit</a>
                    <?php endif; ?>
                </form>
            </div>
            <div class="card">
                <h2>Discount Codes List</h2>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Code</th>
                                <th>Type</th>
                                <th>Value</th>
                                <th>Expiry Date</th>
                                <th>Uses</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $discount_codes_result->data_seek(0); while ($dc = $discount_codes_result->fetch_assoc()): ?>
                                <tr>
                                    <td><?= htmlspecialchars($dc['discount_id'] ?? '') ?></td>
                                    <td><?= htmlspecialchars($dc['code'] ?? '') ?></td>
                                    <td><?= ucfirst(htmlspecialchars($dc['type'] ?? '')) ?></td>
                                    <td><?= ($dc['type'] ?? '') == 'percentage' ? htmlspecialchars($dc['value'] ?? '') . '%' : 'Rs. ' . number_format($dc['value'] ?? 0, 2) ?></td>
                                    <td><?= htmlspecialchars($dc['expiry_date'] ?? 'None') ?></td>
                                    <td><?= ($dc['max_uses'] ?? 0) > 0 ? htmlspecialchars(($dc['used_count'] ?? 0) . '/' . ($dc['max_uses'] ?? 0)) : htmlspecialchars(($dc['used_count'] ?? 0) . '/Unlimited') ?></td>
                                    <td>
                                        <a href="?page=manage_discounts&edit_discount_code=<?= $dc['discount_id'] ?? '' ?>" class="btn btn-info" style="padding: 8px 12px;">Edit</a>
                                        <a href="?page=manage_discounts&delete_discount_code=<?= $dc['discount_id'] ?? '' ?>" class="btn btn-danger" style="padding: 8px 12px;" onclick="return confirm('Are you sure?')">Delete</a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php elseif ($page == 'newsletter_subscribers'): ?>
            <div class="card">
                <h2>Newsletter Subscribers</h2>
                <a href="?page=newsletter_subscribers&export_subscribers=1" class="btn" style="margin-bottom: 20px;">Export as CSV</a>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Email</th>
                                <th>Subscribed At</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $subscribers_result->data_seek(0); while ($sub = $subscribers_result->fetch_assoc()): ?>
                            <tr>
                                <td><?= htmlspecialchars($sub['subscriber_id'] ?? '') ?></td>
                                <td><?= htmlspecialchars($sub['email'] ?? '') ?></td>
                                <td><?= htmlspecialchars(date('Y-m-d H:i', strtotime($sub['subscribed_at'] ?? ''))) ?></td>
                                <td><?= ($sub['is_blacklisted'] ?? 0) ? 'Blacklisted' : 'Active' ?></td>
                                <td>
                                    <?php if (!($sub['is_blacklisted'] ?? 0)): ?>
                                        <a href="?page=newsletter_subscribers&blacklist_subscriber=<?= $sub['subscriber_id'] ?? '' ?>" class="btn btn-danger" style="padding: 8px 12px;" onclick="return confirm('Are you sure you want to blacklist this subscriber?')">Blacklist</a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php elseif ($page == 'manage_reviews'): ?>
            <div class="card">
                <h2>Manage Product Reviews</h2>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Product</th>
                                <th>User</th>
                                <th>Rating</th>
                                <th>Review</th>
                                <th>Image</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (isset($reviews_result)): while ($review = $reviews_result->fetch_assoc()): ?>
                            <tr>
                                <td><?= $review['review_id'] ?></td>
                                <td><?= htmlspecialchars($review['product_name'] ?? '') ?></td>
                                <td><?= htmlspecialchars($review['full_name'] ?? '') ?></td>
                                <td><?= str_repeat('⭐', $review['rating'] ?? 0) ?></td>
                                <td style="max-width: 250px;"><?= nl2br(htmlspecialchars($review['review_text'] ?? '')) ?></td>
                                <td>
                                    <?php if (!empty($review['image_path']) && file_exists($review['image_path'])): ?>
                                        <a href="<?= htmlspecialchars($review['image_path']) ?>" target="_blank">
                                            <img src="<?= htmlspecialchars($review['image_path']) ?>" class="review-image" alt="Review Image">
                                        </a>
                                    <?php else: ?>
                                        N/A
                                    <?php endif; ?>
                                </td>
                                <td><span class="status-badge status-<?= strtolower($review['status'] ?? '') ?>"><?= ucfirst(htmlspecialchars($review['status'] ?? '')) ?></span></td>
                                <td>
                                    <div style="display: flex; flex-direction: column; gap: 5px; min-width: 120px;">
                                        <?php if (($review['status'] ?? '') == 'pending'): ?>
                                            <form method="post" style="margin: 0;">
                                                <input type="hidden" name="review_id" value="<?= $review['review_id'] ?>">
                                                <button type="submit" name="manage_review_action" value="approve" class="btn btn-success" style="padding: 5px; width: 100%;">Approve</button>
                                            </form>
                                            <form method="post" style="margin: 0;">
                                                <input type="hidden" name="review_id" value="<?= $review['review_id'] ?>">
                                                <button type="submit" name="manage_review_action" value="reject" class="btn btn-warning" style="padding: 5px; width: 100%;">Reject</button>
                                            </form>
                                        <?php endif; ?>
                                        <form method="post" style="margin: 0;">
                                            <input type="hidden" name="review_id" value="<?= $review['review_id'] ?>">
                                            <button type="submit" name="manage_review_action" value="delete" class="btn btn-danger" style="padding: 5px; width: 100%;" onclick="return confirm('Are you sure?')">Delete</button>
                                        </form>
                                        
                                        <details style="margin-top: 10px;">
                                            <summary style="cursor: pointer; padding: 5px; background: #f0f0f0; border-radius: 5px; text-align: center;">Edit</summary>
                                            <form method="post" style="margin-top: 10px; padding: 10px; border: 1px solid #ddd; border-radius: 5px;">
                                                <input type="hidden" name="review_id" value="<?= $review['review_id'] ?>">
                                                <div class="form-group">
                                                    <label>Rating</label>
                                                    <input type="number" name="rating" min="1" max="5" value="<?= $review['rating'] ?? 0 ?>" class="form-control">
                                                </div>
                                                <div class="form-group">
                                                    <label>Text</label>
                                                    <textarea name="review_text" class="form-control" rows="3"><?= htmlspecialchars($review['review_text'] ?? '') ?></textarea>
                                                </div>
                                                <button type="submit" name="manage_review_action" value="edit" class="btn btn-info">Save</button>
                                            </form>
                                        </details>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php elseif ($page == 'social_settings'): ?>
            <div class="card">
                <h2>Social Media Share Settings</h2>
                <p>Enable or disable social media share buttons on the product view page.</p><br>
                <form method="post">
                    <div class="form-group">
                        <label><input type="checkbox" name="facebook" value="1" <?= $social_settings['facebook'] ? 'checked' : '' ?>> Facebook</label>
                    </div>
                    <div class="form-group">
                        <label><input type="checkbox" name="whatsapp" value="1" <?= $social_settings['whatsapp'] ? 'checked' : '' ?>> WhatsApp</label>
                    </div>
                    <div class="form-group">
                        <label><input type="checkbox" name="pinterest" value="1" <?= $social_settings['pinterest'] ? 'checked' : '' ?>> Pinterest</label>
                    </div>
                    <div class="form-group">
                        <label><input type="checkbox" name="instagram" value="1" <?= $social_settings['instagram'] ? 'checked' : '' ?>> Instagram</label>
                    </div>
                    <button type="submit" name="update_social_settings" class="btn">Save Settings</button>
                </form>
            </div>
        <?php elseif ($page == 'users'): ?>
            <div class="card">
                <h2>Registered Users</h2>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Full Name</th>
                                <th>Email</th>
                                <th>Phone</th>
                                <th>Address</th>
                                <th>Role</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $users_result->data_seek(0); while ($user = $users_result->fetch_assoc()): ?>
                            <tr>
                                <td><?= htmlspecialchars($user['id'] ?? '') ?></td>
                                <td><?= htmlspecialchars($user['full_name'] ?? '') ?></td>
                                <td><?= htmlspecialchars($user['email'] ?? '') ?></td>
                                <td><?= htmlspecialchars($user['phone_number'] ?? '') ?></td>
                                <td><?= htmlspecialchars(($user['shipping_address'] ?? '') . ', ' . ($user['town_city'] ?? '') . ' ' . ($user['zip_code'] ?? '')) ?></td>
                                <td><?= ($user['is_admin'] ?? 0) ? 'Admin' : 'Customer' ?></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php elseif ($page == 'orders'): ?>
            <div class="card">
                <h2>Manage Orders</h2>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>Order ID</th>
                                <th>Customer</th>
                                <th>Total</th>
                                <th>Payment</th>
                                <th>Order Status</th>
                                <th>Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $orders_result->data_seek(0); while ($order = $orders_result->fetch_assoc()): ?>
                            <tr>
                                <td>#<?= htmlspecialchars($order['order_id'] ?? '') ?></td>
                                <td><?= htmlspecialchars(($order['full_name'] ?? $order['billing_full_name']) ?? '') ?></td>
                                <td>Rs. <?= number_format($order['total_amount'] ?? 0, 2) ?></td>
                                <td>
                                    <?= ucfirst($order['payment_method'] ?? 'N/A') ?><br>
                                    <span class="status-badge status-<?= strtolower($order['payment_status'] ?? 'pending') ?>"><?= ucfirst($order['payment_status'] ?? 'Pending') ?></span>
                                </td>
                                <td style="min-width: 200px;">
                                    <form method="post">
                                        <input type="hidden" name="order_id" value="<?= $order['order_id'] ?>">
                                        <select name="new_status" class="form-control" style="margin-bottom: 5px;">
                                            <?php foreach (['pending', 'processing', 'shipped', 'delivered', 'cancelled'] as $status): ?>
                                                <option value="<?= $status ?>" <?= ($order['order_status'] ?? '') == $status ? 'selected' : '' ?>><?= ucfirst($status) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <input type="text" name="notes" placeholder="Optional notes..." class="form-control" style="margin-bottom: 5px;">
                                        <button type="submit" name="update_order_status" class="btn btn-info" style="width: 100%; padding: 5px;">Update</button>
                                    </form>
                                </td>
                                <td><?= htmlspecialchars(date('Y-m-d H:i', strtotime($order['order_date'] ?? ''))) ?></td>
                                <td>
                                    <a href="?page=view_order_history&order_id=<?= $order['order_id'] ?>" class="btn">View History</a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php elseif ($page == 'view_order_history' && $main_order_details): ?>
            <a href="?page=orders" class="btn btn-secondary" style="margin-bottom: 20px;">&larr; Back to Orders</a>
            <div class="card">
                <h2>Order History for #<?= htmlspecialchars($main_order_details['order_id'] ?? '') ?></h2>
                <div class="order-history-details-grid">
                    <div><strong>Customer:</strong> <?= htmlspecialchars($main_order_details['full_name'] ?? '') ?></div>
                    <div><strong>Total Amount:</strong> Rs. <?= number_format($main_order_details['total_amount'] ?? 0, 2) ?></div>
                    <div><strong>Payment Method:</strong> <?= ucfirst(htmlspecialchars($main_order_details['payment_method'] ?? '')) ?></div>
                    <div><strong>Payment Status:</strong> <span class="status-badge status-<?= strtolower($main_order_details['payment_status'] ?? '') ?>"><?= ucfirst(htmlspecialchars($main_order_details['payment_status'] ?? '')) ?></span></div>
                    <div><strong>Current Status:</strong> <span class="status-badge status-<?= strtolower($main_order_details['order_status'] ?? '') ?>"><?= ucfirst(htmlspecialchars($main_order_details['order_status'] ?? '')) ?></span></div>
                    <div><strong>Order Date:</strong> <?= htmlspecialchars(date('Y-m-d H:i', strtotime($main_order_details['order_date'] ?? ''))) ?></div>
                </div>

                <h3>Status Timeline</h3>
                <div class="order-history-timeline">
                    <?php if($order_history_result && $order_history_result->num_rows > 0): ?>
                        <?php $order_history_result->data_seek(0); while ($history = $order_history_result->fetch_assoc()): ?>
                        <div class="timeline-item">
                            <h4>
                                Status changed from
                                <span class="status-badge status-<?= strtolower($history['status_old'] ?? '') ?>"><?= ucfirst(htmlspecialchars($history['status_old'] ?? '')) ?></span>
                                to
                                <span class="status-badge status-<?= strtolower($history['status_new'] ?? '') ?>"><?= ucfirst(htmlspecialchars($history['status_new'] ?? '')) ?></span>
                            </h4>
                            <p><strong>Notes:</strong> <?= !empty($history['notes']) ? nl2br(htmlspecialchars($history['notes'])) : '<em>No notes added.</em>' ?></p>
                            <div class="timestamp">
                                Changed by admin: <strong><?= htmlspecialchars($history['admin_name'] ?? 'ID ' . ($history['changed_by_admin_id'] ?? '')) ?></strong> on <?= htmlspecialchars(date('Y-m-d H:i', strtotime($history['change_timestamp'] ?? ''))) ?>
                            </div>
                        </div>
                        <?php endwhile; ?>
                    <?php endif; ?>
                    <div class="timeline-item">
                        <h4>Order Placed</h4>
                        <div class="timestamp">On <?= htmlspecialchars(date('Y-m-d H:i', strtotime($main_order_details['order_date'] ?? ''))) ?></div>
                    </div>
                </div>
            </div>
        <?php elseif ($page == 'customer_inquiries'): ?>
            <div class="card">
                <h2>Customer Inquiries</h2>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Subject</th>
                                <th>Message</th>
                                <th>Received At</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $inquiries_result->data_seek(0); while ($inquiry = $inquiries_result->fetch_assoc()): ?>
                            <tr>
                                <td><?= htmlspecialchars($inquiry['id'] ?? '') ?></td>
                                <td><?= htmlspecialchars($inquiry['name'] ?? '') ?></td>
                                <td><?= htmlspecialchars($inquiry['email'] ?? '') ?></td>
                                <td><?= htmlspecialchars($inquiry['subject'] ?? '') ?></td>
                                <td style="max-width: 250px;"><?= nl2br(htmlspecialchars($inquiry['message'] ?? '')) ?></td>
                                <td><?= htmlspecialchars(date('Y-m-d H:i', strtotime($inquiry['received_at'] ?? ''))) ?></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    </main>

</body>
</html>