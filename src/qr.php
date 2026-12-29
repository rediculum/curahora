<?php
declare(strict_types=1);
// QR-Code für die Lohnzahlung: Swiss QR Code (SIX) und ein kleiner Encoder ohne Bibliothek

// Prüfziffern einer IBAN nach ISO 13616 (Modulo 97)
function iban_ok(string $iban): bool {
    if (!preg_match('/^CH\d{7}[0-9A-Z]{12}$/D', $iban)) return false;
    $mod = 0;
    foreach (str_split(substr($iban, 4) . substr($iban, 0, 4)) as $c)
        foreach (str_split((string)base_convert($c, 36, 10)) as $d) $mod = ($mod * 10 + (int)$d) % 97;
    return $mod === 1;
}

function short_month(string $month): string {
    return ['Jan.', 'Feb.', 'März', 'Apr.', 'Mai', 'Juni', 'Juli', 'Aug.', 'Sept.', 'Okt.', 'Nov.', 'Dez.'][(int)substr($month, 5, 2) - 1];
}

// Mitteilung, z. B. «Betreuung Erika Beispiel Dez. 26»
function payment_message(string $month): string {
    global $set;
    return implode(' ', array_filter(['Betreuung', trim($set['employer_name'] ?? ''), short_month($month), substr($month, 2, 2)], 'strlen'));
}

// Angaben der Zahlung; ['error' => …], wenn die Bank sie nicht annehmen würde
function payment(array $emp, string $month): array {
    $rows = payroll($emp, $month);
    $amount = $rows[count($rows) - 1][1];
    // Zeilenumbrüche trennen im Code die Felder; die Längen sind durch die Vorgaben begrenzt
    $clean = fn(string $s, int $max): string => mb_cut(trim(preg_replace('/[\x00-\x1F\x7F]+/', ' ', $s)), $max);
    $iban = strtoupper(preg_replace('/\s+/', '', (string)$emp['iban']));
    $name = $clean($emp['name'], 70); $street = $clean($emp['street'], 70);
    $zip = $clean($emp['zip'], 16); $city = $clean($emp['city'], 35);
    $message = $clean(payment_message($month), 140);
    if ($amount <= 0) return ['error' => 'In diesem Monat gibt es nichts zu bezahlen.'];
    $missing = array_keys(array_filter(['IBAN' => $iban === '', 'PLZ' => $zip === '', 'Ort' => $city === '']));
    if ($missing) return ['error' => 'In der Verwaltung fehlt bei dieser Person: ' . implode(', ', $missing) . '.'];
    if (!iban_ok($iban)) return ['error' => 'Die Prüfziffer der IBAN stimmt nicht. Bitte in der Verwaltung kontrollieren.'];
    $iid = (int)substr($iban, 4, 5);
    if ($iid >= 30000 && $iid <= 31999) return ['error' => 'Das ist eine QR-IBAN. Für die Lohnzahlung braucht es die normale IBAN.'];
    $payload = implode("\n", ['SPC', '0200', '1', $iban,
        'S', $name, $street, '', $zip, $city, 'CH',   // Empfänger, strukturierte Adresse
        '', '', '', '', '', '', '',                   // endgültiger Empfänger: nicht verwendet
        number_format($amount / 100, 2, '.', ''), 'CHF',
        '', '', '', '', '', '', '',                   // Zahlungspflichtiger: offen
        'NON', '', $message, 'EPD']);
    return ['payload' => $payload, 'name' => $name, 'iban' => trim(chunk_split($iban, 4, ' ')), 'amount' => $amount, 'message' => $message];
}

// Kürzt auf höchstens $max Zeichen, ohne ein UTF-8-Zeichen zu zerschneiden
function mb_cut(string $s, int $max): string {
    return preg_match('/^.{0,' . $max . '}/us', $s, $m) ? $m[0] : '';
}

// QR-Code als Matrix aus 0/1: Byte-Modus, Fehlerkorrektur M, Version 1 bis 25 (Vorgabe der QR-Rechnung)
function qr_matrix(string $data): array {
    $eccLen = [0, 10, 16, 26, 18, 24, 16, 18, 22, 22, 26, 30, 22, 22, 24, 24, 28, 28, 26, 26, 26, 26, 28, 28, 28, 28];
    $blocks = [0, 1, 1, 1, 2, 2, 4, 4, 4, 5, 5, 5, 8, 9, 9, 10, 10, 11, 13, 14, 16, 17, 17, 18, 20, 21];
    $length = strlen($data);
    for ($v = 1; $v <= 25; $v++) {
        $raw = (16 * $v + 128) * $v + 64;
        if ($v >= 2) { $a = intdiv($v, 7) + 2; $raw -= (25 * $a - 10) * $a - 55; if ($v >= 7) $raw -= 36; }
        $total = intdiv($raw, 8); $capacity = $total - $eccLen[$v] * $blocks[$v];
        $countBits = $v < 10 ? 8 : 16;
        if (4 + $countBits + 8 * $length <= 8 * $capacity) break;
    }
    if ($v > 25) throw new RuntimeException('Zu viele Daten für den QR-Code');

    // Datenbits: Modus, Länge, Inhalt, Abschluss und Füllbytes
    $bits = '0100' . str_pad(decbin($length), $countBits, '0', STR_PAD_LEFT);
    foreach (str_split($data) as $c) $bits .= str_pad(decbin(ord($c)), 8, '0', STR_PAD_LEFT);
    $bits .= str_repeat('0', min(4, 8 * $capacity - strlen($bits)));
    $bits .= str_repeat('0', (8 - strlen($bits) % 8) % 8);
    $words = array_map('bindec', str_split($bits, 8));
    for ($pad = 0xEC; count($words) < $capacity; $pad ^= 0xEC ^ 0x11) $words[] = $pad;

    // Reed-Solomon im Körper GF(256)
    $mul = function (int $x, int $y): int {
        $z = 0;
        for ($i = 7; $i >= 0; $i--) { $z = ($z << 1) ^ (($z >> 7) * 0x11D); $z ^= (($y >> $i) & 1) * $x; }
        return $z;
    };
    $n = $eccLen[$v];
    $divisor = array_fill(0, $n, 0); $divisor[$n - 1] = 1; $root = 1;
    for ($i = 0; $i < $n; $i++) {
        for ($j = 0; $j < $n; $j++) { $divisor[$j] = $mul($divisor[$j], $root); if ($j + 1 < $n) $divisor[$j] ^= $divisor[$j + 1]; }
        $root = $mul($root, 2);
    }
    $count = $blocks[$v]; $short = $count - $total % $count; $shortData = intdiv($total, $count) - $n;
    $dataBlocks = []; $eccBlocks = []; $at = 0;
    for ($b = 0; $b < $count; $b++) {
        $part = array_slice($words, $at, $shortData + ($b < $short ? 0 : 1)); $at += count($part);
        $rest = array_fill(0, $n, 0);
        foreach ($part as $byte) {
            $factor = $byte ^ array_shift($rest); $rest[] = 0;
            foreach ($divisor as $i => $d) $rest[$i] ^= $mul($d, $factor);
        }
        $dataBlocks[] = $part; $eccBlocks[] = $rest;
    }
    // Blöcke verschränken
    $stream = [];
    for ($i = 0; $i <= $shortData; $i++) foreach ($dataBlocks as $part) if (isset($part[$i])) $stream[] = $part[$i];
    for ($i = 0; $i < $n; $i++) foreach ($eccBlocks as $part) $stream[] = $part[$i];

    // Feste Muster; $fixed markiert Felder, die keine Daten aufnehmen und nicht maskiert werden
    $size = 17 + 4 * $v;
    $m = array_fill(0, $size, array_fill(0, $size, 0));
    $fixed = array_fill(0, $size, array_fill(0, $size, false));
    $put = function (int $x, int $y, int $dark) use (&$m, &$fixed) { $m[$y][$x] = $dark; $fixed[$y][$x] = true; };
    for ($i = 0; $i < $size; $i++) { $put(6, $i, 1 - $i % 2); $put($i, 6, 1 - $i % 2); }
    foreach ([[3, 3], [$size - 4, 3], [3, $size - 4]] as [$cx, $cy])
        for ($dy = -4; $dy <= 4; $dy++) for ($dx = -4; $dx <= 4; $dx++) {
            $x = $cx + $dx; $y = $cy + $dy; $d = max(abs($dx), abs($dy));
            if ($x >= 0 && $x < $size && $y >= 0 && $y < $size) $put($x, $y, (int)($d !== 2 && $d !== 4));
        }
    if ($v >= 2) {
        $num = intdiv($v, 7) + 2; $step = intdiv($v * 4 + $num * 2 + 1, $num * 2 - 2) * 2;
        $pos = [6];
        for ($i = 0, $p = $size - 7; $i < $num - 1; $i++, $p -= $step) array_splice($pos, 1, 0, [$p]);
        foreach ($pos as $i => $cx) foreach ($pos as $j => $cy) {
            if (($i === 0 && $j === 0) || ($i === 0 && $j === $num - 1) || ($i === $num - 1 && $j === 0)) continue;
            for ($dy = -2; $dy <= 2; $dy++) for ($dx = -2; $dx <= 2; $dx++) $put($cx + $dx, $cy + $dy, (int)(max(abs($dx), abs($dy)) !== 1));
        }
    }
    // Formatangabe (Fehlerkorrektur M und Maske), zweimal
    $format = function (int $mask) use ($put, $size) {
        $rem = $mask;
        for ($i = 0; $i < 10; $i++) $rem = ($rem << 1) ^ (($rem >> 9) * 0x537);
        $f = (($mask << 10) | $rem) ^ 0x5412;
        $bit = fn(int $i): int => ($f >> $i) & 1;
        for ($i = 0; $i <= 5; $i++) $put(8, $i, $bit($i));
        $put(8, 7, $bit(6)); $put(8, 8, $bit(7)); $put(7, 8, $bit(8));
        for ($i = 9; $i < 15; $i++) $put(14 - $i, 8, $bit($i));
        for ($i = 0; $i < 8; $i++) $put($size - 1 - $i, 8, $bit($i));
        for ($i = 8; $i < 15; $i++) $put(8, $size - 15 + $i, $bit($i));
        $put(8, $size - 8, 1);
    };
    $format(0);
    if ($v >= 7) {
        $rem = $v;
        for ($i = 0; $i < 12; $i++) $rem = ($rem << 1) ^ (($rem >> 11) * 0x1F25);
        $info = ($v << 12) | $rem;
        for ($i = 0; $i < 18; $i++) {
            $a = $size - 11 + $i % 3; $b = intdiv($i, 3);
            $put($a, $b, ($info >> $i) & 1); $put($b, $a, ($info >> $i) & 1);
        }
    }
    // Daten im Zickzack von rechts unten einfüllen
    $i = 0; $all = count($stream) * 8;
    for ($right = $size - 1; $right >= 1; $right -= 2) {
        if ($right === 6) $right = 5;
        for ($k = 0; $k < $size; $k++) for ($j = 0; $j < 2; $j++) {
            $x = $right - $j; $y = (($right + 1) & 2) === 0 ? $size - 1 - $k : $k;
            if (!$fixed[$y][$x] && $i < $all) { $m[$y][$x] = ($stream[$i >> 3] >> (7 - ($i & 7))) & 1; $i++; }
        }
    }
    // Von den acht Masken jene mit den wenigsten störenden Mustern wählen
    $best = null; $bestScore = PHP_INT_MAX; $plain = $m;
    for ($mask = 0; $mask < 8; $mask++) {
        $m = $plain;
        for ($y = 0; $y < $size; $y++) for ($x = 0; $x < $size; $x++) {
            if ($fixed[$y][$x]) continue;
            $flip = match ($mask) {
                0 => ($x + $y) % 2, 1 => $y % 2, 2 => $x % 3, 3 => ($x + $y) % 3,
                4 => (intdiv($x, 3) + intdiv($y, 2)) % 2, 5 => $x * $y % 2 + $x * $y % 3,
                6 => ($x * $y % 2 + $x * $y % 3) % 2, default => (($x + $y) % 2 + $x * $y % 3) % 2,
            };
            if ($flip === 0) $m[$y][$x] ^= 1;
        }
        $format($mask);
        $score = qr_penalty($m);
        if ($score < $bestScore) { $bestScore = $score; $best = $m; }
    }
    return $best;
}

function qr_penalty(array $m): int {
    $size = count($m); $score = 0; $dark = 0;
    $lines = [];
    for ($i = 0; $i < $size; $i++) { $lines[] = implode('', $m[$i]); $lines[] = implode('', array_column($m, $i)); $dark += array_sum($m[$i]); }
    foreach ($lines as $line) {
        preg_match_all('/0{5,}|1{5,}/', $line, $runs);
        foreach ($runs[0] as $run) $score += strlen($run) - 2;
        $score += 40 * preg_match_all('/(?=10111010000|00001011101)/', $line);
    }
    for ($y = 1; $y < $size; $y++) for ($x = 1; $x < $size; $x++) {
        $sum = $m[$y][$x] + $m[$y - 1][$x] + $m[$y][$x - 1] + $m[$y - 1][$x - 1];
        if ($sum === 0 || $sum === 4) $score += 3;
    }
    return $score + 10 * (int)floor(abs($dark * 100 / ($size * $size) - 50) / 5);
}

// SVG mit Ruhezone und dem Schweizerkreuz in der Mitte (7 mm bei 46 mm Kantenlänge)
function swiss_qr_svg(string $payload): string {
    $m = qr_matrix($payload); $size = count($m); $path = '';
    foreach ($m as $y => $row) foreach ($row as $x => $dark) if ($dark) $path .= "M$x,{$y}h1v1h-1z";
    $cross = $size * 7 / 46; $at = ($size - $cross) / 2; $u = $cross / 36;
    $rect = fn(float $x, float $y, float $w, float $h, string $fill): string =>
        sprintf('<rect x="%.3F" y="%.3F" width="%.3F" height="%.3F" fill="%s"/>', $at + $x * $u, $at + $y * $u, $w * $u, $h * $u, $fill);
    return '<svg class="qr" viewBox="-4 -4 ' . ($size + 8) . ' ' . ($size + 8) . '" role="img" aria-label="QR-Code für die Zahlung" shape-rendering="crispEdges">'
        . '<rect x="-4" y="-4" width="' . ($size + 8) . '" height="' . ($size + 8) . '" fill="#fff"/><path fill="#000" d="' . $path . '"/>'
        . $rect(0, 0, 36, 36, '#fff') . $rect(2.6, 2.6, 30.8, 30.8, '#000')
        . $rect(14.7, 8, 6.6, 20, '#fff') . $rect(8, 14.7, 20, 6.6, '#fff') . '</svg>';
}
