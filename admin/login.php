<?php
require_once '../config.php';
require_once '../includes/languages.php';

// Dil ayarla
$current_lang = getCurrentLanguage();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = clean($_POST['username']);
    $password = $_POST['password'];
    $ip_address = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    
    // Rate limiting kontrolü
    if (function_exists('checkRateLimit')) {
        $identifier = $ip_address . '_admin_' . $username;
        if (!checkRateLimit($identifier, 'admin_login', 5, 900)) { // 5 deneme, 15 dakika kilit
            $error = t('login_rate_limit');
        }
    }
    
    if (empty($error)) {
        $stmt = $pdo->prepare("SELECT * FROM admins WHERE username = ?");
        $stmt->execute([$username]);
        $admin = $stmt->fetch();
        
        if ($admin && password_verify($password, $admin['password'])) {
            // Başarılı giriş - rate limit kaydını temizle
            if (function_exists('checkRateLimit')) {
                $identifier = $ip_address . '_admin_' . $username;
                try {
                    $stmt = $pdo->prepare("DELETE FROM rate_limits WHERE identifier = ? AND action = 'admin_login'");
                    $stmt->execute([$identifier]);
                } catch(PDOException $e) {
                    // Sessizce devam et
                }
            }
            
            $_SESSION['admin_id'] = $admin['id'];
            $_SESSION['admin_username'] = $admin['username'];
            
            // Activity log
            if (function_exists('logActivity')) {
                logActivity('login', 'admin', $admin['id'], "Admin logged in");
            }
            
            redirect('dashboard.php');
        } else {
            $error = t('admin_login_error');
            // Başarısız giriş - rate limit kaydı oluştur
            if (function_exists('checkRateLimit')) {
                $identifier = $ip_address . '_admin_' . $username;
                checkRateLimit($identifier, 'admin_login', 5, 900); // Kayıt oluştur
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
    <title><?php echo t('admin_login_title'); ?> - <?php echo getSiteSetting('site_name', 'Kartvizit Sistemi'); ?></title>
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
        
        .info {
            text-align: center;
            margin-top: 20px;
            padding: 15px;
            background: #f0f9ff;
            border-radius: 8px;
            font-size: 0.9em;
            color: #666;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="logo">
            <i class="bi bi-shield-lock"></i>
            <h1><?php echo getSiteSetting('site_name', 'Kartvizit Sistemi'); ?></h1>
            <p><?php echo t('admin_login_title'); ?></p>
        </div>
        
        <?php if ($error): ?>
            <div class="error"><i class="bi bi-exclamation-circle"></i> <?php echo $error; ?></div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="form-group">
                <label for="username"><i class="bi bi-person"></i> <?php echo t('admin_login_username'); ?></label>
                <input type="text" id="username" name="username" required autofocus>
            </div>
            
            <div class="form-group">
                <label for="password"><i class="bi bi-lock"></i> <?php echo t('admin_login_password'); ?></label>
                <input type="password" id="password" name="password" required>
            </div>
            
            <button type="submit" class="btn">
                <i class="bi bi-box-arrow-in-right"></i> <?php echo t('admin_login_button'); ?>
            </button>
        </form>
        
        <div class="info">
            <strong><?php echo t('admin_login_info'); ?></strong><br>
            <?php echo t('admin_login_username_label'); ?> admin<br>
            <?php echo t('admin_login_password_label'); ?> admin123
        </div>
    </div>
</body>
</html>
