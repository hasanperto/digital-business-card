<?php
require_once '../config.php';

if (!isUserLoggedIn()) {
    redirect('login.php');
}

$card_id = $_GET['id'] ?? 0;
$user_id = $_SESSION['user_id'];

// Kartın sahibini kontrol et
if (!isCardOwner($card_id, $user_id)) {
    redirect('dashboard.php');
}

// Kartı ve fotoğrafı getir
$stmt = $pdo->prepare("SELECT photo FROM cards WHERE id = ?");
$stmt->execute([$card_id]);
$card = $stmt->fetch();

if ($card) {
    // Fotoğrafı sil
    if ($card['photo'] && file_exists('../uploads/' . $card['photo'])) {
        unlink('../uploads/' . $card['photo']);
    }
    
    // Kartı sil (linkler CASCADE ile silinecek)
    $stmt = $pdo->prepare("DELETE FROM cards WHERE id = ?");
    $stmt->execute([$card_id]);
}

redirect('dashboard.php');
?>

