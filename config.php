<?php
// Render/hosting panelinden ortam değişkeni (ADMIN_PASS, APP_ID) verirsen onlar kullanılır.
define('ADMIN_PASS', getenv('ADMIN_PASS') ?: 'v7QWUwTb35fP0E');   // ilk iş bunu değiştir
define('APP_ID', getenv('APP_ID') ?: 'e3656fc12f558efb4f6e33ad02f2b7b9');
define('DB_PATH', getenv('DB_PATH') ?: __DIR__ . '/data/keys.sqlite');
date_default_timezone_set('Europe/Istanbul');

function db(): PDO {
    $dir = dirname(DB_PATH);
    if (!is_dir($dir)) mkdir($dir, 0775, true);
    if (!file_exists("$dir/.htaccess")) @file_put_contents("$dir/.htaccess", "Require all denied\nDeny from all\n");
    $db = new PDO('sqlite:' . DB_PATH);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->exec('PRAGMA busy_timeout=5000');
    $db->exec('CREATE TABLE IF NOT EXISTS keys(
        k TEXT PRIMARY KEY,
        days INTEGER NOT NULL,            -- 0 = sınırsız
        max_dev INTEGER NOT NULL DEFAULT 1,
        expires INTEGER,                  -- NULL = kullanılmadı, 0 = sınırsız
        banned INTEGER DEFAULT 0,
        note TEXT DEFAULT "",
        created INTEGER)');
    $db->exec('CREATE TABLE IF NOT EXISTS devices(
        k TEXT, hwid TEXT, first_seen INTEGER, PRIMARY KEY(k, hwid))');
    return $db;
}
