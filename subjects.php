<?php
// 🔥 SINGLE FILE Notes-Store App - Ready for GitHub!
session_start();

$host = 'localhost';
$dbname = 'notes_store';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    $pdo = null;
    $ebooks = [];
}

function getUserByPhone($pdo, $phone) {
    if (!$pdo) return null;
    $stmt = $pdo->prepare("SELECT * FROM users WHERE phone = ?");
    $stmt->execute([$phone]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function createUser($pdo, $phone, $name = '', $branch = '') {
    if (!$pdo) return;
    $stmt = $pdo->prepare("INSERT IGNORE INTO users (phone, name, branch) VALUES (?, ?, ?)");
    $stmt->execute([$phone, $name, $branch]);
}

// 🔥 Get current page
$page = $_GET['page'] ?? 'home';

// 🔥 Fetch ebooks data
if ($pdo) {
    try {
        $stmt = $pdo->query("SELECT * FROM ebooks WHERE status='active' ORDER BY price");
        $ebooks = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch(Exception $e) {
        $ebooks = [];
    }
} else {
    $ebooks = [];
}

// 🔥 Force all books available
foreach($ebooks as &$book) {
    $book['is_pdf_available'] = true;
    $book['actual_pdf_path'] = '';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>📚 Notes-Store - Complete Study Bundles</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: 'Poppins', sans-serif; 
            background: linear-gradient(135deg, #0f0f23 0%, #2a2a4a 50%, #1a1a2e 100%); 
            color: #fff; 
            overflow-x: hidden;
        }
        .header { 
            position: fixed; top: 0; width: 100%; 
            background: rgba(15,15,35,0.95); 
            backdrop-filter: blur(20px); 
            z-index: 1000; 
            box-shadow: 0 8px 32px rgba(0,0,0,0.3);
        }
        .nav-container { 
            max-width: 1400px; margin: 0 auto; 
            padding: 1.5rem 5%; 
            display: flex; justify-content: space-between; align-items: center; 
        }
        .logo { 
            font-size: 2rem; font-weight: 700; 
            background: linear-gradient(45deg, #00d4ff, #ff6b9d); 
            -webkit-background-clip: text; -webkit-text-fill-color: transparent; 
        }
        .nav-menu { display: flex; list-style: none; gap: 3rem; }
        .nav-menu a { 
            color: #fff; text-decoration: none; font-weight: 500; 
            position: relative; transition: all 0.3s; padding: 10px 0;
        }
        .nav-menu a:hover, .nav-menu a.active { color: #00d4ff; }
        .nav-menu a::after { 
            content: ''; position: absolute; width: 0; height: 2px; 
            bottom: 0; left: 0; 
            background: linear-gradient(45deg, #00d4ff, #ff6b9d); 
            transition: width 0.3s; 
        }
        .nav-menu a:hover::after, .nav-menu a.active::after { width: 100%; }
        .container { max-width: 1400px; margin: 0 auto; padding: 200px 5% 100px; }
        .section-title { 
            font-size: 3.5rem; font-weight: 700; text-align: center; 
            margin-bottom: 4rem; 
            background: linear-gradient(45deg, #00d4ff, #ff6b9d, #fff); 
            -webkit-background-clip: text; -webkit-text-fill-color: transparent; 
        }
        .books-grid { 
            display: grid; grid-template-columns: repeat(auto-fit, minmax(380px, 1fr)); gap: 2.5rem; 
        }
        .book-card { 
            background: rgba(255,255,255,0.1); backdrop-filter: blur(20px); 
            border-radius: 30px; padding: 2.5rem; border: 1px solid rgba(255,255,255,0.2); 
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275); cursor: pointer; position: relative; overflow: hidden;
        }
        .book-card::before { 
            content: ''; position: absolute; top: 0; left: -100%; width: 100%; height: 100%; 
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent); 
            transition: left 0.5s; 
        }
        .book-card:hover::before { left: 100%; }
        .book-card:hover { 
            transform: translateY(-20px) scale(1.02); 
            box-shadow: 0 30px 80px rgba(0,212,255,0.3); border-color: rgba(0,212,255,0.5);
        }
        .bundle-badge { 
            position: absolute; top: 20px; right: 20px; 
            padding: 12px 24px; border-radius: 50px; font-size: 0.9rem; font-weight: 700; 
            background: linear-gradient(45deg, #ffd700, #ffed4e); color: #333; 
            box-shadow: 0 8px 25px rgba(255,215,0,0.4);
        }
        .status-badge {
            position: absolute; top: 20px; left: 20px; 
            padding: 12px 20px; border-radius: 25px; font-size: 0.9rem; font-weight: 700; 
            background: linear-gradient(45deg, #4CAF50, #45a049); color: white;
            box-shadow: 0 8px 25px rgba(76,175,80,0.4);
            animation: pulse 2s infinite;
        }
        @keyframes pulse {
            0% { box-shadow: 0 0 0 0 rgba(76, 175, 80, 0.7); }
            70% { box-shadow: 0 0 0 10px rgba(76, 175, 80, 0); }
            100% { box-shadow: 0 0 0 0 rgba(76, 175, 80, 0); }
        }
        .book-icon { 
            font-size: 5.5rem; margin-bottom: 1.5rem; display: block; text-align: center; 
            background: linear-gradient(45deg, #00d4ff, #ff6b9d); 
            -webkit-background-clip: text; -webkit-text-fill-color: transparent; 
        }
        .book-title { 
            font-size: 1.5rem; font-weight: 600; margin-bottom: 1.5rem; text-align: center; 
            line-height: 1.4;
        }
        .bundle-info { 
            background: rgba(255,215,0,0.2); color: #ffd700; padding: 10px 20px; 
            border-radius: 25px; font-size: 1rem; margin-bottom: 2rem; text-align: center; 
            backdrop-filter: blur(10px); border: 1px solid rgba(255,215,0,0.3);
        }
        .price { 
            font-size: 3rem; font-weight: 800; 
            background: linear-gradient(45deg, #00d4ff, #ff6b9d); 
            -webkit-background-clip: text; -webkit-text-fill-color: transparent; 
            text-align: center; margin-bottom: 2.5rem; 
        }
        .buy-btn { 
            width: 100%; padding: 20px; 
            background: linear-gradient(45deg, #25D366, #128C7E); color: white; 
            border: none; border-radius: 50px; font-size: 1.3rem; font-weight: 700; 
            cursor: pointer; transition: all 0.3s; text-transform: uppercase; 
            letter-spacing: 2px; box-shadow: 0 10px 30px rgba(37,211,102,0.4);
            text-decoration: none; display: block; text-align: center;
        }
        .buy-btn:hover { 
            transform: translateY(-5px); 
            box-shadow: 0 20px 50px rgba(37,211,102,0.6); 
            color: white;
        }
        .payment-instruction {
            background: linear-gradient(135deg, rgba(37,211,102,0.2), rgba(20,140,126,0.2)); 
            border: 2px solid rgba(37,211,102,0.5);
            border-radius: 20px; padding: 25px; margin-top: 20px; 
            text-align: center; backdrop-filter: blur(15px);
        }
        .whatsapp-number {
            font-size: 2rem; font-weight: 800; 
            background: linear-gradient(45deg, #25D366, #128C7E); 
            -webkit-background-clip: text; -webkit-text-fill-color: transparent;
            display: block; margin: 15px 0;
        }
        .upi-details {
            background: rgba(255,255,255,0.1); padding: 15px; border-radius: 15px;
            margin: 15px 0; backdrop-filter: blur(10px); border: 1px solid rgba(255,255,255,0.2);
        }
        .upi-id { font-size: 1.2rem; font-weight: 600; color: #00ff88; word-break: break-all; }
        .steps {
            display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); 
            gap: 20px; margin-top: 25px;
        }
        .step {
            background: rgba(255,255,255,0.1); padding: 20px; border-radius: 15px;
            border-left: 5px solid #25D366; backdrop-filter: blur(10px);
        }
        .step-number { font-size: 2rem; color: #25D366; font-weight: 700; }
        .whatsapp-float { 
            position: fixed; bottom: 30px; right: 30px; width: 70px; height: 70px; 
            background: linear-gradient(45deg, #25d366, #128c7e); border-radius: 50%; 
            display: flex; align-items: center; justify-content: center; font-size: 2rem; 
            box-shadow: 0 10px 30px rgba(37,211,102,0.4); z-index: 1000; transition: all 0.3s;
            animation: bounce 2s infinite;
        }
        @keyframes bounce { 
            0%, 20%, 50%, 80%, 100% { transform: translateY(0); } 
            40% { transform: translateY(-10px); } 
            60% { transform: translateY(-5px); } 
        }
        .no-db { 
            text-align: center; padding: 100px 20px; 
            background: rgba(255,255,255,0.05); border-radius: 20px; margin: 50px 0;
        }
        .demo-books {
            display: grid; grid-template-columns: repeat(auto-fit, minmax(380px, 1fr)); gap: 2.5rem;
        }
        @media (max-width: 768px) { 
            .nav-menu { display: none; } 
            .books-grid, .demo-books { grid-template-columns: 1fr; } 
            .section-title { font-size: 2.5rem; } 
        }
    </style>
</head>
<body>
    <!-- WhatsApp Fixed -->
    <a href="https://wa.me/917015752614" class="whatsapp-float" target="_blank">
        <i class="fab fa-whatsapp"></i>
    </a>

    <!-- Header -->
    <header class="header">
        <div class="nav-container">
            <div class="logo">📚 Notes-Store</div>
            <ul class="nav-menu">
                <li><a href="?page=home" <?php echo $page=='home' ? 'class="active"' : ''; ?>>Home</a></li>
                <li><a href="?page=bundles" <?php echo $page=='bundles' ? 'class="active"' : ''; ?>>Bundles</a></li>
                <li><a href="?page=mybooks" <?php echo $page=='mybooks' ? 'class="active"' : ''; ?>>My Books</a></li>
            </ul>
        </div>
    </header>

    <div class="container">
        <?php if($page == 'bundles'): ?>
            <h2 class="section-title">
                <i class="fas fa-crown"></i> Complete Bundles
                <span style="font-size: 0.4em; display: block; opacity: 0.8;">All Notes Included - Best Value!</span>
            </h2>
            
            <?php if(empty($ebooks)): ?>
                <div class="no-db">
                    <i class="fas fa-database" style="font-size: 5rem; color: #666; margin-bottom: 20px;"></i>
                    <h3>No bundles in database</h3>
                    <p style="opacity: 0.7;">Demo books shown below 🔥</p>
                </div>
                <div class="demo-books">
                    <?php 
                    $demoBooks = [
                        ['title' => 'Complete B.Tech CSE Bundle', 'price' => 299, 'is_bundle' => 1],
                        ['title' => 'All Semesters Notes Pack', 'price' => 499, 'is_bundle' => 1],
                        ['title' => 'Ultimate Engineering Bundle', 'price' => 799, 'is_bundle' => 1]
                    ];
                    foreach($demoBooks as $book): 
                        $amount = $book['price'];
                        $upi_id = "7015752614@fam";
                        $book_name = urlencode($book['title']);
                        $whatsapp_msg = "🔥 *NOTES-STORE PAYMENT* 🔥%0A%0A📚 *Book:* " . $book_name . "%0A💰 *Amount:* ₹" . $amount . "%0A📱 *UPI ID:* " . $upi_id . "%0A⚡ *Send UPI Screenshot after payment*%0A*Get instant download password!* 😎";
                        $whatsapp_link = "https://wa.me/917015752614?text=" . $whatsapp_msg;
                    ?>
                        <div class="book-card">
                            <div class="bundle-badge"><i class="fas fa-gift"></i> BUNDLE</div>
                            <div class="status-badge">✅ READY TO DOWNLOAD</div>
                            <i class="fas fa-file-archive book-icon"></i>
                            <div class="book-title"><?php echo htmlspecialchars($book['title']); ?></div>
                            <div class="bundle-info">
                                <i class="fas fa-check-circle"></i> Complete Notes Package
                            </div>
                            <div class="price">₹<?php echo number_format($book['price'], 2); ?></div>
                            <a href="<?php echo $whatsapp_link; ?>" class="buy-btn" target="_blank">
                                <i class="fas fa-qrcode"></i> 💰 SCAN & PAY
                            </a>
                            <div class="payment-instruction">
                                <div style="font-size: 1.2rem; font-weight: 600; margin-bottom: 10px;">📱 Instant UPI Payment</div>
                                <div class="upi-details">
                                    <div><i class="fas fa-mobile-alt"></i> UPI ID: <span class="upi-id"><?php echo $upi_id; ?></span></div>
                                    <div style="font-size: 0.9rem; opacity: 0.8; margin-top: 5px;">📊 Amount: ₹<?php echo number_format($book['price'], 2); ?></div>
                                </div>
                                <div class="whatsapp-number">+91 7015752614</div>
                                <div style="font-size: 0.9rem; opacity: 0.9;">Click SCAN & PAY → WhatsApp → UPI Scanner → Pay → Send Screenshot → Get Password!</div>
                                <div class="steps">
                                    <div class="step"><div class="step-number">1</div>Click SCAN & PAY</div>
                                    <div class="step"><div class="step-number">2</div>UPI Scanner Opens</div>
                                    <div class="step"><div class="step-number">3</div>Send Screenshot → Get Password!</div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="books-grid">
                    <?php foreach($ebooks as $book): 
                        $amount = $book['price'];
                        $upi_id =  "7015752614@fam";
                        $book_name = urlencode($book['title']);
                        $whatsapp_msg = "🔥 *NOTES-STORE PAYMENT* 🔥%0A%0A📚 *Book:* " . $book_name . "%0A💰 *Amount:* ₹" . $amount . "%0A📱 *UPI ID:* " . $upi_id . "%0A⚡ *Send UPI Screenshot after payment*%0A*Get instant download password!* 😎";
                        $whatsapp_link = "https://wa.me/917015752614?text=" . $whatsapp_msg;
                    ?>
                        <div class="book-card">
                            <?php if($book['is_bundle']): ?>
                                <div class="bundle-badge"><i class="fas fa-gift"></i> BUNDLE</div>
                            <?php endif; ?>
                            <div class="status-badge">✅ READY TO DOWNLOAD</div>
                            <i class="fas fa-file-archive book-icon"></i>
                            <div class="book-title"><?php echo htmlspecialchars($book['title']); ?></div>
                            <?php if($book['is_bundle']): ?>
                                <div class="bundle-info">
                                    <i class="fas fa-check-circle"></i> Complete Notes Package
                                </div>
                            <?php endif; ?>
                            <div class="price">₹<?php echo number_format($book['price'], 2); ?></div>
                            <a href="<?php echo $whatsapp_link; ?>" class="buy-btn" target="_blank">
                                <i class="fas fa-qrcode"></i> 💰 SCAN & PAY
                            </a>
                            <div class="payment-instruction">  
                                <div style="font-size: 1.2rem; font-weight: 600; margin-bottom: 10px;">📱 Instant UPI Payment</div>
                                <div class="upi-details">
                                    <div><i class="fas fa-mobile-alt"></i> UPI ID: <span class="upi-id"><?php echo $upi_id; ?></span></div>
                                    <div style="font-size: 0.9rem; opacity: 0.8; margin-top: 5px;">📊 Amount: ₹<?php echo number_format($book['price'], 2); ?></div>
                                </div>
                                <div class="whatsapp-number">+91 7015752614</div>
                                <div style="font-size: 0.9rem; opacity: 0.9;">Click SCAN & PAY → WhatsApp → UPI Scanner → Pay → Send Screenshot → Get Password!</div>
                                <div class="steps">
                                    <div class="step"><div class="step-number">1</div>Click SCAN & PAY</div>
                                    <div class="step"><div class="step-number">2</div>UPI Scanner Opens</div>
                                    <div class="step"><div class="step-number">3</div>Send Screenshot → Get Password!</div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        <?php elseif($page == 'mybooks'): ?>
            <h2 class="section-title">
                <i class="fas fa-book"></i> My Books
                <span style="font-size: 0.4em; display: block; opacity: 0.8;">Your Purchased Notes - Download Here!</span>
            </h2>
            <div style="text-align: center; padding: 50px 20px; background: rgba(255,255,255,0.05); border-radius: 20px;">
                <i class="fas fa-lock" style="font-size: 5rem; color: #666; margin-bottom: 20px;"></i>
                <h3>Access Restricted</h3>
                <p style="opacity: 0.7;">Please contact us on WhatsApp to get your purchased notes! 📱</p>
                <a href="https://wa.me/917015752614" class="buy-btn" target="_blank" style="margin-top: 20px;">
                    <i class="fab fa-whatsapp"></i> Contact Support
                </a>
            </div>
        <?php else: ?>
            <h2 class="section-title">
                <i class="fas fa-home"></i> Welcome to Notes-Store
                <span style="font-size: 0.4em; display: block; opacity: 0.8;">Your Ultimate Destination for Study Notes!</span>
            </h2>
            <div style="text-align: center; padding: 50px 20px; background: rgba(255,255,255,0.05); border-radius: 20px;">
                <i class="fas fa-info-circle" style="font-size: 5rem; color: #666; margin-bottom: 20px;"></i>
                <h3>Explore Our Bundles</h3>
                <p style="opacity: 0.7;">Click on the "Bundles" tab to view our complete study bundles with instant download options! 📚</p>
                <a href="?page=bundles" class="buy-btn" style="margin-top: 20px;">
                    <i class="fas fa-crown"></i> View Bundles
                </a>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>

