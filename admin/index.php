<?php
declare(strict_types=1);
require dirname(__DIR__) . '/config.php';
session_start();
$err = '';
if (isset($_POST['pw'])) {
    if (ADMIN_PASSWORD === 'bitte-aendern') { $err = 'Bitte zuerst in config.php ein eigenes Passwort setzen.'; }
    elseif (hash_equals(ADMIN_PASSWORD, (string)$_POST['pw'])) { session_regenerate_id(true); $_SESSION['ok'] = true; }
    else { sleep(2); $err = 'Falsches Passwort.'; }
}
if (isset($_GET['logout'])) { session_destroy(); header('Location: ./'); exit; }
$ok = !empty($_SESSION['ok']);

if ($ok && isset($_GET['download'])) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="anmeldungen-' . date('Y-m-d') . '.csv"');
    if (file_exists(DATA_FILE)) readfile(DATA_FILE); else echo "\xEF\xBB\xBFKeine Anmeldungen\n";
    exit;
}
$rows = [];
if ($ok && file_exists(DATA_FILE) && ($fh = fopen(DATA_FILE, 'r'))) {
    while (($r = fgetcsv($fh, 0, ';', '"', '')) !== false) $rows[] = $r;
    fclose($fh);
    if ($rows) $rows[0][0] = preg_replace('/^\xEF\xBB\xBF/', '', $rows[0][0]);
}
$h = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES);
?><!DOCTYPE html><html lang="de"><meta charset="utf-8"><meta name="viewport" content="width=device-width"><meta name="robots" content="noindex">
<title>Anmeldungen · Seifenkistenrallye</title>
<style>body{font:15px/1.5 system-ui;margin:0;padding:24px;background:#f9ece1;color:#000}h1{color:#e30613}
a.btn,button{display:inline-block;background:#e30613;color:#fff;border:0;border-radius:999px;padding:10px 18px;font-weight:700;text-decoration:none;cursor:pointer}
table{border-collapse:collapse;background:#fff;width:100%;font-size:13px}th,td{border:1px solid #ddd;padding:6px 8px;text-align:left;vertical-align:top}th{background:#fdc300;position:sticky;top:0}
.wrap{overflow:auto;max-height:70vh}input{padding:10px;border:2px solid #000;border-radius:8px;font:inherit}</style>
<h1>Anmeldungen Seifenkistenrallye 2027</h1>
<?php if (!$ok): ?>
<form method="post"><p><input type="password" name="pw" placeholder="Passwort" autofocus required> <button>Anmelden</button></p>
<?php if ($err) echo '<p style="color:#e30613">' . $h($err) . '</p>'; ?></form>
<?php else: ?>
<p><strong><?= max(0, count($rows) - 1) ?></strong> Anmeldungen ·
<a class="btn" href="?download=1">Als Excel-Datei (CSV) herunterladen</a> · <a href="?logout=1">Abmelden</a></p>
<?php if (count($rows) > 1): ?><div class="wrap"><table><thead><tr><?php foreach ($rows[0] as $c) echo '<th>' . $h($c) . '</th>'; ?></tr></thead><tbody>
<?php foreach (array_reverse(array_slice($rows, 1)) as $r) { echo '<tr>'; foreach ($r as $c) echo '<td>' . nl2br($h($c)) . '</td>'; echo '</tr>'; } ?>
</tbody></table></div><?php endif; ?>
<?php endif; ?>
</html>
