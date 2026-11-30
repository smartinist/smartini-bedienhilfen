<?php
/**
 * Backend: one small settings page under "Einstellungen → Bedienhilfen" (Settings API).
 */

if (!defined('ABSPATH')) { exit; }

const SMRT_BH_PAGE = 'smrt-bh';

add_action('admin_menu', function () {
    add_options_page(
        __('SMARTini Bedienhilfen', 'smartini-bedienhilfen'),
        __('Bedienhilfen', 'smartini-bedienhilfen'),
        'manage_options',
        SMRT_BH_PAGE,
        'smrt_bh_render_page'
    );
});

add_filter('plugin_action_links_' . plugin_basename(SMRT_BH_FILE), function (array $links): array {
    array_unshift($links, '<a href="' . esc_url(admin_url('options-general.php?page=' . SMRT_BH_PAGE)) . '">' . esc_html__('Einstellungen', 'smartini-bedienhilfen') . '</a>');
    return $links;
});

add_action('admin_init', function () {
    register_setting('smrt_bh', SMRT_BH_OPTION, [
        'type'              => 'array',
        'sanitize_callback' => 'smrt_bh_sanitize',
        'default'           => [],
        'show_in_rest'      => false,
    ]);

    add_settings_section('smrt_bh_icon', __('Symbol', 'smartini-bedienhilfen'), '__return_null', SMRT_BH_PAGE);
    add_settings_field('icon_color', __('Farbe des Symbols', 'smartini-bedienhilfen'), 'smrt_bh_field_color', SMRT_BH_PAGE, 'smrt_bh_icon', ['key' => 'icon_color', 'min' => 3.0, 'label_for' => 'smrt-bh-icon_color']);
    add_settings_field('icon_size', __('Größe des Symbols', 'smartini-bedienhilfen'), 'smrt_bh_field_size', SMRT_BH_PAGE, 'smrt_bh_icon', ['label_for' => 'smrt-bh-icon_size']);
    add_settings_field('position', __('Position des Symbols', 'smartini-bedienhilfen'), 'smrt_bh_field_position', SMRT_BH_PAGE, 'smrt_bh_icon', ['label_for' => 'smrt-bh-position']);
    add_settings_field('hide_mobile', __('Mobil', 'smartini-bedienhilfen'), 'smrt_bh_field_hide_mobile', SMRT_BH_PAGE, 'smrt_bh_icon');

    add_settings_section('smrt_bh_popup', __('Popup', 'smartini-bedienhilfen'), '__return_null', SMRT_BH_PAGE);
    add_settings_field('accent_color', __('Akzentfarbe', 'smartini-bedienhilfen'), 'smrt_bh_field_color', SMRT_BH_PAGE, 'smrt_bh_popup', ['key' => 'accent_color', 'min' => 4.5, 'label_for' => 'smrt-bh-accent_color']);
    add_settings_field('label', __('Bezeichnung', 'smartini-bedienhilfen'), 'smrt_bh_field_label', SMRT_BH_PAGE, 'smrt_bh_popup', ['label_for' => 'smrt-bh-label']);
    add_settings_field('features', __('Funktionen', 'smartini-bedienhilfen'), 'smrt_bh_field_features', SMRT_BH_PAGE, 'smrt_bh_popup');

    add_settings_section('smrt_bh_storage', __('Einstellungen der Besucher', 'smartini-bedienhilfen'), '__return_null', SMRT_BH_PAGE);
    add_settings_field('storage', __('Einstellungen merken', 'smartini-bedienhilfen'), 'smrt_bh_field_storage', SMRT_BH_PAGE, 'smrt_bh_storage');
});

/** Everything that reaches the database passes through here. */
function smrt_bh_sanitize($input): array {
    $defaults = smrt_bh_defaults();
    $input    = is_array($input) ? $input : [];
    $clean    = [];

    foreach (['icon_color', 'accent_color'] as $key) {
        $color       = sanitize_hex_color(is_string($input[$key] ?? null) ? $input[$key] : '');
        $clean[$key] = $color ?: $defaults[$key];
    }

    $clean['icon_size'] = max(32, min(96, absint($input['icon_size'] ?? $defaults['icon_size'])));

    $position          = is_string($input['position'] ?? null) ? $input['position'] : '';
    $clean['position'] = array_key_exists($position, smrt_bh_positions()) ? $position : $defaults['position'];
    $clean['offset_x'] = max(0, min(500, (int) ($input['offset_x'] ?? $defaults['offset_x'])));
    $clean['offset_y'] = max(-500, min(500, (int) ($input['offset_y'] ?? $defaults['offset_y'])));
    if (!str_starts_with($clean['position'], 'middle')) { $clean['offset_y'] = max(0, $clean['offset_y']); }

    $clean['hide_mobile'] = !empty($input['hide_mobile']);

    $label          = sanitize_text_field(is_string($input['label'] ?? null) ? $input['label'] : '');
    $clean['label'] = $label !== '' ? mb_substr($label, 0, 60) : $defaults['label'];

    $chosen            = is_array($input['features'] ?? null) ? $input['features'] : [];
    $clean['features'] = [];
    foreach (array_keys(smrt_bh_features()) as $key) { $clean['features'][$key] = !empty($chosen[$key]); }

    $storage          = is_string($input['storage'] ?? null) ? $input['storage'] : '';
    $clean['storage'] = array_key_exists($storage, smrt_bh_storage_modes()) ? $storage : $defaults['storage'];

    return $clean;
}

function smrt_bh_name(string $key): string {
    return SMRT_BH_OPTION . '[' . $key . ']';
}

function smrt_bh_field_color(array $args): void {
    $key   = $args['key'];
    $min   = (float) $args['min'];
    $value = smrt_bh_settings()[$key];
    $ratio = smrt_bh_contrast_on_white($value);
    printf(
        '<input type="color" id="smrt-bh-%1$s" name="%2$s" value="%3$s" data-smrt-bh-contrast="%4$s" aria-describedby="smrt-bh-%1$s-hint">',
        esc_attr($key), esc_attr(smrt_bh_name($key)), esc_attr($value), esc_attr((string) $min)
    );
    printf('<p class="description" id="smrt-bh-%s-hint">', esc_attr($key));
    echo $key === 'icon_color'
        ? esc_html__('Fläche des runden Symbols. Die Figur darin ist weiß.', 'smartini-bedienhilfen')
        : esc_html__('Kopfzeile des Popups und Markierung aktiver Funktionen. Die Schrift darauf ist weiß.', 'smartini-bedienhilfen');
    echo '</p>';
    printf(
        '<div class="notice notice-warning inline smrt-bh-contrast-warning" role="status"%s><p>%s <span class="smrt-bh-ratio">%s</span></p></div>',
        $ratio >= $min ? ' hidden' : '',
        esc_html(sprintf(
            /* translators: %s: required contrast ratio, e.g. 4,5:1 */
            __('Der Kontrast zu Weiß reicht nicht. Nötig ist mindestens %s. Bitte eine dunklere Farbe wählen.', 'smartini-bedienhilfen'),
            number_format_i18n($min, 1) . ':1'
        )),
        esc_html(sprintf(
            /* translators: %s: current contrast ratio */
            __('Aktuell: %s', 'smartini-bedienhilfen'),
            number_format_i18n($ratio, 1) . ':1'
        ))
    );
}

function smrt_bh_field_size(): void {
    printf(
        '<input type="number" class="small-text" id="smrt-bh-icon_size" name="%s" value="%d" min="32" max="96" step="1" aria-describedby="smrt-bh-icon_size-hint"> px',
        esc_attr(smrt_bh_name('icon_size')), (int) smrt_bh_settings()['icon_size']
    );
    echo '<p class="description" id="smrt-bh-icon_size-hint">' . esc_html__('Durchmesser, 32 bis 96 px. Standard: 48 px.', 'smartini-bedienhilfen') . '</p>';
}

function smrt_bh_field_position(): void {
    $settings = smrt_bh_settings();
    printf('<select id="smrt-bh-position" name="%s">', esc_attr(smrt_bh_name('position')));
    foreach (smrt_bh_positions() as $value => $label) {
        printf('<option value="%s"%s>%s</option>', esc_attr($value), selected($settings['position'], $value, false), esc_html($label));
    }
    echo '</select>';
    printf(
        '<p><label>%s <input type="number" class="small-text" name="%s" value="%d" min="0" max="500" step="1"> px</label></p>',
        esc_html__('Abstand zum seitlichen Rand:', 'smartini-bedienhilfen'), esc_attr(smrt_bh_name('offset_x')), (int) $settings['offset_x']
    );
    printf(
        '<p><label>%s <input type="number" class="small-text" name="%s" value="%d" min="-500" max="500" step="1" aria-describedby="smrt-bh-offset-hint"> px</label></p>',
        esc_html__('Abstand zum oberen bzw. unteren Rand:', 'smartini-bedienhilfen'), esc_attr(smrt_bh_name('offset_y')), (int) $settings['offset_y']
    );
    echo '<p class="description" id="smrt-bh-offset-hint">' . esc_html__('Mit den Abständen weicht das Symbol anderen fest positionierten Elementen aus, zum Beispiel einem „Nach oben“-Button oder einem Chat. Bei „Seitenmitte“ verschiebt der zweite Wert das Symbol aus der Mitte: positiv nach unten, negativ nach oben.', 'smartini-bedienhilfen') . '</p>';
}

function smrt_bh_field_hide_mobile(): void {
    printf(
        '<label><input type="checkbox" name="%s" value="1"%s> %s</label>',
        esc_attr(smrt_bh_name('hide_mobile')), checked(smrt_bh_settings()['hide_mobile'], true, false),
        esc_html__('Auf schmalen Bildschirmen ausblenden (bis 767 px)', 'smartini-bedienhilfen')
    );
    echo '<p class="description">' . esc_html__('Dort stehen die Bedienhilfen dann nicht zur Verfügung, und gemerkte Einstellungen wirken nicht.', 'smartini-bedienhilfen') . '</p>';
}

function smrt_bh_field_label(): void {
    printf(
        '<input type="text" class="regular-text" id="smrt-bh-label" name="%s" value="%s" maxlength="60" aria-describedby="smrt-bh-label-hint">',
        esc_attr(smrt_bh_name('label')), esc_attr(smrt_bh_settings()['label'])
    );
    echo '<p class="description" id="smrt-bh-label-hint">' . esc_html__('Überschrift im Popup und Name des Symbols für Screenreader.', 'smartini-bedienhilfen') . '</p>';
}

function smrt_bh_field_features(): void {
    $active = smrt_bh_settings()['features'];
    echo '<fieldset><legend class="screen-reader-text">' . esc_html__('Funktionen', 'smartini-bedienhilfen') . '</legend>';
    foreach (smrt_bh_features() as $key => [$label]) {
        printf(
            '<label><input type="checkbox" name="%s" value="1"%s> %s</label><br>',
            esc_attr(smrt_bh_name('features') . '[' . $key . ']'), checked(!empty($active[$key]), true, false), esc_html($label)
        );
    }
    echo '</fieldset>';
    echo '<p class="description">' . esc_html__('Eine Funktion abschalten, wenn sie auf dieser Website nicht sauber wirkt. Sind alle abgeschaltet, erscheint das Symbol nicht.', 'smartini-bedienhilfen') . '</p>';
}

function smrt_bh_field_storage(): void {
    $current = smrt_bh_settings()['storage'];
    echo '<fieldset><legend class="screen-reader-text">' . esc_html__('Einstellungen merken', 'smartini-bedienhilfen') . '</legend>';
    foreach (smrt_bh_storage_modes() as $value => $label) {
        printf(
            '<label><input type="radio" name="%s" value="%s"%s> %s</label><br>',
            esc_attr(smrt_bh_name('storage')), esc_attr($value), checked($current, $value, false), esc_html($label)
        );
    }
    echo '</fieldset>';
    echo '<p class="description">' . esc_html__('„Aus“: Die Auswahl geht bei jedem Seitenwechsel verloren. „Nur für die Sitzung“: Sie bleibt, bis der Tab geschlossen wird. „Dauerhaft“: Sie bleibt, bis der Besucher sie zurücksetzt. Es wird kein Cookie gesetzt, und gespeichert wird erst, wenn ein Besucher eine Funktion einschaltet.', 'smartini-bedienhilfen') . '</p>';
    echo '<div class="notice notice-info inline"><p>' . esc_html__('Rechtlicher Hinweis: Auch sessionStorage und localStorage sind Speicherungen im Endgerät des Besuchers nach § 25 TDDDG. Bitte mit dem Datenschutzbeauftragten klären, ob die Speicherung als unbedingt erforderlich gilt, und sie in der Datenschutzerklärung nennen (Zweck, Speicherort, Dauer). Mit „Aus“ wird nichts gespeichert.', 'smartini-bedienhilfen') . '</p></div>';
}

function smrt_bh_render_page(): void {
    if (!current_user_can('manage_options')) { return; }
    echo '<div class="wrap"><h1>' . esc_html(get_admin_page_title()) . '</h1>';
    echo '<p>' . esc_html__('Das Symbol öffnet für Besucher ein Popup mit Bedienhilfen. Es erscheint nicht im Bricks-Builder, im Customizer und in Vorschauen.', 'smartini-bedienhilfen') . '</p>';
    echo '<form action="options.php" method="post">';
    settings_fields('smrt_bh'); // nonce, action and option group
    do_settings_sections(SMRT_BH_PAGE);
    submit_button();
    echo '</form></div>';
}

add_action('admin_enqueue_scripts', function (string $hook) {
    if ($hook !== 'settings_page_' . SMRT_BH_PAGE) { return; }
    wp_enqueue_script('smrt-bh-admin', SMRT_BH_URL . 'assets/admin.js', [], smrt_bh_asset_version('assets/admin.js'), ['strategy' => 'defer', 'in_footer' => true]);
    wp_add_inline_script('smrt-bh-admin', 'window.smrtBhAdmin = ' . wp_json_encode([
        /* translators: %s: current contrast ratio */
        'current' => __('Aktuell: %s', 'smartini-bedienhilfen'),
    ]) . ';', 'before');
});
