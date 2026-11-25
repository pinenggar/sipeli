<?php
/**
 * Entry point — redirect to dashboard or login.
 */

require_once __DIR__ . '/includes/auth.php';

start_app_session();

redirect(url(is_logged_in() ? 'pages/dashboard.php' : 'pages/login.php'));
