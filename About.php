<?php
$servername = "localhost";
$username = "root";
$password = "";
$database = "velvet_vouge_admin_1";

$conn = mysqli_connect($servername, $username, $password, $database);

if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

session_start();

// Handle logout action
if (isset($_GET['action']) && $_GET['action'] == 'logout') {
    $_SESSION = array();
    session_destroy();
    header("Location: home.php");
    exit();
}

// Prepare success/error messages from other handlers like newsletter
$success_message = $_SESSION['success_message'] ?? null;
$error_message = $_SESSION['error_message'] ?? null;
unset($_SESSION['success_message']);
unset($_SESSION['error_message']);

$is_logged_in = isset($_SESSION['user_id']);
$cart_count = isset($_SESSION['cart']) ? count($_SESSION['cart']) : 0;
$is_admin = isset($_SESSION['is_admin']) && $_SESSION['is_admin'] == 1;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>VELVET VOGUE - About Us</title>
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
            --font-serif: 'Playfair Display', serif;
            --font-sans: 'Roboto', sans-serif;
            --success-color: #28a745;
            --error-color: #d90429;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: var(--font-sans);
            background-color: var(--white-color);
            color: var(--secondary-color);
            line-height: 1.6;
        }
        .container {
            width: 90%;
            max-width: 1200px;
            margin: 0 auto;
        }
        h1, h2, h3 {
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
            background: linear-gradient(rgba(0, 0, 0, 0.5), rgba(0, 0, 0, 0.5)), url('https://images.unsplash.com/photo-1519389950473-47ba0277781c?q=80&w=2070&auto=format&fit=crop') no-repeat center center/cover;
            padding: 80px 0;
            text-align: center;
            color: white;
            height: 40vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .page-header h1 {
            font-size: 3.5rem;
            color: white;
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
        .content-section {
            padding: 100px 0;
        }
        .about-section {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 60px;
            align-items: center;
            margin-bottom: 100px;
        }
        .about-image img {
            width: 100%;
            height: auto;
            border-radius: 8px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        .about-content h2 {
            font-size: 2.8rem;
            margin-bottom: 20px;
        }
        .about-content p {
            margin-bottom: 20px;
            font-size: 1.1rem;
            line-height: 1.8;
        }
        .btn {
            display: inline-block;
            padding: 12px 30px;
            background-color: var(--primary-color);
            color: white;
            text-decoration: none;
            border-radius: 50px;
            font-weight: 500;
            font-size: 16px;
            transition: all 0.3s ease;
            border: 2px solid var(--primary-color);
        }
        .btn:hover {
            background-color: transparent;
            color: var(--primary-color);
        }
        .section-title {
            text-align: center;
            font-size: 2.8rem;
            margin-bottom: 50px;
        }
        
        /* Updated Styles for Values and Team Sections */
        .values-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 40px;
            margin-bottom: 100px;
        }
        .value-card {
            background-color: var(--light-color);
            border-radius: 12px;
            padding: 40px;
            text-align: center;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        .value-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        .value-icon {
            font-size: 3.5rem;
            color: var(--primary-color);
            margin-bottom: 25px;
        }
        .value-card h3 {
            font-size: 1.6rem;
            margin-bottom: 15px;
            color: var(--dark-color);
        }
        .value-card p {
            font-size: 1rem;
            line-height: 1.6;
        }
        
        .team-members-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 30px;
            justify-content: center;
        }
        .team-member-card {
            background-color: var(--white-color);
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            overflow: hidden;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            text-align: center;
        }
        .team-member-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.15);
        }
        .team-image {
            width: 100%;
            height: 350px;
            object-fit: cover;
            object-position: top;
            display: block;
            transition: transform 0.4s ease;
        }
        .team-member-card:hover .team-image {
            transform: scale(1.05);
        }
        .team-info {
            padding: 25px;
        }
        .team-info h3 {
            font-size: 1.5rem;
            margin-bottom: 5px;
        }
        .team-info p {
            color: var(--primary-color);
            font-weight: 500;
            margin-bottom: 15px;
        }
        .social-links a {
            color: var(--secondary-color);
            font-size: 20px;
            margin: 0 10px;
            transition: color 0.3s ease;
        }
        .social-links a:hover {
            color: var(--primary-color);
        }

        /* Footer is now a part of this file as requested */
        .newsletter-section {
            background-color: var(--dark-color);
            color: var(--light-color);
            padding: 50px 0;
            text-align: center;
            border-bottom: 1px solid #333;
        }
        .newsletter-section h3 {
            font-family: var(--font-serif);
            color: var(--white-color);
            font-size: 2rem;
            margin-bottom: 10px;
        }
        .newsletter-section p {
            font-size: 1rem;
            margin-bottom: 25px;
        }
        .newsletter-form {
            display: flex;
            justify-content: center;
            gap: 10px;
            max-width: 500px;
            margin: 0 auto;
        }
        .newsletter-form input[type="email"] {
            flex-grow: 1;
            padding: 12px 15px;
            border: 1px solid #777; /* Stylish border */
            background-color: rgba(255,255,255,0.1); /* Semi-transparent background */
            color: white;
            border-radius: 5px;
            font-size: 1rem;
        }
        .newsletter-form input[type="email"]::placeholder {
            color: #ccc;
        }
        .newsletter-form input[type="email"]:focus {
            outline: none;
            border-color: var(--primary-color);
        }
        .newsletter-form button {
            padding: 12px 25px;
            border: none;
            background-color: var(--primary-color);
            color: white;
            border-radius: 5px;
            font-weight: 500;
            cursor: pointer;
            transition: background-color 0.3s ease;
        }
        .newsletter-form button:hover {
            background-color: #6a1aab;
        }
        footer {
            background-color: var(--dark-color);
            color: #a0a0a0;
            padding: 0 0 30px; /* Adjusted padding to account for newsletter section */
        }
        .footer-container {
            display: grid;
            grid-template-columns: 2fr 1fr 1fr;
            gap: 50px;
            margin-bottom: 50px;
            padding: 80px 0;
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
        .alert-container {
            position: fixed;
            top: 20px;
            left: 50%;
            transform: translateX(-50%);
            width: 90%;
            max-width: 500px;
            z-index: 1000;
        }
        .alert {
            padding: 15px;
            border-radius: 5px;
            text-align: center;
            font-weight: 500;
            font-size: 1em;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            opacity: 1;
            transition: opacity 0.5s ease-in-out;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        .alert.fade-out {
            opacity: 0;
            pointer-events: none;
        }
        .alert-success {
            background-color: var(--success-color);
            color: white;
        }
        .alert-error {
            background-color: var(--error-color);
            color: white;
        }
        @media (max-width: 992px) {
            .about-section { grid-template-columns: 1fr; }
            .about-image { order: -1; margin-bottom: 40px; }
            .footer-container { grid-template-columns: 1fr; }
        }
        @media (max-width: 768px) {
            .header-container { flex-direction: column; height: auto; padding: 15px 0; }
            nav ul { margin-top: 15px; flex-wrap: wrap; justify-content: center; gap: 15px 20px; }
            .page-header h1 { font-size: 2.5rem; }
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
                        <li><a href="about.php" class="active">About</a></li>
                        <li><a href="contact.php">Contact</a></li>
                        <li><a href="shop.php">Shop</a></li>
                    </ul>
                </nav>
                <div class="nav-icons-container">
                    <a href="cart.php" class="nav-icon">
                        <i class="fas fa-shopping-cart"></i>
                        <span class="icon-badge"><?php echo count($_SESSION['cart'] ?? []); ?></span>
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
            <h1>About Us</h1>
            <ul class="breadcrumb">
                <li><a href="home.php">Home</a></li>
                <li><span>About</span></li>
            </ul>
        </div>
    </section>

    <main class="content-section container">
        <div class="about-section">
            <div class="about-content">
                <h2>Our Story</h2>
                <p>Founded in 2025 by John Finlo, Velvet Vogue began as a small boutique with a big vision: to redefine fashion with timeless elegance and contemporary style. What started as a single store has now blossomed into a beloved brand known for its quality craftsmanship and unique designs.</p>
                <p>At Velvet Vogue, we believe that fashion should be an expression of individuality. Our collections are carefully curated to offer trendy casualwear and formal wear that allows young adults to express their identity through their style.</p>
                <a href="shop.php" class="btn">Shop Our Collection</a>
            </div>
            <div class="about-image">
                <img src="https://images.unsplash.com/photo-1529699211952-734e80c4d42b?q=80&w=2071&auto=format&fit=crop" alt="Our Story">
            </div>
        </div>

        <div class="values-section">
            <h2 class="section-title">Our Values</h2>
            <div class="values-grid">
                <div class="value-card">
                    <div class="value-icon"><i class="fas fa-gem"></i></div>
                    <h3>Quality & Excellence</h3>
                    <p>We're dedicated to impeccable craftsmanship, using only premium materials and meticulous attention to detail to create garments that last.</p>
                </div>
                <div class="value-card">
                    <div class="value-icon"><i class="fas fa-seedling"></i></div>
                    <h3>Conscious Fashion</h3>
                    <p>Our commitment to sustainability drives us to use eco-friendly materials and minimize waste, ensuring our fashion is as good for the planet as it is for you.</p>
                </div>
                <div class="value-card">
                    <div class="value-icon"><i class="fas fa-heart"></i></div>
                    <h3>Customer First</h3>
                    <p>Your satisfaction is our top priority. We strive to provide exceptional service and products that consistently exceed your expectations.</p>
                </div>
            </div>
        </div>

        <div class="team-section">
            <h2 class="section-title">Meet Our Team</h2>
            <div class="team-members-grid">
                <div class="team-member-card">
                    <img src="uploads/John Finlo.png" alt="John Finlo" class="team-image">
                    <div class="team-info">
                        <h3>John Finlo</h3>
                        <p>Founder & CEO</p>
                        <div class="social-links-new">
                            <a href="#"><i class="fab fa-twitter"></i></a>
                            <a href="#"><i class="fab fa-linkedin-in"></i></a>
                        </div>
                    </div>
                </div>
                <div class="team-member-card">
                    <img src="uploads/Kate McKenna.jpg" alt="Kate McKenna" class="team-image">
                    <div class="team-info">
                        <h3>Kate McKenna</h3>
                        <p>Creative Director</p>
                        <div class="social-links-new">
                            <a href="#"><i class="fab fa-instagram"></i></a>
                            <a href="#"><i class="fab fa-pinterest-p"></i></a>
                        </div>
                    </div>
                </div>
                <div class="team-member-card">
                    <img src="uploads/Joshua Pearce.png" alt="Joshua Pearce" class="team-image">
                    <div class="team-info">
                        <h3>Joshua Pearce</h3>
                        <p>Head of Design</p>
                        <div class="social-links-new">
                            <a href="#"><i class="fab fa-instagram"></i></a>
                            <a href="#"><i class="fab fa-linkedin-in"></i></a>
                        </div>
                    </div>
                </div>
                <div class="team-member-card">
                    <img src="uploads/Ruben Cervantes.jpg" alt="Ruben Cervantes" class="team-image">
                    <div class="team-info">
                        <h3>Ruben Cervantes</h3>
                        <p>Marketing Director</p>
                        <div class="social-links-new">
                            <a href="#"><i class="fab fa-facebook-f"></i></a>
                            <a href="#"><i class="fab fa-twitter"></i></a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <footer>
        <div class="newsletter-section">
            <div class="container">
                <h3>Join Our Newsletter</h3>
                <p>Get exclusive updates on new arrivals and special offers.</p>
                <form action="newsletter_handler.php" method="POST" class="newsletter-form">
                    <input type="email" name="email" placeholder="Enter your email address" required>
                    <button type="submit" name="subscribe_newsletter">Subscribe</button>
                </form>
            </div>
        </div>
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
</body>
</html>