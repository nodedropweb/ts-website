# ts-website — Benutzer- und Administratordokumentation

![Startseite von ts-website](screenshots/home.png)

**Version:** 3.0 · **Sprache:** Deutsch  
*🇬🇧 [English version](../README.md) · 🎮 [Installation für Gamer erklärt](../README.de.md)*

---

## Screenshots

| Spiele | Server-Viewer |
|---|---|
| ![Spiele](screenshots/games-wide.jpg) | ![Server-Viewer](screenshots/viewer-wide.jpg) |

**Auf dem Handy**

<img src="screenshots/games-narrow.jpg" alt="Spiele, Auf dem Handy" width="270"> <img src="screenshots/viewer-narrow.jpg" alt="Server-Viewer, Auf dem Handy" width="270">

---

## Inhaltsverzeichnis

1. [Was ist ts-website?](#1-was-ist-ts-website)
   - 1.1 [Warum dieser Fork existiert](#11-warum-dieser-fork-existiert)
   - 1.2 [Vergleich mit dem Original](#12-vergleich-mit-dem-original)
2. [Was du vor dem Start brauchst](#2-was-du-vor-dem-start-brauchst)
3. [Installation](#3-installation)
   - 3.1 [Dateien holen](#31-dateien-holen)
   - 3.2 [Den Web-Installer ausführen](#32-den-web-installer-ausführen)
   - 3.3 [Erstes Adminprofil einrichten](#33-erstes-adminprofil-einrichten)
   - 3.4 [Das Kommandozeilenwerkzeug tsw.phar](#34-das-kommandozeilenwerkzeug-tswphar)
   - 3.5 [Aktualisieren](#35-aktualisieren)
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

## 2. Was du vor dem Start brauchst

Bevor du ts-website installierst, stelle sicher, dass Folgendes vorhanden ist. Falls du den Server nicht selbst verwaltest, frag deinen Hosting-Anbieter oder Server-Administrator.

| Anforderung | Details |
|---|---|
| **Webserver** | Apache 2.4 oder neuer, mit aktiviertem `mod_rewrite` |
| **PHP** | Version 8.4 oder neuer |
| **PHP-Erweiterungen** | `pdo_mysql`, `mysqli`, `mbstring`, `json`, `ctype`, `tokenizer`, `curl` |
| **Datenbank** | MariaDB 10.5+ oder MySQL 8.0+ |
| **Composer** | PHP-Paketverwaltung (zum Installieren der Abhängigkeiten) |
| **TeamSpeak-3-Server** | Version 3.10.0 oder neuer, mit ServerQuery-Zugang |
| **TeamSpeak-ServerQuery-Login** | Einen Query-Benutzernamen und ein Passwort mit mindestens Leserechten |
| **SSH- oder Terminalzugang** | Wird für Composer und das Werkzeug `tsw.phar` benötigt |

**Was ist ServerQuery?**  
TeamSpeak 3 verfügt über eine eingebaute Fernverwaltungsschnittstelle namens „ServerQuery". Sie erlaubt externen Programmen (wie ts-website), Informationen vom Server abzufragen und Befehle zu senden. Die ServerQuery-Zugangsdaten werden in der TeamSpeak-Server-Konfiguration oder über die TS3-Verwaltungswerkzeuge festgelegt.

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
| `backup [--without-media]` | Datenbank, Einstellungen und Uploads nach `backups/` sichern |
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

Die Seite **Spiele** zeigt die Spiele deiner Community, jedes mit eigener Unterseite. Die Startseite zeigt fünf davon: gerade gespielte zuerst, die übrigen zufällig.

Ein Cover zeigt **Wird gerade gespielt** mit der Anzahl der Personen, solange jemand in einem TeamSpeak-Kanal dieses Spiels sitzt.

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

## 5. Das Admin-Panel

### 5.1 Zugang zum Admin-Panel

Melde dich auf der Website an und klicke auf **Admin**, oder öffne `http://deine-domain.de/admin/`. Du brauchst eine Rolle (siehe [Abschnitt 5.13](#513-rollen-und-zugriff)). Eine „403 Forbidden“-Seite heißt: Du bist nicht angemeldet, oder dein TeamSpeak-Account hat keine Rolle oder nicht die für diese Seite nötige.

---

### 5.2 News

Der Bereich **News** ermöglicht es dir, Ankündigungen und Updates für deine Community zu veröffentlichen.

**Einen neuen News-Beitrag erstellen:**

1. Klicke im Admin-Panel auf **News**
2. Klicke auf **Neuer Beitrag** (oder die entsprechende Schaltfläche)
3. Gib einen **Titel** und den **Inhalt** deines Beitrags ein
4. Klicke auf **Speichern**

Der Beitrag erscheint sofort auf der Startseite der Website.

**Einen Beitrag bearbeiten oder löschen:**

Klicke auf das Bearbeitungs-Symbol (Stift) oder das Lösch-Symbol (Mülleimer) neben einem vorhandenen Beitrag in der Liste.

News-Beiträge nutzen einen modernen Rich-Text-Editor (Lexical) mit Textformatierung, Bild-Uploads, YouTube/Vimeo-Einbettungen (inkl. privatsphäre-freundlichen Thumbnails) sowie einem HTML-Quellcode-Modus (CodeMirror).

---

### 5.3 FAQ verwalten

Der Bereich **FAQ** ermöglicht die Verwaltung einer Liste häufig gestellter Fragen, die auf der öffentlichen FAQ-Seite erscheinen.
Dort findest du auch allgemeine FAQ-Einstellungen wie die Kontakt-URL.

**Einen neuen FAQ-Eintrag hinzufügen:**

1. Klicke in der Admin-Navigation auf **FAQ**
2. Klicke auf **Frage hinzufügen**
3. Gib die **Frage** und die **Antwort** ein
4. Klicke auf **Speichern**

**Fragen neu anordnen:** Ziehe die Einträge per Drag-and-Drop in der Liste (falls unterstützt), oder bearbeite deren Reihenfolgennummern.

**Bearbeiten oder löschen:** Klicke auf die entsprechenden Symbole neben jedem Eintrag.

---

### 5.4 Regeleditor

Der **Regeleditor** ermöglicht es dir, die Regeln deiner Community zu schreiben und zu aktualisieren. Die Regeln werden öffentlich auf der Regelseite angezeigt.

Der Editor unterstützt grundlegende Textformatierung. Schreibe deine Regeln in das Textfeld und klicke auf **Speichern**. Die Änderung tritt sofort in Kraft.

---

### 5.5 Gruppen-Assigner konfigurieren

Der Admin-Bereich **Gruppen-Assigner** ermöglicht es dir zu steuern, welche TeamSpeak-Servergruppen sich Community-Mitglieder selbst zuweisen können.

**Eine Gruppe für die Selbstzuweisung aktivieren:**

1. Klicke in der Admin-Navigation auf **Assigner**
2. Du siehst eine Liste aller Servergruppen von deinem TeamSpeak-Server
3. Aktiviere oder deaktiviere den Schalter neben einer Gruppe, um sie im öffentlichen Gruppen-Assigner verfügbar zu machen (oder nicht)

Nur Gruppen, die du ausdrücklich aktivierst, sind für Nutzer auf der Assigner-Seite sichtbar. Gruppen, die du nicht aktivierst (einschließlich Admin-Gruppen), werden dort niemals angezeigt.

**Anwendungsbeispiele:**

- Eine Gruppe „Spiel: Minecraft", der Spieler sich selbst hinzufügen können
- Eine Gruppe „Benachrichtigungen: Events" als Opt-in für Veranstaltungsankündigungen
- Eine Gruppe „Sprache: Deutsch" zur Selbstsortierung

---

### 5.6 Impressum / Rechtliche Hinweise

In vielen Ländern (insbesondere in der EU) sind Websites gesetzlich dazu verpflichtet, ein Impressum mit Kontaktinformationen anzuzeigen. Der Bereich **Impressum** ermöglicht die Verwaltung dieser Informationen.

**Das Impressum konfigurieren:**

1. Klicke auf den entsprechenden Link im Admin-Panel
2. Navigiere zu **Impressum bearbeiten**
3. **Impressum aktivieren:** Schalte dies ein, wenn du ein rechtliches Impressum anzeigen musst
4. **Impressum-URL:** Gib die Webadresse deiner vollständigen Impressumsseite ein (das kann eine externe Seite sein, z. B. auf deiner persönlichen Website)
5. **Impressum-Inhalt:** Gib den Text ein, der angezeigt werden soll (wenn das Impressum direkt eingebettet statt als Link angezeigt wird)
6. Klicke auf **Speichern**

Wenn das Impressum aktiviert ist, erscheint im Footer der Website ein Link mit der Bezeichnung **„Impressum"** (oder die übersetzte Entsprechung in der Sprache des Besuchers).

---

### 5.7 Website-Konfiguration

Der Bereich **Konfiguration** enthält allgemeine Einstellungen für deine Website.

Häufige Einstellungen:

| Einstellung | Beschreibung |
|---|---|
| **Website-Titel** | Der Name, der im Browser-Tab und im Seitentitel angezeigt wird |
| **Navigations-Markenname** | Der Name oben links in der Navigationsleiste |
| **TeamSpeak-Server-Adresse** | Die Adresse, die Spieler zum Verbinden nutzen (wird auf der Viewer-Seite angezeigt) |
| **News aktiviert** | News-Bereich ein- oder ausblenden |
| **Bans aktiviert** | Öffentliche Banliste ein- oder ausblenden |
| **Assigner aktiviert** | Gruppen-Assigner ein- oder ausblenden |

Nach dem Ändern einer Einstellung auf **Speichern** klicken. Die meisten Änderungen wirken sofort; falls sich etwas nicht aktualisiert, versuche den Cache zu leeren mit `php tsw.phar cache:clear`.

---

### 5.8 Theme-Hintergrundbilder

Die vier **Acrylic**-Themes unterstützen jeweils ein eigenes Hintergrundbild, das das Standard-Picsum-Foto ersetzt. Die Verwaltung erfolgt im Bereich **Themes** des Admin-Panels.

**So lädst du ein eigenes Hintergrundbild hoch:**

1. Öffne das Admin-Panel und klicke auf **Themes** in der Navigationsleiste
2. Du siehst vier Karten — eine für jede Acrylic-Theme-Variante
3. Jede Karte zeigt das aktuelle Hintergrundbild (oder einen Platzhalter, wenn noch keines hochgeladen wurde)
4. Klicke auf **Durchsuchen** (bzw. **Choose image…**) auf der Karte des gewünschten Themes
5. Wähle eine JPEG-, PNG- oder WebP-Datei von deinem Computer aus (maximal 8 MB)
6. Klicke auf **Upload**
7. Das Bild wird automatisch auf maximal 1920 Pixel Breite skaliert und als JPEG auf dem Server gespeichert
8. Die Seite lädt neu und zeigt eine Vorschau des hochgeladenen Bildes

**Badge-Anzeigen:**

- **Custom image** (grün) — für dieses Theme wurde ein eigenes Bild hochgeladen
- **Picsum fallback** (grau) — kein eigenes Bild vorhanden; das Theme verwendet ein zufälliges Picsum-Foto

**So entfernst du ein eigenes Bild:**

Klicke auf den **Remove**-Button (rot, Papierkorb-Symbol) auf der Theme-Karte. Das Theme kehrt sofort zum Picsum-Fallback zurück.

> **Hinweis:** Änderungen an Hintergrundbildern wirken sofort für alle Besucher — es muss kein Cache geleert werden.

---

### 5.9 Manuelle TeamSpeak-Icon-Synchronisation

Wenn du Icons auf deinem TeamSpeak-Server hinzufügst oder änderst (z. B. für neue Servergruppen), zeigt die Website aufgrund des Cachings unter Umständen noch die alten oder gar keine Icons an. Du kannst eine Synchronisation manuell erzwingen, um den lokalen Icon-Cache zu aktualisieren:

1. Navigiere im Admin-Bereich zu **Konfiguration -> Allgemeine Einstellungen**
2. Scrolle nach unten zum Bereich **TeamSpeak Channel- & Gruppen-Icons**
3. Klicke auf die Schaltfläche **Icons vom Server synchronisieren**

Die Website lädt sofort alle fehlenden oder aktualisierten Icons vom TeamSpeak-Server herunter. Nach Abschluss des Vorgangs erscheint eine Erfolgsmeldung.

---

### 5.10 Favicon & Site-Icon Verwaltung

Du kannst die Icons anpassen, die im Browser-Tab und auf mobilen Startbildschirmen angezeigt werden:

1. Navigiere im Admin-Bereich zu **Konfiguration -> Allgemeine Einstellungen**
2. Scrolle zum Bereich **Favicon & Site-Icon**
3. **Favicon**: Lade ein Bild hoch (PNG, JPEG, WebP oder ICO). Das System generiert automatisch die erforderlichen Größen 16x16 und 32x32.
4. **Site-Icon**: Lade ein größeres Logo hoch (Apple Touch Icon). Dieses Icon wird auch als **Hauptlogo in der Navigationsleiste** verwendet.
5. Nutze die Schaltfläche **Löschen** neben jedem Icon, um jederzeit zu den Standard-TeamSpeak-Icons zurückzukehren.

---

### 5.11 SEO & Social Media Einstellungen

Um zu verbessern, wie deine Website in Suchmaschinen und beim Teilen auf Plattformen wie Discord oder Facebook erscheint:

1. Navigiere im Admin-Bereich zu **Konfiguration -> SEO & Social Media**
2. **Meta-Beschreibung**: Gib eine prägnante Zusammenfassung deiner Community ein (empfohlen: 150-160 Zeichen). Dieser Text wird von Suchmaschinen verwendet.
3. **Social-Media-Titel (OG:Title)**: Lege einen speziellen Titel für Social-Media-Freigaben fest. Wenn das Feld leer bleibt, wird der Standard-Websitename verwendet.
4. **Vorschaubild (OG:Image)**: Lade ein hochwertiges Vorschaubild hoch. Das System wird es **automatisch auf das optimale Format von 1200x630 Pixeln zuschneiden und skalieren**.

Die Änderungen treten sofort in Kraft. Du kannst das Erscheinungsbild mit Tools wie dem Facebook Sharing Debugger überprüfen.

---

### 5.12 Spiele verwalten

Klicke im Admin-Panel auf **Spiele**. Ein Spiel hat Name, Genre, Gruppengröße, Kurztext, Beschreibung, Titelbild, Farbe, Icon, Website und Reihenfolge. **Auf der Website anzeigen** blendet ein Spiel aus, ohne es zu löschen. Die Reihenfolge gilt für die Seite „Spiele“.

**Texte in mehreren Sprachen:** Öffne ein gespeichertes Spiel und wähle unter **Übersetzungen** eine Sprache. Übersetzen kannst du Genre, Gruppengröße, Kurztext und Beschreibung; der Name bleibt. Wer die Originalsprache nutzt, sieht dein Original, alle anderen ihre Sprache, sonst Englisch, sonst das Original. Die Originalsprache ist standardmäßig Deutsch; ändern kannst du das mit `php tsw.phar config:set content_language en`.

Unter **TeamSpeak-Kanäle** legst du fest, wann das Cover „Wird gerade gespielt“ zeigt. Unterkanäle zählen mit, und Kanäle, die wie das Spiel heißen, zählen automatisch. Ein Eintrag, etwa „Just Chatting“, kann alle Kanäle ohne eigenes Spiel auffangen; Ausnahmen wie AFK-Kanäle lassen sich dort ausnehmen.

---

### 5.13 Rollen und Zugriff

| Rolle | Darf |
|---|---|
| **Admin** | Alles, auch Einstellungen und Rollen |
| **Redakteur** | News, FAQ und Spiele |

Vergeben wird eine Rolle unter **Konfiguration → Rollen und Zugriff verwalten**, an einzelne Personen oder an eine TeamSpeak-Servergruppe. Die Standard-Gastgruppe steht nicht zur Wahl, und den eigenen Admin-Zugriff kannst du dir nicht entziehen.

> **Gib die Redakteur-Rolle nur an Vertrauenspersonen.** Texte in News, FAQ und Spielen werden mit HTML ungefiltert ausgegeben; ein Redakteur könnte also ein Skript einbauen, das in der Sitzung eines Admins läuft.

### 5.14 Geführte Tour und Hilfetexte

Die Admin-Übersicht startet beim ersten Besuch eine kurze Tour; der Knopf **Tour** wiederholt sie. Spieleliste und Spieleformular haben eigene Touren. Außerdem zeigt jeder Knopf und jede Option beim Überfahren oder bei Tastaturfokus einen Hilfetext. Beides gibt es auf Deutsch und Englisch.

Ein neues Bedienelement braucht eine Regel in `src/admin/_help.php` und einen Text `ADMIN_HELP_…` in beiden `admin.po`-Dateien. Die Schritte der Tour stehen in `adminTour()` in `src/admin/_layout.php`.

**Vorsicht:** Der rote Papierkorb in der Werkzeugleiste des Texteditors löscht *alle* hochgeladenen Bilder, auch Titelbilder von Spielen.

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
- Prüfe, ob die ServerQuery-Zugangsdaten in deiner Konfiguration korrekt sind
- Stelle sicher, dass der ServerQuery-Port des TeamSpeak-Servers (Standard: `10011`) vom Webserver aus erreichbar ist
- Prüfe das Fehlerprotokoll deines Webservers auf Verbindungsfehler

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
- **Vertraue deinen Redakteuren** (siehe [Abschnitt 5.13](#513-rollen-und-zugriff)).
- **Halte deine Software aktuell** (siehe [Abschnitt 3.5](#35-aktualisieren)).
- **Alle Assets (JavaScript, CSS) werden lokal bereitgestellt** — es werden keine Daten an externe CDNs gesendet.

---

*Dokumentation für ts-website v3.0. Originalsoftware von [Wruczek](https://github.com/Wruczek/ts-website), Fork und Erweiterungen von [nodedropweb](https://github.com/nodedropweb).*
