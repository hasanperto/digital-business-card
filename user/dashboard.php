<?php
require_once '../config.php';
require_once '../includes/languages.php';

// Dil ayarla
$current_lang = getCurrentLanguage();

if (!isUserLoggedIn()) {
    redirect('login.php');
}

$user_id = $_SESSION['user_id'];

// Bildirimleri getir
$notifications = [];
try {
    $stmt = $pdo->prepare("
        SELECT * FROM notifications 
        WHERE user_id = ? AND is_read = 0 
        ORDER BY created_at DESC 
        LIMIT 10
    ");
    $stmt->execute([$user_id]);
    $notifications = $stmt->fetchAll();
} catch(PDOException $e) {
    // Tablo yoksa boş array
    $notifications = [];
}

// Okunmamış bildirim sayısı
$unread_count = count($notifications);

// Kullanıcının kartlarını al
$stmt = $pdo->prepare("SELECT * FROM cards WHERE user_id = ? ORDER BY created_at DESC");
$stmt->execute([$user_id]);
$cards = $stmt->fetchAll();

// İstatistikler
$total_cards = count($cards);
$active_cards = $pdo->prepare("SELECT COUNT(*) FROM cards WHERE user_id = ? AND status = 'active'");
$active_cards->execute([$user_id]);
$active_cards = $active_cards->fetchColumn();

$total_links = $pdo->prepare("SELECT COUNT(*) FROM links l JOIN cards c ON l.card_id = c.id WHERE c.user_id = ?");
$total_links->execute([$user_id]);
$total_links = $total_links->fetchColumn();

$total_views = $pdo->prepare("SELECT SUM(views) FROM cards WHERE user_id = ?");
$total_views->execute([$user_id]);
$total_views = $total_views->fetchColumn() ?: 0;

// Plan bilgileri
$plan = getUserPlanFeatures($user_id);
$plan_name = $plan['plan_name'];
$max_cards = $plan['max_cards'];
$card_usage_percent = $max_cards > 0 ? round(($total_cards / $max_cards) * 100) : 0;
$can_create = canUserCreateCard($user_id);
$page_title = t('dashboard_title');
require_once 'includes/header.php';
?>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 40px 20px;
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
        
        .btn-danger {
            background: rgba(239, 68, 68, 0.9);
            color: white;
        }
        
        .welcome-section {
            background: white;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .welcome-section h2 {
            color: #333;
            font-size: 2em;
            margin-bottom: 10px;
        }
        
        .welcome-section p {
            color: #666;
            font-size: 1.1em;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
        }
        
        .stat-card {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            transition: transform 0.3s;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
        }
        
        .stat-card i {
            font-size: 2.5em;
            margin-bottom: 15px;
        }
        
        .stat-card.blue i { color: #667eea; }
        .stat-card.green i { color: #10b981; }
        .stat-card.orange i { color: #f59e0b; }
        .stat-card.red i { color: #ef4444; }
        
        .stat-number {
            font-size: 2.5em;
            font-weight: 700;
            color: #333;
        }
        
        .stat-label {
            color: #666;
            font-size: 1.1em;
        }
        
        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        
        .section-title {
            font-size: 1.8em;
            color: #333;
        }
        
        .cards-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 20px;
        }
        
        .card-item {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            transition: transform 0.3s;
        }
        
        .card-item:hover {
            transform: translateY(-5px);
        }
        
        .card-header {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 15px;
        }
        
        .card-photo {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid #667eea;
        }
        
        .card-info h3 {
            color: #333;
            font-size: 1.2em;
        }
        
        .card-info p {
            color: #666;
            font-size: 0.9em;
        }
        
        .card-meta {
            display: flex;
            gap: 15px;
            margin-bottom: 15px;
            font-size: 0.9em;
            color: #666;
            flex-wrap: wrap;
        }
        
        .card-meta span {
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        
        .card-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        
        .btn-sm {
            padding: 8px 15px;
            font-size: 0.9em;
        }
        
        .btn-view { background: #667eea; color: white; }
        .btn-edit { background: #10b981; color: white; }
        .btn-delete { background: #ef4444; color: white; }
        
        .status-badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.85em;
            font-weight: 600;
        }
        
        .status-badge.active {
            background: #d1fae5;
            color: #065f46;
        }
        
        .status-badge.inactive {
            background: #fee2e2;
            color: #991b1b;
        }
        
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            background: white;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .empty-state i {
            font-size: 4em;
            color: #ccc;
            margin-bottom: 20px;
        }
        
        .empty-state h3 {
            color: #333;
            font-size: 1.5em;
            margin-bottom: 10px;
        }
        
        .empty-state p {
            color: #666;
            margin-bottom: 20px;
        }
        
        @media (max-width: 768px) {
            .header {
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }
            
            .header-right {
                flex-direction: column;
                width: 100%;
            }
            
            .btn {
                width: 100%;
                justify-content: center;
            }
            
            .cards-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
    <div class="container">
        <div class="welcome-section">
            <h2><?php echo t('dashboard_welcome'); ?>, <?php echo explode(' ', $_SESSION['user_fullname'])[0]; ?>! 👋</h2>
            <p><?php echo t('dashboard_manage'); ?></p>
        </div>
        
        <!-- Plan Bilgisi -->
        <div class="welcome-section" style="background: linear-gradient(135deg, #667eea, #764ba2); color: white; margin-bottom: 30px;">
            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap;">
                <div>
                    <h2 style="color: white; margin-bottom: 10px;">
                        <i class="bi bi-star-fill"></i> <?php echo t('dashboard_current_plan'); ?>: <?php echo htmlspecialchars($plan_name); ?>
                    </h2>
                    <p style="color: rgba(255,255,255,0.9); margin-bottom: 15px;">
                        <?php echo t('dashboard_card_limit'); ?>: <?php echo $total_cards; ?> / <?php echo $max_cards; ?>
                    </p>
                    <div style="background: rgba(255,255,255,0.2); border-radius: 10px; padding: 10px; margin-top: 10px;">
                        <div style="display: flex; justify-content: space-between; margin-bottom: 5px;">
                            <span><?php echo t('dashboard_card_usage'); ?></span>
                            <span><?php echo $card_usage_percent; ?>%</span>
                        </div>
                        <div style="background: rgba(255,255,255,0.3); border-radius: 5px; height: 8px; overflow: hidden;">
                            <div style="background: white; height: 100%; width: <?php echo min($card_usage_percent, 100); ?>%; transition: width 0.3s;"></div>
                        </div>
                    </div>
                </div>
                <div style="text-align: right;">
                    <?php if (!$can_create): ?>
                        <p style="color: rgba(255,255,255,0.9); margin-bottom: 15px;">
                            <i class="bi bi-exclamation-triangle"></i> <?php echo t('dashboard_limit_reached'); ?>
                        </p>
                    <?php endif; ?>
                    <a href="subscription.php" class="btn btn-primary" style="background: white; color: #667eea; border: none;">
                        <i class="bi bi-arrow-up-circle"></i> <?php echo t('dashboard_upgrade'); ?>
                    </a>
                </div>
            </div>
        </div>
        
        <div class="stats-grid">
            <div class="stat-card blue">
                <i class="bi bi-credit-card"></i>
                <div class="stat-number"><?php echo $total_cards; ?></div>
                <div class="stat-label"><?php echo t('dashboard_total_cards'); ?></div>
            </div>
            
            <div class="stat-card green">
                <i class="bi bi-check-circle"></i>
                <div class="stat-number"><?php echo $active_cards; ?></div>
                <div class="stat-label"><?php echo t('dashboard_active_cards'); ?></div>
            </div>
            
            <div class="stat-card orange">
                <i class="bi bi-link-45deg"></i>
                <div class="stat-number"><?php echo $total_links; ?></div>
                <div class="stat-label"><?php echo t('dashboard_total_links'); ?></div>
            </div>
            
            <div class="stat-card red">
                <i class="bi bi-eye"></i>
                <div class="stat-number"><?php echo $total_views; ?></div>
                <div class="stat-label"><?php echo t('dashboard_total_views'); ?></div>
            </div>
        </div>
        
        <div class="section-header">
            <h2 class="section-title"><?php echo t('dashboard_my_cards'); ?></h2>
        </div>
        
        <?php if (empty($cards)): ?>
            <div class="empty-state">
                <i class="bi bi-credit-card"></i>
                <h3><?php echo t('dashboard_no_cards'); ?></h3>
                <p><?php echo t('dashboard_no_cards_desc'); ?></p>
                <a href="add-card.php" class="btn btn-primary">
                    <i class="bi bi-plus-circle"></i> <?php echo t('dashboard_create_first'); ?>
                </a>
            </div>
        <?php else: ?>
            <div class="cards-grid">
                <?php foreach ($cards as $card): ?>
                    <div class="card-item">
                        <div class="card-header">
                            <img src="../uploads/<?php echo $card['photo'] ?: 'default.jpg'; ?>" alt="<?php echo $card['name']; ?>" class="card-photo">
                            <div class="card-info">
                                <h3><?php echo htmlspecialchars($card['name']); ?></h3>
                                <p><?php echo htmlspecialchars($card['title']); ?></p>
                            </div>
                        </div>
                        
                        <div class="card-meta">
                            <span><i class="bi bi-link-45deg"></i> /<?php echo $card['slug']; ?></span>
                            <span><i class="bi bi-eye"></i> <?php echo $card['views']; ?> <?php echo strtolower(t('dashboard_total_views')); ?></span>
                            <span class="status-badge <?php echo $card['status']; ?>">
                                <?php echo $card['status'] === 'active' ? t('dashboard_active') : t('dashboard_inactive'); ?>
                            </span>
                        </div>
                        
                        <div class="card-actions">
                            <a href="../card.php?slug=<?php echo $card['slug']; ?>" target="_blank" class="btn btn-sm btn-view">
                                <i class="bi bi-eye"></i> <?php echo t('dashboard_view'); ?>
                            </a>
                            <a href="stats.php?id=<?php echo $card['id']; ?>" class="btn btn-sm" style="background: #8b5cf6; color: white;">
                                <i class="bi bi-bar-chart"></i> <?php echo t('dashboard_stats'); ?>
                            </a>
                            <a href="qr-settings.php?id=<?php echo $card['id']; ?>" class="btn btn-sm" style="background: #10b981; color: white;">
                                <i class="bi bi-qr-code"></i> <?php echo t('dashboard_qr_settings'); ?>
                            </a>
                            <a href="edit-card.php?id=<?php echo $card['id']; ?>" class="btn btn-sm btn-edit">
                                <i class="bi bi-pencil-square"></i> <?php echo t('dashboard_edit'); ?>
                            </a>
                            <a href="delete-card.php?id=<?php echo $card['id']; ?>" onclick="return confirm('<?php echo t('common_confirm_delete'); ?>')" class="btn btn-sm btn-delete">
                                <i class="bi bi-trash"></i> <?php echo t('dashboard_delete'); ?>
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
    
    <script>
        // Bildirimler
        function toggleNotifications() {
            const menu = document.getElementById('notificationsMenu');
            menu.style.display = menu.style.display === 'none' ? 'block' : 'none';
        }
        
        function markAsRead(id) {
            fetch('api/mark-notification-read.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'id=' + id
            }).then(() => {
                document.querySelector(`.notification-item[data-id="${id}"]`).remove();
                updateNotificationBadge();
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
        
        function updateNotificationBadge() {
            const count = document.querySelectorAll('.notification-item').length;
            const badge = document.querySelector('.notification-badge');
            if (count === 0) {
                if (badge) badge.remove();
            } else {
                if (badge) badge.textContent = count;
            }
        }
        
        // Dışarı tıklanınca kapat
        document.addEventListener('click', function(e) {
            const menu = document.getElementById('notificationsMenu');
            const btn = document.querySelector('.notifications-dropdown button');
            if (menu && btn && !menu.contains(e.target) && !btn.contains(e.target)) {
                menu.style.display = 'none';
            }
        });
        
        function toggleLangDropdown(event) {
            event.stopPropagation();
            const dropdown = document.getElementById('langDropdown');
            dropdown.classList.toggle('show');
        }
        
        // Dışarı tıklandığında dropdown'ı kapat
        document.addEventListener('click', function(event) {
            const dropdown = document.getElementById('langDropdown');
            const btn = event.target.closest('.lang-btn');
            if (!btn && !dropdown.contains(event.target)) {
                dropdown.classList.remove('show');
            }
        });
        
    </script>
<?php require_once 'includes/footer.php'; ?>

