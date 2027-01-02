<?php
declare(strict_types=1);
// Verbindung, Schema, Startwerte und Abfrage-Helfer
$file = getenv('ABRECHNUNG_DB') ?: __DIR__ . '/../data/database.sqlite';
if (!is_dir(dirname($file))) mkdir(dirname($file), 0750, true);
$db = new PDO('sqlite:' . $file, null, null,
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
$db->exec('PRAGMA journal_mode=WAL; PRAGMA foreign_keys=ON');

function q(string $sql, array $p = []): array { global $db; $s = $db->prepare($sql); $s->execute($p); return $s->fetchAll(); }

// Eine neue (leere) Datenbank wird angelegt und einmalig mit Startwerten gefüllt
$tables = array_column(q("SELECT name FROM sqlite_master WHERE type = 'table'"), 'name');
if (!in_array('settings', $tables, true)) {
    $db->beginTransaction();
    // Beträge und Stundensätze in Rappen
    $db->exec("
        CREATE TABLE IF NOT EXISTS employees(id INTEGER PRIMARY KEY, name TEXT NOT NULL,
            street TEXT NOT NULL DEFAULT '', zip TEXT NOT NULL DEFAULT '', city TEXT NOT NULL DEFAULT '',
            iban TEXT, rate INTEGER NOT NULL, ahv TEXT NOT NULL DEFAULT '', birthday TEXT NOT NULL DEFAULT '',
            active INTEGER NOT NULL DEFAULT 1);
        CREATE TABLE IF NOT EXISTS hours(id INTEGER PRIMARY KEY, employee_id INTEGER NOT NULL REFERENCES employees(id),
            day TEXT NOT NULL, hours REAL NOT NULL, time_from TEXT, time_to TEXT,
            rate INTEGER, pct_ahv TEXT, pct_alv TEXT, pct_qst TEXT);
        CREATE TABLE IF NOT EXISTS limits(year INTEGER PRIMARY KEY, person INTEGER NOT NULL, total INTEGER NOT NULL);
        CREATE TABLE IF NOT EXISTS settings(k TEXT PRIMARY KEY, v TEXT);
    ");
    foreach ([
        'AHV/IV/EO' => '5.3', 'ALV' => '1.1', 'Quellensteuer' => '5',
        'employer_name' => 'Erika Beispiel', 'employer_address' => 'Beispielweg 3, 8000 Musterstadt',
        'template' => "<h1>Lohnabrechnung {{zeitraum}}</h1>\n\n{{angaben}}\n\n{{tage}}\n\n{{positionen}}",
    ] as $k => $v) q('INSERT OR IGNORE INTO settings VALUES (?, ?)', [$k, $v]);
    // Lohngrenzen des vereinfachten Abrechnungsverfahrens
    q('INSERT OR IGNORE INTO limits VALUES (2026, 2268000, 6048000), (2027, 2304000, 6144000)');
    q("INSERT INTO employees(name, street, zip, city, iban, rate, ahv, birthday)
        SELECT 'Felix Muster', 'Musterstrasse 12', '8000', 'Musterstadt', 'CH80 0000 0000 0000 0000 0', 2000, '756.0000.0000.02', '1990-01-01'
        WHERE NOT EXISTS (SELECT 1 FROM employees)");
    $db->commit();
}

// Seit 1.1: NBU. Ergänzt neue und bestehende Datenbanken einmalig; erfasste Einsätze bleiben ohne Abzug
if (!in_array('pct_nbu', array_column(q('PRAGMA table_info(hours)'), 'name'), true)) {
    $db->exec('BEGIN IMMEDIATE');
    // Nochmals prüfen: eine gleichzeitige Anfrage könnte schneller gewesen sein
    if (!in_array('pct_nbu', array_column(q('PRAGMA table_info(hours)'), 'name'), true)) {
        $db->exec("ALTER TABLE hours ADD COLUMN pct_nbu TEXT NOT NULL DEFAULT '0'");
        $db->exec('ALTER TABLE employees ADD COLUMN nbu INTEGER NOT NULL DEFAULT 0');
        $db->exec("INSERT OR IGNORE INTO settings VALUES ('NBU', '1.432')");
    }
    $db->exec('COMMIT');
}

// Seit 1.7: Farbe je Person. Bestehende behalten die Farbe, die bisher aus der Reihenfolge entstand
if (!in_array('color', array_column(q('PRAGMA table_info(employees)'), 'name'), true)) {
    $db->exec('BEGIN IMMEDIATE');
    if (!in_array('color', array_column(q('PRAGMA table_info(employees)'), 'name'), true)) {
        $db->exec('ALTER TABLE employees ADD COLUMN color INTEGER NOT NULL DEFAULT 0');
        $db->exec('UPDATE employees SET color = (SELECT COUNT(*) FROM employees e WHERE e.id < employees.id) % 8');
    }
    $db->exec('COMMIT');
}

// Seit 1.7: private Termine, getrennt von den Einsätzen und damit ohne Einfluss auf Lohn und Statistik
if (!in_array('appointments', $tables, true)) {
    $db->exec('CREATE TABLE IF NOT EXISTS appointments(id INTEGER PRIMARY KEY, title TEXT NOT NULL, day TEXT NOT NULL,
        time_from TEXT NOT NULL, time_to TEXT NOT NULL, color INTEGER NOT NULL DEFAULT 0)');
}

// Farben werden als Nummer gespeichert, --s0 bis --s9 im Stylesheet
const COLOR_NAMES = ['Blau', 'Orange', 'Türkis', 'Gelb', 'Rosa', 'Grün', 'Violett', 'Rot', 'Hellgrau', 'Dunkelgrau'];
// Für Rot-Grün-Blinde sind nur sechs Farben wählbar; die übrigen erscheinen in einer davon,
// gespeichert bleibt die ursprüngliche Nummer
const COLORBLIND_NAMES = [2 => 'Hellblau', 0 => 'Dunkelblau', 3 => 'Gelb', 1 => 'Braun', 8 => 'Hellgrau', 9 => 'Dunkelgrau'];
const COLORBLIND_SHOWN = [4 => 8, 5 => 1, 6 => 0, 7 => 9];
function color_names(): array { global $colorblind; return $colorblind ? COLORBLIND_NAMES : COLOR_NAMES; }
function shown_color(int $c): int { global $colorblind; return $colorblind ? COLORBLIND_SHOWN[$c] ?? $c : $c; }
// Farbe aus einem Formular, immer eine gültige Nummer
function color_value(mixed $v): int { return is_string($v) && preg_match('/^\d$/D', $v) ? (int)$v : 0; }
// Vorschlag für eine neue Person: die bei aktiven Personen am seltensten gezeigte Farbe
function next_color(): int {
    $count = array_fill_keys(array_keys(color_names()), 0);
    foreach (q('SELECT color FROM employees WHERE active=1') as $x) $count[shown_color((int)$x['color'])]++;
    return array_search(min($count), $count, true);
}
