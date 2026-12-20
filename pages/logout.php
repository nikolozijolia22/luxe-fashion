<?php
require_once '../includes/config.php';
session_destroy();
session_start();
setFlash('success', 'You have been logged out.');
redirect(SITE_URL . '/');
