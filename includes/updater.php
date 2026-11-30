<?php
/**
 * Updates through WordPress' own updater, fed from the public GitHub releases of this plugin.
 * Same mechanism as smrt-shield: header "Update URI" plus the filter update_plugins_github.com.
 *
 * A release counts only if it carries an uploaded smartini-bedienhilfen.zip. GitHub's automatic
 * source archives have a changing root folder and are no safe update package.
 * The request goes from the website's server to GitHub. Visitors' browsers are not involved.
 */

if (!defined('ABSPATH')) { exit; }

const SMRT_BH_REPOSITORY    = 'smartinist/smartini-bedienhilfen';
const SMRT_BH_UPDATE_URI    = 'https://github.com/smartinist/smartini-bedienhilfen';
const SMRT_BH_RELEASE_ASSET = 'smartini-bedienhilfen.zip';
const SMRT_BH_RELEASE_CACHE = 'smrt_bh_github_release';

add_filter('update_plugins_github.com', function ($update, $plugin_data, $plugin_file) {
    if ($plugin_file !== plugin_basename(SMRT_BH_FILE)) { return $update; }

    $release = smrt_bh_latest_release();
    if (!$release || version_compare(SMRT_BH_VERSION, $release['version'], '>=')) { return false; }

    return [
        'id'           => SMRT_BH_UPDATE_URI,
        'slug'         => 'smartini-bedienhilfen',
        'version'      => $release['version'],
        'url'          => $release['url'],
        'package'      => $release['package'],
        'requires'     => '6.5',
        'requires_php' => '8.2',
        'autoupdate'   => false, // never forced; each site may switch auto-updates on in the plugin list
    ];
}, 10, 3);

// Details for the "Details ansehen" window in the plugin list.
add_filter('plugins_api', function ($result, $action, $args) {
    if ($action !== 'plugin_information' || empty($args->slug) || $args->slug !== 'smartini-bedienhilfen') { return $result; }

    $release = smrt_bh_latest_release();
    if (!$release) { return $result; }

    return (object) [
        'name'          => 'SMARTini Bedienhilfen',
        'slug'          => 'smartini-bedienhilfen',
        'version'       => $release['version'],
        'author'        => '<a href="https://smartini.de">SMARTini</a>',
        'homepage'      => SMRT_BH_UPDATE_URI,
        'download_link' => $release['package'],
        'requires'      => '6.5',
        'requires_php'  => '8.2',
        'sections'      => [
            'description' => esc_html__('Ein Symbol öffnet ein Popup mit Bedienhilfen für Besucher.', 'smartini-bedienhilfen'),
            'changelog'   => $release['changelog'] !== '' ? $release['changelog'] : esc_html__('Keine Angaben.', 'smartini-bedienhilfen'),
        ],
    ];
}, 20, 3);

/**
 * Latest release as [version, url, package, changelog], or false. Cached for six hours,
 * failures for one hour, so an outage at GitHub does not slow the backend down.
 */
function smrt_bh_latest_release(): array|false {
    $cached = get_site_transient(SMRT_BH_RELEASE_CACHE);
    if (is_array($cached)) { return $cached ?: false; }

    $fail = static function (): bool {
        set_site_transient(SMRT_BH_RELEASE_CACHE, [], HOUR_IN_SECONDS);
        return false;
    };

    $response = wp_remote_get('https://api.github.com/repos/' . SMRT_BH_REPOSITORY . '/releases/latest', [
        'headers'             => [
            'Accept'     => 'application/vnd.github+json',
            'User-Agent' => 'SMARTini-Bedienhilfen/' . SMRT_BH_VERSION . ' (+' . SMRT_BH_UPDATE_URI . ')',
        ],
        'limit_response_size' => MB_IN_BYTES,
        'timeout'             => 10,
    ]);
    if (is_wp_error($response) || wp_remote_retrieve_response_code($response) !== 200) { return $fail(); }

    $data = json_decode(wp_remote_retrieve_body($response), true);
    if (!is_array($data) || empty($data['tag_name']) || !is_string($data['tag_name']) || empty($data['assets']) || !is_array($data['assets'])) { return $fail(); }

    $version = ltrim(sanitize_text_field($data['tag_name']), 'vV');
    if (!preg_match('/^\d+\.\d+\.\d+$/', $version)) { return $fail(); }

    // The package must be our named ZIP, served by github.com over https, from this repository.
    $package = '';
    $prefix  = SMRT_BH_UPDATE_URI . '/releases/download/';
    foreach ($data['assets'] as $asset) {
        if (!is_array($asset) || ($asset['name'] ?? '') !== SMRT_BH_RELEASE_ASSET || !is_string($asset['browser_download_url'] ?? null)) { continue; }
        $candidate = esc_url_raw($asset['browser_download_url']);
        if (str_starts_with($candidate, $prefix)) { $package = $candidate; break; }
    }
    if ($package === '') { return $fail(); }

    $release = [
        'version'   => $version,
        'url'       => is_string($data['html_url'] ?? null) && str_starts_with($data['html_url'], SMRT_BH_UPDATE_URI) ? esc_url_raw($data['html_url']) : SMRT_BH_UPDATE_URI,
        'package'   => $package,
        'changelog' => is_string($data['body'] ?? null) ? wp_kses_post(wpautop($data['body'])) : '',
    ];
    set_site_transient(SMRT_BH_RELEASE_CACHE, $release, 6 * HOUR_IN_SECONDS);
    return $release;
}

// After an update of this plugin the cached release is stale.
add_action('upgrader_process_complete', function ($upgrader, $options) {
    if (($options['type'] ?? '') === 'plugin') { delete_site_transient(SMRT_BH_RELEASE_CACHE); }
}, 10, 2);
