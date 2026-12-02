<?php
/**
 * Plugin Name:       SMARTini Bedienhilfen
 * Description:       Ein Symbol öffnet ein Popup mit Bedienhilfen für Besucher: Textgröße, Zeilenhöhe, Kontrast, Graustufen, Lesemaske und mehr. Ohne Cookies, ohne fremde Server, ohne Abhängigkeiten.
 * Version:           1.1.1
 * Requires at least: 6.5
 * Requires PHP:      8.2
 * Author:            SMARTini
 * Text Domain:       smartini-bedienhilfen
 * Domain Path:       /languages
 * Update URI:        https://github.com/smartinist/smartini-bedienhilfen
 */

if (!defined('ABSPATH')) { exit; }

define('SMRT_BH_VERSION', '1.1.1');
define('SMRT_BH_FILE', __FILE__);
define('SMRT_BH_DIR', plugin_dir_path(__FILE__));
define('SMRT_BH_URL', plugin_dir_url(__FILE__));
define('SMRT_BH_OPTION', 'smrt_bh_settings');

add_action('init', function () {
    load_plugin_textdomain('smartini-bedienhilfen', false, dirname(plugin_basename(SMRT_BH_FILE)) . '/languages');
});

/**
 * Functions offered in the popup, in display order.
 * Key => [label, group]. Labels are translated at call time.
 */
function smrt_bh_features(): array {
    return [
        'textsize'   => [__('Größerer Text', 'smartini-bedienhilfen'), 'text'],
        'lineheight' => [__('Zeilenhöhe', 'smartini-bedienhilfen'), 'text'],
        'align'      => [__('Textausrichtung', 'smartini-bedienhilfen'), 'text'],
        'font'       => [__('Lesbare Schrift', 'smartini-bedienhilfen'), 'text'],
        'contrast'   => [__('Kontrast', 'smartini-bedienhilfen'), 'visual'],
        'gray'       => [__('Graustufen', 'smartini-bedienhilfen'), 'visual'],
        'images'     => [__('Bilder ausblenden', 'smartini-bedienhilfen'), 'visual'],
        'motion'     => [__('Animationen anhalten', 'smartini-bedienhilfen'), 'visual'],
        'links'      => [__('Links hervorheben', 'smartini-bedienhilfen'), 'nav'],
        'mask'       => [__('Lesemaske', 'smartini-bedienhilfen'), 'nav'],
        'focus'      => [__('Umrissfokus', 'smartini-bedienhilfen'), 'nav'],
        'structure'  => [__('Seitenstruktur', 'smartini-bedienhilfen'), 'nav'],
    ];
}

function smrt_bh_positions(): array {
    return [
        'bottom-right' => __('Unten rechts', 'smartini-bedienhilfen'),
        'bottom-left'  => __('Unten links', 'smartini-bedienhilfen'),
        'middle-right' => __('Seitenmitte rechts', 'smartini-bedienhilfen'),
        'middle-left'  => __('Seitenmitte links', 'smartini-bedienhilfen'),
        'top-right'    => __('Oben rechts', 'smartini-bedienhilfen'),
        'top-left'     => __('Oben links', 'smartini-bedienhilfen'),
    ];
}

function smrt_bh_storage_modes(): array {
    return [
        'off'     => __('Aus (nur aktueller Seitenaufruf)', 'smartini-bedienhilfen'),
        'session' => __('Nur für die Sitzung (sessionStorage)', 'smartini-bedienhilfen'),
        'local'   => __('Dauerhaft (localStorage)', 'smartini-bedienhilfen'),
    ];
}

function smrt_bh_defaults(): array {
    return [
        'icon_color'   => '#1f2a44',
        'icon_size'    => 48,
        'position'     => 'bottom-right',
        'offset_x'     => 16,
        'offset_y'     => 16,
        'hide_mobile'  => false,
        'accent_color' => '#1f2a44',
        'label'        => __('Bedienhilfen', 'smartini-bedienhilfen'),
        'features'     => array_fill_keys(array_keys(smrt_bh_features()), true),
        'storage'      => 'session',
    ];
}

/** Stored settings merged over the defaults, so the plugin works right after activation. */
function smrt_bh_settings(): array {
    $defaults = smrt_bh_defaults();
    $stored   = get_option(SMRT_BH_OPTION, []);
    if (!is_array($stored)) { $stored = []; }
    $settings = array_merge($defaults, array_intersect_key($stored, $defaults));
    $features = is_array($settings['features']) ? $settings['features'] : [];
    $settings['features'] = array_merge($defaults['features'], array_intersect_key($features, $defaults['features']));
    return $settings;
}

/** WCAG contrast ratio of a hex colour against white (the widget draws white on both colours). */
function smrt_bh_contrast_on_white(string $hex): float {
    $hex = ltrim($hex, '#');
    if (strlen($hex) === 3) { $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2]; }
    if (!preg_match('/^[0-9a-f]{6}$/i', $hex)) { return 1.0; }
    $lum = 0.0;
    foreach ([[0, 0.2126], [2, 0.7152], [4, 0.0722]] as [$pos, $weight]) {
        $c = hexdec(substr($hex, $pos, 2)) / 255;
        $lum += $weight * ($c <= 0.04045 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4);
    }
    return 1.05 / ($lum + 0.05);
}

require_once SMRT_BH_DIR . 'includes/frontend.php';
require_once SMRT_BH_DIR . 'includes/updater.php';
if (is_admin()) {
    require_once SMRT_BH_DIR . 'includes/settings.php';
}
