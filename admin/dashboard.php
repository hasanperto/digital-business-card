<?php
require_once '../config.php';
require_once '../includes/languages.php';

// Dil ayarla
$current_lang = getCurrentLanguage();

if (!isLoggedIn()) {
    redirect('login.php');
}

// Kartları al
$stmt = $pdo->query("SELECT * FROM cards ORDER BY created_at DESC");
$cards = $stmt->fetchAll();

// İstatistikler
$total_cards = count($cards);
$active_cards = $pdo->query("SELECT COUNT(*) FROM cards WHERE status = 'active'")->fetchColumn();
$total_links = $pdo->query("SELECT COUNT(*) FROM links")->fetchColumn();
$total_users = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$active_users = $pdo->query("SELECT COUNT(*) FROM users WHERE status = 'active'")->fetchColumn();
$total_views = $pdo->query("SELECT SUM(views) FROM cards")->fetchColumn() ?: 0;

// Plan istatistikleri
$plan_stats = $pdo->query("SELECT subscription_plan, COUNT(*) as count FROM users GROUP BY subscription_plan")->fetchAll();
$plan_stats_map = [];
foreach ($plan_stats as $stat) {
    $plan_stats_map[$stat['subscription_plan']] = $stat['count'];
}

// Son kayıtlar
$recent_users = $pdo->query("SELECT * FROM users ORDER BY created_at DESC LIMIT 5")->fetchAll();
$recent_cards = $pdo->query("SELECT c.*, u.username FROM cards c LEFT JOIN users u ON c.user_id = u.id ORDER BY c.created_at DESC LIMIT 5")->fetchAll();

$page_title = t('admin_dashboard');
require_once 'includes/header.php';
?>
<style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Arial, sans-serif;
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
        }
        
        .stat-card i {
            font-size: 2.5em;
            margin-bottom: 15px;
        }
        
        .stat-card.blue i { color: #667eea; }
        .stat-card.green i { color: #10b981; }
        .stat-card.orange i { color: #f59e0b; }
        
        .stat-number {
            font-size: 2.5em;
            font-weight: 700;
            color: #333;
        }
        
        .stat-label {
            color: #666;
            font-size: 1.1em;
        }
        
        .section-title {
            font-size: 1.8em;
            margin-bottom: 20px;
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
        }
        
        .card-actions {
            display: flex;
            gap: 10px;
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
        
        .menu-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
        }
        
        .menu-card {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            text-decoration: none;
            color: inherit;
            transition: all 0.3s;
            text-align: center;
        }
        
        .menu-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }
        
        .menu-card i {
            font-size: 3em;
            margin-bottom: 15px;
            color: #667eea;
        }
        
        .menu-card h3 {
            color: #333;
            margin-bottom: 10px;
        }
        
        .menu-card p {
            color: #666;
            font-size: 0.9em;
        }
        
        .recent-section {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
            gap: 20px;
            margin-top: 40px;
        }
        
        .recent-box {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .recent-box h3 {
            color: #333;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f0f0f0;
        }
        
        .recent-item {
            padding: 15px 0;
            border-bottom: 1px solid #f0f0f0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .recent-item:last-child {
            border-bottom: none;
        }
        
        .recent-item-info {
            flex: 1;
        }
        
        .recent-item-info strong {
            color: #333;
            display: block;
            margin-bottom: 5px;
        }
        
        .recent-item-info small {
            color: #666;
        }
        
        .stat-card.red {
            background: white;
        }
        
        .stat-card.red i {
            color: #ef4444;
        }
        
        .stat-card.purple {
            background: white;
        }
        
        .stat-card.purple i {
            color: #8b5cf6;
        }
        
        .container {
            max-width: 100%;
        }
    </style>
        
        <!-- Hızlı Menü -->
        <div class="menu-grid">
            <a href="users.php" class="menu-card">
                <i class="bi bi-people"></i>
                <h3><?php echo t('admin_users'); ?></h3>
                <p><?php echo t('admin_user_management'); ?></p>
            </a>
            
            <a href="subscription-plans.php" class="menu-card">
                <i class="bi bi-star"></i>
                <h3><?php echo t('admin_subscription_plans'); ?></h3>
                <p><?php echo t('admin_plan_management'); ?></p>
            </a>
            
            <a href="settings.php" class="menu-card">
                <i class="bi bi-gear"></i>
                <h3><?php echo t('admin_site_settings'); ?></h3>
                <p><?php echo t('admin_site_config'); ?></p>
            </a>
            
            <a href="cards.php" class="menu-card">
                <i class="bi bi-credit-card"></i>
                <h3><?php echo t('admin_all_cards'); ?></h3>
                <p><?php echo t('admin_card_management'); ?></p>
            </a>
        </div>
        
        <!-- İstatistikler -->
        <h2 class="section-title"><?php echo t('admin_general_stats'); ?></h2>
        <div class="stats-grid">
            <div class="stat-card blue">
                <i class="bi bi-credit-card"></i>
                <div class="stat-number"><?php echo $total_cards; ?></div>
                <div class="stat-label"><?php echo t('admin_total_cards'); ?></div>
            </div>
            
            <div class="stat-card green">
                <i class="bi bi-check-circle"></i>
                <div class="stat-number"><?php echo $active_cards; ?></div>
                <div class="stat-label"><?php echo t('admin_active_cards'); ?></div>
            </div>
            
            <div class="stat-card orange">
                <i class="bi bi-link-45deg"></i>
                <div class="stat-number"><?php echo $total_links; ?></div>
                <div class="stat-label"><?php echo t('admin_total_links'); ?></div>
            </div>
            
            <div class="stat-card red">
                <i class="bi bi-people"></i>
                <div class="stat-number"><?php echo $total_users; ?></div>
                <div class="stat-label"><?php echo t('admin_total_users'); ?></div>
            </div>
            
            <div class="stat-card purple">
                <i class="bi bi-eye"></i>
                <div class="stat-number"><?php echo number_format($total_views); ?></div>
                <div class="stat-label"><?php echo t('admin_total_views'); ?></div>
            </div>
        </div>
        
        <!-- Plan İstatistikleri -->
        <h2 class="section-title" style="margin-top: 40px;">Plan Dağılımı</h2>
        <div class="stats-grid">
            <div class="stat-card blue">
                <i class="bi bi-circle"></i>
                <div class="stat-number"><?php echo $plan_stats_map['normal'] ?? 0; ?></div>
                <div class="stat-label">Normal Plan</div>
            </div>
            
            <div class="stat-card orange">
                <i class="bi bi-star"></i>
                <div class="stat-number"><?php echo $plan_stats_map['silver'] ?? 0; ?></div>
                <div class="stat-label">Silver Plan</div>
            </div>
            
            <div class="stat-card purple">
                <i class="bi bi-star-fill"></i>
                <div class="stat-number"><?php echo $plan_stats_map['gold'] ?? 0; ?></div>
                <div class="stat-label">Gold Plan</div>
            </div>
        </div>
        
        <!-- Son Kayıtlar -->
        <div class="recent-section">
            <div class="recent-box">
                <h3><i class="bi bi-clock-history"></i> <?php echo t('admin_recent_users'); ?></h3>
                <?php if (empty($recent_users)): ?>
                    <p style="color: #666; text-align: center; padding: 20px;">Henüz kullanıcı yok</p>
                <?php else: ?>
                    <?php foreach ($recent_users as $user): ?>
                        <div class="recent-item">
                            <div class="recent-item-info">
                                <strong><?php echo htmlspecialchars($user['username']); ?></strong>
                                <small><?php echo htmlspecialchars($user['email']); ?> • <?php echo date('d.m.Y H:i', strtotime($user['created_at'])); ?></small>
                            </div>
                            <span class="status-badge <?php echo $user['status']; ?>">
                                <?php echo $user['status'] === 'active' ? t('dashboard_active') : t('dashboard_inactive'); ?>
                            </span>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            
            <div class="recent-box">
                <h3><i class="bi bi-clock-history"></i> <?php echo t('admin_recent_cards'); ?></h3>
                <?php if (empty($recent_cards)): ?>
                    <p style="color: #666; text-align: center; padding: 20px;">Henüz kart yok</p>
                <?php else: ?>
                    <?php foreach ($recent_cards as $card): ?>
                        <div class="recent-item">
                            <div class="recent-item-info">
                                <strong><?php echo htmlspecialchars($card['name']); ?></strong>
                                <small><?php echo htmlspecialchars($card['username'] ?? 'Bilinmeyen'); ?> • /<?php echo htmlspecialchars($card['slug']); ?></small>
                            </div>
                            <span class="status-badge <?php echo $card['status']; ?>">
                                <?php echo $card['status'] === 'active' ? t('dashboard_active') : t('dashboard_inactive'); ?>
                            </span>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
        
        <h2 class="section-title" style="margin-top: 40px;"><?php echo t('admin_all_cards'); ?></h2>
        
        <?php if (empty($cards)): ?>
            <p style="text-align: center; padding: 40px; color: #666;">
                Henüz kart bulunamadı.
            </p>
        <?php else: ?>
            <div class="cards-grid">
                <?php 
                // Kullanıcı bilgilerini al
                $stmt = $pdo->query("SELECT c.*, u.username, u.subscription_plan FROM cards c LEFT JOIN users u ON c.user_id = u.id ORDER BY c.created_at DESC LIMIT 20");
                $cards_with_users = $stmt->fetchAll();
                foreach ($cards_with_users as $card): 
                ?>
                    <div class="card-item">
                        <div class="card-header">
                            <img src="../uploads/<?php echo $card['photo'] ?: 'default.jpg'; ?>" alt="<?php echo htmlspecialchars($card['name']); ?>" class="card-photo" onerror="this.src='../uploads/default.jpg'">
                            <div class="card-info">
                                <h3><?php echo htmlspecialchars($card['name']); ?></h3>
                                <p><?php echo htmlspecialchars($card['title']); ?></p>
                            </div>
                        </div>
                        
                        <div class="card-meta">
                            <span><i class="bi bi-link-45deg"></i> /<?php echo htmlspecialchars($card['slug']); ?></span>
                            <span class="status-badge <?php echo $card['status']; ?>">
                                <?php echo $card['status'] === 'active' ? 'Aktif' : 'Pasif'; ?>
                            </span>
                        </div>
                        
                        <div style="margin: 10px 0; font-size: 0.85em; color: #666;">
                            <i class="bi bi-person"></i> <?php echo htmlspecialchars($card['username'] ?? 'Bilinmeyen'); ?>
                            <?php if ($card['subscription_plan']): ?>
                                <span style="margin-left: 10px; padding: 2px 8px; background: #f0f0f0; border-radius: 5px;">
                                    <?php echo ucfirst($card['subscription_plan']); ?>
                                </span>
                            <?php endif; ?>
                        </div>
                        
                        <div class="card-actions">
                            <a href="../<?php echo htmlspecialchars($card['slug']); ?>" target="_blank" class="btn btn-sm btn-view">
                                <i class="bi bi-eye"></i> Görüntüle
                            </a>
                            <a href="delete-card.php?id=<?php echo $card['id']; ?>" onclick="return confirm('Bu kartı silmek istediğinize emin misiniz?')" class="btn btn-sm btn-delete">
                                <i class="bi bi-trash"></i> Sil
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
<?php require_once 'includes/footer.php'; ?>
