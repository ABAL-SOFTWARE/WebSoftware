<?php
/**
 * GitHub Private Release Auto-Updater para softro-wp y softro-elementor-widgets.
 */

if (!defined('ABSPATH')) {
    exit;
}

define('ALESSTEC_GH_REPO', 'ABAL-SOFTWARE/WebSoftware');
define('ALESSTEC_GH_TRANSIENT', 'alesstec_gh_latest_release');

function alesstec_gh_get_token() {
    if (defined('ALESSTEC_GITHUB_TOKEN') && ALESSTEC_GITHUB_TOKEN) {
        return trim((string) ALESSTEC_GITHUB_TOKEN);
    }
    return trim((string) get_option('alesstec_github_token', ''));
}

function alesstec_gh_fetch_latest_release($force = false) {
    if (!$force) {
        $cached = get_transient(ALESSTEC_GH_TRANSIENT);
        if (is_array($cached)) {
            return $cached;
        }
    }

    $token = alesstec_gh_get_token();
    $headers = [
        'Accept'     => 'application/vnd.github+json',
        'User-Agent' => 'Alesstec-WP-Updater/' . (defined('SOFTRO_EW_VERSION') ? SOFTRO_EW_VERSION : '1.0.0'),
    ];
    if ($token !== '') {
        $headers['Authorization'] = 'Bearer ' . $token;
    }

    $resp = wp_remote_get('https://api.github.com/repos/' . ALESSTEC_GH_REPO . '/releases/latest', [
        'timeout' => 12,
        'headers' => $headers,
    ]);

    if (is_wp_error($resp) || (int) wp_remote_retrieve_response_code($resp) !== 200) {
        return null;
    }

    $body = json_decode(wp_remote_retrieve_body($resp), true);
    if (!is_array($body) || empty($body['tag_name'])) {
        return null;
    }

    $assets = [];
    foreach ((array) ($body['assets'] ?? []) as $asset) {
        if (!empty($asset['name']) && !empty($asset['url'])) {
            $assets[$asset['name']] = $asset['url'];
        }
    }

    $data = [
        'version' => ltrim((string) $body['tag_name'], 'vV'),
        'url'     => $body['html_url'] ?? ('https://github.com/' . ALESSTEC_GH_REPO),
        'notes'   => $body['body'] ?? '',
        'assets'  => $assets,
    ];

    set_transient(ALESSTEC_GH_TRANSIENT, $data, 6 * HOUR_IN_SECONDS);
    return $data;
}

add_filter('pre_set_site_transient_update_plugins', function ($transient) {
    if (!is_object($transient) || empty($transient->checked)) {
        return $transient;
    }
    $release = alesstec_gh_fetch_latest_release();
    if (!$release || empty($release['assets']['softro-elementor-widgets.zip'])) {
        return $transient;
    }
    $plugin_file = defined('SOFTRO_EW_FILE') ? plugin_basename(SOFTRO_EW_FILE) : 'softro-elementor-widgets/softro-elementor-widgets.php';
    $current = defined('SOFTRO_EW_VERSION') ? SOFTRO_EW_VERSION : ($transient->checked[$plugin_file] ?? '1.0.0');

    if (version_compare($release['version'], $current, '>')) {
        $transient->response[$plugin_file] = (object) [
            'slug'        => 'softro-elementor-widgets',
            'plugin'      => $plugin_file,
            'new_version' => $release['version'],
            'url'         => $release['url'],
            'package'     => $release['assets']['softro-elementor-widgets.zip'],
        ];
    }
    return $transient;
});

add_filter('pre_set_site_transient_update_themes', function ($transient) {
    if (!is_object($transient)) {
        return $transient;
    }
    $theme = wp_get_theme('softro-wp');
    if (!$theme->exists()) {
        return $transient;
    }
    $release = alesstec_gh_fetch_latest_release();
    if (!$release || empty($release['assets']['softro-wp.zip'])) {
        return $transient;
    }
    $current = (string) $theme->get('Version');

    if (version_compare($release['version'], $current, '>')) {
        $transient->response['softro-wp'] = [
            'theme'       => 'softro-wp',
            'new_version' => $release['version'],
            'url'         => $release['url'],
            'package'     => $release['assets']['softro-wp.zip'],
        ];
    }
    return $transient;
});

add_filter('plugins_api', function ($res, $action, $args) {
    if ($action !== 'plugin_information' || empty($args->slug) || $args->slug !== 'softro-elementor-widgets') {
        return $res;
    }
    $release = alesstec_gh_fetch_latest_release();
    if (!$release) {
        return $res;
    }
    return (object) [
        'name'          => 'Alesstec Softro Elementor Widgets',
        'slug'          => 'softro-elementor-widgets',
        'version'       => $release['version'],
        'author'        => '<a href="https://alesstec.com/">Alesstec</a>',
        'homepage'      => $release['url'],
        'download_link' => $release['assets']['softro-elementor-widgets.zip'] ?? '',
        'sections'      => [
            'description' => 'Widgets de Elementor, validación AJAX y assets de softro-wp.',
            'changelog'   => nl2br(esc_html($release['notes'] ?: ('Versión ' . $release['version']))),
        ],
    ];
}, 10, 3);

add_filter('http_request_args', function ($args, $url) {
    if (strpos($url, 'https://api.github.com/repos/' . ALESSTEC_GH_REPO . '/releases/assets/') === 0) {
        $token = alesstec_gh_get_token();
        if (!isset($args['headers']) || !is_array($args['headers'])) {
            $args['headers'] = [];
        }
        $args['headers']['Accept'] = 'application/octet-stream';
        $args['headers']['User-Agent'] = 'Alesstec-WP-Updater/' . (defined('SOFTRO_EW_VERSION') ? SOFTRO_EW_VERSION : '1.0.0');
        if ($token !== '') {
            $args['headers']['Authorization'] = 'Bearer ' . $token;
        }
    }
    return $args;
}, 10, 2);

add_action('admin_menu', function () {
    add_options_page(
        'Alesstec Updater',
        'Alesstec Updater',
        'manage_options',
        'alesstec-updater',
        'alesstec_gh_render_settings_page'
    );
});

function alesstec_gh_render_settings_page() {
    if (!current_user_can('manage_options')) {
        return;
    }
    if (isset($_POST['alesstec_save_token']) && check_admin_referer('alesstec_updater_save')) {
        $tok = isset($_POST['alesstec_github_token']) ? sanitize_text_field(wp_unslash($_POST['alesstec_github_token'])) : '';
        update_option('alesstec_github_token', $tok, false);
        delete_transient(ALESSTEC_GH_TRANSIENT);
        delete_site_transient('update_plugins');
        delete_site_transient('update_themes');
        echo '<div class="notice notice-success"><p>Token guardado y caché de actualizaciones limpiada.</p></div>';
    }
    if (isset($_POST['alesstec_force_check']) && check_admin_referer('alesstec_updater_save')) {
        delete_transient(ALESSTEC_GH_TRANSIENT);
        delete_site_transient('update_plugins');
        delete_site_transient('update_themes');
        $rel = alesstec_gh_fetch_latest_release(true);
        if ($rel) {
            echo '<div class="notice notice-info"><p>Último release detectado en GitHub: <strong>v' . esc_html($rel['version']) . '</strong>. Revisa <a href="' . esc_url(admin_url('update-core.php?force-check=1')) . '">Escritorio → Actualizaciones</a>.</p></div>';
        } else {
            echo '<div class="notice notice-warning"><p>No se pudo leer el último release. Verifica el token (Contents: Read-only en ' . esc_html(ALESSTEC_GH_REPO) . ') y que exista al menos un Release publicado.</p></div>';
        }
    }
    $token = alesstec_gh_get_token();
    $theme = wp_get_theme('softro-wp');
    ?>
    <div class="wrap">
        <h1>Alesstec Updater (GitHub Releases)</h1>
        <p>Repositorio: <code><?php echo esc_html(ALESSTEC_GH_REPO); ?></code></p>
        <p>Versión instalada — Plugin: <strong><?php echo esc_html(defined('SOFTRO_EW_VERSION') ? SOFTRO_EW_VERSION : '-'); ?></strong> | Tema <code>softro-wp</code>: <strong><?php echo esc_html($theme->exists() ? $theme->get('Version') : 'No instalado'); ?></strong></p>
        <form method="post">
            <?php wp_nonce_field('alesstec_updater_save'); ?>
            <table class="form-table">
                <tr>
                    <th scope="row"><label for="alesstec_github_token">GitHub Token (repo privado)</label></th>
                    <td>
                        <input type="password" id="alesstec_github_token" name="alesstec_github_token" value="<?php echo esc_attr($token); ?>" class="regular-text" autocomplete="off">
                        <p class="description">Crea en GitHub → Settings → Developer settings → Fine-grained tokens un token de solo lectura (<strong>Contents: Read-only</strong>) sobre <code><?php echo esc_html(ALESSTEC_GH_REPO); ?></code>.</p>
                    </td>
                </tr>
            </table>
            <p class="submit">
                <button type="submit" name="alesstec_save_token" class="button button-primary">Guardar Token</button>
                <button type="submit" name="alesstec_force_check" class="button button-secondary">Comprobar actualizaciones ahora</button>
            </p>
        </form>
    </div>
    <?php
}
