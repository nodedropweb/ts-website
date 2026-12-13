# ts-website — User & Administrator Documentation

![ts-website home page](docs/screenshots/home.png)

**Version:** 3.0 · **Language:** English  
*🇩🇪 [Installation auf Deutsch, für Gamer erklärt](README.de.md) · [Deutsche Dokumentation](docs/README.de.md)*

---

## Screenshots

| Games | Server viewer |
|---|---|
| ![Games](docs/screenshots/games-wide.jpg) | ![Server viewer](docs/screenshots/viewer-wide.jpg) |

**On a phone**

<img src="docs/screenshots/games-narrow.jpg" alt="Games, On a phone" width="270"> <img src="docs/screenshots/viewer-narrow.jpg" alt="Server viewer, On a phone" width="270">

---

## Table of Contents

1. [What is ts-website?](#1-what-is-ts-website)
   - 1.1 [Why this fork exists](#11-why-this-fork-exists)
   - 1.2 [Compared with the original](#12-compared-with-the-original)
2. [What You Need Before You Start](#2-what-you-need-before-you-start)
3. [Installation](#3-installation)
   - 3.1 [Getting the files](#31-getting-the-files)
   - 3.2 [Running the Web Installer](#32-running-the-web-installer)
   - 3.3 [Setting Up Your First Admin Account](#33-setting-up-your-first-admin-account)
   - 3.4 [The tsw.phar Command-Line Tool](#34-the-tswphar-command-line-tool)
   - 3.5 [Updating](#35-updating)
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

## 2. What You Need Before You Start

Before installing ts-website, make sure the following are in place. If you are not managing the server yourself, ask your hosting provider or server administrator.

| Requirement | Details |
|---|---|
| **Web server** | Apache 2.4 or newer, with `mod_rewrite` enabled |
| **PHP** | Version 8.4 or newer |
| **PHP extensions** | `pdo_mysql`, `mysqli`, `mbstring`, `json`, `ctype`, `tokenizer`, `curl` |
| **Database** | MariaDB 10.5+ or MySQL 8.0+ |
| **Composer** | PHP package manager (for installing dependencies) |
| **TeamSpeak 3 server** | Version 3.10.0 or newer, with ServerQuery access |
| **TeamSpeak ServerQuery login** | A query username and password with at least read permissions |
| **SSH or terminal access** | Required for Composer and the `tsw.phar` tool |

**What is ServerQuery?**  
TeamSpeak 3 has a built-in remote administration interface called "ServerQuery". It lets external programs (like ts-website) read information from and send commands to the server. You configure the ServerQuery credentials in your TeamSpeak server configuration or via the TS3 server admin tools.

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
| `backup [--without-media]` | Saves database, settings and uploads to `backups/` |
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

The **Games** page shows the games of your community, each with its own page. The home page shows five of them: the ones being played first, the others at random.

A cover shows **Now Playing** with the number of people, as long as somebody sits in a TeamSpeak channel of that game.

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

## 5. The Admin Panel

### 5.1 Accessing the Admin Panel

Log in on the website and click **Admin**, or open `http://your-domain.com/admin/`. You need a role (see [Section 5.13](#513-roles-and-access)). A "403 Forbidden" page means that you are not logged in, or that your TeamSpeak account has no role or not the one needed for this page.

---

### 5.2 News

The **News** section lets you post announcements and updates for your community.

**To create a new news post:**

1. In the admin panel, click **News**
2. Click **New Post** (or the equivalent button)
3. Enter a **title** and the **content** of your post
4. Click **Save**

The post will immediately appear on the website's front page.

**To edit or delete a post:**

Click the edit icon (pencil) or delete icon (trash can) next to any existing post in the list.

News posts use a modern Rich Text Editor (Lexical) that supports text formatting, image uploads, YouTube/Vimeo video embeds (with automatic privacy thumbnails), and a CodeMirror-powered HTML source code editor.

---

### 5.3 FAQ Management

The **FAQ** section lets you manage a list of frequently asked questions that appear on the public FAQ page.
It also contains the general FAQ settings (e.g., the Contact URL).

**To add a new FAQ entry:**

1. Click **FAQ** in the admin navigation
2. Click **Add Question**
3. Enter the **question** and the **answer**
4. Click **Save**

**To reorder questions:** Drag and drop the entries in the list (if supported), or edit their order numbers.

**To edit or delete:** Click the corresponding icons next to each entry.

---

### 5.4 Rules Editor

The **Rules** editor lets you write and update your community's rules. The rules are displayed publicly on the Rules page.

The editor supports basic text formatting. Write your rules in the text area and click **Save**. The change takes effect immediately.

---

### 5.5 Group Assigner Settings

The **Group Assigner** admin section lets you control which TeamSpeak server groups community members can assign themselves to.

**To enable a group for self-assignment:**

1. Click **Assigner** in the admin navigation
2. You will see a list of all server groups from your TeamSpeak server
3. Toggle the switch next to a group to make it available (or unavailable) in the public Group Assigner

Only groups you explicitly enable will be visible to users on the Assigner page. Groups that you do not enable (including admin groups) will never appear there.

**Use case examples:**

- A "Game: Minecraft" group that players can add themselves to
- A "Notifications: Events" opt-in group for event announcements
- A "Language: English" self-sorting group

---

### 5.6 Imprint / Legal Notice

In many countries (especially in the EU), websites are legally required to display an "imprint" or legal notice with contact information. The **Imprint** section lets you manage this.

**To configure the imprint:**

1. Click the appropriate link in the admin panel (may be listed under configuration or as a separate menu item)
2. Navigate to **Imprint Edit**
3. **Enable imprint:** Toggle this on if you need to display a legal notice
4. **Imprint URL:** Enter the web address of your full legal notice page (this can be an external page, e.g. on your personal website)
5. **Imprint content:** Enter the text that should be shown (if the imprint is displayed inline rather than via a link)
6. Click **Save**

When the imprint is enabled, a link labeled **"Imprint"** (or the translated equivalent in the visitor's language) will appear in the website footer.

---

### 5.7 Website Configuration

The **Config** section contains general settings for your website.

Common settings include:

| Setting | Description |
|---|---|
| **Website Title** | The name shown in the browser tab and page title |
| **Navigation Brand** | The name shown in the top-left corner of the navigation bar |
| **TeamSpeak Server Address** | The address players use to connect (shown on the viewer page) |
| **News enabled** | Show or hide the news section |
| **Bans enabled** | Show or hide the public ban list |
| **Assigner enabled** | Show or hide the group assigner feature |

After changing any setting, click **Save**. Most changes take effect immediately; if something does not update, try clearing the cache with `php tsw.phar cache:clear`.

---

### 5.8 Theme Background Images

The four **Acrylic** themes each support a custom background image that replaces the default Picsum photo. This is managed in the **Themes** section of the admin panel.

**To upload a custom background:**

1. Open the admin panel and click **Themes** in the navigation bar
2. You will see four cards — one for each Acrylic theme variant
3. Each card shows the current background (or a placeholder if none has been uploaded yet)
4. Click **Browse** (or **Choose image…**) on the card for the theme you want to update
5. Select a JPEG, PNG, or WebP image from your computer (maximum 8 MB)
6. Click **Upload**
7. The image is automatically scaled to a maximum width of 1920 pixels and saved as JPEG on the server
8. The page reloads and shows a preview of the uploaded image

**Badge indicators:**

- **Custom image** (green) — a custom image has been uploaded for this theme
- **Picsum fallback** (grey) — no custom image exists; the theme uses a random Picsum photo

**To remove a custom image:**

Click the **Remove** button (red, trash icon) on the theme card. The theme will revert to the Picsum fallback immediately.

> **Note:** Changes to background images take effect for all visitors as soon as the upload or removal is confirmed — there is no cache to clear.

---

### 5.9 Manual TeamSpeak Icon Synchronization

If you add or change icons on your TeamSpeak server (e.g., for new server groups or client icons), the website may still show the old ones or none at all due to caching. You can manually force a synchronization to update the local icon cache:

1. In the admin panel, navigate to **Config -> General Settings**
2. Scroll down to the **TeamSpeak Channel & Group Icons** section
3. Click the **Synchronize icons from server** button

The website will immediately download all missing or updated icons from the TeamSpeak server. A success message will appear once the process is complete.

---

### 5.10 Favicon & Site-Icon Management

You can customize the icons that appear in the browser tab and on mobile home screens:

1. In the admin panel, navigate to **Config -> General Settings**
2. Scroll to the **Favicon & Site-Icon** section
3. **Favicon**: Upload an image (PNG, JPEG, WebP, or ICO). The system will automatically generate the required 16x16 and 32x32 sizes.
4. **Site-Icon**: Upload a larger logo (Apple Touch Icon). This icon will also be used as the **main logo in the navigation bar**.
5. Use the **Delete** button next to each icon to revert to the default TeamSpeak icons at any time.

---

### 5.11 SEO & Social Media Settings

To improve how your website appears in search engines and when shared on platforms like Discord or Facebook:

1. In the admin panel, navigate to **Config -> SEO & Social Media**
2. **Meta Description**: Enter a concise summary of your community (recommended: 150-160 characters). This text is used by search engines.
3. **Social Media Title (OG:Title)**: Set a specific title for social media shares. If left empty, the default Website Title will be used.
4. **Sharing Image (OG:Image)**: Upload a high-quality preview image. The system will **automatically resize and crop** it to the optimal 1200x630 pixel format for social media platforms.

Changes take effect immediately. You can verify the appearance using tools like the Facebook Sharing Debugger.

---

### 5.12 Managing Games

Click **Games** in the admin panel. A game has a name, genre, group size, short text, description, cover image, colour, icon, website and order. **Show on website** hides a game without deleting it. The order applies to the Games page.

**Texts in several languages:** open a saved game and pick a language under **Translations**. You can translate genre, group size, short text and description; the name stays. Speakers of the original language see your original, everybody else sees their language, then English, then the original. The original language is German by default; change it with `php tsw.phar config:set content_language en`.

Under **TeamSpeak channels** you choose when the cover shows "Now Playing". Sub channels count too, and channels named like the game count automatically. One entry, for example "Just Chatting", can count all channels without a game of their own; exceptions such as AFK channels can be excluded there.

---

### 5.13 Roles and Access

| Role | May do |
|---|---|
| **Admin** | Everything, including settings and roles |
| **Editor** | News, FAQ and Games |

Give a role under **Config → Manage roles and access**, to single people or to a TeamSpeak server group. The default guest group cannot be chosen, and you cannot remove your own admin access.

> **Give the editor role only to people you trust.** Texts in news, FAQ and games are shown with unfiltered HTML, so an editor could place a script that runs in an admin's session.

### 5.14 Guided Tour and Help Texts

The admin dashboard starts a short tour on the first visit; the **Tour** button repeats it. The game list and the game form have tours of their own. Every button and option also shows a help text on mouse over or keyboard focus. Both exist in English and German.

When adding a control, give it a rule in `src/admin/_help.php` and a text `ADMIN_HELP_…` in both `admin.po` files. Tour steps are listed in `adminTour()` in `src/admin/_layout.php`.

**Careful:** the red bin in the text editor's toolbar deletes *all* uploaded pictures, including title pictures of games.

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
- Check that the ServerQuery credentials in your configuration are correct
- Verify that the TeamSpeak server's ServerQuery port (default: `10011`) is reachable from your web server
- Check your web server's error log for connection errors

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
- **Trust your editors** (see [Section 5.13](#513-roles-and-access)).
- **Keep your software up to date** (see [Section 3.5](#35-updating)).
- **All assets (JavaScript, CSS) are served locally** — no data is sent to external CDNs.

---

*Documentation for ts-website v3.0. Original software by [Wruczek](https://github.com/Wruczek/ts-website), fork and extensions by [nodedropweb](https://github.com/nodedropweb).*
