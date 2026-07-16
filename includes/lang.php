<?php
/**
 * includes/lang.php
 * Language system — loads translation file and provides __() helper.
 * Must be included AFTER session_start() (which config.php handles).
 *
 * Usage in any page:
 *   require_once __DIR__ . '/includes/lang.php';
 *   echo __('btn_save');            // outputs "Hifadhi" or "Save"
 *   echo __('btn_save', 'en');      // force English
 */

// Supported languages
define('SUPPORTED_LANGS', ['sw' => 'Kiswahili', 'en' => 'English']);

// Determine current language
function getCurrentLang(): string {
    // Priority: GET (for switching) > SESSION > default
    if (!empty($_GET['setlang']) && array_key_exists($_GET['setlang'], SUPPORTED_LANGS)) {
        $_SESSION['lang'] = $_GET['setlang'];
        // Redirect to clean URL after setting language
        $url = strtok($_SERVER['REQUEST_URI'], '?');
        $params = $_GET;
        unset($params['setlang']);
        $qs = http_build_query($params);
        header('Location: ' . $url . ($qs ? '?'.$qs : ''));
        exit;
    }
    return $_SESSION['lang'] ?? 'sw';  // Default: Swahili
}

// Load translation strings
$GLOBALS['__lang']     = getCurrentLang();
$GLOBALS['__strings']  = [];

$langFile = __DIR__ . '/../lang/' . $GLOBALS['__lang'] . '.php';
if (file_exists($langFile)) {
    $GLOBALS['__strings'] = require $langFile;
}

// Fallback to Swahili if key missing
$swFile = __DIR__ . '/../lang/sw.php';
$GLOBALS['__strings_sw'] = file_exists($swFile) ? require $swFile : [];

/**
 * Translate a key.
 * @param string $key   Translation key, e.g. 'btn_save'
 * @param mixed  $default  Fallback string (if null, uses Swahili fallback)
 */
function __(string $key, ?string $default = null): string {
    if (isset($GLOBALS['__strings'][$key])) {
        return htmlspecialchars($GLOBALS['__strings'][$key], ENT_QUOTES, 'UTF-8');
    }
    if (isset($GLOBALS['__strings_sw'][$key])) {
        return htmlspecialchars($GLOBALS['__strings_sw'][$key], ENT_QUOTES, 'UTF-8');
    }
    return htmlspecialchars($default ?? $key, ENT_QUOTES, 'UTF-8');
}

/**
 * Raw (unescaped) translation — for use in PHP logic comparisons.
 */
function __r(string $key, ?string $default = null): string {
    if (isset($GLOBALS['__strings'][$key])) return $GLOBALS['__strings'][$key];
    if (isset($GLOBALS['__strings_sw'][$key])) return $GLOBALS['__strings_sw'][$key];
    return $default ?? $key;
}
