<?php
/**
 * Frontend: decides where the widget loads and hands its configuration to the script.
 */

if (!defined('ABSPATH')) { exit; }

/** The widget stays out of builders, the Customizer, previews of blocks, feeds and embeds. */
function smrt_bh_should_load(): bool {
    if (is_admin() || is_feed() || is_embed() || is_customize_preview() || wp_doing_ajax()) { return false; }
    if (wp_is_json_request() || (defined('REST_REQUEST') && REST_REQUEST)) { return false; }
    if (defined('IFRAME_REQUEST') && IFRAME_REQUEST) { return false; }
    // Bricks: builder panel, its preview frame and builder calls.
    if (function_exists('bricks_is_builder') && bricks_is_builder()) { return false; }
    if (function_exists('bricks_is_builder_call') && bricks_is_builder_call()) { return false; }
    // phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only context detection
    foreach (['bricks', 'brickspreview', 'elementor-preview', 'wp_theme_preview', 'customize_changeset_uuid'] as $param) {
        if (isset($_GET[$param])) { return false; }
    }
    // phpcs:enable
    return (bool) apply_filters('smrt_bh_should_load', true);
}

function smrt_bh_asset_version(string $file): string {
    $path = SMRT_BH_DIR . $file;
    return file_exists($path) ? (string) filemtime($path) : SMRT_BH_VERSION;
}

add_action('wp_enqueue_scripts', function () {
    if (!smrt_bh_should_load()) { return; }

    $settings = smrt_bh_settings();
    $features = array_keys(array_filter($settings['features']));
    if (!$features) { return; }

    // Page rules: every selector depends on a data-smrt-bh-* attribute on <html>,
    // so nothing applies while no function is active. Inlined: no request, no layout shift.
    $page_css = (string) file_get_contents(SMRT_BH_DIR . 'assets/page.css');
    wp_register_style('smrt-bh-page', false, [], SMRT_BH_VERSION);
    wp_enqueue_style('smrt-bh-page');
    wp_add_inline_style('smrt-bh-page', $page_css);

    wp_enqueue_script('smrt-bh-widget', SMRT_BH_URL . 'assets/widget.js', [], smrt_bh_asset_version('assets/widget.js'), ['strategy' => 'defer', 'in_footer' => true]);

    $labels = [];
    foreach (smrt_bh_features() as $key => [$label]) { $labels[$key] = $label; }

    $config = [
        'label'      => $settings['label'],
        'iconColor'  => $settings['icon_color'],
        'accent'     => $settings['accent_color'],
        'size'       => (int) $settings['icon_size'],
        'position'   => $settings['position'],
        'offsetX'    => (int) $settings['offset_x'],
        'offsetY'    => (int) $settings['offset_y'],
        'hideMobile' => (bool) $settings['hide_mobile'],
        'features'   => $features,
        'storage'    => $settings['storage'],
        'cssUrl'     => SMRT_BH_URL . 'assets/widget.css?ver=' . smrt_bh_asset_version('assets/widget.css'),
        'i18n'       => [
            'features'      => $labels,
            'groupText'     => __('Text', 'smartini-bedienhilfen'),
            'groupVisual'   => __('Darstellung', 'smartini-bedienhilfen'),
            'groupNav'      => __('Orientierung', 'smartini-bedienhilfen'),
            'reset'         => __('Alle Einstellungen zurücksetzen', 'smartini-bedienhilfen'),
            'resetDone'     => __('Alle Einstellungen wurden zurückgesetzt.', 'smartini-bedienhilfen'),
            'close'         => __('Schließen', 'smartini-bedienhilfen'),
            'back'          => __('Zurück zur Übersicht', 'smartini-bedienhilfen'),
            'on'            => __('eingeschaltet', 'smartini-bedienhilfen'),
            'off'           => __('ausgeschaltet', 'smartini-bedienhilfen'),
            'stateOff'      => __('Aus', 'smartini-bedienhilfen'),
            /* translators: 1: current level, 2: number of levels */
            'level'         => __('Stufe %1$s von %2$s', 'smartini-bedienhilfen'),
            'active'        => __('Bedienhilfen sind aktiv', 'smartini-bedienhilfen'),
            'alignLeft'     => __('Linksbündig', 'smartini-bedienhilfen'),
            'alignRight'    => __('Rechtsbündig', 'smartini-bedienhilfen'),
            'contrastDark'  => __('Dunkel', 'smartini-bedienhilfen'),
            'contrastLight' => __('Hell', 'smartini-bedienhilfen'),
            'contrastHigh'  => __('Hoch', 'smartini-bedienhilfen'),
            /* translators: %s: heading level 1 to 6 */
            'heading'       => __('Überschrift Ebene %s', 'smartini-bedienhilfen'),
            'noHeadings'    => __('Auf dieser Seite wurden keine Überschriften gefunden.', 'smartini-bedienhilfen'),
            'structureHint' => __('Eine Überschrift auswählen, um dorthin zu springen.', 'smartini-bedienhilfen'),
        ],
    ];
    wp_add_inline_script('smrt-bh-widget', 'window.smrtBhConfig = ' . wp_json_encode($config, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) . ';', 'before');
}, 20);

/**
 * Restores stylesheet-driven functions before the first paint when visitors' choices are kept,
 * so a dark-contrast page does not flash bright on every navigation. Reads only what the
 * widget itself wrote; nothing is printed when storage is off.
 */
add_action('wp_head', function () {
    if (!smrt_bh_should_load()) { return; }
    $settings = smrt_bh_settings();
    if (!in_array($settings['storage'], ['session', 'local'], true) || !array_filter($settings['features'])) { return; }
    $store = $settings['storage'] === 'local' ? 'localStorage' : 'sessionStorage';
    $hide  = $settings['hide_mobile'] ? 'if(matchMedia("(max-width:767px)").matches)return;' : '';
    $js = '(function(){try{' . $hide . 'var r=JSON.parse(window.' . $store . '.getItem("smrt-bh-state")||"null");'
        . 'if(!r||!r.a)return;var d=document.documentElement;for(var k in r.a){'
        . 'if(/^[a-z]{1,12}$/.test(k)&&/^[a-z0-9]{1,12}$/.test(r.a[k]))d.setAttribute("data-smrt-bh-"+k,r.a[k]);}'
        . '}catch(e){}})();';
    wp_print_inline_script_tag($js, ['id' => 'smrt-bh-early']);
}, 1);
