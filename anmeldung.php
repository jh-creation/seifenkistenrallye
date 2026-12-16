<?php
declare(strict_types=1);
require __DIR__ . '/config.php';
date_default_timezone_set('Europe/Zurich');

$wantsJson = str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');
function done(bool $ok, string $error = ''): never {
    global $wantsJson;
    if ($wantsJson) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => $ok, 'error' => $error], JSON_UNESCAPED_UNICODE);
    } else {
        header('Content-Type: text/html; charset=utf-8');
        $t = $ok ? 'Danke für deine Anmeldung!' : 'Das hat nicht geklappt';
        $m = $ok ? 'Du bekommst gleich eine Bestätigung per Mail.' : htmlspecialchars($error);
        echo "<!DOCTYPE html><meta charset=utf-8><meta name=viewport content='width=device-width'><title>$t</title>"
           . "<body style='font-family:system-ui;max-width:600px;margin:60px auto;padding:0 20px'><h1>$t</h1><p>$m</p><p><a href='./'>Zurück zur Webseite</a></p>";
    }
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: ./#anmeldung'); exit; }
if (!empty($_POST['website'])) done(true); // Spam-Falle
if (time() > strtotime(DEADLINE)) done(false, 'Der Anmeldeschluss ist vorbei.');

$f = fn(string $k, int $max = 200) => mb_substr(trim(str_replace(["\r", "\0"], '', (string)($_POST[$k] ?? ''))), 0, $max);
$d = [
    'Kategorie'   => $f('kategorie', 20),
    'Vorname'     => $f('vorname'),
    'Name'        => $f('name'),
    'Jahrgang'    => $f('jahrgang', 4),
    'Kistenname'  => $f('kistenname'),
    'E-Mail'      => $f('email'),
    'Telefon'     => $f('telefon', 40),
    'Team'        => $f('team', 1000),
    'Erziehungsberechtigt' => $f('erziehungsberechtigt'),
    'Bemerkungen' => $f('bemerkungen', 2000),
    'Reglement'   => $f('reglement', 3),
    'Fotos'       => $f('fotos', 3),
];

$errors = [];
if (!in_array($d['Kategorie'], ['Kinder', 'Jugendliche', 'Erwachsene', 'Team'], true)) $errors[] = 'Kategorie';
foreach (['Vorname', 'Name', 'Kistenname'] as $k) if ($d[$k] === '') $errors[] = $k;
if (!preg_match('/^(19|20)\d\d$/', $d['Jahrgang'])) $errors[] = 'Jahrgang';
if (!filter_var($d['E-Mail'], FILTER_VALIDATE_EMAIL)) $errors[] = 'E-Mail';
if (in_array($d['Kategorie'], ['Kinder', 'Jugendliche'], true) && $d['Erziehungsberechtigt'] === '') $errors[] = 'Erziehungsberechtigte Person';
if ($d['Reglement'] !== 'ja' || $d['Fotos'] !== 'ja') $errors[] = 'Einverständnis';
if ($errors) done(false, 'Bitte prüfen: ' . implode(', ', $errors) . '.');

// Speichern
$row = ['Eingang' => date('Y-m-d H:i:s')] + $d;
if (!is_dir(dirname(DATA_FILE))) mkdir(dirname(DATA_FILE), 0750, true);
$new = !file_exists(DATA_FILE);
$fh = fopen(DATA_FILE, 'a');
if (!$fh || !flock($fh, LOCK_EX)) done(false, 'Speichern fehlgeschlagen. Bitte später nochmals versuchen.');
if ($new) { fwrite($fh, "\xEF\xBB\xBF"); fputcsv($fh, array_keys($row), ';', '"', ''); }
// Formeln in Excel verhindern
$safe = array_map(fn($v) => preg_match('/^[=+\-@\t]/', (string)$v) ? "'" . $v : $v, array_values($row));
fputcsv($fh, $safe, ';', '"', '');
flock($fh, LOCK_UN); fclose($fh);

// Mails
function send(string $to, string $subject, string $body, string $replyTo): bool {
    $headers = [
        'From' => '=?UTF-8?B?' . base64_encode(MAIL_FROM_NAME) . '?= <' . MAIL_FROM . '>',
        'Reply-To' => $replyTo,
        'MIME-Version' => '1.0',
        'Content-Type' => 'text/plain; charset=UTF-8',
        'Content-Transfer-Encoding' => '8bit',
    ];
    return @mail($to, '=?UTF-8?B?' . base64_encode($subject) . '?=', $body, $headers, '-f' . MAIL_FROM);
}
$lines = '';
foreach ($row as $k => $v) if ($v !== '') $lines .= str_pad($k . ':', 22) . $v . "\n";

send(MAIL_TO, "Neue Anmeldung: {$d['Vorname']} {$d['Name']} ({$d['Kategorie']})",
     "Neue Anmeldung für die Seifenkistenrallye 2027:\n\n$lines", $d['E-Mail']);

$kosten = in_array($d['Kategorie'], ['Erwachsene', 'Team'], true) ? 'CHF 20.–' : 'gratis';
send($d['E-Mail'], 'Deine Anmeldung zur 3. Horwer Seifenkistenrallye',
     "Hallo {$d['Vorname']}\n\nDanke für deine Anmeldung zur 3. Horwer Seifenkistenrallye am Samstag, 12. Juni 2027 beim Spycher am Felmismoosweg 1 in Horw.\n\n"
   . "Kategorie: {$d['Kategorie']}\nKiste/Team: {$d['Kistenname']}\nStartgeld: $kosten\n\n"
   . "Denk daran: Helm und funktionierende Bremsen sind Pflicht. Die Kiste darf maximal 1.20 m breit, 2.50 m lang und 1.80 m hoch sein.\n\n"
   . "Weitere Infos folgen vor dem Renntag. Fragen? Antworte einfach auf diese Mail.\n\nSportliche Grüsse\nVerein Horwer Seifenkistenrallye", MAIL_REPLY_TO);

done(true);
