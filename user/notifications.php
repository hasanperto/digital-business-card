<?php
require_once '../config.php';
require_once '../includes/languages.php';

$current_lang = getCurrentLanguage();

if (!isUserLoggedIn()) {
    redirect('login.php');
}

$user_id = $_SESSION['user_id'];

// Tüm bildirimleri getir
try {
    $stmt = $pdo->prepare("
        SELECT * FROM notifications 
        WHERE user_id = ? 
        ORDER BY created_at DESC
    ");
    $stmt->execute([$user_id]);
    $all_notifications = $stmt->fetchAll();
} catch(PDOException $e) {
    $all_notifications = [];
}

// Okunmamış sayısı
$unread_count = count(array_filter($all_notifications, function($n) { return !$n['is_read']; }));
$page_title = t('notifications_title');
require_once 'includes/header.php';
?>
    <style>
        .container { max-width: 900px; margin: 30px auto; padding: 0 20px; }
        .notification-item { background: white; border-radius: 10px; padding: 20px; margin-bottom: 15px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); display: flex; gap: 15px; }
        .notification-item.unread { border-left: 4px solid #667eea; }
        .notification-icon { font-size: 2em; flex-shrink: 0; }
        .notification-content { flex: 1; }
        .notification-title { font-weight: 600; margin-bottom: 5px; color: #333; }
        .notification-message { color: #666; margin-bottom: 10px; }
        .notification-date { font-size: 0.85em; color: #999; }
        .mark-read-btn { background: #667eea; color: white; border: none; padding: 5px 15px; border-radius: 5px; cursor: pointer; font-size: 0.9em; }
    </style>
</head>
<body>
    <div class="header">
        <h1><i class="bi bi-bell"></i> <?php echo t('notifications_title'); ?></h1>
        <a href="dashboard.php" class="btn btn-white">
            <i class="bi bi-arrow-left"></i> <?php echo t('common_back'); ?>
        </a>
    </div>
    
    <div class="container">
        <?php if (empty($all_notifications)): ?>
            <div style="text-align: center; padding: 60px 20px; background: white; border-radius: 15px;">
                <i class="bi bi-bell-slash" style="font-size: 4em; color: #ddd; margin-bottom: 20px;"></i>
                <h3 style="color: #999; margin-bottom: 10px;"><?php echo t('notifications_empty'); ?></h3>
            </div>
        <?php else: ?>
            <?php if ($unread_count > 0): ?>
                <div style="margin-bottom: 20px; text-align: right;">
                    <button onclick="markAllRead()" class="mark-read-btn">
                        <?php echo t('notifications_mark_all_read'); ?>
                    </button>
                </div>
            <?php endif; ?>
            
            <?php foreach ($all_notifications as $notif): ?>
                <div class="notification-item <?php echo !$notif['is_read'] ? 'unread' : ''; ?>">
                    <div class="notification-icon">
                        <?php
                        $icon = 'bi-info-circle';
                        $color = '#667eea';
                        if ($notif['type'] === 'success') { $icon = 'bi-check-circle'; $color = '#10b981'; }
                        elseif ($notif['type'] === 'warning') { $icon = 'bi-exclamation-triangle'; $color = '#f59e0b'; }
                        elseif ($notif['type'] === 'error') { $icon = 'bi-x-circle'; $color = '#ef4444'; }
                        ?>
                        <i class="bi <?php echo $icon; ?>" style="color: <?php echo $color; ?>;"></i>
                    </div>
                    <div class="notification-content">
                        <div class="notification-title"><?php echo htmlspecialchars($notif['title']); ?></div>
                        <div class="notification-message"><?php echo htmlspecialchars($notif['message']); ?></div>
                        <div class="notification-date"><?php echo date('d.m.Y H:i', strtotime($notif['created_at'])); ?></div>
                    </div>
                    <?php if (!$notif['is_read']): ?>
                        <button onclick="markAsRead(<?php echo $notif['id']; ?>)" class="mark-read-btn">
                            <?php echo t('notifications_mark_read'); ?>
                        </button>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
    
    <script>
        function markAsRead(id) {
            fetch('api/mark-notification-read.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'id=' + id
            }).then(() => {
                location.reload();
            });
        }
        
        function markAllRead() {
            fetch('api/mark-all-notifications-read.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' }
            }).then(() => {
                location.reload();
            });
        }
    </script>
<?php require_once 'includes/footer.php'; ?>

