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
    $uri = get_template_directory_uri();
    $ver = (string) filemtime(get_template_directory() . '/assets/css/alesstec-mobile.css');

    wp_enqueue_style(
        'softro-google-fonts',
        'https://fonts.googleapis.com/css2?family=Funnel+Display:wght@300..800&family=Inter:ital,opsz,wght@0,14..32,100..900;1,14..32,100..900&family=Space+Grotesk:wght@300..700&display=swap',
        [],
        null
    );
    wp_enqueue_style('softro-fa', 'https://use.fontawesome.com/releases/v5.13.0/css/all.css', [], '5.13.0');
    wp_enqueue_style('softro-fa-shims', 'https://use.fontawesome.com/releases/v5.13.0/css/v4-shims.css', ['softro-fa'], '5.13.0');

    wp_enqueue_style('softro-bundle', $uri . '/assets/css/softro-bundle.css', [], $ver);

    $theme_dir = get_template_directory();
    $inline_css = '';
    foreach (['/assets/css/softro-inline.css', '/assets/css/alesstec-mobile.css', '/assets/css/alesstec-chrome.css'] as $rel_path) {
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
        'softro-scrollsmoother' => 'ScrollSmoother.min.js',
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
        $js_ver = @filemtime($theme_dir . '/assets/js/' . $file);
        wp_enqueue_script($handle, $uri . '/assets/js/' . $file, $prev, $js_ver ? (string) $js_ver : $ver, true);
        $prev = [$handle];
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
        'softro-fa-shims',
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
