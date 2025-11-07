<?php
require_once '../config.php';
require_once '../includes/languages.php';

// Dil ayarla
$current_lang = getCurrentLanguage();

// Eğer kullanıcı zaten giriş yapmışsa dashboard'a yönlendir
if (isUserLoggedIn()) {
    redirect('dashboard.php');
}

// Kayıt kapalıysa yönlendir
if (getSiteSetting('allow_registration') != '1') {
    redirect('login.php');
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = clean($_POST['username']);
    $email = clean($_POST['email']);
    $full_name = clean($_POST['full_name']);
    $password = $_POST['password'];
    $password_confirm = $_POST['password_confirm'];
    
    // Validasyon
    if (empty($username) || empty($email) || empty($full_name) || empty($password)) {
        $error = t('register_error_empty');
    } elseif ($password !== $password_confirm) {
        $error = t('register_error_password_match');
    } elseif (strlen($password) < 6) {
        $error = t('register_error_password_length');
    } else {
        // Kullanıcı adı kontrolü
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $stmt->execute([$username, $email]);
        
        if ($stmt->fetch()) {
            $error = t('register_error_exists');
        } else {
            // Kullanıcı kaydı
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (username, email, full_name, password) VALUES (?, ?, ?, ?)");
            
            if ($stmt->execute([$username, $email, $full_name, $hashed_password])) {
                $success = t('register_success');
            } else {
                $error = t('register_error');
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
    <title><?php echo t('register_title'); ?> - <?php echo getSiteSetting('site_name', 'Kartvizit Sistemi'); ?></title>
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
        
        .register-container {
            background: white;
            border-radius: 20px;
            padding: 40px;
            width: 100%;
            max-width: 450px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        }
        
        .logo {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .logo i {
            font-size: 3.5em;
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
            font-size: 0.95em;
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
            font-size: 0.95em;
        }
        
        .success {
            background: #d1fae5;
            color: #065f46;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: center;
            font-size: 0.95em;
        }
        
        .login-link {
            text-align: center;
            margin-top: 20px;
            padding: 15px;
            background: #f9fafb;
            border-radius: 8px;
            font-size: 0.95em;
        }
        
        .login-link a {
            color: #667eea;
            text-decoration: none;
            font-weight: 600;
        }
        
        .login-link a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="register-container">
        <div class="logo">
            <i class="bi bi-person-plus"></i>
            <h1><?php echo getSiteSetting('site_name', 'Kartvizit Sistemi'); ?></h1>
            <p><?php echo t('register_title'); ?></p>
        </div>
        
        <?php if ($error): ?>
            <div class="error"><i class="bi bi-exclamation-circle"></i> <?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="success"><i class="bi bi-check-circle"></i> <?php echo $success; ?></div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="form-group">
                <label for="full_name"><i class="bi bi-person"></i> <?php echo t('register_full_name'); ?></label>
                <input type="text" id="full_name" name="full_name" value="<?php echo $_POST['full_name'] ?? ''; ?>" required>
            </div>
            
            <div class="form-group">
                <label for="username"><i class="bi bi-at"></i> <?php echo t('register_username'); ?></label>
                <input type="text" id="username" name="username" value="<?php echo $_POST['username'] ?? ''; ?>" required>
            </div>
            
            <div class="form-group">
                <label for="email"><i class="bi bi-envelope"></i> <?php echo t('register_email'); ?></label>
                <input type="email" id="email" name="email" value="<?php echo $_POST['email'] ?? ''; ?>" required>
            </div>
            
            <div class="form-group">
                <label for="password"><i class="bi bi-lock"></i> <?php echo t('register_password'); ?></label>
                <input type="password" id="password" name="password" required>
            </div>
            
            <div class="form-group">
                <label for="password_confirm"><i class="bi bi-lock"></i> <?php echo t('register_password_confirm'); ?></label>
                <input type="password" id="password_confirm" name="password_confirm" required>
            </div>
            
            <button type="submit" class="btn">
                <i class="bi bi-person-plus"></i> <?php echo t('register_button'); ?>
            </button>
        </form>
        
        <div class="login-link">
            <?php echo t('register_has_account'); ?> <a href="login.php"><?php echo t('register_login'); ?></a>
        </div>
    </div>
</body>
</html>

