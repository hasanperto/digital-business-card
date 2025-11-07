<?php
// Session başlatılmış mı kontrol et
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// config.php ve languages.php zaten dashboard.php gibi sayfalarda include edilmiş olmalı
// Eğer direkt çağrılıyorsa include et
if (!isset($pdo)) {
    require_once '../../config.php';
}
// languages.php config.php'den sonra include edilmeli (session için)
if (!function_exists('getCurrentLanguage')) {
    require_once '../../includes/languages.php';
}

// Dil ayarla - güvenli şekilde
$current_lang = 'tr'; // Varsayılan
if (function_exists('getCurrentLanguage')) {
    $current_lang = getCurrentLanguage();
}

if (!function_exists('isLoggedIn') || !isLoggedIn()) {
    if (function_exists('redirect')) {
        redirect('login.php');
    } else {
        header("Location: login.php");
        exit;
    }
}

$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="<?php echo $current_lang; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? $page_title : t('admin_panel'); ?> - <?php echo (function_exists('getSiteSetting')) ? getSiteSetting('site_name', 'Kartvizit Sistemi') : 'Kartvizit Sistemi'; ?></title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            background: #f8f9fa;
            overflow-x: hidden;
        }
        
        .sidebar {
            position: fixed;
            left: 0;
            top: 0;
            width: 280px;
            height: 100vh;
            background: linear-gradient(180deg, #1e293b, #0f172a);
            color: white;
            z-index: 1000;
            transition: transform 0.3s;
            overflow-y: auto;
        }
        
        .sidebar::-webkit-scrollbar {
            width: 6px;
        }
        
        .sidebar::-webkit-scrollbar-track {
            background: rgba(255,255,255,0.1);
        }
        
        .sidebar::-webkit-scrollbar-thumb {
            background: rgba(255,255,255,0.3);
            border-radius: 3px;
        }
        
        .sidebar-header {
            padding: 25px 20px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .sidebar-header i {
            font-size: 2em;
            color: #667eea;
        }
        
        .sidebar-header h2 {
            font-size: 1.3em;
            font-weight: 700;
        }
        
        .sidebar-menu {
            padding: 20px 0;
        }
        
        .menu-section {
            margin-bottom: 30px;
        }
        
        .menu-section-title {
            padding: 10px 20px;
            font-size: 0.75em;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: rgba(255,255,255,0.5);
            font-weight: 600;
        }
        
        .menu-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 20px;
            color: rgba(255,255,255,0.8);
            text-decoration: none;
            transition: all 0.3s;
            border-left: 3px solid transparent;
            position: relative;
        }
        
        .menu-item:hover {
            background: rgba(255,255,255,0.1);
            color: white;
            border-left-color: #667eea;
        }
        
        .menu-item.active {
            background: rgba(102, 126, 234, 0.2);
            color: white;
            border-left-color: #667eea;
        }
        
        .menu-item i {
            font-size: 1.2em;
            width: 24px;
            text-align: center;
        }
        
        .menu-item span {
            flex: 1;
        }
        
        .menu-badge {
            background: #667eea;
            color: white;
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 0.75em;
            font-weight: 600;
        }
        
        .sidebar-footer {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            padding: 20px;
            border-top: 1px solid rgba(255,255,255,0.1);
            background: rgba(0,0,0,0.2);
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px;
            background: rgba(255,255,255,0.1);
            border-radius: 10px;
        }
        
        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #667eea;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 1.2em;
        }
        
        .user-details {
            flex: 1;
        }
        
        .user-name {
            font-weight: 600;
            font-size: 0.9em;
        }
        
        .user-role {
            font-size: 0.75em;
            color: rgba(255,255,255,0.7);
        }
        
        .main-content {
            margin-left: 280px;
            min-height: 100vh;
            transition: margin-left 0.3s;
        }
        
        .topbar {
            background: white;
            padding: 15px 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            z-index: 100;
        }
        
        .topbar-left {
            display: flex;
            align-items: center;
            gap: 20px;
        }
        
        .menu-toggle {
            display: none;
            background: none;
            border: none;
            font-size: 1.5em;
            color: #333;
            cursor: pointer;
        }
        
        .page-title {
            font-size: 1.5em;
            font-weight: 700;
            color: #333;
        }
        
        .topbar-right {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .language-selector {
            position: relative;
        }
        
        .lang-btn {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 8px 15px;
            background: #f8f9fa;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s;
            font-size: 0.9em;
        }
        
        .lang-btn:hover {
            background: #e2e8f0;
        }
        
        .lang-dropdown {
            position: absolute;
            top: 100%;
            right: 0;
            margin-top: 5px;
            background: white;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            min-width: 150px;
            display: none;
            z-index: 1000;
        }
        
        .lang-dropdown.show {
            display: block;
        }
        
        .lang-option {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px 15px;
            cursor: pointer;
            transition: background 0.2s;
            text-decoration: none;
            color: #333;
        }
        
        .lang-option:hover {
            background: #f8f9fa;
        }
        
        .lang-option.active {
            background: #667eea;
            color: white;
        }
        
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s;
            font-size: 0.95em;
        }
        
        .btn-danger {
            background: #ef4444;
            color: white;
        }
        
        .btn-danger:hover {
            background: #dc2626;
        }
        
        .content-wrapper {
            padding: 30px;
        }
        
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
            }
            
            .sidebar.show {
                transform: translateX(0);
            }
            
            .main-content {
                margin-left: 0;
            }
            
            .menu-toggle {
                display: block;
            }
            
            .sidebar-overlay {
                display: none;
                position: fixed;
                top: 0;
                left: 0;
                right: 0;
                bottom: 0;
                background: rgba(0,0,0,0.5);
                z-index: 999;
            }
            
            .sidebar-overlay.show {
                display: block;
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <i class="bi bi-speedometer2"></i>
            <h2><?php echo t('admin_panel'); ?></h2>
        </div>
        
        <div class="sidebar-menu">
            <div class="menu-section">
                <div class="menu-section-title"><?php echo t('admin_main_menu'); ?></div>
                <a href="dashboard.php" class="menu-item <?php echo $current_page === 'dashboard.php' ? 'active' : ''; ?>">
                    <i class="bi bi-speedometer2"></i>
                    <span><?php echo t('admin_dashboard'); ?></span>
                </a>
            </div>
            
            <div class="menu-section">
                <div class="menu-section-title"><?php echo t('admin_management'); ?></div>
                <a href="activity-logs.php" class="menu-item <?php echo $current_page === 'activity-logs.php' ? 'active' : ''; ?>">
                    <i class="bi bi-clock-history"></i>
                    <span><?php echo t('admin_activity_logs'); ?></span>
                </a>
                <a href="send-email.php" class="menu-item <?php echo $current_page === 'send-email.php' ? 'active' : ''; ?>">
                    <i class="bi bi-envelope"></i>
                    <span><?php echo t('admin_send_email'); ?></span>
                </a>
                <a href="tickets.php" class="menu-item <?php echo $current_page === 'tickets.php' ? 'active' : ''; ?>">
                    <i class="bi bi-ticket-perforated"></i>
                    <span><?php echo t('admin_tickets_title'); ?></span>
                    <?php
                    // Okunmamış ticket sayısı
                    try {
                        $stmt = $pdo->prepare("SELECT COUNT(*) FROM tickets WHERE status IN ('open', 'in_progress')");
                        $stmt->execute();
                        $open_tickets = $stmt->fetchColumn();
                        if ($open_tickets > 0) {
                            echo '<span class="menu-badge">' . $open_tickets . '</span>';
                        }
                    } catch(PDOException $e) {
                        // Sessizce devam et
                    }
                    ?>
                </a>
                <a href="users.php" class="menu-item <?php echo $current_page === 'users.php' ? 'active' : ''; ?>">
                    <i class="bi bi-people"></i>
                    <span><?php echo t('admin_users'); ?></span>
                </a>
                <a href="subscription-plans.php" class="menu-item <?php echo $current_page === 'subscription-plans.php' ? 'active' : ''; ?>">
                    <i class="bi bi-star"></i>
                    <span><?php echo t('admin_subscription_plans'); ?></span>
                </a>
                <a href="cards.php" class="menu-item <?php echo $current_page === 'cards.php' ? 'active' : ''; ?>">
                    <i class="bi bi-credit-card"></i>
                    <span><?php echo t('admin_all_cards'); ?></span>
                    <?php 
                    if (isset($pdo)) {
                        try {
                            $card_count = $pdo->query("SELECT COUNT(*) FROM cards")->fetchColumn();
                            if ($card_count > 0): 
                            ?>
                                <span class="menu-badge"><?php echo $card_count; ?></span>
                            <?php 
                            endif;
                        } catch (Exception $e) {
                            // Hata durumunda sessizce devam et
                        }
                    }
                    ?>
                </a>
            </div>
            
            <div class="menu-section">
                <div class="menu-section-title"><?php echo t('admin_settings'); ?></div>
                <a href="settings.php" class="menu-item <?php echo $current_page === 'settings.php' ? 'active' : ''; ?>">
                    <i class="bi bi-gear"></i>
                    <span><?php echo t('admin_site_settings'); ?></span>
                </a>
            </div>
        </div>
        
        <div class="sidebar-footer">
            <div class="user-info">
                <div class="user-avatar">
                    <?php echo isset($_SESSION['admin_username']) ? strtoupper(substr($_SESSION['admin_username'], 0, 1)) : 'A'; ?>
                </div>
                <div class="user-details">
                    <div class="user-name"><?php echo isset($_SESSION['admin_username']) ? htmlspecialchars($_SESSION['admin_username']) : 'Admin'; ?></div>
                    <div class="user-role"><?php echo t('admin_administrator'); ?></div>
                </div>
            </div>
            <a href="logout.php" class="btn btn-danger" style="width: 100%; margin-top: 15px; justify-content: center;">
                <i class="bi bi-box-arrow-right"></i> <?php echo t('admin_logout'); ?>
            </a>
        </div>
    </div>
    
    <!-- Sidebar Overlay (Mobile) -->
    <div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>
    
    <!-- Main Content -->
    <div class="main-content">
        <div class="topbar">
            <div class="topbar-left">
                <button class="menu-toggle" onclick="toggleSidebar()">
                    <i class="bi bi-list"></i>
                </button>
                <h1 class="page-title"><?php echo isset($page_title) ? $page_title : t('admin_panel'); ?></h1>
            </div>
            <div class="topbar-right">
                <div class="language-selector">
                    <button class="lang-btn" onclick="toggleLangDropdown(event)">
                        <i class="bi bi-globe"></i>
                        <span><?php echo strtoupper($current_lang); ?></span>
                        <i class="bi bi-chevron-down"></i>
                    </button>
                    <div class="lang-dropdown" id="langDropdown">
                        <?php 
                        $current_url = $_SERVER['REQUEST_URI'];
                        $url_parts = parse_url($current_url);
                        $query_params = [];
                        if (isset($url_parts['query'])) {
                            parse_str($url_parts['query'], $query_params);
                        }
                        $query_params['lang'] = 'tr';
                        $tr_url = $url_parts['path'] . '?' . http_build_query($query_params);
                        $query_params['lang'] = 'en';
                        $en_url = $url_parts['path'] . '?' . http_build_query($query_params);
                        $query_params['lang'] = 'de';
                        $de_url = $url_parts['path'] . '?' . http_build_query($query_params);
                        ?>
                        <a href="<?php echo $tr_url; ?>" class="lang-option <?php echo $current_lang === 'tr' ? 'active' : ''; ?>">
                            <span>🇹🇷</span>
                            <span><?php echo t('lang_tr'); ?></span>
                        </a>
                        <a href="<?php echo $en_url; ?>" class="lang-option <?php echo $current_lang === 'en' ? 'active' : ''; ?>">
                            <span>🇬🇧</span>
                            <span><?php echo t('lang_en'); ?></span>
                        </a>
                        <a href="<?php echo $de_url; ?>" class="lang-option <?php echo $current_lang === 'de' ? 'active' : ''; ?>">
                            <span>🇩🇪</span>
                            <span><?php echo t('lang_de'); ?></span>
                        </a>
                    </div>
                </div>
                <span style="color: #666;"><?php echo t('admin_welcome'); ?>, <strong><?php echo isset($_SESSION['admin_username']) ? htmlspecialchars($_SESSION['admin_username']) : 'Admin'; ?></strong></span>
            </div>
        </div>
        
        <div class="content-wrapper">

