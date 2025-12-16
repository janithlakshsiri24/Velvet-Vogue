<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Terms & Conditions - VELVET VOGUE</title>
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
        .policy-content .last-updated {
            background-color: var(--light-color);
            border-left: 4px solid var(--primary-color);
            padding: 15px 20px;
            margin: 20px 0;
            font-style: italic;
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
        <h1 class="page-title">Terms & Conditions</h1>
        <div class="policy-container">
            <div class="policy-content">
                <p>Welcome to Velvet Vogue. These Terms and Conditions govern your use of our website and the purchase of our products. By accessing our site and placing an order, you agree to be bound by these terms.</p>
                
                <div class="last-updated">
                    <p><strong>Last Updated:</strong> August 26, 2025</p>
                </div>
                
                <h3>1. General</h3>
                <p>By using this website, you confirm that you are at least the age of majority in your state or province of residence. You may not use our products for any illegal or unauthorized purpose.</p>
                
                <h3>2. Account Registration</h3>
                <p>To access certain features, you may be required to create an account. You are responsible for maintaining the confidentiality of your account information, including your password, and for all activities that occur under your account.</p>
                
                <h3>3. Products and Pricing</h3>
                <p>We make every effort to display our products and their colors as accurately as possible. However, we cannot guarantee that your device's display will accurately reflect the color of the products. All prices are listed in Sri Lankan Rupees (LKR) and are subject to change without notice. We reserve the right to limit the quantity of any products we offer.</p>
                
                <h3>4. Orders and Payment</h3>
                <p>We reserve the right to refuse or cancel any order for any reason, including limitations on quantities available for purchase, inaccuracies in product or pricing information, or issues identified by our credit and fraud avoidance department. Payment must be received in full before any order is processed and shipped.</p>
                
                <h3>5. Intellectual Property</h3>
                <p>All content on this website, including text, graphics, logos, images, and software, is the property of Velvet Vogue or its content suppliers and is protected by international copyright laws. Unauthorized use of any content is strictly prohibited.</p>
                
                <h3>6. Limitation of Liability</h3>
                <p>Velvet Vogue shall not be liable for any direct, indirect, incidental, special, or consequential damages that result from the use of, or the inability to use, this site or the performance of the products purchased through the site.</p>

                <h3>7. Governing Law</h3>
                <p>These Terms and Conditions and any separate agreements whereby we provide you services shall be governed by and construed in accordance with the laws of Sri Lanka. Any disputes will be subject to the exclusive jurisdiction of the courts of Colombo.</p>
                
                <h3>8. Changes to Terms</h3>
                <p>We reserve the right to update, change, or replace any part of these Terms and Conditions by posting updates to our website. It is your responsibility to check this page periodically for changes.</p>

                <h3>9. Contact Information</h3>
                <p>Questions about the Terms & Conditions should be sent to us at <a href="mailto:legal@velvetvogue.lk">legal@velvetvogue.lk</a>.</p>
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
                    <li><a href="terms-conditions.php">Terms & Conditions</a></li>
                </ul>
            </div>
        </div>
        <div class="footer-bottom">
            <p>&copy; <?php echo date("Y"); ?> Velvet Vogue. All Rights Reserved.</p>
        </div>
    </footer>
</body>
</html>