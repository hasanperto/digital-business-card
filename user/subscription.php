<?php
require_once '../config.php';
require_once '../includes/languages.php';

// Dil ayarla
$current_lang = getCurrentLanguage();

if (!isUserLoggedIn()) {
    redirect('login.php');
}

$user_id = $_SESSION['user_id'];
$current_plan = getUserPlan($user_id);
$plan_features = getUserPlanFeatures($user_id);

// Tüm planları al
$stmt = $pdo->prepare("SELECT * FROM subscription_plans WHERE is_active = 1 ORDER BY display_order ASC");
$stmt->execute();
$all_plans = $stmt->fetchAll();

// Kullanıcının mevcut kart sayısı
$stmt = $pdo->prepare("SELECT COUNT(*) FROM cards WHERE user_id = ?");
$stmt->execute([$user_id]);
$current_cards = $stmt->fetchColumn();

$success = '';
$error = '';
$page_title = t('subscription_title');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $selected_plan = clean($_POST['plan_key']);
    $payment_method = clean($_POST['payment_method']);
    
    // Plan kontrolü
    $stmt = $pdo->prepare("SELECT * FROM subscription_plans WHERE plan_key = ? AND is_active = 1");
    $stmt->execute([$selected_plan]);
    $new_plan = $stmt->fetch();
    
    if (!$new_plan) {
        $error = t('subscription_error_invalid');
    } elseif ($selected_plan === $current_plan) {
        $error = t('subscription_error_same');
    } else {
        // Ödeme işlemi burada yapılacak (API entegrasyonu sonra eklenecek)
        // Şimdilik direkt plan güncellemesi yapıyoruz
        
        // Plan güncelle
        $expires_at = null;
        if ($selected_plan !== 'normal') {
            // 30 günlük abonelik (test için)
            $expires_at = date('Y-m-d H:i:s', strtotime('+30 days'));
        }
        
        $stmt = $pdo->prepare("UPDATE users SET subscription_plan = ?, subscription_expires_at = ? WHERE id = ?");
        if ($stmt->execute([$selected_plan, $expires_at, $user_id])) {
            $success = t('subscription_success');
            // Sayfayı yenile
            header("refresh:2;url=subscription.php");
        } else {
            $error = t('subscription_error_update');
        }
    }
}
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
        
        .current-plan-card {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 40px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        
        .current-plan-card h2 {
            margin-bottom: 15px;
            font-size: 1.8em;
        }
        
        .plan-features-list {
            list-style: none;
            margin-top: 20px;
        }
        
        .plan-features-list li {
            padding: 8px 0;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .plan-features-list li i {
            font-size: 1.2em;
        }
        
        .plans-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
            gap: 30px;
            margin-bottom: 40px;
        }
        
        .plan-card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            transition: transform 0.3s, box-shadow 0.3s;
            position: relative;
            border: 2px solid transparent;
        }
        
        .plan-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }
        
        .plan-card.recommended {
            border-color: #667eea;
            transform: scale(1.05);
        }
        
        .plan-card.recommended::before {
            content: '<?php echo t('subscription_recommended'); ?>';
            position: absolute;
            top: -12px;
            right: 20px;
            background: #667eea;
            color: white;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 0.85em;
            font-weight: bold;
        }
        
        .plan-card.current {
            border-color: #10b981;
            background: linear-gradient(135deg, #f0fdf4, #ffffff);
        }
        
        .plan-card.current::before {
            content: '<?php echo t('subscription_current'); ?>';
            position: absolute;
            top: -12px;
            left: 20px;
            background: #10b981;
            color: white;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 0.85em;
            font-weight: bold;
        }
        
        .plan-header {
            text-align: center;
            margin-bottom: 25px;
        }
        
        .plan-name {
            font-size: 1.8em;
            font-weight: bold;
            color: #333;
            margin-bottom: 10px;
        }
        
        .plan-price {
            font-size: 2.5em;
            font-weight: 700;
            color: #667eea;
            margin-bottom: 5px;
        }
        
        .plan-price small {
            font-size: 0.4em;
            color: #666;
        }
        
        .plan-description {
            color: #666;
            font-size: 0.95em;
            margin-bottom: 25px;
        }
        
        .plan-features {
            list-style: none;
            margin-bottom: 25px;
        }
        
        .plan-features li {
            padding: 10px 0;
            display: flex;
            align-items: center;
            gap: 10px;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .plan-features li:last-child {
            border-bottom: none;
        }
        
        .plan-features li i {
            color: #10b981;
            font-size: 1.2em;
        }
        
        .plan-features li.disabled {
            color: #999;
        }
        
        .plan-features li.disabled i {
            color: #ccc;
        }
        
        .btn-select-plan {
            width: 100%;
            padding: 15px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 1.1em;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .btn-select-plan:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
        }
        
        .btn-select-plan:disabled {
            background: #ccc;
            cursor: not-allowed;
            transform: none;
        }
        
        .payment-modal {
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
        
        .payment-modal.show {
            display: flex;
        }
        
        .payment-modal-content {
            background: white;
            border-radius: 15px;
            padding: 40px;
            max-width: 600px;
            width: 90%;
            max-height: 90vh;
            overflow-y: auto;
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
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s;
        }
        
        .modal-close:hover {
            background: #e0e0e0;
        }
        
        .payment-methods {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
            margin: 20px 0;
        }
        
        .payment-method {
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            padding: 20px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
            background: white;
        }
        
        .payment-method:hover {
            border-color: #667eea;
            background: #f8f9ff;
        }
        
        .payment-method.selected {
            border-color: #667eea;
            background: #f0f4ff;
        }
        
        .payment-method input[type="radio"] {
            display: none;
        }
        
        .payment-method i {
            font-size: 2.5em;
            color: #667eea;
            margin-bottom: 10px;
        }
        
        .payment-method label {
            cursor: pointer;
            display: block;
            font-weight: bold;
            color: #333;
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
        
        .comparison-table {
            background: white;
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 40px;
            overflow-x: auto;
        }
        
        .comparison-table table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .comparison-table th,
        .comparison-table td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #e0e0e0;
        }
        
        .comparison-table th {
            background: #f8f9fa;
            font-weight: bold;
            color: #333;
        }
        
        .comparison-table td {
            color: #666;
        }
        
        .comparison-table .feature-name {
            font-weight: 600;
            color: #333;
        }
        
        .comparison-table .check {
            color: #10b981;
            font-size: 1.5em;
            text-align: center;
        }
        
        .comparison-table .cross {
            color: #ccc;
            font-size: 1.5em;
            text-align: center;
        }
        
        @media (max-width: 768px) {
            .plans-grid {
                grid-template-columns: 1fr;
            }
            
            .plan-card.recommended {
                transform: scale(1);
            }
            
            .payment-methods {
                grid-template-columns: repeat(2, 1fr);
            }
        }
    </style>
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
        
        <!-- Mevcut Plan -->
        <div class="current-plan-card">
            <h2><i class="bi bi-star-fill"></i> <?php echo t('subscription_current_plan'); ?>: <?php echo htmlspecialchars($plan_features['plan_name']); ?></h2>
            <p style="margin-top: 10px; opacity: 0.9;">
                <?php echo t('subscription_usage'); ?>: <?php echo $current_cards; ?> / <?php echo $plan_features['max_cards']; ?> <?php echo t('subscription_cards'); ?>
            </p>
            <ul class="plan-features-list">
                <li><i class="bi bi-check-circle"></i> <?php echo $plan_features['max_cards']; ?> <?php echo t('subscription_card_limit'); ?></li>
                <li><i class="bi bi-check-circle"></i> <?php echo implode(', ', $plan_features['allowed_categories']); ?> <?php echo t('subscription_categories'); ?></li>
                <li><i class="bi bi-check-circle"></i> <?php echo $plan_features['max_links_per_card']; ?> <?php echo t('subscription_links_per_card'); ?></li>
                <li><i class="bi bi-check-circle"></i> <?php echo round($plan_features['max_photo_size'] / 1024 / 1024, 1); ?> <?php echo t('subscription_photo_size'); ?></li>
                <?php if ($plan_features['qr_customization']): ?>
                    <li><i class="bi bi-check-circle"></i> <?php echo t('subscription_qr_custom'); ?></li>
                <?php endif; ?>
                <?php if ($plan_features['advanced_stats']): ?>
                    <li><i class="bi bi-check-circle"></i> <?php echo t('subscription_advanced_stats'); ?></li>
                <?php endif; ?>
            </ul>
        </div>
        
        <!-- Plan Karşılaştırma Tablosu -->
        <div class="comparison-table">
            <h2 style="margin-bottom: 20px; color: #333;"><?php echo t('subscription_comparison'); ?></h2>
            <table>
                <thead>
                    <tr>
                        <th><?php echo t('subscription_feature'); ?></th>
                        <?php foreach ($all_plans as $plan): ?>
                            <th style="text-align: center;"><?php echo htmlspecialchars($plan['plan_name']); ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="feature-name"><?php echo t('subscription_card_limit'); ?></td>
                        <?php foreach ($all_plans as $plan): ?>
                            <td style="text-align: center;"><?php echo $plan['max_cards']; ?></td>
                        <?php endforeach; ?>
                    </tr>
                    <tr>
                        <td class="feature-name"><?php echo t('subscription_categories'); ?></td>
                        <?php foreach ($all_plans as $plan): 
                            $cats = explode(',', $plan['allowed_categories']);
                        ?>
                            <td style="text-align: center;"><?php echo count($cats); ?></td>
                        <?php endforeach; ?>
                    </tr>
                    <tr>
                        <td class="feature-name"><?php echo t('subscription_links_per_card'); ?></td>
                        <?php foreach ($all_plans as $plan): ?>
                            <td style="text-align: center;"><?php echo $plan['max_links_per_card']; ?></td>
                        <?php endforeach; ?>
                    </tr>
                    <tr>
                        <td class="feature-name"><?php echo t('subscription_photo_size'); ?></td>
                        <?php foreach ($all_plans as $plan): ?>
                            <td style="text-align: center;"><?php echo round($plan['max_photo_size'] / 1024 / 1024, 1); ?> MB</td>
                        <?php endforeach; ?>
                    </tr>
                    <tr>
                        <td class="feature-name"><?php echo t('subscription_qr_custom'); ?></td>
                        <?php foreach ($all_plans as $plan): ?>
                            <td class="<?php echo $plan['qr_customization'] ? 'check' : 'cross'; ?>">
                                <?php echo $plan['qr_customization'] ? '<i class="bi bi-check-circle"></i>' : '<i class="bi bi-x-circle"></i>'; ?>
                            </td>
                        <?php endforeach; ?>
                    </tr>
                    <tr>
                        <td class="feature-name"><?php echo t('subscription_advanced_stats'); ?></td>
                        <?php foreach ($all_plans as $plan): ?>
                            <td class="<?php echo $plan['advanced_stats'] ? 'check' : 'cross'; ?>">
                                <?php echo $plan['advanced_stats'] ? '<i class="bi bi-check-circle"></i>' : '<i class="bi bi-x-circle"></i>'; ?>
                            </td>
                        <?php endforeach; ?>
                    </tr>
                    <tr>
                        <td class="feature-name"><?php echo t('subscription_custom_domain'); ?></td>
                        <?php foreach ($all_plans as $plan): ?>
                            <td class="<?php echo $plan['custom_domain'] ? 'check' : 'cross'; ?>">
                                <?php echo $plan['custom_domain'] ? '<i class="bi bi-check-circle"></i>' : '<i class="bi bi-x-circle"></i>'; ?>
                            </td>
                        <?php endforeach; ?>
                    </tr>
                    <tr>
                        <td class="feature-name"><?php echo t('subscription_priority_support'); ?></td>
                        <?php foreach ($all_plans as $plan): ?>
                            <td class="<?php echo $plan['priority_support'] ? 'check' : 'cross'; ?>">
                                <?php echo $plan['priority_support'] ? '<i class="bi bi-check-circle"></i>' : '<i class="bi bi-x-circle"></i>'; ?>
                            </td>
                        <?php endforeach; ?>
                    </tr>
                    <tr>
                        <td class="feature-name"><?php echo t('pricing_title'); ?></td>
                        <?php foreach ($all_plans as $plan): ?>
                            <td style="text-align: center; font-weight: bold; color: #667eea;">
                                <?php if ($plan['price'] > 0): ?>
                                    <?php echo number_format($plan['price'], 2); ?> ₺
                                <?php else: ?>
                                    <?php echo t('subscription_free'); ?>
                                <?php endif; ?>
                            </td>
                        <?php endforeach; ?>
                    </tr>
                </tbody>
            </table>
        </div>
        
        <!-- Plan Kartları -->
        <h2 style="margin-bottom: 20px; color: #333;"><?php echo t('subscription_select_plan'); ?></h2>
        <div class="plans-grid">
            <?php foreach ($all_plans as $plan): 
                $is_current = ($plan['plan_key'] === $current_plan);
                $is_recommended = ($plan['plan_key'] === 'silver');
                $cats = explode(',', $plan['allowed_categories']);
            ?>
                <div class="plan-card <?php echo $is_current ? 'current' : ''; ?> <?php echo $is_recommended ? 'recommended' : ''; ?>">
                    <div class="plan-header">
                        <div class="plan-name"><?php echo htmlspecialchars($plan['plan_name']); ?></div>
                        <div class="plan-price">
                            <?php if ($plan['price'] > 0): ?>
                                <?php echo number_format($plan['price'], 2); ?> <small><?php echo t('subscription_per_month'); ?></small>
                            <?php else: ?>
                                <?php echo t('subscription_free'); ?>
                            <?php endif; ?>
                        </div>
                        <div class="plan-description"><?php echo htmlspecialchars($plan['plan_description']); ?></div>
                    </div>
                    
                    <ul class="plan-features">
                        <li>
                            <i class="bi bi-check-circle"></i>
                            <span><strong><?php echo $plan['max_cards']; ?></strong> <?php echo t('pricing_feature_cards'); ?></span>
                        </li>
                        <li>
                            <i class="bi bi-check-circle"></i>
                            <span><strong><?php echo count($cats); ?></strong> <?php echo t('pricing_feature_categories'); ?> (<?php echo implode(', ', array_map('trim', $cats)); ?>)</span>
                        </li>
                        <li>
                            <i class="bi bi-check-circle"></i>
                            <span><strong><?php echo $plan['max_links_per_card']; ?></strong> <?php echo t('subscription_links_per_card'); ?></span>
                        </li>
                        <li>
                            <i class="bi bi-check-circle"></i>
                            <span><strong><?php echo round($plan['max_photo_size'] / 1024 / 1024, 1); ?> MB</strong> <?php echo t('subscription_photo_size'); ?></span>
                        </li>
                        <li class="<?php echo $plan['qr_customization'] ? '' : 'disabled'; ?>">
                            <i class="bi <?php echo $plan['qr_customization'] ? 'bi-check-circle' : 'bi-x-circle'; ?>"></i>
                            <span><?php echo t('subscription_qr_custom'); ?></span>
                        </li>
                        <li class="<?php echo $plan['advanced_stats'] ? '' : 'disabled'; ?>">
                            <i class="bi <?php echo $plan['advanced_stats'] ? 'bi-check-circle' : 'bi-x-circle'; ?>"></i>
                            <span><?php echo t('subscription_advanced_stats'); ?></span>
                        </li>
                        <li class="<?php echo $plan['custom_domain'] ? '' : 'disabled'; ?>">
                            <i class="bi <?php echo $plan['custom_domain'] ? 'bi-check-circle' : 'bi-x-circle'; ?>"></i>
                            <span><?php echo t('subscription_custom_domain'); ?></span>
                        </li>
                        <li class="<?php echo $plan['priority_support'] ? '' : 'disabled'; ?>">
                            <i class="bi <?php echo $plan['priority_support'] ? 'bi-check-circle' : 'bi-x-circle'; ?>"></i>
                            <span><?php echo t('subscription_priority_support'); ?></span>
                        </li>
                    </ul>
                    
                    <?php if ($is_current): ?>
                        <button class="btn-select-plan" disabled>
                            <i class="bi bi-check-circle"></i> <?php echo t('subscription_current'); ?>
                        </button>
                    <?php else: ?>
                        <button class="btn-select-plan" onclick="openPaymentModal('<?php echo $plan['plan_key']; ?>', '<?php echo htmlspecialchars($plan['plan_name']); ?>', <?php echo $plan['price']; ?>)">
                            <i class="bi bi-arrow-up-circle"></i> <?php echo t('subscription_select'); ?>
                        </button>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    
    <!-- Ödeme Modal -->
    <div class="payment-modal" id="paymentModal" onclick="if(event.target === this) closePaymentModal()">
        <div class="payment-modal-content" onclick="event.stopPropagation()">
            <button class="modal-close" onclick="closePaymentModal()">×</button>
            <h2 style="margin-bottom: 20px; color: #333;"><?php echo t('subscription_payment_method'); ?></h2>
            
            <form method="POST" id="paymentForm">
                <input type="hidden" name="plan_key" id="selectedPlanKey">
                
                <div style="background: #f8f9fa; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                    <h3 style="color: #667eea; margin-bottom: 10px;" id="selectedPlanName"></h3>
                    <p style="color: #666; font-size: 1.2em;">
                        <?php echo t('subscription_total'); ?>: <strong id="selectedPlanPrice">0</strong> ₺
                    </p>
                </div>
                
                <div class="payment-methods">
                    <div class="payment-method" onclick="selectPaymentMethod('paypal')">
                        <input type="radio" name="payment_method" value="paypal" id="paypal" required>
                        <label for="paypal">
                            <i class="bi bi-paypal"></i>
                            PayPal
                        </label>
                    </div>
                    
                    <div class="payment-method" onclick="selectPaymentMethod('havale')">
                        <input type="radio" name="payment_method" value="havale" id="havale" required>
                        <label for="havale">
                            <i class="bi bi-bank"></i>
                            Havale/EFT
                        </label>
                    </div>
                    
                    <div class="payment-method" onclick="selectPaymentMethod('stripe')">
                        <input type="radio" name="payment_method" value="stripe" id="stripe" required>
                        <label for="stripe">
                            <i class="bi bi-credit-card"></i>
                            Kredi Kartı
                        </label>
                    </div>
                    
                    <div class="payment-method" onclick="selectPaymentMethod('gpay')">
                        <input type="radio" name="payment_method" value="gpay" id="gpay" required>
                        <label for="gpay">
                            <i class="bi bi-google"></i>
                            Google Pay
                        </label>
                    </div>
                </div>
                
                <div style="margin-top: 30px; display: flex; gap: 15px;">
                    <button type="button" onclick="closePaymentModal()" style="flex: 1; padding: 15px; background: #f0f0f0; border: none; border-radius: 10px; cursor: pointer; font-weight: bold;">
                        <?php echo t('subscription_cancel'); ?>
                    </button>
                    <button type="submit" style="flex: 2; padding: 15px; background: linear-gradient(135deg, #667eea, #764ba2); color: white; border: none; border-radius: 10px; cursor: pointer; font-weight: bold; font-size: 1.1em;">
                        <i class="bi bi-check-circle"></i> <?php echo t('subscription_complete_payment'); ?>
                    </button>
                </div>
                
                <div style="margin-top: 20px; padding: 15px; background: #fff3cd; border-radius: 10px; color: #856404;">
                    <i class="bi bi-info-circle"></i> <strong><?php echo t('subscription_payment_note'); ?></strong>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        function openPaymentModal(planKey, planName, planPrice) {
            document.getElementById('selectedPlanKey').value = planKey;
            document.getElementById('selectedPlanName').textContent = planName + ' Planı';
            document.getElementById('selectedPlanPrice').textContent = planPrice > 0 ? planPrice.toFixed(2) : '0';
            document.getElementById('paymentModal').classList.add('show');
        }
        
        function closePaymentModal() {
            document.getElementById('paymentModal').classList.remove('show');
            // Seçimleri temizle
            document.querySelectorAll('input[name="payment_method"]').forEach(radio => {
                radio.checked = false;
            });
            document.querySelectorAll('.payment-method').forEach(method => {
                method.classList.remove('selected');
            });
        }
        
        function selectPaymentMethod(method) {
            document.getElementById(method).checked = true;
            document.querySelectorAll('.payment-method').forEach(m => {
                m.classList.remove('selected');
            });
            event.currentTarget.classList.add('selected');
        }
    </script>
<?php require_once 'includes/footer.php'; ?>

