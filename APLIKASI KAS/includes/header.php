<?php
/**
 * KasKita - Header Layout Component
 * File: includes/header.php
 */
require_once __DIR__ . '/../config.php';

// Pastikan user sudah login untuk semua halaman yang memanggil header layout ini
requireLogin();

$user = currentUser();
$currentPage = basename($_SERVER['PHP_SELF']);
$pageTitle = $pageTitle ?? APP_NAME;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="<?= APP_DESC ?>">
    <title><?= e($pageTitle) ?> — <?= APP_NAME ?></title>
    
    <!-- Script Anti-Flicker Mode Gelap / Terang -->
    <script>
        (function() {
            const savedTheme = localStorage.getItem('kaskita_theme') || 'light';
            document.documentElement.setAttribute('data-theme', savedTheme);
        })();
    </script>
    
    <!-- Google Fonts Inter & Outfit -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- CSS Utama KasKita -->
    <link rel="stylesheet" href="style.css">
</head>
<body class="app-layout">
    <div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar(false)"></div>
    <div class="layout-wrapper">

