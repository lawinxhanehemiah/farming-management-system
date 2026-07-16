<?php
/**
 * Translation helper
 */

// Set default language
$lang = $_SESSION['lang'] ?? 'sw';
$available_langs = ['en', 'sw'];

// Validate language
if (!in_array($lang, $available_langs)) {
    $lang = 'sw';
}

// Load language file
$translations = require_once __DIR__ . "/../lang/{$lang}.php";

/**
 * Translate a key
 * 
 * @param string $key The translation key
 * @param array $params Optional parameters for placeholder replacement
 * @return string The translated text
 */
function __($key, $params = []) {
    global $translations;
    
    // Check if translation exists
    if (!isset($translations[$key])) {
        // Return the key if translation not found (for debugging)
        return $key;
    }
    
    $text = $translations[$key];
    
    // Replace placeholders if parameters provided
    if (!empty($params)) {
        foreach ($params as $placeholder => $value) {
            $text = str_replace('{' . $placeholder . '}', $value, $text);
        }
    }
    
    return $text;
}

/**
 * Echo translated text
 * 
 * @param string $key The translation key
 * @param array $params Optional parameters for placeholder replacement
 */
function _e($key, $params = []) {
    echo __($key, $params);
}

/**
 * Get language selector HTML
 * 
 * @return string HTML for language selector
 */
function getLanguageSelector() {
    $html = '<form method="post" action="" style="display:inline;">';
    $html .= '<select name="lang" onchange="this.form.submit()" style="padding:4px 8px;border:1px solid #ddd;border-radius:4px;font-size:13px;">';
    $html .= '<option value="sw" ' . ($_SESSION['lang'] ?? 'sw') === 'sw' ? 'selected' : '' . '>🇹🇿 Kiswahili</option>';
    $html .= '<option value="en" ' . ($_SESSION['lang'] ?? 'sw') === 'en' ? 'selected' : '' . '>🇬🇧 English</option>';
    $html .= '</select>';
    $html .= '</form>';
    return $html;
}

// Handle language change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['lang'])) {
    $lang = $_POST['lang'];
    if (in_array($lang, $available_langs)) {
        $_SESSION['lang'] = $lang;
        // Reload translations
        $translations = require_once __DIR__ . "/../lang/{$lang}.php";
    }
    // Redirect to same page to avoid form resubmission
    header('Location: ' . $_SERVER['REQUEST_URI']);
    exit;
}