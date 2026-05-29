<?php
/**
 * DJ Ymmude Module - Per-User Player with Crates
 * Displays personal player sourcing from y2meta Music Library
 */

defined("_JEXEC") or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Helper\ModuleHelper;

require_once __DIR__ . "/helper.php";

// Load assets
$document = Factory::getDocument();
$wa = $document->getWebAssetManager();

$wa->registerStyle("mod_dj_ymmude", "media/mod_dj_ymmude/css/djymmude.css");
$wa->registerScript("mod_dj_ymmude", "media/mod_dj_ymmude/js/djymmude.js", [], ["defer" => true]);

$wa->useStyle("mod_dj_ymmude");
$wa->useScript("mod_dj_ymmude");

// Get module params
$showNext = $params->get("show_next", 1);
$showProgress = $params->get("show_progress", 1);
$theme = $params->get("theme", "dark");

// Config for JS
$config = [
    "baseUrl" => Uri::root() . "index.php?option=com_ajax&plugin=djymmude&format=json",
    "showNext" => (bool) $showNext,
    "showProgress" => (bool) $showProgress,
    "theme" => $theme,
    "moduleId" => $module->id
];

$document->addScriptOptions("djYmmude", $config);

// Render module
require ModuleHelper::getLayoutPath("mod_dj_ymmude", $params->get("layout", "default"));
