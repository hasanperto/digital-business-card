<?php
require_once '../config.php';
require_once '../includes/languages.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $lang = isset($_POST['lang']) ? clean($_POST['lang']) : '';
    $remember = isset($_POST['remember']) ? (bool)$_POST['remember'] : false;
    
    if (in_array($lang, ['tr', 'en', 'de'])) {
        if ($remember) {
            saveLanguage($lang);
        } else {
            $_SESSION['language'] = $lang;
        }
        
        echo json_encode(['success' => true, 'lang' => $lang]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Invalid language']);
    }
} else {
    echo json_encode(['success' => false, 'error' => 'Invalid request']);
}

