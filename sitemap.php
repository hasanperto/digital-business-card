<?php
require_once 'config.php';

header("Content-Type: application/xml; charset=utf-8");

echo '<?xml version="1.0" encoding="UTF-8"?>';
?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
    <!-- Ana Sayfa -->
    <url>
        <loc><?php echo SITE_URL; ?></loc>
        <lastmod><?php echo date('Y-m-d'); ?></lastmod>
        <changefreq>daily</changefreq>
        <priority>1.0</priority>
    </url>
    
    <!-- Kullanıcı Sayfaları -->
    <url>
        <loc><?php echo SITE_URL; ?>/user/login.php</loc>
        <changefreq>monthly</changefreq>
        <priority>0.8</priority>
    </url>
    
    <?php if (getSiteSetting('allow_registration') == '1'): ?>
    <url>
        <loc><?php echo SITE_URL; ?>/user/register.php</loc>
        <changefreq>monthly</changefreq>
        <priority>0.8</priority>
    </url>
    <?php endif; ?>
    
    <!-- Aktif Kartlar -->
    <?php
    $stmt = $pdo->query("SELECT slug, updated_at FROM cards WHERE status = 'active' ORDER BY updated_at DESC");
    while ($card = $stmt->fetch()):
    ?>
    <url>
        <loc><?php echo SITE_URL; ?>/<?php echo $card['slug']; ?></loc>
        <lastmod><?php echo date('Y-m-d', strtotime($card['updated_at'])); ?></lastmod>
        <changefreq>weekly</changefreq>
        <priority>0.9</priority>
    </url>
    <?php endwhile; ?>
</urlset>

