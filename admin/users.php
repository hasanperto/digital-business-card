<?php
require_once '../config.php';
require_once '../includes/languages.php';

// Dil ayarla
$current_lang = getCurrentLanguage();

if (!isLoggedIn()) {
    redirect('login.php');
}

$page_title = t('admin_users');
$success = '';
$error = '';

// Plan güncelleme
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_plan'])) {
    $user_id = intval($_POST['user_id']);
    $new_plan = clean($_POST['subscription_plan']);
    $expires_at = null;
    
    if ($new_plan !== 'normal' && !empty($_POST['subscription_expires_at'])) {
        $expires_at = $_POST['subscription_expires_at'];
    }
    
    $stmt = $pdo->prepare("UPDATE users SET subscription_plan = ?, subscription_expires_at = ? WHERE id = ?");
    if ($stmt->execute([$new_plan, $expires_at, $user_id])) {
        $success = 'Kullanıcı planı başarıyla güncellendi!';
    } else {
        $error = 'Plan güncellenirken hata oluştu!';
    }
}

// Kullanıcı durumu değiştirme
if (isset($_GET['toggle_status'])) {
    $user_id = intval($_GET['toggle_status']);
    $stmt = $pdo->prepare("UPDATE users SET status = IF(status = 'active', 'inactive', 'active') WHERE id = ?");
    $stmt->execute([$user_id]);
    redirect('users.php');
}

// Kullanıcıları al
$search = isset($_GET['search']) ? clean($_GET['search']) : '';
$where = '';
$params = [];

if ($search) {
    $where = "WHERE username LIKE ? OR email LIKE ? OR full_name LIKE ?";
    $search_param = "%{$search}%";
    $params = [$search_param, $search_param, $search_param];
}

$stmt = $pdo->prepare("SELECT u.*, 
    (SELECT COUNT(*) FROM cards WHERE user_id = u.id) as card_count,
    (SELECT SUM(views) FROM cards WHERE user_id = u.id) as total_views
    FROM users u {$where} ORDER BY u.created_at DESC");
$stmt->execute($params);
$users = $stmt->fetchAll();
?>
<?php require_once 'includes/header.php'; ?>
<style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            background: #f8f9fa;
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
        
        .header h1 {
            font-size: 1.8em;
        }
        
        .header-right {
            display: flex;
            gap: 15px;
            align-items: center;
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
        
        .btn-danger {
            background: #ef4444;
            color: white;
        }
        
        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 40px 20px;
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
        
        .search-box {
            background: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .search-box form {
            display: flex;
            gap: 10px;
        }
        
        .search-box input {
            flex: 1;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 1em;
        }
        
        .search-box button {
            padding: 12px 25px;
            background: #667eea;
            color: white;
            border: none;
            border-radius: 8px;
            cursor: pointer;
        }
        
        .table-container {
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            overflow-x: auto;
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
        }
        
        tr:hover {
            background: #f8f9fa;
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
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.85em;
            font-weight: 600;
            display: inline-block;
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
        
        .btn-sm {
            padding: 6px 12px;
            font-size: 0.85em;
        }
        
        .btn-edit {
            background: #10b981;
            color: white;
        }
        
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.7);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }
        
        .modal.show {
            display: flex;
        }
        
        .modal-content {
            background: white;
            border-radius: 15px;
            padding: 30px;
            max-width: 500px;
            width: 90%;
            position: relative;
        }
        
        .modal-close {
            position: absolute;
            top: 15px;
            right: 15px;
            background: #f0f0f0;
            border: none;
            width: 35px;
            height: 35px;
            border-radius: 50%;
            cursor: pointer;
            font-size: 1.5em;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-weight: 600;
        }
        
        .form-group input,
        .form-group select {
            width: 100%;
            padding: 12px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 1em;
        }
        
        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: #667eea;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1><i class="bi bi-people"></i> Kullanıcı Yönetimi</h1>
        <div class="header-right">
            <a href="dashboard.php" class="btn btn-primary">
                <i class="bi bi-arrow-left"></i> Geri Dön
            </a>
            <a href="logout.php" class="btn btn-danger">
                <i class="bi bi-box-arrow-right"></i> Çıkış
            </a>
        </div>
    </div>
    
    <div class="container">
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
        
        <div class="search-box">
            <form method="GET">
                <input type="text" name="search" placeholder="Kullanıcı adı, e-posta veya ad soyad ile ara..." value="<?php echo htmlspecialchars($search); ?>">
                <button type="submit"><i class="bi bi-search"></i> Ara</button>
                <?php if ($search): ?>
                    <a href="users.php" class="btn" style="background: #ef4444; color: white;"><i class="bi bi-x"></i> Temizle</a>
                <?php endif; ?>
            </form>
        </div>
        
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Kullanıcı Adı</th>
                        <th>E-posta</th>
                        <th>Ad Soyad</th>
                        <th>Plan</th>
                        <th>Kart Sayısı</th>
                        <th>Görüntülenme</th>
                        <th>Durum</th>
                        <th>Kayıt Tarihi</th>
                        <th>İşlemler</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($users)): ?>
                        <tr>
                            <td colspan="10" style="text-align: center; padding: 40px; color: #666;">
                                Kullanıcı bulunamadı.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($users as $user): ?>
                            <tr>
                                <td><?php echo $user['id']; ?></td>
                                <td><strong><?php echo htmlspecialchars($user['username']); ?></strong></td>
                                <td><?php echo htmlspecialchars($user['email']); ?></td>
                                <td><?php echo htmlspecialchars($user['full_name'] ?: '-'); ?></td>
                                <td>
                                    <span class="plan-badge <?php echo $user['subscription_plan']; ?>">
                                        <?php echo ucfirst($user['subscription_plan']); ?>
                                    </span>
                                </td>
                                <td><?php echo $user['card_count']; ?></td>
                                <td><?php echo number_format($user['total_views'] ?: 0); ?></td>
                                <td>
                                    <span class="status-badge <?php echo $user['status']; ?>">
                                        <?php echo $user['status'] === 'active' ? 'Aktif' : 'Pasif'; ?>
                                    </span>
                                </td>
                                <td><?php echo date('d.m.Y H:i', strtotime($user['created_at'])); ?></td>
                                <td>
                                    <button class="btn btn-sm btn-edit" onclick="openPlanModal(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['subscription_plan']); ?>', '<?php echo htmlspecialchars($user['subscription_expires_at'] ?? ''); ?>')">
                                        <i class="bi bi-pencil"></i> Plan Değiştir
                                    </button>
                                    <a href="?toggle_status=<?php echo $user['id']; ?>" class="btn btn-sm" style="background: #f59e0b; color: white;" onclick="return confirm('Kullanıcı durumunu değiştirmek istediğinize emin misiniz?')">
                                        <i class="bi bi-toggle-on"></i> Durum
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- Plan Değiştirme Modal -->
    <div class="modal" id="planModal" onclick="if(event.target === this) closePlanModal()">
        <div class="modal-content" onclick="event.stopPropagation()">
            <button class="modal-close" onclick="closePlanModal()">×</button>
            <h2 style="margin-bottom: 20px; color: #333;">Plan Değiştir</h2>
            
            <form method="POST">
                <input type="hidden" name="user_id" id="modalUserId">
                <input type="hidden" name="update_plan" value="1">
                
                <div class="form-group">
                    <label>Yeni Plan</label>
                    <select name="subscription_plan" id="modalPlan" required>
                        <option value="normal">Normal</option>
                        <option value="silver">Silver</option>
                        <option value="gold">Gold</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Abonelik Bitiş Tarihi (Opsiyonel - Normal plan için boş bırakın)</label>
                    <input type="datetime-local" name="subscription_expires_at" id="modalExpiresAt">
                </div>
                
                <div style="display: flex; gap: 10px; margin-top: 20px;">
                    <button type="button" onclick="closePlanModal()" style="flex: 1; padding: 12px; background: #f0f0f0; border: none; border-radius: 8px; cursor: pointer;">
                        İptal
                    </button>
                    <button type="submit" style="flex: 2; padding: 12px; background: #667eea; color: white; border: none; border-radius: 8px; cursor: pointer; font-weight: bold;">
                        <i class="bi bi-check-circle"></i> Güncelle
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        function openPlanModal(userId, currentPlan, expiresAt) {
            document.getElementById('modalUserId').value = userId;
            document.getElementById('modalPlan').value = currentPlan;
            
            if (expiresAt) {
                // MySQL datetime formatını datetime-local formatına çevir
                const date = new Date(expiresAt);
                const localDate = new Date(date.getTime() - date.getTimezoneOffset() * 60000);
                document.getElementById('modalExpiresAt').value = localDate.toISOString().slice(0, 16);
            } else {
                document.getElementById('modalExpiresAt').value = '';
            }
            
            document.getElementById('planModal').classList.add('show');
        }
        
        function closePlanModal() {
            document.getElementById('planModal').classList.remove('show');
        }
        
        // Plan değiştiğinde tarih alanını göster/gizle
        document.getElementById('modalPlan').addEventListener('change', function() {
            const expiresAtField = document.getElementById('modalExpiresAt');
            if (this.value === 'normal') {
                expiresAtField.value = '';
                expiresAtField.disabled = true;
            } else {
                expiresAtField.disabled = false;
            }
        });
    </script>
<?php require_once 'includes/footer.php'; ?>

