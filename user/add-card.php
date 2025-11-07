<?php
require_once '../config.php';
require_once '../includes/languages.php';

// Dil ayarla
$current_lang = getCurrentLanguage();

if (!isUserLoggedIn()) {
    redirect('login.php');
}

$error = '';
$success = '';
$user_id = $_SESSION['user_id'];
$page_title = t('card_title_new');

// Plan kontrolü
$plan = getUserPlanFeatures($user_id);
$can_create = canUserCreateCard($user_id);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Kart limiti kontrolü
    if (!$can_create) {
        $plan_details = getUserPlanFeatures($user_id);
        $error = t('card_error_limit') . " " . t('dashboard_current_plan') . ": {$plan_details['plan_name']} ({$plan_details['max_cards']} " . t('pricing_feature_cards') . "). " . t('dashboard_upgrade');
    } else {
        $name = clean($_POST['name']);
        $title = clean($_POST['title']);
        $bio = clean($_POST['bio']);
        $slug = clean($_POST['slug']);
        $theme = clean($_POST['theme']);
        $status = $_POST['status'];
        
        // Slug kontrolü
        $stmt = $pdo->prepare("SELECT id FROM cards WHERE slug = ?");
        $stmt->execute([$slug]);
        
        if ($stmt->fetch()) {
            $error = t('card_error_slug_exists');
        } else {
            // Fotoğraf yükleme ve boyut kontrolü
            $photo = '';
            if (isset($_FILES['photo']) && $_FILES['photo']['error'] === 0) {
                $file_size = $_FILES['photo']['size'];
                if (!isPhotoSizeAllowed($user_id, $file_size)) {
                    $max_size_mb = round($plan['max_photo_size'] / 1024 / 1024, 1);
                    $error = t('card_error_photo_size') . " " . t('qr_size') . ": {$max_size_mb} MB.";
                } else {
                    $allowed = ['jpg', 'jpeg', 'png', 'gif'];
                    $filename = $_FILES['photo']['name'];
                    $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
                    
                    if (in_array($ext, $allowed)) {
                        $photo = uniqid() . '.' . $ext;
                        move_uploaded_file($_FILES['photo']['tmp_name'], '../uploads/' . $photo);
                    }
                }
            }
            
            if (empty($error)) {
                // Kart oluştur
                $stmt = $pdo->prepare("INSERT INTO cards (user_id, name, title, bio, slug, photo, theme, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                
                if ($stmt->execute([$user_id, $name, $title, $bio, $slug, $photo, $theme, $status])) {
                    $card_id = $pdo->lastInsertId();
                    
                    // Linkleri ekle
                    if (isset($_POST['links']) && is_array($_POST['links'])) {
                        $link_count = 0;
                        $stmt = $pdo->prepare("INSERT INTO links (card_id, category, platform, title, url, icon, color, display_order) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                        
                        foreach ($_POST['links'] as $index => $link) {
                            // Kategori kontrolü
                            $category = clean($link['category']);
                            if (!isCategoryAllowed($user_id, $category)) {
                                continue; // İzin verilmeyen kategoriyi atla
                            }
                            
                            // Link limiti kontrolü
                            if ($link_count >= $plan['max_links_per_card']) {
                                break; // Limit doldu
                            }
                            
                            // title_select varsa ve custom değilse, onu title olarak kullan
                            $link_title = '';
                            if (isset($link['title_select']) && $link['title_select'] !== 'custom' && !empty($link['title_select'])) {
                                $link_title = $link['title_select'];
                            } elseif (!empty($link['title'])) {
                                $link_title = $link['title'];
                            }
                            
                            if (!empty($link_title) && !empty($link['url'])) {
                                $stmt->execute([
                                    $card_id,
                                    $category,
                                    $link['platform'],
                                    $link_title,
                                    $link['url'],
                                    $link['icon'],
                                    $link['color'],
                                    $index
                                ]);
                                $link_count++;
                            }
                        }
                    }
                    
                    $success = t('card_success');
                    redirect('dashboard.php');
                } else {
                    $error = t('card_error');
                }
            }
        }
    }
}

// Plan bilgilerini al
$plan_features = getUserPlanFeatures($user_id);
$allowed_categories = $plan_features['allowed_categories'];
$category_map = [
    'İletişim' => 'contact',
    'Sosyal Medya' => 'social',
    'Proje' => 'projects',
    'Portfolio' => 'portfolio',
    'Doküman' => 'documents'
];
require_once 'includes/header.php';
?>
    <style>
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
            
            <form method="POST" enctype="multipart/form-data">
                <h2 class="form-title">Kart Bilgileri</h2>
                
                <div class="form-group">
                    <label for="name"><i class="bi bi-person"></i> Ad Soyad *</label>
                <input type="text" id="name" name="name" required>
            </div>
            
            <div class="form-group">
                <label for="title"><i class="bi bi-briefcase"></i> Ünvan / Pozisyon *</label>
                <input type="text" id="title" name="title" required>
            </div>
            
            <div class="form-group">
                <label for="bio"><i class="bi bi-info-circle"></i> Hakkımda / Bio</label>
                <textarea id="bio" name="bio"></textarea>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="slug"><i class="bi bi-link-45deg"></i> URL (Slug) *</label>
                    <input type="text" id="slug" name="slug" placeholder="ornek-isim" required>
                    <small style="color: #666;">Sadece küçük harf ve tire kullanın</small>
                </div>
                
                <div class="form-group">
                    <label for="theme"><i class="bi bi-palette"></i> Tema</label>
                    <select id="theme" name="theme">
                        <option value="gradient-purple">Mor</option>
                        <option value="gradient-blue">Mavi</option>
                        <option value="gradient-green">Yeşil</option>
                        <option value="gradient-red">Kırmızı</option>
                    </select>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="photo"><i class="bi bi-image"></i> Profil Fotoğrafı</label>
                    <input type="file" id="photo" name="photo" accept="image/*">
                </div>
                
                <div class="form-group">
                    <label for="status"><i class="bi bi-toggle-on"></i> Durum</label>
                        <select id="status" name="status">
                            <option value="active">Aktif</option>
                            <option value="inactive">Pasif</option>
                        </select>
                    </div>
                </div>
                
                <h2 class="form-title" style="margin-top: 40px;">Linkler</h2>
                
                <div class="link-section" id="linksContainer">
                    <div class="link-item">
                        <div class="form-row">
                            <div class="form-group">
                                <label>Kategori</label>
                                <select name="links[0][category]" id="category_0">
                                    <?php foreach ($allowed_categories as $cat): ?>
                                        <option value="<?php echo $category_map[$cat] ?? strtolower($cat); ?>"><?php echo $cat; ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <?php if (count($allowed_categories) < 5): ?>
                                    <small style="color: #ef4444; display: block; margin-top: 5px;">
                                        <i class="bi bi-info-circle"></i> Planınızı yükselterek daha fazla kategori kullanabilirsiniz.
                                    </small>
                                <?php endif; ?>
                            </div>
                            <div class="form-group">
                                <label>Platform</label>
                                <input type="text" name="links[0][platform]" placeholder="telefon, whatsapp, vb.">
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label>Başlık</label>
                                <select name="links[0][title_select]" id="title_select_0" onchange="handleTitleSelect(0)">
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
                                <input type="text" name="links[0][title]" id="title_input_0" placeholder="Özel başlık yazın" style="display:none; margin-top: 8px;">
                            </div>
                            <div class="form-group">
                                <label>URL</label>
                                <input type="text" name="links[0][url]" placeholder="tel:+90...">
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label>İkon</label>
                                <div style="display: flex; gap: 10px; align-items: center;">
                                    <input type="text" name="links[0][icon]" id="icon_input_0" placeholder="bi-phone" value="bi-link-45deg" style="flex: 1;">
                                    <button type="button" class="btn-icon-picker" onclick="openIconPicker(0)" style="padding: 8px 15px; background: #667eea; color: white; border: none; border-radius: 8px; cursor: pointer;">
                                        <i class="bi bi-grid-3x3-gap"></i> Seç
                                    </button>
                                </div>
                            </div>
                            <div class="form-group">
                                <label>Renk</label>
                                <select name="links[0][color]">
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
                    </div>
                </div>
                
                <button type="button" class="btn-add" onclick="addLink()">
                    <i class="bi bi-plus"></i> Yeni Link Ekle
                </button>
                
                <div style="margin-top: 30px;">
                    <button type="submit" class="btn-submit">
                        <i class="bi bi-save"></i> Kartı Oluştur
                    </button>
                </div>
            </form>
        </div>
    </div>
    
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
    
    <script>
        let linkCount = 1;
        
        // Plan kategorilerini JavaScript'e aktar
        const allowedCategories = <?php echo json_encode(array_map(function($cat) use ($category_map) { return ['name' => $cat, 'value' => $category_map[$cat] ?? strtolower($cat)]; }, $allowed_categories)); ?>;
        
        function addLink() {
            const container = document.getElementById('linksContainer');
            const linkCount = document.querySelectorAll('.link-item').length;
            const linkItem = document.createElement('div');
            linkItem.className = 'link-item';
            
            // Kategori seçeneklerini oluştur
            let categoryOptions = '';
            allowedCategories.forEach(cat => {
                categoryOptions += `<option value="${cat.value}">${cat.name}</option>`;
            });
            
            linkItem.innerHTML = `
                <div class="link-item-header">
                    <strong>Link ${linkCount + 1}</strong>
                    <button type="button" class="btn-remove" onclick="this.parentElement.parentElement.remove()">
                        <i class="bi bi-trash"></i> Sil
                    </button>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Kategori</label>
                        <select name="links[${linkCount}][category]">
                            ${categoryOptions}
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Platform</label>
                        <input type="text" name="links[${linkCount}][platform]" placeholder="telefon, whatsapp, vb.">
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
                        <input type="text" name="links[${linkCount}][url]" placeholder="tel:+90...">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>İkon</label>
                        <div style="display: flex; gap: 10px; align-items: center;">
                            <input type="text" name="links[${linkCount}][icon]" id="icon_input_${linkCount}" placeholder="bi-phone" value="bi-link-45deg" style="flex: 1;">
                            <button type="button" class="btn-icon-picker" onclick="openIconPicker(${linkCount})" style="padding: 8px 15px; background: #667eea; color: white; border: none; border-radius: 8px; cursor: pointer;">
                                <i class="bi bi-grid-3x3-gap"></i> Seç
                            </button>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Renk</label>
                        <select name="links[${linkCount}][color]">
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
                }
            } else if (selectedValue) {
                input.style.display = 'none';
                input.required = false;
                input.value = selectedValue;
                // Otomatik ikon seçimi
                if (iconInput && titleIconMap[selectedValue]) {
                    iconInput.value = titleIconMap[selectedValue];
                }
            } else {
                input.style.display = 'none';
                input.required = false;
                input.value = '';
                if (iconInput) {
                    iconInput.value = 'bi-link-45deg';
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
                closeIconPicker();
            }
        }
        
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
        
        // Slug otomatik oluşturma
        document.getElementById('name').addEventListener('input', function() {
            const slug = this.value.toLowerCase()
                .replace(/ğ/g, 'g')
                .replace(/ü/g, 'u')
                .replace(/ş/g, 's')
                .replace(/ı/g, 'i')
                .replace(/ö/g, 'o')
                .replace(/ç/g, 'c')
                .replace(/[^a-z0-9]+/g, '-')
                .replace(/-+/g, '-')
                .replace(/^-|-$/g, '');
            document.getElementById('slug').value = slug;
        });
    </script>
<?php require_once 'includes/footer.php'; ?>

