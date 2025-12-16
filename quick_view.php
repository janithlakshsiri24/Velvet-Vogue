<?php
session_start();
$conn = new mysqli("localhost", "root", "", "velvet_vouge_admin_1");

if ($conn->connect_error) {
    die(json_encode(['success' => false, 'message' => 'Database connection failed: ' . $conn->connect_error]));
}

header('Content-Type: application/json');

if (isset($_GET['product_id'])) {
    $productId = $_GET['product_id'];

    $sql_product = "SELECT * FROM products WHERE product_id = ?";
    $stmt_product = $conn->prepare($sql_product);
    $stmt_product->bind_param("i", $productId);
    $stmt_product->execute();
    $product_result = $stmt_product->get_result();

    if ($product_result->num_rows > 0) {
        $product = $product_result->fetch_assoc();

        $sql_variations = "SELECT size, color, stock_quantity FROM product_variations WHERE product_id = ?";
        $stmt_variations = $conn->prepare($sql_variations);
        $stmt_variations->bind_param("i", $productId);
        $stmt_variations->execute();
        $variations_result = $stmt_variations->get_result();

        $grouped_variations = [];
        $available_colors = [];
        $available_sizes = [];

        if ($variations_result->num_rows > 0) {
            while ($row = $variations_result->fetch_assoc()) {
                $color = $row['color'];
                $size = $row['size'];
                $stock = $row['stock_quantity'];

                if (!in_array($color, $available_colors)) {
                    $available_colors[] = $color;
                }
                if (!in_array($size, $available_sizes)) {
                    $available_sizes[] = $size;
                }
                
                if (!isset($grouped_variations[$color])) {
                    $grouped_variations[$color] = [];
                }
                $grouped_variations[$color][$size] = $stock;
            }
        }
        
        sort($available_sizes);
        sort($available_colors);

        $price = (float) $product['price'];
        $discount_percentage = (int) $product['discount_percentage'];
        $original_price = $price;
        $offer_price = $price;

        if ($discount_percentage > 0) {
            $original_price = $price / (1 - $discount_percentage / 100);
            $offer_price = $price;
        }

        $response = [
            'success' => true,
            'product' => [
                'id' => $product['product_id'],
                'name' => htmlspecialchars($product['name']),
                'description' => htmlspecialchars($product['description']),
                'price' => number_format($offer_price, 2),
                'original_price' => number_format($original_price, 2),
                'discount' => $discount_percentage,
                'image_path' => htmlspecialchars($product['image_path']),
                'colors' => $available_colors,
                'sizes' => $available_sizes,
                'grouped_variations' => $grouped_variations
            ]
        ];
        echo json_encode($response);
    } else {
        echo json_encode(['success' => false, 'message' => 'Product not found.']);
    }

    $stmt_product->close();
    $stmt_variations->close();
} else {
    echo json_encode(['success' => false, 'message' => 'Product ID is missing.']);
}
$conn->close();
?>