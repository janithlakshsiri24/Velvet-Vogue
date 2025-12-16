<?php
session_start();
header('Content-Type: application/json');

// Check if the user is logged in. If not, return an error.
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Please log in to add items to your wishlist.']);
    exit();
}

$conn = new mysqli("localhost", "root", "", "velvet_vouge_admin_1");
if ($conn->connect_error) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed.']);
    exit();
}

$user_id = $_SESSION['user_id'];
$product_id = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;
$action = $_POST['action'] ?? '';

if ($product_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid product ID.']);
    exit();
}

if ($action === 'add') {
    $sql = "INSERT IGNORE INTO wishlist (user_id, product_id) VALUES (?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $user_id, $product_id);
    $stmt->execute();
    $stmt->close();
} elseif ($action === 'remove') {
    $sql = "DELETE FROM wishlist WHERE user_id = ? AND product_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $user_id, $product_id);
    $stmt->execute();
    $stmt->close();
}

// Get the updated wishlist count
$count_sql = "SELECT COUNT(*) AS count FROM wishlist WHERE user_id = ?";
$stmt_count = $conn->prepare($count_sql);
$stmt_count->bind_param("i", $user_id);
$stmt_count->execute();
$result_count = $stmt_count->get_result();
$wishlist_count = $result_count->fetch_assoc()['count'];
$stmt_count->close();

$conn->close();

echo json_encode(['success' => true, 'wishlist_count' => $wishlist_count]);
?>