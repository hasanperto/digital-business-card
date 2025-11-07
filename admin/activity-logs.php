<?php
require_once '../config.php';
require_once '../includes/languages.php';

$current_lang = getCurrentLanguage();

if (!isAdminLoggedIn()) {
    redirect('login.php');
}

// Filtreleme
$filter_type = $_GET['type'] ?? '';
$filter_user = $_GET['user_id'] ?? '';
$filter_date_from = $_GET['date_from'] ?? '';
$filter_date_to = $_GET['date_to'] ?? '';
$page = $_GET['page'] ?? 1;
$per_page = 50;
$offset = ($page - 1) * $per_page;

// Sorgu oluştur
$where = [];
$params = [];

if ($filter_type) {
    $where[] = "al.action_type = ?";
    $params[] = $filter_type;
}

if ($filter_user) {
    $where[] = "al.user_id = ?";
    $params[] = $filter_user;
}

if ($filter_date_from) {
    $where[] = "DATE(al.created_at) >= ?";
    $params[] = $filter_date_from;
}

if ($filter_date_to) {
    $where[] = "DATE(al.created_at) <= ?";
    $params[] = $filter_date_to;
}

$where_sql = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

// Toplam kayıt
$count_sql = "SELECT COUNT(*) FROM activity_logs al $where_sql";
$count_stmt = $pdo->prepare($count_sql);
$count_stmt->execute($params);
$total_records = $count_stmt->fetchColumn();
$total_pages = ceil($total_records / $per_page);

// Logları getir
$sql = "
    SELECT al.*, u.full_name as user_name, u.email as user_email
    FROM activity_logs al
    LEFT JOIN users u ON al.user_id = u.id
    $where_sql
    ORDER BY al.created_at DESC
    LIMIT ? OFFSET ?
";
$params[] = $per_page;
$params[] = $offset;
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$logs = $stmt->fetchAll();

// Kullanıcı listesi (filtre için)
$users_stmt = $pdo->query("SELECT id, full_name, email FROM users ORDER BY full_name");
$users = $users_stmt->fetchAll();

// Action type listesi
$action_types = ['login', 'logout', 'card_created', 'card_updated', 'card_deleted', 'link_clicked', 'profile_updated', 'password_changed', 'email_sent', 'admin_action'];

require_once 'includes/header.php';
?>
<div class="content">
    <div class="page-header">
        <h1><i class="bi bi-clock-history"></i> <?php echo t('admin_activity_logs'); ?></h1>
    </div>
    
    <!-- Filtreler -->
    <div class="card" style="margin-bottom: 20px;">
        <form method="GET" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; align-items: end;">
            <div>
                <label><?php echo t('admin_filter_type'); ?></label>
                <select name="type" class="form-control">
                    <option value=""><?php echo t('admin_all'); ?></option>
                    <?php foreach ($action_types as $type): ?>
                        <option value="<?php echo $type; ?>" <?php echo $filter_type === $type ? 'selected' : ''; ?>>
                            <?php echo ucfirst(str_replace('_', ' ', $type)); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label><?php echo t('admin_filter_user'); ?></label>
                <select name="user_id" class="form-control">
                    <option value=""><?php echo t('admin_all'); ?></option>
                    <?php foreach ($users as $user): ?>
                        <option value="<?php echo $user['id']; ?>" <?php echo $filter_user == $user['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($user['full_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label><?php echo t('admin_date_from'); ?></label>
                <input type="date" name="date_from" value="<?php echo htmlspecialchars($filter_date_from); ?>" class="form-control">
            </div>
            <div>
                <label><?php echo t('admin_date_to'); ?></label>
                <input type="date" name="date_to" value="<?php echo htmlspecialchars($filter_date_to); ?>" class="form-control">
            </div>
            <div>
                <button type="submit" class="btn btn-primary"><?php echo t('admin_filter'); ?></button>
                <a href="activity-logs.php" class="btn btn-secondary"><?php echo t('admin_reset'); ?></a>
            </div>
        </form>
    </div>
    
    <!-- Loglar -->
    <div class="card">
        <div style="overflow-x: auto;">
            <table class="table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th><?php echo t('admin_date_time'); ?></th>
                        <th><?php echo t('admin_user'); ?></th>
                        <th><?php echo t('admin_action_type'); ?></th>
                        <th><?php echo t('admin_description'); ?></th>
                        <th>IP</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($logs)): ?>
                        <tr>
                            <td colspan="6" style="text-align: center; padding: 40px; color: #999;">
                                <i class="bi bi-inbox" style="font-size: 2em; margin-bottom: 10px; opacity: 0.3;"></i>
                                <p><?php echo t('admin_no_data'); ?></p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($logs as $log): ?>
                            <tr>
                                <td><?php echo $log['id']; ?></td>
                                <td><?php echo date('d.m.Y H:i:s', strtotime($log['created_at'])); ?></td>
                                <td>
                                    <?php if ($log['user_name']): ?>
                                        <?php echo htmlspecialchars($log['user_name']); ?><br>
                                        <small style="color: #999;"><?php echo htmlspecialchars($log['user_email']); ?></small>
                                    <?php else: ?>
                                        <span style="color: #999;">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge badge-<?php 
                                        echo in_array($log['action_type'], ['login', 'card_created', 'profile_updated']) ? 'success' : 
                                            (in_array($log['action_type'], ['logout', 'card_deleted']) ? 'danger' : 'info'); 
                                    ?>">
                                        <?php echo ucfirst(str_replace('_', ' ', $log['action_type'])); ?>
                                    </span>
                                </td>
                                <td><?php echo htmlspecialchars($log['description']); ?></td>
                                <td><small style="color: #999;"><?php echo htmlspecialchars($log['ip_address'] ?? '-'); ?></small></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
            <div style="padding: 20px; text-align: center;">
                <?php
                $query_params = $_GET;
                for ($i = 1; $i <= $total_pages; $i++):
                    $query_params['page'] = $i;
                ?>
                    <a href="?<?php echo http_build_query($query_params); ?>" 
                       class="btn <?php echo $page == $i ? 'btn-primary' : 'btn-secondary'; ?>" 
                       style="margin: 0 5px;">
                        <?php echo $i; ?>
                    </a>
                <?php endfor; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<style>
.badge {
    padding: 4px 10px;
    border-radius: 12px;
    font-size: 0.85em;
    font-weight: 500;
}
.badge-success { background: #10b981; color: white; }
.badge-danger { background: #ef4444; color: white; }
.badge-info { background: #667eea; color: white; }
</style>

<?php require_once 'includes/footer.php'; ?>

