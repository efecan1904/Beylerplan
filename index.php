<?php
require 'config.php';
session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Strict']);
$csrf = $_SESSION['csrf'] ??= bin2hex(random_bytes(16));
$msg = '';
$post = $_SERVER['REQUEST_METHOD'] === 'POST';
if ($post && !hash_equals($csrf, $_POST['csrf'] ?? '')) exit('Oturum hatası, sayfayı yenile.');

const PLANS = ['daily' => ['Günlük', 1], 'weekly' => ['Haftalık', 7], 'monthly' => ['Aylık', 30],
               'yearly' => ['Yıllık', 365], 'unlimited' => ['Sınırsız', 0], 'custom' => ['Özel gün', null]];

if ($post && isset($_POST['pass'])) {
    sleep(1);
    if (ADMIN_PASS !== 'DEGISTIR' && hash_equals(ADMIN_PASS, $_POST['pass'])) {
        session_regenerate_id(true);
        $_SESSION['ok'] = true;
    } else $msg = 'Şifre yanlış veya henüz değiştirilmemiş (ADMIN_PASS).';
}
if ($post && ($_POST['act'] ?? '') === 'out') { session_destroy(); header('Location: ' . $_SERVER['SCRIPT_NAME']); exit; }
$ok = !empty($_SESSION['ok']);

if ($ok && $post && isset($_POST['act'])) {
    $db = db(); $k = (string)($_POST['k'] ?? ''); $act = $_POST['act'];
    if ($act === 'new') {
        $n   = max(1, min(500, (int)$_POST['n']));
        $dev = max(1, min(1000, (int)$_POST['dev']));
        $p   = PLANS[$_POST['plan'] ?? ''] ?? PLANS['monthly'];
        $d   = $p[1] ?? max(1, (int)$_POST['days']);
        $note = substr(trim((string)($_POST['note'] ?? '')), 0, 60);
        $db->exec('BEGIN');
        $s = $db->prepare('INSERT INTO keys(k,days,max_dev,note,created) VALUES(?,?,?,?,?)');
        for ($i = 0; $i < $n; $i++) $s->execute(['WROX-' . strtoupper(bin2hex(random_bytes(8))), $d, $dev, $note, time()]);
        $db->exec('COMMIT');
        $msg = "$n key üretildi.";
    } elseif ($act === 'reset') {
        $db->prepare('DELETE FROM devices WHERE k=?')->execute([$k]);
        $msg = 'Cihazlar sıfırlandı.';
    } elseif ($act === 'ban') {
        $db->prepare('UPDATE keys SET banned=1-banned WHERE k=?')->execute([$k]);
    } elseif ($act === 'del') {
        $db->prepare('DELETE FROM keys WHERE k=?')->execute([$k]);
        $db->prepare('DELETE FROM devices WHERE k=?')->execute([$k]);
    } elseif ($act === 'ext') {   // +30 gün
        $db->prepare('UPDATE keys SET days=days+30 WHERE k=? AND days>0 AND expires IS NULL')->execute([$k]);
        $db->prepare("UPDATE keys SET expires=MAX(expires,strftime('%s','now'))+2592000 WHERE k=? AND expires>0")->execute([$k]);
        $msg = '+30 gün eklendi.';
    } elseif ($act === 'dev') {   // cihaz limiti değiştir
        $db->prepare('UPDATE keys SET max_dev=? WHERE k=?')->execute([max(1, min(1000, (int)$_POST['dev'])), $k]);
    }
}
function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES); }
function durum(array $r): string {
    if ($r['banned']) return 'Engelli';
    if ($r['expires'] === null) return 'Kullanılmadı, ' . ($r['days'] > 0 ? $r['days'] . ' gün' : 'sınırsız');
    if ((int)$r['expires'] === 0) return 'Sınırsız';
    return $r['expires'] < time() ? 'Süresi doldu' : 'Bitiş: ' . date('d.m.Y H:i', $r['expires']);
}
?><!doctype html>
<html lang="tr"><meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>WROX Key Paneli</title>
<style>
:root{--bg:#0f1b2a;--fg:#e8f0f7;--card:#1a2a3d;--line:#345070;--acc:#7cc4f0;color-scheme:dark}
body{font:16px/1.5 system-ui,sans-serif;background:var(--bg);color:var(--fg);max-width:720px;margin:auto;padding:16px}
input,select,button{font:inherit;padding:8px 12px;border:1px solid var(--line);border-radius:6px;background:var(--card);color:var(--fg)}
button{color:var(--acc);cursor:pointer}
li{list-style:none;background:var(--card);border-left:4px solid var(--acc);padding:12px;margin:8px 0}
ul{padding:0}code{font-size:1.1em;user-select:all;word-break:break-all}
.row{display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin:8px 0}
.row input[type=number]{width:90px}form{margin:0}small{opacity:.75}
canvas{position:fixed;inset:0;width:100%;height:100%;z-index:-1;pointer-events:none}
footer{text-align:center;margin:24px 0}
</style>
<canvas id="kar"></canvas>
<script>
const c=document.getElementById('kar'),x=c.getContext('2d');
const boyut=()=>{c.width=innerWidth;c.height=innerHeight};addEventListener('resize',boyut);boyut();
const taneler=Array.from({length:120},()=>({x:Math.random(),y:Math.random(),r:1+Math.random()*2.5}));
(function ciz(){x.clearRect(0,0,c.width,c.height);x.fillStyle='#fff';
for(const t of taneler){t.y=(t.y+t.r*0.0006)%1;x.beginPath();x.arc(t.x*c.width+Math.sin(t.y*12+t.r*5)*15,t.y*c.height,t.r,0,7);x.fill()}
requestAnimationFrame(ciz)})();
</script>
<h1>WROX key paneli</h1>
<p><?=h($msg)?></p>
<?php if (!$ok): ?>
<form method="post"><input type="hidden" name="csrf" value="<?=$csrf?>">
<input type="password" name="pass" placeholder="WROX şifresi" required> <button>WROX giriş</button></form>
<?php else:
$url = 'https://' . $_SERVER['HTTP_HOST'] . rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\') . '/connect.php?id=' . APP_ID; ?>
<p>Script'ine bunu yapıştır:<br><code>ConnectionURL = "<?=h($url)?>",</code></p>
<form method="post"><input type="hidden" name="csrf" value="<?=$csrf?>"><input type="hidden" name="act" value="new">
<div class="row">
<label>Adet <input type="number" name="n" value="1" min="1" max="500"></label>
<label>Süre <select name="plan"><?php foreach (PLANS as $id => $p): ?><option value="<?=$id?>"<?=$id==='monthly'?' selected':''?>><?=h($p[0])?></option><?php endforeach ?></select></label>
<label>Özel gün <input type="number" name="days" value="10" min="1"></label>
<label>Cihaz sınırı <input type="number" name="dev" value="1" min="1" max="1000"></label>
</div>
<div class="row"><input name="note" placeholder="Not (müşteri adı vb.)" maxlength="60"> <button>WROX key üret</button></div></form>
<form method="post"><input type="hidden" name="csrf" value="<?=$csrf?>"><input type="hidden" name="act" value="out"><button>Çıkış</button></form>
<ul>
<?php foreach (db()->query('SELECT t.*, (SELECT COUNT(*) FROM devices d WHERE d.k=t.k) AS dc FROM keys t ORDER BY t.rowid DESC') as $r): ?>
<li><code><?=h($r['k'])?></code><br>
<?=h(durum($r))?> · Cihaz: <?=(int)$r['dc']?>/<?=(int)$r['max_dev']?><?php if ($r['note'] !== ''): ?> · <small><?=h($r['note'])?></small><?php endif ?>
<form method="post" class="row"><input type="hidden" name="csrf" value="<?=$csrf?>"><input type="hidden" name="k" value="<?=h($r['k'])?>">
<button name="act" value="reset">Cihazları sıfırla</button>
<button name="act" value="ban"><?= $r['banned'] ? 'Engeli kaldır' : 'Engelle' ?></button>
<button name="act" value="ext">+30 gün</button>
<button name="act" value="del" onclick="return confirm('Silinsin mi?')">Sil</button>
<input type="number" name="dev" value="<?=(int)$r['max_dev']?>" min="1" max="1000"><button name="act" value="dev">Sınırı kaydet</button></form></li>
<?php endforeach ?>
</ul>
<?php endif ?>
<footer>WROX</footer>
