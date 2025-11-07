<?php
require_once '../config.php';
require_once '../includes/languages.php';

// Dil ayarla
$current_lang = getCurrentLanguage();

if (!isLoggedIn()) {
    redirect('login.php');
}

$page_title = t('admin_all_cards');
$success = '';
$error = '';

// Toplu işlemler
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['bulk_action'])) {
    $action = clean($_POST['bulk_action']);
    $selected_cards = isset($_POST['selected_cards']) ? $_POST['selected_cards'] : [];
    
    if (empty($selected_cards)) {
        $error = 'Lütfen en az bir kart seçin!';
    } else {
        $placeholders = implode(',', array_fill(0, count($selected_cards), '?'));
        
        if ($action === 'delete') {
            $stmt = $pdo->prepare("DELETE FROM cards WHERE id IN ($placeholders)");
            $stmt->execute($selected_cards);
            $success = count($selected_cards) . ' kart başarıyla silindi!';
        } elseif ($action === 'activate') {
            $stmt = $pdo->prepare("UPDATE cards SET status = 'active' WHERE id IN ($placeholders)");
            $stmt->execute($selected_cards);
            $success = count($selected_cards) . ' kart aktif edildi!';
        } elseif ($action === 'deactivate') {
            $stmt = $pdo->prepare("UPDATE cards SET status = 'inactive' WHERE id IN ($placeholders)");
            $stmt->execute($selected_cards);
            $success = count($selected_cards) . ' kart pasif edildi!';
        }
    }
}

// Tekil işlemler
if (isset($_GET['toggle_status'])) {
    $card_id = intval($_GET['toggle_status']);
    $stmt = $pdo->prepare("UPDATE cards SET status = IF(status = 'active', 'inactive', 'active') WHERE id = ?");
    $stmt->execute([$card_id]);
    redirect('cards.php');
}

if (isset($_GET['delete'])) {
    $card_id = intval($_GET['delete']);
    $stmt = $pdo->prepare("DELETE FROM cards WHERE id = ?");
    $stmt->execute([$card_id]);
    $success = 'Kart başarıyla silindi!';
    redirect('cards.php?success=1');
}

// Filtreleme ve arama
$search = isset($_GET['search']) ? clean($_GET['search']) : '';
$status_filter = isset($_GET['status']) ? clean($_GET['status']) : '';
$user_filter = isset($_GET['user_id']) ? intval($_GET['user_id']) : 0;
$plan_filter = isset($_GET['plan']) ? clean($_GET['plan']) : '';
$sort_by = isset($_GET['sort']) ? clean($_GET['sort']) : 'created_at';
$sort_order = isset($_GET['order']) && $_GET['order'] === 'asc' ? 'ASC' : 'DESC';
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$per_page = 20;
$offset = ($page - 1) * $per_page;

// SQL sorgusu oluştur
$where_conditions = [];
$params = [];

if ($search) {
    $where_conditions[] = "(c.name LIKE ? OR c.slug LIKE ? OR c.title LIKE ?)";
    $search_param = "%{$search}%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
}

if ($status_filter) {
    $where_conditions[] = "c.status = ?";
    $params[] = $status_filter;
}

if ($user_filter > 0) {
    $where_conditions[] = "c.user_id = ?";
    $params[] = $user_filter;
}

if ($plan_filter) {
    $where_conditions[] = "u.subscription_plan = ?";
    $params[] = $plan_filter;
}

$where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

// Toplam kayıt sayısı
$count_sql = "SELECT COUNT(*) FROM cards c 
    LEFT JOIN users u ON c.user_id = u.id 
    {$where_clause}";
$count_stmt = $pdo->prepare($count_sql);
$count_stmt->execute($params);
$total_cards = $count_stmt->fetchColumn();
$total_pages = ceil($total_cards / $per_page);

// Kartları al
$sql = "SELECT c.*, u.username, u.email, u.subscription_plan, 
    (SELECT COUNT(*) FROM links WHERE card_id = c.id) as link_count
    FROM cards c 
    LEFT JOIN users u ON c.user_id = u.id 
    {$where_clause}
    ORDER BY c.{$sort_by} {$sort_order}
    LIMIT {$per_page} OFFSET {$offset}";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$cards = $stmt->fetchAll();

// Kullanıcı listesi (filtre için)
$users = $pdo->query("SELECT id, username, email FROM users ORDER BY username")->fetchAll();

// İstatistikler
$stats = [
    'total' => $pdo->query("SELECT COUNT(*) FROM cards")->fetchColumn(),
    'active' => $pdo->query("SELECT COUNT(*) FROM cards WHERE status = 'active'")->fetchColumn(),
    'inactive' => $pdo->query("SELECT COUNT(*) FROM cards WHERE status = 'inactive'")->fetchColumn(),
    'total_views' => $pdo->query("SELECT SUM(views) FROM cards")->fetchColumn() ?: 0,
];

require_once 'includes/header.php';
?>
<style>
        .stats-bar {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 30px;
        }
        
        .stat-box {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            text-align: center;
        }
        
        .stat-box i {
            font-size: 2em;
            margin-bottom: 10px;
            color: #667eea;
        }
        
        .stat-box .number {
            font-size: 2em;
            font-weight: 700;
            color: #333;
        }
        
        .stat-box .label {
            color: #666;
            font-size: 0.9em;
            margin-top: 5px;
        }
        
        .filters-card {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        
        .filters-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 15px;
        }
        
        .filter-group {
            display: flex;
            flex-direction: column;
        }
        
        .filter-group label {
            font-size: 0.85em;
            color: #666;
            margin-bottom: 5px;
            font-weight: 600;
        }
        
        .filter-group input,
        .filter-group select {
            padding: 10px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 0.95em;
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
            font-size: 0.95em;
        }
        
        .btn-primary {
            background: #667eea;
            color: white;
        }
        
        .btn-secondary {
            background: #f0f0f0;
            color: #333;
        }
        
        .btn-danger {
            background: #ef4444;
            color: white;
        }
        
        .btn-success {
            background: #10b981;
            color: white;
        }
        
        .btn-warning {
            background: #f59e0b;
            color: white;
        }
        
        .btn-sm {
            padding: 6px 12px;
            font-size: 0.85em;
        }
        
        .table-container {
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            overflow-x: auto;
        }
        
        .table-header {
            padding: 20px;
            background: #f8f9fa;
            border-bottom: 2px solid #e0e0e0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .bulk-actions {
            display: flex;
            gap: 10px;
            align-items: center;
        }
        
        .bulk-actions select {
            padding: 8px 12px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        th, td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #f0f0f0;
        }
        
        th {
            background: #f8f9fa;
            font-weight: 600;
            color: #333;
            position: sticky;
            top: 0;
            z-index: 10;
        }
        
        th.sortable {
            cursor: pointer;
            user-select: none;
        }
        
        th.sortable:hover {
            background: #e9ecef;
        }
        
        tr:hover {
            background: #f8f9fa;
        }
        
        .checkbox-cell {
            width: 40px;
            text-align: center;
        }
        
        .card-photo {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            object-fit: cover;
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
        
        .plan-badge {
            padding: 4px 8px;
            border-radius: 5px;
            font-size: 0.75em;
            font-weight: 600;
        }
        
        .plan-badge.normal {
            background: #e0e0e0;
            color: #333;
        }
        
        .plan-badge.silver {
            background: #c0c0c0;
            color: #fff;
        }
        
        .plan-badge.gold {
            background: #ffd700;
            color: #333;
        }
        
        .action-buttons {
            display: flex;
            gap: 5px;
        }
        
        .pagination {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 10px;
            margin-top: 20px;
            padding: 20px;
        }
        
        .pagination a,
        .pagination span {
            padding: 8px 12px;
            border: 1px solid #e0e0e0;
            border-radius: 5px;
            text-decoration: none;
            color: #333;
        }
        
        .pagination a:hover {
            background: #667eea;
            color: white;
            border-color: #667eea;
        }
        
        .pagination .active {
            background: #667eea;
            color: white;
            border-color: #667eea;
        }
        
        .alert {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .alert-success {
            background: #d1fae5;
            color: #065f46;
            border: 1px solid #10b981;
        }
        
        .alert-error {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #ef4444;
        }
        
        .sort-icon {
            margin-left: 5px;
            font-size: 0.8em;
            opacity: 0.5;
        }
    </style>
        
        <?php if ($success): ?>
            <div class="alert alert-success">
                <i class="bi bi-check-circle"></i> <?php echo $success; ?>
            </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-error">
                <i class="bi bi-exclamation-circle"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>
        
        <!-- İstatistikler -->
        <div class="stats-bar">
            <div class="stat-box">
                <i class="bi bi-credit-card"></i>
                <div class="number"><?php echo $stats['total']; ?></div>
                <div class="label">Toplam Kart</div>
            </div>
            <div class="stat-box">
                <i class="bi bi-check-circle"></i>
                <div class="number"><?php echo $stats['active']; ?></div>
                <div class="label">Aktif Kart</div>
            </div>
            <div class="stat-box">
                <i class="bi bi-x-circle"></i>
                <div class="number"><?php echo $stats['inactive']; ?></div>
                <div class="label">Pasif Kart</div>
            </div>
            <div class="stat-box">
                <i class="bi bi-eye"></i>
                <div class="number"><?php echo number_format($stats['total_views']); ?></div>
                <div class="label">Toplam Görüntülenme</div>
            </div>
        </div>
        
        <!-- Filtreler -->
        <div class="filters-card">
            <form method="GET" id="filterForm">
                <div class="filters-row">
                    <div class="filter-group">
                        <label><i class="bi bi-search"></i> Arama</label>
                        <input type="text" name="search" placeholder="İsim, slug veya başlık..." value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    
                    <div class="filter-group">
                        <label><i class="bi bi-funnel"></i> Durum</label>
                        <select name="status">
                            <option value="">Tümü</option>
                            <option value="active" <?php echo $status_filter === 'active' ? 'selected' : ''; ?>>Aktif</option>
                            <option value="inactive" <?php echo $status_filter === 'inactive' ? 'selected' : ''; ?>>Pasif</option>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label><i class="bi bi-person"></i> Kullanıcı</label>
                        <select name="user_id">
                            <option value="0">Tümü</option>
                            <?php foreach ($users as $user): ?>
                                <option value="<?php echo $user['id']; ?>" <?php echo $user_filter === $user['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($user['username']); ?> (<?php echo htmlspecialchars($user['email']); ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label><i class="bi bi-star"></i> Plan</label>
                        <select name="plan">
                            <option value="">Tümü</option>
                            <option value="normal" <?php echo $plan_filter === 'normal' ? 'selected' : ''; ?>>Normal</option>
                            <option value="silver" <?php echo $plan_filter === 'silver' ? 'selected' : ''; ?>>Silver</option>
                            <option value="gold" <?php echo $plan_filter === 'gold' ? 'selected' : ''; ?>>Gold</option>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label><i class="bi bi-sort-down"></i> Sıralama</label>
                        <select name="sort">
                            <option value="created_at" <?php echo $sort_by === 'created_at' ? 'selected' : ''; ?>>Oluşturulma Tarihi</option>
                            <option value="name" <?php echo $sort_by === 'name' ? 'selected' : ''; ?>>İsim</option>
                            <option value="views" <?php echo $sort_by === 'views' ? 'selected' : ''; ?>>Görüntülenme</option>
                            <option value="status" <?php echo $sort_by === 'status' ? 'selected' : ''; ?>>Durum</option>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label><i class="bi bi-arrow-up-down"></i> Sıra</label>
                        <select name="order">
                            <option value="desc" <?php echo $sort_order === 'DESC' ? 'selected' : ''; ?>>Azalan</option>
                            <option value="asc" <?php echo $sort_order === 'ASC' ? 'selected' : ''; ?>>Artan</option>
                        </select>
                    </div>
                </div>
                
                <div class="filter-actions">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-funnel"></i> Filtrele
                    </button>
                    <a href="cards.php" class="btn btn-secondary">
                        <i class="bi bi-x-circle"></i> Temizle
                    </a>
                </div>
            </form>
        </div>
        
        <!-- Kartlar Tablosu -->
        <div class="table-container">
            <div class="table-header">
                <div>
                    <strong><?php echo $total_cards; ?></strong> kart bulundu
                    <?php if ($search || $status_filter || $user_filter || $plan_filter): ?>
                        <span style="color: #666; font-size: 0.9em;">(filtrelenmiş)</span>
                    <?php endif; ?>
                </div>
                
                <form method="POST" id="bulkForm" style="display: inline;">
                    <div class="bulk-actions">
                        <select name="bulk_action" id="bulkAction" required>
                            <option value="">Toplu İşlem Seçin</option>
                            <option value="activate">Aktif Et</option>
                            <option value="deactivate">Pasif Et</option>
                            <option value="delete">Sil</option>
                        </select>
                        <button type="submit" class="btn btn-warning btn-sm" onclick="return confirmBulkAction()">
                            <i class="bi bi-check-circle"></i> Uygula
                        </button>
                    </div>
                </form>
            </div>
            
            <?php if (empty($cards)): ?>
                <div style="padding: 40px; text-align: center; color: #666;">
                    <i class="bi bi-inbox" style="font-size: 3em; margin-bottom: 15px; display: block; opacity: 0.5;"></i>
                    <p>Kart bulunamadı.</p>
                </div>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th class="checkbox-cell">
                                <input type="checkbox" id="selectAll" onchange="toggleSelectAll()">
                            </th>
                            <th>Fotoğraf</th>
                            <th class="sortable" onclick="sortTable('name')">
                                İsim <span class="sort-icon"><?php echo $sort_by === 'name' ? ($sort_order === 'ASC' ? '↑' : '↓') : ''; ?></span>
                            </th>
                            <th>Başlık</th>
                            <th>Slug</th>
                            <th>Kullanıcı</th>
                            <th>Plan</th>
                            <th class="sortable" onclick="sortTable('views')">
                                Görüntülenme <span class="sort-icon"><?php echo $sort_by === 'views' ? ($sort_order === 'ASC' ? '↑' : '↓') : ''; ?></span>
                            </th>
                            <th>Link</th>
                            <th class="sortable" onclick="sortTable('status')">
                                Durum <span class="sort-icon"><?php echo $sort_by === 'status' ? ($sort_order === 'ASC' ? '↑' : '↓') : ''; ?></span>
                            </th>
                            <th class="sortable" onclick="sortTable('created_at')">
                                Tarih <span class="sort-icon"><?php echo $sort_by === 'created_at' ? ($sort_order === 'ASC' ? '↑' : '↓') : ''; ?></span>
                            </th>
                            <th>İşlemler</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($cards as $card): ?>
                            <tr>
                                <td class="checkbox-cell">
                                    <input type="checkbox" name="selected_cards[]" value="<?php echo $card['id']; ?>" form="bulkForm">
                                </td>
                                <td>
                                    <img src="../uploads/<?php echo $card['photo'] ?: 'default.jpg'; ?>" 
                                         alt="<?php echo htmlspecialchars($card['name']); ?>" 
                                         class="card-photo"
                                         onerror="this.src='../uploads/default.jpg'">
                                </td>
                                <td><strong><?php echo htmlspecialchars($card['name']); ?></strong></td>
                                <td><?php echo htmlspecialchars($card['title']); ?></td>
                                <td>
                                    <a href="../<?php echo htmlspecialchars($card['slug']); ?>" target="_blank" style="color: #667eea;">
                                        /<?php echo htmlspecialchars($card['slug']); ?>
                                    </a>
                                </td>
                                <td>
                                    <?php if ($card['username']): ?>
                                        <div><?php echo htmlspecialchars($card['username']); ?></div>
                                        <small style="color: #666;"><?php echo htmlspecialchars($card['email']); ?></small>
                                    <?php else: ?>
                                        <span style="color: #999;">Bilinmeyen</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($card['subscription_plan']): ?>
                                        <span class="plan-badge <?php echo $card['subscription_plan']; ?>">
                                            <?php echo ucfirst($card['subscription_plan']); ?>
                                        </span>
                                    <?php else: ?>
                                        <span style="color: #999;">-</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo number_format($card['views'] ?: 0); ?></td>
                                <td><?php echo $card['link_count']; ?></td>
                                <td>
                                    <span class="status-badge <?php echo $card['status']; ?>">
                                        <?php echo $card['status'] === 'active' ? 'Aktif' : 'Pasif'; ?>
                                    </span>
                                </td>
                                <td><?php echo date('d.m.Y H:i', strtotime($card['created_at'])); ?></td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="../<?php echo htmlspecialchars($card['slug']); ?>" target="_blank" class="btn btn-primary btn-sm" title="Görüntüle">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                        <a href="?toggle_status=<?php echo $card['id']; ?>" class="btn btn-warning btn-sm" title="Durum Değiştir">
                                            <i class="bi bi-toggle-on"></i>
                                        </a>
                                        <a href="?delete=<?php echo $card['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Bu kartı silmek istediğinize emin misiniz?')" title="Sil">
                                            <i class="bi bi-trash"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                
                <!-- Sayfalama -->
                <?php if ($total_pages > 1): ?>
                    <div class="pagination">
                        <?php if ($page > 1): ?>
                            <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>">
                                <i class="bi bi-chevron-left"></i> Önceki
                            </a>
                        <?php endif; ?>
                        
                        <?php
                        $start_page = max(1, $page - 2);
                        $end_page = min($total_pages, $page + 2);
                        
                        for ($i = $start_page; $i <= $end_page; $i++):
                        ?>
                            <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>" 
                               class="<?php echo $i === $page ? 'active' : ''; ?>">
                                <?php echo $i; ?>
                            </a>
                        <?php endfor; ?>
                        
                        <?php if ($page < $total_pages): ?>
                            <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>">
                                Sonraki <i class="bi bi-chevron-right"></i>
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
        
        <script>
            function toggleSelectAll() {
                const selectAll = document.getElementById('selectAll');
                const checkboxes = document.querySelectorAll('input[name="selected_cards[]"]');
                checkboxes.forEach(cb => cb.checked = selectAll.checked);
            }
            
            function confirmBulkAction() {
                const action = document.getElementById('bulkAction').value;
                const selected = document.querySelectorAll('input[name="selected_cards[]"]:checked').length;
                
                if (!action) {
                    alert('Lütfen bir işlem seçin!');
                    return false;
                }
                
                if (selected === 0) {
                    alert('Lütfen en az bir kart seçin!');
                    return false;
                }
                
                let message = '';
                if (action === 'delete') {
                    message = `${selected} kartı silmek istediğinize emin misiniz?`;
                } else if (action === 'activate') {
                    message = `${selected} kartı aktif etmek istediğinize emin misiniz?`;
                } else if (action === 'deactivate') {
                    message = `${selected} kartı pasif etmek istediğinize emin misiniz?`;
                }
                
                return confirm(message);
            }
            
            function sortTable(column) {
                const url = new URL(window.location);
                const currentSort = url.searchParams.get('sort');
                const currentOrder = url.searchParams.get('order');
                
                url.searchParams.set('sort', column);
                
                if (currentSort === column && currentOrder === 'desc') {
                    url.searchParams.set('order', 'asc');
                } else {
                    url.searchParams.set('order', 'desc');
                }
                
                window.location.href = url.toString();
            }
        </script>
<?php require_once 'includes/footer.php'; ?>

