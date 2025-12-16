<?php
// Database connection and message handling
$servername = "localhost";
$username = "root";
$password = "";
$database = "velvet_vouge_admin_1";

$conn = new mysqli($servername, $username, $password, $database);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

session_start();

$message = '';
$message_class = '';
 
if ($_SERVER["REQUEST_METHOD"] == "POST" && !isset($_POST['subscribe_newsletter'])) {
    $name = $conn->real_escape_string($_POST['name']);
    $email = $conn->real_escape_string($_POST['email']);
    $subject = $conn->real_escape_string($_POST['subject']);
    $message_text = $conn->real_escape_string($_POST['message']);
    
    $sql = "INSERT INTO inquiries (name, email, subject, message, status)
             VALUES ('$name', '$email', '$subject', '$message_text', 'new')";
    
    if ($conn->query($sql)) {
        $message = "Thank you for your message! We'll get back to you soon.";
        $message_class = "success";
    } else {
        $message = "There was an error sending your message. Please try again later.";
        $message_class = "error";
    }
}

// Prepare success/error messages from newsletter handler
$success_message = $_SESSION['success_message'] ?? null;
$error_message = $_SESSION['error_message'] ?? null;
unset($_SESSION['success_message']);
unset($_SESSION['error_message']);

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
    <title>VELVET VOGUE - Contact Us</title>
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
            --success-bg: #d4edda;
            --success-text: #155724;
            --error-bg: #f8d7da;
            --error-text: #721c24;
            --font-serif: 'Playfair Display', serif;
            --font-sans: 'Roboto', sans-serif;
            --success-color: #28a745;
            --error-color: #d90429;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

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
            background: linear-gradient(rgba(0, 0, 0, 0.5), rgba(0, 0, 0, 0.5)), url('https://images.unsplash.com/photo-1586769852044-692d6e3703f0?q=80&w=1974&auto=format&fit=crop') no-repeat center center/cover;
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
        }

        .breadcrumb {
            display: flex;
            justify-content: center;
            list-style: none;
            padding: 0;
        }
        .breadcrumb li a {
            color: #eee;
            text-decoration: none;
        }
        .breadcrumb li:after {
            content: '/';
            margin: 0 10px;
        }
        .breadcrumb li:last-child:after {
            content: '';
        }

        .content-section {
            padding: 100px 0;
        }
        
        .contact-grid {
            display: grid;
            grid-template-columns: 1fr 1.2fr;
            gap: 60px;
            align-items: flex-start;
        }

        .contact-info h2, .contact-form h2 {
            font-size: 2.8rem;
            margin-bottom: 20px;
        }

        .contact-info p {
            margin-bottom: 30px;
            font-size: 1.1rem;
            line-height: 1.8;
        }

        .contact-item {
            display: flex;
            align-items: flex-start;
            margin-bottom: 25px;
        }
        .contact-icon {
            font-size: 20px;
            color: var(--primary-color);
            margin-right: 20px;
            margin-top: 5px;
            width: 25px;
            text-align: center;
        }
        .contact-text h3 {
            font-size: 1.2rem;
            margin-bottom: 5px;
        }
        .contact-text p {
            margin-bottom: 0;
            font-size: 1rem;
            line-height: 1.6;
        }
        
        .contact-social-links a {
             color: var(--secondary-color);
            margin-right: 15px;
            font-size: 20px;
            transition: color 0.3s ease;
        }
        .contact-social-links a:hover {
            color: var(--primary-color);
        }

        .form-group {
            margin-bottom: 20px;
        }
        .form-group input, .form-group textarea {
            width: 100%;
            padding: 15px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-family: var(--font-sans);
            font-size: 16px;
            transition: border-color 0.3s ease;
        }
        .form-group input:focus, .form-group textarea:focus {
            outline: none;
            border-color: var(--primary-color);
        }
        .form-group textarea {
            height: 150px;
            resize: vertical;
        }
        .btn {
            display: inline-block;
            padding: 15px 35px;
            background-color: var(--primary-color);
            color: white;
            text-decoration: none;
            border-radius: 50px;
            font-weight: 500;
            font-size: 16px;
            transition: all 0.3s ease;
            border: 2px solid var(--primary-color);
            cursor: pointer;
        }
        .btn:hover {
            background-color: transparent;
            color: var(--primary-color);
        }

        .message {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 5px;
            font-weight: 500;
            border: 1px solid transparent;
        }
        .success {
            background-color: var(--success-bg);
            color: var(--success-text);
            border-color: var(--success-text);
        }
        .error {
            background-color: var(--error-bg);
            color: var(--error-text);
            border-color: var(--error-text);
        }
        /* Newsletter Section */
        .newsletter-section {
            background-color: #1a1a1a;
            color: #f4f4f4;
            padding: 50px 0;
            text-align: center;
            border-bottom: 1px solid #333; /* This creates the line */
        }
        .newsletter-section h3 {
            font-family: 'Playfair Display', serif;
            color: #ffffff;
            font-size: 2rem;
            margin-bottom: 10px;
        }
        .newsletter-section p {
            font-family: 'Roboto', sans-serif;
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
            border: 1px solid #4a4a4a;
            background-color: #4a4a4a;
            color: white;
            border-radius: 5px;
            font-size: 1rem;
        }
        .newsletter-form input[type="email"]::placeholder {
            color: #ccc;
        }
        .newsletter-form button {
            padding: 12px 25px;
            border: none;
            background-color: #8a2be2;
            color: white;
            border-radius: 5px;
            font-weight: 500;
            cursor: pointer;
            transition: background-color 0.3s ease;
        }
        .newsletter-form button:hover {
            background-color: #6a1aab;
        }
        /* Footer Styles */
        footer {
            background-color: var(--dark-color);
            color: #a0a0a0;
            padding: 0 0 30px;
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
        .footer-links { list-style: none; }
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
            .contact-grid { grid-template-columns: 1fr; }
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
                        <li><a href="about.php">About</a></li>
                        <li><a href="contact.php" class="active">Contact</a></li>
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
            <h1>Contact Us</h1>
            <ul class="breadcrumb">
                <li><a href="home.php">Home</a></li>
                <li><span>Contact</span></li>
            </ul>
        </div>
    </section>

    <main class="content-section container">
        <?php if ($message): ?>
            <div class="message <?php echo $message_class; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>
        
        <div class="contact-grid">
            <div class="contact-info">
                <h2>Get In Touch</h2>
                <p>Have questions about our products, need assistance with an order, or want to share feedback? We'd love to hear from you!</p>
                
                <div class="contact-details">
                    <div class="contact-item">
                        <div class="contact-icon"><i class="fas fa-map-marker-alt"></i></div>
                        <div class="contact-text">
                            <h3>Our Location</h3>
                            <p>No. 56, Galle Road, Colombo 03, Sri Lanka</p>
                        </div>
                    </div>
                    <div class="contact-item">
                        <div class="contact-icon"><i class="fas fa-phone-alt"></i></div>
                        <div class="contact-text">
                            <h3>Phone Number</h3>
                            <p>+94 71 123 4567</p>
                        </div>
                    </div>
                    <div class="contact-item">
                        <div class="contact-icon"><i class="fas fa-envelope"></i></div>
                        <div class="contact-text">
                            <h3>Email Address</h3>
                            <p>info@velvetvogue.com</p>
                        </div>
                    </div>
                    <div class="contact-item">
                        <div class="contact-icon"><i class="fas fa-clock"></i></div>
                        <div class="contact-text">
                            <h3>Working Hours</h3>
                            <p>Monday - Friday: 9am - 6pm</p>
                        </div>
                    </div>
                </div>
                
                <h3>Follow Us</h3>
                <div class="contact-social-links">
                    <a href="#" aria-label="Facebook"><i class="fab fa-facebook-f"></i></a>
                    <a href="#" aria-label="Twitter"><i class="fab fa-twitter"></i></a>
                    <a href="#" aria-label="Instagram"><i class="fab fa-instagram"></i></a>
                    <a href="#" aria-label="Pinterest"><i class="fab fa-pinterest-p"></i></a>
                </div>
            </div>
            
            <div class="contact-form">
                <h2>Send Us a Message</h2>
                <form method="post" action="contact.php">
                    <div class="form-group">
                        <input type="text" id="name" name="name" placeholder="Your Name" required>
                    </div>
                    <div class="form-group">
                        <input type="email" id="email" name="email" placeholder="Email Address" required>
                    </div>
                    <div class="form-group">
                        <input type="text" id="subject" name="subject" placeholder="Subject" required>
                    </div>
                    <div class="form-group">
                        <textarea id="message" name="message" placeholder="Your Message" required></textarea>
                    </div>
                    <button type="submit" class="btn">Send Message</button>
                </form>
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