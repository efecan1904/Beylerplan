<?php
require 'config.php';
header('Content-Type: text/plain; charset=utf-8');
if (!hash_equals(APP_ID, (string)($_GET['id'] ?? ''))) exit('ERR|WROX: Geçersiz id');
$key  = substr((string)($_GET['key'] ?? ''), 0, 64);
$hwid = substr((string)($_GET['hwid'] ?? ''), 0, 128);
if ($key === '' || $hwid === '') exit('ERR|WROX: Eksik bilgi');

function verify(PDO $db, string $key, string $hwid): string {
    $s = $db->prepare('SELECT * FROM keys WHERE k=?');
    $s->execute([$key]);
    $r = $s->fetch(PDO::FETCH_ASSOC);
    if (!$r) return 'ERR|WROX: Geçersiz key';
    if ($r['banned']) return 'ERR|WROX: Key engelli';

    if ($r['expires'] === null) {   // ilk kullanım: süreyi başlat
        $r['expires'] = (int)$r['days'] > 0 ? time() + (int)$r['days'] * 86400 : 0;
        $db->prepare('UPDATE keys SET expires=? WHERE k=?')->execute([$r['expires'], $key]);
    }
    $exp = (int)$r['expires'];
    if ($exp > 0 && $exp < time()) return 'ERR|WROX: Süre dolmuş';

    $s = $db->prepare('SELECT 1 FROM devices WHERE k=? AND hwid=?');
    $s->execute([$key, $hwid]);
    if (!$s->fetchColumn()) {       // yeni cihaz: limite bak
        $s = $db->prepare('SELECT COUNT(*) FROM devices WHERE k=?');
        $s->execute([$key]);
        if ((int)$s->fetchColumn() >= (int)$r['max_dev'])
            return 'ERR|WROX: Cihaz limiti dolu (' . (int)$r['max_dev'] . ')';
        $db->prepare('INSERT INTO devices(k,hwid,first_seen) VALUES(?,?,?)')->execute([$key, $hwid, time()]);
    }
    return 'OK|WROX ' . ($exp ? date('d.m.Y H:i', $exp) : 'Sınırsız');
}

$db = db();
$db->exec('BEGIN IMMEDIATE');
try { $out = verify($db, $key, $hwid); $db->exec('COMMIT'); }
catch (Throwable $e) { $db->exec('ROLLBACK'); $out = 'ERR|WROX: Sunucu hatası'; }
echo $out;
