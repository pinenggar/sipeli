<?php
/**
 * Logout handler.
 */

require_once __DIR__ . '/../includes/auth.php';

start_app_session();
logout_user();

start_app_session();
flash('success', 'Anda telah keluar dari aplikasi.');

redirect(url('pages/login.php'));
