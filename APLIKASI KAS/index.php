<?php
/**
 * KasKita - Index / Entry Point
 * File: index.php
 */
require_once __DIR__ . '/config.php';

if (isLoggedIn()) {
    header("Location: dashboard.php");
    exit;
} else {
    header("Location: login.php");
    exit;
}

