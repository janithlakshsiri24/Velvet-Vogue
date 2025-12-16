<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FAQs - VELVET VOGUE</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=Roboto:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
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
        body { font-family: var(--font-sans); background-color: var(--white-color); color: var(--secondary-color); line-height: 1.6; }
        .container { width: 90%; max-width: 1200px; margin: 0 auto; }
        h1, h2, h3 { font-family: var(--font-serif); color: var(--dark-color); }
        a { text-decoration: none; color: inherit; }

        header { background-color: rgba(255, 255, 255, 0.95); backdrop-filter: blur(10px); position: sticky; top: 0; z-index: 1000; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .header-container { display: flex; justify-content: space-between; align-items: center; height: 70px; }
        .logo-text { font-family: var(--font-serif); font-size: 24px; font-weight: 700; color: var(--dark-color); text-transform: uppercase; letter-spacing: 1.5px; }
        nav ul { display: flex; list-style: none; align-items: center; gap: 30px; }
        nav ul li a { color: var(--secondary-color); font-weight: 500; font-size: 16px; transition: color 0.3s ease; }
        nav ul li a:hover, nav ul li a.active { color: var(--dark-color); }
        footer { background-color: var(--dark-color); color: #a0a0a0; padding: 80px 0 30px; margin-top: 100px; }
        .footer-container { display: grid; grid-template-columns: 2fr 1fr 1fr; gap: 50px; margin-bottom: 50px; }
        .footer-about .logo-text { color: var(--white-color); margin-bottom: 20px; }
        .footer-title { font-size: 1.2rem; margin-bottom: 20px; color: var(--white-color); }
        .footer-links { list-style: none; padding: 0; }
        .footer-links li { margin-bottom: 12px; }
        .footer-links a { color: #a0a0a0; transition: color 0.3s ease; }
        .footer-links a:hover { color: var(--primary-color); }
        .footer-bottom { text-align: center; padding-top: 30px; border-top: 1px solid #333; font-size: 14px; }

        .page-title { text-align: center; font-size: 2.8rem; margin: 60px 0; }
        .faq-container { max-width: 800px; margin: 0 auto; }
        
        .faq-item {
            margin-bottom: 15px;
            border: 1px solid var(--border-color);
            border-radius: 8px;
            overflow: hidden;
        }
        
        .faq-question {
            padding: 20px;
            background-color: #fdfdfd;
            cursor: pointer;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-weight: 500;
            font-size: 1.1rem;
            color: var(--dark-color);
            transition: background-color 0.3s ease;
        }
        .faq-question:hover {
            background-color: var(--light-color);
        }
        
        .faq-question i {
            transition: transform 0.3s ease;
            color: var(--primary-color);
        }
        
        .faq-answer {
            padding: 0 20px;
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.4s ease, padding 0.4s ease;
            background-color: var(--white-color);
        }
        .faq-answer p {
             padding: 20px 0;
             border-top: 1px solid var(--border-color);
        }
        
        .faq-item.active .faq-question {
            font-weight: bold;
        }
        .faq-item.active .faq-question i {
            transform: rotate(180deg);
        }
        
        .faq-item.active .faq-answer {
            max-height: 500px;
            padding: 0 20px;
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
                    <li><a href="faq.php" class="active">FAQs</a></li>
                    <li><a href="contact.php">Contact</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <main class="container">
        <h1 class="page-title">Frequently Asked Questions</h1>
        <div class="faq-container">
            <div class="faq-item">
                <div class="faq-question">
                    <span>What payment methods do you accept?</span>
                    <i class="fas fa-chevron-down"></i>
                </div>
                <div class="faq-answer">
                    <p>We accept all major credit and debit cards (Visa, MasterCard, American Express), PayPal, and direct bank transfers. All payments are processed securely through our encrypted payment gateway.</p>
                </div>
            </div>
            
            <div class="faq-item">
                <div class="faq-question">
                    <span>How long does shipping take?</span>
                    <i class="fas fa-chevron-down"></i>
                </div>
                <div class="faq-answer">
                    <p>Standard island-wide delivery in Sri Lanka typically takes 2-4 business days. For international orders, delivery times vary between 7-15 business days depending on the destination. Expedited shipping options are also available at checkout.</p>
                </div>
            </div>

            <div class="faq-item">
                <div class="faq-question">
                    <span>What is your return policy?</span>
                    <i class="fas fa-chevron-down"></i>
                </div>
                <div class="faq-answer">
                    <p>We offer a 14-day return policy for unworn, unwashed items with original tags attached. Please visit our 'Returns & Exchanges' page for detailed instructions on how to initiate a return.</p>
                </div>
            </div>
            
            <div class="faq-item">
                <div class="faq-question">
                    <span>How do I track my order?</span>
                    <i class="fas fa-chevron-down"></i>
                </div>
                <div class="faq-answer">
                    <p>Once your order has shipped, you will receive a confirmation email with a tracking number. You can use this number to track your package on the courier's website. You can also view your order status by logging into your account on our site.</p>
                </div>
            </div>

            <div class="faq-item">
                <div class="faq-question">
                    <span>How do I know what size to order?</span>
                    <i class="fas fa-chevron-down"></i>
                </div>
                <div class="faq-answer">
                    <p>Each product page includes a detailed size chart with measurements. We highly recommend measuring yourself and comparing it to our chart for the best fit. If you are between sizes, we generally suggest sizing up for a more comfortable fit.</p>
                </div>
            </div>

            <div class="faq-item">
                <div class="faq-question">
                    <span>Can I change or cancel my order after it has been placed?</span>
                    <i class="fas fa-chevron-down"></i>
                </div>
                <div class="faq-answer">
                    <p>We process orders quickly, but we will do our best to accommodate any changes. Please contact our customer support team at support@velvetvogue.lk as soon as possible. If the order has already been shipped, it cannot be changed or cancelled and would need to be processed as a return.</p>
                </div>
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
                </ul>
            </div>
        </div>
        <div class="footer-bottom">
            <p>&copy; <?php echo date("Y"); ?> Velvet Vogue. All Rights Reserved.</p>
        </div>
    </footer>

    <script>
        // FAQ toggle functionality
        document.querySelectorAll('.faq-question').forEach(question => {
            question.addEventListener('click', () => {
                const item = question.parentElement;
                const wasActive = item.classList.contains('active');

                // Close all other items first
                document.querySelectorAll('.faq-item').forEach(otherItem => {
                    otherItem.classList.remove('active');
                });

                // If the clicked item was not already active, open it
                if (!wasActive) {
                    item.classList.add('active');
                }
            });
        });
    </script>
</body>
</html>