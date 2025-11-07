<?php
// Session başlatılmış mı kontrol et
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// config.php ve languages.php zaten sayfalarda include edilmiş olmalı
// Eğer direkt çağrılıyorsa include et
if (!isset($pdo)) {
    require_once '../../config.php';
}
if (!function_exists('getCurrentLanguage')) {
    require_once '../../includes/languages.php';
}

// Dil ayarla
$current_lang = getCurrentLanguage();

// Kullanıcı giriş kontrolü (login/register sayfaları hariç)
$excluded_pages = ['login.php', 'register.php', 'forgot-password.php', 'reset-password.php'];
$current_page = basename($_SERVER['PHP_SELF']);

if (!in_array($current_page, $excluded_pages)) {
    if (!isUserLoggedIn()) {
        redirect('login.php');
    }
    $user_id = $_SESSION['user_id'];
    
    // Plan bilgileri
    $plan = getUserPlanFeatures($user_id);
    $can_create = canUserCreateCard($user_id);
    
    // Bildirimleri getir
    $notifications = [];
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
        $stmt->execute([$user_id]);
        $unread_count = $stmt->fetchColumn();
    } catch(PDOException $e) {
        $unread_count = 0;
    }
} else {
    $user_id = null;
    $can_create = false;
    $unread_count = 0;
}

// Sayfa başlığı (varsayılan)
if (!isset($page_title)) {
    $page_title = t('dashboard_title');
}
?>
<!DOCTYPE html>
<html lang="<?php echo $current_lang; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> - <?php echo getSiteSetting('site_name', 'Kartvizit Sistemi'); ?></title>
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
        
        /* Sidebar */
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
        
        /* Main Content */
        .main-content {
            margin-left: 280px;
            transition: margin-left 0.3s;
        }
        
        .header {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            padding: 20px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .mobile-menu-toggle {
            display: none;
            background: rgba(255,255,255,0.2);
            border: none;
            color: white;
            font-size: 1.5em;
            padding: 8px 12px;
            border-radius: 8px;
            cursor: pointer;
        }
        
        .header h1 {
            font-size: 1.8em;
        }
        
        .header-right {
            display: flex;
            gap: 15px;
            align-items: center;
        }
        
        .language-selector {
            position: relative;
        }
        
        .lang-btn {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 8px 15px;
            background: rgba(255,255,255,0.2);
            border: 1px solid rgba(255,255,255,0.3);
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s;
            font-size: 0.9em;
            color: white;
        }
        
        .lang-btn:hover {
            background: rgba(255,255,255,0.3);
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
        
        .user-info {
            background: rgba(255,255,255,0.2);
            padding: 8px 15px;
            border-radius: 20px;
            font-size: 0.95em;
        }
        
        .notifications-dropdown {
            position: relative;
        }
        
        .notifications-menu {
            display: none;
            position: absolute;
            top: 100%;
            right: 0;
            background: white;
            border-radius: 10px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.15);
            min-width: 300px;
            max-width: 400px;
            max-height: 500px;
            overflow-y: auto;
            z-index: 1000;
            margin-top: 10px;
        }
        
        .notification-badge {
            position: absolute;
            top: 0;
            right: 0;
            background: #ef4444;
            color: white;
            border-radius: 50%;
            width: 18px;
            height: 18px;
            font-size: 0.7em;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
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
        }
        
        .btn-primary {
            background: white;
            color: #667eea;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.2);
        }
        
        .btn-secondary {
            background: rgba(255,255,255,0.2);
            color: white;
            border: 1px solid rgba(255,255,255,0.3);
        }
        
        .btn-secondary:hover {
            background: rgba(255,255,255,0.3);
        }
        
        /* Sidebar Mobile Items */
        .sidebar-mobile-items {
            display: none;
            padding: 20px;
            border-top: 1px solid rgba(255,255,255,0.1);
            margin-top: auto;
        }
        
        .sidebar-lang-selector {
            margin-bottom: 15px;
        }
        
        .sidebar-lang-btn {
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 12px 15px;
            background: rgba(255,255,255,0.1);
            border: 1px solid rgba(255,255,255,0.2);
            border-radius: 8px;
            color: white;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .sidebar-lang-btn:hover {
            background: rgba(255,255,255,0.15);
        }
        
        .sidebar-lang-dropdown {
            display: none;
            margin-top: 10px;
            background: rgba(0,0,0,0.3);
            border-radius: 8px;
            overflow: hidden;
        }
        
        .sidebar-lang-dropdown.show {
            display: block;
        }
        
        .sidebar-lang-option {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 12px 15px;
            color: white;
            text-decoration: none;
            transition: background 0.2s;
        }
        
        .sidebar-lang-option:hover {
            background: rgba(255,255,255,0.1);
        }
        
        .sidebar-lang-option.active {
            background: rgba(102, 126, 234, 0.5);
        }
        
        .sidebar-user-info {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 12px 15px;
            background: rgba(255,255,255,0.1);
            border-radius: 8px;
            color: white;
        }
        
        .sidebar-user-info i {
            font-size: 1.2em;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
                display: flex;
                flex-direction: column;
            }
            
            .sidebar.show {
                transform: translateX(0);
            }
            
            .sidebar-menu {
                flex: 1;
                overflow-y: auto;
            }
            
            .sidebar-mobile-items {
                display: block;
            }
            
            .main-content {
                margin-left: 0;
            }
            
            .mobile-menu-toggle {
                display: block;
            }
            
            .header-right {
                display: none;
            }
        }
    </style>
</head>
<body>
    <?php if (!in_array($current_page, $excluded_pages)): ?>
    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <i class="bi bi-credit-card"></i>
            <h2><?php echo getSiteSetting('site_name', 'Kartvizit'); ?></h2>
        </div>
        
        <div class="sidebar-menu">
            <div class="menu-section">
                <div class="menu-section-title"><?php echo t('dashboard_main_menu'); ?></div>
                <a href="dashboard.php" class="menu-item <?php echo $current_page === 'dashboard.php' ? 'active' : ''; ?>">
                    <i class="bi bi-speedometer2"></i>
                    <span><?php echo t('dashboard_title'); ?></span>
                </a>
            </div>
            
            <div class="menu-section">
                <div class="menu-section-title"><?php echo t('dashboard_management'); ?></div>
                <a href="cards.php" class="menu-item <?php echo $current_page === 'cards.php' ? 'active' : ''; ?>">
                    <i class="bi bi-credit-card"></i>
                    <span><?php echo t('cards_title'); ?></span>
                </a>
                <?php if ($can_create): ?>
                    <a href="add-card.php" class="menu-item <?php echo $current_page === 'add-card.php' ? 'active' : ''; ?>">
                        <i class="bi bi-plus-circle"></i>
                        <span><?php echo t('dashboard_new_card'); ?></span>
                    </a>
                <?php endif; ?>
                <a href="profile.php" class="menu-item <?php echo $current_page === 'profile.php' ? 'active' : ''; ?>">
                    <i class="bi bi-person"></i>
                    <span><?php echo t('profile_title'); ?></span>
                </a>
                <a href="subscription.php" class="menu-item <?php echo $current_page === 'subscription.php' ? 'active' : ''; ?>">
                    <i class="bi bi-star"></i>
                    <span><?php echo t('subscription_title'); ?></span>
                </a>
                <a href="notifications.php" class="menu-item <?php echo $current_page === 'notifications.php' ? 'active' : ''; ?>">
                    <i class="bi bi-bell"></i>
                    <span><?php echo t('notifications_title'); ?></span>
                    <?php if ($unread_count > 0): ?>
                        <span class="menu-badge"><?php echo $unread_count; ?></span>
                    <?php endif; ?>
                </a>
                <a href="tickets.php" class="menu-item <?php echo in_array($current_page, ['tickets.php', 'create-ticket.php']) ? 'active' : ''; ?>">
                    <i class="bi bi-ticket-perforated"></i>
                    <span><?php echo t('tickets_title'); ?></span>
                </a>
            </div>
            
            <div class="menu-section">
                <div class="menu-section-title"><?php echo t('dashboard_other'); ?></div>
                <a href="logout.php" class="menu-item">
                    <i class="bi bi-box-arrow-right"></i>
                    <span><?php echo t('dashboard_logout'); ?></span>
                </a>
            </div>
        </div>
        
        <!-- Mobil Görünüm: Dil Seçimi ve Profil -->
        <div class="sidebar-mobile-items">
            <div class="sidebar-lang-selector">
                <button class="sidebar-lang-btn" onclick="toggleSidebarLangDropdown(event)">
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <i class="bi bi-globe"></i>
                        <span><?php echo strtoupper($current_lang); ?></span>
                    </div>
                    <i class="bi bi-chevron-down"></i>
                </button>
                <div class="sidebar-lang-dropdown" id="sidebarLangDropdown">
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
                    <a href="<?php echo $tr_url; ?>" class="sidebar-lang-option <?php echo $current_lang === 'tr' ? 'active' : ''; ?>">
                        <span>🇹🇷</span>
                        <span><?php echo t('lang_tr'); ?></span>
                    </a>
                    <a href="<?php echo $en_url; ?>" class="sidebar-lang-option <?php echo $current_lang === 'en' ? 'active' : ''; ?>">
                        <span>🇬🇧</span>
                        <span><?php echo t('lang_en'); ?></span>
                    </a>
                    <a href="<?php echo $de_url; ?>" class="sidebar-lang-option <?php echo $current_lang === 'de' ? 'active' : ''; ?>">
                        <span>🇩🇪</span>
                        <span><?php echo t('lang_de'); ?></span>
                    </a>
                </div>
            </div>
            <div class="sidebar-user-info">
                <i class="bi bi-person"></i>
                <span><?php echo $_SESSION['user_fullname'] ?? ''; ?></span>
            </div>
        </div>
    </div>
    
    <!-- Main Content -->
    <div class="main-content">
    <div class="header">
        <div style="display: flex; align-items: center; gap: 15px;">
            <button class="mobile-menu-toggle" onclick="toggleSidebar()">
                <i class="bi bi-list"></i>
            </button>
            <h1><?php echo $page_title; ?></h1>
        </div>
        <div class="header-right">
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
            <div class="user-info">
                <i class="bi bi-person"></i> <?php echo $_SESSION['user_fullname'] ?? ''; ?>
            </div>
            <!-- Bildirimler -->
            <div class="notifications-dropdown">
                <button class="btn btn-icon" onclick="toggleNotifications()" style="position: relative; background: transparent; border: none; color: white; font-size: 1.3em; padding: 8px 12px; cursor: pointer;">
                    <i class="bi bi-bell"></i>
                    <?php if ($unread_count > 0): ?>
                        <span class="notification-badge"><?php echo $unread_count; ?></span>
                    <?php endif; ?>
                </button>
                <div class="notifications-menu" id="notificationsMenu">
                    <div style="padding: 15px; border-bottom: 1px solid #eee; display: flex; justify-content: space-between; align-items: center;">
                        <h3 style="margin: 0; font-size: 1.1em;"><?php echo t('notifications_title'); ?></h3>
                        <?php if ($unread_count > 0): ?>
                            <button onclick="markAllRead()" style="background: none; border: none; color: #667eea; cursor: pointer; font-size: 0.9em;">
                                <?php echo t('notifications_mark_all_read'); ?>
                            </button>
                        <?php endif; ?>
                    </div>
                    <div class="notifications-list">
                        <?php
                        if ($unread_count > 0) {
                            try {
                                $stmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ? AND is_read = 0 ORDER BY created_at DESC LIMIT 10");
                                $stmt->execute([$user_id]);
                                $notifications = $stmt->fetchAll();
                            } catch(PDOException $e) {
                                $notifications = [];
                            }
                        } else {
                            $notifications = [];
                        }
                        ?>
                        <?php if (empty($notifications)): ?>
                            <div style="padding: 30px; text-align: center; color: #999;">
                                <i class="bi bi-bell-slash" style="font-size: 2em; margin-bottom: 10px; opacity: 0.5;"></i>
                                <p><?php echo t('notifications_empty'); ?></p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($notifications as $notif): ?>
                                <div class="notification-item" data-id="<?php echo $notif['id']; ?>" style="padding: 15px; border-bottom: 1px solid #f0f0f0; cursor: pointer; transition: background 0.2s;" onmouseover="this.style.background='#f8f9fa'" onmouseout="this.style.background='white'" onclick="markAsRead(<?php echo $notif['id']; ?>)">
                                    <div style="display: flex; gap: 12px;">
                                        <div style="flex-shrink: 0;">
                                            <?php
                                            $icon = 'bi-info-circle';
                                            $color = '#667eea';
                                            if ($notif['type'] === 'success') { $icon = 'bi-check-circle'; $color = '#10b981'; }
                                            elseif ($notif['type'] === 'warning') { $icon = 'bi-exclamation-triangle'; $color = '#f59e0b'; }
                                            elseif ($notif['type'] === 'error') { $icon = 'bi-x-circle'; $color = '#ef4444'; }
                                            ?>
                                            <i class="bi <?php echo $icon; ?>" style="font-size: 1.5em; color: <?php echo $color; ?>;"></i>
                                        </div>
                                        <div style="flex: 1;">
                                            <div style="font-weight: 600; margin-bottom: 5px; color: #333;"><?php echo htmlspecialchars($notif['title']); ?></div>
                                            <div style="font-size: 0.9em; color: #666; margin-bottom: 5px;"><?php echo htmlspecialchars($notif['message']); ?></div>
                                            <div style="font-size: 0.8em; color: #999;"><?php echo date('d.m.Y H:i', strtotime($notif['created_at'])); ?></div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                    <?php if (!empty($notifications)): ?>
                        <div style="padding: 10px; text-align: center; border-top: 1px solid #eee;">
                            <a href="notifications.php" style="color: #667eea; text-decoration: none; font-size: 0.9em;"><?php echo t('notifications_view_all'); ?></a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

