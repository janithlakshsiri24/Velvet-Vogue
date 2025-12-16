<?php
session_start();
$conn = new mysqli("localhost", "root", "", "velvet_vouge_admin_1");

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Handle add-to-cart action for logged-in users
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add' && isset($_SESSION['user_id'])) {
    $product_id = (int)$_POST['product_id'];
    $quantity = isset($_POST['quantity']) ? max(1, (int)$_POST['quantity']) : 1;
    
    if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }
    
    if (isset($_SESSION['cart'][$product_id])) {
        $_SESSION['cart'][$product_id] += $quantity;
    } else {
        $_SESSION['cart'][$product_id] = $quantity;
    }
    
    header("Location: cart.php");
    exit();
}

// Define the categories that belong to the Men's Collection
$mens_category_names = "'Premium Shirts', 'T-Shirts', 'Trousers', 'Accessories'";
$categories = $conn->query("SELECT * FROM categories WHERE name IN ($mens_category_names)");

// Handle filter parameters
$category_filter = isset($_GET['category']) && $_GET['category'] !== 'All' ? $_GET['category'] : null;
$size_filter = isset($_GET['size']) && $_GET['size'] !== 'All' ? $_GET['size'] : null;
$price_filter = isset($_GET['price']) && $_GET['price'] !== 'All' ? $_GET['price'] : null;

// Build product query with filters
// Corrected JOIN condition to use `p.product_id`
$query = "SELECT DISTINCT p.* FROM products p INNER JOIN product_categories pc ON p.**product_id** = pc.product_id INNER JOIN categories c ON pc.category_id = c.id";
$conditions = [];
$params = [];
$types = '';

// Initial filter for Men's Collection categories
$conditions[] = "c.name IN ($mens_category_names)";

if ($category_filter) {
    // This overrides the initial filter if a specific category is chosen
    $conditions[0] = "c.name = ?";
    $params[] = $category_filter;
    $types .= 's';
}

if ($size_filter) {
    $conditions[] = "p.size = ?";
    $params[] = $size_filter;
    $types .= 's';
}

if ($price_filter) {
    switch ($price_filter) {
        case '0-6999': $conditions[] = "p.price BETWEEN 0 AND 6999"; break;
        case '7000-14999': $conditions[] = "p.price BETWEEN 7000 AND 14999"; break;
        case '15000-24999': $conditions[] = "p.price BETWEEN 15000 AND 24999"; break;
        case '25000+': $conditions[] = "p.price >= 25000"; break;
    }
}

if (!empty($conditions)) {
    $query .= " WHERE " . implode(" AND ", $conditions);
}

$stmt = $conn->prepare($query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$products = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>VELVET VOGUE - Men's Collection</title>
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
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: var(--font-sans); background-color: var(--white-color); color: var(--secondary-color); line-height: 1.6; }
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
        
        .page-header { background: linear-gradient(rgba(0, 0, 0, 0.5), rgba(0, 0, 0, 0.5)), url('https://images.unsplash.com/photo-1618886614638-80e3c173d31a?q=80&w=1974&auto=format&fit=crop') no-repeat center center/cover; padding: 80px 0; text-align: center; color: white; }
        .page-header h1 { font-size: 3.5rem; color: white; margin-bottom: 10px; }
        .breadcrumb { display: flex; justify-content: center; list-style: none; }
        .breadcrumb li a { color: #eee; text-decoration: none; }
        .breadcrumb li:after { content: '/'; margin: 0 10px; }
        .breadcrumb li:last-child:after { content: ''; }

        .shop-section { padding: 80px 0; }
        .filters { display: flex; flex-wrap: wrap; gap: 30px; margin-bottom: 40px; padding: 20px; background-color: var(--light-color); border-radius: 8px; }
        .filter-group { flex: 1; min-width: 200px; }
        .filter-title { font-weight: 500; font-size: 1.1rem; margin-bottom: 15px; color: var(--dark-color); }
        .filter-options { display: flex; flex-wrap: wrap; gap: 10px; }
        .filter-btn { padding: 8px 15px; background-color: white; border: 1px solid #ddd; border-radius: 20px; cursor: pointer; transition: all 0.3s ease; font-family: var(--font-sans); font-size: 0.9rem; }
        .filter-btn:hover, .filter-btn.active { background-color: var(--primary-color); color: white; border-color: var(--primary-color); }
        
        .product-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(270px, 1fr)); gap: 30px; }
        .product-card { background-color: var(--white-color); border-radius: 8px; overflow: hidden; box-shadow: 0 5px 15px rgba(0,0,0,0.07); transition: transform 0.3s ease, box-shadow 0.3s ease; position: relative; display: flex; flex-direction: column; }
        .product-card:hover { transform: translateY(-5px); box-shadow: 0 10px 20px rgba(0,0,0,0.1); }
        .product-image-container { position: relative; }
        .product-img { height: 350px; object-fit: cover; }
        .discount-badge { position: absolute; top: 15px; left: 15px; background-color: var(--primary-color); color: white; padding: 5px 10px; border-radius: 4px; font-size: 0.8em; font-weight: 500; }
        .product-info { padding: 25px; text-align: left; flex-grow: 1; display: flex; flex-direction: column; }
        .product-title { font-size: 1.25rem; font-weight: 700; margin-bottom: 10px; }
        .price-container { display: flex; align-items: center; gap: 10px; margin-bottom: 20px; font-size: 1.1rem; }
        .original-price { color: #999; text-decoration: line-through; }
        .offer-price, .regular-price { font-weight: 500; color: var(--dark-color); }
        .add-to-cart { display: block; width: 100%; padding: 12px; margin-top: auto; background-color: var(--dark-color); color: white; text-decoration: none; border-radius: 5px; font-weight: 500; font-size: 16px; text-align: center; transition: all 0.3s ease; border: none; cursor: pointer; }
        .add-to-cart:hover { background-color: var(--primary-color); }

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
        
        @media (max-width: 992px) { .footer-container { grid-template-columns: 1fr; } }
        @media (max-width: 768px) { .header-container { flex-direction: column; height: auto; padding: 15px 0; } nav ul { margin-top: 15px; flex-wrap: wrap; justify-content: center; gap: 15px 20px; } .page-header h1 { font-size: 2.5rem; } }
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
                    <li><a href="shop.php">Shop</a></li>
                    <li><a href="categories.php" class="active">Categories</a></li>
                    <li><a href="blog.php">Blog</a></li>
                    <li><a href="about.php">About</a></li>
                    <li><a href="contact.php">Contact</a></li>
                    <li>
                        <a href="cart.php" class="nav-icon">
                            <i class="fas fa-shopping-cart"></i>
                            <span class="icon-badge"><?php echo count($_SESSION['cart'] ?? []); ?></span>
                        </a>
                    </li>
                    <li>
                        <a href="<?php echo isset($_SESSION['user_id']) ? 'profile.php' : 'Account.php'; ?>" class="nav-icon">
                            <i class="fas fa-user"></i>
                        </a>
                    </li>
                </ul>
            </nav>
        </div>
    </header>

    <section class="page-header">
        <div class="container">
            <h1>Men's Collection</h1>
            <ul class="breadcrumb">
                <li><a href="home.php">Home</a></li>
                <li><a href="categories.php">Categories</a></li>
                <li><span>Men's Collection</span></li>
            </ul>
        </div>
    </section>

    <section class="shop-section container">
        <div class="filters">
            <div class="filter-group">
                <div class="filter-title">Categories</div>
                <div class="filter-options">
                    <button class="filter-btn <?php echo !$category_filter ? 'active' : ''; ?>" data-filter="category" data-value="All">All</button>
                    <?php
                    $categories->data_seek(0);
                    while ($category = $categories->fetch_assoc()) {
                        $active = ($category_filter === $category['name']) ? 'active' : '';
                        echo "<button class='filter-btn $active' data-filter='category' data-value='{$category['name']}'>{$category['name']}</button>";
                    }
                    ?>
                </div>
            </div>
            <div class="filter-group">
                <div class="filter-title">Size</div>
                <div class="filter-options">
                     <button class="filter-btn <?php echo !$size_filter ? 'active' : ''; ?>" data-filter="size" data-value="All">All</button>
                    <?php
                    $sizes = ['S', 'M', 'L', 'XL', 'One Size'];
                    foreach ($sizes as $size) {
                        $active = ($size_filter === $size) ? 'active' : '';
                        echo "<button class='filter-btn $active' data-filter='size' data-value='$size'>$size</button>";
                    }
                    ?>
                </div>
            </div>
            <div class="filter-group">
                <div class="filter-title">Price Range</div>
                <div class="filter-options">
                     <button class="filter-btn <?php echo !$price_filter ? 'active' : ''; ?>" data-filter="price" data-value="All">All</button>
                    <?php
                    $price_ranges = [
                        '0-6999' => 'Rs. 0 - Rs. 6,999',
                        '7000-14999' => 'Rs. 7,000 - Rs. 14,999',
                        '15000-24999' => 'Rs. 15,000 - Rs. 24,999',
                        '25000+' => 'Rs. 25,000 +'
                    ];
                    foreach ($price_ranges as $key => $label) {
                        $active = ($price_filter === $key) ? 'active' : '';
                        echo "<button class='filter-btn $active' data-filter='price' data-value='$key'>$label</button>";
                    }
                    ?>
                </div>
            </div>
        </div>

        <div class="product-grid">
            <?php while ($product = $products->fetch_assoc()): ?>
                <div class="product-card">
                    <div class="product-image-container">
                        <?php if ($product['discount_percentage'] > 0): ?>
                            <span class="discount-badge"><?php echo $product['discount_percentage']; ?>% OFF</span>
                        <?php endif; ?>
                        <img src="<?php echo $product['image_path'] ?: 'https://placehold.co/600x700/e0e0e0/4a4a4a?text=Velvet+Vogue'; ?>" alt="<?php echo htmlspecialchars($product['name']); ?>" class="product-img">
                    </div>
                    <div class="product-info">
                        <h3 class="product-title"><?php echo htmlspecialchars($product['name']); ?></h3>
                        <div class="price-container">
                            <?php if ($product['discount_percentage'] > 0): ?>
                                <span class="original-price">Rs. <?php echo number_format($product['price'] / (1 - $product['discount_percentage'] / 100), 2); ?></span>
                                <span class="offer-price">Rs. <?php echo number_format($product['price'], 2); ?></span>
                            <?php else: ?>
                                <span class="regular-price">Rs. <?php echo number_format($product['price'], 2); ?></span>
                            <?php endif; ?>
                        </div>
                        <?php if (isset($_SESSION['user_id'])): ?>
                            <form method="POST" action="Men's Collection.php?<?php echo http_build_query($_GET); ?>">
                                <input type="hidden" name="product_id" value="<?php echo $product['product_id']; ?>">
                                <input type="hidden" name="action" value="add">
                                <button type="submit" class="add-to-cart">Add to Cart</button>
                            </form>
                        <?php else: ?>
                            <a href="Account.php?redirect=Men's Collection.php&product_id=<?php echo $product['product_id']; ?>&quantity=1" class="add-to-cart">Add to Cart</a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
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
    <script>
        document.querySelectorAll('.filter-btn').forEach(button => {
            button.addEventListener('click', () => {
                const filterType = button.getAttribute('data-filter');
                const filterValue = button.getAttribute('data-value');
                const urlParams = new URLSearchParams(window.location.search);
                
                if (button.classList.contains('active') || filterValue === 'All') {
                    urlParams.delete(filterType);
                } else {
                    urlParams.set(filterType, filterValue);
                }
                
                window.location.search = urlParams.toString();
            });
        });
    </script>
</body>
</html>
<?php $conn->close(); ?>