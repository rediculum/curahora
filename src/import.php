<?php
declare(strict_types=1);
// CSV-Import von Einsätzen: Datei lesen, Zeilen prüfen, speichern

const IMPORT_COLUMNS = ['mitarbeiter' => 'name', 'datum' => 'day', 'von' => 'from', 'bis' => 'to',
    'stundensatz' => 'rate', 'ahv' => 'pct_ahv', 'ahv/iv/eo' => 'pct_ahv', 'alv' => 'pct_alv', 'quellensteuer' => 'pct_qst', 'nbu' => 'pct_nbu'];
const IMPORT_MAX = 1000;

function lower(string $s): string {
    $s = trim(preg_replace('/\s+/u', ' ', $s));
    return function_exists('mb_strtolower') ? mb_strtolower($s) : strtolower($s);
}

// Liefert die Zeilen als Liste von ['line' => …, 'name' => …, …] oder eine Fehlermeldung
function import_read(string $raw): array|string {
    $raw = preg_replace('/^\xEF\xBB\xBF/', '', $raw);
    // Excel speichert «CSV» oft in Windows-1252 statt UTF-8
    if (!preg_match('//u', $raw)) $raw = (string)iconv('Windows-1252', 'UTF-8//IGNORE', $raw);
    $lines = preg_split('/\r\n|\n|\r/', $raw);
    $head = (string)array_shift($lines);
    $sep = ';';
    foreach ([',', "\t"] as $s) if (substr_count($head, $s) > substr_count($head, $sep)) $sep = $s;
    $cols = array_map(fn($c) => IMPORT_COLUMNS[lower((string)$c)] ?? null, str_getcsv($head, $sep, '"', ''));
    if (array_diff(['name', 'day', 'from', 'to'], $cols)) return 'Die erste Zeile muss mindestens die Spalten Mitarbeiter, Datum, Von und Bis enthalten.';
    $rows = [];
    foreach ($lines as $i => $line) {
        $values = str_getcsv($line, $sep, '"', '');
        if (trim(implode('', array_map('strval', $values))) === '') continue;
        $row = ['line' => $i + 2];
        foreach ($cols as $n => $key) if ($key) $row[$key] = trim((string)($values[$n] ?? ''));
        $rows[] = $row;
        if (count($rows) > IMPORT_MAX) return 'Höchstens ' . IMPORT_MAX . ' Zeilen pro Datei.';
    }
    return $rows ?: 'Die Datei enthält keine Einsätze.';
}

function import_day(string $s): ?string {
    if (preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})$/D', $s, $m)) [, $y, $mo, $d] = $m;
    elseif (preg_match('/^(\d{1,2})\.(\d{1,2})\.(\d{2}|\d{4})$/D', $s, $m)) [, $d, $mo, $y] = $m;
    else return null;
    $y = (int)$y; if ($y < 100) $y += 2000;
    return checkdate((int)$mo, (int)$d, $y) ? sprintf('%04d-%02d-%02d', $y, $mo, $d) : null;
}

// «10:00», «10.00», «10:00:00» → «10:00», nur Viertelstunden
function import_time(string $s): ?string {
    if (!preg_match('/^(\d{1,2})[:.](00|15|30|45)(?::00)?(?:\s*Uhr)?$/D', $s, $m) || $m[1] > 23) return null;
    return sprintf('%02d:%s', $m[1], $m[2]);
}

function import_number(string $s, int $decimals): ?float {
    $s = str_replace(["'", '’', ' ', '%', ','], ['', '', '', '', '.'], $s);
    return preg_match('/^\d+(\.\d{1,' . $decimals . '})?$/D', $s) ? (float)$s : null;
}

// Prüft jede Zeile gegen die Datenbank: status «ok», «skip» (schon vorhanden) oder «error»
function import_check(array $rows): array {
    global $set;
    $known = [];
    // Aktive Mitarbeitende haben Vorrang vor gelöschten mit gleichem Namen
    foreach (q('SELECT id, name, rate, nbu FROM employees ORDER BY active DESC, id') as $x) $known[lower($x['name'])] ??= $x;
    $seen = [];
    foreach (q('SELECT employee_id, day, time_from, time_to FROM hours') as $h) if ($h['time_from'])
        $seen[$h['employee_id'] . '|' . $h['day']][] = [$h['time_from'], $h['time_to']];
    $result = [];
    foreach ($rows as $r) {
        $name = trim(preg_replace('/\s+/u', ' ', $r['name']));
        $x = $known[lower($name)] ?? null;
        $day = import_day($r['day']);
        $from = import_time($r['from']); $to = import_time($r['to']);
        $errors = [];
        if ($name === '') $errors[] = 'Name fehlt';
        if (!$day) $errors[] = 'Datum ungültig';
        if (!$from || !$to) $errors[] = 'Zeit ungültig (nur Viertelstunden)';
        elseif ($to <= $from) $errors[] = 'Ende liegt nicht nach dem Anfang';
        $rate = null;
        if (($r['rate'] ?? '') !== '') {
            $n = import_number($r['rate'], 2);
            if ($n === null) $errors[] = 'Stundensatz ungültig'; else $rate = (int)round($n * 100);
        } elseif ($x) $rate = (int)$x['rate'];
        else $errors[] = 'Stundensatz fehlt';
        $pct = [];
        foreach (PCT_COLUMNS as $label => $col) {
            if (($r[$col] ?? '') === '') { $pct[$col] = $label === 'NBU' && empty($x['nbu']) ? '0' : $set[$label]; continue; }
            $n = import_number($r[$col], 3);
            if ($n === null || $n > 100) $errors[] = "$label ungültig"; else $pct[$col] = (string)$n;
        }
        $row = ['line' => $r['line'], 'name' => $x['name'] ?? $name, 'id' => $x['id'] ?? null, 'day' => $day, 'raw' => $r['day'],
            'from' => $from, 'to' => $to, 'rate' => $rate, 'pct' => $pct, 'status' => 'ok', 'note' => $x ? '' : 'Person wird neu angelegt'];
        if ($errors) { $row['status'] = 'error'; $row['note'] = implode(', ', $errors); }
        else {
            $key = ($x['id'] ?? 'neu ' . lower($name)) . '|' . $day;
            foreach ($seen[$key] ?? [] as [$a, $b]) {
                if ($a === $from && $b === $to) { $row['status'] = 'skip'; $row['note'] = 'bereits vorhanden'; break; }
                if ($a < $to && $from < $b) $row['note'] = 'Überschneidet sich mit einem anderen Einsatz';
            }
            if ($row['status'] === 'ok') $seen[$key][] = [$from, $to];
        }
        $result[] = $row;
    }
    return $result;
}

function import_hours(array $row): float {
    return (strtotime("1970-01-01 {$row['to']} UTC") - strtotime("1970-01-01 {$row['from']} UTC")) / 3600;
}

// Brutto und Netto je Person und Monat der neuen Einsätze, zum Vergleich mit den bisherigen Abrechnungen
function import_totals(array $rows): array {
    $groups = [];
    foreach ($rows as $r) if ($r['status'] === 'ok') {
        $g = &$groups[$r['name'] . '|' . substr($r['day'], 0, 7)];
        $g ??= ['name' => $r['name'], 'month' => substr($r['day'], 0, 7), 'count' => 0, 'gross' => 0.0, 'pct' => []];
        $amount = import_hours($r) * $r['rate'];
        $g['count']++; $g['gross'] += $amount;
        foreach ($r['pct'] as $col => $p) $g['pct'][$col] = ($g['pct'][$col] ?? 0) + $amount * (float)$p / 100;
        unset($g);
    }
    foreach ($groups as &$g) $g['net'] = (int)round($g['gross']) - array_sum(array_map(fn($d) => (int)round($d), $g['pct']));
    return array_values($groups);
}

// Speichert alle gültigen Zeilen und liefert deren Anzahl
function import_save(array $rows): int {
    global $db;
    $db->beginTransaction();
    $new = []; $count = 0;
    foreach (import_check($rows) as $r) {
        if ($r['status'] !== 'ok') continue;
        $id = $r['id'] ?? $new[lower($r['name'])] ?? null;
        if (!$id) {
            q("INSERT INTO employees(name,street,zip,city,iban,rate,ahv,birthday,color) VALUES(?,'','','','',?,'','',?)", [$r['name'], $r['rate'], next_color()]);
            $id = $new[lower($r['name'])] = (int)$db->lastInsertId();
        }
        q('INSERT INTO hours(employee_id,day,hours,time_from,time_to,rate,pct_ahv,pct_alv,pct_qst,pct_nbu) VALUES(?,?,?,?,?,?,?,?,?,?)',
            [$id, $r['day'], import_hours($r), $r['from'], $r['to'], $r['rate'], $r['pct']['pct_ahv'], $r['pct']['pct_alv'], $r['pct']['pct_qst'], $r['pct']['pct_nbu']]);
        $count++;
    }
    $db->commit();
    return $count;
}
