# ts-website installieren – auch wenn du nicht programmierst 🎮

Du willst eine Seite für deinen TeamSpeak, auf der deine Leute sehen, wer gerade online ist und was gezockt wird? Und bei „Composer“ denkst du eher an Filmmusik? Dann bist du hier richtig.

Wir gehen den Weg zusammen, Schritt für Schritt. Du kopierst Befehle, drückst Enter und füllst am Ende Formulare aus.

Die ausführliche Beschreibung aller Funktionen steht in der [Dokumentation](docs/README.de.md). *English: [README.md](README.md)*

![Startseite von ts-website](docs/screenshots/home-de.jpg)

## Level 0: Dein Inventar

Das brauchst du, bevor es losgeht:

- **Einen Linux-Server mit Debian 13**, zum Beispiel einen gemieteten vServer. Ein normales Webhosting-Paket ohne Konsole reicht nicht.
- **Eine Domain** (zum Beispiel `deine-gilde.de`), deren DNS-Eintrag auf die IP des Servers zeigt. Das stellst du beim Anbieter der Domain ein.
- **Einen TeamSpeak-3-Server** (Version 3.10 oder neuer).
- **Die Zugangsdaten zum Server** (IP, Benutzer `root`, Passwort). Die bekommst du vom Anbieter.

Auf deinem Windows-PC öffnest du die „PowerShell“ und verbindest dich. Das klingt nach Hacker-Film, ist aber nur ein Fenster, in das du Text tippst:

```bash
ssh root@DEINE-SERVER-IP
```

Alle folgenden Befehle gibst du in diesem Fenster ein. Einfügen geht meist mit der rechten Maustaste. Beim Tippen von Passwörtern bleibt das Fenster leer, das ist Absicht.

Überall, wo `deine-gilde.de` oder `HIER-EIN-PASSWORT` steht, setzt du deine eigenen Werte ein.

## Level 1: Die Werkzeuge holen

Damit installierst du Webserver, Datenbank, PHP und ein paar Helfer:

```bash
apt update && apt upgrade -y
```

```bash
apt install -y apache2 mariadb-server php libapache2-mod-php php-mysql php-mbstring php-curl php-gd php-xml php-zip git curl unzip composer certbot python3-certbot-apache
```

## Level 2: Die Website holen

```bash
git clone https://github.com/nodedropweb/ts-website.git /var/www/ts-website
```

```bash
cd /var/www/ts-website/src && COMPOSER_ALLOW_SUPERUSER=1 composer install --no-dev
```

Der zweite Befehl lädt die Bausteine nach, die die Seite braucht. Danach gibst du dem Webserver die Dateien, sonst darf er nichts speichern:

```bash
chown -R www-data:www-data /var/www/ts-website
```

## Level 3: Die Datenbank anlegen

Hier merkt sich die Seite News, Spiele und Einstellungen. Denk dir ein langes Passwort aus, **ohne** Anführungszeichen darin, und notiere es:

```bash
mariadb -e "CREATE DATABASE tswebsite CHARACTER SET utf8mb4; CREATE USER 'tswebsite'@'localhost' IDENTIFIED BY 'HIER-EIN-PASSWORT'; GRANT ALL PRIVILEGES ON tswebsite.* TO 'tswebsite'@'localhost';"
```

## Level 4: Dem Webserver den Weg zeigen

Kopiere den ganzen Block auf einmal (vorher `deine-gilde.de` ändern):

```bash
cat > /etc/apache2/sites-available/ts-website.conf <<'ENDE'
<VirtualHost *:80>
    ServerName deine-gilde.de
    DocumentRoot /var/www/ts-website/src
    <Directory /var/www/ts-website/src>
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
ENDE
```

```bash
a2enmod rewrite && a2dissite 000-default && a2ensite ts-website && systemctl restart apache2
```

Jetzt kommt das Schloss in der Adresszeile (HTTPS). Das machst du **vor** dem Installer, damit deine Passwörter verschlüsselt übertragen werden. Beantworte die Fragen, die erscheinen:

```bash
certbot --apache -d deine-gilde.de
```

## Level 5: TeamSpeak vorbereiten

Die Seite braucht einen eigenen Zugang zum TeamSpeak, den sogenannten **ServerQuery-Login**:

**Ab TeamSpeak 3.15 zuerst einschalten:** ServerQuery ist dort von Haus aus aus. Öffne im TeamSpeak-Ordner die Datei `tsserver.yaml`, such `query:` und darunter `raw:`, setze `enable: 1` und `ip: 127.0.0.1` und starte TeamSpeak neu. Gibt es die Datei noch nicht, hängst du beim Starten einmal `--query-raw-enable=1 --query-raw-ip=127.0.0.1 --write-config-file` an. (`127.0.0.1` gilt, wenn TeamSpeak auf demselben Server läuft wie die Seite.)

1. Verbinde dich im TeamSpeak-Client mit deinem Server, mit Admin-Rechten.
2. Öffne **Extras → ServerQuery-Login**.
3. Wähle einen Benutzernamen. TeamSpeak zeigt dir ein Passwort. Notiere beides, es erscheint nur einmal.

**Wichtig:** TeamSpeak sperrt Adressen, die zu oft oder mit falschem Passwort anfragen. Läuft TeamSpeak auf demselben Server, trägst du `127.0.0.1` und `::1` je in eine eigene Zeile der Datei `query_ip_allowlist.txt` im TeamSpeak-Ordner ein.

## Level 6: Der Installer (ab hier nur noch Formulare)

Öffne im Browser `https://deine-gilde.de/installer/`. Er führt dich durch fünf Schritte:

| Schritt | Das gibst du ein |
|---|---|
| Prüfung | Nichts. Alles sollte „OK“ sein. |
| Datenbank | Server `localhost`, Datenbank `tswebsite`, Benutzer `tswebsite`, dein Passwort aus Level 3 |
| TeamSpeak | Adresse (`127.0.0.1`, wenn TeamSpeak auf demselben Server läuft), den ServerQuery-Login aus Level 5, die Adresse, mit der sich deine Leute verbinden |
| Website | Name der Seite, `https://deine-gilde.de`, Zeitzone `Europe/Berlin` |
| Fertig | Hier steht dein **Einmal-Code**. Notiere ihn! |

## Boss-Fight: Dein erstes Admin-Konto

1. Verbinde dich mit deinem TeamSpeak.
2. Öffne `https://deine-gilde.de/admin/setup.php`, gib den Einmal-Code ein und klicke auf deinen Namen.
3. Klicke auf der Website auf **Einloggen**. Der Bestätigungscode kommt als TeamSpeak-Nachricht.

Geschafft! Über den Button **Admin** pflegst du jetzt News, Spiele, FAQ und Regeln. Trag auch dein Impressum ein. Für die Datenschutzerklärung legst du die Datei `src/private/sql/datenschutz.html` mit deinem Text an.

## Bonuslevel: Der Wecker (Cronjob) ⏰

Damit die Statistik etwas zählt und Benachrichtigungen rausgehen, muss alle fünf Minuten jemand auf den TeamSpeak schauen. Das erledigt ein einziger Befehl (als root):

```bash
echo '*/5 * * * * www-data php /var/www/ts-website/src/private/cron/stats.php' > /etc/cron.d/ts-website
```

Fertig. Du bekommst davon nichts mit, nur die Seite **Statistik** füllt sich nach und nach. Umfragen legst du im Admin-Bereich an, und Benachrichtigungen schaltet jeder selbst über die Glocke ein. Die brauchen `https://`.

Und ergänze deine Datenschutzerklärung: Statistik, Umfragen, „Wer hat Bock?“ und Benachrichtigungen speichern persönliche Daten.

## Bonuslevel 2: Video wie bei Discord 🎥

Deine Leute können im Viewer Webcam und Bildschirm zeigen, passend zu dem TeamSpeak-Kanal, in dem sie gerade sind. Gesprochen wird weiter im TeamSpeak-Programm. Das ist freiwillig, die Seite läuft auch ohne.

Dafür muss deine Seite über `https://` laufen. Hat dein Anbieter eine eigene Firewall, öffne dort die Ports **7881 (TCP)** und **7882 (UDP)**. Dann startest du als root:

```bash
cd /var/www/ts-website && bin/install-livekit.sh deine-gilde.de
```

Steht am Ende `Done`, hat es geklappt. Jetzt legst du noch fest, wer mitmachen darf: **Admin → Konfiguration → Rollen und Zugriff verwalten**, dort unter **Zugang zum Video im Viewer** die Servergruppen anhaken und speichern.

Was der Server können muss und welche Rechte der ServerQuery-Login braucht, steht in der [Dokumentation](docs/README.de.md#37-video-einrichten-optional). Und auch hier gilt: Datenschutzerklärung ergänzen.

## Nach dem Abspann: Pflege

Alle Befehle startest du in diesem Ordner:

```bash
cd /var/www/ts-website
```

Sicherung erstellen (sie enthält Passwörter, also gut aufbewahren):

```bash
runuser -u www-data -- php tsw.phar backup
```

Neue Version holen (vorher sichern), erst dieser Befehl:

```bash
runuser -u www-data -- git pull
```

und danach dieser:

```bash
cd src && COMPOSER_ALLOW_SUPERUSER=1 composer install --no-dev && cd .. && chown -R www-data:www-data . && runuser -u www-data -- php tsw.phar cache:clear
```

Eine neue Sprache anlegen (Anleitung auf Englisch: [TRANSLATING.md](docs/TRANSLATING.md)):

```bash
runuser -u www-data -- php tsw.phar lang:add fi Suomi Finnish
```

## Wenn etwas klemmt

| Problem | Das hilft |
|---|---|
| Einmal-Code verloren | `runuser -u www-data -- php tsw.phar setup:token` |
| `composer install` bricht wegen „rate limit“ ab | Bei GitHub ein kostenloses Konto und ein „Token“ anlegen, dann `composer config -g github-oauth.github.com DEIN-TOKEN` |
| Seite erreicht TeamSpeak 3.15 nicht | ServerQuery einschalten, siehe Level 5 |
| „you are banned“ beim TeamSpeak | Ein paar Minuten warten, Passwort prüfen, Allowlist aus Level 5 setzen |
| Unterseiten zeigen „Not Found“ | Level 4 wiederholen: `a2enmod rewrite` und `AllowOverride All` |
| Seite zeigt alte Daten | `runuser -u www-data -- php tsw.phar cache:clear` |
| Statistik bleibt leer | Bonuslevel nachholen. Zum Testen: `runuser -u www-data -- php src/private/cron/stats.php` |
| Video verbindet sich nicht | Ports 7881 (TCP) und 7882 (UDP) beim Anbieter öffnen, dann `systemctl status livekit` ansehen |
| Keine Benachrichtigung | Auf der Glocken-Seite „Test senden“ drücken, Spiele ankreuzen **und speichern** |

Mehr davon steht in der [Fehlerbehebung](docs/README.de.md#6-fehlerbehebung).
