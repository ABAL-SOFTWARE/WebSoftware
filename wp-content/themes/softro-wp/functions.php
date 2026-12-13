<?php
/**
 * Softro WP Theme Functions (Elementor Compatible)
 */

if (!defined('ABSPATH')) {
    exit;
}

add_action('after_setup_theme', function () {
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('html5', ['search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script']);
    add_theme_support('elementor');
});

// Support Elementor Pro Theme Builder locations if available
add_action('elementor/theme/register_locations', function ($elementor_theme_manager) {
    $elementor_theme_manager->register_all_core_location();
});

add_filter('body_class', function ($classes) {
    $classes[] = 'tt-magic-cursor';
    $classes[] = 'elementor-default';
    $classes[] = 'elementor-template-full-width';
    $classes[] = 'elementor-kit-7';
    return $classes;
});

function softro_enqueue_assets() {
    $uri       = get_template_directory_uri();
    $theme_dir = get_template_directory();
    $ver       = (string) @filemtime($theme_dir . '/assets/css/alesstec-mobile.css');

    wp_enqueue_style(
        'softro-google-fonts',
        'https://fonts.googleapis.com/css2?family=Funnel+Display:wght@300..800&family=Inter:ital,opsz,wght@0,14..32,100..900;1,14..32,100..900&family=Space+Grotesk:wght@300..700&display=swap',
        [],
        null
    );
    wp_enqueue_style('softro-fa', 'https://use.fontawesome.com/releases/v5.13.0/css/all.css', [], '5.13.0');

    $bundle_ver = (string) (@filemtime($theme_dir . '/assets/css/softro-bundle.css') ?: $ver);
    wp_enqueue_style('softro-bundle', $uri . '/assets/css/softro-bundle.css', [], $bundle_ver);

    // Encolar CSS adicionales como archivos cacheables en lugar de inyectarlos inline en cada request.
    $extra_styles = [
        'softro-inline'   => ['path' => '/assets/css/softro-inline.css', 'deps' => ['softro-bundle']],
        'alesstec-mobile' => ['path' => '/assets/css/alesstec-mobile.css', 'deps' => ['softro-bundle', 'softro-inline']],
        'alesstec-chrome' => ['path' => '/assets/css/alesstec-chrome.css', 'deps' => ['alesstec-mobile']],
    ];
    foreach ($extra_styles as $handle => $cfg) {
        $full_path = $theme_dir . $cfg['path'];
        if (is_readable($full_path)) {
            wp_enqueue_style($handle, $uri . $cfg['path'], $cfg['deps'], (string) filemtime($full_path));
        }
    }

    wp_enqueue_script('jquery');

    // Dependencias reales + defer para descarga paralela sin bloquear el render inicial.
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

    $script_args = softro_is_elementor_preview() ? true : ['in_footer' => true, 'strategy' => 'defer'];
    foreach ($scripts as $handle => $cfg) {
        $js_ver = @filemtime($theme_dir . '/assets/js/' . $cfg['file']);
        wp_enqueue_script(
            $handle,
            $uri . '/assets/js/' . $cfg['file'],
            $cfg['deps'],
            $js_ver ? (string) $js_ver : $ver,
            $script_args
        );
    }

    // Config consumida por custom.js (equivalente al wp_localize_script del tema original)
    wp_localize_script('softro-custom', 'localize_params', [
        'sticky_header'  => '1',
        'ajaxurl'        => admin_url('admin-ajax.php'),
        'posts_per_page' => '10',
        'author_id'      => '',
        'nonce'          => wp_create_nonce('softro_nonce'),
    ]);
}

add_action('wp_enqueue_scripts', 'softro_enqueue_assets');
add_action('elementor/preview/enqueue_styles', 'softro_enqueue_assets');
add_action('elementor/preview/enqueue_scripts', 'softro_enqueue_assets');

/**
 * Helper to check if we are in an Elementor editor/preview context.
 */
function softro_is_elementor_preview() {
    return class_exists('\Elementor\Plugin') && \Elementor\Plugin::$instance->preview->is_preview_mode();
}

/**
 * Preconnect to external font and icon CDNs to reduce handshake latency.
 */
add_action('wp_head', function () {
    if (is_admin()) {
        return;
    }
    echo '<link rel="preconnect" href="https://fonts.googleapis.com">' . "\n";
    echo '<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>' . "\n";
    echo '<link rel="preconnect" href="https://use.fontawesome.com" crossorigin>' . "\n";
}, 1);

/**
 * Move jQuery and jQuery Migrate to the footer on the frontend so they do not block initial render.
 */
add_action('wp_enqueue_scripts', function () {
    if (is_admin() || softro_is_elementor_preview()) {
        return;
    }
    foreach (['jquery', 'jquery-core', 'jquery-migrate'] as $handle) {
        wp_scripts()->add_data($handle, 'group', 1);
    }
}, 100);

/**
 * Load external font and icon stylesheets asynchronously (non-render-blocking) on the frontend.
 */
add_filter('style_loader_tag', function ($html, $handle, $href, $media) {
    if (is_admin() || softro_is_elementor_preview()) {
        return $html;
    }

    $async_handles = [
        'softro-google-fonts',
        'softro-fa',
        'elementor-gf-roboto',
        'elementor-gf-robotoslab',
    ];

    if (!in_array($handle, $async_handles, true)) {
        return $html;
    }

    $async_html = preg_replace(
        "/media=['\"][^'\"]*['\"]/",
        "media=\"print\" onload=\"this.onload=null;this.media='all'\"",
        $html,
        1
    );

    if ($async_html === null || $async_html === $html) {
        return $html;
    }

    return $async_html . '<noscript>' . $html . '</noscript>';
}, 10, 4);

if (!defined('SOFTRO_WIDGETS_LOADED')) {
    require_once get_template_directory() . '/includes/elementor-widgets.php';
}

/**
 * Validación de correo electrónico existente (formato + dominio no desechable + registro DNS MX/A).
 */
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
