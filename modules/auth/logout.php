<?php

require_once __DIR__ . '/../../config/app.php';

logout();

setFlash('success', 'You have been logged out successfully.');
redirect(BASE_URL . '/modules/auth/login.php');
