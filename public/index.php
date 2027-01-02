<?php
declare(strict_types=1);
// Fehlerdetails nur ins Protokoll, nie auf die Seite
ini_set('display_errors', '0');
// Fremde Seiten dürfen die App nicht einbetten
header('X-Frame-Options: DENY');
// Statusseite für die Überwachung, ohne Session
if (($_GET['p'] ?? '') === 'health') {
    require __DIR__ . '/../src/health.php';
    header('Content-Type: text/plain; charset=utf-8');
    header('Cache-Control: no-store');
    $ok = health_ok();
    http_response_code($ok ? 200 : 503);
    exit($ok ? 'OK' : 'Datenbank nicht verfügbar');
}
// Session-Cookie: kein Zugriff per JavaScript, nicht bei Anfragen fremder Seiten, bei HTTPS nur verschlüsselt
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => !in_array($_SERVER['HTTPS'] ?? '', ['', 'off'], true)]);
session_start();
require __DIR__ . '/../src/version.php';
require __DIR__ . '/../src/db.php';
require __DIR__ . '/../src/payroll.php';
require __DIR__ . '/../src/import.php';
require __DIR__ . '/../src/qr.php';

// Prüfziffer der AHV-Nummer (EAN-13): Ziffern abwechselnd mit 1 und 3 gewichten
function ahv_ok(string $n): bool {
    if (!preg_match('/^756\d{10}$/D', $n)) return false;
    $sum = 0;
    for ($i = 0; $i < 12; $i++) $sum += (int)$n[$i] * ($i % 2 ? 3 : 1);
    return (10 - $sum % 10) % 10 === (int)$n[12];
}
// Datum und Zeiten aus dem Formular und eine Fehlermeldung, falls etwas nicht stimmt
function posted_times(): array {
    $day = (string)($_POST['day'] ?? '');
    $from = ($_POST['from_h'] ?? '') . ':' . ($_POST['from_m'] ?? ''); $to = ($_POST['to_h'] ?? '') . ':' . ($_POST['to_m'] ?? '');
    $valid = '/^([01]\d|2[0-3]):(00|15|30|45)$/D';
    $error = null;
    if (import_day($day) !== $day) $error = 'Nicht gespeichert: Das Datum ist ungültig.';
    elseif (!preg_match($valid, $from) || !preg_match($valid, $to) || $to <= $from) $error = 'Nicht gespeichert: Die Endzeit muss nach der Anfangszeit liegen.';
    return [$day, $from, $to, $error];
}
function e($v): string { return htmlspecialchars((string)$v); }
function chf(int $r): string { return number_format($r / 100, 2, '.', "'"); }
$set = array_column(q('SELECT * FROM settings'), 'v', 'k');
$colorblind = ($set['palette'] ?? '') === 'colorblind';
$filled = ($set['private_style'] ?? '') === 'filled';
$rates = array_keys(PCT_COLUMNS);
$token = $_SESSION['t'] ??= bin2hex(random_bytes(16));
$page = in_array($_GET['p'] ?? '', ['payroll', 'year', 'stats', 'admin'], true) ? $_GET['p'] : 'time';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($token, $_POST['t'] ?? '')) { http_response_code(403); exit('Ungültige Anfrage'); }
    $a = $_POST['a'];
    if ($a === 'employee') {
        // Schweizer IBAN (CH2!n5!n12!c): CH, 7 Ziffern, dann 12 Ziffern oder Buchstaben; Leerzeichen sind erlaubt; das Feld darf leer bleiben
        $iban = strtoupper(preg_replace('/\s+/', '', $_POST['iban']));
        $rate = str_replace(',', '.', trim($_POST['rate']));
        $number = '/^\d+(\.\d{1,2})?$/D';
        // AHV-Nummer (756 und 10 Ziffern) und Geburtsdatum sind freiwillig
        $ahv = preg_replace('/[\s.]+/', '', $_POST['ahv'] ?? '');
        $birthday = trim($_POST['birthday'] ?? '');
        $date = DateTime::createFromFormat('!Y-m-d', $birthday);
        if (!preg_match($number, $rate) || !preg_match('/^\d*$/D', trim($_POST['zip']))) {
            $_SESSION['error'] = 'Nicht gespeichert: PLZ und Stundensatz dürfen nur Zahlen enthalten.';
            $_SESSION['old'] = $_POST;
        } elseif ($iban !== '' && !preg_match('/^CH\d{7}[0-9A-Z]{12}$/D', $iban)) {
            $_SESSION['error'] = 'Nicht gespeichert: Die IBAN muss aus CH, 7 Ziffern und 12 Ziffern oder Buchstaben bestehen.';
            $_SESSION['old'] = $_POST;
        } elseif ($ahv !== '' && !ahv_ok($ahv)) {
            $_SESSION['error'] = 'Nicht gespeichert: Die AHV-Nummer ist ungültig (756, 13 Ziffern, Prüfziffer).';
            $_SESSION['old'] = $_POST;
        } elseif ($birthday !== '' && (!$date || $date->format('Y-m-d') !== $birthday || $birthday < '1900-01-01' || $birthday > date('Y-m-d'))) {
            $_SESSION['error'] = 'Nicht gespeichert: Das Geburtsdatum muss zwischen 1900 und heute liegen.';
            $_SESSION['old'] = $_POST;
        } else {
        if ($ahv !== '') $ahv = substr($ahv, 0, 3) . '.' . substr($ahv, 3, 4) . '.' . substr($ahv, 7, 4) . '.' . substr($ahv, 11);
        $v = [trim($_POST['name']), trim($_POST['street']), trim($_POST['zip']), trim($_POST['city']), trim(chunk_split($iban, 4, ' ')), (int)round((float)$rate * 100), $ahv, $birthday, empty($_POST['nbu']) ? 0 : 1, color_value($_POST['color'] ?? null)];
        if ($_POST['id']) q('UPDATE employees SET name=?,street=?,zip=?,city=?,iban=?,rate=?,ahv=?,birthday=?,nbu=?,color=? WHERE id=?', [...$v, $_POST['id']]);
        else q('INSERT INTO employees(name,street,zip,city,iban,rate,ahv,birthday,nbu,color) VALUES(?,?,?,?,?,?,?,?,?,?)', $v);
        }
    } elseif ($a === 'hours') {
        [$day, $from, $to, $error] = posted_times();
        if ($error) {
            $_SESSION['error'] = $error;
        } else {
            $h = (strtotime("1970-01-01 $to UTC") - strtotime("1970-01-01 $from UTC")) / 3600;
            // Neue Einträge erhalten den aktuellen Stundensatz; bestehende behalten ihren,
            // ausser er wird im Formular geändert oder der Eintrag einer anderen Person zugeordnet
            $current = (int)(q('SELECT rate FROM employees WHERE id=?', [$_POST['employee']])[0]['rate'] ?? 0);
            $before = q('SELECT employee_id, rate FROM hours WHERE id=?', [(int)($_POST['id'] ?? 0)])[0] ?? null;
            $input = str_replace(',', '.', trim($_POST['rate'] ?? ''));
            $typed = preg_match('/^\d+(\.\d{1,2})?$/D', $input) ? (int)round((float)$input * 100) : null;
            if ($input !== '' && $typed === null) {
                $_SESSION['error'] = 'Nicht gespeichert: Der Stundensatz muss eine Zahl sein.';
            } elseif ($before) {
                $moved = (int)$before['employee_id'] !== (int)$_POST['employee'];
                $rate = $typed !== null && $typed !== (int)$before['rate'] ? $typed : ($moved ? $current : (int)$before['rate']);
                q('UPDATE hours SET employee_id=?,day=?,hours=?,time_from=?,time_to=?,rate=? WHERE id=?',
                    [$_POST['employee'], $day, $h, $from, $to, $rate, $_POST['id']]);
                // Abzugssätze bleiben wie erfasst, ausser sie sollen ausdrücklich erneuert werden
                if (!empty($_POST['refresh'])) q('UPDATE hours SET pct_ahv=?,pct_alv=?,pct_qst=?,pct_nbu=? WHERE id=?',
                    [...current_rates((int)$_POST['employee']), $_POST['id']]);
                // NBU hängt an der Person und wandert deshalb nicht mit dem Eintrag mit
                elseif ($moved) q('UPDATE hours SET pct_nbu=? WHERE id=?', [current_rates((int)$_POST['employee'])[3], $_POST['id']]);
            } else {
                q('INSERT INTO hours(employee_id,day,hours,time_from,time_to,rate,pct_ahv,pct_alv,pct_qst,pct_nbu) VALUES(?,?,?,?,?,?,?,?,?,?)',
                    [$_POST['employee'], $day, $h, $from, $to, $current, ...current_rates((int)$_POST['employee'])]);
                // Erfassungstag und Datum merken, für die Vorwahl im Formular
                q('INSERT OR REPLACE INTO settings VALUES (?,?)', ['last_day', date('Y-m-d') . " $day"]);
            }
        }
    } elseif ($a === 'private') {
        [$day, $from, $to, $error] = posted_times();
        $title = trim((string)($_POST['title'] ?? ''));
        if ($title === '' || !preg_match('/^.{1,100}$/Dsu', $title)) $error = 'Nicht gespeichert: Der Titel muss 1 bis 100 Zeichen lang sein.';
        $v = [$title, $day, $from, $to, color_value($_POST['color'] ?? null)];
        if ($error) { $_SESSION['error'] = $error; $_SESSION['private_old'] = $_POST; }
        elseif (!empty($_POST['id'])) q('UPDATE appointments SET title=?,day=?,time_from=?,time_to=?,color=? WHERE id=?', [...$v, $_POST['id']]);
        else q('INSERT INTO appointments(title,day,time_from,time_to,color) VALUES(?,?,?,?,?)', $v);
    } elseif ($a === 'import_preview') {
        unset($_SESSION['import']);
        $file = $_FILES['csv'] ?? null;
        if (!$file || $file['error'] !== UPLOAD_ERR_OK || $file['size'] > 200_000) {
            $_SESSION['import_error'] = 'Die Datei konnte nicht hochgeladen werden (höchstens 200 KB).';
        } else {
            $rows = import_read((string)file_get_contents($file['tmp_name']));
            if (is_string($rows)) $_SESSION['import_error'] = $rows;
            else $_SESSION['import'] = $rows;
        }
    } elseif ($a === 'import_commit') {
        if (isset($_SESSION['import'])) {
            $n = import_save($_SESSION['import']);
            $_SESSION['notice'] = $n === 1 ? '1 Einsatz importiert.' : "$n Einsätze importiert.";
            unset($_SESSION['import']);
        }
    } elseif ($a === 'delete_employee') {
        // Nur ausblenden: Die erfassten Stunden bleiben erhalten
        q('UPDATE employees SET active=0 WHERE id=?', [$_POST['id']]);
    } elseif ($a === 'delete') {
        q('DELETE FROM hours WHERE id=?', [$_POST['id']]);
    } elseif ($a === 'delete_private') {
        q('DELETE FROM appointments WHERE id=?', [$_POST['id']]);
    } elseif ($a === 'template') {
        q("UPDATE settings SET v=? WHERE k='template'", [(string)$_POST['template']]);
    } elseif ($a === 'palette') {
        q('INSERT OR REPLACE INTO settings VALUES (?,?)', ['palette', empty($_POST['colorblind']) ? 'normal' : 'colorblind']);
        q('INSERT OR REPLACE INTO settings VALUES (?,?)', ['private_style', empty($_POST['filled']) ? 'dashed' : 'filled']);
    } elseif ($a === 'limit') {
        // Lohngrenzen eines Jahres; Tausendertrennzeichen und Leerzeichen sind erlaubt
        $year = trim($_POST['year'] ?? '');
        $amount = fn(string $k) => str_replace(["'", '’', ' ', ','], ['', '', '', '.'], trim($_POST[$k] ?? ''));
        $person = $amount('person'); $total = $amount('total');
        $number = '/^\d{1,9}(\.\d{1,2})?$/D';
        if (!preg_match('/^20\d\d$/D', $year)) $error = 'Nicht gespeichert: Das Jahr muss vierstellig sein, z. B. 2028.';
        elseif (!preg_match($number, $person) || !preg_match($number, $total) || $person <= 0 || $total <= 0) $error = 'Nicht gespeichert: Die Lohngrenzen müssen Frankenbeträge sein.';
        elseif (empty($_POST['existing']) && q('SELECT 1 FROM limits WHERE year=?', [$year])) $error = "Nicht gespeichert: Für $year gibt es schon Werte. Bitte dort bearbeiten.";
        else $error = null;
        if ($error) { $_SESSION['limit_error'] = $error; $_SESSION['limit_old'] = $_POST; }
        else q('INSERT OR REPLACE INTO limits VALUES (?,?,?)', [$year, (int)round((float)$person * 100), (int)round((float)$total * 100)]);
    } elseif ($a === 'delete_limit') {
        // Mindestens ein Jahr bleibt, sonst hätte die Jahresübersicht keine Grenzen
        q('DELETE FROM limits WHERE year=? AND (SELECT count(*) FROM limits) > 1', [$_POST['year']]);
    } elseif ($a === 'settings') {
        foreach ($_POST['s'] as $k => $v) if (in_array($k, $rates, true)) {
            $_POST['s'][$k] = $v = str_replace(',', '.', trim($v));
            if (!preg_match('/^\d+(\.\d{1,3})?$/D', $v) || $v > 100) {
                $_SESSION['settings_error'] = "Nicht gespeichert: $k muss eine Zahl von 0 bis 100 sein.";
                unset($_POST['s'][$k]);
            }
        }
        foreach ($_POST['s'] as $k => $v) q('UPDATE settings SET v=? WHERE k=?', [trim($v), $k]);
    }
    // Nach dem Speichern den Bearbeitungsmodus verlassen, Filter und Monat behalten
    parse_str($_SERVER['QUERY_STRING'] ?? '', $query);
    if (!isset($_SESSION['error'])) unset($query['edit'], $query['private']);
    if (!isset($_SESSION['limit_error'])) unset($query['limit']);
    // Nach dem Erfassen oder Ändern die Woche des Einsatzes oder Termins zeigen
    if (($a === 'hours' || $a === 'private') && !isset($_SESSION['error']) && preg_match('/^20\d\d-\d\d-\d\d$/D', $_POST['day'] ?? '')) $query['week'] = $_POST['day'];
    // Kurze Rückmeldung, sofern nichts beanstandet wurde
    $done = match ($a) {
        'hours' => empty($_POST['id']) ? 'Einsatz am ' . date('d.m.Y', (int)strtotime($day)) . ' gespeichert.' : 'Einsatz geändert.',
        'delete' => 'Einsatz gelöscht.',
        'private' => empty($_POST['id']) ? 'Termin am ' . date('d.m.Y', (int)strtotime($day)) . ' gespeichert.' : 'Termin geändert.',
        'delete_private' => 'Termin gelöscht.',
        'employee' => 'Person gespeichert.',
        'delete_employee' => 'Person gelöscht.',
        'settings', 'palette' => 'Einstellungen gespeichert.',
        'template' => 'Vorlage gespeichert.',
        'limit' => 'Lohngrenzen gespeichert.',
        'delete_limit' => 'Lohngrenzen gelöscht.',
        default => null,
    };
    if ($done && !isset($_SESSION['error']) && !isset($_SESSION['settings_error']) && !isset($_SESSION['limit_error'])) $_SESSION['notice'] = $done;
    // Die Import-Vorschau erscheint nur direkt nach dem Hochladen
    unset($query['import']);
    if ($a === 'import_preview' && isset($_SESSION['import'])) $query['import'] = 'show';
    header('Location: ?' . http_build_query($query)); exit;
}

// Beim Verlassen oder Abbrechen wird die Import-Vorschau verworfen
if (($_GET['import'] ?? '') !== 'show') unset($_SESSION['import']);
$employees = q('SELECT * FROM employees ORDER BY name');
$month = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/D', $_GET['month'] ?? '') ? $_GET['month'] : date('Y-m');
$emp = null;
foreach ($employees as $x) if ($x['id'] == ($_GET['employee'] ?? 0)) $emp = $x;

require __DIR__ . '/../templates/helpers.php';
require __DIR__ . '/../templates/icons.php';
require __DIR__ . '/../templates/layout.php';
