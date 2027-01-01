# ts-website — Benutzer- und Administratordokumentation

![Startseite von ts-website](screenshots/home-de.jpg)

**Version:** 3.0 · **Sprache:** Deutsch  
*🇬🇧 [English version](../README.md) · 🎮 [Installation für Gamer erklärt](../README.de.md)*

---

## Screenshots

| Spiele | Server-Viewer |
|---|---|
| ![Spiele](screenshots/games-wide-de.jpg) | ![Server-Viewer](screenshots/viewer-wide-de.jpg) |

| Online-Statistik | Wer hat Bock? |
|---|---|
| ![Online-Statistik](screenshots/stats-de.jpg) | ![Wer hat Bock](screenshots/bock-de.jpg) |

**Auf dem Handy**

<img src="screenshots/games-narrow-de.jpg" alt="Spiele, Auf dem Handy" width="270"> <img src="screenshots/viewer-narrow-de.jpg" alt="Server-Viewer, Auf dem Handy" width="270">

---

## Inhaltsverzeichnis

1. [Was ist ts-website?](#1-was-ist-ts-website)
   - 1.1 [Warum dieser Fork existiert](#11-warum-dieser-fork-existiert)
   - 1.2 [Vergleich mit dem Original](#12-vergleich-mit-dem-original)
2. [Systemvoraussetzungen](#2-systemvoraussetzungen)
3. [Installation](#3-installation)
   - 3.1 [Dateien holen](#31-dateien-holen)
   - 3.2 [Den Web-Installer ausführen](#32-den-web-installer-ausführen)
   - 3.3 [Erstes Adminprofil einrichten](#33-erstes-adminprofil-einrichten)
   - 3.4 [Das Kommandozeilenwerkzeug tsw.phar](#34-das-kommandozeilenwerkzeug-tswphar)
   - 3.5 [Aktualisieren](#35-aktualisieren)
   - 3.6 [Der Cronjob](#36-der-cronjob)
   - 3.7 [Video einrichten (optional)](#37-video-einrichten-optional)
4. [Die Website — Was Besucher sehen](#4-die-website--was-besucher-sehen)
   - 4.1 [Server-Viewer](#41-server-viewer)
   - 4.2 [Banliste](#42-banliste)
   - 4.3 [Regelseite](#43-regelseite)
   - 4.4 [FAQ-Seite](#44-faq-seite)
   - 4.5 [Gruppen-Assigner](#45-gruppen-assigner)
   - 4.6 [Anmelden](#46-anmelden)
   - 4.7 [Sprache wechseln](#47-sprache-wechseln)
   - 4.8 [Theme wechseln](#48-theme-wechseln)
   - 4.9 [Eingebettete Medien & Datenschutz](#49-eingebettete-medien--datenschutz)
   - 4.10 [Spiele und „Wird gerade gespielt“](#410-spiele-und-wird-gerade-gespielt)
   - 4.11 [Banner im TeamSpeak-Client](#411-banner-im-teamspeak-client)
   - 4.12 [TeamSpeak-Themes zum Herunterladen](#412-teamspeak-themes-zum-herunterladen)
   - 4.13 [Online-Statistik](#413-online-statistik)
   - 4.14 [Umfragen](#414-umfragen)
   - 4.15 [Wer hat Bock?](#415-wer-hat-bock)
   - 4.16 [Benachrichtigungen und die App](#416-benachrichtigungen-und-die-app)
   - 4.17 [Eigene Startseite wählen](#417-eigene-startseite-wählen)
5. [Das Admin-Panel](#5-das-admin-panel)
   - 5.1 [Zugang zum Admin-Panel](#51-zugang-zum-admin-panel)
   - 5.2 [News](#52-news)
   - 5.3 [FAQ verwalten](#53-faq-verwalten)
   - 5.4 [Regeleditor](#54-regeleditor)
   - 5.5 [Gruppen-Assigner konfigurieren](#55-gruppen-assigner-konfigurieren)
   - 5.6 [Impressum / Rechtliche Hinweise](#56-impressum--rechtliche-hinweise)
   - 5.7 [Website-Konfiguration](#57-website-konfiguration)
   - 5.8 [Theme-Hintergrundbilder](#58-theme-hintergrundbilder)
   - 5.9 [Icon-Synchronisation](#59-manuelle-teamspeak-icon-synchronisation)
   - 5.10 [Favicon & Site-Icon](#510-favicon--site-icon-verwaltung)
   - 5.11 [SEO & Social Media](#511-seo--social-media-einstellungen)
   - 5.12 [Spiele verwalten](#512-spiele-verwalten)
   - 5.13 [Rollen und Zugriff](#513-rollen-und-zugriff)
   - 5.14 [Geführte Tour und Hilfetexte](#514-geführte-tour-und-hilfetexte)
   - 5.15 [Umfragen verwalten](#515-umfragen-verwalten)
6. [Fehlerbehebung](#6-fehlerbehebung)
7. [Sicherheitshinweise](#7-sicherheitshinweise)

---

## 1. Was ist ts-website?

**ts-website** ist eine Website, die speziell für Communities entwickelt wurde, die einen **TeamSpeak-3**-Sprachserver betreiben. Sie gibt deinen Community-Mitgliedern einen Platz im Internet, an dem sie:

- sehen können, wer gerade auf deinem TeamSpeak-Server online ist — ohne TeamSpeak selbst öffnen zu müssen
- die Regeln und häufig gestellten Fragen deiner Community lesen können
- sich direkt über den Browser für Servergruppen bewerben können (z. B. „Member", „VIP", „Spiel: Minecraft")
- von Admins verfasste News lesen können
- nachschauen können, wer vom Server gebannt wurde und warum
- sich sicher mit ihrer TeamSpeak-Identität anmelden können — ohne separates Passwort

Stell dir die Seite als „Startseite" deiner TeamSpeak-Community vor.

Die Software läuft auf einem Webserver und verbindet sich im Hintergrund mit deinem TeamSpeak-Server. An TeamSpeak selbst muss nichts verändert werden.

### 1.1 Warum dieser Fork existiert

Das Original-ts-website von [Wruczek](https://github.com/Wruczek/ts-website) ist ein großartiges Stück Software — schlank, schnell und genau auf TeamSpeak-Communities zugeschnitten. Leider hat das Projekt seit mehreren Jahren keine größeren Updates mehr erhalten, und eine lang ersehnte Funktion ist bis heute nie angekommen: **ein richtiges Admin-Panel**. Ohne dieses mussten Server-Betreiber Datenbankzeilen direkt bearbeiten oder auf Umwege zurückgreifen, um einfach nur einen News-Beitrag zu veröffentlichen oder die Regeln zu aktualisieren.

Dieser Fork ([nodedropweb/ts-website](https://github.com/nodedropweb)) ändert das. Er fügt alles hinzu, was gefehlt hat:

- Ein **vollständiges Admin-Panel** — News, FAQ, Spiele, Regeln, Impressum, Gruppen-Assigner und Website-Einstellungen lassen sich komplett über eine Weboberfläche verwalten, ohne Datenbankkenntnisse
- **Rollen** — Admins und Redakteure, für einzelne Personen oder TeamSpeak-Servergruppen
- **Spiele-Seiten** mit „Wird gerade gespielt“ aus den TeamSpeak-Kanälen
- Ein **Kommandozeilen-Einrichtungswerkzeug** (`tsw.phar`) — vereinfacht Installation und Wartung ohne manuelles Bearbeiten von Konfigurationsdateien
- **PHP-8.4-Kompatibilität** — der ursprüngliche Code hatte sich im Laufe der Zeit PHP-Deprecations angesammelt, die auf modernen Servern zu Fehlern führten
- **DSGVO-konformes Asset-Hosting** — alle JavaScript- und CSS-Bibliotheken werden lokal bereitgestellt; es werden keine externen CDN-Anfragen an Drittanbieter gesendet
- **Zweisprachiges CLI** — das Einrichtungswerkzeug funktioniert auf Englisch und Deutsch

Dieser Fork bringt außerdem eine **gepatchte Version des TeamSpeak-3-PHP-Frameworks** mit ([nodedropweb/ts3phpframework](https://github.com/nodedropweb/ts3phpframework)), geforkt von der [originalen PlanetTeamSpeak-Bibliothek](https://github.com/planetteamspeak/ts3-php-framework). Die Originalbibliothek hatte mehrere Probleme, die auf PHP 8.4 zu Abstürzen und Speicherüberlauffehlern führten — all das wurde in unserem Fork behoben (siehe unten).

Wer das originale ts-website bereits kennt und liebt: Dieser Fork ist eine direkte Erweiterung davon. Alles, was vorher funktioniert hat, funktioniert weiterhin.

#### PHP-8.4-Fixes im TeamSpeak-Framework-Fork

Die originale `planetteamspeak/ts3-php-framework`-Bibliothek hatte sich im Laufe der Zeit mehrere PHP-8.x-Inkompatibilitäten angesammelt. Das sind die Änderungen im nodedropweb-Fork:

| Problem | Fix |
|---|---|
| **Speicherüberlauf in `StringHelper::split()`** — die Methode verwendete die eigene Zeichenanzahl des Strings als `explode()`-Limit, was beim Verarbeiten binärer TeamSpeak-Protokolldaten riesige Array-Allokationen verursachte | Behoben: Limit wird nur übergeben, wenn es explizit angegeben wurde; sonst wird `explode()` ohne Limit aufgerufen |
| **Speicherüberlauf in `StringHelper::toUtf8()`** — die Methode übergab alle 100+ Encodings aus `mb_list_encodings()` an `mb_convert_encoding()`, was PHP zwang, jedes Encoding der Reihe nach zu prüfen | Behoben: zuerst `mb_detect_encoding()` verwenden und nur konvertieren, wenn das erkannte Encoding nicht bereits UTF-8 ist |
| **PHP-8.4-Deprecation-Fehler — implizit nullable Parameter** — Dutzende Methoden in `Uri.php`, `Server.php`, `Host.php` u. a. deklarierten `Type $param = null` ohne die erforderliche `?Type`-Syntax | Alle betroffenen Signaturen auf explizite Nullable-Typen (`?Type`) oder Union-Typen (`Type\|null`) aktualisiert |
| **`TCP.php`-Absturz bei offline TeamSpeak-Server** — `stream_socket_client()` gibt `false` zurück, wenn der Server nicht erreichbar ist; der Code ließ `$this->stream` als `false` statt `null` stehen, was `fwrite(false, ...)` im Destruktor zum Absturz brachte | Behoben: `$this->stream = null` bei Verbindungsfehler setzen und `send()` gegen Nicht-Ressource-Streams absichern |
| **Namespace-Migration** — die Originalbibliothek verwendete die alte `TeamSpeak3_*`-Klassenbenennungskonvention, inkompatibel mit PHP-8-Autoloading-Standards | Alle Klassen in den Namespace `PlanetTeamSpeak\TeamSpeak3Framework\*` migriert; abwärtskompatible Aliase vorhanden |

### 1.2 Vergleich mit dem Original

Verglichen mit dem Branch `2.0` von [Wruczek/ts-website](https://github.com/Wruczek/ts-website), zuletzt geändert im Januar 2025 (Stand Dezember 2026).

**Server und Technik**

| Funktion | Original | Dieser Fork |
|---|:---:|:---:|
| Benötigte PHP-Version | 7.2 bis 7.4 | ab 8.4 |
| Läuft auf PHP 8 | ❌ | ✅ |
| Läuft auf PHP 7 | ✅ | ❌ |
| TeamSpeak-PHP-Framework | 1.1.35 | eigener Fork mit PHP-8-Fixes |
| Latte-Templates / Medoo-Datenbankschicht | 2.x / 1.7 | 3.x / 2.x |
| Datenbank MySQL oder MariaDB | ✅ | ✅ |
| SQLite | ❌ | ❌ |
| JavaScript und CSS vom eigenen Server (kein CDN) | ❌ | ✅ |

**Für Besucher**

| Funktion | Original | Dieser Fork |
|---|:---:|:---:|
| News, Serverstatus, Adminstatus | ✅ | ✅ |
| Server-Viewer, Banliste | ✅ | ✅ |
| Regeln, FAQ, Impressum | ✅ | ✅ |
| Anmeldung über TeamSpeak, Gruppen-Assigner | ✅ | ✅ |
| Mehrere Sprachen mit automatischer Erkennung | ✅ | ✅ |
| Spieleseiten mit „Wird gerade gespielt“ | ❌ | ✅ |
| Online-Statistik: stärkste Zeiten, meistgespielte Spiele | ❌ | ✅ |
| Umfragen | ❌ | ✅ |
| „Wer hat Bock?“ bei jedem Spiel | ❌ | ✅ |
| Push-Benachrichtigungen für gewählte Spiele | ❌ | ✅ |
| Webcam und Bildschirm teilen in jedem TeamSpeak-Kanal (optional) | ❌ | ✅ |
| Spielbeschreibungen in mehreren Sprachen | ❌ | ✅ |
| Wählbare Themes | 1 | 8 |
| Als App auf Handy oder Computer installieren | ❌ | ✅ |
| Saubere Adressen wie /spiele oder /faq | ❌ | ✅ |
| Seite für die Datenschutzerklärung | ❌ | ✅ |
| Cookie-Banner | nur Hinweis | Einwilligung mit Klaro, Videos bis dahin gesperrt |

**Für Betreiber**

| Funktion | Original | Dieser Fork |
|---|:---:|:---:|
| Admin-Panel | ❌ | ✅ |
| Editor mit Bild-Upload für News, FAQ und Regeln | ❌ | ✅ |
| Rollen Admin und Redakteur, auch per Servergruppe | ❌ | ✅ |
| Impressum im Browser bearbeiten | ❌ | ✅ |
| SEO-Einstellungen, Favicon, eigene Hintergründe | ❌ | ✅ |
| Installer | 7 Seiten | 5 Schritte mit Anleitung am Ende |
| Kommandozeilenwerkzeug mit Sicherung und Wiederherstellung | ❌ | ✅ |
| Übersetzungsdateien für den Texteditor | ❌ | ✅ |

**Was für das Original spricht:** Es läuft auf älteren Servern mit PHP 7 und hat ein eigenes [Wiki](https://github.com/Wruczek/ts-website/wiki), eine Demo und eine Telegram-Gruppe. In diesem Fork enthalten nur Englisch und Deutsch alle neuen Texte; die anderen Sprachen zeigen diese auf Englisch.

---

## 2. Systemvoraussetzungen

Prüfe das vor der Installation. Falls du den Server nicht selbst verwaltest, frag deinen Hosting-Anbieter.

### Server

| Komponente | Voraussetzung | Getestet mit |
|---|---|---|
| **Betriebssystem** | Linux mit Shell-Zugang (SSH) | |
| **Webserver** | Apache 2.4 oder neuer mit `mod_rewrite`; die `.htaccess`-Dateien müssen erlaubt sein (`AllowOverride All`) | Apache 2.4 |
| **PHP** | 8.4 oder neuer | PHP 8.4 |
| **Datenbank** | MariaDB 10.5+ oder MySQL 8.0+ | MariaDB 10.11 |
| **Werkzeuge** | Git und Composer | |
| **Cron** | Cronjobs: alle fünf Minuten für Statistik und Benachrichtigungen, jede Minute fürs Banner ([3.6](#36-der-cronjob)) | |
| **HTTPS** | Nötig für Benachrichtigungen und die Installation als App | |
| **Speicherplatz** | Etwa 30 MB für die Software, dazu deine Bilder. Mit 84 Spielen samt Bildern braucht diese Installation etwa 370 MB. | |

### PHP-Erweiterungen

| Erweiterung | Wofür |
|---|---|
| `pdo_mysql`, `mysqli` | Datenbank und Installer |
| `mbstring`, `json`, `ctype`, `tokenizer` | Grundfunktionen und Vorlagen |
| `curl` | Wird vom Installer geprüft; Versand der Benachrichtigungen |
| `openssl` | Verschlüsseln und Signieren der Benachrichtigungen |
| `gd` mit JPEG, PNG, WebP und FreeType | Bild-Uploads, Kanal-Banner, Avatare |
| `fileinfo` | Prüfung hochgeladener Dateien |
| `phar` (Kommandozeile) | Das Werkzeug `tsw.phar` |

> Der Installer prüft `gd` und `fileinfo` nicht. Ohne sie läuft die Installation durch, aber das Hochladen von Bildern schlägt fehl.

Unter Debian oder Ubuntu (wenn deine Version PHP 8.4 mitbringt):

```bash
sudo apt install apache2 mariadb-server php libapache2-mod-php php-mysql php-mbstring php-curl php-gd git curl composer
```

So siehst du, was dein PHP kann:

```bash
php -v && php -m
```

### TeamSpeak

| Komponente | Voraussetzung |
|---|---|
| **TeamSpeak-3-Server** | 3.10.0 oder neuer (getestet mit 3.13.9; mit 3.15.0 wurden Viewer, Banner und Cronjobs geprüft). Ab 3.15 muss [ServerQuery eingeschaltet werden](#teamspeak). |
| **ServerQuery** | Vom Webserver aus erreichbar, meist Port 10011 |
| **Query-Login** | Ein eigener Zugang für die Website, nicht `serveradmin`. Kanäle und Banner anlegen braucht das Recht, Kanäle zu erstellen und zu ändern. |

**Was ist ServerQuery?** Die Fernverwaltungsschnittstelle von TeamSpeak. Darüber liest die Website Daten vom Server und sendet Befehle.

**TeamSpeak 3.15 oder neuer: erst ServerQuery einschalten.** Dort ist es von Haus aus aus, und ohne ServerQuery kann sich die Website nicht verbinden. Die Website braucht die Raw-Schnittstelle (Port 10011). Ändere in der Datei `tsserver.yaml` im TeamSpeak-Ordner diese Einträge und starte TeamSpeak neu:

```yaml
server:
  query:
    raw:
      enable: 1
      ip: 127.0.0.1
```

`ip: 127.0.0.1` passt, wenn TeamSpeak auf demselben Rechner läuft wie die Website. Läuft er woanders, lass die Adressen, wie sie sind, und erlaube Port 10011 in der Firewall nur für den Webserver, denn diese Schnittstelle ist unverschlüsselt. Gibt es noch keine `tsserver.yaml`, hängst du einmal `--query-raw-enable=1 --query-raw-ip=127.0.0.1 --write-config-file` an deine üblichen Startoptionen an.

**Umstieg von 3.13:** Lies vorher die [Upgrade-Anleitung](https://github.com/teamspeak/teamspeak3-server/blob/v3.15.0/UPGRADE.md) von TeamSpeak. Die Datenbank lässt sich nicht zurückstufen, mach also ein Backup. Der Konverter `ts3server_migrate.sh`, gestartet mit `query_protocols=raw query_ip=127.0.0.1`, schaltet nur das ein, was die Website braucht. Entferne danach die alten `name=wert`-Parameter aus deinem Dienst oder Startbefehl.

### Für Besucher

Ein aktueller Webbrowser; auch auf dem Handy. Zum Anmelden und Mitreden braucht es einen TeamSpeak-Client. Benachrichtigungen brauchen einen Browser mit Web-Push, etwa Chrome, Edge oder Firefox; auf dem iPhone muss die Website zuerst zum Home-Bildschirm hinzugefügt werden. Manche Browser, zum Beispiel Ecosia, haben keinen Push-Dienst.

---

## 3. Installation

### 3.1 Dateien holen

Das Webverzeichnis ist der Ordner `src/`. Lass deinen Webserver (Apache `DocumentRoot`) dorthin zeigen, nie auf den Projektordner: Dort liegen Sicherungen und das Kommandozeilenwerkzeug.

```bash
git clone https://github.com/nodedropweb/ts-website.git
```

```bash
cd ts-website/src && composer install --no-dev
```

Composer lädt die Bibliotheken nach `src/private/vendor`. Lehnt GitHub den Download wegen seines Abruflimits ab, gib Composer einmal ein GitHub-Token (`composer config -g github-oauth.github.com <token>`).

Der Benutzer des Webservers braucht Schreibrechte für `src/private`, `src/private/cache`, `src/uploads` und `src/img`.

Lege dann eine **leere Datenbank** mit eigenem Datenbankbenutzer an.

---

### 3.2 Den Web-Installer ausführen

Öffne `http://deine-domain.de/installer/` im Browser. Der Installer hat fünf Schritte:

1. **Prüfung** — PHP 8.4 oder neuer, die nötigen Erweiterungen und Schreibrechte
2. **Datenbank** — Server, Port, Name, Benutzer, Passwort und Tabellen-Präfix. Vorhandene Tabellen werden nie überschrieben: Wähle ein anderes Präfix oder hake „Vorhandene Tabellen behalten und weiterverwenden“ an.
3. **TeamSpeak** — Adresse, Query-Port, Query-Zugang, Voice-Port, öffentliche Adresse und Nickname der Website. Die Verbindung wird getestet. Nimm einen eigenen Query-Zugang, nicht `serveradmin`.
4. **Website** — Name, Adresse, Zeitzone und ob die Beispiel-Spiele angelegt werden
5. **Fertig** — zeigt deinen Einmal-Code und erklärt die nächsten Schritte: Admin-Zugang, Rollen, Spiele, News, FAQ und Rechtliches

Danach sperrt sich der Installer mit `private/INSTALLER_LOCK`.

> **Hinweis:** Nach fehlgeschlagenen Query-Anmeldungen sperrt TeamSpeak die Adresse für einige Minuten. Scheitert der Test mehrfach, prüfe erst das Passwort.

---

### 3.3 Erstes Adminprofil einrichten

1. Verbinde dich mit deinem TeamSpeak-Server, damit du in der Liste der Anwesenden stehst.
2. Öffne `http://deine-domain.de/admin/setup.php`, gib den Einmal-Code vom Ende des Installers ein und wähle dich selbst aus.
3. Klicke auf der Website auf **Einloggen**. Der Bestätigungscode kommt in TeamSpeak an. Danach führt der **Admin**-Knopf ins Admin-Panel.

Ohne den Code kann sich niemand als erster Admin eintragen. Hast du ihn verloren, erzeuge einen neuen:

```bash
php tsw.phar setup:token
```

Sobald es einen Admin gibt, bleibt `setup.php` gesperrt. Weitere Personen bekommen den Zugriff im Admin-Panel (siehe [Abschnitt 5.13](#513-rollen-und-zugriff)) oder mit `php tsw.phar admin:add`.

---

### 3.4 Das Kommandozeilenwerkzeug tsw.phar

Starte es im Projektordner, mit einem Benutzer, der die Dateien der Website schreiben darf.

```bash
php tsw.phar list
```

`php tsw.phar help <befehl>` zeigt die Argumente. Mit `--lang=de` oder `export TSW_LANG=de` erscheinen die Ausgaben auf Deutsch.

| Befehl | Wirkung |
|---|---|
| `status` | Zustand der Installation anzeigen |
| `cache:clear` | Alle Caches leeren |
| `config:list` / `config:get` / `config:set` | Einstellungen lesen und ändern (Passwörter bleiben verdeckt) |
| `admin:list` / `admin:online` | Wer Zugriff hat; wer gerade online ist, mit ID |
| `admin:add <id> --role=admin\|editor` / `admin:remove <id>` | Persönlichen Zugriff geben oder entziehen |
| `admin:group <admin\|editor> [sgid...]` | Servergruppen einer Rolle setzen (keine: leeren) |
| `setup:token` | Einmal-Code für den ersten Admin |
| `lang:add <code> <name> [englischer Name]` | Neue Sprache anlegen (siehe [TRANSLATING.md](TRANSLATING.md)) |
| `backup [--without-media]` | Datenbank, Einstellungen, Uploads und Downloads nach `backups/` sichern |
| `restore <datei>` | Eine solche Sicherung zurückspielen |
| `save` / `install` | Verbindungsdaten als Profil speichern, daraus ohne Browser installieren |
| `reset [--clean]` | Datenbank leeren; `--clean` führt zurück zum Installer |

Befehle, die Daten löschen, fragen vorher nach (`--yes` überspringt die Frage). `install` und `reset` sichern vorher Datenbank und Einstellungen, ohne Uploads und Bilder.

```bash
php tsw.phar config:set website_title "Meine Community"
```

```bash
php tsw.phar backup
```

Sicherungen und die Profildatei `.reset-profile.json` enthalten Passwörter. Halte sie unter Verschluss und kopiere Sicherungen auf einen anderen Rechner.

---

### 3.5 Aktualisieren

```bash
php tsw.phar backup
```

```bash
git pull
```

```bash
cd src && composer install --no-dev && cd .. && php tsw.phar cache:clear
```

### 3.6 Der Cronjob

Statistik und Benachrichtigungen brauchen einen Auftrag, der alle fünf Minuten auf den TeamSpeak-Server schaut. Er läuft **als Benutzer des Webservers**, weil er sich Cache und Benachrichtigungsschlüssel mit der Website teilt. Unter Debian oder Ubuntu passt du den Pfad an und legst als root die Datei `/etc/cron.d/ts-website` an:

```bash
printf '%s\n' '*/5 * * * * www-data php /var/www/ts-website/src/private/cron/stats.php' '* * * * * www-data php /var/www/ts-website/src/private/cron/banner.php' > /etc/cron.d/ts-website
```

Ein zweiter Auftrag, jede Minute, hält die Zahl im TeamSpeak-Banner aktuell: Der TeamSpeak-Client behält das Banner im Cache, deshalb ändert der Auftrag die Banner-URL, sobald sich die Zahl der Online-Leute ändert.

Wenn alles klappt, gibt der Auftrag nichts aus. Ohne ihn bleibt die Statistik leer und niemand erfährt von laufenden Spielen. Die Datenbanktabellen der neuen Funktionen entstehen von selbst.

### 3.7 Video einrichten (optional)

Mit Video sehen Leute im selben TeamSpeak-Kanal im [Viewer](#41-server-viewer) gegenseitig Webcam und Bildschirm. Gesprochen wird weiter im TeamSpeak-Programm. Ohne diesen Schritt läuft die Website ganz normal und zeigt kein Video an.

Die Bilder laufen über [LiveKit](https://livekit.io), einen kostenlosen Medienserver auf deinem eigenen Server. Ein Skript richtet ihn ein.

**Das brauchst du:**

- einen Linux-Server mit systemd und x86_64-Prozessor, auf dem du Root-Rechte hast
- Apache 2.4.47 oder neuer, und die Website ist über `https://` erreichbar
- eine öffentliche IPv4-Adresse direkt am Server; hinter einem Router funktioniert das Skript so nicht
- offene Ports **7881/tcp** und **7882/udp**. Das Skript öffnet sie in `ufw`. Hat dein Anbieter eine eigene Firewall, öffne sie auch dort.
- genug Bandbreite: Der Server schickt jedes Bild an jeden Zuschauer. Eine Webcam braucht bis zu etwa 1,2 Mbit/s und ein geteilter Bildschirm bis zu etwa 4 Mbit/s, jeweils pro zuschauender Person.

**1. Skript starten**, im Projektordner und mit deiner eigenen Domain:

```bash
sudo bin/install-livekit.sh deine-gilde.de
```

Es lädt LiveKit herunter, prüft die Datei, richtet den Dienst `livekit` ein, verbindet ihn mit Apache und startet Apache neu. Am Ende steht dort `Done`. Die Zugangsdaten landen in `src/private/livekit.json`; halte diese Datei geheim.

**2. Festlegen, wer Video benutzen darf:** Öffne im Admin-Panel **Konfiguration → Rollen und Zugriff verwalten**, hake unter **Zugang zum Video im Viewer** Servergruppen an und speichere. Der Kasten erscheint erst, wenn LiveKit eingerichtet ist. Admins der Website haben immer Zugang.

**3. Rechte des Query-Logins prüfen.** Ein Klick auf einen Kanal im Viewer verschiebt die Person dorthin. Dafür braucht der Query-Login der Website diese TeamSpeak-Rechte:

- `i_client_move_power`, mindestens so hoch wie `i_client_needed_move_power` bei deinen Leuten
- `i_channel_join_power` und die Rechte `b_channel_join_…` für deine Kanäle
- `b_client_permissionoverview_view`, `b_serverinstance_permission_list`, `b_virtualserver_channel_permission_list` und `b_channel_info_view`, damit die Website prüfen kann, ob die Person den Kanal betreten darf

Ohne sie läuft das Video trotzdem, nur wechseln die Leute den Kanal dann in TeamSpeak.

**4. Datenschutzerklärung ergänzen:** Webcam und Bildschirm laufen über deinen Server. Die Website zeichnet sie nicht auf.

**Grenzen:** höchstens 8 Personen und 2 geteilte Bildschirme pro Kanal. Damit TeamSpeak nicht ausgebremst wird, darf LiveKit höchstens einen Prozessorkern und 768 MB Arbeitsspeicher nutzen.

| Aufgabe | Befehl |
|---|---|
| LiveKit aktualisieren, nach `git pull` | `sudo bin/install-livekit.sh deine-gilde.de` |
| Nachsehen, ob es läuft | `systemctl status livekit` |
| Meldungen lesen | `sudo journalctl -u livekit -n 30` |
| Wieder entfernen | `sudo bin/install-livekit.sh --remove` |

Ein erneuter Start des Skripts startet LiveKit und Apache neu, laufende Videos werden also unterbrochen.

---

## 4. Die Website — Was Besucher sehen

### 4.1 Server-Viewer

Der **Viewer** (über den Link „Viewer" in der Navigationsleiste erreichbar) zeigt eine Live-Momentaufnahme, wer gerade auf dem TeamSpeak-Server ist.

- Kanäle sind in der gleichen Reihenfolge wie in TeamSpeak aufgelistet
- Jeder Kanal zeigt die aktuell darin befindlichen Nutzer
- Benutzer-Icons und Gruppen-Abzeichen werden angezeigt (z. B. „Server Admin", „VIP")
- Der Viewer aktualisiert sich automatisch — kein manuelles Neuladen nötig
- **Leere Kanäle ausblenden:** Ein Button im Viewer ermöglicht es, Kanäle ohne aktive Nutzer auszublenden. Diese Einstellung wird in einem Cookie gespeichert und bleibt auch beim Neuladen der Seite oder bei späteren Besuchen erhalten.
- **Kanalstreifen:** Ein Kanal mit eigenem Kanalbanner bekommt ein schmales Bild hinter seiner Zeile. Die Website sucht dafür in `src/img/channel-banners/viewer/` eine Datei mit demselben Namen wie das Banner; fehlt sie, bleibt die Zeile schlicht.
- **Kanalinfo:** Der Knopf **i** öffnet Kanalbanner und Beschreibung samt Knopf zum Betreten des Kanals. Passwortgeschützte und versteckte Kanäle zeigen nichts. Beschreibungen werden auf einfache Formatierung beschränkt (fett, kursiv, unterstrichen, Links, Bilder dieser Website), und Banner und Bilder werden nur von dieser Website geladen.
- **Nutzer:** Beim Überfahren eines Namens öffnet sich eine kleine Karte mit Status, Kanal, Servergruppen und Verbindungsdaten.
- **Avatare:** Die Karte zeigt den TeamSpeak-Avatar, der Kanalbaum nie. Damit sind Avatare für alle Besucher der Website sichtbar; erwähne das in deiner Datenschutzerklärung.

**Video** (nur wenn es [eingerichtet](#37-video-einrichten-optional) ist): Jeder Kanal hat einen eigenen Videoraum, und ein Abzeichen im Viewer zeigt, wo gerade Video läuft. So machst du mit:

1. Verbinde dich mit dem TeamSpeak-Programm mit dem Server und melde dich auf der Website an.
2. Öffne den Viewer und wähle **Mit Kamera beitreten** oder **Nur zuschauen**.
3. **Bildschirm teilen** zeigt deinen Bildschirm oder ein einzelnes Fenster, **Kamera wechseln** schaltet auf eine andere Kamera um. Für ein Spiel oder Video mit Ton wählst du in Chrome oder Edge einen Tab aus.

Ein Klick auf einen Kanal verschiebt dich in TeamSpeak dorthin. Der Videoraum kommt mit, Kamera und Bildschirm gehen dabei aus. Die Stimmen hörst du nur im TeamSpeak-Programm, lass es also offen.

Das ist praktisch für Community-Mitglieder, die sehen wollen, ob ihre Freunde online sind, bevor sie TeamSpeak öffnen.

### 4.2 Banliste

Die Seite **Bans** zeigt eine Tabelle der Nutzer, die vom Server gebannt wurden. Für jeden Ban werden folgende Informationen angezeigt:

- Der Nickname des Spielers zum Zeitpunkt des Bans
- Der Grund für den Ban (falls einer angegeben wurde)
- Wer den Ban ausgesprochen hat
- Wann der Ban ausläuft (oder „permanent", wenn er nie ausläuft)

Diese Seite ist standardmäßig öffentlich zugänglich.

### 4.3 Regelseite

Die Seite **Regeln** zeigt die von deinen Admins geschriebenen Community-Regeln. Der Inhalt wird vollständig im Admin-Panel verwaltet (siehe [Abschnitt 5.4](#54-regeleditor)).

### 4.4 FAQ-Seite

Die **FAQ**-Seite listet häufig gestellte Fragen und ihre Antworten auf. Alle Fragen und Antworten werden im Admin-Panel verwaltet (siehe [Abschnitt 5.3](#53-faq-verwalten)).

### 4.5 Gruppen-Assigner

Der **Gruppen-Assigner** ermöglicht angemeldeten Community-Mitgliedern, sich selbst bestimmten Servergruppen zuzuweisen — zum Beispiel Gruppen für bestimmte Spiele, Rollen oder optionale Kategorien.

> **Wichtig:** Nur Gruppen, die ein Admin in den Assigner-Einstellungen ausdrücklich aktiviert hat, erscheinen hier. Benutzer können sich über diese Funktion keine Admin-Level-Gruppen geben.

Um den Gruppen-Assigner zu nutzen, muss sich ein Besucher zuerst anmelden (siehe unten).

### 4.6 Anmelden

Besucher melden sich mit ihrer **TeamSpeak-Identität** an — kein separates Passwort erforderlich. Der Anmeldevorgang funktioniert wie folgt:

1. Klicke auf **Anmelden** in der Navigationsleiste
2. Gib deinen **TeamSpeak-Nickname** genau so ein, wie er im Client angezeigt wird
3. Die Website schickt dir einen **einmaligen Bestätigungscode** per TeamSpeak-„Poke" (eine kleine Benachrichtigung, die in deinem TeamSpeak-Client aufpoppt)
4. Gib diesen Code auf der Website ein
5. Du bist jetzt angemeldet

> **Der Code kommt nicht an?**
> - Stelle sicher, dass du beim Anmeldeversuch **mit dem Server verbunden** bist
> - Prüfe, ob du deinen Nickname korrekt eingegeben hast (Groß-/Kleinschreibung beachten)
> - Es gibt eine Abklingzeit von **120 Sekunden** zwischen Anmeldeversuchen — warte 2 Minuten und versuche es erneut
> - Stelle sicher, dass TeamSpeak-Poke-Benachrichtigungen in deinen Client-Einstellungen nicht deaktiviert sind

Nach der Anmeldung erscheint dein Benutzername in der Navigationsleiste. Klicke darauf, um die Abmeldeoption aufzurufen.

> Die Website erkennt dich an deiner Adresse: TeamSpeak und Browser müssen denselben Internetanschluss nutzen. Am Handy verbindest du dich mit demselben WLAN wie dein TeamSpeak-Rechner.

### 4.7 Sprache wechseln

Die Website erkennt automatisch die bevorzugte Sprache deines Browsers und verwendet die nächste verfügbare Übersetzung. Um manuell zu wechseln:

1. Klicke auf die **Sprachauswahl** in der Navigationsleiste (angezeigt als Globus-Symbol mit dem aktuellen Sprachnamen)
2. Wähle deine bevorzugte Sprache aus dem Dropdown-Menü

Die Website unterstützt **24 Sprachen**, darunter Deutsch, Englisch, Französisch, Spanisch, Polnisch, Russisch, Türkisch, Chinesisch (Vereinfacht), Arabisch und viele mehr.

---

### 4.8 Theme wechseln

ts-website enthält **acht visuelle Themes**, zwischen denen jeder Besucher jederzeit wechseln kann. Das gewählte Theme wird in einem Cookie gespeichert und bleibt über Seitenreloads und Browser-Neustarts hinweg erhalten.

**So wechselst du das Theme:**

1. Klicke auf das **Palette-Symbol** (🎨) in der Navigationsleiste — es befindet sich zwischen dem Login-Button und der Sprachauswahl
2. Ein Dropdown erscheint mit allen verfügbaren Themes
3. Klicke auf einen Theme-Namen, um ihn sofort anzuwenden — kein Seitenreload erforderlich

**Verfügbare Themes:**

| Theme | Beschreibung |
|---|---|
| **Neon** | Dunkler Gaming-Look mit violettem Akzent — die Standardeinstellung |
| **Glass** | Das Neon-Design vor einem blaugrünen Hintergrund |
| **Dark** | Das klassische dunkle Lila/Pink-Design |
| **Light** | Aufgeräumtes helles Layout mit Indigo-Akzenten |
| **Acrylic** | Mattglas-Panels über einem Picsum-Hintergrundbild — Violett/Lila-Tönung |
| **Acrylic Midnight** | Gleicher Mattglas-Effekt — tiefblau/Cyan-Tönung |
| **Acrylic Ember** | Mattglas — warme Orange/Bernstein-Tönung |
| **Acrylic Forest** | Mattglas — kühle Grün/Smaragd-Tönung |

Die vier **Acrylic**-Themes verwenden ein fotografisches Hintergrundbild (zufällige Landschaft von [picsum.photos](https://picsum.photos)) mit einem halbtransparenten Blur auf allen Panels. Wenn ein Server-Admin ein eigenes Hintergrundbild für ein Theme hochgeladen hat (siehe [Abschnitt 5.8](#58-theme-hintergrundbilder)), wird dieses statt des Picsum-Fallbacks verwendet.

---

### 4.9 Eingebettete Medien & Datenschutz

ts-website verwendet **[Klaro](https://github.com/kiprotect/klaro)** als datenschutzfreundlichen Consent-Manager für eingebettete Drittanbieter-Medien. Dies betrifft Inhalte, die Admins auf der Regelseite, in FAQ-Antworten oder in News-Beiträgen einfügen — zum Beispiel ein YouTube-Tutorial oder ein Vimeo-Clip.

#### Was Besucher sehen

Beim ersten Aufruf einer Seite mit eingebettetem Video erscheint am unteren Bildschirmrand ein kurzer Hinweisbalken:

> *„Diese Seite bettet externe Medien (YouTube, Vimeo) ein. Bitte stimme zu, damit eingebettete Inhalte geladen werden dürfen."*

Besucher können:
- **Alle akzeptieren** — Video-Embeds laden sofort, die Entscheidung wird 365 Tage lang gespeichert
- **Lassen Sie mich wählen** — öffnet ein Einstellungsfenster, in dem YouTube und Vimeo einzeln ein- oder ausgeschaltet werden können
- **Ablehnen** — Embeds bleiben blockiert; an ihrer Stelle wird ein Platzhalter angezeigt

Die Einstellung wird im Cookie `tswebsite_klaro` gespeichert. Nach einmaliger Zustimmung spielen Videos auf allen Seiten normal ab — keine zweite Abfrage.

#### Technischer Hintergrund

Beim Rendern einer Seite schreibt der Server alle `<iframe src="https://www.youtube.com/...">` oder `<iframe src="https://vimeo.com/...">` in nutzergenerierten Inhalten so um, dass sie `data-src` statt `src` verwenden. Der Browser kontaktiert YouTube oder Vimeo also erst dann, wenn der Besucher ausdrücklich zugestimmt hat. Klaro tauscht `data-src` clientseitig wieder gegen `src` aus, sobald die Erlaubnis erteilt wurde.

Alle Klaro-Dateien (`klaro.js`, `klaro.min.css`) werden lokal aus `lib/klaro/0.7/` ausgeliefert — es werden keine externen CDN-Anfragen gestellt.

#### Unterstützte Dienste

| Dienst | Erkannte URLs |
|--------|--------------|
| YouTube | `youtube.com`, `youtube-nocookie.com`, `youtu.be` |
| Vimeo | `vimeo.com`, `player.vimeo.com` |

---

### 4.10 Spiele und „Wird gerade gespielt“

Die Seite **Spiele** zeigt die Spiele deiner Community, jedes mit eigener Unterseite. Die Startseite zeigt vier davon: gerade gespielte zuerst, die übrigen zufällig.

Ein Cover zeigt **Wird gerade gespielt** mit der Anzahl der Personen, solange jemand in einem TeamSpeak-Kanal dieses Spiels sitzt.

Auf der Spieleseite finden eine **Suchbox** und **Filterknöpfe** (Koop, Survival, MMO, Shooter, Rollenspiel, Strategie, Party & Karten, Free-to-Play) ein Spiel auch bei vielen Titeln. Zwei weitere Knöpfe, **Läuft gerade** und **Heute Bock**, erscheinen, wenn es etwas zu zeigen gibt. Mit der Taste `/` springst du in die Suche. Die Filter nutzen nur Genre und Gruppengröße, die du bei jedem Spiel einträgst, schreib dort also einfache Wörter wie „Survival, Koop“. Auf jeder Spieleseite zeigt eine Karte **Gerade dabei**, wer in einem TeamSpeak-Kanal dieses Spiels sitzt; ist niemand da, bleibt sie versteckt.

Wenn jemand auf dem TeamSpeak-Server ist, zeigt die Startseite unter *Gerade im TeamSpeak*, **wer in welchem Spiel sitzt**, und aktualisiert sich alle 20 Sekunden selbst. Ist niemand da, bleibt die Karte versteckt. Sie zeigt dieselben Namen wie der Server-Viewer.

Außerdem gibt es eine Seite für das **Impressum** und eine für die **Datenschutzerklärung**, beide samt Datenschutz-Einstellungen in der Fußzeile verlinkt. Die Datenschutzerklärung ist zunächst eine Vorlage: Lege `src/private/sql/datenschutz.html` mit deinem Text an.

### 4.11 Banner im TeamSpeak-Client

**Serverbanner.** `https://<deine-domain>/teamspeak-banner/` liefert ein Bild (960×240) mit dem Namen der Community, einem kurzen Spruch und der Zahl der Personen online. Es wird höchstens einmal pro Minute neu erzeugt. Trage diese Adresse in TeamSpeak als *Banner-Grafik-URL* des virtuellen Servers ein. Die Texte stehen in `src/teamspeak-banner/index.php`; dort änderst du sie.

**Kanalbanner.** Die Bilder liegen in `src/img/channel-banners/` (960×240) und werden je Kanal als *Kanalbanner-URL* eingetragen. Soweit uns bekannt, zeigen sie nur TeamSpeak 5 und 6 an; für den TeamSpeak-3-Client haben die Spiele-Kanäle zusätzlich ein Cover in der Beschreibung.

**Spiele.** Beim Speichern eines Spiels im Admin-Panel entstehen Bilder und Kanalbeschreibung aus seinen Texten und dem Titelbild. Ist *TeamSpeak-Kanal mit Banner anlegen* angehakt (bei neuen Spielen voreingestellt), bekommt ein Spiel ohne Kanal einen hinter den übrigen Spiele-Kanälen. Kanäle mit selbst gesetztem Banner oder eigener Beschreibung bleiben unangetastet. Wird ein Spiel gelöscht, bleibt sein Kanal bestehen; lösche ihn in TeamSpeak.

**Übrige Kanäle.** Ihre Titel und Sprüche stehen in `bin/channel-banners.php`; `php bin/channel-banners.php` zeichnet sie neu. Am TeamSpeak-Server ändert das nichts.

### 4.12 TeamSpeak-Themes zum Herunterladen

Die Seite `/teamspeak` bietet Client-Themes an und erklärt die Installation, warum die Community TeamSpeak statt Discord nutzt und was TeamSpeak 3 und 6 unterscheidet. Lege die Dateien in `src/downloads/teamspeak/` ab:

- `WSKG-Neon-TeamSpeak6.zip`
- `WSKG-Neon.ts3_style`

Der Menüpunkt erscheint, sobald eine davon dort liegt. Der Ordner gehört nicht zum Repository. Die Dateinamen stehen in `src/private/php/TeamSpeakThemes.php`, die Texte in `src/private/locales/*/frontend.po`.

---

### 4.13 Online-Statistik

Die Seite `/statistik` zeigt, wann am meisten los ist und was gespielt wird. Das Menü lautet **Spiele, Viewer, Statistik, Umfragen, Mehr**; die seltener genutzten Seiten stehen unter **Mehr**.

- **Wann die meisten da sind:** durchschnittlich online je Wochentag und Stunde, aus den letzten 8 Wochen.
- **Meistgespielt:** Spielerstunden je Spiel der letzten 4 Wochen, gemessen an den Spiele-Kanälen.
- **Wer wann da ist:** freiwillig. Eingeloggte klicken auf **Mitmachen**, um mit Namen erfasst zu werden, und nur Eingeloggte sehen die Namen. **Aussteigen und meine Daten löschen** entfernt alles sofort. Daten mit Namen werden 180 Tage gespeichert, die namenlosen Zahlen 730 Tage.

![Online-Statistik (Beispieldaten)](screenshots/stats-de.jpg)

![Wer wann da ist (Beispielnamen)](screenshots/stats-members-de.jpg)

Die Uhrzeiten gelten für die Zeitzone `Europe/Berlin`, sofern der Konfigurationswert `stats_timezone` keine andere nennt.

### 4.14 Umfragen

Die Seite `/abstimmungen` zeigt die Umfragen. Nach dem Einloggen hat jede TeamSpeak-Identität eine Stimme, die sich ändern lässt, solange die Umfrage läuft. Angezeigt wird nur die Zahl der Stimmen, nicht wer wofür gestimmt hat. Der Menüpunkt erscheint, sobald es eine Umfrage gibt. Das Anlegen steht in [5.15](#515-umfragen-verwalten).

![Umfragen (Beispieldaten)](screenshots/polls-de.jpg)

### 4.15 Wer hat Bock?

Eingeloggte drücken auf einer Spieleseite **Ich hab Bock**. Das gilt bis Mitternacht. Die Cover zeigen die Anzahl, und die Startseite fasst zusammen, worauf heute Leute Lust haben. Gäste sehen die Zahlen, Eingeloggte auch die Namen.

![Darauf haben heute Leute Bock (Beispielnamen)](screenshots/bock-de.jpg)

### 4.16 Benachrichtigungen und die App

Die **Glocke** in der Menüleiste führt zu `/benachrichtigungen`. Nach dem Einloggen:

1. **Auf diesem Gerät einschalten** klicken und Benachrichtigungen im Browser erlauben.
2. Mit **Test senden** prüfen, ob etwas ankommt.
3. Spiele ankreuzen und **Auswahl speichern** klicken.

Eine Nachricht kommt, wenn jemand eines dieser Spiele zu spielen beginnt (je Spiel höchstens alle 6 Stunden) oder mindestens zwei Leute darauf Bock haben (einmal am Tag). Über Spiele, bei denen du selbst schon dabei oder eingetragen bist, wirst du nicht benachrichtigt. Jede Person kann bis zu 10 Geräte anmelden.

![Benachrichtigungen (Beispieldaten)](screenshots/push-de.jpg)

**Als App:** Der Knopf **Als App installieren** auf der Startseite legt die Website unter ihrem Namen auf den Startbildschirm. Benachrichtigungen funktionieren dort wie im Browser.

### 4.17 Eigene Startseite wählen

Standardmäßig landet jeder auf der Übersicht. Wer lieber den Server-Viewer sieht, öffnet **Mehr → Meine Startseite → Viewer**. Danach führt die Adresse der Website direkt zum Viewer; **Übersicht** im selben Menü macht es rückgängig. Die Wahl steckt ein Jahr lang im Cookie `tswebsite_start` und gilt nur für diesen Browser: andere Besucher und die installierte App (sie öffnet immer den Viewer) bleiben unberührt.

---

## 5. Das Admin-Panel

Alles auf deiner Website stellst du im Browser ein: Inhalte, Spiele, Gruppen, Design und die TeamSpeak-Verbindung.

| Du willst … | Siehe |
|---|---|
| News, FAQ oder Regeln schreiben | [5.2](#52-news), [5.3](#53-faq-verwalten), [5.4](#54-regeleditor) |
| deine Spiele zeigen | [5.12](#512-spiele-verwalten) |
| deine Mitglieder fragen | [5.15](#515-umfragen-verwalten) |
| Mitglieder ihre Gruppen wählen lassen | [5.5](#55-gruppen-assigner-konfigurieren) |
| Einstellungen ändern | [5.7](#57-website-konfiguration) |
| das Aussehen ändern | [5.8](#58-theme-hintergrundbilder), [5.10](#510-favicon--site-icon-verwaltung), [5.11](#511-seo--social-media-einstellungen) |
| anderen Zugriff geben | [5.13](#513-rollen-und-zugriff) |

### 5.1 Zugang zum Admin-Panel

Melde dich auf der Website an und klicke auf **Admin**, oder öffne `http://deine-domain.de/admin/`. Du brauchst eine Rolle (siehe [Abschnitt 5.13](#513-rollen-und-zugriff)). Eine „403 Forbidden“-Seite heißt: Du bist nicht angemeldet, oder dein TeamSpeak-Account hat keine Rolle oder nicht die für diese Seite nötige.

Die Übersicht zeigt, wie viele Spiele, News und FAQ-Einträge es gibt, jeweils mit Knopf zum Verwalten; Admins sehen dort auch die Konfiguration.

![Admin-Übersicht](screenshots/admin-dashboard-de.jpg)

Die Leiste oben führt in jeden Bereich. Dort sind auch die **Sprachwahl** des Admin-Bereichs, der Knopf **Tour** (siehe [Abschnitt 5.14](#514-geführte-tour-und-hilfetexte)) und **Zur Website**.

---

### 5.2 News

Ankündigungen für die Startseite. Die Liste zeigt ID, Titel, Erstellungs- und Änderungsdatum; der Stift bearbeitet einen Artikel, der rote Papierkorb löscht ihn nach einer Rückfrage.

![Liste der News](screenshots/admin-news-de.jpg)

**Neuer Artikel:** auf **Neuer Artikel** klicken, **Titel** und **Inhalt** ausfüllen (beides Pflicht) und **Speichern**. Er steht sofort auf der Startseite.

![Formular für einen neuen Artikel](screenshots/admin-news-edit-de.jpg)

#### Der Texteditor

News, FAQ, Regeln, Impressum und Spielbeschreibungen nutzen denselben Editor:

| Knöpfe | Wirkung |
|---|---|
| Pfeile | Rückgängig und wiederholen |
| **F** *K* U S `</>` | Fett, kursiv, unterstrichen, durchgestrichen, Code |
| H1 H2 H3 | Überschriften |
| Listen | Aufzählung oder nummerierte Liste |
| Kette | Markierung zum Link machen; leere Adresse entfernt ihn |
| Bild | Bild hochladen und einfügen |
| Video | YouTube- oder Vimeo-Video einbetten, mit datenschutzfreundlichem Vorschaubild |
| `</>` (rechts) | HTML-Quelltext bearbeiten |
| Roter Papierkorb | **Vorsicht:** löscht *alle* hochgeladenen Bilder auf dem Server, auch Titelbilder von Spielen. Nur für Admins. |

---

### 5.3 FAQ verwalten

Fragen und Antworten für die öffentliche FAQ-Seite, sortiert in der Reihenfolge, in der sie angelegt wurden.

![Liste der FAQ-Einträge mit Kontakt-Link](screenshots/admin-faq-de.jpg)

- **Neuer FAQ-Eintrag:** **Frage** und **Antwort** ausfüllen, dann **Speichern**
- **Stift / roter Papierkorb:** Eintrag bearbeiten oder löschen
- **FAQ-Einstellungen:** `faq_contact_url` ist das Ziel des Kontakt-Links auf der FAQ-Seite, eine Webadresse oder `mailto:`

![Formular für einen neuen FAQ-Eintrag](screenshots/admin-faq-edit-de.jpg)

---

### 5.4 Regeleditor

Ein Text für die öffentliche Regelseite. Im [Editor](#der-texteditor) schreiben und auf **Speichern** klicken; die Änderung gilt sofort.

![Regeleditor](screenshots/admin-rules-de.jpg)

---

### 5.5 Gruppen-Assigner konfigurieren

Auf der Assigner-Seite geben sich Mitglieder selbst Servergruppen. Du bestimmst, welche, sortiert in Kategorien wie „Land“ oder „Spiel“.

![Assigner-Konfiguration](screenshots/admin-assigner-de.jpg)

**Allgemeine Einstellungen**

| Einstellung | Bedeutung |
|---|---|
| **Cooldown (Sekunden)** | Wartezeit, bis ein Mitglied seine Gruppen wieder ändern darf; 0 = keine |
| **Erforderliche Servergruppen** | Nur Mitglieder dieser Gruppen dürfen den Assigner nutzen; nichts angehakt = alle |

**Kategorien:** auf **Kategorie hinzufügen** klicken und festlegen:

- **Name** der Kategorie
- **Maximale Auswahl**: wie viele ihrer Gruppen ein Mitglied haben darf (1 bis 50)
- **Icon** aus einer Liste
- **Servergruppen der Kategorie**: nur angehakte Gruppen werden angeboten

Die Pfeile verschieben eine Kategorie, der Papierkorb entfernt sie. Gespeichert wird erst mit **Speichern**.

> Nimm niemals Admin- oder Moderatorgruppen in eine Kategorie auf.

---

### 5.6 Impressum / Rechtliche Hinweise

Viele Länder verlangen ein Impressum. Öffne **Konfiguration → Impressum bearbeiten**.

![Impressum-Einstellungen (Beispieldaten)](screenshots/admin-imprint-de.jpg)

| Einstellung | Bedeutung |
|---|---|
| **Impressum aktiv** | Zeigt den Link zum Impressum in der Fußzeile |
| **URL** | `imprint.php` öffnet die eingebaute Seite; eine externe Adresse geht auch |
| **Inhalt** | Text der eingebauten Seite |

Die Adresse im Bild ist ein Beispiel.

---

### 5.7 Website-Konfiguration

**Konfiguration** führt zu allen Einstellungsseiten. Einstellungen ohne eigene Seite stehen dort mit ihrem Rohwert; **Alle Einstellungen speichern** übernimmt sie.

![Übersicht der Konfiguration](screenshots/admin-config-de.jpg)

#### Allgemeine Einstellungen

![Allgemeine Einstellungen](screenshots/admin-general-de.jpg)

| Einstellung | Bedeutung |
|---|---|
| **TS-Servername (Anzeige)** | Erscheint statt der IP-Adresse in Seitenleiste und Login-Dialog, auch in Browser-Tab und Fußzeile |
| **Website-Titel (Navbar)** | Schriftzug oben links in der Navigation |
| **Basis-URL** | Vollständige Adresse der Website, z. B. `https://example.com` |
| **Login: Client anstupsen** | Stupst den TeamSpeak-Client beim Login-Versuch an |
| **Zeitzone** | PHP-Zeitzone, z. B. `Europe/Berlin` |
| **Cloudflare aktiv** | Nur, wenn die Website hinter Cloudflare läuft |
| **FAQ-Kontaktlink** | Derselbe Wert wie in den FAQ-Einstellungen |

Auf der Seite liegen außerdem die [Icon-Synchronisation](#59-manuelle-teamspeak-icon-synchronisation) sowie [Favicon und Site-Icon](#510-favicon--site-icon-verwaltung).

#### Admin-Status-Widget

Ein Kasten auf der Website, der zeigt, wer aus deinem Team online ist.

![Einstellungen des Admin-Status-Widgets](screenshots/admin-adminstatus-de.jpg)

| Einstellung | Bedeutung |
|---|---|
| **Widget aktiviert** | Zeigt den Kasten |
| **Offline-Nutzer ausblenden** | Listet nur, wer online ist |
| **Offline standardmäßig eingeklappt** | Offline-Einträge erscheinen erst nach einem Klick |
| **Anzeigemodus** | Gruppiert, gruppiert ohne leere Gruppen, Liste, oder Liste mit Online-Nutzern zuerst |
| **Anzuzeigende Servergruppen** | Wessen Mitglieder erscheinen |
| **Ignorierte Nutzer** | Angehakte Personen fehlen im Kasten. Erst die Gruppen speichern, dann füllt sich die Liste. |

#### Cache-Zeiten

Wie lange Daten vom TeamSpeak-Server wiederverwendet werden, in Sekunden. Kleine Werte sind aktueller, belasten den Server aber stärker.

![Cache-Zeiten](screenshots/admin-cache-de.jpg)

Je einen Wert gibt es für Server-Info, Client-Liste, Channel-Liste, Servergruppen, Channel-Gruppen, Ban-Liste, Admin-Status, Server-Icons, Sprachen und Login-Codes.

#### Online-Rekord

Die höchste Zahl gleichzeitig verbundener Spieler mit Datum und Uhrzeit. Er wird automatisch fortgeschrieben; hier kannst du ihn korrigieren oder zurücksetzen.

![Online-Rekord](screenshots/admin-onlinerecord-de.jpg)

#### Channel-Viewer

Angehakte Channels fehlen im öffentlichen Channel-Baum. Der Haken im Tabellenkopf wählt alle auf einmal. Channels mit Passwort sind ohnehin ausgeblendet.

![Versteckte Channels des Viewers](screenshots/admin-viewer-de.jpg)

#### TeamSpeak-Verbindung

Vorher ist eine Warnung zu bestätigen: Falsche Werte trennen die Website vom Server.

![Einstellungen der TeamSpeak-Verbindung (Beispieldaten)](screenshots/admin-query-de.jpg)

| Einstellung | Bedeutung |
|---|---|
| **Serveradresse** | IP oder Hostname des TeamSpeak-Servers |
| **ServerQuery-Port** | Meist 10011 |
| **ServerQuery-Benutzername / -Passwort** | Query-Konto der Website |
| **Anzeigename im Query** | Name, unter dem sich die Website verbindet |
| **Öffentliche Server-IP** | Adresse für die Verbinden-Links |
| **TeamSpeak-Voice-Port** | Meist 9987 |

---

### 5.8 Theme-Hintergrundbilder

Unter **Themes** bekommt jedes Design ein eigenes Hintergrundbild: Neon, Glass, Dark, Light und die vier Acrylic-Varianten.

![Theme-Hintergründe](screenshots/admin-themes-de.jpg)

1. Auf der Karte des Themes eine JPEG-, PNG- oder WebP-Datei wählen (höchstens 8 MB)
2. Auf **Hochladen** klicken. Das Bild wird auf 1920 px Breite skaliert.

Das Etikett auf jeder Karte zeigt den Stand: eigenes Bild, Picsum-Ersatz (ein zufälliges Picsum-Foto) oder nur eigenes Bild (Neon und Dark haben ohne dein Bild einen einfarbigen Hintergrund). **Entfernen** stellt den Standard wieder her. Änderungen gelten sofort.

---

### 5.9 Manuelle TeamSpeak-Icon-Synchronisation

Neue Icons auf dem TeamSpeak-Server erscheinen manchmal verzögert. Sofort laden: **Konfiguration → Allgemeine Einstellungen**, Bereich **TeamSpeak Channel- & Gruppen-Icons**, Knopf **Icons vom Server synchronisieren**.

---

### 5.10 Favicon & Site-Icon Verwaltung

Auf derselben Seite unter **Favicon & Site-Icon**:

- **Favicon:** PNG, JPEG, WebP oder ICO; die Größen 16×16 und 32×32 werden erzeugt
- **Site-Icon:** größeres Logo für den Startbildschirm (Apple Touch Icon), zugleich Logo in der Navigationsleiste
- **Löschen** stellt das Standard-Icon wieder her

---

### 5.11 SEO & Social Media Einstellungen

**Konfiguration → SEO & Social Media** legt fest, wie die Website in Suchmaschinen und beim Teilen aussieht.

![SEO- und Social-Media-Einstellungen](screenshots/admin-seo-de.jpg)

| Einstellung | Bedeutung |
|---|---|
| **Vorschaubild (OG:Image)** | Bild beim Teilen, auf 1200×630 px zugeschnitten; **Löschen** entfernt es |
| **Social-Media Titel (OG:Title)** | Titel beim Teilen; leer = Website-Titel |
| **Meta-Beschreibung** | Kurzer Text für Suchmaschinen, etwa 150–160 Zeichen |

---

### 5.12 Spiele verwalten

Klicke auf **Spiele**. Die Liste zeigt Reihenfolge, Name und Genre; ausgeblendete Spiele sind markiert. Der Stift bearbeitet ein Spiel, der rote Papierkorb löscht es samt Screenshots. Sein TeamSpeak-Kanal bleibt.

![Spieleliste](screenshots/admin-games-de.jpg)

Ein Spiel hat Name (Pflicht), Genre, Gruppengröße, Kurztext, Beschreibung, Titelbild, Farbe, Symbol (Font Awesome 5), Website und Reihenfolge. Kleinere Zahlen stehen weiter vorn. Ohne den Haken **Auf der Website anzeigen** ist das Spiel ausgeblendet, aber nicht gelöscht.

![Formular für ein neues Spiel mit Hilfetext](screenshots/admin-game-form-de.jpg)

**TeamSpeak-Kanäle:** Hier legst du fest, wann das Cover „Wird gerade gespielt“ zeigt. Unterkanäle zählen mit, und Kanäle, die wie das Spiel heißen, zählen automatisch. Ein Eintrag, etwa „Just Chatting“, kann alle Kanäle ohne eigenes Spiel auffangen; Ausnahmen wie AFK-Kanäle lassen sich dort ausnehmen.

Mit dem Haken **TeamSpeak-Kanal mit Banner anlegen** (bei neuen Spielen gesetzt) entsteht beim Speichern eines Spiels ohne Kanal auch ein Kanal samt Banner (siehe [Abschnitt 4.11](#411-banner-im-teamspeak-client)).

**Screenshots:** Ein gespeichertes Spiel nimmt mehrere Bilder auf einmal an; jedes hat einen eigenen Löschknopf.

![Screenshots eines Spiels](screenshots/admin-game-media-de.jpg)

**Texte in mehreren Sprachen:** Öffne ein gespeichertes Spiel und wähle unter **Übersetzungen** eine Sprache; grün heißt: schon vorhanden. Übersetzen kannst du Genre, Gruppengröße, Kurztext und Beschreibung; der Name bleibt. Unter jedem Feld steht das Original. Wer die Originalsprache nutzt, sieht dein Original, alle anderen ihre Sprache, sonst Englisch, sonst das Original. Die Originalsprache ist standardmäßig Deutsch; ändern kannst du das mit `php tsw.phar config:set content_language en`.

![Übersetzung eines Spiels ins Englische](screenshots/admin-game-translate-de.jpg)

---

### 5.13 Rollen und Zugriff

| Rolle | Darf |
|---|---|
| **Admin** | Alles, auch Einstellungen und Rollen |
| **Redakteur** | News, FAQ, Spiele und Umfragen |

Vergeben wird eine Rolle unter **Konfiguration → Rollen und Zugriff verwalten**:

- **An eine Person:** Client-Datenbank-ID eintragen oder jemanden wählen, der online ist, Rolle wählen, **Hinzufügen**. Der Papierkorb nimmt den Zugriff wieder weg.
- **An eine TeamSpeak-Servergruppe:** die Gruppe unter Admin oder Redakteur anhaken.

Den **Zugang zum Video im Viewer** stellst du auf derselben Seite ein, sobald Video [eingerichtet](#37-video-einrichten-optional) ist.

Die Standard-Gastgruppe steht nicht zur Wahl, und den eigenen Admin-Zugriff kannst du dir nicht entziehen.

![Rollen und Zugriff (Beispielnamen)](screenshots/admin-roles-de.jpg)

> **Gib die Redakteur-Rolle nur an Vertrauenspersonen.** Texte in News, FAQ und Spielen werden mit HTML ungefiltert ausgegeben; ein Redakteur könnte also ein Skript einbauen, das in der Sitzung eines Admins läuft.

---

### 5.14 Geführte Tour und Hilfetexte

Die Admin-Übersicht startet beim ersten Besuch eine kurze Tour; der Knopf **Tour** wiederholt sie. Spieleliste und Spieleformular haben eigene Touren. Außerdem zeigt jeder Knopf und jede Option beim Überfahren oder bei Tastaturfokus einen Hilfetext. Beides gibt es auf Deutsch und Englisch.

![Geführte Tour auf der Übersicht](screenshots/admin-tour-de.jpg)

Ein neues Bedienelement braucht eine Regel in `src/admin/_help.php` und einen Text `ADMIN_HELP_…` in beiden `admin.po`-Dateien. Die Schritte der Tour stehen in `adminTour()` in `src/admin/_layout.php`.

---

### 5.15 Umfragen verwalten

Admins und Redakteure öffnen im Admin-Menü **Umfragen**.

1. Die **Frage** eingeben.
2. Die **Antworten** eingeben, eine pro Zeile, 2 bis 12.
3. Wahlweise ein **Ende** festlegen und ob mehrere Antworten angekreuzt werden dürfen.
4. **Umfrage starten** klicken.

Die Liste darunter zeigt die Stimmen. Eine Umfrage lässt sich beenden, wieder öffnen und löschen. Die Antworten sind nachträglich nicht änderbar; lösche die Umfrage und lege eine neue an.

![Umfragen verwalten (Beispieldaten)](screenshots/admin-polls-de.jpg)

---

## 6. Fehlerbehebung

### „Ich sehe rohen Text wie LOGIN_CONFIRMATION_CODE statt einer echten Meldung"

Das bedeutet, dass ein Übersetzungsschlüssel für deine gewählte Sprache fehlt. Die Website konnte den übersetzten Text nicht finden und hat stattdessen den internen Schlüsselnamen angezeigt.

**Lösung:** Dies ist ein Software-Problem. Prüfe, ob die Übersetzungsdatei deiner Sprache vollständig ist. Falls du eine kürzlich hinzugefügte Sprache verwendest oder die Sprachdateien angepasst hast, vergleiche mit der englischen Datei (`en/frontend.po`) und ergänze die fehlenden Einträge.

### „Der Anmelde-Poke kommt nie an"

- Stelle sicher, dass du beim Anmeldeversuch **mit dem TeamSpeak-Server verbunden** bist
- Prüfe, ob dein TeamSpeak-Nickname exakt korrekt eingegeben ist (Groß-/Kleinschreibung beachten)
- Warte mindestens **2 Minuten** zwischen Versuchen — es gibt eine eingebaute Abklingzeit, um Spam zu verhindern
- Prüfe, ob TeamSpeak-**Poke-Benachrichtigungen** in deinem Client aktiviert sind (Rechtsklick auf den Servernamen → Bearbeiten → Benachrichtigungen)

### „Das gespeicherte Impressum / die Regeln / die News werden nicht angezeigt"

- Leere den Website-Cache: `php tsw.phar cache:clear`
- Warte einige Sekunden und lade die Seite neu
- Falls das Problem anhält, prüfe, ob deine Datenbankverbindung korrekt funktioniert

### „Das Admin-Panel zeigt 403 Forbidden“

- Melde dich zuerst mit deinem TeamSpeak-Account an
- Prüfe, welche Rolle der Account hat: `php tsw.phar admin:list` und `php tsw.phar admin:online`
- Redakteure erreichen nur News, FAQ und Spiele
- Zugriff wieder geben: `php tsw.phar admin:add <id> --role=admin`

### „Der Serverstatus kann nicht abgerufen werden: you are banned“

Nach fehlgeschlagenen Query-Anmeldungen sperrt TeamSpeak die Adresse für einige Minuten. Warte die in der Meldung genannte Zeit ab, prüfe dann den Query-Zugang mit `php tsw.phar config:get query_username` und setze das Passwort mit `php tsw.phar config:set query_password` neu.

### „Die Website zeigt veraltete Daten / gecachten Inhalt"

Führe folgendes im Terminal aus:

```bash
php tsw.phar cache:clear
```

Dadurch werden alle gecachten Seiten und Daten entfernt. Beim nächsten Seitenaufruf werden frische Daten vom TeamSpeak-Server und der Datenbank abgerufen.

### „Der Server-Viewer zeigt nichts / alle Kanäle sind leer"

- Dein TeamSpeak-Server könnte offline oder vom Webserver aus nicht erreichbar sein
- TeamSpeak 3.15 oder neuer: ServerQuery ist aus, bis du es [einschaltest](#teamspeak)
- Prüfe, ob die ServerQuery-Zugangsdaten in deiner Konfiguration korrekt sind
- Stelle sicher, dass der ServerQuery-Port des TeamSpeak-Servers (Standard: `10011`) vom Webserver aus erreichbar ist
- Prüfe das Fehlerprotokoll deines Webservers auf Verbindungsfehler

### „Die Statistik bleibt leer“

Der Cronjob aus [3.6](#36-der-cronjob) fehlt oder erreicht TeamSpeak nicht. Starte `php src/private/cron/stats.php` als Webserver-Benutzer und lies die Ausgabe.

### „Benachrichtigungen kommen nicht an“

- Auf der Benachrichtigungsseite **Test senden** drücken.
- Prüfen, ob Browser und Betriebssystem der Website Benachrichtigungen erlauben.
- Spiele müssen angekreuzt **und gespeichert** sein.
- Meldungen zu Spielen brauchen den Cronjob ([3.6](#36-der-cronjob)). Fehler stehen in `src/private/cache/push.log`.

### „Das Video verbindet sich nicht“

- **Im Viewer ist gar kein Video zu sehen:** Es ist nicht [eingerichtet](#37-video-einrichten-optional), oder `src/private/livekit.json` fehlt oder ist für PHP nicht lesbar.
- **Die passende Servergruppe fehlt:** Hake sie unter **Rollen und Zugriff verwalten** an. Eine neu vergebene Gruppe zählt nach höchstens einer Minute.
- **Die Verbindung schlägt fehl:** Prüfe `systemctl status livekit` und ob 7881/tcp und 7882/udp offen sind, auch bei deinem Anbieter. Der Raum kann auch voll sein.
- **Die Kamera geht nicht an:** Die Website muss über `https://` laufen, der Browser muss die Kamera benutzen dürfen, und kein anderes Programm darf sie verwenden.
- **Du hörst niemanden:** Die Stimmen laufen nur über das TeamSpeak-Programm.

### „Ich bekomme einen 500 Internal Server Error"

- Aktiviere vorübergehend die PHP-Fehlerausgabe und lade die Seite neu, um die tatsächliche Fehlermeldung zu sehen
- Prüfe das Apache-Fehlerprotokoll: normalerweise unter `/var/log/apache2/error.log` zu finden
- Häufige Ursachen: fehlende Composer-Pakete (führe erneut `composer install` in `src/` aus), falsche Dateiberechtigungen oder ein Datenbankverbindungsfehler

---

## 7. Sicherheitshinweise

- **Gib niemals deine ServerQuery-Zugangsdaten weiter.** Wer ServerQuery-Zugang hat, kann deinen TeamSpeak-Server steuern. Nimm für die Website nicht `serveradmin`.
- **Liefere nur `src/` aus.** `src/private/` schützen die mitgelieferten `.htaccess`-Regeln; prüfe, dass dein Webserver sie beachtet.
- **Lasse `INSTALLER_LOCK` und `SETUP_LOCK` an ihrem Platz.**
- **Schütze deine Sicherungen.** Sie und `.reset-profile.json` enthalten Passwörter.
- **Hüte `src/private/push-vapid.pem`.** Mit diesem Schlüssel werden die Benachrichtigungen signiert. Er entsteht von selbst, steckt in `tsw.phar backup` und gehört nie in ein Repository. Mit einem neuen Schlüssel müssen alle die Benachrichtigungen neu einschalten.
- **Hüte `src/private/livekit.json`.** Darin steht der Schlüssel zum Medienserver für das Video; die Datei steckt in `tsw.phar backup`. Einen neuen Schlüssel bekommst du, wenn du `bin/install-livekit.sh` noch einmal startest.
- **Ergänze deine Datenschutzerklärung.** Statistik, Umfragen, „Wer hat Bock?“ und Benachrichtigungen speichern persönliche Daten; die Nachrichten laufen über den Push-Dienst des Browser-Herstellers (zum Beispiel Google, Mozilla, Apple oder Microsoft).
- **Vertraue deinen Redakteuren** (siehe [Abschnitt 5.13](#513-rollen-und-zugriff)).
- **Halte deine Software aktuell** (siehe [Abschnitt 3.5](#35-aktualisieren)).
- **Alle Assets (JavaScript, CSS) werden lokal bereitgestellt** — es werden keine Daten an externe CDNs gesendet.

---

*Dokumentation für ts-website v3.0. Originalsoftware von [Wruczek](https://github.com/Wruczek/ts-website), Fork und Erweiterungen von [nodedropweb](https://github.com/nodedropweb).*
