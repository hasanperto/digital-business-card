<?php
require_once '../config.php';
require_once '../includes/languages.php';

// Dil ayarla
$current_lang = getCurrentLanguage();

if (!isUserLoggedIn()) {
    redirect('login.php');
}

$card_id = $_GET['id'] ?? 0;
$user_id = $_SESSION['user_id'];

// Kartın sahibini kontrol et
if (!isCardOwner($card_id, $user_id)) {
    redirect('dashboard.php');
}

// Kartı getir
$stmt = $pdo->prepare("SELECT * FROM cards WHERE id = ?");
$stmt->execute([$card_id]);
$card = $stmt->fetch();

if (!$card) {
    redirect('dashboard.php');
}

// QR ayarlarını getir
$stmt = $pdo->prepare("SELECT * FROM qr_settings WHERE card_id = ?");
$stmt->execute([$card_id]);
$qr_settings = $stmt->fetch();

// Varsayılan ayarlar
$defaults = [
    'foreground_color' => '#000000',
    'background_color' => '#FFFFFF',
    'size' => 300,
    'margin' => 2,
    'ecc_level' => 'M',
    'logo_enabled' => 0,
    'logo_size' => 60
];

if (!$qr_settings) {
    $qr_settings = $defaults;
}

$error = '';
$success = '';
$page_title = t('qr_settings_title');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $foreground_color = $_POST['foreground_color'] ?? '#000000';
    $background_color = $_POST['background_color'] ?? '#FFFFFF';
    $size = intval($_POST['size'] ?? 300);
    $margin = intval($_POST['margin'] ?? 2);
    $ecc_level = $_POST['ecc_level'] ?? 'M';
    $logo_enabled = isset($_POST['logo_enabled']) ? 1 : 0;
    $logo_size = intval($_POST['logo_size'] ?? 60);
    
    // Validasyon
    if ($size < 100 || $size > 1000) {
        $error = t('qr_error_size');
    } elseif ($margin < 0 || $margin > 10) {
        $error = t('qr_error_margin');
    } elseif (!in_array($ecc_level, ['L', 'M', 'Q', 'H'])) {
        $error = t('qr_error_ecc');
    } else {
        // QR ayarlarını kaydet veya güncelle
        if ($qr_settings && isset($qr_settings['id'])) {
            $stmt = $pdo->prepare("UPDATE qr_settings SET foreground_color = ?, background_color = ?, size = ?, margin = ?, ecc_level = ?, logo_enabled = ?, logo_size = ? WHERE card_id = ?");
            $stmt->execute([$foreground_color, $background_color, $size, $margin, $ecc_level, $logo_enabled, $logo_size, $card_id]);
        } else {
            $stmt = $pdo->prepare("INSERT INTO qr_settings (card_id, foreground_color, background_color, size, margin, ecc_level, logo_enabled, logo_size) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$card_id, $foreground_color, $background_color, $size, $margin, $ecc_level, $logo_enabled, $logo_size]);
        }
        
        $success = t('qr_success');
        
        // Ayarları yeniden yükle
        $stmt = $pdo->prepare("SELECT * FROM qr_settings WHERE card_id = ?");
        $stmt->execute([$card_id]);
        $qr_settings = $stmt->fetch();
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
            max-width: 1000px;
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
        }
        
        .form-group input,
        .form-group select {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            font-size: 1em;
            font-family: inherit;
        }
        
        .form-group input[type="color"] {
            width: 80px;
            height: 50px;
            padding: 5px;
            cursor: pointer;
        }
        
        .form-group input[type="range"] {
            width: 100%;
        }
        
        .form-group input[type="checkbox"] {
            width: auto;
            margin-right: 10px;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
        }
        
        .color-preview {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-top: 10px;
        }
        
        .color-box {
            width: 50px;
            height: 50px;
            border-radius: 8px;
            border: 2px solid #e2e8f0;
        }
        
        .qr-preview {
            text-align: center;
            padding: 30px;
            background: #f9fafb;
            border-radius: 10px;
            margin-top: 20px;
        }
        
        .qr-preview canvas {
            max-width: 100%;
            border-radius: 10px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
            display: block;
            margin: 0 auto;
            background: white;
        }
        
        .qr-preview img {
            max-width: 100%;
            border-radius: 10px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
        }
        
        .qr-loading {
            text-align: center;
            padding: 20px;
            color: #666;
        }
        
        .error {
            background: #fee;
            color: #c33;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        
        .success {
            background: #d1fae5;
            color: #065f46;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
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
            box-shadow: 0 4px 8px rgba(0,0,0,0.2);
        }
        
        .range-value {
            display: inline-block;
            margin-left: 10px;
            font-weight: 600;
            color: #667eea;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1><i class="bi bi-qr-code"></i> <?php echo t('qr_title'); ?></h1>
        <a href="dashboard.php" class="btn btn-white">
            <i class="bi bi-arrow-left"></i> <?php echo t('qr_back'); ?>
        </a>
    </div>
    
    <div class="container">
        <div class="settings-card">
            <?php if ($error): ?>
                <div class="error"><i class="bi bi-exclamation-circle"></i> <?php echo $error; ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="success"><i class="bi bi-check-circle"></i> <?php echo $success; ?></div>
            <?php endif; ?>
            
            <h2 class="settings-title"><?php echo htmlspecialchars($card['name']); ?> - <?php echo t('qr_title'); ?></h2>
            
            <form method="POST" id="qrForm">
                <div class="form-row">
                    <div class="form-group">
                        <label for="foreground_color"><i class="bi bi-palette"></i> <?php echo t('qr_foreground_color'); ?></label>
                        <div class="color-preview">
                            <input type="color" id="foreground_color" name="foreground_color" value="<?php echo htmlspecialchars($qr_settings['foreground_color'] ?? $defaults['foreground_color']); ?>">
                            <div class="color-box" id="fgPreview" style="background: <?php echo htmlspecialchars($qr_settings['foreground_color'] ?? $defaults['foreground_color']); ?>;"></div>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="background_color"><i class="bi bi-palette-fill"></i> <?php echo t('qr_background_color'); ?></label>
                        <div class="color-preview">
                            <input type="color" id="background_color" name="background_color" value="<?php echo htmlspecialchars($qr_settings['background_color'] ?? $defaults['background_color']); ?>">
                            <div class="color-box" id="bgPreview" style="background: <?php echo htmlspecialchars($qr_settings['background_color'] ?? $defaults['background_color']); ?>;"></div>
                        </div>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="size">
                            <i class="bi bi-arrows-fullscreen"></i> <?php echo t('qr_size'); ?> (px)
                            <span class="range-value" id="sizeValue"><?php echo htmlspecialchars($qr_settings['size'] ?? $defaults['size']); ?></span>
                        </label>
                        <input type="range" id="size" name="size" min="100" max="1000" step="50" value="<?php echo htmlspecialchars($qr_settings['size'] ?? $defaults['size']); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="margin">
                            <i class="bi bi-border"></i> <?php echo t('qr_margin'); ?>
                            <span class="range-value" id="marginValue"><?php echo htmlspecialchars($qr_settings['margin'] ?? $defaults['margin']); ?></span>
                        </label>
                        <input type="range" id="margin" name="margin" min="0" max="10" step="1" value="<?php echo htmlspecialchars($qr_settings['margin'] ?? $defaults['margin']); ?>">
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="ecc_level"><i class="bi bi-shield-check"></i> <?php echo t('qr_ecc_level'); ?></label>
                    <select id="ecc_level" name="ecc_level">
                        <option value="L" <?php echo ($qr_settings['ecc_level'] ?? $defaults['ecc_level']) === 'L' ? 'selected' : ''; ?>>L - Düşük (~7%)</option>
                        <option value="M" <?php echo ($qr_settings['ecc_level'] ?? $defaults['ecc_level']) === 'M' ? 'selected' : ''; ?>>M - Orta (~15%)</option>
                        <option value="Q" <?php echo ($qr_settings['ecc_level'] ?? $defaults['ecc_level']) === 'Q' ? 'selected' : ''; ?>>Q - Yüksek (~25%)</option>
                        <option value="H" <?php echo ($qr_settings['ecc_level'] ?? $defaults['ecc_level']) === 'H' ? 'selected' : ''; ?>>H - Çok Yüksek (~30%)</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>
                        <input type="checkbox" id="logo_enabled" name="logo_enabled" <?php echo ($qr_settings['logo_enabled'] ?? $defaults['logo_enabled']) ? 'checked' : ''; ?>>
                        <i class="bi bi-image"></i> <?php echo t('qr_logo_enabled'); ?>
                    </label>
                </div>
                
                <div class="form-group" id="logoSizeGroup" style="<?php echo ($qr_settings['logo_enabled'] ?? $defaults['logo_enabled']) ? '' : 'display: none;'; ?>">
                    <label for="logo_size">
                        <i class="bi bi-arrows-angle-contract"></i> <?php echo t('qr_logo_size'); ?> (%)
                        <span class="range-value" id="logoSizeValue"><?php echo htmlspecialchars($qr_settings['logo_size'] ?? $defaults['logo_size']); ?></span>
                    </label>
                    <input type="range" id="logo_size" name="logo_size" min="20" max="80" step="5" value="<?php echo htmlspecialchars($qr_settings['logo_size'] ?? $defaults['logo_size']); ?>">
                </div>
                
                <div class="qr-preview">
                    <h3 style="margin-bottom: 20px; color: #333;"><?php echo t('qr_preview'); ?></h3>
                    <div id="qrLoading" class="qr-loading">
                        <i class="bi bi-hourglass-split"></i> QR kod oluşturuluyor...
                    </div>
                    <div id="qrPreview" style="text-align: center; min-height: 300px;"></div>
                </div>
                
                <button type="submit" class="btn-submit">
                    <i class="bi bi-save"></i> <?php echo t('qr_save'); ?>
                </button>
            </form>
        </div>
    </div>
    
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <script>
        function updateSizeValue() {
            document.getElementById('sizeValue').textContent = document.getElementById('size').value;
        }
        
        function updateMarginValue() {
            document.getElementById('marginValue').textContent = document.getElementById('margin').value;
        }
        
        function updateLogoSizeValue() {
            document.getElementById('logoSizeValue').textContent = document.getElementById('logo_size').value;
        }
        
        function updatePreview() {
            const fgColor = document.getElementById('foreground_color').value;
            const bgColor = document.getElementById('background_color').value;
            const size = parseInt(document.getElementById('size').value);
            const margin = parseInt(document.getElementById('margin').value);
            const ecc = document.getElementById('ecc_level').value;
            const logoEnabled = document.getElementById('logo_enabled').checked;
            const logoSize = parseInt(document.getElementById('logo_size').value);
            
            // Renk önizlemelerini güncelle
            document.getElementById('fgPreview').style.background = fgColor;
            document.getElementById('bgPreview').style.background = bgColor;
            
            // QR kod URL'i
            const qrUrl = '<?php echo SITE_URL; ?>/<?php echo $card['slug']; ?>';
            
            // QR kod oluştur
            const previewContainer = document.getElementById('qrPreview');
            
            if (typeof QRCode === 'undefined') {
                console.error('QRCode kütüphanesi yüklenemedi');
                const loadingDiv = document.getElementById('qrLoading');
                if (loadingDiv) {
                    loadingDiv.style.display = 'none';
                }
                let errorDiv = previewContainer.querySelector('.error');
                if (!errorDiv) {
                    errorDiv = document.createElement('div');
                    errorDiv.className = 'error';
                    previewContainer.appendChild(errorDiv);
                }
                errorDiv.innerHTML = '<i class="bi bi-exclamation-circle"></i> QR kod kütüphanesi yüklenemedi. Sayfayı yenileyin.';
                return;
            }
            
            // Loading mesajını göster
            const loadingDiv = document.getElementById('qrLoading');
            if (loadingDiv) {
                loadingDiv.style.display = 'block';
            }
            
            // Eski QR kod container'ı temizle
            const oldContainer = previewContainer.querySelector('#qrCodeContainer');
            if (oldContainer) {
                oldContainer.remove();
            }
            
            // Yeni container oluştur
            const qrContainer = document.createElement('div');
            qrContainer.id = 'qrCodeContainer';
            qrContainer.style.width = size + 'px';
            qrContainer.style.height = size + 'px';
            qrContainer.style.margin = '0 auto';
            previewContainer.appendChild(qrContainer);
            
            // ECC seviyesini map et
            const eccLevelMap = {
                'L': QRCode.CorrectLevel.L,
                'M': QRCode.CorrectLevel.M,
                'Q': QRCode.CorrectLevel.Q,
                'H': QRCode.CorrectLevel.H
            };
            
            try {
                // QR kod oluştur
                const qrcode = new QRCode(qrContainer, {
                    text: qrUrl,
                    width: size,
                    height: size,
                    colorDark: fgColor,
                    colorLight: bgColor,
                    correctLevel: eccLevelMap[ecc] || QRCode.CorrectLevel.M
                });
                
                // Loading mesajını gizle
                if (loadingDiv) {
                    loadingDiv.style.display = 'none';
                }
                
                // Hata div'ini temizle
                const errorDiv = previewContainer.querySelector('.error');
                if (errorDiv) {
                    errorDiv.remove();
                }
                
                // Logo ekleme
                if (logoEnabled && '<?php echo !empty($card['photo']) ? $card['photo'] : ''; ?>') {
                    setTimeout(function() {
                        const imgElement = qrContainer.querySelector('img');
                        if (imgElement) {
                            const logoUrl = '../uploads/<?php echo !empty($card['photo']) ? $card['photo'] : ''; ?>';
                            const img = new Image();
                            img.crossOrigin = 'anonymous';
                            
                            img.onload = function() {
                                const canvas = document.createElement('canvas');
                                canvas.width = size;
                                canvas.height = size;
                                const ctx = canvas.getContext('2d');
                                
                                // QR kod görselini canvas'a çiz
                                ctx.drawImage(imgElement, 0, 0, size, size);
                                
                                // Logo ekle
                                const logoSizePx = (size * logoSize) / 100;
                                const logoRatio = img.width / img.height;
                                let logoWidth, logoHeight;
                                
                                if (img.width > img.height) {
                                    logoWidth = logoSizePx;
                                    logoHeight = logoSizePx / logoRatio;
                                } else {
                                    logoHeight = logoSizePx;
                                    logoWidth = logoSizePx * logoRatio;
                                }
                                
                                const x = (size - logoWidth) / 2;
                                const y = (size - logoHeight) / 2;
                                
                                // Beyaz arka plan ekle
                                const whiteBgSize = logoSizePx * 1.2;
                                const whiteBgX = (size - whiteBgSize) / 2;
                                const whiteBgY = (size - whiteBgSize) / 2;
                                
                                ctx.fillStyle = '#FFFFFF';
                                ctx.fillRect(whiteBgX, whiteBgY, whiteBgSize, whiteBgSize);
                                
                                // Logo'yu çiz
                                ctx.drawImage(img, x, y, logoWidth, logoHeight);
                                
                                // Canvas'ı img'e dönüştür
                                imgElement.src = canvas.toDataURL();
                            };
                            
                            img.onerror = function() {
                                console.error('Logo yüklenemedi');
                            };
                            
                            img.src = logoUrl;
                        }
                    }, 100);
                }
            } catch (error) {
                console.error('QR Code Error:', error);
                if (loadingDiv) {
                    loadingDiv.style.display = 'none';
                }
                let errorDiv = previewContainer.querySelector('.error');
                if (!errorDiv) {
                    errorDiv = document.createElement('div');
                    errorDiv.className = 'error';
                    previewContainer.appendChild(errorDiv);
                }
                errorDiv.innerHTML = '<i class="bi bi-exclamation-circle"></i> QR kod oluşturulamadı: ' + error.message;
            }
        }
        
        // QRCode kütüphanesinin yüklendiğini kontrol et
        function waitForQRCode(callback, maxAttempts = 50) {
            let attempts = 0;
            function check() {
                if (typeof QRCode !== 'undefined') {
                    callback();
                } else {
                    attempts++;
                    if (attempts < maxAttempts) {
                        setTimeout(check, 100);
                    } else {
                        console.error('QRCode kütüphanesi yüklenemedi (timeout)');
                        const loadingDiv = document.getElementById('qrLoading');
                        if (loadingDiv) {
                            loadingDiv.innerHTML = '<i class="bi bi-exclamation-circle"></i> QR kod kütüphanesi yüklenemedi. İnternet bağlantınızı kontrol edin.';
                        }
                    }
                }
            }
            check();
        }
        
        // Sayfa yüklendiğinde
        document.addEventListener('DOMContentLoaded', function() {
            // QRCode kütüphanesinin yüklenmesini bekle
            waitForQRCode(function() {
                // Event listener'ları ekle
                document.getElementById('foreground_color').addEventListener('input', function() {
                    updatePreview();
                });
                document.getElementById('background_color').addEventListener('input', function() {
                    updatePreview();
                });
                document.getElementById('size').addEventListener('input', function() {
                    updateSizeValue();
                    updatePreview();
                });
                document.getElementById('margin').addEventListener('input', function() {
                    updateMarginValue();
                    updatePreview();
                });
                document.getElementById('ecc_level').addEventListener('change', function() {
                    updatePreview();
                });
                document.getElementById('logo_enabled').addEventListener('change', function() {
                    const logoSizeGroup = document.getElementById('logoSizeGroup');
                    logoSizeGroup.style.display = this.checked ? 'block' : 'none';
                    updatePreview();
                });
                document.getElementById('logo_size').addEventListener('input', function() {
                    updateLogoSizeValue();
                    updatePreview();
                });
                
                updatePreview(); // İlk önizlemeyi göster
            });
        });
    </script>
<?php require_once 'includes/footer.php'; ?>

