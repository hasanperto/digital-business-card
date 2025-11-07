<?php
require_once 'config.php';

$slug = $_GET['slug'] ?? '';

if (empty($slug)) {
    die("Kart bulunamadı");
}

// Kartı getir
$stmt = $pdo->prepare("SELECT * FROM cards WHERE slug = ? AND status = 'active'");
$stmt->execute([$slug]);
$card = $stmt->fetch();

if (!$card) {
    die("Kart bulunamadı");
}

// Görüntüleme sayısını artır
$stmt = $pdo->prepare("UPDATE cards SET views = views + 1 WHERE id = ?");
$stmt->execute([$card['id']]);

// Görüntüleme istatistiğini kaydet
$ip_address = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
$user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
$stmt = $pdo->prepare("INSERT INTO card_views (card_id, ip_address, user_agent) VALUES (?, ?, ?)");
$stmt->execute([$card['id'], $ip_address, $user_agent]);

// Ziyaretçi bilgilerini kaydet (hata durumunda sessizce devam et)
try {
    if (function_exists('trackVisitor')) {
        trackVisitor($card['id']);
    }
} catch (Exception $e) {
    // Sessizce devam et
}

// Linkleri getir
$stmt = $pdo->prepare("SELECT * FROM links WHERE card_id = ? AND is_active = 1 ORDER BY category, display_order");
$stmt->execute([$card['id']]);
$links = $stmt->fetchAll();

// Eğer veritabanında link yoksa örnek verileri kullan
if (empty($links)) {
    $links = $example_data['links'];
}

// Linkleri kategorilere göre grupla
$grouped_links = [];
foreach ($links as $link) {
    $grouped_links[$link['category']][] = $link;
}

// Kategorileri belirli sıraya göre düzenle: İletişim → Sosyal Medya → Proje → Portfolio → Doküman
$category_order = ['contact', 'social', 'projects', 'portfolio', 'documents'];
$ordered_grouped_links = [];
foreach ($category_order as $cat) {
    if (isset($grouped_links[$cat])) {
        $ordered_grouped_links[$cat] = $grouped_links[$cat];
    }
}
// Sıralanmamış kategorileri de ekle (varsa)
foreach ($grouped_links as $cat => $links) {
    if (!in_array($cat, $category_order)) {
        $ordered_grouped_links[$cat] = $links;
    }
}
$grouped_links = $ordered_grouped_links;

// Renk eşleştirme
$color_map = [
    'green' => 'linear-gradient(135deg, #10b981, #059669)',
    'whatsapp' => 'linear-gradient(135deg, #25D366, #128C7E)',
    'red' => 'linear-gradient(135deg, #EA4335, #C5221F)',
    'black' => 'linear-gradient(135deg, #24292e, #000000)',
    'linkedin' => 'linear-gradient(135deg, #0077B5, #005582)',
    'instagram' => 'linear-gradient(135deg, #E1306C, #C13584)',
    'twitter' => 'linear-gradient(135deg, #1DA1F2, #0d8bd9)',
    'facebook' => 'linear-gradient(135deg, #1877F2, #0d5dbf)',
    'purple' => 'linear-gradient(135deg, #667eea, #764ba2)',
    'orange' => 'linear-gradient(135deg, #f59e0b, #d97706)',
    'blue' => 'linear-gradient(135deg, #3b82f6, #2563eb)',
    'youtube' => 'linear-gradient(135deg, #FF0000, #cc0000)',
    'github' => 'linear-gradient(135deg, #24292e, #000000)',
    'gitlab' => 'linear-gradient(135deg, #FC6D26, #e24329)',
];

// Kategori başlıkları (Almanca)
$category_titles = [
    'contact' => 'Kontakt',
    'social' => 'Soziale Medien',
    'projects' => 'Projekte & Code',
    'portfolio' => 'Portfolio & Arbeiten',
    'documents' => 'Dokumente',
];

// Kategori ikonları
$category_icons = [
    'contact' => '📞',
    'social' => '🌐',
    'projects' => '💻',
    'portfolio' => '🎨',
    'documents' => '📄',
];

// Örnek veriler (accordion-kartvizit.html'den)
$example_data = [
    'name' => 'Hasan Özperto',
    'title' => 'Elektriker & Techniker',
    'bio' => 'Engagierte Fachkraft mit Erfahrung in Elektroinstallation, Automatisierung und technischen Projekten',
    'photo' => '468672996_10167839144251337_4022981139349479277_n.jpg',
    'links' => [
        // Kontakt
        [
            'category' => 'contact',
            'platform' => 'Phone',
            'title' => 'tel:+4917663477385',
            'url' => 'tel:+4917663477385',
            'icon' => 'fa-phone',
            'color' => 'green',
            'subtitle' => '+49 017663477385'
        ],
        [
            'category' => 'contact',
            'platform' => 'WhatsApp',
            'title' => 'WhatsApp',
            'url' => 'https://wa.me/4917663477385?text=Hallo, ich kontaktiere Sie über Ihre digitale Visitenkarte.',
            'icon' => 'fa-whatsapp',
            'color' => 'whatsapp',
            'subtitle' => 'Chat starten'
        ],
        [
            'category' => 'contact',
            'platform' => 'E-Mail',
            'title' => 'E-Mail',
            'url' => 'mailto:perto27@gmail.com',
            'icon' => 'fa-envelope',
            'color' => 'red',
            'subtitle' => 'perto27@gmail.com'
        ],
        [
            'category' => 'contact',
            'platform' => 'Adresse',
            'title' => 'Adresse',
            'url' => '#',
            'icon' => 'fa-map-marker-alt',
            'color' => 'purple',
            'subtitle' => 'Eisenbahnstraße 20, Pfäffingen Ammerbuch'
        ],
        // Soziale Medien
        [
            'category' => 'social',
            'platform' => 'LinkedIn',
            'title' => 'LinkedIn',
            'url' => 'https://linkedin.com/in/hasanozperto',
            'icon' => 'fa-linkedin',
            'color' => 'linkedin',
            'subtitle' => 'Professionelles Netzwerk'
        ],
        [
            'category' => 'social',
            'platform' => 'Instagram',
            'title' => 'Instagram',
            'url' => 'https://instagram.com/hasanozperto',
            'icon' => 'fa-instagram',
            'color' => 'instagram',
            'subtitle' => '@hasanozperto'
        ],
        [
            'category' => 'social',
            'platform' => 'Twitter',
            'title' => 'Twitter / X',
            'url' => 'https://twitter.com/hasanozperto',
            'icon' => 'fa-twitter',
            'color' => 'twitter',
            'subtitle' => '@hasanozperto'
        ],
        [
            'category' => 'social',
            'platform' => 'Facebook',
            'title' => 'Facebook',
            'url' => 'https://facebook.com/hasanozperto',
            'icon' => 'fa-facebook',
            'color' => 'facebook',
            'subtitle' => 'facebook.com/hasanozperto'
        ],
        [
            'category' => 'social',
            'platform' => 'YouTube',
            'title' => 'YouTube',
            'url' => 'https://youtube.com/@hasanozperto',
            'icon' => 'fa-youtube',
            'color' => 'youtube',
            'subtitle' => 'Kanal besuchen'
        ],
        // Projekte & Code
        [
            'category' => 'projects',
            'platform' => 'GitHub',
            'title' => 'GitHub',
            'url' => 'https://github.com/hasanozperto',
            'icon' => 'fa-github',
            'color' => 'black',
            'subtitle' => 'Code Repositories & Projekte'
        ],
        [
            'category' => 'projects',
            'platform' => 'GitLab',
            'title' => 'GitLab',
            'url' => 'https://gitlab.com/hasanozperto',
            'icon' => 'fa-gitlab',
            'color' => 'gitlab',
            'subtitle' => 'Alternative Projekte'
        ],
        [
            'category' => 'projects',
            'platform' => 'CodePen',
            'title' => 'CodePen',
            'url' => 'https://codepen.io/hasanozperto',
            'icon' => 'fa-codepen',
            'color' => 'black',
            'subtitle' => 'Frontend Demos & Experimente'
        ],
        [
            'category' => 'projects',
            'platform' => 'Stack Overflow',
            'title' => 'Stack Overflow',
            'url' => 'https://stackoverflow.com/users/hasanozperto',
            'icon' => 'fa-stack-overflow',
            'color' => 'orange',
            'subtitle' => 'Technische Beiträge'
        ],
        [
            'category' => 'projects',
            'platform' => 'Dev.to',
            'title' => 'Dev.to',
            'url' => 'https://dev.to/hasanozperto',
            'icon' => 'fa-dev',
            'color' => 'black',
            'subtitle' => 'Tech Blog & Artikel'
        ],
        // Portfolio
        [
            'category' => 'portfolio',
            'platform' => 'Website',
            'title' => 'Website',
            'url' => 'https://hasanozperto.com',
            'icon' => 'fa-globe',
            'color' => 'purple',
            'subtitle' => 'Persönliche Website'
        ],
        [
            'category' => 'portfolio',
            'platform' => 'Behance',
            'title' => 'Behance',
            'url' => 'https://behance.net/hasanozperto',
            'icon' => 'fa-behance',
            'color' => 'blue',
            'subtitle' => 'Design Portfolio'
        ],
        [
            'category' => 'portfolio',
            'platform' => 'Dribbble',
            'title' => 'Dribbble',
            'url' => 'https://dribbble.com/hasanozperto',
            'icon' => 'fa-dribbble',
            'color' => 'instagram',
            'subtitle' => 'Design Shots'
        ],
        // Dokumente
        [
            'category' => 'documents',
            'platform' => 'Lebenslauf',
            'title' => 'Lebenslauf',
            'url' => 'cv-modern.html',
            'icon' => 'fa-file-pdf',
            'color' => 'purple',
            'subtitle' => 'CV herunterladen (PDF)'
        ],
        [
            'category' => 'documents',
            'platform' => 'Motivationsschreiben',
            'title' => 'Motivationsschreiben',
            'url' => 'motivationsschreiben.html',
            'icon' => 'fa-file-alt',
            'color' => 'red',
            'subtitle' => 'Cover Letter (PDF)'
        ],
        [
            'category' => 'documents',
            'platform' => 'vCard',
            'title' => 'Kontakt speichern',
            'url' => '#',
            'icon' => 'fa-address-card',
            'color' => 'green',
            'subtitle' => 'vCard herunterladen (.vcf)'
        ],
    ]
];
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    
    <!-- SEO Meta Tags -->
    <meta name="description" content="<?php echo htmlspecialchars($card['bio']); ?>">
    <title><?php echo htmlspecialchars($card['name']); ?> - <?php echo htmlspecialchars($card['title']); ?> | <?php echo getSiteSetting('site_name'); ?></title>
    <meta name="keywords" content="<?php echo htmlspecialchars($card['name']); ?>, <?php echo htmlspecialchars($card['title']); ?>, dijital kartvizit, <?php echo getSiteSetting('site_keywords'); ?>">
    <meta name="author" content="<?php echo htmlspecialchars($card['name']); ?>">
    <link rel="canonical" href="<?php echo SITE_URL; ?>/<?php echo $card['slug']; ?>">
    
    <!-- Open Graph / Facebook -->
    <meta property="og:type" content="profile">
    <meta property="og:url" content="<?php echo SITE_URL; ?>/<?php echo $card['slug']; ?>">
    <meta property="og:title" content="<?php echo htmlspecialchars($card['name']); ?> - <?php echo htmlspecialchars($card['title']); ?>">
    <meta property="og:description" content="<?php echo htmlspecialchars($card['bio']); ?>">
    <?php if ($card['photo']): ?>
    <meta property="og:image" content="<?php echo SITE_URL; ?>/uploads/<?php echo $card['photo']; ?>">
    <?php endif; ?>
    
    <!-- Twitter Card -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:url" content="<?php echo SITE_URL; ?>/<?php echo $card['slug']; ?>">
    <meta name="twitter:title" content="<?php echo htmlspecialchars($card['name']); ?> - <?php echo htmlspecialchars($card['title']); ?>">
    <meta name="twitter:description" content="<?php echo htmlspecialchars($card['bio']); ?>">
    <?php if ($card['photo']): ?>
    <meta name="twitter:image" content="<?php echo SITE_URL; ?>/uploads/<?php echo $card['photo']; ?>">
    <?php endif; ?>
    
    <!-- Favicon -->
    <?php if (getSiteSetting('site_favicon')): ?>
    <link rel="icon" type="image/x-icon" href="<?php echo SITE_URL; ?>/uploads/<?php echo getSiteSetting('site_favicon'); ?>">
    <?php endif; ?>
    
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
            padding: 20px;
        }
        
        .container {
            max-width: 600px;
            margin: 0 auto;
        }
        
        /* Profile Card */
        .profile-card {
            background: rgba(255, 255, 255, 0.15);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 25px;
            padding: 40px 30px;
            text-align: center;
            margin-bottom: 20px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
        }
        
        .profile-photo {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            border: 4px solid white;
            margin: 0 auto 20px;
            display: block;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.2);
        }
        
        .profile-card h1 {
            color: white;
            font-size: 2em;
            margin-bottom: 8px;
            font-weight: 700;
        }
        
        .profile-card h2 {
            color: rgba(255, 255, 255, 0.9);
            font-size: 1.2em;
            margin-bottom: 15px;
            font-weight: 400;
        }
        
        .profile-card p {
            color: rgba(255, 255, 255, 0.85);
            font-size: 0.95em;
            line-height: 1.6;
        }
        
        /* Accordion Container */
        .accordion {
            margin-bottom: 15px;
        }
        
        /* Accordion Header */
        .accordion-header {
            background: rgba(255, 255, 255, 0.15);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 15px;
            padding: 20px 25px;
            cursor: pointer;
            display: flex;
            justify-content: space-between;
            align-items: center;
            transition: all 0.3s ease;
            user-select: none;
        }
        
        .accordion-header:hover {
            background: rgba(255, 255, 255, 0.25);
            transform: translateY(-2px);
        }
        
        .accordion-header.active {
            border-radius: 15px 15px 0 0;
            border-bottom: 1px solid rgba(255, 255, 255, 0.3);
        }
        
        .accordion-title {
            display: flex;
            align-items: center;
            gap: 15px;
            color: white;
            font-weight: 700;
            font-size: 1.1em;
        }
        
        .accordion-icon {
            font-size: 1.5em;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 10px;
            background: rgba(255, 255, 255, 0.2);
        }
        
        .accordion-arrow {
            color: white;
            font-size: 1.2em;
            transition: transform 0.3s ease;
        }
        
        .accordion-header.active .accordion-arrow {
            transform: rotate(180deg);
        }
        
        /* Accordion Content */
        .accordion-content {
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.3s ease;
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-top: none;
            border-radius: 0 0 15px 15px;
        }
        
        .accordion-content.active {
            padding: 10px;
        }
        
        /* Link Item */
        .link-item {
            background: rgba(255, 255, 255, 0.15);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 12px;
            padding: 15px;
            margin: 10px 0;
            display: flex;
            align-items: center;
            gap: 15px;
            transition: all 0.3s ease;
            text-decoration: none;
        }
        
        .link-item:hover {
            background: rgba(255, 255, 255, 0.25);
            transform: translateX(5px);
        }
        
        .link-item-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5em;
            color: white;
            flex-shrink: 0;
        }
        
        .link-item-content {
            flex: 1;
            min-width: 0;
        }
        
        .link-item-title {
            color: white;
            font-weight: 700;
            font-size: 1em;
            margin-bottom: 3px;
        }
        
        .link-item-subtitle {
            color: rgba(255, 255, 255, 0.8);
            font-size: 0.85em;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        
        .link-item-action {
            color: white;
            font-size: 1.2em;
            opacity: 0.7;
            transition: opacity 0.3s ease;
        }
        
        .link-item:hover .link-item-action {
            opacity: 1;
        }
        
        /* Floating Buttons */
        .fab-container {
            position: fixed;
            bottom: 30px;
            right: 30px;
            z-index: 1000;
        }
        
        .fab {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: linear-gradient(135deg, #fdcb01, #ffa500);
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.3);
            margin-bottom: 15px;
            transition: all 0.3s ease;
            color: white;
            font-size: 1.5em;
        }
        
        .fab:hover {
            transform: scale(1.1);
        }
        
        .fab-sub {
            background: white;
            color: #667eea;
            font-size: 1.3em;
            opacity: 0;
            pointer-events: none;
            transform: scale(0);
        }
        
        .fab-sub.show {
            opacity: 1;
            pointer-events: all;
            transform: scale(1);
        }
        
        .fab-main.active {
            transform: rotate(45deg);
        }
        
        /* Modal */
        .modal {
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
        
        .modal.show {
            display: flex;
        }
        
        .modal-content {
            background: white;
            border-radius: 20px;
            padding: 30px;
            max-width: 400px;
            width: 90%;
            text-align: center;
            animation: slideUp 0.3s ease;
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
        
        .modal-close {
            background: #ef4444;
            color: white;
            border: none;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            cursor: pointer;
            float: right;
            font-size: 1.2em;
            margin: -10px -10px 10px 0;
        }
        
        .qr-code {
            width: 100%;
            max-width: 300px;
            margin: 20px auto;
            border-radius: 15px;
        }
        
        /* Footer */
        footer {
            text-align: center;
            color: rgba(255, 255, 255, 0.5);
            font-size: 0.85em;
            padding: 30px 0 20px;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .profile-card h1 {
                font-size: 1.6em;
            }
            
            .accordion-header {
                padding: 15px 20px;
            }
            
            .accordion-title {
                font-size: 1em;
            }
            
            .link-item {
                padding: 12px;
            }
            
            .fab-container {
                bottom: 20px;
                right: 20px;
            }
            
            .fab {
                width: 50px;
                height: 50px;
                font-size: 1.2em;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Profile Card -->
        <div class="profile-card">
            <img src="uploads/<?php echo $card['photo'] ?: 'default.jpg'; ?>" alt="<?php echo htmlspecialchars($card['name']); ?>" class="profile-photo">
            <h1><?php echo htmlspecialchars($card['name']); ?></h1>
            <h2><?php echo htmlspecialchars($card['title']); ?></h2>
            <p><?php echo htmlspecialchars($card['bio']); ?></p>
        </div>
        
        <?php foreach ($grouped_links as $category => $category_links): ?>
        <!-- <?php echo ucfirst($category); ?> Accordion -->
        <div class="accordion">
            <div class="accordion-header" onclick="toggleAccordion(this)">
                <div class="accordion-title">
                    <div class="accordion-icon"><?php echo $category_icons[$category] ?? '📌'; ?></div>
                    <span><?php echo $category_titles[$category] ?? $category; ?></span>
                </div>
                <i class="bi bi-chevron-down accordion-arrow"></i>
            </div>
            <div class="accordion-content">
                <?php foreach ($category_links as $link): 
                    $subtitle = isset($link['subtitle']) ? $link['subtitle'] : $link['platform'];
                    // Bootstrap Icons formatı: bi bi-icon-name
                    // Veritabanındaki fa- prefix'ini bi- ile değiştir
                    $iconName = str_replace('fa-', 'bi-', $link['icon']);
                    $actionIcon = strpos($link['url'], 'http') === 0 ? 'bi-box-arrow-up-right' : 'bi-arrow-right';
                ?>
                <a href="<?php echo htmlspecialchars($link['url']); ?>" class="link-item"<?php echo strpos($link['url'], 'http') === 0 ? ' target="_blank"' : ''; ?> onclick="trackLinkClick(<?php echo $link['id']; ?>, <?php echo $card['id']; ?>, this);">
                        <div class="link-item-icon" style="background: <?php echo $color_map[$link['color']] ?? $color_map['purple']; ?>;">
                        <i class="bi <?php echo $iconName; ?>"></i>
                        </div>
                        <div class="link-item-content">
                            <div class="link-item-title"><?php echo htmlspecialchars($link['title']); ?></div>
                        <div class="link-item-subtitle"><?php echo htmlspecialchars($subtitle); ?></div>
                        </div>
                    <i class="bi <?php echo $actionIcon; ?> link-item-action"></i>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endforeach; ?>
        
        <footer>
            © 2024 <?php echo htmlspecialchars($card['name']); ?> | Digital Business Card
        </footer>
    </div>
    
    <!-- Floating Action Buttons -->
    <div class="fab-container">
        <div class="fab fab-sub" id="fabQR" onclick="openQRModal()">
            <i class="bi bi-qr-code"></i>
        </div>
        <div class="fab fab-sub" id="fabShare" onclick="shareCard()">
            <i class="bi bi-share"></i>
        </div>
        <div class="fab fab-main" id="fabMain" onclick="toggleFAB()">
            <i class="bi bi-three-dots-vertical"></i>
        </div>
    </div>
    
    <!-- QR Modal -->
    <div class="modal" id="qrModal" onclick="closeQRModal()">
        <div class="modal-content" onclick="event.stopPropagation()">
            <button class="modal-close" onclick="closeQRModal()">×</button>
            <h2 style="color: #667eea; margin-bottom: 10px;">QR Code</h2>
            <p style="color: #666; margin-bottom: 20px;">QR kodumu tarayın</p>
            <div id="qrCodeContainer" style="text-align: center; margin: 20px 0;"></div>
            <canvas id="qrCodeCanvas" class="qr-code" style="max-width: 100%; display: none;"></canvas>
        </div>
    </div>
    
    <!-- Share Modal -->
    <div class="modal" id="shareModal" onclick="closeShareModal()">
        <div class="modal-content" onclick="event.stopPropagation()">
            <button class="modal-close" onclick="closeShareModal()">×</button>
            <h2 style="color: #667eea; margin-bottom: 20px;">Paylaş</h2>
            <div class="share-buttons" style="display: flex; flex-wrap: wrap; gap: 15px; justify-content: center;">
                <button class="share-btn" onclick="shareOnFacebook()" style="background: #1877f2; color: white; border: none; padding: 12px 20px; border-radius: 8px; cursor: pointer; font-size: 1em;">
                    <i class="bi bi-facebook"></i> Facebook
                </button>
                <button class="share-btn" onclick="shareOnTwitter()" style="background: #1da1f2; color: white; border: none; padding: 12px 20px; border-radius: 8px; cursor: pointer; font-size: 1em;">
                    <i class="bi bi-twitter"></i> Twitter
                </button>
                <button class="share-btn" onclick="shareOnLinkedIn()" style="background: #0077b5; color: white; border: none; padding: 12px 20px; border-radius: 8px; cursor: pointer; font-size: 1em;">
                    <i class="bi bi-linkedin"></i> LinkedIn
                </button>
                <button class="share-btn" onclick="shareOnWhatsApp()" style="background: #25d366; color: white; border: none; padding: 12px 20px; border-radius: 8px; cursor: pointer; font-size: 1em;">
                    <i class="bi bi-whatsapp"></i> WhatsApp
                </button>
                <button class="share-btn" onclick="shareOnTelegram()" style="background: #0088cc; color: white; border: none; padding: 12px 20px; border-radius: 8px; cursor: pointer; font-size: 1em;">
                    <i class="bi bi-telegram"></i> Telegram
                </button>
                <button class="share-btn" onclick="copyLink()" style="background: #6c757d; color: white; border: none; padding: 12px 20px; border-radius: 8px; cursor: pointer; font-size: 1em;">
                    <i class="bi bi-link-45deg"></i> Linki Kopyala
                </button>
            </div>
            <div style="margin-top: 20px; padding-top: 20px; border-top: 1px solid #eee;">
                <button class="share-btn" onclick="downloadVCard()" style="background: #667eea; color: white; border: none; padding: 12px 20px; border-radius: 8px; cursor: pointer; font-size: 1em; width: 100%;">
                    <i class="bi bi-download"></i> vCard İndir (.vcf)
                </button>
            </div>
        </div>
    </div>
    
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    
    <script>
        // Accordion Toggle
        function toggleAccordion(header) {
            const content = header.nextElementSibling;
            const isActive = header.classList.contains('active');
            
            // Close all accordions
            document.querySelectorAll('.accordion-header').forEach(h => {
                h.classList.remove('active');
                h.nextElementSibling.classList.remove('active');
                h.nextElementSibling.style.maxHeight = null;
            });
            
            // Open clicked accordion if it wasn't active
            if (!isActive) {
                header.classList.add('active');
                content.classList.add('active');
                content.style.maxHeight = content.scrollHeight + 'px';
            }
        }
        
        // FAB Toggle
        function toggleFAB() {
            const main = document.getElementById('fabMain');
            const subs = document.querySelectorAll('.fab-sub');
            
            main.classList.toggle('active');
            subs.forEach((sub, index) => {
                setTimeout(() => {
                    sub.classList.toggle('show');
                }, index * 50);
            });
        }
        
        // QR Modal
        function openQRModal() {
            const modal = document.getElementById('qrModal');
            modal.classList.add('show');
            
            // QR kod container'ı temizle
            const qrContainer = document.getElementById('qrCodeContainer');
            qrContainer.innerHTML = '';
            
            const qrUrl = window.location.href;
            
            // QR ayarlarını PHP'den al
            const qrSettings = {
                foreground_color: '<?php 
                    $stmt = $pdo->prepare("SELECT * FROM qr_settings WHERE card_id = ?");
                    $stmt->execute([$card['id']]);
                    $qr_set = $stmt->fetch();
                    echo htmlspecialchars($qr_set['foreground_color'] ?? '#000000');
                ?>',
                background_color: '<?php 
                    echo htmlspecialchars($qr_set['background_color'] ?? '#FFFFFF');
                ?>',
                size: <?php echo intval($qr_set['size'] ?? 300); ?>,
                margin: <?php echo intval($qr_set['margin'] ?? 2); ?>,
                ecc_level: '<?php echo htmlspecialchars($qr_set['ecc_level'] ?? 'M'); ?>',
                logo_enabled: <?php echo ($qr_set['logo_enabled'] ?? 0) ? 'true' : 'false'; ?>,
                logo_size: <?php echo intval($qr_set['logo_size'] ?? 60); ?>,
                card_photo: '<?php echo !empty($card['photo']) ? htmlspecialchars($card['photo']) : ''; ?>'
            };
            
            if (typeof QRCode === 'undefined') {
                console.error('QRCode kütüphanesi yüklenemedi');
                return;
            }
            
            // Container'ı ayarla
            qrContainer.style.width = qrSettings.size + 'px';
            qrContainer.style.height = qrSettings.size + 'px';
            qrContainer.style.margin = '0 auto';
            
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
                    width: qrSettings.size,
                    height: qrSettings.size,
                    colorDark: qrSettings.foreground_color,
                    colorLight: qrSettings.background_color,
                    correctLevel: eccLevelMap[qrSettings.ecc_level] || QRCode.CorrectLevel.M
                });
                
                // Logo ekleme
                if (qrSettings.logo_enabled && qrSettings.card_photo) {
                    setTimeout(function() {
                        const imgElement = qrContainer.querySelector('img');
                        if (imgElement) {
                            const logoUrl = 'uploads/<?php echo !empty($card['photo']) ? htmlspecialchars($card['photo']) : ''; ?>';
                            const img = new Image();
                            img.crossOrigin = 'anonymous';
                            
                            img.onload = function() {
                                const canvas = document.createElement('canvas');
                                canvas.width = qrSettings.size;
                                canvas.height = qrSettings.size;
                                const ctx = canvas.getContext('2d');
                                
                                // QR kod görselini canvas'a çiz
                                ctx.drawImage(imgElement, 0, 0, qrSettings.size, qrSettings.size);
                                
                                // Logo ekle
                                const logoSizePx = (qrSettings.size * qrSettings.logo_size) / 100;
                                const logoRatio = img.width / img.height;
                                let logoWidth, logoHeight;
                                
                                if (img.width > img.height) {
                                    logoWidth = logoSizePx;
                                    logoHeight = logoSizePx / logoRatio;
                                } else {
                                    logoHeight = logoSizePx;
                                    logoWidth = logoSizePx * logoRatio;
                                }
                                
                                const x = (qrSettings.size - logoWidth) / 2;
                                const y = (qrSettings.size - logoHeight) / 2;
                                
                                // Beyaz arka plan ekle
                                const whiteBgSize = logoSizePx * 1.2;
                                const whiteBgX = (qrSettings.size - whiteBgSize) / 2;
                                const whiteBgY = (qrSettings.size - whiteBgSize) / 2;
                                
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
                canvas.style.display = 'none';
            }
        }
        
        function closeQRModal() {
            document.getElementById('qrModal').classList.remove('show');
        }
        
        // Share Modal
        function shareCard() {
            document.getElementById('shareModal').classList.add('show');
            // Paylaşım tracking
            fetch('api/track-share.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'card_id=<?php echo $card['id']; ?>&platform=modal'
            }).catch(err => console.error('Tracking error:', err));
        }
        
        function closeShareModal() {
            document.getElementById('shareModal').classList.remove('show');
        }
        
        // Sosyal Medya Paylaşım Fonksiyonları
        function shareOnFacebook() {
            const url = encodeURIComponent(window.location.href);
            window.open('https://www.facebook.com/sharer/sharer.php?u=' + url, '_blank', 'width=600,height=400');
            trackShare('facebook');
        }
        
        function shareOnTwitter() {
            const url = encodeURIComponent(window.location.href);
            const text = encodeURIComponent('<?php echo htmlspecialchars($card['name']); ?> - Digital Card');
            window.open('https://twitter.com/intent/tweet?url=' + url + '&text=' + text, '_blank', 'width=600,height=400');
            trackShare('twitter');
        }
        
        function shareOnLinkedIn() {
            const url = encodeURIComponent(window.location.href);
            window.open('https://www.linkedin.com/sharing/share-offsite/?url=' + url, '_blank', 'width=600,height=400');
            trackShare('linkedin');
        }
        
        function shareOnWhatsApp() {
            const url = encodeURIComponent(window.location.href);
            const text = encodeURIComponent('<?php echo htmlspecialchars($card['name']); ?> - Digital Card');
            window.open('https://wa.me/?text=' + text + ' ' + url, '_blank');
            trackShare('whatsapp');
        }
        
        function shareOnTelegram() {
            const url = encodeURIComponent(window.location.href);
            const text = encodeURIComponent('<?php echo htmlspecialchars($card['name']); ?> - Digital Card');
            window.open('https://t.me/share/url?url=' + url + '&text=' + text, '_blank');
            trackShare('telegram');
        }
        
        function copyLink() {
            navigator.clipboard.writeText(window.location.href).then(() => {
                alert('Link kopyalandı! 📋');
                trackShare('copy');
            }).catch(err => {
                console.error('Copy failed:', err);
            });
        }
        
        function trackShare(platform) {
            fetch('api/track-share.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'card_id=<?php echo $card['id']; ?>&platform=' + platform
            }).catch(err => console.error('Tracking error:', err));
        }
        
        // vCard Export
        function downloadVCard() {
            const cardData = {
                name: '<?php echo htmlspecialchars($card['name']); ?>',
                title: '<?php echo htmlspecialchars($card['title']); ?>',
                email: '<?php 
                    $emailLink = null;
                    foreach ($links as $link) {
                        if ($link['category'] === 'İletişim' && (strpos($link['url'], 'mailto:') === 0 || strpos($link['url'], '@') !== false)) {
                            $emailLink = $link['url'];
                            break;
                        }
                    }
                    echo htmlspecialchars($emailLink ? str_replace('mailto:', '', $emailLink) : '');
                ?>',
                phone: '<?php 
                    $phoneLink = null;
                    foreach ($links as $link) {
                        if ($link['category'] === 'İletişim' && strpos($link['url'], 'tel:') === 0) {
                            $phoneLink = $link['url'];
                            break;
                        }
                    }
                    echo htmlspecialchars($phoneLink ? str_replace('tel:', '', $phoneLink) : '');
                ?>',
                website: '<?php 
                    $websiteLink = null;
                    foreach ($links as $link) {
                        if ($link['category'] === 'İletişim' && (strpos($link['url'], 'http://') === 0 || strpos($link['url'], 'https://') === 0)) {
                            $websiteLink = $link['url'];
                            break;
                        }
                    }
                    echo htmlspecialchars($websiteLink ?: '');
                ?>',
                address: '<?php 
                    $addressLink = null;
                    foreach ($links as $link) {
                        if ($link['category'] === 'İletişim' && strpos($link['url'], 'https://maps.google.com') === 0) {
                            $addressLink = $link['title'];
                            break;
                        }
                    }
                    echo htmlspecialchars($addressLink ?: '');
                ?>'
            };
            
            // vCard formatı oluştur
            let vcard = 'BEGIN:VCARD\n';
            vcard += 'VERSION:3.0\n';
            vcard += 'FN:' + cardData.name + '\n';
            if (cardData.title) vcard += 'TITLE:' + cardData.title + '\n';
            if (cardData.email) vcard += 'EMAIL:' + cardData.email + '\n';
            if (cardData.phone) vcard += 'TEL:' + cardData.phone + '\n';
            if (cardData.website) vcard += 'URL:' + cardData.website + '\n';
            if (cardData.address) vcard += 'ADR:;;' + cardData.address + ';;;;\n';
            vcard += 'URL:' + window.location.href + '\n';
            vcard += 'END:VCARD';
            
            // İndir
            const blob = new Blob([vcard], { type: 'text/vcard' });
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = '<?php echo htmlspecialchars($card['slug']); ?>.vcf';
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
            window.URL.revokeObjectURL(url);
            
            // Tracking
            fetch('api/track-vcard.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'card_id=<?php echo $card['id']; ?>'
            }).catch(err => console.error('Tracking error:', err));
        }
        
        // Link tıklama tracking
        function trackLinkClick(linkId, cardId, element) {
            // Asenkron olarak tracking yap (sayfa yönlendirmesini engellemez)
            fetch('api/track-click.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'link_id=' + linkId + '&card_id=' + cardId
            }).catch(err => console.error('Tracking error:', err));
        }
    </script>
    
    <!-- Google Analytics -->
    <?php 
    $analytics = getSiteSetting('google_analytics');
    if (!empty($analytics)): 
        echo $analytics;
    endif; 
    ?>
</body>
</html>

