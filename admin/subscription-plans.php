<?php
require_once '../config.php';
require_once '../includes/languages.php';

// Dil ayarla
$current_lang = getCurrentLanguage();

if (!isLoggedIn()) {
    redirect('login.php');
}

$page_title = t('admin_subscription_plans');
$success = '';
$error = '';

// Plan ekleme/güncelleme
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $plan_key = clean($_POST['plan_key']);
    $plan_name = clean($_POST['plan_name']);
    $plan_description = clean($_POST['plan_description']);
    $max_cards = intval($_POST['max_cards']);
    $allowed_categories = clean($_POST['allowed_categories']);
    $max_links_per_card = intval($_POST['max_links_per_card']);
    $max_photo_size = intval($_POST['max_photo_size']);
    $qr_customization = isset($_POST['qr_customization']) ? 1 : 0;
    $advanced_stats = isset($_POST['advanced_stats']) ? 1 : 0;
    $custom_domain = isset($_POST['custom_domain']) ? 1 : 0;
    $priority_support = isset($_POST['priority_support']) ? 1 : 0;
    $price = floatval($_POST['price']);
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    $display_order = intval($_POST['display_order']);
    
    $plan_id = isset($_POST['plan_id']) ? intval($_POST['plan_id']) : 0;
    
    if ($plan_id > 0) {
        // Güncelle
        $stmt = $pdo->prepare("UPDATE subscription_plans SET 
            plan_name = ?, plan_description = ?, max_cards = ?, allowed_categories = ?,
            max_links_per_card = ?, max_photo_size = ?, qr_customization = ?,
            advanced_stats = ?, custom_domain = ?, priority_support = ?, price = ?,
            is_active = ?, display_order = ?
            WHERE id = ?");
        $stmt->execute([
            $plan_name, $plan_description, $max_cards, $allowed_categories,
            $max_links_per_card, $max_photo_size, $qr_customization,
            $advanced_stats, $custom_domain, $priority_support, $price,
            $is_active, $display_order, $plan_id
        ]);
        $success = 'Plan başarıyla güncellendi!';
    } else {
        // Yeni plan ekle
        $stmt = $pdo->prepare("INSERT INTO subscription_plans 
            (plan_key, plan_name, plan_description, max_cards, allowed_categories,
            max_links_per_card, max_photo_size, qr_customization, advanced_stats,
            custom_domain, priority_support, price, is_active, display_order)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $plan_key, $plan_name, $plan_description, $max_cards, $allowed_categories,
            $max_links_per_card, $max_photo_size, $qr_customization, $advanced_stats,
            $custom_domain, $priority_support, $price, $is_active, $display_order
        ]);
        $success = 'Plan başarıyla eklendi!';
    }
}

// Plan silme
if (isset($_GET['delete'])) {
    $plan_id = intval($_GET['delete']);
    $stmt = $pdo->prepare("DELETE FROM subscription_plans WHERE id = ?");
    $stmt->execute([$plan_id]);
    $success = 'Plan başarıyla silindi!';
}

// Planları al
$plans = $pdo->query("SELECT * FROM subscription_plans ORDER BY display_order ASC")->fetchAll();

// Düzenleme için plan bilgisi
$edit_plan = null;
if (isset($_GET['edit'])) {
    $plan_id = intval($_GET['edit']);
    $stmt = $pdo->prepare("SELECT * FROM subscription_plans WHERE id = ?");
    $stmt->execute([$plan_id]);
    $edit_plan = $stmt->fetch();
}
?>
<?php require_once 'includes/header.php'; ?>
<style>
        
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
        
        .form-card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .form-card h2 {
            margin-bottom: 20px;
            color: #333;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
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
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 1em;
            font-family: inherit;
        }
        
        .form-group textarea {
            min-height: 100px;
            resize: vertical;
        }
        
        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #667eea;
        }
        
        .form-group small {
            display: block;
            margin-top: 5px;
            color: #666;
            font-size: 0.85em;
        }
        
        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .checkbox-group input[type="checkbox"] {
            width: auto;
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
        
        .btn-sm {
            padding: 6px 12px;
            font-size: 0.85em;
        }
        
        .btn-edit {
            background: #10b981;
            color: white;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1><i class="bi bi-star"></i> Abonelik Planları Yönetimi</h1>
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
        
        <!-- Plan Formu -->
        <div class="form-card">
            <h2><i class="bi bi-plus-circle"></i> <?php echo $edit_plan ? 'Plan Düzenle' : 'Yeni Plan Ekle'; ?></h2>
            
            <form method="POST">
                <?php if ($edit_plan): ?>
                    <input type="hidden" name="plan_id" value="<?php echo $edit_plan['id']; ?>">
                <?php endif; ?>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Plan Anahtarı (Key) *</label>
                        <input type="text" name="plan_key" value="<?php echo htmlspecialchars($edit_plan['plan_key'] ?? ''); ?>" required <?php echo $edit_plan ? 'readonly' : ''; ?>>
                        <small>Örn: normal, silver, gold (düzenlemede değiştirilemez)</small>
                    </div>
                    
                    <div class="form-group">
                        <label>Plan Adı *</label>
                        <input type="text" name="plan_name" value="<?php echo htmlspecialchars($edit_plan['plan_name'] ?? ''); ?>" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Plan Açıklaması</label>
                    <textarea name="plan_description"><?php echo htmlspecialchars($edit_plan['plan_description'] ?? ''); ?></textarea>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Maksimum Kart Sayısı *</label>
                        <input type="number" name="max_cards" value="<?php echo $edit_plan['max_cards'] ?? 1; ?>" min="1" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Maksimum Link/Kart *</label>
                        <input type="number" name="max_links_per_card" value="<?php echo $edit_plan['max_links_per_card'] ?? 20; ?>" min="1" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Maksimum Fotoğraf Boyutu (Byte) *</label>
                        <input type="number" name="max_photo_size" value="<?php echo $edit_plan['max_photo_size'] ?? 2097152; ?>" min="1" required>
                        <small>2097152 = 2MB, 5242880 = 5MB, 10485760 = 10MB</small>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>İzin Verilen Kategoriler (virgülle ayırın) *</label>
                    <input type="text" name="allowed_categories" value="<?php echo htmlspecialchars($edit_plan['allowed_categories'] ?? ''); ?>" required>
                    <small>Örn: İletişim,Sosyal Medya,Proje,Portfolio,Doküman</small>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Fiyat (₺) *</label>
                        <input type="number" name="price" step="0.01" value="<?php echo $edit_plan['price'] ?? 0.00; ?>" min="0" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Görüntülenme Sırası *</label>
                        <input type="number" name="display_order" value="<?php echo $edit_plan['display_order'] ?? 0; ?>" min="0" required>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <div class="checkbox-group">
                            <input type="checkbox" name="qr_customization" id="qr_customization" value="1" <?php echo ($edit_plan['qr_customization'] ?? 0) ? 'checked' : ''; ?>>
                            <label for="qr_customization">QR Kod Özelleştirme</label>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <div class="checkbox-group">
                            <input type="checkbox" name="advanced_stats" id="advanced_stats" value="1" <?php echo ($edit_plan['advanced_stats'] ?? 0) ? 'checked' : ''; ?>>
                            <label for="advanced_stats">Gelişmiş İstatistikler</label>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <div class="checkbox-group">
                            <input type="checkbox" name="custom_domain" id="custom_domain" value="1" <?php echo ($edit_plan['custom_domain'] ?? 0) ? 'checked' : ''; ?>>
                            <label for="custom_domain">Özel Domain</label>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <div class="checkbox-group">
                            <input type="checkbox" name="priority_support" id="priority_support" value="1" <?php echo ($edit_plan['priority_support'] ?? 0) ? 'checked' : ''; ?>>
                            <label for="priority_support">Öncelikli Destek</label>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <div class="checkbox-group">
                            <input type="checkbox" name="is_active" id="is_active" value="1" <?php echo ($edit_plan['is_active'] ?? 1) ? 'checked' : ''; ?>>
                            <label for="is_active">Aktif</label>
                        </div>
                    </div>
                </div>
                
                <div style="margin-top: 20px;">
                    <button type="submit" class="btn btn-success">
                        <i class="bi bi-check-circle"></i> <?php echo $edit_plan ? 'Güncelle' : 'Ekle'; ?>
                    </button>
                    <?php if ($edit_plan): ?>
                        <a href="subscription-plans.php" class="btn" style="background: #f0f0f0; color: #333;">
                            <i class="bi bi-x"></i> İptal
                        </a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
        
        <!-- Planlar Listesi -->
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Plan Key</th>
                        <th>Plan Adı</th>
                        <th>Kart Limiti</th>
                        <th>Kategori</th>
                        <th>Link/Kart</th>
                        <th>Fotoğraf</th>
                        <th>Fiyat</th>
                        <th>Özellikler</th>
                        <th>Durum</th>
                        <th>İşlemler</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($plans)): ?>
                        <tr>
                            <td colspan="11" style="text-align: center; padding: 40px; color: #666;">
                                Henüz plan bulunamadı.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($plans as $plan): 
                            $cats = explode(',', $plan['allowed_categories']);
                        ?>
                            <tr>
                                <td><?php echo $plan['id']; ?></td>
                                <td><strong><?php echo htmlspecialchars($plan['plan_key']); ?></strong></td>
                                <td><?php echo htmlspecialchars($plan['plan_name']); ?></td>
                                <td><?php echo $plan['max_cards']; ?></td>
                                <td><?php echo count($cats); ?> kategori</td>
                                <td><?php echo $plan['max_links_per_card']; ?></td>
                                <td><?php echo round($plan['max_photo_size'] / 1024 / 1024, 1); ?> MB</td>
                                <td><strong><?php echo number_format($plan['price'], 2); ?> ₺</strong></td>
                                <td>
                                    <?php if ($plan['qr_customization']): ?><span style="font-size: 0.8em; color: #10b981;">QR</span><?php endif; ?>
                                    <?php if ($plan['advanced_stats']): ?><span style="font-size: 0.8em; color: #10b981;">İstatistik</span><?php endif; ?>
                                    <?php if ($plan['custom_domain']): ?><span style="font-size: 0.8em; color: #10b981;">Domain</span><?php endif; ?>
                                    <?php if ($plan['priority_support']): ?><span style="font-size: 0.8em; color: #10b981;">Destek</span><?php endif; ?>
                                </td>
                                <td>
                                    <span class="status-badge <?php echo $plan['is_active'] ? 'active' : 'inactive'; ?>">
                                        <?php echo $plan['is_active'] ? 'Aktif' : 'Pasif'; ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="?edit=<?php echo $plan['id']; ?>" class="btn btn-sm btn-edit">
                                        <i class="bi bi-pencil"></i> Düzenle
                                    </a>
                                    <a href="?delete=<?php echo $plan['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Bu planı silmek istediğinize emin misiniz?')">
                                        <i class="bi bi-trash"></i> Sil
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
<?php require_once 'includes/footer.php'; ?>

