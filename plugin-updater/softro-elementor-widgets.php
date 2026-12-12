<?php
/**
 * Plugin Name: Alesstec Softro Elementor Widgets
 * Description: Registra los widgets de Elementor, validación AJAX, carga assets de softro-wp y conecta actualizaciones automáticas desde GitHub Releases.
 * Version: 1.3.0
 * Author: Alesstec
 * Text Domain: softro-wp
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!defined('SOFTRO_EW_VERSION')) {
    define('SOFTRO_EW_VERSION', '1.3.0');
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
    wp_enqueue_style('softro-fa-shims', 'https://use.fontawesome.com/releases/v5.13.0/css/v4-shims.css', ['softro-fa'], '5.13.0');
    wp_enqueue_style('softro-bundle', $uri . '/assets/css/softro-bundle.css', [], $ver);

    $inline_css = '';
    foreach (['/assets/css/softro-inline.css', '/assets/css/alesstec-mobile.css'] as $rel_path) {
        $full_path = $theme_dir . $rel_path;
        if (is_readable($full_path)) {
            $inline_css .= "\n" . file_get_contents($full_path);
        }
    }
    if ($inline_css !== '') {
        wp_add_inline_style('softro-bundle', $inline_css);
    }

    wp_enqueue_script('jquery');
    $scripts = [
        'softro-jquery-effect' => 'jquery-effect.js',
        'softro-popper' => 'popper.min.js',
        'softro-bootstrap' => 'bootstrap.min.js',
        'softro-swiper' => 'el_swiper.min.js',
        'softro-waypoints' => 'waypoints.js',
        'softro-counterup' => 'jquery.counterup.min.js',
        'softro-wow' => 'wow.min.js',
        'softro-nice-select' => 'jquery.nice-select.min.js',
        'softro-marquee' => 'jquery.marquee.min.js',
        'softro-gsap' => 'gsap.min.js',
        'softro-scrolltrigger' => 'ScrollTrigger.min.js',
        'softro-splittext' => 'SplitText.min.js',
        'softro-fancybox' => 'jquery.fancybox.min.js',
        'softro-matter' => 'matter.min.js',
        'softro-throwable-helper' => 'throwable-helper.js',
        'softro-throwable' => 'Throwable.min.js',
        'softro-hero-cubes' => 'alesstec-hero-cubes.js',
        'softro-custom' => 'custom.js',
    ];

    $prev = ['jquery'];
    foreach ($scripts as $handle => $file) {
        if (!file_exists($theme_dir . '/assets/js/' . $file)) {
            continue;
        }
        $js_ver = @filemtime($theme_dir . '/assets/js/' . $file);
        wp_enqueue_script($handle, $uri . '/assets/js/' . $file, $prev, $js_ver ? (string) $js_ver : $ver, true);
        $prev = [$handle];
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
