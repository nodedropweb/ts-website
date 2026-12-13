<?php

use Wruczek\TSWebsite\TeamSpeakThemes;
use Wruczek\TSWebsite\Utils\TemplateUtils;

require_once __DIR__ . "/private/php/load.php";

TemplateUtils::i()->renderTemplate("teamspeak", ["themes" => TeamSpeakThemes::available()]);
