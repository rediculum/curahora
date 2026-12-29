<?php
declare(strict_types=1);
// Lohnberechnung und Abrechnungsblatt
const PCT_COLUMNS = ['AHV/IV/EO' => 'pct_ahv', 'ALV' => 'pct_alv', 'Quellensteuer' => 'pct_qst', 'NBU' => 'pct_nbu'];

// Die in einem Monat (oder Jahr) verwendeten Sätze, z. B. «5.3» oder «5.3 / 5.5»; ohne Einträge der aktuelle
function percent(string $rate, string $period, ?int $employee = null): string {
    global $set;
    $col = PCT_COLUMNS[$rate];
    $used = array_column(q("SELECT DISTINCT $col p FROM hours WHERE substr(day,1,?)=? AND (? IS NULL OR employee_id=?) ORDER BY day",
        [strlen($period), $period, $employee, $employee]), 'p');
    // NBU wird nicht bei allen abgezogen: Einsätze ohne Abzug zählen beim Satz nicht mit
    if ($rate === 'NBU') $used = array_filter($used, fn($p) => (float)$p > 0);
    return implode(' / ', $used ?: [$set[$rate]]);
}

// Sätze für einen neu erfassten Einsatz in der Reihenfolge von PCT_COLUMNS; NBU nur, wenn bei der Person eingeschaltet
function current_rates(int $employee): array {
    global $set;
    $nbu = !empty(q('SELECT nbu FROM employees WHERE id=?', [$employee])[0]['nbu']);
    return array_map(fn($k) => $k === 'NBU' && !$nbu ? '0' : $set[$k], array_keys(PCT_COLUMNS));
}

// NBU-Schwelle: In den letzten 3 oder 12 Monaten im Schnitt mindestens 8 Stunden pro Woche oder
// überwiegend Wochen ab 8 Stunden. Gezählt werden ganze Kalenderwochen mit Einsätzen
function nbu_status(int $employee, ?string $today = null): array {
    $today ??= date('Y-m-d');
    $result = ['liable' => false, 'periods' => []];
    foreach ([3, 12] as $months) {
        $start = date('Y-m-d', strtotime("$today -$months months"));
        $weeks = [];
        foreach (q('SELECT day, hours FROM hours WHERE employee_id=? AND day>=? AND day<=?', [$employee, $start, $today]) as $r) {
            $monday = (new DateTimeImmutable($r['day']))->modify('monday this week');
            if ($monday->format('Y-m-d') < $start || $monday->modify('+6 days')->format('Y-m-d') > $today) continue;
            $weeks[$monday->format('Y-m-d')] = ($weeks[$monday->format('Y-m-d')] ?? 0) + $r['hours'];
        }
        if (!$weeks) continue;
        $average = array_sum($weeks) / count($weeks);
        $long = count(array_filter($weeks, fn($h) => $h >= 8));
        $result['periods'][$months] = ['average' => $average, 'long' => $long, 'weeks' => count($weeks)];
        if ($average >= 8 || $long * 2 > count($weeks)) $result['liable'] = true;
    }
    return $result;
}

function payroll(array $emp, string $month): array {
    global $set, $rates;
    $h = (float)q('SELECT COALESCE(SUM(hours),0) s FROM hours WHERE employee_id=? AND substr(day,1,7)=?', [$emp['id'], $month])[0]['s'];
    $gross = 0;
    foreach (q('SELECT SUM(hours * rate) a FROM hours WHERE employee_id=? AND substr(day,1,7)=? GROUP BY day, rate', [$emp['id'], $month]) as $d) {
        $gross += (int)round($d['a']);
    }
    $rows = [['Bruttolohn', $gross]];
    $net = $gross;
    // Abzüge mit den bei der Erfassung gespeicherten Sätzen
    foreach (PCT_COLUMNS as $r => $col) {
        $groups = q("SELECT $col p, SUM(hours * rate) a FROM hours WHERE employee_id=? AND substr(day,1,7)=? GROUP BY $col", [$emp['id'], $month]);
        $d = count($groups) === 1 ? (int)round($gross * (float)$groups[0]['p'] / 100)
            : (int)round(array_sum(array_map(fn($g) => $g['a'] * (float)$g['p'] / 100, $groups)));
        // Die Zeile steht immer an derselben Stelle; ohne NBU-Abzug wird sie nur nicht angezeigt
        $net -= $d; $rows[] = ["$r (" . percent($r, $month, $emp['id']) . ' %)', -$d];
    }
    $rows[] = ['Nettolohn ausbezahlt CHF', $net];
    return $rows;
}

function month_name(string $month): string {
    return ['Januar', 'Februar', 'März', 'April', 'Mai', 'Juni', 'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember'][(int)substr($month, 5, 2) - 1] ?? '';
}

// z.B. «Sonntag, 27. Dezember 2026»
function full_date(string $day): string {
    $t = strtotime($day);
    $weekday = ['Sonntag', 'Montag', 'Dienstag', 'Mittwoch', 'Donnerstag', 'Freitag', 'Samstag'][(int)date('w', $t)];
    return $weekday . ', ' . date('j', $t) . '. ' . month_name($day) . ' ' . date('Y', $t);
}

// Erlaubt einfache HTML-Tags ohne Attribute; alles andere bleibt sichtbarer Text.
// Erwartet bereits maskierten Text und schliesst offene Tags selbst.
function allow_tags(string $html): string {
    $open = [];
    $html = preg_replace_callback('~&lt;(/?)(h1|h2|h3|b|strong|i|em|u|s|p|ul|ol|li|br|hr)\s*/?&gt;~i', function (array $m) use (&$open): string {
        $tag = strtolower($m[2]);
        if ($tag === 'br' || $tag === 'hr') return "<$tag>";
        if ($m[1] === '') { $open[] = $tag; return "<$tag>"; }
        if (!in_array($tag, $open, true)) return '';
        $out = '';
        do { $last = array_pop($open); $out .= "</$last>"; } while ($last !== $tag);
        return $out;
    }, $html);
    while ($open) $html .= '</' . array_pop($open) . '>';
    // Zeilenumbrüche nach Blockelementen erzeugen sonst zusätzliche Leerzeilen
    return preg_replace('~(</(?:h1|h2|h3|p|ul|ol|li)>|<(?:ul|ol|br|hr)>)\n~', '$1', $html);
}

// Ersetzt die {{platzhalter}} der Vorlage und liefert sicheres HTML
function render(string $template, array $emp, string $month): string {
    global $set;
    $rows = payroll($emp, $month);
    // Eine Zeile pro Tag und Stundensatz: Stunden summiert, Zeitspannen aufgelistet
    $days = [];
    foreach (q('SELECT day, hours, time_from, time_to, rate FROM hours WHERE employee_id=? AND substr(day,1,7)=? ORDER BY day, time_from', [$emp['id'], $month]) as $r) {
        $key = $r['day'] . '|' . $r['rate'];
        $days[$key]['day'] = $r['day'];
        $days[$key]['rate'] = (int)$r['rate'];
        $days[$key]['h'] = ($days[$key]['h'] ?? 0) + $r['hours'];
        if ($r['time_from']) $days[$key]['times'][] = $r['time_from'] . ' – ' . $r['time_to'] . ' Uhr';
    }

    $dayTable = "<table><thead><tr><th>Datum<th>Zeit<th>Stunden<th>Ansatz CHF<th>Total CHF</thead><tbody>";
    foreach ($days as $d) {
        $dayTable .= '<tr><td>' . full_date($d['day']) . '<td>' . e(implode(', ', $d['times'] ?? [])) . '<td>' . number_format((float)$d['h'], 2)
            . '<td>' . chf($d['rate']) . '<td>' . chf((int)round($d['h'] * $d['rate']));
    }
    $dayTable .= '</tbody></table>';

    $sumTable = '<table class="sum"><tbody>';
    foreach ($rows as [$label, $value]) if ($value !== 0 || !str_starts_with($label, 'NBU')) $sumTable .= '<tr><td>' . e($label) . '<td>' . chf($value);
    $sumTable .= '</tbody></table>';

    // Angaben zu Mitarbeiter und Arbeitgeber untereinander, der Name fett, leere Zeilen entfallen
    $block = fn(string $label, string $name, array $lines): string => '<div class="t-label">' . $label . '</div>' . implode("\n", array_filter(
        [$name === '' ? '' : '<b>' . e($name) . '</b>', ...array_map('e', $lines)], 'strlen'));
    $person = $block('Mitarbeiter/in', $emp['name'], [$emp['street'], trim("{$emp['zip']} {$emp['city']}"), $emp['iban'] ? "IBAN {$emp['iban']}" : '']);
    // Die Adresse des Arbeitgebers wird am letzten Komma in Strasse und Ort geteilt
    $address = $set['employer_address']; $comma = strrpos($address, ',');
    $street = trim($comma === false ? $address : substr($address, 0, $comma));
    $city = $comma === false ? '' : trim(substr($address, $comma + 1));
    $employer = ($set['employer_name'] . $street . $city) === '' ? ''
        : '<div class="t-kasten">' . $block('Arbeitgeber', $set['employer_name'], [$street, $city]) . '</div>';
    // Datum: letzter Tag des gewählten Monats
    $period = month_name($month) . ' ' . substr($month, 0, 4);
    $date = date('t', strtotime("$month-01")) . '. ' . $period;

    // Die vier Platzhalter der Vorlage; die Werte sind bereits maskiertes HTML
    $map = [
        '{{zeitraum}}' => '<span class="t-zeitraum">' . e($period) . '</span>',
        '{{angaben}}' => '<div class="t-spalten"><div class="t-grau">' . $person . '</div><div>' . $employer
            . '<div class="t-rechts">' . e($date) . '</div></div></div>',
        '{{tage}}' => $dayTable,
        '{{positionen}}' => $sumTable,
    ];
    // Zuerst die Tags der Vorlage freigeben, dann Werte einsetzen: Werte bleiben immer Text
    $html = allow_tags(e(trim(str_replace("\r", '', $template))));
    // Der Kopfbereich bringt seine Abstände selbst mit
    $html = preg_replace('~\n*(\{\{angaben\}\})\n*~', '$1', $html);
    // Zeilenumbruch nach einer Tabelle entfernen, damit keine Leerzeile zu viel entsteht
    $html = str_replace(["{{tage}}\n", "{{positionen}}\n"], ['{{tage}}', '{{positionen}}'], $html);
    $html = strtr($html, $map);
    // Unter der Hauptüberschrift steht, wessen Betreuung abgerechnet wird (Arbeitgeber = betreute Person)
    $cared = trim($set['employer_name']);
    if ($cared !== '') $html = preg_replace_callback('~^(<h1>.*?)</h1>~s',
        fn(array $m): string => $m[1] . '<span class="t-betreuung">Betreuung ' . e($cared) . '</span></h1>', $html);
    return '<div class="body">' . $html . '</div>';
}
