<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Return Policy - VELVET VOGUE</title>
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
        .policy-content ul, .policy-content ol {
            margin-bottom: 20px;
            padding-left: 25px;
        }
        .policy-content li {
            margin-bottom: 10px;
        }
        .policy-note {
            background-color: var(--light-color);
            border-left: 4px solid var(--primary-color);
            padding: 15px 20px;
            margin: 20px 0;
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
        <h1 class="page-title">Return & Exchange Policy</h1>
        <div class="policy-container">
            <div class="policy-content">
                <p>At Velvet Vogue, we want you to be completely satisfied with your purchase. If you're not happy with your order for any reason, we're here to help with returns or exchanges within <strong>14 days</strong> of receiving your items.</p>
                
                <div class="policy-note">
                    <p><strong>Important:</strong> All returned items must be unworn, unwashed, undamaged, and in their original packaging with all tags attached. Items that show signs of wear or have been altered will not be accepted.</p>
                </div>
                
                <h3>Returns Process</h3>
                <ol>
                    <li><strong>Initiate Return:</strong> Contact our customer service team at <a href="mailto:returns@velvetvogue.lk">returns@velvetvogue.lk</a> within 14 days to request a return authorization.</li>
                    <li><strong>Pack Your Items:</strong> Securely pack the items in their original packaging.</li>
                    <li><strong>Ship Your Return:</strong> Mail your return package to the address provided in your return authorization email. We recommend using a trackable shipping service.</li>
                </ol>
                
                <h3>Refunds</h3>
                <ul>
                    <li>Refunds will be processed within 5-7 business days after we receive and inspect your return.</li>
                    <li>Your refund will be issued to the original payment method.</li>
                    <li>Please note that original shipping fees are non-refundable.</li>
                </ul>
                
                <h3>Exchanges</h3>
                <p>We offer exchanges for a different size of the same item, subject to availability. Please indicate the desired size on your return form. If the requested size is not available, a refund will be issued instead.</p>
                
                <h3>Non-Returnable Items</h3>
                <p>The following items cannot be returned or exchanged for hygiene and safety reasons, unless defective:</p>
                <ul>
                    <li>Items marked as "Final Sale"</li>
                    <li>Lingerie and undergarments</li>
                    <li>Customized items</li>
                    <li>Gift cards</li>
                </ul>
                
                <h3>Damaged or Defective Items</h3>
                <p>If you receive a damaged or defective item, please contact us immediately at <a href="mailto:returns@velvetvogue.lk">returns@velvetvogue.lk</a> within 48 hours of delivery. Include photos of the damaged item. We will arrange for a replacement or a full refund.</p>
                
                <h3>Questions?</h3>
                <p>If you have any questions about our return policy, please contact our customer service team. We are happy to help!</p>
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