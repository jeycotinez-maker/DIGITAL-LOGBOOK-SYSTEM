<?php
$config = require __DIR__.'/../vendor/laravel/framework/config/app.php';
$config['display_timezone'] = env('APP_DISPLAY_TIMEZONE', 'Asia/Manila');

return $config;
