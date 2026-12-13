<?php
/**
 * Admin authentication guard.
 * Include at the top of every admin page.
 *
 * Checks:
 *  1. User is logged in via TS3 (Auth::isLoggedIn())
 *  2. User has a role: admin (everything) or editor (news, FAQ, games)
 *
 * Roles are managed on admins.php or with "php tsw.phar admin:add", see Roles.php
 */

require_once __DIR__ . "/../private/php/load.php";

use Wruczek\TSWebsite\Auth;
use Wruczek\TSWebsite\Config;
use Wruczek\TSWebsite\I18n;
use Wruczek\TSWebsite\Roles;

// __a() may not be available when _auth.php is included directly
// by API endpoints that don't load _layout.php (e.g. theme-upload.php).
// Define it here as a fallback so _403.php can always call it safely.
if (!function_exists('__a')) {
    function __a(string $msgid, array $args = []): string {
        return I18n::t($msgid, 'admin', $args);
    }
}

function currentRole(): ?string {
    return Auth::isLoggedIn() ? Roles::of(Auth::getCldbid()) : null;
}

function isAdmin(): bool {
    return currentRole() === Roles::ADMIN;
}

function requireAdmin(): void {
    if (!isAdmin()) {
        denyAccess();
    }
}

/** For news, FAQ and games: editors and admins */
function requireEditor(): void {
    if (currentRole() === null) {
        denyAccess();
    }
}

function denyAccess(): never {
    http_response_code(403);
    $loginUrl = '../?openlogin=1';
    include __DIR__ . '/_403.php';
    exit;
}
