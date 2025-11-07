<?php 
require_once 'config.php';
require_once 'includes/languages.php';

// Dil ayarla (güvenli şekilde)
try {
    $current_lang = getCurrentLanguage();
} catch (Exception $e) {
    $current_lang = 'tr'; // Varsayılan dil
}

// Bakım modu kontrolü (güvenli şekilde)
$maintenance_mode = getSiteSetting('maintenance_mode', '0');
if ($maintenance_mode == '1' && !isLoggedIn()) {
    header("HTTP/1.1 503 Service Temporarily Unavailable");
    header("Status: 503 Service Temporarily Unavailable");
    header("Retry-After: 3600");
    die('
    <html>
    <head>
        <title>Bakım Modu</title>
        <style>
            body { font-family: Arial; text-align: center; padding: 50px; background: linear-gradient(135deg, #667eea, #764ba2); color: white; }
            h1 { font-size: 3em; }
            p { font-size: 1.2em; }
        </style>
    </head>
    <body>
        <h1>🔧 Bakım Modu</h1>
        <p>Sitemiz şu anda bakımda. Lütfen daha sonra tekrar deneyiniz.</p>
    </body>
    </html>
    ');
}

// Planları al (hata durumunda boş array döndür)
try {
    $plans = $pdo->query("SELECT * FROM subscription_plans WHERE is_active = 1 ORDER BY display_order ASC")->fetchAll();
} catch(PDOException $e) {
    $plans = [];
}

// Dil değiştirme URL'i
function langUrl($lang) {
    $url = $_SERVER['REQUEST_URI'];
    $url = preg_replace('/[?&]lang=[^&]*/', '', $url);
    $separator = strpos($url, '?') !== false ? '&' : '?';
    return $url . $separator . 'lang=' . $lang;
}

// İlk ziyaret kontrolü (cookie yoksa popup göster)
// Test için: ?force_popup=1 parametresi ile zorla gösterilebilir
$show_lang_popup = (!isset($_COOKIE['site_language']) && !isset($_GET['lang'])) || isset($_GET['force_popup']);
try {
    $detected_lang = detectBrowserLanguage() ?: 'tr';
} catch (Exception $e) {
    $detected_lang = 'tr';
}
?>
<!DOCTYPE html>
<html lang="<?php echo $current_lang; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    
    <!-- SEO Meta Tags -->
    <title><?php echo getSiteSetting('site_title', 'Dijital Kartvizit Sistemi'); ?></title>
    <meta name="description" content="<?php echo getSiteSetting('site_description'); ?>">
    <meta name="keywords" content="<?php echo getSiteSetting('site_keywords'); ?>">
    <link rel="canonical" href="<?php echo SITE_URL; ?>">
    
    <!-- Open Graph / Facebook -->
    <meta property="og:type" content="website">
    <meta property="og:url" content="<?php echo SITE_URL; ?>">
    <meta property="og:title" content="<?php echo getSiteSetting('site_title'); ?>">
    <meta property="og:description" content="<?php echo getSiteSetting('site_description'); ?>">
    <?php if (getSiteSetting('site_logo')): ?>
    <meta property="og:image" content="<?php echo SITE_URL; ?>/uploads/<?php echo getSiteSetting('site_logo'); ?>">
    <?php endif; ?>
    
    <!-- Twitter Card -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:url" content="<?php echo SITE_URL; ?>">
    <meta name="twitter:title" content="<?php echo getSiteSetting('site_title'); ?>">
    <meta name="twitter:description" content="<?php echo getSiteSetting('site_description'); ?>">
    <?php if (getSiteSetting('site_logo')): ?>
    <meta name="twitter:image" content="<?php echo SITE_URL; ?>/uploads/<?php echo getSiteSetting('site_logo'); ?>">
    <?php endif; ?>
    
    <!-- Favicon -->
    <?php if (getSiteSetting('site_favicon')): ?>
    <link rel="icon" type="image/x-icon" href="<?php echo SITE_URL; ?>/uploads/<?php echo getSiteSetting('site_favicon'); ?>">
    <?php endif; ?>
    
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        :root {
            --primary: #667eea;
            --secondary: #764ba2;
            --accent: #f093fb;
            --dark: #1a202c;
            --light: #f7fafc;
            --text: #2d3748;
            --text-light: #718096;
        }
        
        html {
            scroll-behavior: smooth;
        }
        
        body {
            font-family: 'Segoe UI', -apple-system, BlinkMacSystemFont, 'Roboto', 'Oxygen', 'Ubuntu', 'Cantarell', sans-serif;
            color: var(--text);
            line-height: 1.6;
            overflow-x: hidden;
        }
        
        /* Navigation */
        .navbar {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            box-shadow: 0 2px 20px rgba(0, 0, 0, 0.1);
            z-index: 1000;
            padding: 15px 0;
            transition: all 0.3s;
        }
        
        .navbar.scrolled {
            padding: 10px 0;
            box-shadow: 0 4px 30px rgba(0, 0, 0, 0.15);
        }
        
        .nav-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .logo {
            font-size: 1.5em;
            font-weight: 700;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .nav-links {
            display: flex;
            gap: 30px;
            align-items: center;
        }
        
        .nav-links a {
            color: var(--text);
            text-decoration: none;
            font-weight: 500;
            transition: color 0.3s;
        }
        
        .nav-links a:hover {
            color: var(--primary);
        }
        
        .btn {
            padding: 12px 30px;
            border: none;
            border-radius: 50px;
            cursor: pointer;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s;
            font-size: 1em;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(102, 126, 234, 0.6);
        }
        
        .btn-outline {
            background: transparent;
            color: var(--primary);
            border: 2px solid var(--primary);
        }
        
        .btn-outline:hover {
            background: var(--primary);
            color: white;
        }
        
        /* Language Selector */
        .language-selector {
            position: relative;
        }
        
        .lang-btn {
            background: transparent;
            border: 2px solid var(--primary);
            color: var(--primary);
            padding: 8px 15px;
            border-radius: 50px;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 8px;
            font-weight: 500;
            transition: all 0.3s;
        }
        
        .lang-btn:hover {
            background: var(--primary);
            color: white;
        }
        
        .language-menu {
            position: absolute;
            top: 100%;
            right: 0;
            margin-top: 10px;
            background: white;
            border-radius: 10px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.15);
            min-width: 180px;
            display: none;
            z-index: 1000;
            overflow: hidden;
        }
        
        .language-menu.show {
            display: block;
        }
        
        .lang-option {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 12px 20px;
            text-decoration: none;
            color: var(--text);
            transition: all 0.3s;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .lang-option:last-child {
            border-bottom: none;
        }
        
        .lang-option:hover {
            background: #f8f9fa;
        }
        
        .lang-option.active {
            background: rgba(102, 126, 234, 0.1);
            color: var(--primary);
        }
        
        .lang-option span:first-child {
            font-size: 1.2em;
        }
        
        .lang-option i {
            margin-left: auto;
            color: var(--primary);
        }
        
        /* Hero Section */
        .hero {
            min-height: 100vh;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow: hidden;
            padding-top: 80px;
        }
        
        .hero::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg width="100" height="100" xmlns="http://www.w3.org/2000/svg"><defs><pattern id="grid" width="100" height="100" patternUnits="userSpaceOnUse"><path d="M 100 0 L 0 0 0 100" fill="none" stroke="rgba(255,255,255,0.1)" stroke-width="1"/></pattern></defs><rect width="100" height="100" fill="url(%23grid)"/></svg>');
            opacity: 0.3;
        }
        
        .hero-content {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 30px;
            text-align: center;
            position: relative;
            z-index: 1;
        }
        
        .hero h1 {
            font-size: 4em;
            font-weight: 800;
            color: white;
            margin-bottom: 20px;
            line-height: 1.2;
            animation: fadeInUp 0.8s ease;
        }
        
        .hero p {
            font-size: 1.4em;
            color: rgba(255, 255, 255, 0.9);
            margin-bottom: 40px;
            max-width: 700px;
            margin-left: auto;
            margin-right: auto;
            animation: fadeInUp 0.8s ease 0.2s both;
        }
        
        .hero-buttons {
            display: flex;
            gap: 20px;
            justify-content: center;
            flex-wrap: wrap;
            animation: fadeInUp 0.8s ease 0.4s both;
        }
        
        .hero-buttons .btn {
            padding: 18px 40px;
            font-size: 1.1em;
        }
        
        .hero-buttons .btn-outline {
            background: rgba(255, 255, 255, 0.2);
            color: white;
            border-color: white;
        }
        
        .hero-buttons .btn-outline:hover {
            background: white;
            color: var(--primary);
        }
        
        /* Features Section */
        .section {
            padding: 100px 30px;
            max-width: 1200px;
            margin: 0 auto;
        }
        
        .section-title {
            text-align: center;
            margin-bottom: 60px;
        }
        
        .section-title h2 {
            font-size: 3em;
            font-weight: 700;
            color: var(--text);
            margin-bottom: 15px;
        }
        
        .section-title p {
            font-size: 1.2em;
            color: var(--text-light);
            max-width: 600px;
            margin: 0 auto;
        }
        
        .features-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 40px;
        }
        
        .feature-card {
            background: white;
            padding: 40px;
            border-radius: 20px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
            transition: all 0.3s;
            border: 1px solid #e2e8f0;
        }
        
        .feature-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 60px rgba(102, 126, 234, 0.2);
        }
        
        .feature-icon {
            width: 70px;
            height: 70px;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 25px;
            font-size: 2em;
            color: white;
        }
        
        .feature-card h3 {
            font-size: 1.5em;
            margin-bottom: 15px;
            color: var(--text);
        }
        
        .feature-card p {
            color: var(--text-light);
            line-height: 1.8;
        }
        
        /* How It Works */
        .how-it-works {
            background: var(--light);
        }
        
        .steps {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 40px;
            margin-top: 60px;
        }
        
        .step {
            text-align: center;
            position: relative;
        }
        
        .step-number {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2em;
            font-weight: 700;
            color: white;
            margin: 0 auto 20px;
            box-shadow: 0 10px 30px rgba(102, 126, 234, 0.3);
        }
        
        .step h3 {
            font-size: 1.3em;
            margin-bottom: 10px;
            color: var(--text);
        }
        
        .step p {
            color: var(--text-light);
        }
        
        /* Pricing */
        .pricing {
            background: white;
        }
        
        .pricing-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 30px;
            margin-top: 60px;
        }
        
        .pricing-card {
            background: white;
            border: 2px solid #e2e8f0;
            border-radius: 20px;
            padding: 40px;
            text-align: center;
            transition: all 0.3s;
            position: relative;
        }
        
        .pricing-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.1);
            border-color: var(--primary);
        }
        
        .pricing-card.featured {
            border-color: var(--primary);
            box-shadow: 0 20px 60px rgba(102, 126, 234, 0.2);
            transform: scale(1.05);
        }
        
        .pricing-card.featured::before {
            content: 'POPÜLER';
            position: absolute;
            top: -15px;
            left: 50%;
            transform: translateX(-50%);
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            padding: 5px 20px;
            border-radius: 20px;
            font-size: 0.8em;
            font-weight: 600;
        }
        
        .pricing-header h3 {
            font-size: 1.8em;
            margin-bottom: 10px;
            color: var(--text);
        }
        
        .pricing-header p {
            color: var(--text-light);
            margin-bottom: 30px;
        }
        
        .price {
            font-size: 3em;
            font-weight: 700;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 30px;
        }
        
        .price small {
            font-size: 0.4em;
            color: var(--text-light);
            -webkit-text-fill-color: var(--text-light);
        }
        
        .features-list {
            list-style: none;
            text-align: left;
            margin-bottom: 30px;
        }
        
        .features-list li {
            padding: 12px 0;
            border-bottom: 1px solid #e2e8f0;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .features-list li:last-child {
            border-bottom: none;
        }
        
        .features-list li i {
            color: #10b981;
            font-size: 1.2em;
        }
        
        /* CTA Section */
        .cta {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            text-align: center;
            padding: 100px 30px;
        }
        
        .cta h2 {
            font-size: 3em;
            margin-bottom: 20px;
        }
        
        .cta p {
            font-size: 1.3em;
            margin-bottom: 40px;
            opacity: 0.9;
        }
        
        /* Footer */
        .footer {
            background: var(--dark);
            color: white;
            padding: 60px 30px 30px;
        }
        
        .footer-content {
            max-width: 1200px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 40px;
            margin-bottom: 40px;
        }
        
        .footer-section h4 {
            margin-bottom: 20px;
            font-size: 1.2em;
        }
        
        .footer-section p,
        .footer-section a {
            color: rgba(255, 255, 255, 0.7);
            text-decoration: none;
            line-height: 2;
        }
        
        .footer-section a:hover {
            color: white;
        }
        
        .social-links {
            display: flex;
            gap: 15px;
            margin-top: 20px;
        }
        
        .social-links a {
            width: 40px;
            height: 40px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s;
        }
        
        .social-links a:hover {
            background: var(--primary);
            transform: translateY(-3px);
        }
        
        .footer-bottom {
            max-width: 1200px;
            margin: 0 auto;
            padding-top: 30px;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            text-align: center;
            color: rgba(255, 255, 255, 0.7);
        }
        
        /* Animations */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        /* Language Popup */
        .language-popup {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.7);
            backdrop-filter: blur(5px);
            z-index: 10000;
            align-items: center;
            justify-content: center;
            animation: fadeIn 0.3s;
        }
        
        .language-popup.show {
            display: flex;
        }
        
        .language-popup-content {
            background: white;
            border-radius: 20px;
            padding: 40px;
            max-width: 500px;
            width: 90%;
            text-align: center;
            animation: slideUp 0.3s;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
        }
        
        .language-popup-content h2 {
            font-size: 2em;
            margin-bottom: 10px;
            color: var(--text);
        }
        
        .language-popup-content p {
            color: var(--text-light);
            margin-bottom: 30px;
            font-size: 1.1em;
        }
        
        .language-options {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 15px;
            margin-bottom: 25px;
        }
        
        .language-option {
            padding: 20px;
            border: 2px solid #e2e8f0;
            border-radius: 15px;
            cursor: pointer;
            transition: all 0.3s;
            text-align: center;
            background: white;
        }
        
        .language-option:hover {
            border-color: var(--primary);
            background: rgba(102, 126, 234, 0.05);
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.2);
        }
        
        .language-option.selected {
            border-color: var(--primary);
            background: rgba(102, 126, 234, 0.1);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.3);
        }
        
        .language-option .flag {
            font-size: 3em;
            margin-bottom: 10px;
            display: block;
        }
        
        .language-option .name {
            font-weight: 600;
            color: var(--text);
            font-size: 0.95em;
        }
        
        .remember-checkbox {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            margin-bottom: 20px;
        }
        
        .remember-checkbox input[type="checkbox"] {
            width: 18px;
            height: 18px;
            cursor: pointer;
        }
        
        .remember-checkbox label {
            cursor: pointer;
            color: var(--text);
            font-size: 0.95em;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        /* Mobile Menu */
        .mobile-menu-toggle {
            display: none;
            background: none;
            border: none;
            font-size: 1.5em;
            color: var(--text);
            cursor: pointer;
        }
        
        @media (max-width: 768px) {
            .nav-links {
                display: none;
            }
            
            .mobile-menu-toggle {
                display: block;
            }
            
            .hero h1 {
                font-size: 2.5em;
            }
            
            .hero p {
                font-size: 1.1em;
            }
            
            .section-title h2 {
                font-size: 2em;
            }
            
            .pricing-card.featured {
                transform: scale(1);
            }
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar" id="navbar">
        <div class="nav-container">
            <div class="logo">
                <?php if (getSiteSetting('site_logo')): ?>
                    <img src="uploads/<?php echo getSiteSetting('site_logo'); ?>" alt="Logo" style="height: 40px;">
                <?php else: ?>
                    <i class="bi bi-credit-card"></i> <?php echo getSiteSetting('site_name', 'Kartvizit'); ?>
                <?php endif; ?>
            </div>
            <div class="nav-links">
                <a href="#features"><?php echo t('nav_features'); ?></a>
                <a href="#how-it-works"><?php echo t('nav_how_it_works'); ?></a>
                <a href="#pricing"><?php echo t('nav_pricing'); ?></a>
                
                <!-- Dil Seçici -->
                <div class="language-selector">
                    <button class="lang-btn" onclick="toggleLanguageMenu()">
                        <span><?php echo $languages[$current_lang]['flag']; ?></span>
                        <span><?php echo $languages[$current_lang]['name']; ?></span>
                        <i class="bi bi-chevron-down"></i>
                    </button>
                    <div class="language-menu" id="languageMenu">
                        <?php foreach ($languages as $lang_code => $lang_info): ?>
                            <a href="<?php echo langUrl($lang_code); ?>" class="lang-option <?php echo $current_lang === $lang_code ? 'active' : ''; ?>">
                                <span><?php echo $lang_info['flag']; ?></span>
                                <span><?php echo $lang_info['name']; ?></span>
                                <?php if ($current_lang === $lang_code): ?>
                                    <i class="bi bi-check"></i>
                                <?php endif; ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
                
                <a href="user/login.php" class="btn btn-outline"><?php echo t('nav_login'); ?></a>
                <?php if (getSiteSetting('allow_registration') == '1'): ?>
                <a href="user/register.php" class="btn btn-primary"><?php echo t('nav_register'); ?></a>
                <?php endif; ?>
            </div>
            <button class="mobile-menu-toggle">
                <i class="bi bi-list"></i>
            </button>
        </div>
    </nav>
    
    <!-- Hero Section -->
    <section class="hero">
        <div class="hero-content">
            <h1><?php echo t('hero_title'); ?></h1>
            <p><?php echo t('hero_subtitle'); ?></p>
            <div class="hero-buttons">
                <?php if (getSiteSetting('allow_registration') == '1'): ?>
                <a href="user/register.php" class="btn btn-primary">
                    <i class="bi bi-rocket-takeoff"></i> <?php echo t('hero_cta_primary'); ?>
                </a>
                <?php endif; ?>
                <a href="#features" class="btn btn-outline">
                    <i class="bi bi-arrow-down"></i> <?php echo t('hero_cta_secondary'); ?>
                </a>
            </div>
        </div>
    </section>
    
    <!-- Features Section -->
    <section class="section" id="features">
        <div class="section-title">
            <h2><?php echo t('features_title'); ?></h2>
            <p><?php echo t('features_subtitle'); ?></p>
        </div>
        <div class="features-grid">
            <div class="feature-card">
                <div class="feature-icon">
                    <i class="bi bi-phone"></i>
                </div>
                <h3><?php echo t('feature_responsive_title'); ?></h3>
                <p><?php echo t('feature_responsive_desc'); ?></p>
            </div>
            
            <div class="feature-card">
                <div class="feature-icon">
                    <i class="bi bi-qr-code"></i>
                </div>
                <h3><?php echo t('feature_qr_title'); ?></h3>
                <p><?php echo t('feature_qr_desc'); ?></p>
            </div>
            
            <div class="feature-card">
                <div class="feature-icon">
                    <i class="bi bi-graph-up-arrow"></i>
                </div>
                <h3><?php echo t('feature_stats_title'); ?></h3>
                <p><?php echo t('feature_stats_desc'); ?></p>
            </div>
            
            <div class="feature-card">
                <div class="feature-icon">
                    <i class="bi bi-palette"></i>
                </div>
                <h3><?php echo t('feature_custom_title'); ?></h3>
                <p><?php echo t('feature_custom_desc'); ?></p>
            </div>
            
            <div class="feature-card">
                <div class="feature-icon">
                    <i class="bi bi-link-45deg"></i>
                </div>
                <h3><?php echo t('feature_links_title'); ?></h3>
                <p><?php echo t('feature_links_desc'); ?></p>
            </div>
            
            <div class="feature-card">
                <div class="feature-icon">
                    <i class="bi bi-shield-check"></i>
                </div>
                <h3><?php echo t('feature_secure_title'); ?></h3>
                <p><?php echo t('feature_secure_desc'); ?></p>
            </div>
        </div>
    </section>
    
    <!-- How It Works -->
    <section class="section how-it-works" id="how-it-works">
        <div class="section-title">
            <h2><?php echo t('how_it_works_title'); ?></h2>
            <p><?php echo t('how_it_works_subtitle'); ?></p>
        </div>
        <div class="steps">
            <div class="step">
                <div class="step-number">1</div>
                <h3><?php echo t('step1_title'); ?></h3>
                <p><?php echo t('step1_desc'); ?></p>
            </div>
            <div class="step">
                <div class="step-number">2</div>
                <h3><?php echo t('step2_title'); ?></h3>
                <p><?php echo t('step2_desc'); ?></p>
            </div>
            <div class="step">
                <div class="step-number">3</div>
                <h3><?php echo t('step3_title'); ?></h3>
                <p><?php echo t('step3_desc'); ?></p>
            </div>
        </div>
    </section>
    
    <!-- Pricing -->
    <?php if (!empty($plans)): ?>
    <section class="section pricing" id="pricing">
        <div class="section-title">
            <h2><?php echo t('pricing_title'); ?></h2>
            <p><?php echo t('pricing_subtitle'); ?></p>
        </div>
        <div class="pricing-grid">
            <?php foreach ($plans as $index => $plan): 
                $is_featured = ($plan['plan_key'] === 'silver');
                $cats = explode(',', $plan['allowed_categories']);
            ?>
                <div class="pricing-card <?php echo $is_featured ? 'featured' : ''; ?>">
                    <div class="pricing-header">
                        <h3><?php echo htmlspecialchars($plan['plan_name']); ?></h3>
                        <p><?php echo htmlspecialchars($plan['plan_description']); ?></p>
                    </div>
                    <div class="price">
                        <?php if ($plan['price'] > 0): ?>
                            <?php echo number_format($plan['price'], 2); ?> <small><?php echo t('pricing_per_month'); ?></small>
                        <?php else: ?>
                            <?php echo t('pricing_free'); ?>
                        <?php endif; ?>
                    </div>
                    <ul class="features-list">
                        <li><i class="bi bi-check-circle-fill"></i> <?php echo $plan['max_cards']; ?> <?php echo t('pricing_feature_cards'); ?></li>
                        <li><i class="bi bi-check-circle-fill"></i> <?php echo count($cats); ?> <?php echo t('pricing_feature_categories'); ?></li>
                        <li><i class="bi bi-check-circle-fill"></i> <?php echo $plan['max_links_per_card']; ?> <?php echo t('pricing_feature_links'); ?></li>
                        <li><i class="bi bi-check-circle-fill"></i> <?php echo round($plan['max_photo_size'] / 1024 / 1024, 1); ?> <?php echo t('pricing_feature_photo'); ?></li>
                        <?php if ($plan['qr_customization']): ?>
                        <li><i class="bi bi-check-circle-fill"></i> <?php echo t('pricing_feature_qr'); ?></li>
                        <?php endif; ?>
                        <?php if ($plan['advanced_stats']): ?>
                        <li><i class="bi bi-check-circle-fill"></i> <?php echo t('pricing_feature_stats'); ?></li>
                        <?php endif; ?>
                        <?php if ($plan['custom_domain']): ?>
                        <li><i class="bi bi-check-circle-fill"></i> <?php echo t('pricing_feature_domain'); ?></li>
                        <?php endif; ?>
                        <?php if ($plan['priority_support']): ?>
                        <li><i class="bi bi-check-circle-fill"></i> <?php echo t('pricing_feature_support'); ?></li>
                        <?php endif; ?>
                    </ul>
                    <?php if (getSiteSetting('allow_registration') == '1'): ?>
                    <a href="user/register.php" class="btn btn-primary" style="width: 100%; justify-content: center;">
                        <?php echo t('pricing_button'); ?>
                    </a>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>
    
    <!-- CTA Section -->
    <section class="cta">
        <h2><?php echo t('cta_title'); ?></h2>
        <p><?php echo t('cta_subtitle'); ?></p>
        <?php if (getSiteSetting('allow_registration') == '1'): ?>
        <a href="user/register.php" class="btn btn-primary" style="background: white; color: var(--primary); font-size: 1.2em; padding: 20px 50px;">
            <i class="bi bi-rocket-takeoff"></i> <?php echo t('cta_button'); ?>
        </a>
        <?php endif; ?>
    </section>
    
    <!-- Footer -->
    <footer class="footer">
        <div class="footer-content">
            <div class="footer-section">
                <h4><?php echo getSiteSetting('site_name', 'Kartvizit Sistemi'); ?></h4>
                <p><?php echo getSiteSetting('site_description'); ?></p>
                <div class="social-links">
                    <?php if (getSiteSetting('social_facebook')): ?>
                    <a href="<?php echo getSiteSetting('social_facebook'); ?>" target="_blank"><i class="bi bi-facebook"></i></a>
                    <?php endif; ?>
                    <?php if (getSiteSetting('social_twitter')): ?>
                    <a href="<?php echo getSiteSetting('social_twitter'); ?>" target="_blank"><i class="bi bi-twitter"></i></a>
                    <?php endif; ?>
                    <?php if (getSiteSetting('social_instagram')): ?>
                    <a href="<?php echo getSiteSetting('social_instagram'); ?>" target="_blank"><i class="bi bi-instagram"></i></a>
                    <?php endif; ?>
                    <?php if (getSiteSetting('social_linkedin')): ?>
                    <a href="<?php echo getSiteSetting('social_linkedin'); ?>" target="_blank"><i class="bi bi-linkedin"></i></a>
                    <?php endif; ?>
                </div>
            </div>
            <div class="footer-section">
                <h4><?php echo t('footer_quick_links'); ?></h4>
                <a href="#features"><?php echo t('nav_features'); ?></a><br>
                <a href="#how-it-works"><?php echo t('nav_how_it_works'); ?></a><br>
                <a href="#pricing"><?php echo t('nav_pricing'); ?></a><br>
                <a href="user/login.php"><?php echo t('nav_login'); ?></a>
            </div>
            <div class="footer-section">
                <h4><?php echo t('footer_contact'); ?></h4>
                <?php if (getSiteSetting('contact_email')): ?>
                <p><i class="bi bi-envelope"></i> <?php echo getSiteSetting('contact_email'); ?></p>
                <?php endif; ?>
                <?php if (getSiteSetting('contact_phone')): ?>
                <p><i class="bi bi-telephone"></i> <?php echo getSiteSetting('contact_phone'); ?></p>
                <?php endif; ?>
            </div>
        </div>
        <div class="footer-bottom">
            <p><?php echo getSiteSetting('footer_text', '© ' . date('Y') . ' Tüm hakları saklıdır.'); ?></p>
        </div>
    </footer>
    
    <!-- Language Selection Popup -->
    <?php if ($show_lang_popup): ?>
    <div class="language-popup" id="languagePopup">
        <div class="language-popup-content">
            <h2><?php echo t('lang_popup_title'); ?></h2>
            <p><?php echo t('lang_popup_subtitle'); ?></p>
            
            <div class="language-options" id="langOptions">
                <?php foreach ($languages as $lang_code => $lang_info): ?>
                    <div class="language-option <?php echo ($detected_lang === $lang_code) ? 'selected' : ''; ?>" 
                         onclick="selectLangOption('<?php echo $lang_code; ?>')" 
                         data-lang="<?php echo $lang_code; ?>">
                        <div class="flag"><?php echo $lang_info['flag']; ?></div>
                        <div class="name"><?php echo $lang_info['name']; ?></div>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <div class="remember-checkbox">
                <input type="checkbox" id="rememberLang" checked>
                <label for="rememberLang"><?php echo t('lang_popup_remember'); ?></label>
            </div>
            
            <button class="btn btn-primary" onclick="confirmLanguage()" style="width: 100%; padding: 15px; font-size: 1.1em;">
                <i class="bi bi-check-circle"></i> <?php echo t('hero_cta_primary'); ?>
            </button>
        </div>
    </div>
    <?php endif; ?>
    
    <script>
        // Navbar scroll effect
        window.addEventListener('scroll', function() {
            const navbar = document.getElementById('navbar');
            if (window.scrollY > 50) {
                navbar.classList.add('scrolled');
            } else {
                navbar.classList.remove('scrolled');
            }
        });
        
        // Smooth scroll
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });
        
        // Language Menu Toggle
        function toggleLanguageMenu() {
            const menu = document.getElementById('languageMenu');
            menu.classList.toggle('show');
        }
        
        // Close language menu when clicking outside
        document.addEventListener('click', function(event) {
            const langSelector = document.querySelector('.language-selector');
            const langMenu = document.getElementById('languageMenu');
            if (langSelector && !langSelector.contains(event.target)) {
                langMenu.classList.remove('show');
            }
        });
        
        // Language Popup
        <?php if ($show_lang_popup): ?>
        console.log('Language popup should show');
        window.addEventListener('load', function() {
            setTimeout(function() {
                const popup = document.getElementById('languagePopup');
                console.log('Popup element:', popup);
                if (popup) {
                    popup.classList.add('show');
                    console.log('Popup shown');
                } else {
                    console.error('Popup element not found!');
                }
            }, 500);
        });
        
        function selectLanguage(lang, remember) {
            const url = new URL(window.location);
            url.searchParams.set('lang', lang);
            if (remember) {
                // Cookie'ye kaydet
                document.cookie = 'site_language=' + lang + '; path=/; max-age=' + (365 * 24 * 60 * 60);
            }
            window.location.href = url.toString();
        }
        
        let selectedLang = '<?php echo $detected_lang; ?>';
        
        function selectLangOption(lang) {
            selectedLang = lang;
            document.querySelectorAll('.language-option').forEach(opt => {
                opt.classList.remove('selected');
            });
            document.querySelector(`[data-lang="${lang}"]`).classList.add('selected');
        }
        
        function confirmLanguage() {
            const remember = document.getElementById('rememberLang').checked;
            selectLanguage(selectedLang, remember);
        }
        <?php endif; ?>
    </script>
    
    <!-- Google Analytics -->
    <?php 
    $analytics = getSiteSetting('google_analytics');
    if (!empty($analytics)): 
        echo $analytics;
    endif; 
    ?>
    
    <!-- Structured Data (Schema.org) -->
    <script type="application/ld+json">
    {
        "@context": "https://schema.org",
        "@type": "WebApplication",
        "name": "<?php echo getSiteSetting('site_name'); ?>",
        "description": "<?php echo getSiteSetting('site_description'); ?>",
        "url": "<?php echo SITE_URL; ?>",
        "applicationCategory": "BusinessApplication",
        "offers": {
            "@type": "Offer",
            "price": "0",
            "priceCurrency": "TRY"
        }
    }
    </script>
</body>
</html>
