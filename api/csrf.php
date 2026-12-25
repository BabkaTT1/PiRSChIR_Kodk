<?php
require __DIR__ . '/config.php';
startDbSession();

// Токен привязан к сессии; для анонимных пользователей тоже работает
$token = csrfToken();

header('X-CSRF-Token: ' . $token);
jsonResponse(['csrf_token' => $token]);