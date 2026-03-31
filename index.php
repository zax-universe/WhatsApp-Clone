<?php
require_once __DIR__ . '/config/config.php';
if (sid()) { header('Location: app.php'); } else { header('Location: login.php'); }
exit;
