<?php
// Database Configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'kartvizit_db');

// Site Configuration
define('SITE_URL', 'http://localhost/kartvizit');
define('ADMIN_EMAIL', 'admin@example.com');

// Database Connection
try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
} catch(PDOException $e) {
    die("Veritabanı bağlantısı başarısız: " . $e->getMessage());
}

// Session Start
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Helper Functions - Yardımcı Fonksiyonlar

// Admin kontrolü
function isLoggedIn() {
    return isset($_SESSION['admin_id']);
}

// Kullanıcı kontrolü
function isUserLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Yönlendirme
function redirect($url) {
    header("Location: " . $url);
    exit();
}

// Veri temizleme
function clean($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

// Slug oluşturma
function createSlug($text) {
    $text = strtolower($text);
    $text = preg_replace('/[^a-z0-9]+/', '-', $text);
    $text = trim($text, '-');
    return $text;
}

// Kartın sahibini kontrol et
function isCardOwner($card_id, $user_id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT user_id FROM cards WHERE id = ?");
    $stmt->execute([$card_id]);
    $card = $stmt->fetch();
    return $card && $card['user_id'] == $user_id;
}

// Site ayarlarını yükle
function getSiteSetting($key, $default = '') {
    global $pdo;
    static $settings = null;
    
    // İlk çağrıda tüm ayarları yükle (cache)
    if ($settings === null) {
        try {
            // Tablo var mı kontrol et
            $stmt = $pdo->query("SHOW TABLES LIKE 'site_settings'");
            if ($stmt->rowCount() > 0) {
                $stmt = $pdo->query("SELECT setting_key, setting_value FROM site_settings");
                $settings = [];
                while ($row = $stmt->fetch()) {
                    $settings[$row['setting_key']] = $row['setting_value'];
                }
            } else {
                $settings = [];
            }
        } catch (PDOException $e) {
            // Tablo yoksa boş array
            $settings = [];
        }
    }
    
    return isset($settings[$key]) ? $settings[$key] : $default;
}

// Site ayarını güncelle
function updateSiteSetting($key, $value) {
    global $pdo;
    $stmt = $pdo->prepare("INSERT INTO site_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = ?");
    return $stmt->execute([$key, $value, $value]);
}

// Abonelik Plan Fonksiyonları

// Kullanıcının plan bilgisini al
function getUserPlan($user_id) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("SELECT subscription_plan, subscription_expires_at FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $user = $stmt->fetch();
        
        if (!$user) {
            return null;
        }
        
        // Plan süresi dolmuş mu kontrol et
        if ($user['subscription_expires_at'] && strtotime($user['subscription_expires_at']) < time()) {
            // Süresi dolmuşsa normal plana düşür
            $stmt = $pdo->prepare("UPDATE users SET subscription_plan = 'normal', subscription_expires_at = NULL WHERE id = ?");
            $stmt->execute([$user_id]);
            $user['subscription_plan'] = 'normal';
        }
        
        return $user['subscription_plan'];
    } catch(PDOException $e) {
        return 'normal';
    }
}

// Plan detaylarını al
function getPlanDetails($plan_key) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("SELECT * FROM subscription_plans WHERE plan_key = ? AND is_active = 1");
        $stmt->execute([$plan_key]);
        $plan = $stmt->fetch();
        
        if (!$plan) {
            // Varsayılan normal plan
            return [
                'plan_key' => 'normal',
                'plan_name' => 'Normal',
                'max_cards' => 1,
                'allowed_categories' => ['İletişim', 'Sosyal Medya', 'Proje'],
                'max_links_per_card' => 20,
                'max_photo_size' => 2097152,
                'qr_customization' => 0,
                'advanced_stats' => 0,
                'custom_domain' => 0,
                'priority_support' => 0,
                'price' => 0.00
            ];
        }
        
        // Kategorileri array'e çevir
        if (is_string($plan['allowed_categories'])) {
            $plan['allowed_categories'] = array_map('trim', explode(',', $plan['allowed_categories']));
        }
        
        return $plan;
    } catch(PDOException $e) {
        return null;
    }
}

// Kullanıcının plan özelliklerini al
function getUserPlanFeatures($user_id) {
    $plan_key = getUserPlan($user_id);
    return getPlanDetails($plan_key);
}

// Kullanıcının kart sayısını kontrol et
function canUserCreateCard($user_id) {
    global $pdo;
    $plan = getUserPlanFeatures($user_id);
    
    if (!$plan) {
        return false;
    }
    
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM cards WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $current_cards = $stmt->fetchColumn();
    
    return $current_cards < $plan['max_cards'];
}

// Kategori kullanımını kontrol et
function isCategoryAllowed($user_id, $category) {
    $plan = getUserPlanFeatures($user_id);
    
    if (!$plan) {
        return false;
    }
    
    return in_array($category, $plan['allowed_categories']);
}

// Link sayısını kontrol et
function canUserAddLink($user_id, $card_id) {
    global $pdo;
    $plan = getUserPlanFeatures($user_id);
    
    if (!$plan) {
        return false;
    }
    
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM links WHERE card_id = ?");
    $stmt->execute([$card_id]);
    $current_links = $stmt->fetchColumn();
    
    return $current_links < $plan['max_links_per_card'];
}

// Fotoğraf boyutunu kontrol et
function isPhotoSizeAllowed($user_id, $file_size) {
    $plan = getUserPlanFeatures($user_id);
    
    if (!$plan) {
        return false;
    }
    
    return $file_size <= $plan['max_photo_size'];
}

// QR özelleştirme kontrolü
function canUserCustomizeQR($user_id) {
    $plan = getUserPlanFeatures($user_id);
    return $plan && $plan['qr_customization'] == 1;
}

// Gelişmiş istatistik kontrolü
function canUserViewAdvancedStats($user_id) {
    $plan = getUserPlanFeatures($user_id);
    return $plan && $plan['advanced_stats'] == 1;
}

// ========== YENİ ÖZELLİKLER - HELPER FONKSİYONLAR ==========

// User agent'dan tarayıcı bilgisi çıkar
function getBrowserFromUserAgent($user_agent) {
    if (empty($user_agent)) return 'Unknown';
    
    if (preg_match('/Chrome/i', $user_agent) && !preg_match('/Edg|OPR/i', $user_agent)) return 'Chrome';
    if (preg_match('/Firefox/i', $user_agent)) return 'Firefox';
    if (preg_match('/Safari/i', $user_agent) && !preg_match('/Chrome/i', $user_agent)) return 'Safari';
    if (preg_match('/Edg/i', $user_agent)) return 'Edge';
    if (preg_match('/OPR/i', $user_agent)) return 'Opera';
    if (preg_match('/MSIE|Trident/i', $user_agent)) return 'IE';
    if (preg_match('/Brave/i', $user_agent)) return 'Brave';
    
    return 'Other';
}

// User agent'dan işletim sistemi bilgisi çıkar
function getOSFromUserAgent($user_agent) {
    if (empty($user_agent)) return 'Unknown';
    
    if (preg_match('/Windows NT 10/i', $user_agent)) return 'Windows 10';
    if (preg_match('/Windows NT 6.3/i', $user_agent)) return 'Windows 8.1';
    if (preg_match('/Windows NT 6.2/i', $user_agent)) return 'Windows 8';
    if (preg_match('/Windows NT 6.1/i', $user_agent)) return 'Windows 7';
    if (preg_match('/Windows/i', $user_agent)) return 'Windows';
    if (preg_match('/Mac OS X/i', $user_agent)) return 'macOS';
    if (preg_match('/Linux/i', $user_agent)) return 'Linux';
    if (preg_match('/Android/i', $user_agent)) return 'Android';
    if (preg_match('/iOS|iPhone|iPad/i', $user_agent)) return 'iOS';
    
    return 'Other';
}

// User agent'dan cihaz tipi çıkar
function getDeviceTypeFromUserAgent($user_agent) {
    if (empty($user_agent)) return 'desktop';
    
    if (preg_match('/mobile|android|iphone|ipod/i', $user_agent)) return 'mobile';
    if (preg_match('/tablet|ipad/i', $user_agent)) return 'tablet';
    
    return 'desktop';
}

// Link tıklama kaydet
function trackLinkClick($link_id, $card_id) {
    global $pdo;
    try {
        // Tablo var mı kontrol et
        $stmt = $pdo->query("SHOW TABLES LIKE 'link_clicks'");
        if ($stmt->rowCount() == 0) {
            return false; // Tablo yoksa sessizce false döndür
        }
        
        $ip = $_SERVER['REMOTE_ADDR'] ?? null;
        $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? null;
        $referrer = $_SERVER['HTTP_REFERER'] ?? null;
        
        // Cihaz, tarayıcı ve OS bilgilerini çıkar
        $device_type = getDeviceTypeFromUserAgent($user_agent);
        $browser = getBrowserFromUserAgent($user_agent);
        $os = getOSFromUserAgent($user_agent);
        $country = getCountryFromIP($ip);
        
        // Kolonların varlığını kontrol et
        $columns = [];
        $values = [];
        $placeholders = [];
        
        $columns[] = 'link_id';
        $values[] = $link_id;
        $placeholders[] = '?';
        
        $columns[] = 'card_id';
        $values[] = $card_id;
        $placeholders[] = '?';
        
        $columns[] = 'ip_address';
        $values[] = $ip;
        $placeholders[] = '?';
        
        $columns[] = 'user_agent';
        $values[] = $user_agent;
        $placeholders[] = '?';
        
        $columns[] = 'referrer';
        $values[] = $referrer;
        $placeholders[] = '?';
        
        // Yeni kolonlar varsa ekle
        try {
            $stmt = $pdo->query("SHOW COLUMNS FROM link_clicks LIKE 'device_type'");
            if ($stmt->rowCount() > 0) {
                $columns[] = 'device_type';
                $values[] = $device_type;
                $placeholders[] = '?';
            }
        } catch(PDOException $e) {}
        
        try {
            $stmt = $pdo->query("SHOW COLUMNS FROM link_clicks LIKE 'browser'");
            if ($stmt->rowCount() > 0) {
                $columns[] = 'browser';
                $values[] = $browser;
                $placeholders[] = '?';
            }
        } catch(PDOException $e) {}
        
        try {
            $stmt = $pdo->query("SHOW COLUMNS FROM link_clicks LIKE 'os'");
            if ($stmt->rowCount() > 0) {
                $columns[] = 'os';
                $values[] = $os;
                $placeholders[] = '?';
            }
        } catch(PDOException $e) {}
        
        try {
            $stmt = $pdo->query("SHOW COLUMNS FROM link_clicks LIKE 'country'");
            if ($stmt->rowCount() > 0) {
                $columns[] = 'country';
                $values[] = $country;
                $placeholders[] = '?';
            }
        } catch(PDOException $e) {}
        
        $sql = "INSERT INTO link_clicks (" . implode(', ', $columns) . ") VALUES (" . implode(', ', $placeholders) . ")";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($values);
        return true;
    } catch(PDOException $e) {
        return false;
    }
}

// Aktivite logu kaydet
function logActivity($action, $entity_type = null, $entity_id = null, $description = null) {
    global $pdo;
    try {
        // Tablo var mı kontrol et
        $stmt = $pdo->query("SHOW TABLES LIKE 'activity_logs'");
        if ($stmt->rowCount() == 0) {
            return false; // Tablo yoksa sessizce false döndür
        }
        
        $user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;
        $admin_id = isset($_SESSION['admin_id']) ? $_SESSION['admin_id'] : null;
        
        $stmt = $pdo->prepare("INSERT INTO activity_logs (user_id, admin_id, action, entity_type, entity_id, description, ip_address, user_agent) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $user_id,
            $admin_id,
            $action,
            $entity_type,
            $entity_id,
            $description,
            $_SERVER['REMOTE_ADDR'] ?? null,
            $_SERVER['HTTP_USER_AGENT'] ?? null
        ]);
        return true;
    } catch(PDOException $e) {
        return false;
    }
}

// Bildirim oluştur
function createNotification($user_id, $type, $title, $message = null) {
    global $pdo;
    try {
        // Tablo var mı kontrol et
        $stmt = $pdo->query("SHOW TABLES LIKE 'notifications'");
        if ($stmt->rowCount() == 0) {
            return false; // Tablo yoksa sessizce false döndür
        }
        
        $stmt = $pdo->prepare("INSERT INTO notifications (user_id, type, title, message) VALUES (?, ?, ?, ?)");
        return $stmt->execute([$user_id, $type, $title, $message]);
    } catch(PDOException $e) {
        return false;
    }
}

// Rate limiting kontrolü
function checkRateLimit($identifier, $action, $max_attempts = 5, $lock_duration = 900) {
    global $pdo;
    try {
        // Tablo var mı kontrol et
        $stmt = $pdo->query("SHOW TABLES LIKE 'rate_limits'");
        if ($stmt->rowCount() == 0) {
            return true; // Tablo yoksa izin ver
        }
        
        $stmt = $pdo->prepare("SELECT * FROM rate_limits WHERE identifier = ? AND action = ?");
        $stmt->execute([$identifier, $action]);
        $rate_limit = $stmt->fetch();
        
        if ($rate_limit) {
            // Kilitli mi kontrol et
            if ($rate_limit['locked_until'] && strtotime($rate_limit['locked_until']) > time()) {
                return false; // Hala kilitli
            }
            
            // Kilit süresi dolmuşsa sıfırla
            if ($rate_limit['locked_until'] && strtotime($rate_limit['locked_until']) <= time()) {
                $stmt = $pdo->prepare("UPDATE rate_limits SET attempts = 1, locked_until = NULL, last_attempt = NOW() WHERE id = ?");
                $stmt->execute([$rate_limit['id']]);
                return true;
            }
            
            // Son deneme 1 saatten eskiyse sıfırla
            if (strtotime($rate_limit['last_attempt']) < time() - 3600) {
                $stmt = $pdo->prepare("UPDATE rate_limits SET attempts = 1, last_attempt = NOW() WHERE id = ?");
                $stmt->execute([$rate_limit['id']]);
                return true;
            }
            
            // Deneme sayısını artır
            $new_attempts = $rate_limit['attempts'] + 1;
            if ($new_attempts >= $max_attempts) {
                // Kilit
                $lock_until = date('Y-m-d H:i:s', time() + $lock_duration);
                $stmt = $pdo->prepare("UPDATE rate_limits SET attempts = ?, locked_until = ?, last_attempt = NOW() WHERE id = ?");
                $stmt->execute([$new_attempts, $lock_until, $rate_limit['id']]);
                return false;
            } else {
                $stmt = $pdo->prepare("UPDATE rate_limits SET attempts = ?, last_attempt = NOW() WHERE id = ?");
                $stmt->execute([$new_attempts, $rate_limit['id']]);
                return true;
            }
        } else {
            // İlk deneme
            $stmt = $pdo->prepare("INSERT INTO rate_limits (identifier, action, attempts, last_attempt) VALUES (?, ?, 1, NOW())");
            $stmt->execute([$identifier, $action]);
            return true;
        }
    } catch(PDOException $e) {
        return true; // Hata durumunda izin ver
    }
}

// IP adresinden ülke bilgisi al (basit versiyon)
function getCountryFromIP($ip) {
    // Basit bir implementasyon - gerçekte bir IP geolocation servisi kullanılmalı
    // Şimdilik null döndürüyoruz, daha sonra bir servis entegre edilebilir
    return null;
}

// Ziyaretçi bilgilerini kaydet
function trackVisitor($card_id) {
    global $pdo;
    try {
        // Tablo var mı kontrol et
        $stmt = $pdo->query("SHOW TABLES LIKE 'visitor_locations'");
        if ($stmt->rowCount() == 0) {
            return false; // Tablo yoksa sessizce false döndür
        }
        
        $ip = $_SERVER['REMOTE_ADDR'] ?? null;
        $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? null;
        
        // Basit device detection
        $device_type = 'desktop';
        if (preg_match('/mobile|android|iphone|ipad/i', $user_agent)) {
            $device_type = 'mobile';
        } elseif (preg_match('/tablet|ipad/i', $user_agent)) {
            $device_type = 'tablet';
        }
        
        // Browser detection
        $browser = 'unknown';
        if (preg_match('/chrome/i', $user_agent)) $browser = 'Chrome';
        elseif (preg_match('/firefox/i', $user_agent)) $browser = 'Firefox';
        elseif (preg_match('/safari/i', $user_agent)) $browser = 'Safari';
        elseif (preg_match('/edge/i', $user_agent)) $browser = 'Edge';
        
        // OS detection
        $os = 'unknown';
        if (preg_match('/windows/i', $user_agent)) $os = 'Windows';
        elseif (preg_match('/mac/i', $user_agent)) $os = 'macOS';
        elseif (preg_match('/linux/i', $user_agent)) $os = 'Linux';
        elseif (preg_match('/android/i', $user_agent)) $os = 'Android';
        elseif (preg_match('/ios|iphone|ipad/i', $user_agent)) $os = 'iOS';
        
        $country = getCountryFromIP($ip);
        
        $stmt = $pdo->prepare("INSERT INTO visitor_locations (card_id, ip_address, country, city, device_type, browser, os) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$card_id, $ip, $country, null, $device_type, $browser, $os]);
        return true;
    } catch(PDOException $e) {
        return false;
    }
}

// Sosyal medya paylaşımını kaydet
function trackSocialShare($card_id, $platform) {
    global $pdo;
    try {
        // Tablo var mı kontrol et
        $stmt = $pdo->query("SHOW TABLES LIKE 'social_shares'");
        if ($stmt->rowCount() == 0) {
            return false; // Tablo yoksa sessizce false döndür
        }
        
        $stmt = $pdo->prepare("INSERT INTO social_shares (card_id, platform, ip_address) VALUES (?, ?, ?)");
        $stmt->execute([$card_id, $platform, $_SERVER['REMOTE_ADDR'] ?? null]);
        return true;
    } catch(PDOException $e) {
        return false;
    }
}

// vCard indirmesini kaydet
function trackVCardDownload($card_id) {
    global $pdo;
    try {
        // Tablo var mı kontrol et
        $stmt = $pdo->query("SHOW TABLES LIKE 'vcard_downloads'");
        if ($stmt->rowCount() == 0) {
            return false; // Tablo yoksa sessizce false döndür
        }
        
        $stmt = $pdo->prepare("INSERT INTO vcard_downloads (card_id, ip_address) VALUES (?, ?)");
        $stmt->execute([$card_id, $_SERVER['REMOTE_ADDR'] ?? null]);
        return true;
    } catch(PDOException $e) {
        return false;
    }
}

// Şifre sıfırlama token oluştur
function createPasswordResetToken($email) {
    global $pdo;
    try {
        // Tablo var mı kontrol et
        $stmt = $pdo->query("SHOW TABLES LIKE 'password_resets'");
        if ($stmt->rowCount() == 0) {
            return false; // Tablo yoksa false döndür
        }
        
        // Eski tokenları sil
        $stmt = $pdo->prepare("DELETE FROM password_resets WHERE email = ? OR expires_at < NOW()");
        $stmt->execute([$email]);
        
        // Yeni token oluştur
        $token = bin2hex(random_bytes(32));
        $expires_at = date('Y-m-d H:i:s', time() + 3600); // 1 saat
        
        $stmt = $pdo->prepare("INSERT INTO password_resets (email, token, expires_at) VALUES (?, ?, ?)");
        $stmt->execute([$email, $token, $expires_at]);
        
        return $token;
    } catch(PDOException $e) {
        return false;
    }
}

// Şifre sıfırlama token doğrula
function verifyPasswordResetToken($token) {
    global $pdo;
    try {
        // Tablo var mı kontrol et
        $stmt = $pdo->query("SHOW TABLES LIKE 'password_resets'");
        if ($stmt->rowCount() == 0) {
            return false; // Tablo yoksa false döndür
        }
        
        $stmt = $pdo->prepare("SELECT * FROM password_resets WHERE token = ? AND expires_at > NOW() AND used = 0");
        $stmt->execute([$token]);
        return $stmt->fetch();
    } catch(PDOException $e) {
        return false;
    }
}

// Token'ı kullanıldı olarak işaretle
function markTokenAsUsed($token) {
    global $pdo;
    try {
        // Tablo var mı kontrol et
        $stmt = $pdo->query("SHOW TABLES LIKE 'password_resets'");
        if ($stmt->rowCount() == 0) {
            return false; // Tablo yoksa false döndür
        }
        
        $stmt = $pdo->prepare("UPDATE password_resets SET used = 1 WHERE token = ?");
        return $stmt->execute([$token]);
    } catch(PDOException $e) {
        return false;
    }
}

// E-posta gönder (basit versiyon - gerçekte SMTP kullanılmalı)
function sendEmail($to, $subject, $message, $headers = null) {
    if ($headers === null) {
        $headers = "From: " . ADMIN_EMAIL . "\r\n";
        $headers .= "Reply-To: " . ADMIN_EMAIL . "\r\n";
        $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
    }
    
    // Gerçek bir e-posta servisi entegre edilmeli (PHPMailer, SwiftMailer vb.)
    // Şimdilik sadece logluyoruz
    logActivity('email_sent', 'email', null, "Email sent to: $to");
    
    // Test için mail() fonksiyonunu kullanıyoruz
    return @mail($to, $subject, $message, $headers);
}
?>
