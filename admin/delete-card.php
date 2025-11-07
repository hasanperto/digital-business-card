<?php
require_once '../config.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

if (isset($_GET['id'])) {
    $card_id = intval($_GET['id']);
    
    // Kartı sil (CASCADE ile linkler de silinecek)
    $stmt = $pdo->prepare("DELETE FROM cards WHERE id = ?");
    $stmt->execute([$card_id]);
    
    $success = 'Kart başarıyla silindi!';
}

redirect('dashboard.php');

