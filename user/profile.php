<?php
require_once '../config.php';
require_once '../includes/languages.php';

// Dil ayarla
$current_lang = getCurrentLanguage();

if (!isUserLoggedIn()) {
    redirect('login.php');
}

$user_id = $_SESSION['user_id'];
$success = '';
$error = '';
$page_title = t('profile_title');

// Kullanıcı bilgilerini al
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if (!$user) {
    redirect('logout.php');
}

// Form gönderildi
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_profile'])) {
        $full_name = clean($_POST['full_name']);
        $email = clean($_POST['email']);
        $phone = clean($_POST['phone'] ?? '');
        $bio = clean($_POST['bio'] ?? '');
        $website = clean($_POST['website'] ?? '');
        $location = clean($_POST['location'] ?? '');
        
        // E-posta değiştiyse kontrol et
        if ($email !== $user['email']) {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
            $stmt->execute([$email, $user_id]);
            if ($stmt->fetch()) {
                $error = t('profile_email_exists');
            } else {
                // E-posta değişti, doğrulama gerekli
                $email_verified = 0;
            }
        } else {
            $email_verified = $user['email_verified'];
        }
        
        if (empty($error)) {
            $stmt = $pdo->prepare("UPDATE users SET full_name = ?, email = ?, phone = ?, bio = ?, website = ?, location = ?, email_verified = ? WHERE id = ?");
            if ($stmt->execute([$full_name, $email, $phone, $bio, $website, $location, $email_verified ?? $user['email_verified'], $user_id])) {
                $success = t('profile_updated');
                logActivity('profile_updated', 'user', $user_id, 'Profile updated');
                
                // Session'ı güncelle
                $_SESSION['user_fullname'] = $full_name;
                
                // Kullanıcı bilgilerini yeniden yükle
                $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
                $stmt->execute([$user_id]);
                $user = $stmt->fetch();
            } else {
                $error = t('profile_update_error');
            }
        }
    } elseif (isset($_POST['change_password'])) {
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];
        
        if (!password_verify($current_password, $user['password'])) {
            $error = t('profile_wrong_password');
        } elseif ($new_password !== $confirm_password) {
            $error = t('profile_password_mismatch');
        } elseif (strlen($new_password) < 6) {
            $error = t('profile_password_short');
        } else {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
            if ($stmt->execute([$hashed_password, $user_id])) {
                $success = t('profile_password_changed');
                logActivity('password_changed', 'user', $user_id, 'Password changed');
            } else {
                $error = t('profile_password_error');
            }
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
            max-width: 800px;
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
            background: #667eea;
            color: white;
        }
        
        .btn-primary:hover {
            background: #5568d3;
        }
        
        .btn-danger {
            background: #ef4444;
            color: white;
        }
        
        .btn-danger:hover {
            background: #dc2626;
        }
        
        .card {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        
        .card h2 {
            color: #333;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f0f0f0;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #555;
            font-weight: 600;
        }
        
        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 12px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 1em;
            transition: border-color 0.3s;
        }
        
        .form-group input:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #667eea;
        }
        
        .form-group textarea {
            resize: vertical;
            min-height: 100px;
        }
        
        .alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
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
        
        .btn-submit {
            background: #667eea;
            color: white;
            padding: 12px 30px;
            border: none;
            border-radius: 8px;
            font-size: 1em;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .btn-submit:hover {
            background: #5568d3;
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
                <i class="bi bi-exclamation-triangle"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>
        
        <!-- Profil Bilgileri -->
        <div class="card">
            <h2><i class="bi bi-person"></i> <?php echo t('profile_personal_info'); ?></h2>
            <form method="POST">
                <input type="hidden" name="update_profile" value="1">
                
                <div class="form-group">
                    <label><?php echo t('profile_full_name'); ?></label>
                    <input type="text" name="full_name" value="<?php echo htmlspecialchars($user['full_name'] ?? ''); ?>" required>
                </div>
                
                <div class="form-group">
                    <label><?php echo t('profile_email'); ?></label>
                    <input type="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label><?php echo t('profile_phone'); ?></label>
                    <input type="tel" name="phone" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>">
                </div>
                
                <div class="form-group">
                    <label><?php echo t('profile_bio'); ?></label>
                    <textarea name="bio"><?php echo htmlspecialchars($user['bio'] ?? ''); ?></textarea>
                </div>
                
                <div class="form-group">
                    <label><?php echo t('profile_website'); ?></label>
                    <input type="url" name="website" value="<?php echo htmlspecialchars($user['website'] ?? ''); ?>" placeholder="https://">
                </div>
                
                <div class="form-group">
                    <label><?php echo t('profile_location'); ?></label>
                    <input type="text" name="location" value="<?php echo htmlspecialchars($user['location'] ?? ''); ?>">
                </div>
                
                <button type="submit" class="btn-submit">
                    <i class="bi bi-save"></i> <?php echo t('common_save'); ?>
                </button>
            </form>
        </div>
        
        <!-- Şifre Değiştirme -->
        <div class="card">
            <h2><i class="bi bi-lock"></i> <?php echo t('profile_change_password'); ?></h2>
            <form method="POST">
                <input type="hidden" name="change_password" value="1">
                
                <div class="form-group">
                    <label><?php echo t('profile_current_password'); ?></label>
                    <input type="password" name="current_password" required>
                </div>
                
                <div class="form-group">
                    <label><?php echo t('profile_new_password'); ?></label>
                    <input type="password" name="new_password" required minlength="6">
                </div>
                
                <div class="form-group">
                    <label><?php echo t('profile_confirm_password'); ?></label>
                    <input type="password" name="confirm_password" required minlength="6">
                </div>
                
                <button type="submit" class="btn-submit">
                    <i class="bi bi-key"></i> <?php echo t('profile_change_password'); ?>
                </button>
            </form>
        </div>
    </div>
<?php require_once 'includes/footer.php'; ?>

