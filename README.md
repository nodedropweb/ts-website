# ts-website — User & Administrator Documentation

![ts-website home page](docs/screenshots/home-en.jpg)

**Version:** 3.0 · **Language:** English  
*🇩🇪 [Installation auf Deutsch, für Gamer erklärt](README.de.md) · [Deutsche Dokumentation](docs/README.de.md)*

---

## Screenshots

| Games | Server viewer |
|---|---|
| ![Games](docs/screenshots/games-wide-en.jpg) | ![Server viewer](docs/screenshots/viewer-wide-en.jpg) |

| Online statistics | Who is up for it? |
|---|---|
| ![Online statistics](docs/screenshots/stats-en.jpg) | ![Who is up for it](docs/screenshots/bock-en.jpg) |

**On a phone**

<img src="docs/screenshots/games-narrow-en.jpg" alt="Games, On a phone" width="270"> <img src="docs/screenshots/viewer-narrow-en.jpg" alt="Server viewer, On a phone" width="270">

---

## Table of Contents

1. [What is ts-website?](#1-what-is-ts-website)
   - 1.1 [Why this fork exists](#11-why-this-fork-exists)
   - 1.2 [Compared with the original](#12-compared-with-the-original)
2. [System Requirements](#2-system-requirements)
3. [Installation](#3-installation)
   - 3.1 [Getting the files](#31-getting-the-files)
   - 3.2 [Running the Web Installer](#32-running-the-web-installer)
   - 3.3 [Setting Up Your First Admin Account](#33-setting-up-your-first-admin-account)
   - 3.4 [The tsw.phar Command-Line Tool](#34-the-tswphar-command-line-tool)
   - 3.5 [Updating](#35-updating)
   - 3.6 [The Cron Job](#36-the-cron-job)
   - 3.7 [Setting Up Video (Optional)](#37-setting-up-video-optional)
4. [The Website — What Visitors See](#4-the-website--what-visitors-see)
   - 4.1 [Server Viewer](#41-server-viewer)
   - 4.2 [Ban List](#42-ban-list)
   - 4.3 [Rules Page](#43-rules-page)
   - 4.4 [FAQ Page](#44-faq-page)
   - 4.5 [Group Assigner](#45-group-assigner)
   - 4.6 [Logging In](#46-logging-in)
   - 4.7 [Changing the Language](#47-changing-the-language)
   - 4.8 [Switching the Theme](#48-switching-the-theme)
   - 4.9 [Embedded Media & Privacy](#49-embedded-media--privacy)
   - 4.10 [Games and "Now Playing"](#410-games-and-now-playing)
   - 4.11 [Banners in the TeamSpeak Client](#411-banners-in-the-teamspeak-client)
   - 4.12 [TeamSpeak Theme Downloads](#412-teamspeak-theme-downloads)
   - 4.13 [Online Statistics](#413-online-statistics)
   - 4.14 [Polls](#414-polls)
   - 4.15 [Who Is Up for It?](#415-who-is-up-for-it)
   - 4.16 [Notifications and the App](#416-notifications-and-the-app)
   - 4.17 [Choosing Your Start Page](#417-choosing-your-start-page)
5. [The Admin Panel](#5-the-admin-panel)
   - 5.1 [Accessing the Admin Panel](#51-accessing-the-admin-panel)
   - 5.2 [News](#52-news)
   - 5.3 [FAQ Management](#53-faq-management)
   - 5.4 [Rules Editor](#54-rules-editor)
   - 5.5 [Group Assigner Settings](#55-group-assigner-settings)
   - 5.6 [Imprint / Legal Notice](#56-imprint--legal-notice)
   - 5.7 [Website Configuration](#57-website-configuration)
   - 5.8 [Theme Background Images](#58-theme-background-images)
   - 5.9 [Icon Synchronization](#59-manual-teamspeak-icon-synchronization)
   - 5.10 [Favicon & Site Icon](#510-favicon--site-icon-management)
   - 5.11 [SEO & Social Media](#511-seo--social-media-settings)
   - 5.12 [Managing Games](#512-managing-games)
   - 5.13 [Roles and Access](#513-roles-and-access)
   - 5.14 [Guided Tour and Help Texts](#514-guided-tour-and-help-texts)
   - 5.15 [Managing Polls](#515-managing-polls)
6. [Troubleshooting](#6-troubleshooting)
7. [Security Notes](#7-security-notes)

---

## 1. What is ts-website?

**ts-website** is a website designed specifically for communities that run a **TeamSpeak 3** voice-chat server. It gives your community members a place to go on the web, where they can:

- See who is currently online on your TeamSpeak server — without having to open TeamSpeak themselves
- Read your community's rules and frequently asked questions
- Apply for server groups (e.g. "Member", "VIP", "Game: Minecraft") directly through the browser
- Read news posted by your admins
- Check who has been banned from the server and why
- Log in securely using their TeamSpeak identity (no separate password needed)

Think of it as the "home page" for your TeamSpeak community.

The software runs on a web server and connects to your TeamSpeak server in the background. It does not require any changes to TeamSpeak itself.

### 1.1 Why this fork exists

The original ts-website by [Wruczek](https://github.com/Wruczek/ts-website) is a fantastic piece of software — clean, fast, and purpose-built for TeamSpeak communities. However, the project has not received major updates in several years, and one long-awaited feature has never arrived: **a proper admin panel**. Without it, server operators had to edit database rows directly or use workarounds just to post a news item or update their rules.

This fork ([nodedropweb/ts-website](https://github.com/nodedropweb)) changes that. It adds everything that was missing:

- A **full admin panel** — manage News, FAQ, Games, Rules, Imprint, Group Assigner, and website settings entirely through a web interface, with no database knowledge required
- **Roles** — admins and editors, for single people or TeamSpeak server groups
- **Games pages** with a "Now Playing" badge taken from the TeamSpeak channels
- A **command-line setup tool** (`tsw.phar`) — simplifies installation and maintenance without manual file editing
- **PHP 8.4 compatibility** — the original codebase had accumulated PHP deprecations that caused errors on modern servers
- **GDPR-compliant asset hosting** — all JavaScript and CSS libraries are served locally; no external CDN requests are made to third-party servers
- **Bilingual CLI** — the setup tool works in both English and German

This fork also ships with a **patched version of the TeamSpeak 3 PHP framework** ([nodedropweb/ts3phpframework](https://github.com/nodedropweb/ts3phpframework)), forked from the [original PlanetTeamSpeak library](https://github.com/planetteamspeak/ts3-php-framework). The original library had several issues that caused crashes and out-of-memory errors on PHP 8.4 — all of which have been fixed in our fork (see below).

If you already know and love the original ts-website, this fork is a drop-in extension of it. Everything that worked before still works.

#### PHP 8.4 fixes in the TeamSpeak framework fork

The original `planetteamspeak/ts3-php-framework` had accumulated several PHP 8.x incompatibilities. These are the changes made in the nodedropweb fork:

| Problem | Fix |
|---|---|
| **Out-of-memory crash in `StringHelper::split()`** — the method used the string's own character count as the `explode()` limit, which caused enormous array allocations when processing binary TeamSpeak protocol data | Fixed to only pass a limit when one is explicitly given, otherwise call `explode()` without a limit |
| **Out-of-memory crash in `StringHelper::toUtf8()`** — the method passed all 100+ encodings from `mb_list_encodings()` to `mb_convert_encoding()`, which caused PHP to try every encoding in sequence | Fixed to use `mb_detect_encoding()` first and only convert if the detected encoding is not already UTF-8 |
| **PHP 8.4 deprecation errors — implicitly nullable parameters** — dozens of methods across `Uri.php`, `Server.php`, `Host.php` and others declared `Type $param = null` without the required `?Type` syntax | All affected signatures updated to explicit nullable types (`?Type`) or union types (`Type\|null`) |
| **`TCP.php` crash when TeamSpeak server is offline** — `stream_socket_client()` returns `false` when the server is unreachable; the code left `$this->stream` as `false` instead of `null`, causing `fwrite(false, ...)` to crash in the destructor | Fixed to set `$this->stream = null` on connection failure and guard `send()` against non-resource streams |
| **Namespace migration** — the original library used the old `TeamSpeak3_*` class naming convention, incompatible with PHP 8 autoloading standards | All classes migrated to the `PlanetTeamSpeak\TeamSpeak3Framework\*` namespace; backward-compatible aliases provided |

### 1.2 Compared with the original

Compared with the `2.0` branch of [Wruczek/ts-website](https://github.com/Wruczek/ts-website), last changed in January 2025 (as of December 2026).

**Server and technology**

| Feature | Original | This fork |
|---|:---:|:---:|
| Required PHP version | 7.2 to 7.4 | 8.4 or newer |
| Runs on PHP 8 | ❌ | ✅ |
| Runs on PHP 7 | ✅ | ❌ |
| TeamSpeak PHP framework | 1.1.35 | own fork with PHP 8 fixes |
| Latte templates / Medoo database layer | 2.x / 1.7 | 3.x / 2.x |
| Database MySQL or MariaDB | ✅ | ✅ |
| SQLite | ❌ | ❌ |
| JavaScript and CSS from your own server (no CDN) | ❌ | ✅ |

**For visitors**

| Feature | Original | This fork |
|---|:---:|:---:|
| News, server status, admin status | ✅ | ✅ |
| Server viewer, ban list | ✅ | ✅ |
| Rules, FAQ, imprint | ✅ | ✅ |
| Login with TeamSpeak, group assigner | ✅ | ✅ |
| Several languages, detected automatically | ✅ | ✅ |
| Games pages with "Now Playing" | ❌ | ✅ |
| Online statistics: busiest times, most played games | ❌ | ✅ |
| Polls | ❌ | ✅ |
| "Who is up for it?" on each game | ❌ | ✅ |
| Push notifications for chosen games | ❌ | ✅ |
| Webcam and screen sharing for each TeamSpeak channel (optional) | ❌ | ✅ |
| Game descriptions in several languages | ❌ | ✅ |
| Selectable themes | 1 | 8 |
| Install as app on phone or computer | ❌ | ✅ |
| Clean addresses such as /spiele or /faq | ❌ | ✅ |
| Privacy policy page | ❌ | ✅ |
| Cookie banner | notice only | consent with Klaro, videos blocked until then |

**For operators**

| Feature | Original | This fork |
|---|:---:|:---:|
| Admin panel | ❌ | ✅ |
| Editor with image upload for news, FAQ and rules | ❌ | ✅ |
| Roles admin and editor, also by server group | ❌ | ✅ |
| Imprint editable in the browser | ❌ | ✅ |
| SEO settings, favicon, own backgrounds | ❌ | ✅ |
| Installer | 7 pages | 5 steps with a final guide |
| Command-line tool with backup and restore | ❌ | ✅ |
| Translation files you can edit in a text editor | ❌ | ✅ |

**What speaks for the original:** it runs on older servers with PHP 7, and it has its own [wiki](https://github.com/Wruczek/ts-website/wiki), demo and Telegram group. In this fork only English and German contain all the new texts; the other languages show them in English.

---

## 2. System Requirements

Check these before you install. If you do not manage the server yourself, ask your hosting provider.

### Server

| Component | Required | Tested with |
|---|---|---|
| **Operating system** | Linux with shell access (SSH) | |
| **Web server** | Apache 2.4 or newer with `mod_rewrite`; the `.htaccess` files must be allowed (`AllowOverride All`) | Apache 2.4 |
| **PHP** | 8.4 or newer | PHP 8.4 |
| **Database** | MariaDB 10.5+ or MySQL 8.0+ | MariaDB 10.11 |
| **Tools** | Git and Composer | |
| **Cron** | Cron jobs: every five minutes for statistics and notifications, every minute for the banner ([3.6](#36-the-cron-job)) | |
| **HTTPS** | Required for notifications and installing as an app | |
| **Disk space** | About 30 MB for the software, plus your pictures. With 84 games and their pictures this installation needs about 370 MB. | |

### PHP extensions

| Extension | Needed for |
|---|---|
| `pdo_mysql`, `mysqli` | Database and installer |
| `mbstring`, `json`, `ctype`, `tokenizer` | Basic functions and templates |
| `curl` | Checked by the installer; sending notifications |
| `openssl` | Encrypting and signing notifications |
| `gd` with JPEG, PNG, WebP and FreeType | Picture uploads, channel banners, avatars |
| `fileinfo` | Checking uploaded files |
| `phar` (command line) | The `tsw.phar` tool |

> The installer does not check `gd` and `fileinfo`. Without them the installation succeeds, but uploading pictures fails.

On Debian or Ubuntu (if your release provides PHP 8.4):

```bash
sudo apt install apache2 mariadb-server php libapache2-mod-php php-mysql php-mbstring php-curl php-gd git curl composer
```

Check what your PHP has:

```bash
php -v && php -m
```

### TeamSpeak

| Component | Required |
|---|---|
| **TeamSpeak 3 server** | 3.10.0 or newer (tested with 3.13.9; on 3.15.0 the viewer, banners and cron jobs were checked). From 3.15 on [ServerQuery has to be switched on](#teamspeak). |
| **ServerQuery** | Reachable from the web server, usually port 10011 |
| **Query login** | A login of its own for the website, not `serveradmin`. Creating channels and banners needs the permission to create and edit channels. |

**What is ServerQuery?** It is TeamSpeak's remote administration interface. The website uses it to read from and send commands to the server.

**TeamSpeak 3.15 or newer: switch ServerQuery on first.** It is off by default there, and without it the website cannot connect. The website needs the raw interface (port 10011). In `tsserver.yaml` in the TeamSpeak folder, change these entries, then restart TeamSpeak:

```yaml
server:
  query:
    raw:
      enable: 1
      ip: 127.0.0.1
```

`ip: 127.0.0.1` fits when TeamSpeak runs on the same machine as the website. If it runs elsewhere, leave the addresses as they are and let your firewall allow port 10011 for the web server only, because this interface is not encrypted. If there is no `tsserver.yaml` yet, add `--query-raw-enable=1 --query-raw-ip=127.0.0.1 --write-config-file` to your usual start options once.

**Upgrading from 3.13:** read TeamSpeak's [upgrade guide](https://github.com/teamspeak/teamspeak3-server/blob/v3.15.0/UPGRADE.md) first. The database cannot go back, so make a backup. The converter `ts3server_migrate.sh`, run with `query_protocols=raw query_ip=127.0.0.1`, keeps just what the website needs. Afterwards remove the old `name=value` parameters from your service or start command.

### For visitors

A current web browser; phones work too. Logging in and joining need a TeamSpeak client. Notifications need a browser with web push, such as Chrome, Edge or Firefox; on an iPhone the website has to be added to the home screen first. Some browsers, for example Ecosia, offer no push service.

---

## 3. Installation

### 3.1 Getting the files

The web root is the `src/` folder. Point your web server (the Apache `DocumentRoot`) there, never at the project folder: the project folder holds backups and the command-line tool.

```bash
git clone https://github.com/nodedropweb/ts-website.git
```

```bash
cd ts-website/src && composer install --no-dev
```

Composer downloads the libraries into `src/private/vendor`. If GitHub refuses the download because of its rate limit, give Composer a GitHub token once (`composer config -g github-oauth.github.com <token>`).

The web server user needs write access to `src/private`, `src/private/cache`, `src/uploads` and `src/img`.

Then create an **empty database** with its own database user.

---

### 3.2 Running the Web Installer

Open `http://your-domain.com/installer/` in your browser. The installer has five steps:

1. **Check** — PHP 8.4 or newer, the needed extensions and write access
2. **Database** — server, port, database name, user, password and table prefix. Existing tables are never overwritten: choose another prefix or tick "Keep and reuse existing tables".
3. **TeamSpeak** — address, query port, query login, voice port, public address and the nickname of the website. The connection is tested. Use a query login of its own, not `serveradmin`.
4. **Website** — name, address, time zone and whether to add the example games
5. **Done** — shows your one-time code and explains the next steps: admin login, roles, games, news, FAQ and legal pages

When it has finished, the installer locks itself with `private/INSTALLER_LOCK`.

> **Note:** TeamSpeak bans an address for a few minutes after failed query logins. If the test fails repeatedly, check the password before trying again.

---

### 3.3 Setting Up Your First Admin Account

1. Connect to your TeamSpeak server, so you show up in the list of people online.
2. Open `http://your-domain.com/admin/setup.php`, enter the one-time code from the end of the installer and pick yourself.
3. Click **Login** on the website. The confirmation code arrives in TeamSpeak. The **Admin** button then leads to the admin panel.

Without the code nobody can register as the first admin. If you lost it, create a new one:

```bash
php tsw.phar setup:token
```

After the first admin exists, `setup.php` stays locked. Further people get access in the admin panel (see [Section 5.13](#513-roles-and-access)) or with `php tsw.phar admin:add`.

---

### 3.4 The tsw.phar Command-Line Tool

Run it in the project folder, as a user who may write the files of the website.

```bash
php tsw.phar list
```

`php tsw.phar help <command>` shows the arguments. Add `--lang=de` for German output, or set `export TSW_LANG=de`.

| Command | What it does |
|---|---|
| `status` | Shows the state of the installation |
| `cache:clear` | Clears all caches |
| `config:list` / `config:get` / `config:set` | Read and change settings (passwords stay hidden) |
| `admin:list` / `admin:online` | Who has access; who is online, with ID |
| `admin:add <id> --role=admin\|editor` / `admin:remove <id>` | Give or remove personal access |
| `admin:group <admin\|editor> [sgid...]` | Set the server groups of a role (none: clear) |
| `setup:token` | One-time code for the first admin |
| `lang:add <code> <name> [english name]` | Add a new language (see [docs/TRANSLATING.md](docs/TRANSLATING.md)) |
| `backup [--without-media]` | Saves database, settings, uploads and downloads to `backups/` |
| `restore <file>` | Restores such a backup |
| `save` / `install` | Save the connection data as a profile, install from it without a browser |
| `reset [--clean]` | Empties the database; `--clean` goes back to the installer |

Commands which delete data ask first (`--yes` skips the question). `install` and `reset` back up the database and settings before, without uploads and images.

```bash
php tsw.phar config:set website_title "My Community"
```

```bash
php tsw.phar backup
```

Backups and the profile file `.reset-profile.json` contain passwords. Keep them private and copy backups to another machine.

---

### 3.5 Updating

```bash
php tsw.phar backup
```

```bash
git pull
```

```bash
cd src && composer install --no-dev && cd .. && php tsw.phar cache:clear
```

### 3.6 The Cron Job

Statistics and notifications need a job that looks at the TeamSpeak server every five minutes. Run it **as the user of the web server**, because it shares the cache and the notification key with the website. On Debian or Ubuntu, adjust the path and create the file `/etc/cron.d/ts-website` as root:

```bash
printf '%s\n' '*/5 * * * * www-data php /var/www/ts-website/src/private/cron/stats.php' '* * * * * www-data php /var/www/ts-website/src/private/cron/banner.php' > /etc/cron.d/ts-website
```

A second job, every minute, keeps the number on the TeamSpeak banner current: the TeamSpeak client caches the banner, so the job changes the banner URL whenever the number of people online changes.

The job prints nothing when all is well. Without it the statistics stay empty and nobody is notified about games. The database tables of the new features are created automatically.

### 3.7 Setting Up Video (Optional)

With video, people in the same TeamSpeak channel see each other's webcam and screen in the [viewer](#41-server-viewer). Voices stay in the TeamSpeak program. Without this step the website works as usual and shows no video.

The pictures go through [LiveKit](https://livekit.io), a free media server which runs on your own server. A script sets it up.

**You need:**

- a Linux server with systemd and an x86_64 processor, on which you have root access
- Apache 2.4.47 or newer, and the website reachable under `https://`
- a public IPv4 address on the server itself; behind a router the script does not work as it is
- ports **7881/tcp** and **7882/udp** open. The script opens them in `ufw`. If your hosting provider has a firewall of its own, open them there too.
- enough bandwidth: the server sends every picture to every viewer. A webcam needs up to about 1.2 Mbit/s and a shared screen up to about 4 Mbit/s, for each person watching.

**1. Start the script** in the project folder, with your own domain:

```bash
sudo bin/install-livekit.sh example.com
```

It downloads LiveKit, checks the download, sets up the service `livekit`, connects it to Apache and restarts Apache. At the end it says `Done`. The access data is written to `src/private/livekit.json`; keep this file secret.

**2. Choose who may use video:** in the admin panel open **Configuration → Manage roles and access**, tick server groups under **Access to the video in the viewer** and save. The box only appears once LiveKit is set up. Admins of the website always have access.

**3. Check the rights of the query login.** A click on a channel in the viewer moves the person there. For this the query login of the website needs these TeamSpeak permissions:

- `i_client_move_power`, at least as high as the `i_client_needed_move_power` of your people
- `i_channel_join_power` and the `b_channel_join_…` permissions for your channels
- `b_client_permissionoverview_view`, `b_serverinstance_permission_list`, `b_virtualserver_channel_permission_list` and `b_channel_info_view`, so the website can check whether the person may enter the channel

Without them video still works, but people have to change the channel in TeamSpeak.

**4. Update your privacy policy:** webcam and screen run through your server. The website does not record them.

**Limits:** up to 8 people and 2 shared screens per channel. So that TeamSpeak is not slowed down, LiveKit may use at most one processor core and 768 MB of memory.

| Task | Command |
|---|---|
| Update LiveKit, after `git pull` | `sudo bin/install-livekit.sh example.com` |
| See whether it runs | `systemctl status livekit` |
| Read its messages | `sudo journalctl -u livekit -n 30` |
| Remove it again | `sudo bin/install-livekit.sh --remove` |

Running the script again restarts LiveKit and Apache, so ongoing videos are interrupted.

---

## 4. The Website — What Visitors See

### 4.1 Server Viewer

The **Viewer** (accessible via the "Viewer" link in the navigation bar) shows a live snapshot of who is on the TeamSpeak server right now.

- Channels are listed in the same order as in TeamSpeak
- Each channel shows the users currently inside it
- User icons and group badges are displayed (e.g. "Server Admin", "VIP")
- The viewer refreshes automatically — no need to reload the page
- **Hide Empty Channels:** A button in the viewer allows you to hide channels that are currently empty. Your preference is saved in a cookie and persists across page refreshes and visits.
- **Channel strips:** a channel with its own channel banner gets a slim picture behind its row. The website looks for a file with the same name as the banner in `src/img/channel-banners/viewer/`; without that file the row stays plain.
- **Channel info:** the **i** button opens the channel banner and description, with a button to join the channel. Password protected and hidden channels show nothing. Descriptions are reduced to simple formatting (bold, italic, underline, links, pictures of this website), and banners and pictures are only loaded from this website.
- **Users:** hovering a name opens a small card with status, channel, server groups and connection facts.
- **Avatars:** the card shows the user's TeamSpeak avatar, never the channel tree. Note that avatars are thereby visible to every visitor of the website; mention this in your privacy policy.

**Video** (only when it is [set up](#37-setting-up-video-optional)): every channel has its own video room, and a badge in the viewer shows where video is running. To take part:

1. Connect to the server with the TeamSpeak program and log in on the website.
2. Open the viewer and choose **Join with camera** or **Just watch**.
3. **Share screen** shows your screen or a single window, **Switch camera** changes to another camera. To share a game or video with sound, pick a tab in Chrome or Edge.

A click on a channel moves you there in TeamSpeak. The video room follows you, and camera and screen are switched off. You hear voices only in the TeamSpeak program, so keep it open.

This is useful for community members who want to see if their friends are online before launching TeamSpeak.

### 4.2 Ban List

The **Bans** page shows a table of users who have been banned from the server. For each ban, the following information is shown:

- The player's nickname at the time of the ban
- The reason for the ban (if one was given)
- Who issued the ban
- When the ban expires (or "permanent" if it never expires)

This page is public by default.

### 4.3 Rules Page

The **Rules** page displays the community rules written by your admins. The content is managed entirely in the Admin Panel (see [Section 5.4](#54-rules-editor)).

### 4.4 FAQ Page

The **FAQ** page lists frequently asked questions and their answers. All questions and answers are managed in the Admin Panel (see [Section 5.3](#53-faq-management)).

### 4.5 Group Assigner

The **Group Assigner** allows logged-in community members to assign themselves to certain server groups — for example, groups for specific games, roles, or opt-in categories.

> **Important:** Only groups that an admin has explicitly enabled in the Group Assigner settings will appear here. Users cannot give themselves admin-level groups through this feature.

To use the Group Assigner, a visitor must first log in (see below).

### 4.6 Logging In

Visitors log in using their **TeamSpeak identity** — no separate password is required. The login process works as follows:

1. Click **Login** in the navigation bar
2. Enter your **TeamSpeak nickname** exactly as it appears in the client
3. The website sends you a **one-time confirmation code** via a TeamSpeak "poke" (a small notification that pops up in your TeamSpeak client)
4. Enter that code on the website
5. You are now logged in

> **The code never arrives?**
> - Make sure you are currently connected to the server while trying to log in
> - Check that you entered your nickname correctly (capitalization matters)
> - There is a 120-second cooldown between login attempts — wait 2 minutes and try again
> - Ensure TeamSpeak poke notifications are not disabled in your client settings

Once logged in, your username appears in the navigation bar. Click it to access the logout option.

> The website recognises you by your address: TeamSpeak and the browser have to use the same internet connection. On a phone, connect to the same Wi-Fi as your TeamSpeak computer.

### 4.7 Changing the Language

The website automatically detects your browser's preferred language and uses the closest available translation. To change manually:

1. Click the **language selector** in the navigation bar (shown as a globe icon with the current language name)
2. Select your preferred language from the dropdown

The website supports **24 languages**, including English, German, French, Spanish, Polish, Russian, Turkish, Chinese (Simplified), Arabic, and more. English and German are complete; in the other languages some texts still appear in English. To improve one or add your own, see [docs/TRANSLATING.md](docs/TRANSLATING.md).

---

### 4.8 Switching the Theme

ts-website ships with **eight visual themes** that any visitor can switch between at any time. The chosen theme is saved in a cookie and persists across page reloads and browser restarts.

**To change the theme:**

1. Click the **palette icon** (🎨) in the navigation bar — it sits between the login button and the language selector
2. A dropdown appears with all available themes
3. Click any theme name to apply it instantly — no page reload required

**Available themes:**

| Theme | Description |
|---|---|
| **Neon** | Dark gaming look with a violet accent — the default |
| **Glass** | The Neon design in front of a blue-green background |
| **Dark** | The classic dark purple/pink look |
| **Light** | Clean light layout with indigo accents |
| **Acrylic** | Frosted-glass panels over a Picsum background image — violet/purple tint |
| **Acrylic Midnight** | Same frosted-glass effect — deep blue/cyan tint |
| **Acrylic Ember** | Frosted glass — warm orange/amber tint |
| **Acrylic Forest** | Frosted glass — cool green/emerald tint |

The four **Acrylic** themes use a photographic background image (random landscape from [picsum.photos](https://picsum.photos)) with a semi-transparent blur on all panels. If a server admin has uploaded a custom background image for a theme (see [Section 5.8](#58-theme-background-images)), that image is used instead of the Picsum fallback.

---

### 4.9 Embedded Media & Privacy

ts-website uses **[Klaro](https://github.com/kiprotect/klaro)** as a privacy-friendly consent manager for embedded third-party media. This affects content that admins place in the Rules page, FAQ answers, or News posts — for example a YouTube tutorial or a Vimeo clip.

#### What visitors see

The first time a page with an embedded video is loaded, a small notice bar appears at the bottom of the screen:

> *"This page embeds external media (YouTube, Vimeo). Please agree so embedded content can be loaded."*

Visitors can:
- **Accept all** — video embeds load immediately and the choice is saved for 365 days
- **Let me choose** — opens a settings panel where YouTube and Vimeo can be toggled independently
- **Decline** — embeds remain blocked; a placeholder is shown in their place

The consent preference is stored in a cookie called `tswebsite_klaro`. Once accepted, videos play normally on any page — no second prompt.

#### How it works technically

When a page is rendered, the server rewrites any `<iframe src="https://www.youtube.com/...">` or `<iframe src="https://vimeo.com/...">` in user-generated content to use `data-src` instead of `src`. The browser therefore never contacts YouTube or Vimeo until the visitor explicitly gives consent. Klaro then swaps `data-src` back to `src` client-side when permission is granted.

All Klaro files (`klaro.js`, `klaro.min.css`) are served locally from `lib/klaro/0.7/` — no external CDN requests are made.

#### Supported services

| Service | Matched URLs |
|---------|-------------|
| YouTube | `youtube.com`, `youtube-nocookie.com`, `youtu.be` |
| Vimeo | `vimeo.com`, `player.vimeo.com` |

---

### 4.10 Games and "Now Playing"

The **Games** page shows the games of your community, each with its own page. The home page shows four of them: the ones being played first, the others at random.

A cover shows **Now Playing** with the number of people, as long as somebody sits in a TeamSpeak channel of that game.

On the Games page a **search box** and **filter buttons** (co-op, survival, MMO, shooter, role-playing, strategy, party & cards, free-to-play) find a game among many. Two more buttons, **Playing now** and **Up for it today**, appear when there is something to show. Press `/` to jump to the search. The filters only use the genre and group size you enter for each game, so write them in plain words like "Survival, Koop". On each game page a card **Playing right now** lists the people who sit in a TeamSpeak channel of that game; it is hidden when nobody does.

When somebody is on the TeamSpeak server, the home page lists **who sits in which game** under *Right now in TeamSpeak* and refreshes itself every 20 seconds. The card is hidden when nobody is on. It shows the same names as the server viewer.

The website also has an **imprint** and a **privacy policy** page, linked in the footer together with the consent settings. The privacy policy starts as a template: create `src/private/sql/datenschutz.html` with your own text.

### 4.11 Banners in the TeamSpeak Client

**Host banner.** `https://<your-domain>/teamspeak-banner/` delivers a 960×240 picture with the community name, a short line and the number of people online. It is rendered at most once a minute. In TeamSpeak, enter this address as the *banner graphics URL* of the virtual server. The texts are written in `src/teamspeak-banner/index.php`; change them there.

**Channel banners.** The pictures are in `src/img/channel-banners/` (960×240) and are set per channel as the *channel banner URL*. As far as we know only TeamSpeak 5 and 6 show them; for the TeamSpeak 3 client the game channels also carry a cover in their description.

**Games.** When a game is saved in the admin panel, pictures and channel description are made from its texts and title picture. With the box *Create a TeamSpeak channel* ticked (default for new games), a game without a channel gets one behind the other game channels. Channels with a banner or description written by hand are left alone. Deleting a game keeps its channel; remove it in TeamSpeak.

**Other channels.** Their titles and subtitles are listed in `bin/channel-banners.php`; `php bin/channel-banners.php` draws them again. It does not change anything on the TeamSpeak server.

### 4.12 TeamSpeak Theme Downloads

The page `/teamspeak` offers client themes and explains their installation, why the community uses TeamSpeak instead of Discord, and what differs between TeamSpeak 3 and 6. Put the files into `src/downloads/teamspeak/`:

- `WSKG-Neon-TeamSpeak6.zip`
- `WSKG-Neon.ts3_style`

The menu entry appears as soon as one of them is there. The folder is not part of the repository. File names are listed in `src/private/php/TeamSpeakThemes.php`, the texts in `src/private/locales/*/frontend.po`.

---

### 4.13 Online Statistics

The page `/statistik` shows when the server is busiest and what is played. The menu reads **Games, Viewer, Statistics, Polls, More**; the less used pages are under **More**.

- **When most people are around:** the average number online by weekday and hour over the last 8 weeks.
- **Most played:** player hours per game over the last 4 weeks, counted by the game channels.
- **Who is around when:** voluntary. Logged-in people click **Join** to be recorded by name, and only logged-in people see the names. **Leave and delete my data** removes everything at once. Named data is kept for 180 days, the anonymous counts for 730 days.

![Online statistics (sample data)](docs/screenshots/stats-en.jpg)

![Who is around when (sample names)](docs/screenshots/stats-members-en.jpg)

Times are shown in the time zone `Europe/Berlin`, unless the configuration value `stats_timezone` names another one.

### 4.14 Polls

The page `/abstimmungen` lists the polls. After logging in, each TeamSpeak identity has one vote, which can be changed while the poll is open. Only the number of votes is shown, not who voted for what. The menu entry appears as soon as there is a poll. Creating polls is described in [5.15](#515-managing-polls).

![Polls (sample data)](docs/screenshots/polls-en.jpg)

### 4.15 Who Is Up for It?

Logged-in people press **I am up for it** on a game page. It counts until midnight. The covers show the number, and the home page sums up what people want to play today. Guests see the numbers, logged-in people also the names.

![What people are up for today (sample names)](docs/screenshots/bock-en.jpg)

### 4.16 Notifications and the App

The **bell** in the menu bar opens `/benachrichtigungen`. After logging in:

1. Click **Turn on for this device** and allow notifications in the browser.
2. **Send a test** to see that it arrives.
3. Tick your games and click **Save selection**.

A message arrives when somebody starts playing one of these games (at most once every 6 hours per game), or when at least two people are up for it (once a day). You are not told about games you are already in or signed up for yourself. Each person can register up to 10 devices.

![Notifications (sample data)](docs/screenshots/push-en.jpg)

**As an app:** the button **Install as app** on the home page puts the website on the home screen under the name of the website. Notifications work there as in the browser.

### 4.17 Choosing Your Start Page

By default everybody lands on the overview. Anyone who prefers the server viewer opens **More → My start page → Viewer**. From then on the address of the website leads straight to the viewer; **Overview** in the same menu undoes it. The choice is kept in the cookie `tswebsite_start` for one year and applies to this browser only: other visitors and the installed app (which always opens the viewer) are not affected.

---

## 5. The Admin Panel

Everything on your website is set up in the browser: content, games, groups, design and the TeamSpeak connection.

| You want to … | Go to |
|---|---|
| write news, FAQ or rules | [5.2](#52-news), [5.3](#53-faq-management), [5.4](#54-rules-editor) |
| show your games | [5.12](#512-managing-games) |
| ask your members | [5.15](#515-managing-polls) |
| let members pick their groups | [5.5](#55-group-assigner-settings) |
| change settings | [5.7](#57-website-configuration) |
| change the look | [5.8](#58-theme-background-images), [5.10](#510-favicon--site-icon-management), [5.11](#511-seo--social-media-settings) |
| give others access | [5.13](#513-roles-and-access) |

### 5.1 Accessing the Admin Panel

Log in on the website and click **Admin**, or open `http://your-domain.com/admin/`. You need a role (see [Section 5.13](#513-roles-and-access)). A "403 Forbidden" page means that you are not logged in, or that your TeamSpeak account has no role or not the one needed for this page.

The dashboard shows how many games, news and FAQ entries there are, with a button to manage each; admins also get the configuration.

![Admin dashboard](docs/screenshots/admin-dashboard-en.jpg)

The bar at the top leads to every section. It also has the **language** menu of the admin area, the **Tour** button (see [Section 5.14](#514-guided-tour-and-help-texts)) and **Go to Website**.

---

### 5.2 News

Announcements for the front page. The list shows ID, title, creation and edit date; the pencil edits an article, the red bin deletes it after a confirmation.

![List of news articles](docs/screenshots/admin-news-en.jpg)

**New article:** click **New Article**, enter **Title** and **Content** (both required) and click **Save**. It appears on the front page at once.

![Form for a new article](docs/screenshots/admin-news-edit-en.jpg)

#### The text editor

News, FAQ, rules, imprint and game descriptions share one editor:

| Buttons | Do |
|---|---|
| Arrows | Undo and redo |
| **B** *I* U S `</>` | Bold, italic, underline, strikethrough, code |
| H1 H2 H3 | Headings |
| Lists | Bulleted or numbered list |
| Chain | Turn the selection into a link; an empty address removes it |
| Picture | Upload and insert an image |
| Video | Embed a YouTube or Vimeo video, with a preview image for privacy |
| `</>` (right) | Edit the HTML source |
| Red bin | **Careful:** deletes *all* uploaded images on the server, including title pictures of games. Admins only. |

---

### 5.3 FAQ Management

Questions and answers for the public FAQ page, listed in the order in which they were created.

![List of FAQ entries with the contact link](docs/screenshots/admin-faq-en.jpg)

- **New FAQ Entry:** enter **Question** and **Answer**, then **Save**
- **Pencil / red bin:** edit or delete an entry
- **FAQ settings:** `faq_contact_url` is the target of the "contact us" link on the FAQ page, a web address or `mailto:`

![Form for a new FAQ entry](docs/screenshots/admin-faq-edit-en.jpg)

---

### 5.4 Rules Editor

One text for the public Rules page. Write it in the [editor](#the-text-editor) and click **Save**; the change takes effect immediately.

![Rules editor](docs/screenshots/admin-rules-en.jpg)

---

### 5.5 Group Assigner Settings

Members give themselves server groups on the Assigner page. You decide which ones, sorted into categories such as "Country" or "Game".

![Assigner configuration](docs/screenshots/admin-assigner-en.jpg)

**General settings**

| Setting | Meaning |
|---|---|
| **Cooldown (seconds)** | Waiting time before a member may change their groups again; 0 = none |
| **Required server groups** | Only members of these groups may use the assigner; nothing ticked = everybody |

**Categories:** click **Add Category** and set

- **Name** of the category
- **Max. selection**: how many of its groups one member may have (1 to 50)
- **Icon**, picked from a list
- **Server groups in this category**: only ticked groups are offered

The arrows move a category up or down, the bin removes it. Nothing is stored until you click **Save**.

> Never put admin or moderator groups into a category.

---

### 5.6 Imprint / Legal Notice

Many countries require a legal notice. Open **Configuration → Edit Imprint**.

![Imprint settings (sample data)](docs/screenshots/admin-imprint-en.jpg)

| Setting | Meaning |
|---|---|
| **Imprint enabled** | Shows the imprint link in the footer |
| **URL** | `imprint.php` opens the built-in page; an external address works too |
| **Content** | Text of the built-in page |

The address in the picture is sample data.

---

### 5.7 Website Configuration

**Configuration** leads to all settings pages. Settings without a page of their own are listed there with their raw value; **Save All Settings** stores them.

![Configuration overview](docs/screenshots/admin-config-en.jpg)

#### General settings

![General settings](docs/screenshots/admin-general-en.jpg)

| Setting | Meaning |
|---|---|
| **TS Server Name (Display)** | Shown instead of the IP address in the sidebar and login dialog, also in browser tab and footer |
| **Website Title (Navbar)** | Text at the top left of the navigation |
| **Base URL** | Full address of the website, e.g. `https://example.com` |
| **Login: Poke client** | Pokes the TeamSpeak client during a login attempt |
| **Timezone** | PHP time zone, e.g. `Europe/Berlin` |
| **Cloudflare active** | Only if the website runs behind Cloudflare |
| **FAQ Contact Link** | Same value as in the FAQ settings |

The page also holds the [icon synchronisation](#59-manual-teamspeak-icon-synchronization) and the [favicon and site icon](#510-favicon--site-icon-management).

#### Admin status widget

A box on the website which shows who of your team is online.

![Admin status widget settings](docs/screenshots/admin-adminstatus-en.jpg)

| Setting | Meaning |
|---|---|
| **Widget enabled** | Shows the box |
| **Hide offline users** | Lists only people who are online |
| **Offline collapsed by default** | Offline entries appear after a click |
| **Display mode** | Grouped, grouped without empty groups, list, or list with online people first |
| **Server Groups to Display** | Whose members appear |
| **Ignored Users** | Ticked people stay out of the box. Save the groups first, then this list fills. |

#### Cache times

How long data from the TeamSpeak server is reused, in seconds. Smaller values are fresher but put more load on the server.

![Cache times](docs/screenshots/admin-cache-en.jpg)

There is one value each for server info, client list, channel list, server groups, channel groups, ban list, admin status, server icons, languages and login codes.

#### Online record

The highest number of players online so far, with date and time. It is updated automatically; here you can correct or reset it.

![Online record](docs/screenshots/admin-onlinerecord-en.jpg)

#### Channel viewer

Ticked channels are hidden in the public channel tree. The box in the table head ticks all at once. Channels with a password are hidden anyway.

![Hidden channels of the viewer](docs/screenshots/admin-viewer-en.jpg)

#### TeamSpeak connection

A warning has to be confirmed first: wrong values cut the website off the server.

![TeamSpeak connection settings (sample data)](docs/screenshots/admin-query-en.jpg)

| Setting | Meaning |
|---|---|
| **Server Address** | IP or host name of the TeamSpeak server |
| **ServerQuery Port** | Usually 10011 |
| **ServerQuery Username / Password** | Query account of the website |
| **Display Name in Query** | Name under which the website connects |
| **Public Server IP** | Address used by the connect links |
| **TeamSpeak Voice Port** | Usually 9987 |

---

### 5.8 Theme Background Images

Under **Themes** every design can get its own background picture: Neon, Glass, Dark, Light and the four Acrylic variants.

![Theme backgrounds](docs/screenshots/admin-themes-en.jpg)

1. Choose a JPEG, PNG or WebP file (8 MB at most) on the card of the theme
2. Click **Upload**. The picture is scaled to a width of 1920 px.

The label on each card shows the state: **Own image**, **Picsum fallback** (a random Picsum photo is used) or **Own image only** (Neon and Dark have a solid background without your picture). **Remove** returns to the default. Changes apply at once.

---

### 5.9 Manual TeamSpeak Icon Synchronization

New icons on the TeamSpeak server can take a while to show up. To load them at once, open **Configuration → Edit General Settings**, go to **TeamSpeak Channel & Group Icons** and click **Synchronize icons from server**.

---

### 5.10 Favicon & Site-Icon Management

On the same page, under **Favicon & Site-Icon**:

- **Favicon:** PNG, JPEG, WebP or ICO; the sizes 16×16 and 32×32 are generated
- **Site-Icon:** a larger logo for home screens (Apple Touch Icon), also used as the logo in the navigation bar
- **Delete** returns to the default icon

---

### 5.11 SEO & Social Media Settings

**Configuration → Manage SEO Settings** controls how the website looks in search engines and when shared.

![SEO and social media settings](docs/screenshots/admin-seo-en.jpg)

| Setting | Meaning |
|---|---|
| **Sharing Image (OG:Image)** | Preview picture, cropped to 1200×630 px; **Delete** removes it |
| **Social Media Title (OG:Title)** | Title when shared; empty = website title |
| **Meta Description** | Short text for search engines, about 150–160 characters |

---

### 5.12 Managing Games

Click **Games**. The list shows order, name and genre; hidden games are marked. The pencil edits a game, the red bin deletes it with its screenshots. Its TeamSpeak channel stays.

![List of games](docs/screenshots/admin-games-en.jpg)

A game has a name (required), genre, group size, short text, description, cover image, colour, icon (Font Awesome 5), website and order. Smaller order numbers come first. Without the tick at **Show on website** the game is hidden but not deleted.

![Form for a new game with a help text](docs/screenshots/admin-game-form-en.jpg)

**TeamSpeak channels:** choose when the cover shows "Now Playing". Sub channels count too, and channels named like the game count automatically. One entry, for example "Just Chatting", can count all channels without a game of their own; exceptions such as AFK channels can be excluded there.

With **Create a TeamSpeak channel** ticked (default for new games), saving a game without a channel also creates one with its banner (see [Section 4.11](#411-banners-in-the-teamspeak-client)).

**Screenshots:** a saved game takes several pictures at once; each one has its own delete button.

![Screenshots of a game](docs/screenshots/admin-game-media-en.jpg)

**Texts in several languages:** open a saved game and pick a language under **Translations**; green marks existing ones. You can translate genre, group size, short text and description; the name stays. The original is shown below each field. Speakers of the original language see your original, everybody else sees their language, then English, then the original. The original language is German by default; change it with `php tsw.phar config:set content_language en`.

![Translation of a game](docs/screenshots/admin-game-translate-en.jpg)

---

### 5.13 Roles and Access

| Role | May do |
|---|---|
| **Admin** | Everything, including settings and roles |
| **Editor** | News, FAQ, Games and Polls |

Give a role under **Configuration → Manage roles and access**:

- **To a person:** enter the client database ID or pick somebody who is online, choose the role, click **Add**. The bin takes the access away again.
- **To a TeamSpeak server group:** tick the group under Admin or Editor.

**Access to the video in the viewer** is set on the same page once video is [set up](#37-setting-up-video-optional).

The default guest group cannot be chosen, and you cannot remove your own admin access.

![Roles and access (sample names)](docs/screenshots/admin-roles-en.jpg)

> **Give the editor role only to people you trust.** Texts in news, FAQ and games are shown with unfiltered HTML, so an editor could place a script that runs in an admin's session.

---

### 5.14 Guided Tour and Help Texts

The admin dashboard starts a short tour on the first visit; the **Tour** button repeats it. The game list and the game form have tours of their own. Every button and option also shows a help text on mouse over or keyboard focus. Both exist in English and German.

![Guided tour on the dashboard](docs/screenshots/admin-tour-en.jpg)

When adding a control, give it a rule in `src/admin/_help.php` and a text `ADMIN_HELP_…` in both `admin.po` files. Tour steps are listed in `adminTour()` in `src/admin/_layout.php`.

---

### 5.15 Managing Polls

Admins and editors open **Polls** in the admin menu.

1. Enter the **question**.
2. Enter the **choices**, one per line, 2 to 12.
3. Optionally set when it **ends**, and whether more than one choice may be ticked.
4. Click **Start poll**.

The list below shows the votes. A poll can be closed, reopened and deleted. The choices cannot be edited afterwards; delete the poll and create a new one.

![Managing polls (sample data)](docs/screenshots/admin-polls-en.jpg)

---

## 6. Troubleshooting

### "I see raw text like LOGIN_CONFIRMATION_CODE instead of a real message"

This means a translation key is missing for your chosen language. The website could not find the translated text and showed the internal key name instead.

**Solution:** This is a software issue. Check whether your language's translation file is complete. If you are using a language that was recently added or if you customized the language files, compare with the English (`en/frontend.po`) file and add the missing entries.

### "The login poke never arrives"

- Make sure you are **connected to the TeamSpeak server** while trying to log in
- Check your TeamSpeak nickname is entered exactly correctly (including capital letters)
- Wait at least **2 minutes** between attempts — there is a built-in cooldown to prevent spam
- Check that TeamSpeak **poke notifications** are enabled in your client (right-click your server name → Edit → Notifications)

### "The imprint / rules / news I saved is not showing up"

- Clear the website cache: `php tsw.phar cache:clear`
- Wait a few seconds and reload the page
- If the problem persists, check that your database connection is working correctly

### "The admin panel says 403 Forbidden"

- Log in with your TeamSpeak account first
- Check which role the account has: `php tsw.phar admin:list` and `php tsw.phar admin:online`
- Editors only reach News, FAQ and Games
- Give yourself access again: `php tsw.phar admin:add <id> --role=admin`

### "The server status cannot be loaded: you are banned"

TeamSpeak bans an address for a few minutes after failed query logins. Wait until the time in the message has passed, then check the query login with `php tsw.phar config:get query_username` and set the password again with `php tsw.phar config:set query_password`.

### "The website shows outdated data / cached content"

Run the following in your terminal:

```bash
php tsw.phar cache:clear
```

This removes all cached pages and data. The next page load will fetch fresh data from the TeamSpeak server and database.

### "The server viewer shows nothing / all channels are empty"

- Your TeamSpeak server may be offline or unreachable from the web server
- TeamSpeak 3.15 or newer: ServerQuery is off until you [switch it on](#teamspeak)
- Check that the ServerQuery credentials in your configuration are correct
- Verify that the TeamSpeak server's ServerQuery port (default: `10011`) is reachable from your web server
- Check your web server's error log for connection errors

### "The statistics stay empty"

The cron job from [3.6](#36-the-cron-job) is missing or cannot reach TeamSpeak. Run `php src/private/cron/stats.php` as the web server user and read what it prints.

### "Notifications do not arrive"

- Press **Send a test** on the notifications page.
- Check that the browser and the operating system allow notifications for the website.
- Games must be ticked **and saved**.
- Messages about games need the cron job ([3.6](#36-the-cron-job)). Errors are written to `src/private/cache/push.log`.

### "Video does not connect"

- **No video in the viewer at all:** it is not [set up](#37-setting-up-video-optional), or `src/private/livekit.json` is missing or not readable for PHP.
- **The right server group is missing:** tick it under **Manage roles and access**. A newly given group counts after up to a minute.
- **The connection fails:** check `systemctl status livekit`, and that 7881/tcp and 7882/udp are open, also at your hosting provider. The room may also be full.
- **The camera does not open:** the website must run under `https://`, the browser must be allowed to use the camera, and no other program may be using it.
- **You cannot hear anybody:** voices only run through the TeamSpeak program.

### "I get a 500 Internal Server Error"

- Enable PHP error display temporarily and reload the page to see the actual error message
- Check the Apache error log: usually found at `/var/log/apache2/error.log`
- Common causes: missing Composer packages (run `composer install` in `src/` again), incorrect file permissions, or a database connection failure

---

## 7. Security Notes

- **Never share your ServerQuery credentials.** Anyone with ServerQuery access can control your TeamSpeak server. Do not use `serveradmin` for the website.
- **Serve only `src/`.** `src/private/` is protected by the shipped `.htaccess` rules; check that your web server honours them.
- **Keep `INSTALLER_LOCK` and `SETUP_LOCK` in place.**
- **Protect your backups.** They and `.reset-profile.json` contain passwords.
- **Guard `src/private/push-vapid.pem`.** It is the key that signs the notifications. It is created automatically, is part of `tsw.phar backup` and never belongs in a repository. With a new key everybody has to turn notifications on again.
- **Guard `src/private/livekit.json`.** It holds the key to the media server of the video and is part of `tsw.phar backup`. Run `bin/install-livekit.sh` again to get a new key.
- **Update your privacy policy.** Statistics, polls, "Who is up for it?" and notifications store personal data; notifications are delivered through the push service of the browser maker (for example Google, Mozilla, Apple or Microsoft).
- **Trust your editors** (see [Section 5.13](#513-roles-and-access)).
- **Keep your software up to date** (see [Section 3.5](#35-updating)).
- **All assets (JavaScript, CSS) are served locally** — no data is sent to external CDNs.

---

*Documentation for ts-website v3.0. Original software by [Wruczek](https://github.com/Wruczek/ts-website), fork and extensions by [nodedropweb](https://github.com/nodedropweb).*
