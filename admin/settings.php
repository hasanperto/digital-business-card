<?php
require_once '../config.php';
require_once '../includes/languages.php';

// Dil ayarla
$current_lang = getCurrentLanguage();

if (!isLoggedIn()) {
    redirect('login.php');
}

$page_title = t('admin_site_settings');
$success = '';
$error = '';

// Form gönderildi
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Dosya yüklemeleri
        $upload_fields = ['site_logo', 'site_favicon'];
        foreach ($upload_fields as $field) {
            if (isset($_FILES[$field]) && $_FILES[$field]['error'] === 0) {
                $allowed = ['jpg', 'jpeg', 'png', 'gif', 'ico'];
                $filename = $_FILES[$field]['name'];
                $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
                
                if (in_array($ext, $allowed)) {
                    // Eski dosyayı sil
                    $old_file = getSiteSetting($field);
                    if ($old_file && file_exists('../uploads/' . $old_file)) {
                        unlink('../uploads/' . $old_file);
                    }
                    
                    $new_filename = $field . '_' . time() . '.' . $ext;
                    move_uploaded_file($_FILES[$field]['tmp_name'], '../uploads/' . $new_filename);
                    $_POST[$field] = $new_filename;
                }
            } else {
                // Dosya yüklenmemişse mevcut değeri koru
                $_POST[$field] = getSiteSetting($field);
            }
        }
        
        // Tüm ayarları güncelle
        foreach ($_POST as $key => $value) {
            if ($key !== 'submit') {
                updateSiteSetting($key, clean($value));
            }
        }
        
        $success = 'Site ayarları başarıyla güncellendi!';
    } catch (Exception $e) {
        $error = 'Ayarlar güncellenirken hata oluştu: ' . $e->getMessage();
    }
}

// Mevcut ayarları yükle
$settings = [
    'site_name' => getSiteSetting('site_name'),
    'site_title' => getSiteSetting('site_title'),
    'site_description' => getSiteSetting('site_description'),
    'site_keywords' => getSiteSetting('site_keywords'),
    'site_logo' => getSiteSetting('site_logo'),
    'site_favicon' => getSiteSetting('site_favicon'),
    'footer_text' => getSiteSetting('footer_text'),
    'contact_email' => getSiteSetting('contact_email'),
    'contact_phone' => getSiteSetting('contact_phone'),
    'social_facebook' => getSiteSetting('social_facebook'),
    'social_twitter' => getSiteSetting('social_twitter'),
    'social_instagram' => getSiteSetting('social_instagram'),
    'social_linkedin' => getSiteSetting('social_linkedin'),
    'google_analytics' => getSiteSetting('google_analytics'),
    'maintenance_mode' => getSiteSetting('maintenance_mode'),
    'allow_registration' => getSiteSetting('allow_registration'),
];

require_once 'includes/header.php';
?>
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
        
        .btn-white {
            background: white;
            color: #667eea;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 40px 20px;
        }
        
        .settings-card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }
        
        .settings-title {
            font-size: 1.5em;
            color: #333;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #e2e8f0;
        }
        
        .form-group {
            margin-bottom: 25px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-weight: 600;
            font-size: 0.95em;
        }
        
        .form-group label i {
            color: #667eea;
            margin-right: 8px;
            width: 20px;
        }
        
        .form-group input,
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            font-size: 1em;
            font-family: inherit;
            transition: border-color 0.3s;
        }
        
        .form-group textarea {
            min-height: 100px;
            resize: vertical;
        }
        
        .form-group input:focus,
        .form-group textarea:focus,
        .form-group select:focus {
            outline: none;
            border-color: #667eea;
        }
        
        .form-group small {
            display: block;
            margin-top: 5px;
            color: #666;
            font-size: 0.85em;
        }
        
        .current-image {
            max-width: 200px;
            margin-top: 10px;
            border-radius: 8px;
            border: 2px solid #e2e8f0;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
        }
        
        .btn-submit {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            width: 100%;
            padding: 15px;
            border: none;
            border-radius: 10px;
            font-size: 1.1em;
            font-weight: 600;
            cursor: pointer;
            margin-top: 20px;
        }
        
        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }
        
        .success {
            background: #d1fae5;
            color: #065f46;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .error {
            background: #fee;
            color: #c33;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .toggle-switch {
            position: relative;
            display: inline-block;
            width: 60px;
            height: 34px;
        }
        
        .toggle-switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }
        
        .slider {
            position: absolute;
            cursor: pointer;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: #ccc;
            transition: .4s;
            border-radius: 34px;
        }
        
        .slider:before {
            position: absolute;
            content: "";
            height: 26px;
            width: 26px;
            left: 4px;
            bottom: 4px;
            background-color: white;
            transition: .4s;
            border-radius: 50%;
        }
        
        input:checked + .slider {
            background-color: #10b981;
        }
        
        input:checked + .slider:before {
            transform: translateX(26px);
        }
    </style>
</head>
<body>
    <div class="header">
        <h1><i class="fas fa-cog"></i> Site Ayarları</h1>
        <a href="dashboard.php" class="btn btn-white">
            <i class="fas fa-arrow-left"></i> Dashboard'a Dön
        </a>
    </div>
    
    <div class="container">
        <?php if ($success): ?>
            <div class="success">
                <i class="fas fa-check-circle"></i> <?php echo $success; ?>
            </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="error">
                <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>
        
        <form method="POST" enctype="multipart/form-data">
            <!-- Genel Ayarlar -->
            <div class="settings-card">
                <h2 class="settings-title"><i class="fas fa-info-circle"></i> Genel Ayarlar</h2>
                
                <div class="form-group">
                    <label for="site_name"><i class="fas fa-globe"></i> Site Adı</label>
                    <input type="text" id="site_name" name="site_name" value="<?php echo htmlspecialchars($settings['site_name']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="site_title"><i class="fas fa-heading"></i> Site Başlığı (SEO)</label>
                    <input type="text" id="site_title" name="site_title" value="<?php echo htmlspecialchars($settings['site_title']); ?>" required>
                    <small>Tarayıcı sekmesinde ve arama motorlarında görünür</small>
                </div>
                
                <div class="form-group">
                    <label for="site_description"><i class="fas fa-align-left"></i> Site Açıklaması (Meta)</label>
                    <textarea id="site_description" name="site_description" required><?php echo htmlspecialchars($settings['site_description']); ?></textarea>
                    <small>Arama motorlarında görünecek açıklama (150-160 karakter ideal)</small>
                </div>
                
                <div class="form-group">
                    <label for="site_keywords"><i class="fas fa-tags"></i> Anahtar Kelimeler (Keywords)</label>
                    <input type="text" id="site_keywords" name="site_keywords" value="<?php echo htmlspecialchars($settings['site_keywords']); ?>">
                    <small>Virgülle ayırarak yazın (örn: dijital kartvizit, online kartvizit)</small>
                </div>
            </div>
            
            <!-- Görsel Ayarlar -->
            <div class="settings-card">
                <h2 class="settings-title"><i class="fas fa-images"></i> Görsel Ayarlar</h2>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="site_logo"><i class="fas fa-image"></i> Site Logosu</label>
                        <input type="file" id="site_logo" name="site_logo" accept="image/*">
                        <?php if ($settings['site_logo']): ?>
                            <img src="../uploads/<?php echo $settings['site_logo']; ?>" alt="Logo" class="current-image">
                        <?php endif; ?>
                    </div>
                    
                    <div class="form-group">
                        <label for="site_favicon"><i class="fas fa-star"></i> Favicon (16x16px)</label>
                        <input type="file" id="site_favicon" name="site_favicon" accept="image/*">
                        <?php if ($settings['site_favicon']): ?>
                            <img src="../uploads/<?php echo $settings['site_favicon']; ?>" alt="Favicon" class="current-image">
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <!-- İletişim Bilgileri -->
            <div class="settings-card">
                <h2 class="settings-title"><i class="fas fa-address-book"></i> İletişim Bilgileri</h2>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="contact_email"><i class="fas fa-envelope"></i> E-posta Adresi</label>
                        <input type="email" id="contact_email" name="contact_email" value="<?php echo htmlspecialchars($settings['contact_email']); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="contact_phone"><i class="fas fa-phone"></i> Telefon</label>
                        <input type="text" id="contact_phone" name="contact_phone" value="<?php echo htmlspecialchars($settings['contact_phone']); ?>">
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="footer_text"><i class="fas fa-copyright"></i> Footer Metni</label>
                    <input type="text" id="footer_text" name="footer_text" value="<?php echo htmlspecialchars($settings['footer_text']); ?>">
                </div>
            </div>
            
            <!-- Sosyal Medya -->
            <div class="settings-card">
                <h2 class="settings-title"><i class="fas fa-share-alt"></i> Sosyal Medya Linkleri</h2>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="social_facebook"><i class="fab fa-facebook"></i> Facebook</label>
                        <input type="url" id="social_facebook" name="social_facebook" value="<?php echo htmlspecialchars($settings['social_facebook']); ?>" placeholder="https://facebook.com/...">
                    </div>
                    
                    <div class="form-group">
                        <label for="social_twitter"><i class="fab fa-twitter"></i> Twitter</label>
                        <input type="url" id="social_twitter" name="social_twitter" value="<?php echo htmlspecialchars($settings['social_twitter']); ?>" placeholder="https://twitter.com/...">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="social_instagram"><i class="fab fa-instagram"></i> Instagram</label>
                        <input type="url" id="social_instagram" name="social_instagram" value="<?php echo htmlspecialchars($settings['social_instagram']); ?>" placeholder="https://instagram.com/...">
                    </div>
                    
                    <div class="form-group">
                        <label for="social_linkedin"><i class="fab fa-linkedin"></i> LinkedIn</label>
                        <input type="url" id="social_linkedin" name="social_linkedin" value="<?php echo htmlspecialchars($settings['social_linkedin']); ?>" placeholder="https://linkedin.com/...">
                    </div>
                </div>
            </div>
            
            <!-- SEO & Analytics -->
            <div class="settings-card">
                <h2 class="settings-title"><i class="fas fa-chart-line"></i> SEO & Analytics</h2>
                
                <div class="form-group">
                    <label for="google_analytics"><i class="fab fa-google"></i> Google Analytics Kodu</label>
                    <textarea id="google_analytics" name="google_analytics" placeholder="<!-- Google Analytics kodu buraya -->"><?php echo htmlspecialchars($settings['google_analytics']); ?></textarea>
                    <small>Google Analytics tracking kodunu buraya yapıştırın</small>
                </div>
            </div>
            
            <!-- Sistem Ayarları -->
            <div class="settings-card">
                <h2 class="settings-title"><i class="fas fa-sliders-h"></i> Sistem Ayarları</h2>
                
                <div class="form-group">
                    <label>
                        <i class="fas fa-user-plus"></i> Kullanıcı Kaydına İzin Ver
                    </label>
                    <label class="toggle-switch">
                        <input type="checkbox" name="allow_registration" value="1" <?php echo $settings['allow_registration'] == '1' ? 'checked' : ''; ?>>
                        <span class="slider"></span>
                    </label>
                    <small>Kapalıysa yeni kullanıcılar kayıt olamaz</small>
                </div>
                
                <div class="form-group">
                    <label>
                        <i class="fas fa-wrench"></i> Bakım Modu
                    </label>
                    <label class="toggle-switch">
                        <input type="checkbox" name="maintenance_mode" value="1" <?php echo $settings['maintenance_mode'] == '1' ? 'checked' : ''; ?>>
                        <span class="slider"></span>
                    </label>
                    <small>Açıksa site ziyaretçilere kapalı görünür (sadece adminler erişebilir)</small>
                </div>
            </div>
            
            <button type="submit" name="submit" class="btn-submit">
                <i class="fas fa-save"></i> Ayarları Kaydet
            </button>
        </form>
    </div>
</body>
</html>

