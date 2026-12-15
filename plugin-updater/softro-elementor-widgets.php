<?php
/**
 * Plugin Name: Alesstec Softro Elementor Widgets
 * Description: Registra los widgets de Elementor, validación AJAX, carga assets de softro-wp y conecta actualizaciones automáticas desde GitHub Releases.
 * Version: 1.3.7
 * Author: Alesstec
 * Text Domain: softro-wp
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!defined('SOFTRO_EW_VERSION')) {
    define('SOFTRO_EW_VERSION', '1.3.7');
}

if (!defined('SOFTRO_EW_FILE')) {
    define('SOFTRO_EW_FILE', __FILE__);
}

if (!defined('SOFTRO_WIDGETS_LOADED')) {
    require_once plugin_dir_path(__FILE__) . 'includes/elementor-widgets.php';
}

require_once plugin_dir_path(__FILE__) . 'includes/github-updater.php';

if (!function_exists('alesstec_validate_email_ajax')) {
    function alesstec_validate_email_ajax() {
        $email = isset($_POST['email']) ? sanitize_email(wp_unslash($_POST['email'])) : '';
        if (empty($email) || !is_email($email)) {
            wp_send_json(['valid' => false, 'message' => 'El formato del correo electrónico no es válido.']);
        }

        $parts = explode('@', $email);
        $domain = strtolower(end($parts));
        $disposable = ['mailinator.com', 'yopmail.com', 'tempmail.com', 'guerrillamail.com', '10minutemail.com', 'trashmail.com', 'fakeinbox.com'];
        if (in_array($domain, $disposable, true)) {
            wp_send_json(['valid' => false, 'message' => 'Por favor usa un correo real (no temporal).']);
        }

        if (!function_exists('checkdnsrr') || (!checkdnsrr($domain, 'MX') && !checkdnsrr($domain, 'A'))) {
            wp_send_json(['valid' => false, 'message' => 'El dominio de correo (@' . $domain . ') no existe o no recibe correos.']);
        }

        wp_send_json(['valid' => true, 'message' => 'Correo verificado.']);
    }
    add_action('wp_ajax_alesstec_validate_email', 'alesstec_validate_email_ajax');
    add_action('wp_ajax_nopriv_alesstec_validate_email', 'alesstec_validate_email_ajax');
}

/**
 * Detecta si la página actual usa algún widget softro_* de Elementor.
 */
function softro_ew_page_uses_widgets() {
    if (!is_singular()) {
        return false;
    }
    $post_id = get_queried_object_id();
    if (!$post_id) {
        return false;
    }
    $data = get_post_meta($post_id, '_elementor_data', true);
    return is_string($data) && strpos($data, 'softro_') !== false;
}

/**
 * Encola los estilos y scripts de softro-wp cuando el tema activo es otro (heredando su header/footer).
 */
function softro_ew_enqueue_theme_assets() {
    if (get_template() === 'softro-wp') {
        return;
    }
    $theme_dir = trailingslashit(get_theme_root()) . 'softro-wp';
    if (!is_dir($theme_dir)) {
        return;
    }
    $uri = trailingslashit(get_theme_root_uri()) . 'softro-wp';
    $ver = file_exists($theme_dir . '/assets/css/alesstec-mobile.css')
        ? (string) filemtime($theme_dir . '/assets/css/alesstec-mobile.css')
        : SOFTRO_EW_VERSION;

    wp_enqueue_style(
        'softro-google-fonts',
        'https://fonts.googleapis.com/css2?family=Funnel+Display:wght@300..800&family=Inter:ital,opsz,wght@0,14..32,100..900;1,14..32,100..900&family=Space+Grotesk:wght@300..700&display=swap',
        [],
        null
    );
    wp_enqueue_style('softro-fa', 'https://use.fontawesome.com/releases/v5.13.0/css/all.css', [], '5.13.0');
    $bundle_ver = file_exists($theme_dir . '/assets/css/softro-bundle.css')
        ? (string) filemtime($theme_dir . '/assets/css/softro-bundle.css')
        : $ver;
    wp_enqueue_style('softro-bundle', $uri . '/assets/css/softro-bundle.css', [], $bundle_ver);

    foreach ([
        'softro-inline'   => ['path' => '/assets/css/softro-inline.css', 'deps' => ['softro-bundle']],
        'alesstec-mobile' => ['path' => '/assets/css/alesstec-mobile.css', 'deps' => ['softro-bundle', 'softro-inline']],
    ] as $handle => $cfg) {
        $full_path = $theme_dir . $cfg['path'];
        if (is_readable($full_path)) {
            wp_enqueue_style($handle, $uri . $cfg['path'], $cfg['deps'], (string) filemtime($full_path));
        }
    }

    wp_enqueue_script('jquery');
    $scripts = [
        'softro-popper'           => ['file' => 'popper.min.js',           'deps' => []],
        'softro-bootstrap'        => ['file' => 'bootstrap.min.js',        'deps' => ['softro-popper']],
        'softro-swiper'           => ['file' => 'el_swiper.min.js',        'deps' => []],
        'softro-waypoints'        => ['file' => 'waypoints.js',            'deps' => ['jquery']],
        'softro-counterup'        => ['file' => 'jquery.counterup.min.js', 'deps' => ['jquery', 'softro-waypoints']],
        'softro-wow'              => ['file' => 'wow.min.js',              'deps' => []],
        'softro-nice-select'      => ['file' => 'jquery.nice-select.min.js', 'deps' => ['jquery']],
        'softro-marquee'          => ['file' => 'jquery.marquee.min.js',   'deps' => ['jquery']],
        'softro-gsap'             => ['file' => 'gsap.min.js',             'deps' => []],
        'softro-scrolltrigger'    => ['file' => 'ScrollTrigger.min.js',    'deps' => ['softro-gsap']],
        'softro-splittext'        => ['file' => 'SplitText.min.js',        'deps' => ['softro-gsap']],
        'softro-matter'           => ['file' => 'matter.min.js',           'deps' => []],
        'softro-throwable-helper' => ['file' => 'throwable-helper.js',     'deps' => ['jquery', 'softro-matter']],
        'softro-throwable'        => ['file' => 'Throwable.min.js',        'deps' => ['jquery', 'softro-matter', 'softro-throwable-helper']],
        'softro-hero-cubes'       => ['file' => 'alesstec-hero-cubes.js',  'deps' => []],
        'softro-custom'           => [
            'file' => 'custom.js',
            'deps' => [
                'jquery', 'softro-bootstrap', 'softro-swiper', 'softro-counterup',
                'softro-wow', 'softro-nice-select', 'softro-marquee',
                'softro-scrolltrigger', 'softro-splittext', 'softro-throwable',
            ],
        ],
    ];

    $is_preview = class_exists('\Elementor\Plugin') && \Elementor\Plugin::$instance->preview->is_preview_mode();
    $script_args = $is_preview ? true : ['in_footer' => true, 'strategy' => 'defer'];
    foreach ($scripts as $handle => $cfg) {
        if (!file_exists($theme_dir . '/assets/js/' . $cfg['file'])) {
            continue;
        }
        $js_ver = @filemtime($theme_dir . '/assets/js/' . $cfg['file']);
        wp_enqueue_script($handle, $uri . '/assets/js/' . $cfg['file'], $cfg['deps'], $js_ver ? (string) $js_ver : $ver, $script_args);
    }

    wp_localize_script('softro-custom', 'localize_params', [
        'sticky_header'  => '0',
        'ajaxurl'        => admin_url('admin-ajax.php'),
        'posts_per_page' => '10',
        'author_id'      => '',
        'nonce'          => wp_create_nonce('softro_nonce'),
    ]);
}

add_action('elementor/preview/enqueue_styles', 'softro_ew_enqueue_theme_assets', 20);
add_action('elementor/preview/enqueue_scripts', 'softro_ew_enqueue_theme_assets', 20);

add_action('wp_enqueue_scripts', function () {
    if (softro_ew_page_uses_widgets()) {
        softro_ew_enqueue_theme_assets();
    }
}, 99);

add_filter('body_class', function ($classes) {
    if (get_template() !== 'softro-wp' && softro_ew_page_uses_widgets()) {
        $classes[] = 'elementor-default';
        $classes[] = 'elementor-template-full-width';
    }
    return $classes;
});
