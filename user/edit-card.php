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

// Linkleri getir
$stmt = $pdo->prepare("SELECT * FROM links WHERE card_id = ? ORDER BY display_order");
$stmt->execute([$card_id]);
$links = $stmt->fetchAll();

$error = '';
$success = '';
$page_title = t('card_title_edit');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = clean($_POST['name']);
    $title = clean($_POST['title']);
    $bio = clean($_POST['bio']);
    $slug = clean($_POST['slug']);
    $theme = clean($_POST['theme']);
    $status = $_POST['status'];
    
    // Slug kontrolü (kendi kartı hariç)
    $stmt = $pdo->prepare("SELECT id FROM cards WHERE slug = ? AND id != ?");
    $stmt->execute([$slug, $card_id]);
    
    if ($stmt->fetch()) {
        $error = t('card_error_slug_exists');
    } else {
        // Fotoğraf yükleme
        $photo = $card['photo'];
        if (isset($_FILES['photo']) && $_FILES['photo']['error'] === 0) {
            $allowed = ['jpg', 'jpeg', 'png', 'gif'];
            $filename = $_FILES['photo']['name'];
            $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
            
            if (in_array($ext, $allowed)) {
                // Eski fotoğrafı sil
                if ($photo && file_exists('../uploads/' . $photo)) {
                    unlink('../uploads/' . $photo);
                }
                
                $photo = uniqid() . '.' . $ext;
                move_uploaded_file($_FILES['photo']['tmp_name'], '../uploads/' . $photo);
            }
        }
        
        // Kartı güncelle
        $stmt = $pdo->prepare("UPDATE cards SET name = ?, title = ?, bio = ?, slug = ?, photo = ?, theme = ?, status = ? WHERE id = ?");
        
        if ($stmt->execute([$name, $title, $bio, $slug, $photo, $theme, $status, $card_id])) {
            // Eski linkleri sil
            $pdo->prepare("DELETE FROM links WHERE card_id = ?")->execute([$card_id]);
            
            // Yeni linkleri ekle
            if (isset($_POST['links']) && is_array($_POST['links'])) {
                $stmt = $pdo->prepare("INSERT INTO links (card_id, category, platform, title, url, icon, color, display_order) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                
                foreach ($_POST['links'] as $index => $link) {
                    // title_select varsa ve custom değilse, onu title olarak kullan
                    $title = '';
                    if (isset($link['title_select']) && $link['title_select'] !== 'custom' && !empty($link['title_select'])) {
                        $title = $link['title_select'];
                    } elseif (!empty($link['title'])) {
                        $title = $link['title'];
                    }
                    
                    if (!empty($title) && !empty($link['url'])) {
                        $stmt->execute([
                            $card_id,
                            $link['category'],
                            $link['platform'],
                            $title,
                            $link['url'],
                            $link['icon'],
                            $link['color'],
                            $index
                        ]);
                    }
                }
            }
            
            $success = t('card_success_edit');
            
            // Kartı yeniden getir
            $stmt = $pdo->prepare("SELECT * FROM cards WHERE id = ?");
            $stmt->execute([$card_id]);
            $card = $stmt->fetch();
            
            $stmt = $pdo->prepare("SELECT * FROM links WHERE card_id = ? ORDER BY display_order");
            $stmt->execute([$card_id]);
            $links = $stmt->fetchAll();
        } else {
            $error = t('card_error_edit');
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
            max-width: 1000px;
            margin: 0 auto;
            padding: 40px 20px;
        }
        
        .form-card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .form-title {
            font-size: 2em;
            color: #333;
            margin-bottom: 20px;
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
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            font-size: 1em;
            font-family: inherit;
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
        
        .current-photo {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            object-fit: cover;
            margin-top: 10px;
        }
        
        .link-section {
            background: #f9fafb;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        
        .link-item {
            background: white;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 15px;
            border: 1px solid #e2e8f0;
        }
        
        .link-item-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }
        
        .btn-remove {
            background: #ef4444;
            color: white;
            border: none;
            padding: 5px 15px;
            border-radius: 5px;
            cursor: pointer;
        }
        
        .btn-add {
            background: #10b981;
            color: white;
            width: 100%;
            padding: 12px;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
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
        
        .form-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
        }
        /* İkon Seçici Modal */
        .icon-picker-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.7);
            backdrop-filter: blur(5px);
            z-index: 2000;
            align-items: center;
            justify-content: center;
        }
        
        .icon-picker-modal.show {
            display: flex;
        }
        
        .icon-picker-content {
            background: white;
            border-radius: 20px;
            padding: 30px;
            max-width: 700px;
            width: 90%;
            max-height: 85vh;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            animation: slideUp 0.3s ease;
        }
        
        .icon-picker-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        
        .icon-picker-header h3 {
            margin: 0;
            color: #333;
        }
        
        .icon-picker-close {
            background: #ef4444;
            color: white;
            border: none;
            width: 35px;
            height: 35px;
            border-radius: 50%;
            cursor: pointer;
            font-size: 1.2em;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .icon-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(60px, 1fr));
            gap: 15px;
            margin-top: 20px;
            flex: 1;
            overflow-y: auto;
            padding: 10px;
            min-height: 400px;
        }
        
        .icon-grid::-webkit-scrollbar {
            width: 8px;
        }
        
        .icon-grid::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 10px;
        }
        
        .icon-grid::-webkit-scrollbar-thumb {
            background: #667eea;
            border-radius: 10px;
        }
        
        .icon-grid::-webkit-scrollbar-thumb:hover {
            background: #5568d3;
        }
        
        .icon-item {
            width: 60px;
            height: 60px;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            cursor: pointer;
            transition: all 0.3s;
            font-size: 1.5em;
            color: #667eea;
        }
        
        .icon-item:hover {
            background: #f0f4ff;
            border-color: #667eea;
            transform: scale(1.1);
        }
        
        .icon-item.selected {
            background: #667eea;
            color: white;
            border-color: #667eea;
        }
        
        .icon-category-header {
            grid-column: 1 / -1;
            font-weight: 700;
            font-size: 1.1em;
            color: #667eea;
            margin: 20px 0 10px 0;
            padding-bottom: 8px;
            border-bottom: 2px solid #e2e8f0;
        }
        
        .icon-category-header:first-child {
            margin-top: 0;
        }
        
        @keyframes slideUp {
            from {
                transform: translateY(50px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }
    </style>
    <div class="container">
        <div class="form-card">
            <?php if ($error): ?>
                <div class="error"><i class="bi bi-exclamation-circle"></i> <?php echo $error; ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="success"><i class="bi bi-check-circle"></i> <?php echo $success; ?></div>
            <?php endif; ?>
            
            <form method="POST" enctype="multipart/form-data" id="cardForm">
                <h2 class="form-title">Kart Bilgileri</h2>
                
                <div class="form-group">
                    <label for="name"><i class="bi bi-person"></i> Ad Soyad *</label>
                    <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($card['name']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="title"><i class="bi bi-briefcase"></i> Ünvan / Pozisyon *</label>
                    <input type="text" id="title" name="title" value="<?php echo htmlspecialchars($card['title']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="bio"><i class="bi bi-info-circle"></i> Hakkımda / Bio</label>
                    <textarea id="bio" name="bio"><?php echo htmlspecialchars($card['bio']); ?></textarea>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="slug"><i class="bi bi-link-45deg"></i> URL (Slug) *</label>
                        <input type="text" id="slug" name="slug" value="<?php echo htmlspecialchars($card['slug']); ?>" required>
                        <small style="color: #666;">Sadece küçük harf ve tire kullanın</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="theme"><i class="bi bi-palette"></i> Tema</label>
                        <select id="theme" name="theme">
                            <option value="gradient-purple" <?php echo $card['theme'] === 'gradient-purple' ? 'selected' : ''; ?>>Mor</option>
                            <option value="gradient-blue" <?php echo $card['theme'] === 'gradient-blue' ? 'selected' : ''; ?>>Mavi</option>
                            <option value="gradient-green" <?php echo $card['theme'] === 'gradient-green' ? 'selected' : ''; ?>>Yeşil</option>
                            <option value="gradient-red" <?php echo $card['theme'] === 'gradient-red' ? 'selected' : ''; ?>>Kırmızı</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="photo"><i class="bi bi-image"></i> Profil Fotoğrafı</label>
                        <input type="file" id="photo" name="photo" accept="image/*">
                        <?php if ($card['photo']): ?>
                            <img src="../uploads/<?php echo $card['photo']; ?>" alt="Mevcut Fotoğraf" class="current-photo">
                        <?php endif; ?>
                    </div>
                    
                    <div class="form-group">
                        <label for="status"><i class="bi bi-toggle-on"></i> Durum</label>
                        <select id="status" name="status">
                            <option value="active" <?php echo $card['status'] === 'active' ? 'selected' : ''; ?>>Aktif</option>
                            <option value="inactive" <?php echo $card['status'] === 'inactive' ? 'selected' : ''; ?>>Pasif</option>
                        </select>
                    </div>
                </div>
                
                <h2 class="form-title" style="margin-top: 40px;">Linkler</h2>
                
                <div class="link-section" id="linksContainer">
                    <?php foreach ($links as $index => $link): ?>
                    <div class="link-item">
                        <div class="link-item-header">
                            <strong>Link <?php echo $index + 1; ?></strong>
                            <button type="button" class="btn-remove" onclick="this.parentElement.parentElement.remove()">
                                <i class="bi bi-trash"></i> Sil
                            </button>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label>Kategori</label>
                                <select name="links[<?php echo $index; ?>][category]">
                                    <option value="contact" <?php echo $link['category'] === 'contact' ? 'selected' : ''; ?>>İletişim</option>
                                    <option value="social" <?php echo $link['category'] === 'social' ? 'selected' : ''; ?>>Sosyal Medya</option>
                                    <option value="projects" <?php echo $link['category'] === 'projects' ? 'selected' : ''; ?>>Projeler</option>
                                    <option value="portfolio" <?php echo $link['category'] === 'portfolio' ? 'selected' : ''; ?>>Portfolio</option>
                                    <option value="documents" <?php echo $link['category'] === 'documents' ? 'selected' : ''; ?>>Doküman</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Platform</label>
                                <input type="text" name="links[<?php echo $index; ?>][platform]" value="<?php echo htmlspecialchars($link['platform']); ?>">
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label>Başlık</label>
                                <?php 
                                $currentTitle = htmlspecialchars($link['title']);
                                $commonTitles = ['Telefon', 'WhatsApp', 'E-Mail', 'Adresse', 'LinkedIn', 'Instagram', 'Twitter / X', 'Facebook', 'YouTube', 'GitHub', 'GitLab', 'CodePen', 'Stack Overflow', 'Dev.to', 'Website', 'Behance', 'Dribbble', 'Lebenslauf', 'Motivationsschreiben', 'Kontakt speichern'];
                                $isCustom = !in_array($currentTitle, $commonTitles);
                                ?>
                                <select name="links[<?php echo $index; ?>][title_select]" id="title_select_<?php echo $index; ?>" onchange="handleTitleSelect(<?php echo $index; ?>)">
                                    <option value="">Başlık Seçin</option>
                                    <optgroup label="İletişim">
                                        <option value="Telefon" <?php echo $currentTitle === 'Telefon' ? 'selected' : ''; ?>>Telefon</option>
                                        <option value="WhatsApp" <?php echo $currentTitle === 'WhatsApp' ? 'selected' : ''; ?>>WhatsApp</option>
                                        <option value="E-Mail" <?php echo $currentTitle === 'E-Mail' ? 'selected' : ''; ?>>E-Mail</option>
                                        <option value="Adresse" <?php echo $currentTitle === 'Adresse' ? 'selected' : ''; ?>>Adresse</option>
                                    </optgroup>
                                    <optgroup label="Sosyal Medya">
                                        <option value="LinkedIn" <?php echo $currentTitle === 'LinkedIn' ? 'selected' : ''; ?>>LinkedIn</option>
                                        <option value="Instagram" <?php echo $currentTitle === 'Instagram' ? 'selected' : ''; ?>>Instagram</option>
                                        <option value="Twitter / X" <?php echo $currentTitle === 'Twitter / X' ? 'selected' : ''; ?>>Twitter / X</option>
                                        <option value="Facebook" <?php echo $currentTitle === 'Facebook' ? 'selected' : ''; ?>>Facebook</option>
                                        <option value="YouTube" <?php echo $currentTitle === 'YouTube' ? 'selected' : ''; ?>>YouTube</option>
                                    </optgroup>
                                    <optgroup label="Projeler">
                                        <option value="GitHub" <?php echo $currentTitle === 'GitHub' ? 'selected' : ''; ?>>GitHub</option>
                                        <option value="GitLab" <?php echo $currentTitle === 'GitLab' ? 'selected' : ''; ?>>GitLab</option>
                                        <option value="CodePen" <?php echo $currentTitle === 'CodePen' ? 'selected' : ''; ?>>CodePen</option>
                                        <option value="Stack Overflow" <?php echo $currentTitle === 'Stack Overflow' ? 'selected' : ''; ?>>Stack Overflow</option>
                                        <option value="Dev.to" <?php echo $currentTitle === 'Dev.to' ? 'selected' : ''; ?>>Dev.to</option>
                                    </optgroup>
                                    <optgroup label="Portfolio">
                                        <option value="Website" <?php echo $currentTitle === 'Website' ? 'selected' : ''; ?>>Website</option>
                                        <option value="Behance" <?php echo $currentTitle === 'Behance' ? 'selected' : ''; ?>>Behance</option>
                                        <option value="Dribbble" <?php echo $currentTitle === 'Dribbble' ? 'selected' : ''; ?>>Dribbble</option>
                                    </optgroup>
                                    <optgroup label="Doküman">
                                        <option value="Lebenslauf" <?php echo $currentTitle === 'Lebenslauf' ? 'selected' : ''; ?>>Lebenslauf</option>
                                        <option value="Motivationsschreiben" <?php echo $currentTitle === 'Motivationsschreiben' ? 'selected' : ''; ?>>Motivationsschreiben</option>
                                        <option value="Kontakt speichern" <?php echo $currentTitle === 'Kontakt speichern' ? 'selected' : ''; ?>>Kontakt speichern</option>
                                    </optgroup>
                                    <option value="custom" <?php echo $isCustom ? 'selected' : ''; ?>>Özel</option>
                                </select>
                                <input type="text" name="links[<?php echo $index; ?>][title]" id="title_input_<?php echo $index; ?>" value="<?php echo $currentTitle; ?>" placeholder="Özel başlık yazın" style="<?php echo $isCustom ? '' : 'display:none;'; ?> margin-top: 8px;">
                            </div>
                            <div class="form-group">
                                <label>URL</label>
                                <input type="text" name="links[<?php echo $index; ?>][url]" value="<?php echo htmlspecialchars($link['url']); ?>">
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label>İkon</label>
                                <div style="display: flex; gap: 10px; align-items: center;">
                                    <div style="position: relative; flex: 1; display: flex; align-items: center; gap: 10px;">
                                        <?php 
                                        $iconName = str_replace('fa-', 'bi-', $link['icon']);
                                        $colorMap = [
                                            'blue' => 'linear-gradient(135deg, #3b82f6, #2563eb)',
                                            'green' => 'linear-gradient(135deg, #10b981, #059669)',
                                            'red' => 'linear-gradient(135deg, #ef4444, #dc2626)',
                                            'purple' => 'linear-gradient(135deg, #667eea, #764ba2)',
                                            'orange' => 'linear-gradient(135deg, #f97316, #ea580c)',
                                            'whatsapp' => 'linear-gradient(135deg, #25D366, #128C7E)',
                                            'instagram' => 'linear-gradient(135deg, #E4405F, #C13584)',
                                            'linkedin' => 'linear-gradient(135deg, #0077b5, #005885)'
                                        ];
                                        $bgColor = $colorMap[$link['color']] ?? $colorMap['purple'];
                                        ?>
                                        <div id="icon_preview_<?php echo $index; ?>" style="width: 40px; height: 40px; border-radius: 8px; background: <?php echo $bgColor; ?>; display: flex; align-items: center; justify-content: center; color: white; font-size: 1.2rem; flex-shrink: 0;">
                                            <i class="bi <?php echo htmlspecialchars($iconName); ?>"></i>
                                        </div>
                                        <input type="text" name="links[<?php echo $index; ?>][icon]" id="icon_input_<?php echo $index; ?>" value="<?php echo htmlspecialchars($link['icon']); ?>" oninput="updateIconPreview(<?php echo $index; ?>)" style="flex: 1;">
                                    </div>
                                    <button type="button" class="btn-icon-picker" onclick="openIconPicker(<?php echo $index; ?>)" style="padding: 8px 15px; background: #667eea; color: white; border: none; border-radius: 8px; cursor: pointer;">
                                        <i class="bi bi-grid-3x3-gap"></i> Seç
                                    </button>
                                </div>
                            </div>
                            <div class="form-group">
                                <label>Renk</label>
                                <select name="links[<?php echo $index; ?>][color]" onchange="updateIconPreviewColor(<?php echo $index; ?>, this.value)">
                                    <option value="blue" <?php echo $link['color'] === 'blue' ? 'selected' : ''; ?>>Mavi</option>
                                    <option value="green" <?php echo $link['color'] === 'green' ? 'selected' : ''; ?>>Yeşil</option>
                                    <option value="red" <?php echo $link['color'] === 'red' ? 'selected' : ''; ?>>Kırmızı</option>
                                    <option value="purple" <?php echo $link['color'] === 'purple' ? 'selected' : ''; ?>>Mor</option>
                                    <option value="orange" <?php echo $link['color'] === 'orange' ? 'selected' : ''; ?>>Turuncu</option>
                                    <option value="whatsapp" <?php echo $link['color'] === 'whatsapp' ? 'selected' : ''; ?>>WhatsApp</option>
                                    <option value="instagram" <?php echo $link['color'] === 'instagram' ? 'selected' : ''; ?>>Instagram</option>
                                    <option value="linkedin" <?php echo $link['color'] === 'linkedin' ? 'selected' : ''; ?>>LinkedIn</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                
            </form>
        </div>
    </div>
    
    <script>
        let linkCount = <?php echo count($links); ?>;
        
        function addLink() {
            const container = document.getElementById('linksContainer');
            const linkItem = document.createElement('div');
            linkItem.className = 'link-item';
            linkItem.innerHTML = `
                <div class="link-item-header">
                    <strong>Link ${linkCount + 1}</strong>
                    <button type="button" class="btn-remove" onclick="this.parentElement.parentElement.remove()">
                        <i class="fas fa-trash"></i> Sil
                    </button>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Kategori</label>
                        <select name="links[${linkCount}][category]">
                            <option value="contact">İletişim</option>
                            <option value="social">Sosyal Medya</option>
                            <option value="projects">Projeler</option>
                            <option value="portfolio">Portfolio</option>
                            <option value="documents">Doküman</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Platform</label>
                        <input type="text" name="links[${linkCount}][platform]">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Başlık</label>
                        <select name="links[${linkCount}][title_select]" id="title_select_${linkCount}" onchange="handleTitleSelect(${linkCount})">
                            <option value="">Başlık Seçin</option>
                            <optgroup label="İletişim">
                                <option value="Telefon">Telefon</option>
                                <option value="WhatsApp">WhatsApp</option>
                                <option value="E-Mail">E-Mail</option>
                                <option value="Adresse">Adresse</option>
                            </optgroup>
                            <optgroup label="Sosyal Medya">
                                <option value="LinkedIn">LinkedIn</option>
                                <option value="Instagram">Instagram</option>
                                <option value="Twitter / X">Twitter / X</option>
                                <option value="Facebook">Facebook</option>
                                <option value="YouTube">YouTube</option>
                            </optgroup>
                            <optgroup label="Projeler">
                                <option value="GitHub">GitHub</option>
                                <option value="GitLab">GitLab</option>
                                <option value="CodePen">CodePen</option>
                                <option value="Stack Overflow">Stack Overflow</option>
                                <option value="Dev.to">Dev.to</option>
                            </optgroup>
                            <optgroup label="Portfolio">
                                <option value="Website">Website</option>
                                <option value="Behance">Behance</option>
                                <option value="Dribbble">Dribbble</option>
                            </optgroup>
                            <optgroup label="Doküman">
                                <option value="Lebenslauf">Lebenslauf</option>
                                <option value="Motivationsschreiben">Motivationsschreiben</option>
                                <option value="Kontakt speichern">Kontakt speichern</option>
                            </optgroup>
                            <option value="custom">Özel</option>
                        </select>
                        <input type="text" name="links[${linkCount}][title]" id="title_input_${linkCount}" placeholder="Özel başlık yazın" style="display:none; margin-top: 8px;">
                    </div>
                    <div class="form-group">
                        <label>URL</label>
                        <input type="text" name="links[${linkCount}][url]">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>İkon</label>
                        <div style="display: flex; gap: 10px; align-items: center;">
                            <div style="position: relative; flex: 1; display: flex; align-items: center; gap: 10px;">
                                <div id="icon_preview_${linkCount}" style="width: 40px; height: 40px; border-radius: 8px; background: linear-gradient(135deg, #667eea, #764ba2); display: flex; align-items: center; justify-content: center; color: white; font-size: 1.2rem; flex-shrink: 0;">
                                    <i class="bi bi-link-45deg"></i>
                                </div>
                                <input type="text" name="links[${linkCount}][icon]" id="icon_input_${linkCount}" value="bi-link-45deg" oninput="updateIconPreview(${linkCount})" style="flex: 1;">
                            </div>
                            <button type="button" class="btn-icon-picker" onclick="openIconPicker(${linkCount})" style="padding: 8px 15px; background: #667eea; color: white; border: none; border-radius: 8px; cursor: pointer;">
                                <i class="bi bi-grid-3x3-gap"></i> Seç
                            </button>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Renk</label>
                        <select name="links[${linkCount}][color]" onchange="updateIconPreviewColor(${linkCount}, this.value)">
                            <option value="blue">Mavi</option>
                            <option value="green">Yeşil</option>
                            <option value="red">Kırmızı</option>
                            <option value="purple">Mor</option>
                            <option value="orange">Turuncu</option>
                            <option value="whatsapp">WhatsApp</option>
                            <option value="instagram">Instagram</option>
                            <option value="linkedin">LinkedIn</option>
                        </select>
                    </div>
                </div>
            `;
            container.appendChild(linkItem);
            linkCount++;
        }
        
        // Başlık-İkon eşleştirmesi (Bootstrap Icons formatı: bi-icon-name)
        const titleIconMap = {
            'Telefon': 'bi-phone',
            'WhatsApp': 'bi-whatsapp',
            'E-Mail': 'bi-envelope',
            'Adresse': 'bi-geo-alt-fill',
            'LinkedIn': 'bi-linkedin',
            'Instagram': 'bi-instagram',
            'Twitter / X': 'bi-twitter',
            'Facebook': 'bi-facebook',
            'YouTube': 'bi-youtube',
            'GitHub': 'bi-github',
            'GitLab': 'bi-gitlab',
            'CodePen': 'bi-code-slash',
            'Stack Overflow': 'bi-stack-overflow',
            'Dev.to': 'bi-code-square',
            'Website': 'bi-globe',
            'Behance': 'bi-behance',
            'Dribbble': 'bi-dribbble',
            'Lebenslauf': 'bi-file-pdf',
            'Motivationsschreiben': 'bi-file-text',
            'Kontakt speichern': 'bi-person-badge'
        };
        
        // Tüm ikonlar solid (fas) olarak kullanılıyor - brand ikonları listesi artık gerekli değil
        
        // Başlık seçim kontrolü
        function handleTitleSelect(index) {
            const select = document.getElementById('title_select_' + index);
            const input = document.getElementById('title_input_' + index);
            const iconInput = document.getElementById('icon_input_' + index);
            const selectedValue = select.value;
            
            if (selectedValue === 'custom') {
                input.style.display = 'block';
                input.required = true;
                input.value = '';
                // Özel başlıkta ikon seçiciyi göster
                if (iconInput) {
                    iconInput.value = 'bi-link-45deg';
                    updateIconPreview(index);
                }
            } else if (selectedValue) {
                input.style.display = 'none';
                input.required = false;
                input.value = selectedValue;
                // Otomatik ikon seçimi
                if (iconInput && titleIconMap[selectedValue]) {
                    iconInput.value = titleIconMap[selectedValue];
                    updateIconPreview(index);
                }
            } else {
                input.style.display = 'none';
                input.required = false;
                input.value = '';
                if (iconInput) {
                    iconInput.value = 'bi-link-45deg';
                    updateIconPreview(index);
                }
            }
        }
        
        // İkon seçici modal
        let currentIconIndex = null;
        
        // İkonları kategorilere göre grupla (Bootstrap Icons formatı)
        const iconCategories = {
            'İletişim': [
                { name: 'bi-phone' },
                { name: 'bi-envelope' },
                { name: 'bi-geo-alt-fill' },
                { name: 'bi-person-badge' },
                { name: 'bi-id-card' },
                { name: 'bi-journal-text' },
                { name: 'bi-chat-dots' },
                { name: 'bi-chat' },
                { name: 'bi-send' },
                { name: 'bi-whatsapp' },
                { name: 'bi-telegram' },
                { name: 'bi-skype' }
            ],
            'Sosyal Medya': [
                { name: 'bi-facebook' },
                { name: 'bi-messenger' },
                { name: 'bi-twitter' },
                { name: 'bi-instagram' },
                { name: 'bi-linkedin' },
                { name: 'bi-youtube' },
                { name: 'bi-tiktok' },
                { name: 'bi-snapchat' },
                { name: 'bi-pinterest' },
                { name: 'bi-reddit' },
                { name: 'bi-discord' }
            ],
            'Teknoloji & Kod': [
                { name: 'bi-github' },
                { name: 'bi-gitlab' },
                { name: 'bi-code-slash' },
                { name: 'bi-stack-overflow' },
                { name: 'bi-code-square' },
                { name: 'bi-google' },
                { name: 'bi-microsoft' },
                { name: 'bi-apple' },
                { name: 'bi-android' },
                { name: 'bi-file-code' }
            ],
            'Tasarım & Portfolyo': [
                { name: 'bi-behance' },
                { name: 'bi-dribbble' },
                { name: 'bi-palette' },
                { name: 'bi-brush' }
            ],
            'Dosyalar': [
                { name: 'bi-file-pdf' },
                { name: 'bi-file-text' },
                { name: 'bi-file-word' },
                { name: 'bi-file-excel' },
                { name: 'bi-file-ppt' },
                { name: 'bi-file-image' },
                { name: 'bi-file-play' },
                { name: 'bi-file-music' },
                { name: 'bi-file-zip' }
            ],
            'Genel': [
                { name: 'bi-link-45deg' },
                { name: 'bi-globe' },
                { name: 'bi-calendar' },
                { name: 'bi-person' },
                { name: 'bi-people' },
                { name: 'bi-briefcase' },
                { name: 'bi-building' },
                { name: 'bi-house' },
                { name: 'bi-star' },
                { name: 'bi-heart' },
                { name: 'bi-share' },
                { name: 'bi-download' },
                { name: 'bi-upload' },
                { name: 'bi-search' },
                { name: 'bi-bell' },
                { name: 'bi-gear' },
                { name: 'bi-info-circle' },
                { name: 'bi-hand-thumbs-up' },
                { name: 'bi-hand-thumbs-down' },
                { name: 'bi-arrow-repeat' }
            ]
        };
        
        function openIconPicker(index) {
            currentIconIndex = index;
            const modal = document.getElementById('iconPickerModal');
            modal.classList.add('show');
            
            // Mevcut ikonu göster
            const currentIcon = document.getElementById('icon_input_' + index).value;
            const iconGrid = document.getElementById('iconGrid');
            iconGrid.innerHTML = '';
            
            // Kategorilere göre ikonları göster
            Object.keys(iconCategories).forEach(category => {
                // Kategori başlığı
                const categoryHeader = document.createElement('div');
                categoryHeader.className = 'icon-category-header';
                categoryHeader.textContent = category;
                iconGrid.appendChild(categoryHeader);
                
                // Kategori ikonları
                const categoryIcons = iconCategories[category];
                categoryIcons.forEach(icon => {
                    const iconItem = document.createElement('div');
                    // Bootstrap Icons formatı: bi bi-icon-name
                    const iconClass = 'bi';
                    const fullIconName = icon.name;
                    const isSelected = currentIcon === icon.name || currentIcon === fullIconName;
                    
                    iconItem.className = 'icon-item' + (isSelected ? ' selected' : '');
                    iconItem.innerHTML = `<i class="${iconClass} ${icon.name}" style="font-size: 1.5rem;"></i>`;
                    iconItem.title = icon.name;
                    iconItem.onclick = () => selectIcon(icon.name);
                    iconGrid.appendChild(iconItem);
                });
            });
        }
        
        function closeIconPicker() {
            document.getElementById('iconPickerModal').classList.remove('show');
            currentIconIndex = null;
        }
        
        function selectIcon(icon) {
            if (currentIconIndex !== null) {
                document.getElementById('icon_input_' + currentIconIndex).value = icon;
                updateIconPreview(currentIconIndex);
                closeIconPicker();
            }
        }
        
        // İkon önizlemesini güncelle
        function updateIconPreview(index) {
            const iconInput = document.getElementById('icon_input_' + index);
            const previewDiv = document.getElementById('icon_preview_' + index);
            
            if (!iconInput || !previewDiv) return;
            
            let iconName = iconInput.value.trim();
            
            // fa- prefix'ini bi- ile değiştir
            if (iconName.startsWith('fa-')) {
                iconName = iconName.replace('fa-', 'bi-');
            }
            
            // bi- prefix'i yoksa ekle
            if (!iconName.startsWith('bi-')) {
                iconName = 'bi-' + iconName;
            }
            
            // Önizleme ikonunu güncelle
            previewDiv.innerHTML = `<i class="bi ${iconName}"></i>`;
        }
        
        // Renk önizlemesini güncelle
        function updateIconPreviewColor(index, color) {
            const previewDiv = document.getElementById('icon_preview_' + index);
            if (!previewDiv) return;
            
            const colorMap = {
                'blue': 'linear-gradient(135deg, #3b82f6, #2563eb)',
                'green': 'linear-gradient(135deg, #10b981, #059669)',
                'red': 'linear-gradient(135deg, #ef4444, #dc2626)',
                'purple': 'linear-gradient(135deg, #667eea, #764ba2)',
                'orange': 'linear-gradient(135deg, #f97316, #ea580c)',
                'whatsapp': 'linear-gradient(135deg, #25D366, #128C7E)',
                'instagram': 'linear-gradient(135deg, #E4405F, #C13584)',
                'linkedin': 'linear-gradient(135deg, #0077b5, #005885)'
            };
            
            previewDiv.style.background = colorMap[color] || colorMap['purple'];
        }
        
        // Sayfa yüklendiğinde tüm önizlemeleri güncelle
        document.addEventListener('DOMContentLoaded', function() {
            // Mevcut tüm ikon inputlarını bul ve önizlemelerini güncelle
            const iconInputs = document.querySelectorAll('[id^="icon_input_"]');
            iconInputs.forEach(input => {
                const index = input.id.replace('icon_input_', '');
                updateIconPreview(index);
                
                // Renk seçimini de güncelle
                const colorSelect = document.querySelector(`select[name="links[${index}][color]"]`);
                if (colorSelect) {
                    updateIconPreviewColor(index, colorSelect.value);
                }
            });
        });
        
        // Form submit'te title_select değerini title'a aktar
        document.querySelector('form').addEventListener('submit', function(e) {
            const titleSelects = document.querySelectorAll('[name*="[title_select]"]');
            titleSelects.forEach(function(select) {
                const index = select.id.replace('title_select_', '');
                const titleInput = document.getElementById('title_input_' + index);
                const selectValue = select.value;
                
                if (selectValue && selectValue !== 'custom') {
                    titleInput.value = selectValue;
                }
            });
        });
    </script>
    
    <!-- İkon Seçici Modal -->
    <div class="icon-picker-modal" id="iconPickerModal" onclick="if(event.target.id === 'iconPickerModal') closeIconPicker()">
        <div class="icon-picker-content" onclick="event.stopPropagation()">
            <div class="icon-picker-header">
                <h3><i class="bi bi-grid-3x3-gap"></i> İkon Seçin</h3>
                <button class="icon-picker-close" onclick="closeIconPicker()">×</button>
            </div>
            <div class="icon-grid" id="iconGrid"></div>
        </div>
    </div>
<?php require_once 'includes/footer.php'; ?>

