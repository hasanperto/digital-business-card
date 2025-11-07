<?php
require_once '../config.php';
require_once '../includes/languages.php';

// Dil ayarla
$current_lang = getCurrentLanguage();

if (!isUserLoggedIn()) {
    redirect('login.php');
}

$card_id = $_GET['id'] ?? 0;
$user_id = $_SESSION['user_id'];
$page_title = t('stats_title');

// Kartın sahibini kontrol et
if (!isCardOwner($card_id, $user_id)) {
    redirect('dashboard.php');
}

// Kartı getir
$stmt = $pdo->prepare("SELECT * FROM cards WHERE id = ?");
$stmt->execute([$card_id]);
$card = $stmt->fetch();

if (!$card) {
    redirect('dashboard.php');
}

// Toplam görüntülenme
$total_views = $card['views'];

// Son 7 günlük görüntülenmeler
$stmt = $pdo->prepare("
    SELECT DATE(viewed_at) as date, COUNT(*) as count 
    FROM card_views 
    WHERE card_id = ? AND viewed_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    GROUP BY DATE(viewed_at)
    ORDER BY date DESC
");
$stmt->execute([$card_id]);
$daily_views = $stmt->fetchAll();

// Bu ayki görüntülenmeler
$stmt = $pdo->prepare("
    SELECT COUNT(*) FROM card_views 
    WHERE card_id = ? AND MONTH(viewed_at) = MONTH(NOW()) AND YEAR(viewed_at) = YEAR(NOW())
");
$stmt->execute([$card_id]);
$monthly_views_count = $stmt->fetchColumn();

// Bugünkü görüntülenmeler
$stmt = $pdo->prepare("
    SELECT COUNT(*) FROM card_views 
    WHERE card_id = ? AND DATE(viewed_at) = CURDATE()
");
$stmt->execute([$card_id]);
$today_views = $stmt->fetchColumn();

// Link sayısı
$stmt = $pdo->prepare("SELECT COUNT(*) FROM links WHERE card_id = ?");
$stmt->execute([$card_id]);
$total_links = $stmt->fetchColumn();

// Filtre parametreleri
$filter_link = $_GET['filter_link'] ?? 'all';
$filter_device = $_GET['filter_device'] ?? 'all';
$filter_browser = $_GET['filter_browser'] ?? 'all';
$filter_os = $_GET['filter_os'] ?? 'all';
$filter_date_range = $_GET['filter_date_range'] ?? '7days';
$filter_date_from = $_GET['filter_date_from'] ?? '';
$filter_date_to = $_GET['filter_date_to'] ?? '';

// Tarih aralığı belirleme
$date_condition = "";
$date_params = [];
switch ($filter_date_range) {
    case 'today':
        $date_condition = "AND DATE(lc.clicked_at) = CURDATE()";
        break;
    case '7days':
        $date_condition = "AND lc.clicked_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
        break;
    case '30days':
        $date_condition = "AND lc.clicked_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
        break;
    case '90days':
        $date_condition = "AND lc.clicked_at >= DATE_SUB(NOW(), INTERVAL 90 DAY)";
        break;
    case 'custom':
        if (!empty($filter_date_from) && !empty($filter_date_to)) {
            $date_condition = "AND DATE(lc.clicked_at) BETWEEN ? AND ?";
            $date_params = [$filter_date_from, $filter_date_to];
        }
        break;
}

// Link tıklama istatistikleri (filtrelenmiş)
$link_clicks_data = [];
$link_clicks_detailed = [];
try {
    // WHERE koşulları
    $where_conditions = ["l.card_id = ?"];
    $query_params = [$card_id];
    
    // Link filtresi
    if ($filter_link !== 'all') {
        $where_conditions[] = "l.id = ?";
        $query_params[] = $filter_link;
    }
    
    // Cihaz filtresi
    if ($filter_device !== 'all') {
        $where_conditions[] = "lc.device_type = ?";
        $query_params[] = $filter_device;
    }
    
    // Tarayıcı filtresi
    if ($filter_browser !== 'all') {
        $where_conditions[] = "lc.browser = ?";
        $query_params[] = $filter_browser;
    }
    
    // OS filtresi
    if ($filter_os !== 'all') {
        $where_conditions[] = "lc.os = ?";
        $query_params[] = $filter_os;
    }
    
    $where_clause = implode(' AND ', $where_conditions);
    
    // Toplu istatistikler (grafik için)
    $stmt = $pdo->prepare("
        SELECT l.id, l.title, COUNT(lc.id) as clicks
        FROM links l
        LEFT JOIN link_clicks lc ON l.id = lc.link_id " . $date_condition . "
        WHERE {$where_clause}
        GROUP BY l.id
        ORDER BY clicks DESC
        LIMIT 10
    ");
    $stmt->execute(array_merge($date_params, $query_params));
    $link_clicks_data = $stmt->fetchAll();
    
    // Detaylı tıklama listesi
    $stmt = $pdo->prepare("
        SELECT lc.*, l.title as link_title, l.url as link_url
        FROM link_clicks lc
        LEFT JOIN links l ON lc.link_id = l.id
        WHERE {$where_clause} " . $date_condition . "
        ORDER BY lc.clicked_at DESC
        LIMIT 100
    ");
    $stmt->execute(array_merge($query_params, $date_params));
    $link_clicks_detailed = $stmt->fetchAll();
    
    // Filtre seçenekleri için veriler
    // Tüm linkler
    $stmt = $pdo->prepare("SELECT id, title FROM links WHERE card_id = ? ORDER BY title");
    $stmt->execute([$card_id]);
    $all_links = $stmt->fetchAll();
    
    // Cihaz tipleri
    $stmt = $pdo->prepare("
        SELECT DISTINCT device_type, COUNT(*) as count
        FROM link_clicks lc
        LEFT JOIN links l ON lc.link_id = l.id
        WHERE l.card_id = ? AND device_type IS NOT NULL
        GROUP BY device_type
        ORDER BY count DESC
    ");
    $stmt->execute([$card_id]);
    $device_types = $stmt->fetchAll();
    
    // Tarayıcılar
    $stmt = $pdo->prepare("
        SELECT DISTINCT browser, COUNT(*) as count
        FROM link_clicks lc
        LEFT JOIN links l ON lc.link_id = l.id
        WHERE l.card_id = ? AND browser IS NOT NULL
        GROUP BY browser
        ORDER BY count DESC
    ");
    $stmt->execute([$card_id]);
    $browsers = $stmt->fetchAll();
    
    // İşletim sistemleri
    $stmt = $pdo->prepare("
        SELECT DISTINCT os, COUNT(*) as count
        FROM link_clicks lc
        LEFT JOIN links l ON lc.link_id = l.id
        WHERE l.card_id = ? AND os IS NOT NULL
        GROUP BY os
        ORDER BY count DESC
    ");
    $stmt->execute([$card_id]);
    $operating_systems = $stmt->fetchAll();
    
} catch(PDOException $e) {
    // Tablo yoksa boş array
    $link_clicks_data = [];
    $link_clicks_detailed = [];
    $all_links = [];
    $device_types = [];
    $browsers = [];
    $operating_systems = [];
}

// Son 30 günlük görüntülenmeler (grafik için)
$stmt = $pdo->prepare("
    SELECT DATE(viewed_at) as date, COUNT(*) as count 
    FROM card_views 
    WHERE card_id = ? AND viewed_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
    GROUP BY DATE(viewed_at)
    ORDER BY date ASC
");
$stmt->execute([$card_id]);
$monthly_views_data = $stmt->fetchAll();

// Aylık görüntülenmeler (son 12 ay)
$stmt = $pdo->prepare("
    SELECT DATE_FORMAT(viewed_at, '%Y-%m') as month, COUNT(*) as count 
    FROM card_views 
    WHERE card_id = ? AND viewed_at >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
    GROUP BY DATE_FORMAT(viewed_at, '%Y-%m')
    ORDER BY month ASC
");
$stmt->execute([$card_id]);
$yearly_views = $stmt->fetchAll();
require_once 'includes/header.php';
?>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <style>
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 40px 20px;
        }
        
        .card-header {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            padding: 25px;
            border-radius: 15px;
            margin-bottom: 30px;
            display: flex;
            align-items: center;
            gap: 20px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        
        .card-photo {
            width: 70px;
            height: 70px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid rgba(255,255,255,0.3);
        }
        
        .card-header-info h2 {
            color: white;
            font-size: 1.5em;
            margin-bottom: 5px;
        }
        
        .card-header-info p {
            color: rgba(255,255,255,0.9);
            font-size: 1em;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            text-align: center;
            transition: transform 0.2s, box-shadow 0.2s;
        }
        
        .stat-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.12);
        }
        
        .stat-card i {
            font-size: 2em;
            margin-bottom: 10px;
            display: block;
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
        
        .chart-section {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            margin-bottom: 25px;
        }
        
        .chart-title {
            font-size: 1.2em;
            color: #333;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 600;
        }
        
        .chart-title i {
            color: #667eea;
        }
        
        .filters-form {
            margin-top: 20px;
        }
        
        .filters-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            align-items: end;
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
        
        .filter-group select,
        .filter-group input {
            padding: 10px;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-size: 1em;
            font-family: inherit;
        }
        
        .filter-group select:focus,
        .filter-group input:focus {
            outline: none;
            border-color: #667eea;
        }
        
        .filter-group.custom-date-range {
            grid-column: span 2;
            flex-direction: row;
            gap: 15px;
        }
        
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            font-size: 0.95em;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.2);
        }
        
        .btn-secondary {
            background: #6c757d;
            color: white;
        }
        
        .btn-secondary:hover {
            background: #5a6268;
        }
        
        .table-responsive {
            overflow-x: auto;
        }
        
        .clicks-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }
        
        .clicks-table thead {
            background: #f8f9fa;
        }
        
        .clicks-table th {
            padding: 12px;
            text-align: left;
            font-weight: 600;
            color: #333;
            border-bottom: 2px solid #e2e8f0;
            font-size: 0.9em;
        }
        
        .clicks-table td {
            padding: 12px;
            border-bottom: 1px solid #f0f0f0;
            font-size: 0.9em;
        }
        
        .clicks-table tr:hover {
            background: #f9fafb;
        }
        
        .badge {
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 0.85em;
            font-weight: 600;
            display: inline-block;
        }
        
        .badge-desktop {
            background: #dbeafe;
            color: #1e40af;
        }
        
        .badge-mobile {
            background: #d1fae5;
            color: #065f46;
        }
        
        .badge-tablet {
            background: #fef3c7;
            color: #92400e;
        }
        
        .badge-unknown {
            background: #e5e7eb;
            color: #374151;
        }
        
        @media (max-width: 768px) {
            .filters-grid {
                grid-template-columns: 1fr;
            }
            
            .filter-group.custom-date-range {
                grid-column: span 1;
                flex-direction: column;
            }
            
            .clicks-table {
                font-size: 0.85em;
            }
            
            .clicks-table th,
            .clicks-table td {
                padding: 8px;
            }
        }
        
        .chart-wrapper {
            padding: 15px;
            background: #f9fafb;
            border-radius: 8px;
        }
        
        @media (max-width: 768px) {
            .card-header {
                flex-direction: column;
                text-align: center;
            }
            
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }
    </style>
    <div class="container">
        <div class="card-header">
            <img src="../uploads/<?php echo $card['photo'] ?: 'default.jpg'; ?>" alt="<?php echo htmlspecialchars($card['name']); ?>" class="card-photo">
            <div class="card-header-info">
                <h2><?php echo htmlspecialchars($card['name']); ?></h2>
                <p><?php echo htmlspecialchars($card['title']); ?></p>
            </div>
        </div>
        
        <div class="stats-grid">
            <div class="stat-card blue">
                <i class="bi bi-eye"></i>
                <div class="stat-number"><?php echo number_format($total_views); ?></div>
                <div class="stat-label"><?php echo t('stats_total_views'); ?></div>
            </div>
            
            <div class="stat-card green">
                <i class="bi bi-calendar-day"></i>
                <div class="stat-number"><?php echo number_format($today_views); ?></div>
                <div class="stat-label"><?php echo t('stats_today'); ?></div>
            </div>
            
            <div class="stat-card orange">
                <i class="bi bi-calendar-month"></i>
                <div class="stat-number"><?php echo number_format($monthly_views_count); ?></div>
                <div class="stat-label"><?php echo t('stats_month'); ?></div>
            </div>
            
            <div class="stat-card purple">
                <i class="bi bi-link-45deg"></i>
                <div class="stat-number"><?php echo number_format($total_links); ?></div>
                <div class="stat-label"><?php echo t('stats_total_links'); ?></div>
            </div>
        </div>
        
        <div class="chart-section">
            <h3 class="chart-title">
                <i class="bi bi-graph-up"></i>
                <?php echo t('stats_last_30_days'); ?>
            </h3>
            <div class="chart-wrapper">
                <canvas id="viewsChart"></canvas>
            </div>
        </div>
        
        <div class="chart-section">
            <h3 class="chart-title">
                <i class="bi bi-calendar3"></i>
                <?php echo t('stats_last_12_months'); ?>
            </h3>
            <div class="chart-wrapper">
                <canvas id="monthlyChart"></canvas>
            </div>
        </div>
        
        <!-- Link Tıklama Filtreleri -->
        <div class="chart-section">
            <h3 class="chart-title">
                <i class="bi bi-funnel"></i>
                <?php echo t('stats_link_clicks_filters'); ?>
            </h3>
            <form method="GET" class="filters-form">
                <input type="hidden" name="id" value="<?php echo $card_id; ?>">
                <div class="filters-grid">
                    <div class="filter-group">
                        <label><?php echo t('stats_filter_link'); ?></label>
                        <select name="filter_link">
                            <option value="all" <?php echo $filter_link === 'all' ? 'selected' : ''; ?>><?php echo t('stats_filter_all_links'); ?></option>
                            <?php foreach ($all_links as $link): ?>
                                <option value="<?php echo $link['id']; ?>" <?php echo $filter_link == $link['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($link['title']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label><?php echo t('stats_filter_device'); ?></label>
                        <select name="filter_device">
                            <option value="all" <?php echo $filter_device === 'all' ? 'selected' : ''; ?>><?php echo t('stats_filter_all_devices'); ?></option>
                            <option value="desktop" <?php echo $filter_device === 'desktop' ? 'selected' : ''; ?>><?php echo t('stats_device_desktop'); ?></option>
                            <option value="mobile" <?php echo $filter_device === 'mobile' ? 'selected' : ''; ?>><?php echo t('stats_device_mobile'); ?></option>
                            <option value="tablet" <?php echo $filter_device === 'tablet' ? 'selected' : ''; ?>><?php echo t('stats_device_tablet'); ?></option>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label><?php echo t('stats_filter_browser'); ?></label>
                        <select name="filter_browser">
                            <option value="all" <?php echo $filter_browser === 'all' ? 'selected' : ''; ?>><?php echo t('stats_filter_all_browsers'); ?></option>
                            <?php foreach ($browsers as $browser): ?>
                                <option value="<?php echo htmlspecialchars($browser['browser']); ?>" <?php echo $filter_browser === $browser['browser'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($browser['browser']); ?> (<?php echo $browser['count']; ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label><?php echo t('stats_filter_os'); ?></label>
                        <select name="filter_os">
                            <option value="all" <?php echo $filter_os === 'all' ? 'selected' : ''; ?>><?php echo t('stats_filter_all_os'); ?></option>
                            <?php foreach ($operating_systems as $os): ?>
                                <option value="<?php echo htmlspecialchars($os['os']); ?>" <?php echo $filter_os === $os['os'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($os['os']); ?> (<?php echo $os['count']; ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label><?php echo t('stats_filter_date_range'); ?></label>
                        <select name="filter_date_range" id="dateRangeSelect">
                            <option value="today" <?php echo $filter_date_range === 'today' ? 'selected' : ''; ?>><?php echo t('stats_date_today'); ?></option>
                            <option value="7days" <?php echo $filter_date_range === '7days' ? 'selected' : ''; ?>><?php echo t('stats_date_7days'); ?></option>
                            <option value="30days" <?php echo $filter_date_range === '30days' ? 'selected' : ''; ?>><?php echo t('stats_date_30days'); ?></option>
                            <option value="90days" <?php echo $filter_date_range === '90days' ? 'selected' : ''; ?>><?php echo t('stats_date_90days'); ?></option>
                            <option value="custom" <?php echo $filter_date_range === 'custom' ? 'selected' : ''; ?>><?php echo t('stats_date_custom'); ?></option>
                        </select>
                    </div>
                    
                    <div class="filter-group custom-date-range" id="customDateRange" style="display: <?php echo $filter_date_range === 'custom' ? 'flex' : 'none'; ?>;">
                        <div style="flex: 1;">
                            <label><?php echo t('stats_date_from'); ?></label>
                            <input type="date" name="filter_date_from" value="<?php echo htmlspecialchars($filter_date_from); ?>">
                        </div>
                        <div style="flex: 1;">
                            <label><?php echo t('stats_date_to'); ?></label>
                            <input type="date" name="filter_date_to" value="<?php echo htmlspecialchars($filter_date_to); ?>">
                        </div>
                    </div>
                    
                    <div class="filter-group" style="align-items: flex-end;">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-funnel"></i> <?php echo t('common_filter'); ?>
                        </button>
                        <a href="stats.php?id=<?php echo $card_id; ?>" class="btn btn-secondary">
                            <i class="bi bi-arrow-counterclockwise"></i> <?php echo t('common_reset'); ?>
                        </a>
                    </div>
                </div>
            </form>
        </div>
        
        <?php if (!empty($link_clicks_data)): ?>
        <div class="chart-section">
            <h3 class="chart-title">
                <i class="bi bi-link-45deg"></i>
                <?php echo t('stats_link_clicks'); ?>
            </h3>
            <div class="chart-wrapper">
                <canvas id="linkClicksChart"></canvas>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Detaylı Tıklama Listesi -->
        <?php if (!empty($link_clicks_detailed)): ?>
        <div class="chart-section">
            <h3 class="chart-title">
                <i class="bi bi-list-ul"></i>
                <?php echo t('stats_link_clicks_detailed'); ?> (<?php echo count($link_clicks_detailed); ?>)
            </h3>
            <div class="table-responsive">
                <table class="clicks-table">
                    <thead>
                        <tr>
                            <th><?php echo t('stats_table_link'); ?></th>
                            <th><?php echo t('stats_table_device'); ?></th>
                            <th><?php echo t('stats_table_browser'); ?></th>
                            <th><?php echo t('stats_table_os'); ?></th>
                            <th><?php echo t('stats_table_country'); ?></th>
                            <th><?php echo t('stats_table_time'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($link_clicks_detailed as $click): ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($click['link_title'] ?? 'N/A'); ?></strong>
                                </td>
                                <td>
                                    <span class="badge badge-<?php echo $click['device_type'] ?? 'unknown'; ?>">
                                        <?php 
                                        $device = $click['device_type'] ?? 'Unknown';
                                        echo t('stats_device_' . $device) ?: ucfirst($device);
                                        ?>
                                    </span>
                                </td>
                                <td><?php echo htmlspecialchars($click['browser'] ?? 'Unknown'); ?></td>
                                <td><?php echo htmlspecialchars($click['os'] ?? 'Unknown'); ?></td>
                                <td><?php echo htmlspecialchars($click['country'] ?? 'Unknown'); ?></td>
                                <td><?php echo date('d.m.Y H:i', strtotime($click['clicked_at'])); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>
    </div>
    
    <script>
        // 30 Günlük Görüntülenme Grafiği
        <?php 
        $labels_30 = [];
        $data_30 = [];
        foreach ($monthly_views_data as $view) {
            $date = new DateTime($view['date']);
            $labels_30[] = $date->format('d.m');
            $data_30[] = $view['count'];
        }
        ?>
        const viewsCtx = document.getElementById('viewsChart');
        if (viewsCtx) {
            new Chart(viewsCtx, {
                type: 'line',
                data: {
                    labels: <?php echo json_encode($labels_30); ?>,
                    datasets: [{
                        label: '<?php echo t('stats_views'); ?>',
                        data: <?php echo json_encode($data_30); ?>,
                        borderColor: '#667eea',
                        backgroundColor: 'rgba(102, 126, 234, 0.1)',
                        tension: 0.4,
                        fill: true
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    aspectRatio: 2,
                    plugins: {
                        legend: {
                            display: false
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                precision: 0
                            }
                        }
                    }
                }
            });
        }
        
        // Aylık Görüntülenme Grafiği
        <?php 
        $labels_monthly = [];
        $data_monthly = [];
        foreach ($yearly_views as $view) {
            $labels_monthly[] = $view['month'];
            $data_monthly[] = $view['count'];
        }
        ?>
        const monthlyCtx = document.getElementById('monthlyChart');
        if (monthlyCtx) {
            new Chart(monthlyCtx, {
                type: 'bar',
                data: {
                    labels: <?php echo json_encode($labels_monthly); ?>,
                    datasets: [{
                        label: '<?php echo t('stats_views'); ?>',
                        data: <?php echo json_encode($data_monthly); ?>,
                        backgroundColor: 'rgba(102, 126, 234, 0.8)',
                        borderColor: '#667eea',
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    aspectRatio: 2,
                    plugins: {
                        legend: {
                            display: false
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                precision: 0
                            }
                        }
                    }
                }
            });
        }
        
        // Link Tıklama Grafiği
        <?php if (!empty($link_clicks_data)): ?>
        <?php 
        $link_labels = [];
        $link_data = [];
        foreach ($link_clicks_data as $link) {
            $link_labels[] = htmlspecialchars($link['title'], ENT_QUOTES);
            $link_data[] = intval($link['clicks']);
        }
        ?>
        const linkClicksCtx = document.getElementById('linkClicksChart');
        if (linkClicksCtx) {
            new Chart(linkClicksCtx, {
                type: 'doughnut',
                data: {
                    labels: <?php echo json_encode($link_labels); ?>,
                    datasets: [{
                        data: <?php echo json_encode($link_data); ?>,
                        backgroundColor: [
                            '#667eea',
                            '#764ba2',
                            '#f093fb',
                            '#4facfe',
                            '#00f2fe',
                            '#43e97b',
                            '#fa709a',
                            '#fee140',
                            '#30cfd0',
                            '#330867'
                        ]
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    aspectRatio: 1.5,
                    plugins: {
                        legend: {
                            position: 'right'
                        }
                    }
                }
            });
        }
        <?php endif; ?>
        
        // Tarih aralığı seçimi değiştiğinde
        document.getElementById('dateRangeSelect').addEventListener('change', function() {
            const customRange = document.getElementById('customDateRange');
            if (this.value === 'custom') {
                customRange.style.display = 'flex';
            } else {
                customRange.style.display = 'none';
            }
        });
    </script>
<?php require_once 'includes/footer.php'; ?>

