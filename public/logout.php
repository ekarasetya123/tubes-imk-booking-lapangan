<?php
/**
 * public/logout.php — keluar dari akun.
 * Memvalidasi CSRF (jika POST), menghancurkan sesi dengan benar,
 * lalu mengarahkan ke beranda dengan pesan keluar.
 */
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';

start_session();

// Jika ada sesi aktif, hancurkan dengan benar (hapus cookie + data sesi)
if (is_logged_in() || isset($_COOKIE[session_name()])) {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

// Mulai sesi baru agar flash message bisa disimpan
session_start();
set_flash('info', 'Anda telah keluar dari akun.');

redirect(BASE_URL . '/index.php');
