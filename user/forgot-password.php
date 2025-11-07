<?php
require_once '../config.php';
require_once '../includes/languages.php';

$current_lang = getCurrentLanguage();
$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = clean($_POST['email'] ?? '');
    
    if (empty($email)) {
        $error = t('forgot_password_error_empty');
    } else {
        // Kullanıcıyı kontrol et
        $stmt = $pdo->prepare("SELECT id, email FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        
        if ($user) {
            // Rate limiting kontrolü
            $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
            if (checkRateLimit($ip, 'password_reset', 3, 1800)) {
                // Token oluştur
                $token = createPasswordResetToken($email);
                
                if ($token) {
                    // E-posta gönder
                    $reset_url = SITE_URL . '/user/reset-password.php?token=' . $token;
                    $subject = t('forgot_password_email_subject');
                    $message = t('forgot_password_email_message') . '<br><br><a href="' . $reset_url . '">' . $reset_url . '</a>';
                    
                    if (sendEmail($email, $subject, $message)) {
                        $success = t('forgot_password_success');
                        logActivity('password_reset_requested', 'user', $user['id'], 'Password reset requested');
                    } else {
                        $error = t('forgot_password_email_error');
                    }
                } else {
                    $error = t('forgot_password_error');
                }
            } else {
                $error = t('forgot_password_rate_limit');
            }
        } else {
            // Güvenlik için aynı mesajı göster
            $success = t('forgot_password_success');
        }
    }
}
?>
<!DOCTYPE html>
<html lang="<?php echo $current_lang; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo t('forgot_password_title'); ?> - <?php echo getSiteSetting('site_name', 'Kartvizit Sistemi'); ?></title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .card {
            background: white;
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            max-width: 450px;
            width: 100%;
        }
        .card h1 {
            color: #333;
            margin-bottom: 10px;
            text-align: center;
        }
        .card p {
            color: #666;
            margin-bottom: 30px;
            text-align: center;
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
        .form-group input {
            width: 100%;
            padding: 12px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 1em;
        }
        .form-group input:focus {
            outline: none;
            border-color: #667eea;
        }
        .btn {
            width: 100%;
            padding: 12px;
            background: #667eea;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 1em;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }
        .btn:hover {
            background: #5568d3;
        }
        .alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        .alert-success {
            background: #d1fae5;
            color: #065f46;
        }
        .alert-error {
            background: #fee2e2;
            color: #991b1b;
        }
        .back-link {
            text-align: center;
            margin-top: 20px;
        }
        .back-link a {
            color: #667eea;
            text-decoration: none;
        }
    </style>
</head>
<body>
    <div class="card">
        <h1><i class="bi bi-key"></i> <?php echo t('forgot_password_title'); ?></h1>
        <p><?php echo t('forgot_password_description'); ?></p>
        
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
        
        <?php if (!$success): ?>
        <form method="POST">
            <div class="form-group">
                <label><?php echo t('forgot_password_email'); ?></label>
                <input type="email" name="email" required autofocus>
            </div>
            <button type="submit" class="btn">
                <i class="bi bi-send"></i> <?php echo t('forgot_password_submit'); ?>
            </button>
        </form>
        <?php endif; ?>
        
        <div class="back-link">
            <a href="login.php"><i class="bi bi-arrow-left"></i> <?php echo t('forgot_password_back'); ?></a>
        </div>
    </div>
</body>
</html>

