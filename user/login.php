<?php
require_once '../config.php';
require_once '../includes/languages.php';

// Dil ayarla
$current_lang = getCurrentLanguage();

// Eğer kullanıcı zaten giriş yapmışsa dashboard'a yönlendir
if (isUserLoggedIn()) {
    redirect('dashboard.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = clean($_POST['username']);
    $password = $_POST['password'];
    $ip_address = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    
    // Rate limiting kontrolü
    if (function_exists('checkRateLimit')) {
        $identifier = $ip_address . '_' . $username;
        if (!checkRateLimit($identifier, 'login', 5, 900)) { // 5 deneme, 15 dakika kilit
            $error = t('login_rate_limit');
        }
    }
    
    if (empty($error)) {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? OR email = ?");
        $stmt->execute([$username, $username]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['password'])) {
            if ($user['status'] === 'active') {
                // Başarılı giriş - rate limit kaydını temizle
                if (function_exists('checkRateLimit')) {
                    $identifier = $ip_address . '_' . $username;
                    try {
                        $stmt = $pdo->prepare("DELETE FROM rate_limits WHERE identifier = ? AND action = 'login'");
                        $stmt->execute([$identifier]);
                    } catch(PDOException $e) {
                        // Sessizce devam et
                    }
                }
                
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_username'] = $user['username'];
                $_SESSION['user_fullname'] = $user['full_name'];
                
                // Activity log
                if (function_exists('logActivity')) {
                    logActivity('login', 'user', $user['id'], "User logged in");
                }
                
                redirect('dashboard.php');
            } else {
                $error = t('login_error_inactive');
            }
        } else {
            $error = t('login_error_credentials');
            // Başarısız giriş - rate limit kaydı oluştur
            if (function_exists('checkRateLimit')) {
                $identifier = $ip_address . '_' . $username;
                checkRateLimit($identifier, 'login', 5, 900); // Kayıt oluştur
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="<?php echo $current_lang; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo t('login_title'); ?> - <?php echo getSiteSetting('site_name', 'Kartvizit Sistemi'); ?></title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .login-container {
            background: white;
            border-radius: 20px;
            padding: 40px;
            width: 100%;
            max-width: 400px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        }
        
        .logo {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .logo i {
            font-size: 4em;
            color: #667eea;
        }
        
        .logo h1 {
            color: #333;
            margin-top: 10px;
            font-size: 1.8em;
        }
        
        .logo p {
            color: #666;
            margin-top: 5px;
            font-size: 0.95em;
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
        
        .form-group input {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            font-size: 1em;
            transition: border-color 0.3s;
        }
        
        .form-group input:focus {
            outline: none;
            border-color: #667eea;
        }
        
        .btn {
            width: 100%;
            padding: 15px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 1.1em;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.3s;
        }
        
        .btn:hover {
            transform: translateY(-2px);
        }
        
        .error {
            background: #fee;
            color: #c33;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: center;
        }
        
        .register-link {
            text-align: center;
            margin-top: 20px;
            padding: 15px;
            background: #f9fafb;
            border-radius: 8px;
            font-size: 0.95em;
        }
        
        .register-link a {
            color: #667eea;
            text-decoration: none;
            font-weight: 600;
        }
        
        .register-link a:hover {
            text-decoration: underline;
        }
        
        .admin-link {
            text-align: center;
            margin-top: 15px;
            font-size: 0.85em;
        }
        
        .admin-link a {
            color: #999;
            text-decoration: none;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="logo">
            <i class="bi bi-credit-card"></i>
            <h1><?php echo getSiteSetting('site_name', 'Kartvizit Sistemi'); ?></h1>
            <p><?php echo t('login_title'); ?></p>
        </div>
        
        <?php if ($error): ?>
            <div class="error"><i class="bi bi-exclamation-circle"></i> <?php echo $error; ?></div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="form-group">
                <label for="username"><i class="bi bi-person"></i> <?php echo t('login_username'); ?></label>
                <input type="text" id="username" name="username" required autofocus>
            </div>
            
            <div class="form-group">
                <label for="password"><i class="bi bi-lock"></i> <?php echo t('login_password'); ?></label>
                <input type="password" id="password" name="password" required>
            </div>
            
            <button type="submit" class="btn">
                <i class="bi bi-box-arrow-in-right"></i> <?php echo t('login_button'); ?>
            </button>
        </form>
        
        <div style="text-align: center; margin-top: 20px;">
            <a href="forgot-password.php" style="color: #667eea; text-decoration: none;">
                <i class="bi bi-question-circle"></i> <?php echo t('login_forgot_password'); ?>
            </a>
        </div>
        
        <div class="register-link">
            <?php echo t('login_no_account'); ?> <a href="register.php"><?php echo t('login_register'); ?></a>
        </div>
        
        <div class="admin-link">
            <a href="../admin/login.php"><i class="bi bi-shield-lock"></i> <?php echo t('login_admin'); ?></a>
        </div>
    </div>
</body>
</html>

