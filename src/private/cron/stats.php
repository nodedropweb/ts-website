<?php
// Counts who is on the TeamSpeak server. Run every five minutes from cron.
if (PHP_SAPI !== 'cli') exit;

// no visitor, no form: nothing to check
define('DISABLE_CSRF_CHECK', true);
$_SERVER['REQUEST_METHOD'] = 'GET';

require_once __DIR__ . '/../php/load.php';

// "who is up for it" is only valid until midnight
Wruczek\TSWebsite\Interest::i()->purge();

if (!Wruczek\TSWebsite\Stats::i()->record()) {
    fwrite(STDERR, date('c') . " TeamSpeak server not reachable, nothing recorded\n");
    exit(1);
}

Wruczek\TSWebsite\Push::i()->checkPlaying();
