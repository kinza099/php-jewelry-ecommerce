<?php
/**
 * Sign Out Handler
 * Aurélia Fine Jewelry
 */

declare(strict_types=1);

require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';

logout_user();
session_start();
flash('info', 'You have been signed out of your Aurélia account.');
redirect('index.php');
