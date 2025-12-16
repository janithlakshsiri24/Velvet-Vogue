<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shipping Policy - VELVET VOGUE</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="icon" type="image/png" href="uploads/vvlogo.png">
    <style>
        :root {
            --primary-color: #8a2be2;
            --secondary-color: #4a4a4a;
            --dark-color: #1a1a1a;
            --light-color: #f4f4f4;
            --white-color: #ffffff;
            --border-color: #e0e0e0;
            --font-serif: 'Playfair Display', serif;
            --font-sans: 'Roboto', sans-serif;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: var(--font-sans); background-color: var(--white-color); color: var(--secondary-color); line-height: 1.8; }
        .container { width: 90%; max-width: 1200px; margin: 0 auto; }
        h1, h2, h3 { font-family: var(--font-serif); color: var(--dark-color); }
        a { text-decoration: none; color: var(--primary-color); }
        a:hover { text-decoration: underline; }

        header { background-color: rgba(255, 255, 255, 0.95); backdrop-filter: blur(10px); position: sticky; top: 0; z-index: 1000; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .header-container { display: flex; justify-content: space-between; align-items: center; height: 70px; }
        .logo-text { font-family: var(--font-serif); font-size: 24px; font-weight: 700; color: var(--dark-color); text-transform: uppercase; letter-spacing: 1.5px; text-decoration: none; }
        nav ul { display: flex; list-style: none; align-items: center; gap: 30px; }
        nav ul li a { text-decoration: none; color: var(--secondary-color); font-weight: 500; font-size: 16px; transition: color 0.3s ease; }
        nav ul li a:hover, nav ul li a.active { color: var(--dark-color); }
        footer { background-color: var(--dark-color); color: #a0a0a0; padding: 80px 0 30px; margin-top: 100px; }
        .footer-container { display: grid; grid-template-columns: 2fr 1fr 1fr; gap: 50px; margin-bottom: 50px; }
        .footer-about .logo-text { color: var(--white-color); margin-bottom: 20px; }
        .footer-title { font-size: 1.2rem; margin-bottom: 20px; color: var(--white-color); }
        .footer-links { list-style: none; padding: 0; }
        .footer-links li { margin-bottom: 12px; }
        .footer-links a { color: #a0a0a0; text-decoration: none; transition: color 0.3s ease; }
        .footer-links a:hover { color: var(--primary-color); text-decoration: none; }
        .footer-bottom { text-align: center; padding-top: 30px; border-top: 1px solid #333; font-size: 14px; }

        .page-title { text-align: center; font-size: 2.8rem; margin: 60px 0; }
        .policy-container {
            max-width: 800px;
            margin: 0 auto;
        }
        .policy-content h2 {
            font-size: 2rem;
            margin-top: 40px;
            margin-bottom: 20px;
        }
        .policy-content h3 {
            font-size: 1.5rem;
            margin-top: 30px;
            margin-bottom: 15px;
            font-family: var(--font-sans);
            font-weight: 500;
            color: var(--dark-color);
        }
        .policy-content p {
            margin-bottom: 15px;
        }
        .policy-content ul {
            margin-bottom: 20px;
            padding-left: 25px;
        }
        .policy-content li {
            margin-bottom: 10px;
        }
    </style>
</head>
<body>
    <header>
        <div class="container header-container">
            <a href="home.php" class="logo-text">VELVET VOGUE</a>
            <nav>
                <ul>
                    <li><a href="home.php">Home</a></li>
                    <li><a href="shop.php">Shop</a></li>
                    <li><a href="profile.php">Account</a></li>
                    <li><a href="faq.php">FAQs</a></li>
                    <li><a href="contact.php">Contact</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <main class="container">
        <h1 class="page-title">Shipping Policy</h1>
        <div class="policy-container">
            <div class="policy-content">
                <p>At Velvet Vogue, we strive to process and ship your orders as quickly as possible. Please review our shipping policy below for detailed information on our shipping methods, processing times, and delivery estimates.</p>
                
                <h3>Order Processing Time</h3>
                <p>All orders are processed within 1-2 business days (excluding weekends and public holidays) after you receive your order confirmation email. You will receive another notification once your order has shipped.</p>
                
                <h3>Domestic Shipping (Within Sri Lanka)</h3>
                <ul>
                    <li><strong>Standard Shipping:</strong> 2-4 business days - LKR 500</li>
                    <li><strong>Express Shipping (Colombo & Suburbs):</strong> 1-2 business days - LKR 1,000</li>
                </ul>
                <p>We offer free standard shipping on all domestic orders over LKR 10,000.</p>
                
                <h3>International Shipping</h3>
                <p>We ship worldwide! International shipping rates are calculated at checkout based on the weight of the package and its destination. Delivery times are estimates and may vary:</p>
                <ul>
                    <li><strong>Asia:</strong> 7-10 business days</li>
                    <li><strong>Europe & Middle East:</strong> 8-12 business days</li>
                    <li><strong>North America & Australia:</strong> 10-15 business days</li>
                    <li><strong>Rest of the World:</strong> 12-18 business days</li>
                </ul>
                <p>Please note: International shipments may be subject to customs fees, import duties, and taxes. These charges are the responsibility of the recipient.</p>
                
                <h3>Order Tracking</h3>
                <p>Once your order has shipped, you will receive a shipping confirmation email that includes your tracking number and a link to track your package online.</p>
                <h3>Shipping Restrictions</h3>
                <p>Please ensure you provide a complete and accurate physical address for delivery. We are currently unable to ship to P.O. boxes.</p>
                
                <h3>Contact Us</h3>
                <p>If you have any questions about our shipping policy or need assistance with your order, please contact our customer service team at <a href="mailto:shipping@velvetvogue.lk">shipping@velvetvogue.lk</a>.</p>
            </div>
        </div>
    </main>

    <footer>
        <div class="container footer-container">
            <div class="footer-about">
                <h3 class="logo-text">VELVET VOGUE</h3>
                <p>Redefining fashion with timeless elegance and contemporary style.</p>
            </div>
            <div>
                <h3 class="footer-title">Quick Links</h3>
                <ul class="footer-links">
                    <li><a href="home.php">Home</a></li>
                    <li><a href="shop.php">Shop</a></li>
                    <li><a href="about.php">About Us</a></li>
                </ul>
            </div>
            <div>
                <h3 class="footer-title">Customer Service</h3>
                <ul class="footer-links">
                    <li><a href="faq.php">FAQs</a></li>
                    <li><a href="shipping-policy.php">Shipping</a></li>
                    <li><a href="return-policy.php">Returns</a></li>
                    <li><a href="privacy-policy.php">Privacy Policy</a></li>
                </ul>
            </div>
        </div>
        <div class="footer-bottom">
            <p>&copy; <?php echo date("Y"); ?> Velvet Vogue. All Rights Reserved.</p>
        </div>
    </footer>
</body>
</html>