# Curahora

*Curahora* (lat. *cura* = Fürsorge, *hora* = Stunde): Zeiterfassung und Lohnabrechnung für die private Betreuung.

Kleine Web-App für private Arbeitgeber in der Schweiz, die Haushalts- oder Betreuungspersonal beschäftigen und über das **vereinfachte Abrechnungsverfahren** abrechnen: Stunden erfassen, Lohnabrechnungen drucken, Jahresübersicht für die Lohndeklaration erstellen.

Plain PHP und SQLite, ohne Framework und ohne Build-Schritt. Oberfläche in Deutsch.

![Zeiterfassung mit Wochenplan](docs/zeiterfassung.png)

> Alle Personen und Angaben in den Bildschirmfotos sind erfunden. Eine neue Installation enthält die Beispielpersonen «Erika Beispiel» (Arbeitgeberin) und «Felix Muster» (Mitarbeiter); die gezeigten Einsätze wurden für die Bilder erfasst. Für Zeiterfassung, Lohnabrechnung, Jahresübersicht, Statistik, Verwaltung und NBU kommen zwei weitere erfundene Personen hinzu.

## Funktionen

- **Zeiterfassung** in Viertelstunden, darunter die Woche als Plan (auf dem Telefon als Liste) mit den Totalen für Woche und Monat; ein Klick auf einen Einsatz öffnet ihn zum Bearbeiten oder Löschen; Druck oder PDF der Woche auf einer A4-Seite im Querformat
- **Private Termine** mit Titel (bisherige werden vorgeschlagen) und Farbe im selben Wochenplan, wahlweise mit gestricheltem Rand oder ausgefüllt; sie zählen nicht zu Stunden, Lohn und Statistik
- **Farbe pro Person** wählbar, auf Wunsch mit einer Farbpalette für Rot-Grün-Blinde
- **Lohnabrechnung** auf einer A4-Seite, Druck oder PDF über den Browser, mit Pfeilen zum Monatsblättern
- **QR zum Bezahlen**: Swiss QR Code mit IBAN, Nettolohn und Mitteilung zum Scannen mit der Banking-App (braucht IBAN, PLZ und Ort der Person)
- **NBU-Abzug** (Nichtberufsunfallversicherung) pro Person ein- und ausschaltbar, mit Hinweis, sobald die Schwelle von 8 Wochenstunden erreicht ist (Durchschnitt oder Mehrheit der Wochen der letzten 3 bzw. 12 Monate). Der Prämiensatz wird in der Verwaltung eingetragen
- **Jahresübersicht** je Person und total; am Bildschirm zusätzlich «Noch verfügbar» bis zu den Lohngrenzen (Franken, Prozent und Stunden), im Ausdruck ohne Grenzen
- **Statistik** mit Anteilen je Person, Stunden pro Monat samt Vorjahr, Heatmap über das Jahr und betreuten Wochentagen; Druck oder PDF über den Browser
- **Verwaltung** von Mitarbeitenden, Abzugssätzen, Lohngrenzen, Arbeitgeber, Farben und Abrechnungsvorlage
- **CSV-Import** mit Vorschau und Erkennung bereits vorhandener Einsätze
- Stundensatz und Abzugssätze werden **pro Einsatz gespeichert**: Spätere Änderungen verändern alte Abrechnungen nicht
- Titel mit dem Namen des Arbeitgebers, der in der Regel die betreute Person ist
- Design automatisch, hell oder dunkel; auch für Mobiltelefone
- Beträge in Franken (CHF)

## Bildschirmfotos

### Wochenplan drucken

![Gedruckter Wochenplan im Querformat mit Einsätzen und privaten Terminen](docs/wochenplan-druck.png)

### Eintrag bearbeiten

<img src="docs/eintrag-bearbeiten.png" alt="Fenster zum Bearbeiten oder Löschen eines Einsatzes" width="420">

### Lohnabrechnung

![Lohnabrechnung](docs/lohnabrechnung.png)

### Lohn mit QR-Code bezahlen

<img src="docs/qr-zahlung.png" alt="Fenster mit QR-Code für die Lohnzahlung" width="360">

### Jahresübersicht

![Jahresübersicht für die Lohndeklaration](docs/jahresuebersicht.png)

### Statistik

![Statistik mit Kennzahlen, Diagrammen und Heatmap](docs/statistik.png)

### Verwaltung

![Verwaltung](docs/verwaltung.png)

### Farben

![Schalter für die Farben bei Rot-Grün-Blindheit und für ausgefüllte private Termine](docs/farben.png)

### NBU-Abzug pro Person

<img src="docs/nbu-person.png" alt="Person bearbeiten mit NBU-Schalter und Wochenschnitt" width="420">

### CSV-Import

![Vorschau des CSV-Imports](docs/import-vorschau.png)

### Mobil, dunkles Design

<img src="docs/mobile-dunkel.png" alt="Zeiterfassung auf dem Mobiltelefon" width="320">

## Voraussetzungen

- PHP 8.1 oder neuer mit `pdo_sqlite` und `iconv`
- Webserver, z. B. nginx mit PHP-FPM
- ein beschreibbarer Ordner für die Datenbank

## Ausprobieren

Im Projektordner:

```sh
ABRECHNUNG_DB=/tmp/curahora-demo.db php -S 127.0.0.1:8080 -t public
```

Danach <http://127.0.0.1:8080> öffnen. Der eingebaute PHP-Server ist nur zum Testen gedacht.

## Installation

Die Datenbank wird beim ersten Aufruf angelegt.

| Einstellung | Bedeutung |
|---|---|
| `ABRECHNUNG_DB` | Pfad zur SQLite-Datei (Umgebungsvariable beim PHP-Prozess) |
| ohne Variable | `data/database.sqlite` im Projektordner |

Der PHP-Benutzer braucht Schreibrechte auf den **Ordner** der Datenbank, nicht nur auf die Datei. Den Ordner ausserhalb von `public/` halten.

### nginx

Als `root` nur den Ordner `public/` freigeben. Gekürztes Beispiel:

```nginx
server {
    listen 443 ssl;
    server_name curahora.example.com;
    # ssl_certificate und ssl_certificate_key ergänzen

    root /var/www/curahora/public;
    index index.php;

    auth_basic "Curahora";
    auth_basic_user_file /etc/nginx/curahora.htpasswd;

    location / {
        try_files $uri $uri/ =404;
    }
    location = /index.php {
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        fastcgi_pass php:9000;   # anpassen
    }
    # Nur die Statusseite ist ohne Passwort erreichbar, mit fest vorgegebener Anfrage
    location = /health {
        auth_basic off;
        allow all;               # nötig, falls oben eine IP-Liste mit «deny all» steht
        fastcgi_param SCRIPT_FILENAME $document_root/index.php;
        fastcgi_param REQUEST_METHOD GET;
        fastcgi_param QUERY_STRING p=health;
        fastcgi_pass php:9000;   # anpassen
    }
    location ~ \.php$ { return 404; }
}
```

Laufen nginx und PHP-FPM in getrennten Containern, muss die App in beiden unter demselben Pfad liegen.

### Passwortschutz

**Die App hat keine eigene Anmeldung.** Sie speichert IBAN, AHV-Nummern und Löhne und darf deshalb nie ungeschützt erreichbar sein. Vorgesehen ist HTTP Basic Auth im Webserver, **nur zusammen mit HTTPS**:

```sh
printf 'benutzer:%s\n' "$(openssl passwd -apr1)" > curahora.htpasswd
```

Zusätzlich empfiehlt sich, den Zugriff auf Heimnetz oder VPN zu beschränken.

### Überwachung

`/health` antwortet mit Status 200 und `OK`, wenn PHP läuft und die Datenbank lesbar, unbeschädigt und beschreibbar ist, sonst mit 503. Die Seite zeigt keine Daten und ändert nichts. Nach einer neuen Installation die App zuerst einmal öffnen, damit die Datenbank existiert.

Beispiel für [Uptime Kuma](https://github.com/louislam/uptime-kuma): Typ «HTTP(s) - Keyword», URL `https://curahora.example.com/health`, Keyword `OK`. Die Adresse ist im nginx-Beispiel oben vom Passwortschutz ausgenommen; ohne diesen Eintrag geht `/?p=health`. Antwortet `/health` mit 403, sperrt eine IP-Liste (`deny all`) den Zugriff: `allow all;` im Abschnitt `/health` hebt das auf, oder `allow` mit der festen IP der Überwachung und `deny all;` lässt nur diese zu.

## Erste Schritte

1. In der **Verwaltung** Arbeitgeber und Mitarbeitende erfassen, die Beispielpersonen ersetzen.
2. **Abzugssätze und Lohngrenzen prüfen.** Die Quellensteuer ist mit 5 % vorbelegt, der NBU-Satz mit 1.432 % (den Satz der eigenen Unfallversicherung eintragen); die Lohngrenzen werden in der Verwaltung je Jahr erfasst.
3. Unter **Zeiterfassung** die Einsätze eintragen.
4. Unter **Lohnabrechnung** Person und Monat wählen und drucken.

## CSV-Import

Verwaltung → **CSV importieren**. Vorher die Datenbank sichern.

```csv
Mitarbeiter;Datum;Von;Bis;Stundensatz;AHV;ALV;Quellensteuer
Felix Muster;03.11.2026;10:00;14:00;20.00;5.3;1.1;5
```

- Pflichtspalten: `Mitarbeiter`, `Datum`, `Von`, `Bis`
- Leere oder fehlende Stundensätze und Abzüge werden mit den aktuellen Werten ergänzt
- Optionale Spalte `NBU`; ohne sie gilt die Einstellung der Person
- Unbekannte Namen werden neu angelegt (dann ist der Stundensatz nötig)
- Höchstens 1000 Zeilen und 200 KB pro Datei

## Daten und Sicherung

Alle Daten liegen in der SQLite-Datei. Gehören `-wal`- und `-shm`-Dateien dazu, werden sie mitgesichert. Am sichersten ist eine Sicherung, während niemand arbeitet.

Für ein Update die Programmdateien ersetzen; die Datenbank bleibt bestehen. Vorher sichern, und einen allfälligen Ordner `data/` nicht löschen.

## Grenzen und Haftung

- Für **einen** Benutzer gedacht, keine Benutzerverwaltung
- Keine Berechnung von Ferienzuschlag; die Prämie der Berufsunfallversicherung (Sache des Arbeitgebers) wird nicht berechnet
- Mindestlöhne werden nicht geprüft
- Vorbelegt sind die Lohngrenzen 2026 und 2027; weitere Jahre werden in der Verwaltung nachgetragen (sonst gelten die Werte des Vorjahres)

Die App ersetzt keine Beratung. Massgebend sind die Angaben der zuständigen Ausgleichskasse; alle Sätze und Beträge vor der Verwendung prüfen.

## Aufbau

```
public/      index.php, style.css, theme.js, Favicons
src/         Datenbank mit Startwerten, Lohnberechnung, QR-Code, Import, Statusseite, Version
templates/   HTML-Ansichten
docs/        Bildschirmfotos
```

## Lizenz

[PolyForm Noncommercial 1.0.0](LICENSE): Curahora ist kostenlos für nicht kommerzielle Zwecke. Nutzen, ändern und weitergeben ist dafür erlaubt; verkaufen oder geschäftlich nutzen nicht. Massgebend ist der Lizenztext.

Die Versionen bis 1.4.0 wurden unter der MIT-Lizenz veröffentlicht und bleiben es.

## Verwendete Fremdinhalte

- Icons: [Material Design Icons](https://pictogrammers.com/library/mdi/) (Apache-Lizenz 2.0)
- Schrift: Roboto, wird im Browser von Google Fonts geladen
