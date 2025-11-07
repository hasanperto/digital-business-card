<?php
require_once '../config.php';
require_once '../includes/languages.php';

// Dil ayarla
$current_lang = getCurrentLanguage();

if (!isUserLoggedIn()) {
    redirect('login.php');
}

$user_id = $_SESSION['user_id'];

// Filtreleme parametreleri
$filter_status = $_GET['status'] ?? '';
$filter_search = $_GET['search'] ?? '';
$filter_sort = $_GET['sort'] ?? 'created_at_desc';
$page = $_GET['page'] ?? 1;
$per_page = 12;
$offset = ($page - 1) * $per_page;

// Sorgu oluştur
$where = ["user_id = ?"];
$params = [$user_id];

if ($filter_status && $filter_status !== 'all') {
    $where[] = "status = ?";
    $params[] = $filter_status;
}

if ($filter_search) {
    $where[] = "(name LIKE ? OR title LIKE ? OR slug LIKE ?)";
    $search_term = "%{$filter_search}%";
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
}

$where_sql = implode(' AND ', $where);

// Sıralama
$sort_map = [
    'created_at_desc' => 'created_at DESC',
    'created_at_asc' => 'created_at ASC',
    'name_asc' => 'name ASC',
    'name_desc' => 'name DESC',
    'views_desc' => 'views DESC',
    'views_asc' => 'views ASC',
    'status_asc' => 'status ASC',
    'status_desc' => 'status DESC'
];
$order_by = $sort_map[$filter_sort] ?? 'created_at DESC';

// Toplam kayıt
$count_sql = "SELECT COUNT(*) FROM cards WHERE $where_sql";
$count_stmt = $pdo->prepare($count_sql);
$count_stmt->execute($params);
$total_records = $count_stmt->fetchColumn();
$total_pages = ceil($total_records / $per_page);

// Kartları getir
$sql = "
    SELECT c.*, 
           (SELECT COUNT(*) FROM links WHERE card_id = c.id) as link_count
    FROM cards c
    WHERE $where_sql
    ORDER BY $order_by
    LIMIT ? OFFSET ?
";
$params[] = $per_page;
$params[] = $offset;
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$cards = $stmt->fetchAll();

// İstatistikler
$total_cards = $pdo->prepare("SELECT COUNT(*) FROM cards WHERE user_id = ?");
$total_cards->execute([$user_id]);
$total_cards = $total_cards->fetchColumn();

$active_cards = $pdo->prepare("SELECT COUNT(*) FROM cards WHERE user_id = ? AND status = 'active'");
$active_cards->execute([$user_id]);
$active_cards = $active_cards->fetchColumn();

$total_views = $pdo->prepare("SELECT SUM(views) FROM cards WHERE user_id = ?");
$total_views->execute([$user_id]);
$total_views = $total_views->fetchColumn() ?: 0;
$page_title = t('cards_title');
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
            padding: 30px 20px;
        }
        
        /* Filtreler */
        .filters-card {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }
        
        .filters-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 15px;
        }
        
        .filter-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        
        .filter-group label {
            font-weight: 600;
            color: #333;
            font-size: 0.9em;
        }
        
        .filter-group input,
        .filter-group select {
            padding: 10px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 1em;
            transition: border-color 0.3s;
        }
        
        .filter-group input:focus,
        .filter-group select:focus {
            outline: none;
            border-color: #667eea;
        }
        
        .filter-actions {
            display: flex;
            gap: 10px;
            margin-top: 10px;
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
            background: #667eea;
            color: white;
        }
        
        .btn-primary:hover {
            background: #5568d3;
        }
        
        .btn-secondary {
            background: #6c757d;
            color: white;
        }
        
        .btn-secondary:hover {
            background: #5a6268;
        }
        
        /* İstatistikler */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            text-align: center;
        }
        
        .stat-card i {
            font-size: 2.5em;
            margin-bottom: 10px;
        }
        
        .stat-card.blue i { color: #667eea; }
        .stat-card.green i { color: #10b981; }
        .stat-card.orange i { color: #f59e0b; }
        .stat-card.purple i { color: #8b5cf6; }
        
        .stat-number {
            font-size: 2em;
            font-weight: 700;
            color: #333;
            margin-bottom: 5px;
        }
        
        .stat-label {
            color: #666;
            font-size: 0.9em;
        }
        
        /* Kartlar Grid */
        .cards-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .card-item {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            transition: transform 0.3s, box-shadow 0.3s;
        }
        
        .card-item:hover {
            transform: translateY(-5px);
            box-shadow: 0 4px 20px rgba(0,0,0,0.15);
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
            margin-bottom: 5px;
        }
        
        .card-info p {
            color: #666;
            font-size: 0.9em;
        }
        
        .card-meta {
            display: flex;
            gap: 15px;
            margin-bottom: 15px;
            font-size: 0.85em;
            color: #666;
            flex-wrap: wrap;
        }
        
        .card-meta span {
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        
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
        
        .card-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        
        .btn-sm {
            padding: 8px 15px;
            font-size: 0.85em;
        }
        
        .btn-view { background: #667eea; color: white; }
        .btn-edit { background: #10b981; color: white; }
        .btn-delete { background: #ef4444; color: white; }
        .btn-stats { background: #8b5cf6; color: white; }
        .btn-qr { background: #06b6d4; color: white; }
        
        /* Pagination */
        .pagination {
            display: flex;
            justify-content: center;
            gap: 10px;
            margin-top: 30px;
        }
        
        .pagination a,
        .pagination span {
            padding: 10px 15px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s;
        }
        
        .pagination a {
            background: white;
            color: #667eea;
            border: 2px solid #667eea;
        }
        
        .pagination a:hover {
            background: #667eea;
            color: white;
        }
        
        .pagination .current {
            background: #667eea;
            color: white;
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
        
        /* Responsive */
        @media (max-width: 768px) {
            .filters-grid {
                grid-template-columns: 1fr;
            }
            
            .cards-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
    <div class="container">
        <!-- İstatistikler -->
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
                <i class="bi bi-eye"></i>
                <div class="stat-number"><?php echo $total_views; ?></div>
                <div class="stat-label"><?php echo t('dashboard_total_views'); ?></div>
            </div>
            
            <div class="stat-card purple">
                <i class="bi bi-funnel"></i>
                <div class="stat-number"><?php echo count($cards); ?></div>
                <div class="stat-label"><?php echo t('cards_filtered'); ?></div>
            </div>
        </div>
        
        <!-- Filtreler -->
        <div class="filters-card">
            <form method="GET" id="filterForm">
                <div class="filters-grid">
                    <div class="filter-group">
                        <label><?php echo t('cards_filter_status'); ?></label>
                        <select name="status" onchange="document.getElementById('filterForm').submit();">
                            <option value="all" <?php echo $filter_status === 'all' || !$filter_status ? 'selected' : ''; ?>><?php echo t('cards_all'); ?></option>
                            <option value="active" <?php echo $filter_status === 'active' ? 'selected' : ''; ?>><?php echo t('dashboard_active'); ?></option>
                            <option value="inactive" <?php echo $filter_status === 'inactive' ? 'selected' : ''; ?>><?php echo t('dashboard_inactive'); ?></option>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label><?php echo t('cards_filter_sort'); ?></label>
                        <select name="sort" onchange="document.getElementById('filterForm').submit();">
                            <option value="created_at_desc" <?php echo $filter_sort === 'created_at_desc' ? 'selected' : ''; ?>><?php echo t('cards_sort_newest'); ?></option>
                            <option value="created_at_asc" <?php echo $filter_sort === 'created_at_asc' ? 'selected' : ''; ?>><?php echo t('cards_sort_oldest'); ?></option>
                            <option value="name_asc" <?php echo $filter_sort === 'name_asc' ? 'selected' : ''; ?>><?php echo t('cards_sort_name_asc'); ?></option>
                            <option value="name_desc" <?php echo $filter_sort === 'name_desc' ? 'selected' : ''; ?>><?php echo t('cards_sort_name_desc'); ?></option>
                            <option value="views_desc" <?php echo $filter_sort === 'views_desc' ? 'selected' : ''; ?>><?php echo t('cards_sort_views_desc'); ?></option>
                            <option value="views_asc" <?php echo $filter_sort === 'views_asc' ? 'selected' : ''; ?>><?php echo t('cards_sort_views_asc'); ?></option>
                        </select>
                    </div>
                    
                    <div class="filter-group" style="grid-column: span 2;">
                        <label><?php echo t('cards_filter_search'); ?></label>
                        <input type="text" name="search" value="<?php echo htmlspecialchars($filter_search); ?>" placeholder="<?php echo t('cards_search_placeholder'); ?>">
                    </div>
                </div>
                
                <div class="filter-actions">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-search"></i> <?php echo t('cards_apply_filters'); ?>
                    </button>
                    <a href="cards.php" class="btn btn-secondary">
                        <i class="bi bi-x-circle"></i> <?php echo t('cards_reset_filters'); ?>
                    </a>
                </div>
            </form>
        </div>
        
        <!-- Kartlar -->
        <?php if (empty($cards)): ?>
            <div class="empty-state">
                <i class="bi bi-inbox"></i>
                <h3><?php echo t('cards_no_cards'); ?></h3>
                <p><?php echo t('cards_no_cards_desc'); ?></p>
                <?php if ($can_create): ?>
                    <a href="add-card.php" class="btn btn-primary">
                        <i class="bi bi-plus-circle"></i> <?php echo t('dashboard_new_card'); ?>
                    </a>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="cards-grid">
                <?php foreach ($cards as $card): ?>
                    <div class="card-item">
                        <div class="card-header">
                            <img src="../uploads/<?php echo $card['photo'] ?: 'default.jpg'; ?>" alt="<?php echo htmlspecialchars($card['name']); ?>" class="card-photo">
                            <div class="card-info">
                                <h3><?php echo htmlspecialchars($card['name']); ?></h3>
                                <p><?php echo htmlspecialchars($card['title']); ?></p>
                            </div>
                        </div>
                        
                        <div class="card-meta">
                            <span><i class="bi bi-link-45deg"></i> /<?php echo htmlspecialchars($card['slug']); ?></span>
                            <span><i class="bi bi-eye"></i> <?php echo $card['views']; ?> <?php echo strtolower(t('dashboard_total_views')); ?></span>
                            <span><i class="bi bi-link"></i> <?php echo $card['link_count']; ?> <?php echo t('cards_links'); ?></span>
                            <span class="status-badge <?php echo $card['status']; ?>">
                                <?php echo $card['status'] === 'active' ? t('dashboard_active') : t('dashboard_inactive'); ?>
                            </span>
                        </div>
                        
                        <div class="card-actions">
                            <a href="../card.php?slug=<?php echo htmlspecialchars($card['slug']); ?>" target="_blank" class="btn btn-sm btn-view">
                                <i class="bi bi-eye"></i> <?php echo t('dashboard_view'); ?>
                            </a>
                            <a href="stats.php?id=<?php echo $card['id']; ?>" class="btn btn-sm btn-stats">
                                <i class="bi bi-bar-chart"></i> <?php echo t('dashboard_stats'); ?>
                            </a>
                            <a href="qr-settings.php?id=<?php echo $card['id']; ?>" class="btn btn-sm btn-qr">
                                <i class="bi bi-qr-code"></i> QR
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
            
            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
                <div class="pagination">
                    <?php
                    $query_params = $_GET;
                    for ($i = 1; $i <= $total_pages; $i++):
                        $query_params['page'] = $i;
                        $is_current = $page == $i;
                    ?>
                        <?php if ($is_current): ?>
                            <span class="current"><?php echo $i; ?></span>
                        <?php else: ?>
                            <a href="?<?php echo http_build_query($query_params); ?>"><?php echo $i; ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
    </div> <!-- Main Content End -->
    
    <script>
    </script>
<?php require_once 'includes/footer.php'; ?>

