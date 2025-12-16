<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Privacy Policy - VELVET VOGUE</title>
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
        <h1 class="page-title">Privacy Policy</h1>
        <div class="policy-container">
            <div class="policy-content">
                <p>At Velvet Vogue, we are committed to protecting your privacy and ensuring the security of your personal information. This Privacy Policy explains how we collect, use, disclose, and safeguard your information when you visit our website or make a purchase from us.</p>
                
                <div class="last-updated">
                    <p><strong>Last Updated:</strong> August 26, 2025</p>
                </div>
                
                <h3>1. Information We Collect</h3>
                <p>We may collect the following types of information:</p>
                <ul>
                    <li><strong>Personal Information:</strong> Name, email address, phone number, shipping/billing address, and payment information when you create an account or make a purchase.</li>
                    <li><strong>Device Information:</strong> IP address, browser type, operating system, and other technical details when you interact with our website.</li>
                    <li><strong>Usage Data:</strong> Pages visited, time spent on site, products viewed, and other browsing behavior, collected through cookies and similar technologies.</li>
                </ul>
                
                <h3>2. How We Use Your Information</h3>
                <p>We use the information we collect for various purposes, including:</p>
                <ul>
                    <li>To process and fulfill your orders, including managing payments and shipping.</li>
                    <li>To communicate with you about your orders, account, or inquiries.</li>
                    <li>To improve and personalize your shopping experience.</li>
                    <li>To prevent fraudulent transactions and enhance the security of our site.</li>
                    <li>For marketing and promotional purposes, with your consent where required by law.</li>
                </ul>
                
                <h3>3. Sharing of Information</h3>
                <p>We do not sell your personal information to third parties. We may share your information with trusted partners under the following circumstances:</p>
                <ul>
                    <li><strong>Service Providers:</strong> With companies that perform services on our behalf, such as payment processing, delivery, and marketing.</li>
                    <li><strong>Legal Compliance:</strong> When required by law or to respond to legal process or protect our rights.</li>
                </ul>
                
                <h3>4. Data Security</h3>
                <p>We implement appropriate technical and organizational measures to protect your personal information against unauthorized access, alteration, disclosure, or destruction.</p>
                
                <h3>5. Your Rights</h3>
                <p>You have certain rights regarding your personal information, including the right to access, correct, or delete your data. To exercise these rights, please contact us using the information below.</p>
                
                <h3>6. Cookies and Tracking Technologies</h3>
                <p>We use cookies to remember your preferences, analyze site traffic, and deliver a personalized experience. You can control cookies through your browser settings, but please note that disabling them may affect certain website features.</p>

                <h3>7. Changes to This Policy</h3>
                <p>We may update this Privacy Policy from time to time. The updated version will be posted on our website with a new "Last Updated" date.</p>
                
                <h3>8. Contact Us</h3>
                <p>If you have any questions about this Privacy Policy or our data practices, please contact us:</p>
                <p>
                    Velvet Vogue<br>
                    No. 56, Galle Road<br>
                    Colombo 03, Sri Lanka<br>
                    Email: <a href="mailto:privacy@velvetvogue.lk">privacy@velvetvogue.lk</a><br>
                    Phone: +94 71 123 4567
                </p>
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
                    <li><a href="#">Shipping</a></li>
                    <li><a href="#">Returns</a></li>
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