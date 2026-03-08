<?php
/**
 * DJ Ymmude Module
 * Displays the shared broadcast player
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

// Register our assets
$wa->registerStyle("mod_dj_ymmude", "media/mod_dj_ymmude/css/djymmude.css");
$wa->registerScript("mod_dj_ymmude", "media/mod_dj_ymmude/js/djymmude.js", [], ["defer" => true]);

$wa->useStyle("mod_dj_ymmude");
$wa->useScript("mod_dj_ymmude");

// Get module params
$autoplay = $params->get("autoplay", 1);
$showNext = $params->get("show_next", 1);
$showProgress = $params->get("show_progress", 1);
$theme = $params->get("theme", "dark");

// Get initial state from plugin
$state = ModDjYmmudeHelper::getInitialState();

// Pass config to JS
$config = [
    "ajaxUrl" => Uri::root() . "index.php?option=com_ajax&task=djymmude.getstate",
    "skipUrl" => Uri::root() . "index.php?option=com_ajax&task=djymmude.skip",
    "popupUrl" => Uri::root() . "index.php?option=com_ajax&task=djymmude.popup",
    "autoplay" => (bool) $autoplay,
    "showNext" => (bool) $showNext,
    "showProgress" => (bool) $showProgress,
    "theme" => $theme,
    "initialState" => $state,
    "moduleId" => $module->id
];

$document->addScriptOptions("djYmmude", $config);

// Render module
require ModuleHelper::getLayoutPath("mod_dj_ymmude", $params->get("layout", "default"));
