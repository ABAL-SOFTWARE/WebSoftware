<?php
/**
 * Alesstec Software Native Elementor Widgets
 * 1:1 Softro DOM structure + visually editable in Elementor.
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!defined('SOFTRO_WIDGETS_LOADED')) {
    define('SOFTRO_WIDGETS_LOADED', true);
}

if (!function_exists('softro_output_schema_jsonld')) {
    function softro_output_schema_jsonld() {
        if (is_admin()) {
            return;
        }
        $is_softro_theme = (get_template() === 'softro-wp');
        $uses_widgets = function_exists('softro_ew_page_uses_widgets') && softro_ew_page_uses_widgets();
        if (!$is_softro_theme && !$uses_widgets) {
            return;
        }
        $site_url = home_url('/');
        $logo_url = trailingslashit(get_theme_root_uri()) . 'softro-wp/assets/alesstec/favicon.png';
        $graph = [
            '@context' => 'https://schema.org',
            '@graph'   => [
                [
                    '@type'       => 'Organization',
                    '@id'         => $site_url . '#organization',
                    'name'        => 'Alesstec',
                    'url'         => $site_url,
                    'logo'        => $logo_url,
                    'email'       => 'contacto@alesstec.com',
                    'areaServed'  => 'PE',
                    'contactPoint' => [
                        '@type'       => 'ContactPoint',
                        'telephone'   => '+51-986-713-925',
                        'contactType' => 'sales',
                        'areaServed'  => 'PE',
                        'availableLanguage' => ['Spanish'],
                    ],
                ],
                [
                    '@type'       => 'Service',
                    'name'        => 'Desarrollo de Software a Medida',
                    'serviceType' => 'Desarrollo de Software Empresarial, ERP, Automatización e Integraciones API',
                    'provider'    => ['@id' => $site_url . '#organization'],
                    'areaServed'  => [
                        '@type' => 'Country',
                        'name'  => 'Perú',
                    ],
                    'description' => 'Sistemas ERP, automatización de procesos, aplicaciones web a medida e integraciones con SUNAT, pasarelas de pago y CRMs.',
                ],
            ],
        ];
        echo '<script type="application/ld+json">' . wp_json_encode($graph, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . '</script>' . "\n";
    }
    add_action('wp_head', 'softro_output_schema_jsonld', 20);
}

if (!function_exists('softro_output_ga4_tracking')) {
    function softro_output_ga4_tracking() {
        if (is_admin()) {
            return;
        }
        $is_softro_theme = (get_template() === 'softro-wp');
        $uses_widgets = function_exists('softro_ew_page_uses_widgets') && softro_ew_page_uses_widgets();
        if (!$is_softro_theme && !$uses_widgets) {
            return;
        }
        ?>
        <script>
        window.dataLayer = window.dataLayer || [];
        window.alesstecTrackGA4 = window.alesstecTrackGA4 || function(eventName, params) {
            var payload = Object.assign({ page_path: window.location.pathname }, params || {});
            if (typeof window.gtag === 'function') {
                window.gtag('event', eventName, payload);
            }
            window.dataLayer.push(Object.assign({ event: eventName }, payload));
        };
        document.addEventListener('click', function(ev) {
            var link = ev.target && ev.target.closest ? ev.target.closest('a[href*="wa.me/"]') : null;
            if (link) {
                var sec = link.closest('.home2-banner-section, .home2-footer-top-section, .home5-faq-section, .our-service-section, .case-study-section, .home2-our-work-section, header, footer');
                window.alesstecTrackGA4('whatsapp_click', {
                    link_url: link.href,
                    link_text: (link.textContent || '').replace(/\s+/g, ' ').trim().slice(0, 80),
                    section: sec ? sec.className.split(' ')[0] : 'landing'
                });
                return;
            }
            var faqBtn = ev.target && ev.target.closest ? ev.target.closest('.home5-faq-section .accordion-button') : null;
            if (faqBtn && faqBtn.classList.contains('collapsed')) {
                window.alesstecTrackGA4('faq_open', {
                    question: (faqBtn.textContent || '').replace(/\s+/g, ' ').trim().slice(0, 120)
                });
            }
        });
        </script>
        <?php
    }
    add_action('wp_footer', 'softro_output_ga4_tracking', 30);
}

add_action('elementor/elements/categories_registered', function ($elements_manager) {
    $elements_manager->add_category('softro-widgets', [
        'title' => __('Alesstec Software', 'softro-wp'),
        'icon'  => 'fa fa-code',
    ]);
});

add_action('elementor/widgets/register', function ($widgets_manager) {
    if (!class_exists('\Elementor\Widget_Base') || class_exists('Softro_Base_Widget')) {
        return;
    }

    abstract class Softro_Base_Widget extends \Elementor\Widget_Base {
        public function get_categories() {
            return ['softro-widgets'];
        }

        protected function resolve_media($url, $fallback = '') {
            $u = is_string($url) ? trim($url) : '';
            if ($u === '' || strpos($u, 'elementor/assets/images/placeholder.png') !== false) {
                $u = $fallback;
            }
            if ($u !== '' && strpos($u, '/wp-content/themes/softro-wp/') === 0) {
                $u = trailingslashit(get_theme_root_uri()) . 'softro-wp/' . substr($u, strlen('/wp-content/themes/softro-wp/'));
            }
            return $u;
        }

        protected function img_attrs($url, $lazy = true) {
            static $dim_cache = [];
            $attrs = 'decoding="async"';
            if ($lazy) {
                $attrs .= ' loading="lazy"';
            }
            $u = is_string($url) ? trim($url) : '';
            $marker = '/wp-content/themes/softro-wp/';
            $pos = strpos($u, $marker);
            if ($pos !== false) {
                $rel = strtok(substr($u, $pos + strlen($marker)), '?#');
                if (!isset($dim_cache[$rel])) {
                    $path = trailingslashit(get_theme_root()) . 'softro-wp/' . $rel;
                    $dim_cache[$rel] = (is_file($path) && strtolower(pathinfo($path, PATHINFO_EXTENSION)) !== 'svg')
                        ? @getimagesize($path)
                        : false;
                }
                if (!empty($dim_cache[$rel][0]) && !empty($dim_cache[$rel][1])) {
                    $attrs .= ' width="' . (int) $dim_cache[$rel][0] . '" height="' . (int) $dim_cache[$rel][1] . '"';
                }
            }
            return $attrs;
        }

        protected function add_style_controls($title_sel = 'h1, h2, h3', $text_sel = 'p, span', $bg_sel = '> div') {
            $this->start_controls_section('section_style', [
                'label' => __('Estilos', 'softro-wp'),
                'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
            ]);
            $this->add_control('title_color', [
                'label'     => __('Color de Títulos', 'softro-wp'),
                'type'      => \Elementor\Controls_Manager::COLOR,
                'selectors' => ["{{WRAPPER}} $title_sel" => 'color: {{VALUE}};'],
            ]);
            $this->add_control('text_color', [
                'label'     => __('Color de Texto', 'softro-wp'),
                'type'      => \Elementor\Controls_Manager::COLOR,
                'selectors' => ["{{WRAPPER}} $text_sel" => 'color: {{VALUE}};'],
            ]);
            $this->add_control('bg_color', [
                'label'     => __('Color de Fondo', 'softro-wp'),
                'type'      => \Elementor\Controls_Manager::COLOR,
                'selectors' => ["{{WRAPPER}} $bg_sel" => 'background-color: {{VALUE}};'],
            ]);
            $this->end_controls_section();
        }

        protected function btn_arrow_svg() {
            return '<svg width="20" height="20" viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg"><g><path d="M6.36416 4.94971C6.37964 5.45636 8.04642 6.14449 8.42737 6.15336L12.6752 6.15336L4.95937 13.8691C4.68614 14.1424 4.68613 14.5854 4.95937 14.8586C5.23261 15.1319 5.67561 15.1319 5.94884 14.8586L13.6646 7.14283L13.6646 11.3906C13.6647 11.777 14.4631 13.4349 14.8494 13.435C15.2358 13.4349 15.0638 11.777 15.0638 11.3906L15.0638 5.45375C15.0637 5.06741 14.7506 4.75424 14.3642 4.75416L8.42738 4.75416C8.0235 4.75908 6.35447 4.48628 6.36416 4.94971Z" /></g></svg>';
        }

        protected function view_more_svg() {
            return '<svg width="15" height="15" viewBox="0 0 15 15" xmlns="http://www.w3.org/2000/svg"><path d="M4.22253 1.44888C4.23801 1.95553 5.90479 2.64366 6.28574 2.65253L10.5335 2.65253L2.81774 10.3683C2.54451 10.6416 2.5445 11.0846 2.81774 11.3578C3.09098 11.6311 3.53398 11.6311 3.80721 11.3578L11.523 3.642L11.523 7.8898C11.5231 8.27616 12.3214 9.9341 12.7078 9.93418C13.0942 9.9341 12.9222 8.27616 12.9222 7.8898L12.9222 1.95292C12.9221 1.56658 12.6089 1.25341 12.2226 1.25333L6.28575 1.25333C5.88187 1.25825 4.21284 0.985454 4.22253 1.44888Z"/></svg>';
        }
    }

    // 1. HERO
    class Softro_Hero_Widget extends Softro_Base_Widget {
        public function get_name() { return 'softro_hero'; }
        public function get_title() { return __('Alesstec Hero Software', 'softro-wp'); }
        public function get_icon() { return 'eicon-banner'; }

        protected function register_controls() {
            $wa = 'https://wa.me/51986713925?text=Hola,%20quisiera%20cotizar%20un%20proyecto%20de%20desarrollo%20de%20software.';
            $this->start_controls_section('content', ['label' => __('Contenido Hero', 'softro-wp')]);
            $this->add_control('title', ['label' => __('Título Principal', 'softro-wp'), 'type' => \Elementor\Controls_Manager::TEXTAREA, 'default' => 'Desarrollo de Software a Medida e Innovación Digital']);
            $this->add_control('bg_mode', [
                'label'   => __('Fondo animado', 'softro-wp'),
                'type'    => \Elementor\Controls_Manager::SELECT,
                'options' => [
                    'threejs' => __('Animación 3D por código (Three.js)', 'softro-wp'),
                    'video'   => __('Video MP4', 'softro-wp'),
                ],
                'default' => 'threejs',
            ]);
            $this->add_control('video_url', ['label' => __('URL del Video MP4', 'softro-wp'), 'type' => \Elementor\Controls_Manager::TEXT, 'default' => '/wp-content/themes/softro-wp/assets/uploads/uploads/2026/03/home2-banner-video.mp4', 'condition' => ['bg_mode' => 'video']]);
            $this->add_control('video_hue', [
                'label'   => __('Tono del Video (Hue °)', 'softro-wp'),
                'type'    => \Elementor\Controls_Manager::SLIDER,
                'range'   => ['px' => ['min' => 0, 'max' => 360]],
                'default' => ['size' => 98],
            ]);
            $this->add_control('video_saturate', [
                'label'   => __('Saturación del Video (%)', 'softro-wp'),
                'type'    => \Elementor\Controls_Manager::SLIDER,
                'range'   => ['px' => ['min' => 0, 'max' => 250]],
                'default' => ['size' => 170],
            ]);
            $this->add_control('video_tint_color', [
                'label'   => __('Color de Tinte Alesstec', 'softro-wp'),
                'type'    => \Elementor\Controls_Manager::COLOR,
                'default' => 'rgba(21, 52, 204, 0.68)',
            ]);
            $this->add_control('form_badge', ['label' => __('Etiqueta Formulario', 'softro-wp'), 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Asesoría Express']);
            $this->add_control('form_title', ['label' => __('Título Formulario', 'softro-wp'), 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Escríbanos:']);
            $this->add_control('form_btn_text', ['label' => __('Texto Botón Formulario', 'softro-wp'), 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Solicite Su Asesoría Gratuita']);
            $this->add_control('form_whatsapp', ['label' => __('WhatsApp Destino (solo dígitos)', 'softro-wp'), 'type' => \Elementor\Controls_Manager::TEXT, 'default' => '51986713925']);
            $this->add_control('form_cf7_id', ['label' => __('ID Contact Form 7 (opcional)', 'softro-wp'), 'type' => \Elementor\Controls_Manager::TEXT, 'default' => '6']);
            $this->end_controls_section();
            $this->start_controls_section('section_google_tag', [
                'label' => __('Google Tag / Conversión', 'softro-wp'),
                'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
            ]);
            $this->add_control('google_tag_id', [
                'label'       => __('ID de Google Tag (G- / AW-)', 'softro-wp'),
                'type'        => \Elementor\Controls_Manager::TEXT,
                'default'     => '',
                'placeholder' => 'G-XXXXXXXXXX o AW-XXXXXXXXX',
                'description' => __('Opcional. Carga gtag.js y configura este ID si aún no está activo en la página.', 'softro-wp'),
            ]);
            $this->add_control('google_event_name', [
                'label'       => __('Nombre del Evento (GA4)', 'softro-wp'),
                'type'        => \Elementor\Controls_Manager::TEXT,
                'default'     => 'generate_lead',
                'placeholder' => 'generate_lead',
                'description' => __('Evento enviado a Google Analytics / dataLayer al enviar el formulario.', 'softro-wp'),
            ]);
            $this->add_control('google_conversion_send_to', [
                'label'       => __('Etiqueta de Conversión (send_to)', 'softro-wp'),
                'type'        => \Elementor\Controls_Manager::TEXT,
                'default'     => '',
                'placeholder' => 'AW-XXXXXXXXX/AbCdEfGhIjK',
                'description' => __('Opcional. Para Google Ads, dispara gtag("event", "conversion", { send_to }) al enviar el formulario.', 'softro-wp'),
            ]);
            $this->end_controls_section();
            $this->add_style_controls('h1, .alesstec-hero-form-card h3', 'p, span');
        }

        protected function render() {
            $s = $this->get_settings_for_display();
            $svg = $this->btn_arrow_svg();
            $bg_mode = !empty($s['bg_mode']) ? $s['bg_mode'] : 'threejs';
            $hue = isset($s['video_hue']['size']) ? (int)$s['video_hue']['size'] : 98;
            $sat = isset($s['video_saturate']['size']) ? (int)$s['video_saturate']['size'] : 170;
            $tint = !empty($s['video_tint_color']) ? $s['video_tint_color'] : 'rgba(21, 52, 204, 0.68)';
            $form_title = !empty($s['form_title']) ? $s['form_title'] : 'Escríbanos:';
            $form_btn = !empty($s['form_btn_text']) ? $s['form_btn_text'] : 'Solicite Su Asesoría Gratuita';
            $wa_num = !empty($s['form_whatsapp']) ? preg_replace('/\D+/', '', $s['form_whatsapp']) : '51986713925';
            $cf7_id = !empty($s['form_cf7_id']) ? preg_replace('/\D+/', '', $s['form_cf7_id']) : '6';
            $google_tag_id = !empty($s['google_tag_id']) ? sanitize_text_field(trim($s['google_tag_id'])) : '';
            $google_event_name = !empty($s['google_event_name']) ? sanitize_text_field(trim($s['google_event_name'])) : 'generate_lead';
            $google_send_to = !empty($s['google_conversion_send_to']) ? sanitize_text_field(trim($s['google_conversion_send_to'])) : '';
            ?>
            <div class="alesstec-hero-frame">
            <div class="home2-banner-section global-style">
                <div class="video-area" style="position:absolute;inset:0;width:100%;height:100%;background:#000;">
                    <?php if ($bg_mode === 'video'): ?>
                    <video autoplay loop="loop" muted playsinline preload="auto" style="filter: hue-rotate(<?php echo esc_attr($hue); ?>deg) saturate(<?php echo esc_attr($sat); ?>%);">
                        <source src="<?php echo esc_url(!empty($s['video_url']) ? $s['video_url'] : '/wp-content/themes/softro-wp/assets/uploads/uploads/2026/03/home2-banner-video.mp4'); ?>" type="video/mp4">
                    </video>
                    <div class="alesstec-video-tint" style="position:absolute;inset:0;background:linear-gradient(135deg, <?php echo esc_attr($tint); ?>, rgba(14, 42, 168, 0.52));mix-blend-mode:color;pointer-events:none;"></div>
                    <?php else: ?>
                    <canvas class="alesstec-hero-3d-canvas" data-hero-3d="1" aria-hidden="true" style="position:absolute;inset:0;width:100%;height:100%;display:block;"></canvas>
                    <div class="alesstec-video-tint" style="position:absolute;inset:0;background:radial-gradient(circle at 50% 50%, transparent 25%, rgba(6, 15, 58, 0.55) 100%);pointer-events:none;"></div>
                    <?php endif; ?>
                </div>
                <div class="banner-wrapper-wrap">
                    <div class="banner-wrapper">
                        <div class="left-content">
                            <h1><?php echo wp_kses_post($s['title']); ?></h1>
                        </div>
                        <div class="right-content">
                            <div class="alesstec-hero-form-card">
                                <div class="alesstec-hero-form-head">
                                    <h3><?php echo esc_html($form_title); ?></h3>
                                </div>
                                <form class="alesstec-hero-form" data-wa="<?php echo esc_attr($wa_num); ?>" data-cf7="<?php echo esc_attr($cf7_id); ?>" data-rest="<?php echo esc_url(rest_url('contact-form-7/v1/contact-forms/')); ?>" data-ajax="<?php echo esc_url(admin_url('admin-ajax.php')); ?>" data-gtag-id="<?php echo esc_attr($google_tag_id); ?>" data-gtag-event="<?php echo esc_attr($google_event_name); ?>" data-gtag-send-to="<?php echo esc_attr($google_send_to); ?>" onsubmit="return window.alesstecHeroSubmit(this, event);">
                                    <div class="alesstec-field-group">
                                        <label for="alesstec-nombre">Nombre:</label>
                                        <input id="alesstec-nombre" type="text" name="nombre" placeholder="Ingrese su nombre completo" required>
                                    </div>
                                    <div class="alesstec-field-group">
                                        <label for="alesstec-empresa">Empresa:</label>
                                        <input id="alesstec-empresa" type="text" name="empresa" placeholder="Ingrese el nombre de su empresa" required>
                                    </div>
                                    <div class="alesstec-field-group">
                                        <label for="alesstec-contacto">Correo o WhatsApp:</label>
                                        <input id="alesstec-contacto" type="text" name="contacto" placeholder="correo@empresa.com o +51 999 999 999" required onblur="window.alesstecCheckContact(this)">
                                    </div>
                                    <div class="alesstec-field-group">
                                        <label for="alesstec-necesidad">¿Qué necesitas automatizar o desarrollar?</label>
                                        <textarea id="alesstec-necesidad" name="necesidad" rows="3" placeholder="Cuéntanos brevemente tu proceso, sistema o proyecto" required></textarea>
                                    </div>
                                    <button type="submit" class="primary-btn1 alesstec-hero-submit">
                                        <span><?php echo esc_html($form_btn); ?></span>
                                        <span><?php echo esc_html($form_btn); ?></span>
                                    </button>
                                    <p class="alesstec-form-status" aria-live="polite"></p>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            </div>
            <script>
            (function() {
                var tagId = <?php echo wp_json_encode($google_tag_id); ?>;
                if (!tagId) return;
                window.dataLayer = window.dataLayer || [];
                window.gtag = window.gtag || function() { window.dataLayer.push(arguments); };
                if (!document.querySelector('script[src*="googletagmanager.com/gtag/js"]')) {
                    var gs = document.createElement('script');
                    gs.async = true;
                    gs.src = 'https://www.googletagmanager.com/gtag/js?id=' + encodeURIComponent(tagId);
                    document.head.appendChild(gs);
                    window.gtag('js', new Date());
                }
                window.gtag('config', tagId);
            })();
            window.alesstecVerifyEmailRemote = window.alesstecVerifyEmailRemote || async function(form, email) {
                var ajaxUrl = form.getAttribute('data-ajax') || '/wp-admin/admin-ajax.php';
                var body = new URLSearchParams({ action: 'alesstec_validate_email', email: email });
                var res = await fetch(ajaxUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
                    body: body.toString()
                });
                return await res.json();
            };
            window.alesstecCheckContact = window.alesstecCheckContact || async function(input) {
                var form = input.form;
                var status = form.querySelector('.alesstec-form-status');
                var val = (input.value || '').trim();
                input.classList.remove('is-error', 'is-valid');
                if (!val) { status.textContent = ''; return false; }

                if (val.indexOf('@') !== -1) {
                    if (!/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(val)) {
                        input.classList.add('is-error');
                        status.classList.add('is-error');
                        status.textContent = 'Ingresa un correo electrónico válido.';
                        return false;
                    }
                    try {
                        var data = await window.alesstecVerifyEmailRemote(form, val);
                        if (!data.valid) {
                            input.classList.add('is-error');
                            status.classList.add('is-error');
                            status.textContent = data.message || 'El correo no existe.';
                            return false;
                        }
                        input.classList.add('is-valid');
                        status.classList.remove('is-error');
                        status.textContent = '';
                        return true;
                    } catch (err) {
                        return true;
                    }
                }

                var digits = val.replace(/\D/g, '');
                if (digits.length < 7) {
                    input.classList.add('is-error');
                    status.classList.add('is-error');
                    status.textContent = 'Ingresa un correo válido o un número de WhatsApp.';
                    return false;
                }
                input.classList.add('is-valid');
                status.classList.remove('is-error');
                status.textContent = '';
                return true;
            };
            window.alesstecHeroSubmit = window.alesstecHeroSubmit || async function(form, e) {
                e.preventDefault();
                var nombre = (form.nombre.value || '').trim();
                var empresa = (form.empresa ? form.empresa.value : '').trim();
                var contactoInput = form.contacto;
                var contacto = (contactoInput.value || '').trim();
                var necesidad = (form.necesidad ? form.necesidad.value : '').trim();
                var wa = form.getAttribute('data-wa') || '51986713925';
                var status = form.querySelector('.alesstec-form-status');
                var btn = form.querySelector('.alesstec-hero-submit');

                status.classList.remove('is-error');
                status.textContent = contacto.indexOf('@') !== -1 ? 'Verificando correo...' : 'Verificando datos...';
                if (btn) btn.disabled = true;

                var ok = await window.alesstecCheckContact(contactoInput);
                if (!ok) {
                    if (btn) btn.disabled = false;
                    return false;
                }

                var isEmail = contacto.indexOf('@') !== -1;
                var cf7Id = (form.getAttribute('data-cf7') || '').trim();
                var restBase = form.getAttribute('data-rest') || '/wp-json/contact-form-7/v1/contact-forms/';
                if (cf7Id) {
                    status.textContent = 'Enviando solicitud...';
                    try {
                        var fd = new FormData();
                        fd.append('_wpcf7', cf7Id);
                        fd.append('_wpcf7_unit_tag', 'wpcf7-f' + cf7Id + '-o1');
                        fd.append('full-name', nombre);
                        fd.append('your-company', empresa);
                        fd.append('your-email', isEmail ? contacto : 'sin-correo@alesstec.com');
                        fd.append('your-phone', isEmail ? 'No proporcionado' : contacto);
                        fd.append('your-message', 'Empresa: ' + empresa + ' | Contacto: ' + contacto + ' | Necesidad: ' + necesidad);
                        if (window.grecaptcha && window.wpcf7_recaptcha && window.wpcf7_recaptcha.sitekey) {
                            var rcAction = (window.wpcf7_recaptcha.actions && window.wpcf7_recaptcha.actions.contactform) || 'contactform';
                            var token = await new Promise(function(resolve) {
                                window.grecaptcha.ready(function() {
                                    window.grecaptcha.execute(window.wpcf7_recaptcha.sitekey, { action: rcAction }).then(resolve, function() { resolve(''); });
                                });
                            });
                            if (token) fd.append('_wpcf7_recaptcha_response', token);
                        }
                        var cf7Res = await fetch(restBase + cf7Id + '/feedback', { method: 'POST', body: fd });
                        var cf7Data = await cf7Res.json().catch(function() { return {}; });
                        if (cf7Data && cf7Data.status && cf7Data.status !== 'mail_sent') {
                            console.warn('CF7 response:', cf7Data);
                        }
                    } catch (err) {}
                }
                if (btn) btn.disabled = false;

                var gtagEvent = (form.getAttribute('data-gtag-event') || '').trim() || 'generate_lead';
                var gtagSendTo = (form.getAttribute('data-gtag-send-to') || '').trim();
                var gtagId = (form.getAttribute('data-gtag-id') || '').trim();
                var trackParams = {
                    method: cf7Id ? 'hero_form_cf7_whatsapp' : 'hero_form_whatsapp',
                    form_id: cf7Id || 'hero'
                };
                if (gtagId) {
                    trackParams.send_to = gtagId;
                }
                if (typeof window.alesstecTrackGA4 === 'function') {
                    window.alesstecTrackGA4(gtagEvent, trackParams);
                } else if (typeof window.gtag === 'function') {
                    window.gtag('event', gtagEvent, trackParams);
                }
                if (gtagSendTo) {
                    if (typeof window.gtag === 'function') {
                        window.gtag('event', 'conversion', { send_to: gtagSendTo });
                    } else {
                        window.dataLayer = window.dataLayer || [];
                        window.dataLayer.push({ event: 'conversion', send_to: gtagSendTo });
                    }
                }

                var text = 'Hola Alesstec, soy ' + nombre + (empresa ? ' de ' + empresa : '') + ' (' + contacto + '). Necesito automatizar o desarrollar: ' + necesidad;
                status.textContent = '¡Listo! Abriendo WhatsApp con tu solicitud...';
                window.open('https://wa.me/' + wa + '?text=' + encodeURIComponent(text), '_blank', 'noopener');
                form.reset();
                contactoInput.classList.remove('is-valid', 'is-error');
                return false;
            };
            </script>
            <?php
        }
    }

    // softro_about
    class Softro_About_Widget extends Softro_Base_Widget {
        public function get_name() { return 'softro_about'; }
        public function get_title() { return __('Alesstec Sobre Nosotros', 'softro-wp'); }
        public function get_icon() { return 'eicon-info-box'; }
        protected function register_controls() {
            $this->start_controls_section('content', ['label' => __('Contenido', 'softro-wp')]);
            $this->add_control('subtitle', ['label' => 'Subtítulo', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Sobre Alesstec Software']);
            $this->add_control('title', ['label' => 'Título', 'type' => \Elementor\Controls_Manager::TEXTAREA, 'default' => 'Desarrollamos Soluciones de Software a Medida que Automatizan Procesos y Escalan tu Empresa']);
            $this->add_control('users', ['label' => 'Texto clientes (HTML)', 'type' => \Elementor\Controls_Manager::TEXTAREA, 'default' => 'Más de <strong><span class="counter_number">150</span>+</strong> empresas confían en nosotros']);
            $this->add_control('desc', ['label' => 'Descripción', 'type' => \Elementor\Controls_Manager::TEXTAREA, 'default' => 'Somos un equipo de ingenieros, diseñadores y consultores en Lima que resuelve problemas reales con software a medida, automatización y arquitectura cloud.']);
            $this->add_control('btn_url', ['label' => 'Enlace botón', 'type' => \Elementor\Controls_Manager::URL, 'default' => ['url' => 'https://wa.me/51986713925?text=Hola,%20quisiera%20cotizar%20un%20proyecto%20de%20desarrollo%20de%20software.']]);
            $this->add_control('btn_text', ['label' => 'Texto botón', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Solicitar Cotización']);
            $rep = new \Elementor\Repeater();
            $rep->add_control('num', ['label' => 'Número', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => '10']);
            $rep->add_control('suffix', ['label' => 'Sufijo', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => '+']);
            $rep->add_control('label', ['label' => 'Etiqueta', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Años en tecnología TI']);
            $this->add_control('items', ['label' => __('Elementos', 'softro-wp'), 'type' => \Elementor\Controls_Manager::REPEATER, 'fields' => $rep->get_controls(), 'title_field' => '{{{ label }}}', 'default' => [['num' => '10', 'suffix' => '+', 'label' => 'Años en tecnología TI'], ['num' => '150', 'suffix' => '+', 'label' => 'Proyectos desplegados'], ['num' => '99', 'suffix' => '%', 'label' => 'Uptime garantizado'], ['num' => '24', 'suffix' => '/7', 'label' => 'Soporte especializado']]]);
            $this->end_controls_section();
            $this->add_style_controls('h1, h2, h3, h4', 'p');
        }
        protected function render() {
            $s = $this->get_settings_for_display();
            $items = (array) ($s['items'] ?? []);
            ?>
<div class="about-us-section home2-about-us">
            <div class="container">
                <div class="about-us-content-wrap">
                    <div class="row mb-80 gy-5">
                        <div class="col-lg-4">
                            <div class="left-about-area">
                                                                    <div class="section-title">
                                        <span><?php echo esc_html($s['subtitle']); ?></span>
                                    </div>
                                                                <div class="about-image">
                                    <img decoding="async" src="/wp-content/themes/softro-wp/assets/uploads/themes/softro/assets/image/start-up2/about-us-award.gif" alt="">                                    <div class="award-img">
                                        <img decoding="async" src="/wp-content/themes/softro-wp/assets/uploads/uploads/2026/03/award-img.webp" alt="">                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-8">
                            <div class="right-about-area">
                                                                    <div class="section-title">
                                        <h2 class="text-anim"><?php echo esc_html($s['title']); ?></h2>
                                    </div>
                                
                                <div class="counter-area-wrap fade_anim" data-delay=".2" data-fade-from="left">
                                            <div class="author-area">
            <ul class="author-img-grp">
                                                            <li><img decoding="async" src="/wp-content/themes/softro-wp/assets/uploads/uploads/2026/03/counter-people-img1.webp" alt=""></li>
                                            <li><img decoding="async" src="/wp-content/themes/softro-wp/assets/uploads/uploads/2026/03/counter-people-img2.webp" alt=""></li>
                                            <li><img decoding="async" src="/wp-content/themes/softro-wp/assets/uploads/uploads/2026/03/counter-people-img3.webp" alt=""></li>
                                                </ul>
            <h3><?php echo wp_kses_post($s['users']); ?></h3>
        </div>
                                    </div>
                                <div class="video-and-content-area fade_anim" data-delay=".2" data-fade-from="right">
                                    <div class="content">
                                                                                    <p><?php echo esc_html($s['desc']); ?></p>
                                                                                                                                    <a class="primary-btn1" href="<?php echo esc_url($s['btn_url']['url'] ?? '#'); ?>" >
            <span>
                <?php echo esc_html($s['btn_text']); ?>                <svg width="20" height="20" viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg">
                    <g>
                        <path d="M6.36416 4.94971C6.37964 5.45636 8.04642 6.14449 8.42737 6.15336L12.6752 6.15336L4.95937 13.8691C4.68614 14.1424 4.68613 14.5854 4.95937 14.8586C5.23261 15.1319 5.67561 15.1319 5.94884 14.8586L13.6646 7.14283L13.6646 11.3906C13.6647 11.777 14.4631 13.4349 14.8494 13.435C15.2358 13.4349 15.0638 11.777 15.0638 11.3906L15.0638 5.45375C15.0637 5.06741 14.7506 4.75424 14.3642 4.75416L8.42738 4.75416C8.0235 4.75908 6.35447 4.48628 6.36416 4.94971Z"></path>
                    </g>
                </svg>
            </span>
            <span>
                <?php echo esc_html($s['btn_text']); ?>                <svg width="20" height="20" viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg">
                    <g>
                        <path d="M6.36416 4.94971C6.37964 5.45636 8.04642 6.14449 8.42737 6.15336L12.6752 6.15336L4.95937 13.8691C4.68614 14.1424 4.68613 14.5854 4.95937 14.8586C5.23261 15.1319 5.67561 15.1319 5.94884 14.8586L13.6646 7.14283L13.6646 11.3906C13.6647 11.777 14.4631 13.4349 14.8494 13.435C15.2358 13.4349 15.0638 11.777 15.0638 11.3906L15.0638 5.45375C15.0637 5.06741 14.7506 4.75424 14.3642 4.75416L8.42738 4.75416C8.0235 4.75908 6.35447 4.48628 6.36416 4.94971Z"></path>
                    </g>
                </svg>
            </span>
        </a>
                                                                            </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="counter-wrap">
                        <div class="row gy-sm-5 gy-4 gx-xl-4 gx-2">
                                                            <?php foreach ($items as $i => $item): ?><div class="col-lg-3 col-sm-6 d-flex <?php echo ($i === count($items) - 1) ? 'justify-content-lg-end justify-content-sm-center' : 'justify-content-sm-center divider'; ?>">
                                    <div class="single-countdown">
                                        <div class="number">
                                            <h2 class="counter_number"><?php echo esc_html($item['num']); ?></h2><?php if (!empty($item['suffix'])): ?><span><?php echo esc_html($item['suffix']); ?></span><?php endif; ?>
                                                                                    </div>
                                        <span><?php echo esc_html($item['label']); ?></span>
                                    </div>
                                </div><?php endforeach; ?>
                                                    </div>
                    </div>
                </div>
            </div>
        </div>
            <?php
        }
    }
    // softro_services
    class Softro_Services_Widget extends Softro_Base_Widget {
        public function get_name() { return 'softro_services'; }
        public function get_title() { return __('Alesstec Servicios Software', 'softro-wp'); }
        public function get_icon() { return 'eicon-cogs'; }
        protected function register_controls() {
            $this->start_controls_section('content', ['label' => __('Contenido', 'softro-wp')]);
            $this->add_control('subtitle', ['label' => 'Subtítulo', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Servicios de Software']);
            $this->add_control('title', ['label' => 'Título', 'type' => \Elementor\Controls_Manager::TEXTAREA, 'default' => 'Soluciones Tecnológicas Diseñadas para Escalar']);
            $this->add_control('lead', ['label' => 'Texto derecho', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Ingeniería real para retos empresariales']);
            $this->add_control('btn_url', ['label' => 'Enlace botón', 'type' => \Elementor\Controls_Manager::URL, 'default' => ['url' => 'https://wa.me/51986713925?text=Hola,%20quisiera%20cotizar%20un%20proyecto%20de%20desarrollo%20de%20software.']]);
            $this->add_control('btn_text', ['label' => 'Texto botón', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Cotizar Ahora']);
            $rep = new \Elementor\Repeater();
            $rep->add_control('icon', ['label' => 'Ícono (SVG)', 'type' => \Elementor\Controls_Manager::TEXTAREA, 'default' => '<svg xmlns="http://www.w3.org/2000/svg" width="50" height="50" viewBox="0 0 50 50"><path d="M48.1158 26.5422L44.2675 17.1029C44.1223 16.8125 43.9044 16.6672 43.614 16.6672H40.0561V15.215C40.0561 14.852 39.8383 14.5615 39.4752 14.4889L37.0065 14.0533C36.716 13.0367 36.353 12.0928 35.8447 11.2215L37.2969 9.11579C37.5147 8.82535 37.4421 8.4623 37.2243 8.17186L34.0295 4.9044C33.8116 4.68657 33.376 4.61396 33.0855 4.83179L30.9798 6.28399C30.1085 5.77572 29.1646 5.41267 28.148 5.12223L27.7124 2.58088C27.6398 2.21783 27.3493 2 26.9863 2H22.4118C22.0488 2 21.7584 2.21783 21.6857 2.58088L21.2501 5.12223C20.2335 5.34006 19.2896 5.70311 18.3457 6.21138L16.24 4.75918C15.9496 4.54135 15.5865 4.61396 15.2961 4.83179L12.0286 8.02664C11.8108 8.24447 11.7382 8.68013 11.956 8.97057L13.4082 11.0763C12.8999 11.9476 12.4643 12.8915 12.1738 13.908L9.63248 14.3437C9.26943 14.4163 9.0516 14.7068 9.0516 15.0698V16.7398H5.56631C5.27587 16.7398 4.98543 16.8851 4.91282 17.1755L1.06449 26.5422C0.84666 27.0505 1.20971 27.5587 1.71798 27.5587H5.34848V43.7508C5.34848 46.2195 7.38157 48.18 9.7777 48.18H39.4026C41.8713 48.18 43.8318 46.1469 43.8318 43.7508V27.5587H47.4623C47.9706 27.5587 48.3336 27.0505 48.1158 26.5422ZM17.91 16.4494C18.4183 13.1819 21.1775 10.7132 24.5902 10.7132C28.0028 10.7132 30.762 13.1819 31.2703 16.4494H17.91ZM10.5764 15.6507L12.9725 15.215C13.263 15.1424 13.4808 14.9246 13.5534 14.7068C13.8439 13.545 14.2795 12.4558 14.933 11.4393C15.0782 11.2215 15.0782 10.8584 14.933 10.6406L13.5534 8.68013L15.9496 6.28399L17.91 7.66359C18.1279 7.8088 18.4183 7.8088 18.7087 7.66359C19.7253 7.01009 20.887 6.57443 21.9762 6.3566C22.2666 6.28399 22.4845 6.06616 22.5571 5.77572L22.9927 3.37959H26.3328L26.7685 5.84833C26.8411 6.13877 27.0589 6.3566 27.3493 6.42921C28.5111 6.71965 29.6002 7.15531 30.6168 7.8088C30.8346 7.95403 31.1977 7.95403 31.4155 7.8088L33.376 6.42921L35.7721 8.82535L34.3925 10.7858C34.2473 11.0036 34.2473 11.3667 34.3925 11.5845C35.046 12.6011 35.4817 13.7628 35.6995 14.852C35.7721 15.1424 35.9899 15.3603 36.2804 15.4329L38.6765 15.8685V16.4494H32.7951C32.2868 12.3832 28.8741 9.26101 24.6628 9.26101C20.4514 9.26101 17.0387 12.3832 16.5304 16.4494H10.649L10.5764 15.6507ZM42.3796 43.7508C42.3796 45.4208 41 46.7278 39.4026 46.7278H9.7777C8.10767 46.7278 6.80068 45.3482 6.80068 43.7508V27.5587H42.4522V43.7508H42.3796ZM2.80713 26.1065L6.07458 18.1194H43.1783L46.4458 26.1065H2.80713Z"></path><path d="M21.105 39.0312L19.6528 43.6056C19.5802 43.896 19.6528 44.2591 19.9432 44.4043C20.2337 44.6221 20.5241 44.6221 20.8146 44.4043L24.6629 41.5725L28.5112 44.4043C28.7291 44.6221 29.0921 44.6221 29.3826 44.4043C29.673 44.1865 29.7456 43.896 29.673 43.6056L28.2208 39.0312L32.0691 36.1994C32.3596 35.9815 32.4322 35.6911 32.3596 35.4007C32.287 35.1102 31.9965 34.8924 31.6335 34.8924H26.7686L25.3164 30.318C25.2438 30.0275 24.9533 29.8097 24.5903 29.8097C24.2998 29.8097 24.0094 30.0275 23.8642 30.318L22.412 34.8924H17.6197C17.3293 34.8924 17.0388 35.1102 16.8936 35.4007C16.821 35.6911 16.8936 36.0542 17.1841 36.1994L21.105 39.0312ZM22.9203 36.3446C23.2107 36.3446 23.5011 36.1268 23.6464 35.8363L24.5903 32.9319L25.5342 35.8363C25.6068 36.1268 25.8973 36.3446 26.2603 36.3446H29.3099L26.8412 38.1599C26.5508 38.3777 26.4781 38.6681 26.5508 38.9586L27.4947 41.863L25.0259 40.0477C24.8807 39.9751 24.7355 39.9025 24.5903 39.9025C24.4451 39.9025 24.2998 39.9751 24.1546 40.0477L21.6859 41.863L22.6298 38.9586C22.7024 38.6681 22.6298 38.3051 22.3394 38.1599L19.8706 36.3446H22.9203Z"></path></svg>']);
            $rep->add_control('badge', ['label' => 'Etiqueta / KPI', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => '']);
            $rep->add_control('title', ['label' => 'Título', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Software a Medida']);
            $rep->add_control('url', ['label' => 'Enlace', 'type' => \Elementor\Controls_Manager::URL, 'default' => ['url' => 'https://wa.me/51986713925?text=Hola,%20quisiera%20cotizar%20un%20proyecto%20de%20desarrollo%20de%20software.']]);
            $rep->add_control('desc', ['label' => 'Descripción', 'type' => \Elementor\Controls_Manager::TEXTAREA, 'default' => 'Sistemas ERP, CRM y de gestión operativa adaptados exactamente a tu flujo de negocio.']);
            $rep->add_control('btn_text', ['label' => 'Texto botón', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Ver Detalles']);
            $this->add_control('items', ['label' => __('Elementos', 'softro-wp'), 'type' => \Elementor\Controls_Manager::REPEATER, 'fields' => $rep->get_controls(), 'title_field' => '{{{ title }}}', 'default' => [['icon' => '<svg xmlns="http://www.w3.org/2000/svg" width="50" height="50" viewBox="0 0 50 50"><path d="M48.1158 26.5422L44.2675 17.1029C44.1223 16.8125 43.9044 16.6672 43.614 16.6672H40.0561V15.215C40.0561 14.852 39.8383 14.5615 39.4752 14.4889L37.0065 14.0533C36.716 13.0367 36.353 12.0928 35.8447 11.2215L37.2969 9.11579C37.5147 8.82535 37.4421 8.4623 37.2243 8.17186L34.0295 4.9044C33.8116 4.68657 33.376 4.61396 33.0855 4.83179L30.9798 6.28399C30.1085 5.77572 29.1646 5.41267 28.148 5.12223L27.7124 2.58088C27.6398 2.21783 27.3493 2 26.9863 2H22.4118C22.0488 2 21.7584 2.21783 21.6857 2.58088L21.2501 5.12223C20.2335 5.34006 19.2896 5.70311 18.3457 6.21138L16.24 4.75918C15.9496 4.54135 15.5865 4.61396 15.2961 4.83179L12.0286 8.02664C11.8108 8.24447 11.7382 8.68013 11.956 8.97057L13.4082 11.0763C12.8999 11.9476 12.4643 12.8915 12.1738 13.908L9.63248 14.3437C9.26943 14.4163 9.0516 14.7068 9.0516 15.0698V16.7398H5.56631C5.27587 16.7398 4.98543 16.8851 4.91282 17.1755L1.06449 26.5422C0.84666 27.0505 1.20971 27.5587 1.71798 27.5587H5.34848V43.7508C5.34848 46.2195 7.38157 48.18 9.7777 48.18H39.4026C41.8713 48.18 43.8318 46.1469 43.8318 43.7508V27.5587H47.4623C47.9706 27.5587 48.3336 27.0505 48.1158 26.5422ZM17.91 16.4494C18.4183 13.1819 21.1775 10.7132 24.5902 10.7132C28.0028 10.7132 30.762 13.1819 31.2703 16.4494H17.91ZM10.5764 15.6507L12.9725 15.215C13.263 15.1424 13.4808 14.9246 13.5534 14.7068C13.8439 13.545 14.2795 12.4558 14.933 11.4393C15.0782 11.2215 15.0782 10.8584 14.933 10.6406L13.5534 8.68013L15.9496 6.28399L17.91 7.66359C18.1279 7.8088 18.4183 7.8088 18.7087 7.66359C19.7253 7.01009 20.887 6.57443 21.9762 6.3566C22.2666 6.28399 22.4845 6.06616 22.5571 5.77572L22.9927 3.37959H26.3328L26.7685 5.84833C26.8411 6.13877 27.0589 6.3566 27.3493 6.42921C28.5111 6.71965 29.6002 7.15531 30.6168 7.8088C30.8346 7.95403 31.1977 7.95403 31.4155 7.8088L33.376 6.42921L35.7721 8.82535L34.3925 10.7858C34.2473 11.0036 34.2473 11.3667 34.3925 11.5845C35.046 12.6011 35.4817 13.7628 35.6995 14.852C35.7721 15.1424 35.9899 15.3603 36.2804 15.4329L38.6765 15.8685V16.4494H32.7951C32.2868 12.3832 28.8741 9.26101 24.6628 9.26101C20.4514 9.26101 17.0387 12.3832 16.5304 16.4494H10.649L10.5764 15.6507ZM42.3796 43.7508C42.3796 45.4208 41 46.7278 39.4026 46.7278H9.7777C8.10767 46.7278 6.80068 45.3482 6.80068 43.7508V27.5587H42.4522V43.7508H42.3796ZM2.80713 26.1065L6.07458 18.1194H43.1783L46.4458 26.1065H2.80713Z"></path><path d="M21.105 39.0312L19.6528 43.6056C19.5802 43.896 19.6528 44.2591 19.9432 44.4043C20.2337 44.6221 20.5241 44.6221 20.8146 44.4043L24.6629 41.5725L28.5112 44.4043C28.7291 44.6221 29.0921 44.6221 29.3826 44.4043C29.673 44.1865 29.7456 43.896 29.673 43.6056L28.2208 39.0312L32.0691 36.1994C32.3596 35.9815 32.4322 35.6911 32.3596 35.4007C32.287 35.1102 31.9965 34.8924 31.6335 34.8924H26.7686L25.3164 30.318C25.2438 30.0275 24.9533 29.8097 24.5903 29.8097C24.2998 29.8097 24.0094 30.0275 23.8642 30.318L22.412 34.8924H17.6197C17.3293 34.8924 17.0388 35.1102 16.8936 35.4007C16.821 35.6911 16.8936 36.0542 17.1841 36.1994L21.105 39.0312ZM22.9203 36.3446C23.2107 36.3446 23.5011 36.1268 23.6464 35.8363L24.5903 32.9319L25.5342 35.8363C25.6068 36.1268 25.8973 36.3446 26.2603 36.3446H29.3099L26.8412 38.1599C26.5508 38.3777 26.4781 38.6681 26.5508 38.9586L27.4947 41.863L25.0259 40.0477C24.8807 39.9751 24.7355 39.9025 24.5903 39.9025C24.4451 39.9025 24.2998 39.9751 24.1546 40.0477L21.6859 41.863L22.6298 38.9586C22.7024 38.6681 22.6298 38.3051 22.3394 38.1599L19.8706 36.3446H22.9203Z"></path></svg>', 'title' => 'Software a Medida', 'url' => ['url' => 'https://wa.me/51986713925?text=Hola,%20quisiera%20cotizar%20un%20proyecto%20de%20desarrollo%20de%20software.'], 'desc' => 'Sistemas ERP, CRM y de gestión operativa adaptados exactamente a tu flujo de negocio.', 'btn_text' => 'Ver Detalles'], ['icon' => '<svg xmlns="http://www.w3.org/2000/svg" width="50" height="50" viewBox="0 0 50 50"><path d="M46.4844 1.5625H3.51562C2.79067 1.5633 2.09564 1.85164 1.58301 2.36426C1.07039 2.87689 0.782051 3.57192 0.78125 4.29688V36.3281C0.782051 37.0531 1.07039 37.7481 1.58301 38.2607C2.09564 38.7734 2.79067 39.0617 3.51562 39.0625H32.1172L40.582 47.5273C41.0228 47.961 41.617 48.2029 42.2353 48.2004C42.8536 48.1978 43.4458 47.9511 43.883 47.5139C44.3202 47.0767 44.567 46.4845 44.5695 45.8662C44.572 45.2479 44.3301 44.6536 43.8965 44.2129L42.792 43.1074L38.7461 39.0625H46.4844C47.2093 39.0617 47.9044 38.7734 48.417 38.2607C48.9296 37.7481 49.2179 37.0531 49.2188 36.3281V4.29688C49.2179 3.57192 48.9296 2.87689 48.417 2.36426C47.9044 1.85164 47.2093 1.5633 46.4844 1.5625ZM26.2188 26.5352C26.1098 26.4258 25.9708 26.3513 25.8193 26.3213L23.0576 25.7686C22.9315 25.7434 22.801 25.7497 22.6779 25.787C22.5548 25.8244 22.4428 25.8915 22.3519 25.9825C22.261 26.0736 22.194 26.1856 22.1568 26.3088C22.1196 26.4319 22.1133 26.5623 22.1387 26.6885L22.6904 29.4502C22.7207 29.6015 22.7951 29.7405 22.9043 29.8496L27.4297 34.375H7.03125V6.25H42.9688V34.375H34.0586L26.2188 26.5352ZM26.7715 29.2969L25.667 30.4023L24.1768 28.9121L23.9004 27.5313L25.2812 27.8076L26.7715 29.2969ZM26.7715 31.5068L27.876 30.4023L31.7432 34.2695L30.6387 35.374L26.7715 31.5068ZM42.792 45.3174C42.9386 45.464 43.0209 45.6628 43.0209 45.8701C43.0209 46.0774 42.9386 46.2763 42.792 46.4229C42.6454 46.5694 42.4466 46.6518 42.2393 46.6518C42.0319 46.6518 41.8331 46.5694 41.6865 46.4229L41.1348 45.8701L42.2393 44.7656L42.792 45.3174ZM41.1348 43.6602L40.0293 44.7656L31.7432 36.4785L32.8477 35.374L41.1348 43.6602ZM47.6562 36.3281C47.656 36.6388 47.5324 36.9368 47.3127 37.1565C47.093 37.3762 46.7951 37.4997 46.4844 37.5H37.1836L35.6211 35.9375H43.75C43.9572 35.9375 44.1559 35.8552 44.3024 35.7087C44.4489 35.5622 44.5312 35.3634 44.5312 35.1562V5.46875C44.5312 5.26155 44.4489 5.06284 44.3024 4.91632C44.1559 4.76981 43.9572 4.6875 43.75 4.6875H6.25C6.0428 4.6875 5.84409 4.76981 5.69757 4.91632C5.55106 5.06284 5.46875 5.26155 5.46875 5.46875V35.1562C5.46875 35.3634 5.55106 35.5622 5.69757 35.7087C5.84409 35.8552 6.0428 35.9375 6.25 35.9375H28.9922L30.5547 37.5H3.51562C3.2049 37.4997 2.90698 37.3762 2.68727 37.1565C2.46756 36.9368 2.34401 36.6388 2.34375 36.3281V4.29688C2.34401 3.98615 2.46756 3.68823 2.68727 3.46852C2.90698 3.24881 3.2049 3.12526 3.51562 3.125H46.4844C46.7951 3.12526 47.093 3.24881 47.3127 3.46852C47.5324 3.68823 47.656 3.98615 47.6562 4.29688V36.3281Z"></path><path d="M3.90625 17.9687C3.69905 17.9687 3.50034 18.051 3.35382 18.1976C3.20731 18.3441 3.125 18.5428 3.125 18.75V23.4375C3.125 23.6447 3.20731 23.8434 3.35382 23.9899C3.50034 24.1364 3.69905 24.2187 3.90625 24.2187C4.11345 24.2187 4.31216 24.1364 4.45868 23.9899C4.60519 23.8434 4.6875 23.6447 4.6875 23.4375V18.75C4.6875 18.5428 4.60519 18.3441 4.45868 18.1976C4.31216 18.051 4.11345 17.9687 3.90625 17.9687ZM46.0938 18.75C45.8866 18.75 45.6878 18.8323 45.5413 18.9788C45.3948 19.1253 45.3125 19.324 45.3125 19.5312V21.0937C45.3125 21.3009 45.3948 21.4996 45.5413 21.6462C45.6878 21.7927 45.8866 21.875 46.0938 21.875C46.3009 21.875 46.4997 21.7927 46.6462 21.6462C46.7927 21.4996 46.875 21.3009 46.875 21.0937V19.5312C46.875 19.324 46.7927 19.1253 46.6462 18.9788C46.4997 18.8323 46.3009 18.75 46.0938 18.75ZM33.2102 12.6367C33.1137 12.6716 33.025 12.7252 32.9492 12.7944C32.8734 12.8636 32.812 12.947 32.7685 13.0399C32.725 13.1329 32.7002 13.2335 32.6955 13.336C32.6909 13.4385 32.7065 13.5409 32.7414 13.6374C33.1781 14.8742 33.1069 16.2336 32.5434 17.4179C32.3825 17.7491 32.2229 17.9612 32.0551 18.0665C31.7059 18.2861 31.1583 18.1422 30.7953 17.9521C30.4617 17.7628 30.1445 17.5458 29.8472 17.3034C29.6139 17.1247 29.3727 16.9398 29.1109 16.7687C28.2605 16.223 27.2954 15.881 26.2911 15.7693C25.2868 15.6576 24.2702 15.7793 23.3206 16.1249C21.7507 16.7116 20.6448 17.8796 20.361 19.2494C20.1805 20.1224 20.3469 20.9643 20.4937 21.7071L20.8608 23.5632C20.901 23.7665 21.0203 23.9455 21.1924 24.0609C21.3646 24.1763 21.5755 24.2185 21.7788 24.1784C21.9821 24.1383 22.1612 24.019 22.2765 23.8468C22.3919 23.6747 22.4342 23.4637 22.394 23.2604L22.0271 21.4044C21.9031 20.7777 21.775 20.1298 21.8915 19.5662C22.0966 18.5763 23.0468 17.8963 23.868 17.5888C24.5877 17.327 25.3581 17.2348 26.1192 17.3195C26.8804 17.4042 27.6117 17.6635 28.2562 18.0771C28.4691 18.2162 28.677 18.3756 28.8973 18.5443C29.2648 18.8418 29.6575 19.1067 30.071 19.3359C31.0615 19.8548 32.1142 19.8745 32.8868 19.3889C33.4493 19.0354 33.7624 18.4841 33.9488 18.0999C34.3222 17.3264 34.5377 16.4863 34.5827 15.6286C34.6276 14.7709 34.5011 13.9128 34.2106 13.1046C34.14 12.9099 33.9949 12.7513 33.8073 12.6635C33.6196 12.5758 33.4049 12.5661 33.2102 12.6367Z"></path></svg>', 'title' => 'Aplicaciones Web y SaaS', 'url' => ['url' => 'https://wa.me/51986713925?text=Hola,%20quisiera%20cotizar%20un%20proyecto%20de%20desarrollo%20de%20software.'], 'desc' => 'Plataformas web modernas, rápidas y escalables con interfaces UX de alto nivel.', 'btn_text' => 'Ver Detalles'], ['icon' => '<svg xmlns="http://www.w3.org/2000/svg" width="50" height="50" viewBox="0 0 50 50"><path d="M44.686 3H5.194C4.61232 3.00065 4.05464 3.23202 3.64333 3.64333C3.23202 4.05464 3.00065 4.61232 3 5.194V36.6413C3.00065 37.223 3.23202 37.7807 3.64333 38.192C4.05464 38.6033 4.61232 38.8347 5.194 38.8353H19.5945L17.7994 45.4173H16.164V46.88H33.716V45.4173H32.0806L30.2855 38.8353H44.686C45.2677 38.8347 45.8254 38.6033 46.2367 38.192C46.648 37.7807 46.8793 37.223 46.88 36.6413V5.194C46.8793 4.61232 46.648 4.05464 46.2367 3.64333C45.8254 3.23202 45.2677 3.00065 44.686 3ZM30.5645 45.4173H19.3155L21.1106 38.8353H28.7694L30.5645 45.4173ZM45.4173 36.6413C45.4171 36.8352 45.34 37.0211 45.2029 37.1582C45.0658 37.2953 44.8799 37.3724 44.686 37.3727H5.194C5.00011 37.3724 4.81424 37.2953 4.67714 37.1582C4.54004 37.0211 4.46291 36.8352 4.46267 36.6413V33.716H45.4173V36.6413ZM17.678 26.7981L18.7535 25.7226L20.9541 26.598L23.2446 25.649L24.1794 23.4773H25.7006L26.6354 25.649L28.9259 26.5979L31.1265 25.7226L32.202 26.7981L31.3266 28.9987L32.2757 31.2893L34.4473 32.2242V32.2533H30.7433C30.5655 30.8396 29.8778 29.5394 28.8093 28.5968C27.7407 27.6542 26.3649 27.1341 24.94 27.1341C23.5151 27.1341 22.1393 27.6542 21.0707 28.5968C20.0022 29.5394 19.3145 30.8396 19.1367 32.2533H15.4327V32.2241L17.6043 31.2893L18.5534 28.9987L17.678 26.7981ZM29.2659 32.2533H20.6141C20.7866 31.2308 21.3158 30.3025 22.1077 29.633C22.8996 28.9635 23.903 28.5962 24.94 28.5962C25.977 28.5962 26.9804 28.9635 27.7723 29.633C28.5642 30.3025 29.0934 31.2308 29.2659 32.2533ZM45.4173 32.2533H35.91V31.2615L33.3996 30.1806L32.9052 28.9875L33.9169 26.4444L31.4801 24.0078L28.9371 25.0194L27.7441 24.5251L26.6632 22.0147H23.2168L22.1361 24.525L20.943 25.0195L18.4 24.0078L15.9632 26.4444L16.9749 28.9875L16.4805 30.1806L13.97 31.2615V32.2533H4.46267V5.194C4.46291 5.00011 4.54004 4.81424 4.67714 4.67714C4.81424 4.54004 5.00011 4.46291 5.194 4.46267H44.686C44.8799 4.46291 45.0658 4.54004 45.2029 4.67714C45.34 4.81424 45.4171 5.00011 45.4173 5.194V32.2533Z"></path><path d="M41.7607 13.9701C41.7607 12.379 41.2889 10.8236 40.405 9.50071C39.521 8.17777 38.2646 7.14666 36.7946 6.53778C35.3246 5.9289 33.7071 5.76959 32.1466 6.07999C30.5861 6.3904 29.1527 7.15658 28.0276 8.28165C26.9026 9.40671 26.1364 10.8401 25.826 12.4006C25.5156 13.9612 25.6749 15.5787 26.2838 17.0486C26.8926 18.5186 27.9237 19.775 29.2467 20.659C30.5696 21.5429 32.125 22.0148 33.7161 22.0148H34.4474V14.7014H41.7607V13.9701ZM32.9847 20.5118C31.8147 20.3818 30.7009 19.9401 29.7598 19.2329C28.8187 18.5257 28.0846 17.5788 27.6343 16.4911C27.1839 15.4033 27.0338 14.2147 27.1995 13.0492C27.3653 11.8836 27.8409 10.784 28.5766 9.86493L32.9847 14.273V20.5118ZM34.019 13.2388L29.6109 8.83064C30.5299 8.09487 31.6296 7.61928 32.7952 7.45351C33.9607 7.28773 35.1494 7.43786 36.2371 7.8882C37.3248 8.33855 38.2717 9.07262 38.979 10.0138C39.6862 10.9549 40.1279 12.0687 40.2578 13.2388H34.019Z"></path><path d="M35.9101 23.4774H36.7328C38.4536 23.4755 40.1034 22.791 41.3202 21.5742C42.537 20.3574 43.2215 18.7076 43.2234 16.9868V16.1641H35.9101V23.4774ZM37.3727 17.6267H41.7202C41.577 18.7296 41.0728 19.7541 40.2865 20.5405C39.5001 21.3269 38.4756 21.831 37.3727 21.9743V17.6267ZM22.0147 5.92542H8.85074C8.26905 5.92607 7.71138 6.15743 7.30007 6.56874C6.88875 6.98006 6.65739 7.53773 6.65674 8.11942V18.3581C6.65739 18.9398 6.88875 19.4974 7.30007 19.9088C7.71138 20.3201 8.26905 20.5514 8.85074 20.5521H22.0147C22.5964 20.5514 23.1541 20.3201 23.5654 19.9088C23.9767 19.4974 24.2081 18.9398 24.2087 18.3581V8.11942C24.2081 7.53773 23.9767 6.98006 23.5654 6.56874C23.1541 6.15743 22.5964 5.92607 22.0147 5.92542ZM22.7461 18.3581C22.7458 18.552 22.6687 18.7378 22.5316 18.8749C22.3945 19.012 22.2086 19.0892 22.0147 19.0894H8.85074C8.65685 19.0892 8.47097 19.012 8.33387 18.8749C8.19678 18.7378 8.11965 18.552 8.11941 18.3581V10.3134H22.7461V18.3581ZM22.7461 8.85075H8.11941V8.11942C8.11965 7.92553 8.19678 7.73965 8.33387 7.60255C8.47097 7.46545 8.65685 7.38832 8.85074 7.38808H22.0147C22.2086 7.38832 22.3945 7.46545 22.5316 7.60255C22.6687 7.73965 22.7458 7.92553 22.7461 8.11942V8.85075ZM6.65674 22.7461H15.4327V24.2088H6.65674V22.7461ZM6.65674 25.6714H13.2387V27.1341H6.65674V25.6714ZM6.65674 28.5968H13.2387V30.0594H6.65674V28.5968ZM35.9101 25.6714H43.2234V27.1341H35.9101V25.6714ZM35.9101 28.5968H43.2234V30.0594H35.9101V28.5968Z"></path><path d="M13.0246 16.3782L11.3477 14.7014L13.0246 13.0245L11.9904 11.9902L9.2793 14.7014L11.9904 17.4125L13.0246 16.3782ZM14.012 16.6252L15.4731 12.9704L16.8305 13.5131L15.3694 17.1679L14.012 16.6252ZM18.8753 17.4125L21.5864 14.7014L18.8753 11.9902L17.841 13.0245L19.518 14.7014L17.841 16.3782L18.8753 17.4125Z"></path></svg>', 'title' => 'Apps Móviles iOS y Android', 'url' => ['url' => 'https://wa.me/51986713925?text=Hola,%20quisiera%20cotizar%20un%20proyecto%20de%20desarrollo%20de%20software.'], 'desc' => 'Aplicaciones móviles corporativas y comerciales conectadas en tiempo real.', 'btn_text' => 'Ver Detalles'], ['icon' => '<svg xmlns="http://www.w3.org/2000/svg" width="50" height="50" viewBox="0 0 50 50"><path d="M22.4173 36.1464C21.4448 36.1464 20.6542 35.3572 20.6542 34.3847C20.6542 33.4123 21.4448 32.6224 22.4173 32.6224C23.3897 32.6224 24.1803 33.4123 24.1803 34.3847C24.1803 35.3572 23.3897 36.1464 22.4173 36.1464ZM22.4173 34.1066C22.3434 34.1066 22.2726 34.1359 22.2203 34.188C22.168 34.2402 22.1386 34.3109 22.1384 34.3847C22.1384 34.6916 22.6961 34.6916 22.6961 34.3847C22.6959 34.3109 22.6665 34.2402 22.6142 34.188C22.5619 34.1359 22.4911 34.1066 22.4173 34.1066ZM29.044 36.1464C28.0723 36.1464 27.2824 35.3572 27.2824 34.3847C27.2824 33.4123 28.0723 32.6224 29.0448 32.6224C30.0172 32.6224 30.8064 33.4123 30.8064 34.3847C30.8064 35.3572 30.0158 36.1464 29.044 36.1464ZM29.044 34.1066C28.9703 34.1066 28.8995 34.1359 28.8474 34.1881C28.7952 34.2402 28.7659 34.311 28.7659 34.3847C28.7659 34.6916 29.3229 34.6916 29.3229 34.3847C29.3229 34.311 29.2936 34.2402 29.2414 34.1881C29.1893 34.1359 29.1178 34.1066 29.044 34.1066ZM34.5949 19.2251C34.4342 19.0144 34.2269 18.8437 33.9892 18.7266C33.7515 18.6095 33.4899 18.5491 33.225 18.5502H16.3662L15.9278 16.9079C15.8191 16.5019 15.5795 16.1431 15.2462 15.8871C14.9129 15.6311 14.5045 15.4922 14.0842 15.4919H12.978C12.7813 15.4919 12.5927 15.5701 12.4536 15.7092C12.3144 15.8483 12.2363 16.037 12.2363 16.2337C12.2363 16.4304 12.3144 16.6191 12.4536 16.7582C12.5927 16.8973 12.7813 16.9754 12.978 16.9754H14.0842C14.2761 16.9754 14.4436 17.1048 14.4939 17.2909L18.038 30.5416C18.1649 31.0143 18.444 31.432 18.8323 31.7301C19.2205 32.0282 19.6961 32.1899 20.1856 32.1904H32.0807C32.2775 32.1904 32.4663 32.1122 32.6055 31.9731C32.7446 31.8339 32.8228 31.6452 32.8228 31.4483C32.8228 31.2515 32.7446 31.0628 32.6055 30.9236C32.4663 30.7844 32.2775 30.7062 32.0807 30.7062H20.1856C19.8514 30.7062 19.5574 30.4806 19.4711 30.1586L19.2009 29.1473H30.3687C31.0234 29.1465 31.6596 28.93 32.1789 28.5312C32.6982 28.1325 33.0716 27.5738 33.2415 26.9415L34.8946 20.7222C34.9634 20.4664 34.9722 20.1982 34.9202 19.9385C34.8682 19.6788 34.7569 19.4346 34.5949 19.2251ZM33.4183 20.1293C33.4456 20.1652 33.4873 20.2392 33.46 20.3413L32.7247 23.107H30.1186L30.5318 20.0344H33.225C33.3299 20.0344 33.3903 20.0933 33.4183 20.1293ZM28.6221 23.107H25.8952V20.0344H29.0361L28.6221 23.107ZM24.4118 20.0344V23.107H21.6877L21.2709 20.0344H24.4118ZM19.7737 20.0344L20.1899 23.107H17.5888L16.7658 20.0344H19.7737ZM20.3911 24.5912L20.8073 27.6631H18.8092L17.9862 24.5912H20.3911ZM21.889 24.5912H24.4118V27.6631H22.3044L21.889 24.5912ZM25.8952 27.6631V24.5912H28.4223L28.0083 27.6631H25.8952ZM30.3687 27.6631H29.5062L29.9195 24.5912H32.3308L31.8076 26.5591C31.7227 26.8756 31.5359 27.1552 31.276 27.3548C31.0162 27.5544 30.6978 27.6627 30.3701 27.6631H30.3687ZM14.5665 7.40755C14.5665 7.22322 14.4932 7.04644 14.3629 6.91609C14.2325 6.78575 14.0558 6.71253 13.8714 6.71253H6.23841C6.05408 6.71253 5.8773 6.78575 5.74696 6.91609C5.61662 7.04644 5.54339 7.22322 5.54339 7.40755C5.54339 7.59188 5.61662 7.76866 5.74696 7.899C5.8773 8.02934 6.05408 8.10257 6.23841 8.10257H13.8714C14.0558 8.10257 14.2325 8.02934 14.3629 7.899C14.4932 7.76866 14.5665 7.59188 14.5665 7.40755ZM35.5278 7.40755C35.5278 7.60427 35.4497 7.79293 35.3106 7.93204C35.1714 8.07114 34.9828 8.14929 34.7861 8.14929C34.5893 8.14929 34.4007 8.07114 34.2616 7.93204C34.1225 7.79293 34.0443 7.60427 34.0443 7.40755C34.0443 7.21083 34.1225 7.02216 34.2616 6.88306C34.4007 6.74396 34.5893 6.66581 34.7861 6.66581C34.9828 6.66581 35.1714 6.74396 35.3106 6.88306C35.4497 7.02216 35.5278 7.21083 35.5278 7.40755ZM37.8472 6.66581C37.6504 6.66581 37.4616 6.74399 37.3224 6.88316C37.1833 7.02233 37.1051 7.21109 37.1051 7.40791C37.1051 7.60472 37.1833 7.79348 37.3224 7.93265C37.4616 8.07182 37.6504 8.15001 37.8472 8.15001C38.044 8.15001 38.2327 8.07182 38.3719 7.93265C38.5111 7.79348 38.5893 7.60472 38.5893 7.40791C38.5893 7.21109 38.5111 7.02233 38.3719 6.88316C38.2327 6.74399 38.044 6.66581 37.8472 6.66581ZM40.9083 6.66581C40.7115 6.66581 40.5227 6.74399 40.3835 6.88316C40.2444 7.02233 40.1662 7.21109 40.1662 7.40791C40.1662 7.60472 40.2444 7.79348 40.3835 7.93265C40.5227 8.07182 40.7115 8.15001 40.9083 8.15001C41.1051 8.15001 41.2939 8.07182 41.433 7.93265C41.5722 7.79348 41.6504 7.60472 41.6504 7.40791C41.6504 7.21109 41.5722 7.02233 41.433 6.88316C41.2939 6.74399 41.1051 6.66581 40.9083 6.66581ZM47.456 39.0882L45.1805 37.1699C45.1819 37.1246 45.1891 37.0793 45.1891 37.0333V8.04651C45.1891 5.81841 43.3707 4 41.1426 4H6.04651C3.81841 4 2 5.81841 2 8.04651V37.0333C2 39.2614 3.81841 41.0798 6.04651 41.0798H37.1953L37.196 43.8592C37.196 44.4579 37.5324 44.9869 38.0743 45.2406C38.6119 45.4907 39.2365 45.4131 39.6958 45.0322L41.0858 43.8764L41.8592 45.5389C42.0985 46.0578 42.5276 46.4517 43.0638 46.6472C43.3277 46.7437 43.608 46.7872 43.8887 46.7752C44.1694 46.7633 44.445 46.6961 44.6996 46.5775C44.9546 46.4596 45.1837 46.2924 45.3737 46.0856C45.5637 45.8787 45.7108 45.6362 45.8065 45.3721C45.9037 45.1086 45.9475 44.8284 45.9354 44.5479C45.9233 44.2673 45.8555 43.9919 45.7361 43.7377L44.9634 42.0738L46.7416 41.7561C47.0275 41.7063 47.2931 41.5754 47.5066 41.3789C47.7202 41.1824 47.8728 40.9286 47.9462 40.6479C48.0229 40.3683 48.0175 40.0725 47.9306 39.7959C47.8436 39.5193 47.6789 39.2736 47.456 39.0882ZM3.48061 8.04651C3.48061 6.63778 4.63059 5.48779 6.04651 5.48779H41.1426C42.5585 5.48779 43.7085 6.63778 43.7085 8.04651V9.32587H3.48061V8.04651ZM37.1931 33.7134L37.1946 39.5927H6.04651C5.36723 39.5927 4.71567 39.3234 4.23468 38.8437C3.75368 38.3641 3.48251 37.7133 3.48061 37.034V10.8144H43.7085V35.9293L39.6987 32.5484C39.4774 32.3599 39.2064 32.2393 38.9183 32.2011C38.6301 32.1628 38.3371 32.2085 38.0743 32.3327C37.81 32.4534 37.5861 32.648 37.4298 32.8929C37.2734 33.1379 37.1913 33.4228 37.1931 33.7134ZM46.4792 40.2957L43.7538 40.7823C43.6419 40.8022 43.5361 40.8476 43.4446 40.915C43.3531 40.9823 43.2782 41.0698 43.2258 41.1706C43.1735 41.2715 43.145 41.383 43.1426 41.4966C43.1401 41.6102 43.1638 41.7229 43.2119 41.8259L44.3906 44.3652C44.4271 44.4426 44.4478 44.5265 44.4516 44.612C44.4555 44.6975 44.4423 44.7829 44.4129 44.8633C44.353 45.0259 44.2317 45.1586 44.0751 45.2327C43.997 45.2689 43.9126 45.2894 43.8267 45.293C43.7407 45.2966 43.6549 45.2832 43.5741 45.2535C43.4928 45.2246 43.4182 45.1797 43.3546 45.1214C43.2911 45.0632 43.2398 44.9927 43.2039 44.9143L42.0252 42.3779C41.9654 42.2499 41.8703 42.1417 41.7512 42.0658C41.632 41.9899 41.4937 41.9496 41.3525 41.9495C41.1814 41.9495 41.0132 42.0084 40.8781 42.1205L38.6802 43.8592L38.742 33.6818L46.4994 40.2224L46.4792 40.2957Z"></path></svg>', 'title' => 'Automatización e IA', 'url' => ['url' => 'https://wa.me/51986713925?text=Hola,%20quisiera%20cotizar%20un%20proyecto%20de%20desarrollo%20de%20software.'], 'desc' => 'Agentes inteligentes, flujos automáticos y bots para reducir costos operativos.', 'btn_text' => 'Ver Detalles'], ['icon' => '<svg xmlns="http://www.w3.org/2000/svg" width="50" height="50" viewBox="0 0 50 50"><g><path d="M39.9843 33.0547C40.6953 33.2813 41.4609 32.8906 41.6874 32.1875L42.9296 28.375C43.0624 27.9688 42.8359 27.5234 42.4296 27.3906L40.7031 26.8281C40.7734 26.2188 40.8124 25.6094 40.8124 25C40.8124 24.3906 40.7734 23.7812 40.7031 23.1719L41.8828 22.7891C42.2265 22.6797 42.5078 22.4375 42.6718 22.1172C42.8359 21.7969 42.8671 21.4297 42.7499 21.0859L41.6874 17.8203C41.4609 17.1094 40.6874 16.7188 39.9843 16.9531L38.8046 17.3359C38.2031 16.2734 37.4843 15.2734 36.6562 14.375L37.3906 13.3672C37.8281 12.7656 37.6953 11.9141 37.0937 11.4766L34.3124 9.45313C33.7109 9.01563 32.8593 9.14844 32.4218 9.75L31.6874 10.7578C30.5703 10.2422 29.4062 9.85937 28.2109 9.625V8.38281C28.2109 7.63281 27.6015 7.03125 26.8593 7.03125H23.4218C22.6718 7.03125 22.0703 7.64062 22.0703 8.38281V9.625C20.8749 9.85937 19.7109 10.2422 18.5937 10.7578L17.8593 9.75C17.4218 9.14844 16.5781 9.01563 15.9687 9.45313L13.1874 11.4766C12.8906 11.6875 12.7031 12 12.6484 12.3594C12.5937 12.7188 12.6796 13.0781 12.8906 13.3672L13.6171 14.375C12.789 15.2734 12.0703 16.2656 11.4687 17.3359L10.289 16.9531C9.94526 16.8438 9.57807 16.8672 9.25776 17.0312C8.93745 17.1953 8.69526 17.4766 8.58588 17.8203L7.52338 21.0859C7.41401 21.4297 7.43745 21.7969 7.60151 22.1172C7.76557 22.4375 8.04682 22.6797 8.39057 22.7891L9.57026 23.1719C9.49995 23.7812 9.46088 24.3906 9.46088 25C9.46088 25.6094 9.49995 26.2188 9.57026 26.8281L7.8437 27.3906C7.43745 27.5234 7.21088 27.9688 7.3437 28.375L8.58588 32.1875C8.69526 32.5312 8.93745 32.8125 9.25776 32.9766C9.57807 33.1406 9.94526 33.1719 10.289 33.0547L11.4687 32.6719C12.0703 33.7422 12.789 34.7344 13.6171 35.6328L12.8906 36.6406C12.6796 36.9375 12.5937 37.2891 12.6484 37.6484C12.7031 38.0078 12.8984 38.3203 13.1874 38.5312L15.9687 40.5547C16.5703 40.9922 17.4218 40.8594 17.8593 40.2578L18.5937 39.25C19.7109 39.7656 20.8749 40.1484 22.0703 40.3828V41.625C22.0703 42.375 22.6796 42.9766 23.4218 42.9766H26.8593C27.6093 42.9766 28.2109 42.3672 28.2109 41.625V40.3828C29.4062 40.1484 30.5703 39.7656 31.6874 39.25L32.414 40.2578C32.8515 40.8594 33.7031 41 34.3046 40.5547L37.0859 38.5312C37.6874 38.0938 37.8281 37.2422 37.3828 36.6406L36.6562 35.6328C37.4843 34.7344 38.2031 33.7422 38.8046 32.6719L39.9843 33.0547ZM37.5156 31.7734C36.9374 32.8281 36.2265 33.8047 35.4062 34.6797C34.9609 35.1562 34.9062 35.8828 35.289 36.4062L35.9999 37.3828L33.5546 39.1562L32.8437 38.1797C32.4609 37.6562 31.7578 37.4766 31.164 37.7578C30.0781 38.2734 28.9296 38.6484 27.7578 38.8672C27.1171 38.9844 26.6484 39.5469 26.6484 40.1953V41.3984H23.6249V40.1953C23.6249 39.5469 23.1562 38.9844 22.5156 38.8672C21.3437 38.6484 20.1953 38.2734 19.1015 37.7578C18.5078 37.4766 17.8046 37.6562 17.4218 38.1797L16.7109 39.1562L14.2656 37.3828L14.9765 36.4062C15.3593 35.8828 15.3124 35.1562 14.8593 34.6797C14.039 33.8047 13.3281 32.8281 12.7499 31.7734C12.4374 31.2031 11.7578 30.9297 11.1484 31.1328L9.99995 31.5078L9.07026 28.6328L10.2187 28.2578C10.8359 28.0547 11.2265 27.4453 11.1406 26.7891C11.0624 26.1953 11.0234 25.5859 11.0234 24.9922C11.0234 24.3984 11.0624 23.7969 11.1406 23.1953C11.2265 22.5469 10.8359 21.9297 10.2187 21.7266L9.07026 21.3516L9.99995 18.4766L11.1484 18.8516C11.7656 19.0547 12.4374 18.7812 12.7578 18.2109C13.3359 17.1562 14.0468 16.1797 14.8671 15.3047C15.3203 14.8281 15.3671 14.1016 14.9843 13.5781L14.2734 12.6016L16.7187 10.8281L17.4296 11.8047C17.8124 12.3281 18.5156 12.5078 19.1093 12.2266C20.1953 11.7109 21.3437 11.3359 22.5156 11.1172C23.1562 11 23.6249 10.4375 23.6249 9.78906V8.58594H26.6484V9.78906C26.6484 10.4375 27.1171 11 27.7578 11.1172C28.9296 11.3359 30.0781 11.7109 31.1718 12.2266C31.7656 12.5078 32.4687 12.3281 32.8515 11.8047L33.5624 10.8281L36.0078 12.6016L35.2968 13.5781C34.914 14.1016 34.9609 14.8281 35.414 15.3047C36.2343 16.1797 36.9453 17.1562 37.5234 18.2109C37.8359 18.7812 38.5156 19.0547 39.1249 18.8516L40.2734 18.4766L41.2109 21.3516L40.0624 21.7266C39.4453 21.9297 39.0546 22.5391 39.1406 23.1953C39.2187 23.7891 39.2578 24.3984 39.2578 24.9922C39.2578 25.5859 39.2187 26.1875 39.1406 26.7891C39.0546 27.4375 39.4453 28.0547 40.0624 28.2578L41.2109 28.6328L40.2734 31.5078L39.1249 31.1328C38.5078 30.9297 37.8359 31.2031 37.5234 31.7734H37.5156Z"></path><path d="M25 13.2812C18.5391 13.2812 13.2812 18.5391 13.2812 25C13.2812 31.4609 18.5391 36.7188 25 36.7188C31.4609 36.7188 36.7188 31.4609 36.7188 25C36.7188 18.5391 31.4609 13.2812 25 13.2812ZM25 35.1562C19.3984 35.1562 14.8438 30.6016 14.8438 25C14.8438 19.3984 19.3984 14.8438 25 14.8438C30.6016 14.8438 35.1562 19.3984 35.1562 25C35.1562 30.6016 30.6016 35.1562 25 35.1562Z"></path><path d="M26.7969 23.0469H27.9688V26.9531H26.7969V28.5156H30.7031V26.9531H29.5312V23.0469H30.7031V21.4844H26.7969V23.0469Z"></path><path d="M23.0469 21.4844H21.4844C21.1172 21.4844 20.8047 21.7422 20.7188 22.0938L19.2891 28.5156H20.8906L21.2344 26.9531H23.2812L23.625 28.5156H25.2266L23.7969 22.0938C23.7187 21.7344 23.3984 21.4844 23.0312 21.4844H23.0469ZM21.5937 25.3906L22.1172 23.0469H22.4297L22.9531 25.3906H21.6016H21.5937Z"></path><path d="M36.3672 44.6016C27.7422 49.6094 16.8594 48.336 9.58597 41.5782L11.0782 41.7891L11.2969 40.2422L7.42972 39.6875C7.17972 39.6563 6.93753 39.7344 6.76566 39.9063C6.59378 40.0782 6.50785 40.3282 6.54691 40.5703L7.1016 44.4375L8.64847 44.2188L8.42191 42.6407C13.0235 46.961 18.9922 49.211 25.0235 49.211C29.1875 49.211 33.375 48.1407 37.1563 45.9453L36.375 44.5938L36.3672 44.6016Z"></path><path d="M46.078 13.0547L44.7187 13.8281C49.5858 22.4141 48.2655 33.2109 41.5858 40.4141L41.7968 38.9219L40.2499 38.7031L39.6952 42.5703C39.664 42.8125 39.7421 43.0625 39.914 43.2344C40.0624 43.3828 40.2577 43.4609 40.4687 43.4609H40.578L44.4452 42.9062L44.2265 41.3594L42.6249 41.5859C49.8593 33.8906 51.3046 22.2812 46.078 13.0625V13.0547Z"></path><path d="M13.0547 3.92188L13.8281 5.28126C22.4141 0.41407 33.2109 1.73438 40.4141 8.42188L38.9219 8.21095L38.7031 9.75782L42.5703 10.3125C42.5703 10.3125 42.6406 10.3125 42.6797 10.3125C42.8828 10.3125 43.0859 10.2344 43.2344 10.0859C43.4062 9.91407 43.4922 9.66407 43.4531 9.42188L42.8984 5.5547L41.3516 5.77345L41.5781 7.37501C33.8906 0.140633 22.2734 -1.30468 13.0547 3.92188Z"></path><path d="M8.20313 11.0782L9.75001 11.2969L10.3047 7.42972C10.3359 7.18753 10.2578 6.93753 10.0859 6.76566C9.91407 6.59378 9.67188 6.50785 9.42188 6.54691L5.5547 7.1016L5.77345 8.64847L7.37501 8.42191C0.140633 16.1094 -1.30468 27.7266 3.92188 36.9453L5.28126 36.1719C0.41407 27.586 1.73438 16.7891 8.42188 9.58597L8.21095 11.0782H8.20313Z"></path></g></svg>', 'title' => 'Integración de APIs y SUNAT', 'url' => ['url' => 'https://wa.me/51986713925?text=Hola,%20quisiera%20cotizar%20un%20proyecto%20de%20desarrollo%20de%20software.'], 'desc' => 'Conexión con facturación electrónica, pasarelas de pago y ERPs existentes.', 'btn_text' => 'Ver Detalles'], ['icon' => '<svg xmlns="http://www.w3.org/2000/svg" width="50" height="50" viewBox="0 0 50 50"><path d="M27.7989 31.2999V4.7C27.7989 4.31343 27.4855 4 27.0989 4H7.49878V5.4H26.3989V31.2999H27.7989Z"></path><path d="M29.8997 36.1999C29.5131 36.1999 29.1997 36.5134 29.1997 36.8999V45.2999C29.1997 45.6865 29.5131 45.9999 29.8997 45.9999H45.2998C45.6864 45.9999 45.9998 45.6865 45.9998 45.2999V36.8999C45.9998 36.5134 45.6864 36.1999 45.2998 36.1999H38.2998V34.7999H38.9998C39.3863 34.7999 39.6998 34.4865 39.6998 34.0999V29.9974L45.9738 7.68969C45.9738 7.68183 45.9738 7.67499 45.9738 7.66713C45.9964 7.57758 46.0005 7.48427 45.9858 7.39301C45.9858 7.37455 45.9783 7.35781 45.9738 7.33969C45.9544 7.24604 45.9154 7.15785 45.8597 7.07992L43.7597 4.27993C43.6277 4.10391 43.4203 4 43.1998 4H31.9997C31.7793 4 31.5718 4.10391 31.4399 4.27993L29.3398 7.07992C29.2838 7.15751 29.2448 7.24604 29.225 7.33969C29.2206 7.35781 29.2158 7.37455 29.213 7.39301C29.1983 7.48427 29.2024 7.57758 29.225 7.66713V7.68969L35.4997 29.9974V34.0999C35.4997 34.4865 35.8132 34.7999 36.1998 34.7999H36.8998V36.1999H29.8997ZM38.2998 33.3999H36.8998V30.5999H38.2998V33.3999ZM37.5998 22.284L33.6243 8.19999H41.5752L37.5998 22.284ZM39.0039 27.2989L38.3264 24.8598L43.0296 8.19999H44.3759L39.0039 27.2989ZM32.3497 5.4H42.8498L43.8998 6.79999H31.2997L32.3497 5.4ZM32.1699 8.19999L36.925 25.0461L38.0786 29.1999H36.7302L30.8236 8.19999H32.1699ZM44.5998 44.5999H30.5997V37.5999H44.5998V44.5999Z"></path><path d="M32.3885 42.4298L33.7885 43.1298C33.9854 43.2282 34.2171 43.2282 34.414 43.1298L35.814 42.4298C36.0526 42.3108 36.2026 42.0664 36.2013 41.7998V40.3999C36.2026 40.1332 36.0526 39.8889 35.814 39.7699L34.414 39.0699C34.2171 38.9715 33.9854 38.9715 33.7885 39.0699L32.3885 39.7699C32.1499 39.8889 31.9999 40.1332 32.0012 40.3999V41.7998C31.9999 42.0664 32.1499 42.3108 32.3885 42.4298ZM33.4012 40.8326L34.1012 40.4826L34.8012 40.8326V41.3671L34.1012 41.7171L33.4012 41.3671V40.8326Z"></path><path d="M37.6013 39.0004H43.2014V40.4004H37.6013V39.0004Z"></path><path d="M37.6013 41.8004H43.2014V43.2004H37.6013V41.8004Z"></path><path d="M4.7 34.8H24.3001C24.6867 34.8 25.0001 34.4866 25.0001 34.1V13.8C25.0001 13.7853 24.9923 13.772 24.9916 13.7573C24.9878 13.6954 24.9755 13.6343 24.9554 13.5755C24.9475 13.5529 24.942 13.5321 24.9321 13.5102C24.8983 13.434 24.8508 13.3646 24.7923 13.3051L18.4923 7.00513C18.4331 6.94634 18.3638 6.89883 18.2879 6.86499C18.2653 6.85474 18.2438 6.84893 18.2178 6.84072C18.16 6.8209 18.1002 6.80928 18.0394 6.80552C18.0295 6.80791 18.0155 6.80005 18.0001 6.80005H4.7C4.31343 6.80005 4 7.11348 4 7.50005V34.1C4 34.4866 4.31343 34.8 4.7 34.8ZM22.6103 13.1H18.7001V9.18989L22.6103 13.1ZM5.40001 8.20005H17.3001V13.8C17.3001 14.1866 17.6135 14.5 18.0001 14.5H23.6001V33.4H5.40001V8.20005Z"></path><path d="M7.27842 13.7646L9.37843 14.4646C9.52199 14.5121 9.67717 14.5121 9.82072 14.4646L11.9207 13.7646C12.2068 13.6693 12.3996 13.4016 12.3996 13.1002V11.0002C12.3996 10.6987 12.2068 10.4311 11.9207 10.3357L9.82072 9.63573C9.67717 9.58822 9.52199 9.58822 9.37843 9.63573L7.27842 10.3357C6.99234 10.4311 6.79956 10.6987 6.79956 11.0002V13.1002C6.79956 13.4016 6.99234 13.6693 7.27842 13.7646ZM9.59958 11.0381L10.9996 11.505V12.5953L9.59958 13.0622L8.19957 12.5953V11.505L9.59958 11.0381Z"></path><path d="M13.7993 9.60034H15.8993V11.0003H13.7993V9.60034Z"></path><path d="M13.7993 12.4004H15.8993V13.8004H13.7993V12.4004Z"></path><path d="M4.7 46.0001H21.5001C21.8867 46.0001 22.2001 45.6866 22.2001 45.3001V36.9001C22.1964 36.8724 22.1905 36.845 22.1834 36.818C22.1793 36.7787 22.1717 36.7398 22.1601 36.7018C22.1236 36.6246 22.0873 36.5473 22.0518 36.4694C22.0439 36.4592 22.0306 36.4557 22.0224 36.4458C21.9752 36.3935 21.9202 36.3488 21.8593 36.3135C21.8368 36.2965 21.8135 36.2811 21.7893 36.2674C21.699 36.224 21.6003 36.2011 21.5001 36.2001H4.7C4.59917 36.2018 4.50005 36.2257 4.40948 36.2701C4.38521 36.2842 4.36197 36.2995 4.33941 36.3163C4.27891 36.3518 4.22422 36.3966 4.17705 36.4486C4.16885 36.4585 4.15552 36.4619 4.14766 36.4725C4.14014 36.4827 4.13091 36.5159 4.11758 36.5361C4.08408 36.5884 4.05742 36.6451 4.03931 36.7049C4.02769 36.7425 4.02017 36.7815 4.01606 36.8211C4.00923 36.8471 4.00376 36.8734 4 36.9001V45.3001C4 45.6866 4.31343 46.0001 4.7 46.0001ZM5.40001 44.6001V40.2131C5.63653 40.3355 5.89869 40.3994 6.16495 40.4001H20.0352C20.3014 40.3994 20.5636 40.3355 20.8001 40.2131V44.6001H5.40001ZM20.6036 37.6001L20.3059 38.7902C20.2741 38.9136 20.1626 39.0001 20.0352 39.0001H6.16495C6.03712 39.0004 5.92535 38.9139 5.89357 38.7902L5.59654 37.6001H20.6036Z"></path><path d="M6.79956 41.8004H8.19957V43.2004H6.79956V41.8004Z"></path><path d="M9.6001 41.8004H13.8001V43.2004H9.6001V41.8004Z"></path><path d="M6.79956 30.6003V32.0003H22.1997V30.6003H6.79956Z"></path></svg>', 'title' => 'E-commerce B2B y B2C', 'url' => ['url' => 'https://wa.me/51986713925?text=Hola,%20quisiera%20cotizar%20un%20proyecto%20de%20desarrollo%20de%20software.'], 'desc' => 'Tiendas online de alto rendimiento con control de inventario en tiempo real.', 'btn_text' => 'Ver Detalles'], ['icon' => '<svg xmlns="http://www.w3.org/2000/svg" width="50" height="50" viewBox="0 0 50 50"><path d="M32.8125 14.9617C32.7867 14.9773 32.757 14.9813 32.7312 15L31.171 16.1719C30.8265 16.4313 30.757 16.9211 31.0156 17.2656C31.1687 17.4703 31.4039 17.5773 31.6414 17.5773C31.8046 17.5773 31.9695 17.5266 32.1101 17.4211L32.164 17.3805C31.4023 19.9742 29.0054 21.875 26.1695 21.875C24.275 21.875 22.5046 21.0289 21.3101 19.5539C21.039 19.2187 20.546 19.1672 20.2117 19.4383C19.8757 19.7102 19.8242 20.2023 20.096 20.5367C21.5882 22.3797 23.8015 23.4375 26.1695 23.4375C29.789 23.4375 32.8328 20.9586 33.7156 17.6125L33.75 17.6586C33.9031 17.8633 34.1382 17.9703 34.3757 17.9703C34.539 17.9703 34.7039 17.9195 34.8445 17.8141C35.189 17.5547 35.2585 17.0648 35 16.7203L33.8257 15.1562C33.814 15.1406 33.7976 15.1344 33.7851 15.1203C33.7492 15.0789 33.7085 15.0461 33.6656 15.0133C33.6265 14.9844 33.5898 14.9555 33.5476 14.9336C33.5039 14.9117 33.457 14.8992 33.4085 14.8852C33.3578 14.8703 33.3085 14.8578 33.2562 14.8539C33.2367 14.8539 33.2195 14.8438 33.2007 14.8438C33.1679 14.8438 33.1406 14.8586 33.1093 14.8617C33.0578 14.868 33.0078 14.8758 32.9578 14.8922C32.9054 14.9102 32.8601 14.9344 32.8125 14.9617Z"></path><path d="M47.2625 21.0922C47.2625 17.0367 44.154 13.6945 40.1938 13.3188C39.8032 5.91094 33.6727 0 26.1696 0C20.3555 0 15.3532 3.54766 13.2157 8.59219H12.8938C7.2938 8.59219 2.73755 13.1492 2.73755 18.75C2.73755 22.9656 5.31958 26.5867 8.98442 28.1211V30.5164C5.90708 30.9031 3.51567 33.5312 3.51489 36.7125C3.51567 40.1586 6.32036 42.9625 9.76567 42.9625C13.2118 42.9625 16.0149 40.1586 16.0149 36.7125C16.0149 33.5312 13.6243 30.9031 10.5469 30.5164V28.6211C11.3016 28.8008 12.0852 28.9062 12.8938 28.9062H23.829V34.4148C19.8868 34.8086 16.7977 38.1437 16.7977 42.1875C16.7977 46.4953 20.3024 50 24.6102 50C28.918 50 32.4227 46.4953 32.4227 42.1875C32.4227 38.1437 29.3336 34.8086 25.3915 34.4148V28.9062H38.6688V30.5172C35.5915 30.9039 33.2 33.532 33.1993 36.7133C33.2 40.1594 36.0047 42.9633 39.45 42.9633C42.8961 42.9633 45.6993 40.1594 45.6993 36.7133C45.6993 33.532 43.3086 30.9039 40.2313 30.5172V28.8672C44.1735 28.4734 47.2625 25.1375 47.2625 21.0922ZM14.4524 36.7125C14.4524 39.2977 12.35 41.4 9.76567 41.4C7.18052 41.4 5.07817 39.2977 5.07739 36.7125C5.07817 34.1273 7.18052 32.025 9.76567 32.025C12.35 32.025 14.4524 34.1281 14.4524 36.7125ZM30.8602 42.1875C30.8602 45.6336 28.0563 48.4375 24.6102 48.4375C21.1641 48.4375 18.3602 45.6336 18.3602 42.1875C18.3602 38.7414 21.1641 35.9375 24.6102 35.9375C28.0563 35.9375 30.8602 38.7414 30.8602 42.1875ZM4.30005 18.75C4.30005 14.0867 8.03442 10.2867 12.6688 10.1664C12.311 11.4055 12.1079 12.7102 12.1079 14.0625C12.1079 14.4945 12.4571 14.8438 12.8891 14.8438C13.3211 14.8438 13.6704 14.4945 13.6704 14.0625C13.6704 7.17031 19.2774 1.5625 26.1696 1.5625C33.0618 1.5625 38.6688 7.17031 38.6688 14.0625C38.6688 14.4945 39.018 14.8438 39.45 14.8438H39.4508C42.8969 14.8438 45.7 17.6469 45.7 21.0922C45.7 24.5391 42.8969 27.3438 39.4508 27.3438H12.8938C8.15474 27.3438 4.30005 23.4883 4.30005 18.75ZM44.1368 36.7125C44.1368 39.2977 42.0344 41.4 39.45 41.4C36.8649 41.4 34.7625 39.2977 34.7618 36.7125C34.7625 34.1273 36.8649 32.025 39.45 32.025C42.0344 32.025 44.1368 34.1281 44.1368 36.7125Z"></path><path d="M26.4 44.2992C26.5523 44.4515 26.7523 44.5281 26.9523 44.5281C27.1523 44.5281 27.3523 44.4515 27.5047 44.2992L29.0617 42.7429C29.0633 42.7414 29.0648 42.7414 29.0664 42.7398C29.2188 42.5875 29.2953 42.3867 29.2953 42.1867C29.2953 41.9867 29.2188 41.7859 29.0664 41.6335C29.0648 41.632 29.0633 41.632 29.0617 41.6304L27.5047 40.0726C27.1992 39.7671 26.7055 39.7671 26.4 40.0726C26.0945 40.3781 26.0945 40.8718 26.4 41.1773L27.4086 42.1867L26.4 43.1945C26.0945 43.5 26.0945 43.9945 26.4 44.2992Z"></path><path d="M22.8189 40.0726C22.5134 39.7671 22.0197 39.7671 21.7142 40.0726L20.1611 41.6273C20.158 41.6304 20.1541 41.6304 20.1517 41.6335C19.9986 41.7867 19.9228 41.9867 19.9236 42.1875C19.9228 42.3882 19.9986 42.589 20.1517 42.7414C20.1541 42.7445 20.158 42.7445 20.1611 42.7476L21.7142 44.3007C21.8666 44.4531 22.0666 44.5296 22.2666 44.5296C22.4666 44.5296 22.6666 44.4531 22.8189 44.3007C23.1244 43.9953 23.1244 43.5015 22.8189 43.196L21.8103 42.1875L22.8189 41.1773C23.1244 40.8718 23.1244 40.3773 22.8189 40.0726Z"></path><path d="M23.6399 46.0719C23.7032 46.0883 23.7672 46.0954 23.8297 46.0954C24.1797 46.0954 24.4977 45.8586 24.5868 45.5032L26.1485 39.2516C26.2539 38.8336 25.9993 38.4094 25.5797 38.3047C25.1594 38.1977 24.7368 38.4539 24.6329 38.8735L23.0711 45.125C22.9657 45.543 23.2211 45.9672 23.6399 46.0719Z"></path><path d="M41.2375 38.0524C41.3899 38.2047 41.5899 38.2813 41.7899 38.2813C41.9899 38.2813 42.1899 38.2047 42.3422 38.0524L43.1196 37.2758C43.1211 37.2742 43.1227 37.2742 43.1243 37.2727C43.2766 37.1203 43.3532 36.9196 43.3532 36.7196C43.3532 36.5196 43.2766 36.3188 43.1243 36.1664C43.1227 36.1649 43.1211 36.1649 43.1196 36.1633L42.3461 35.3899C42.0407 35.0844 41.5469 35.0844 41.2415 35.3899C40.936 35.6953 40.936 36.1891 41.2415 36.4946L41.4665 36.7196L41.2375 36.9477C40.9329 37.2524 40.9329 37.7469 41.2375 38.0524Z"></path><path d="M37.6603 35.3867C37.3548 35.0812 36.8611 35.0812 36.5556 35.3867L35.7783 36.1633C35.7767 36.1648 35.7751 36.1648 35.7736 36.1664C35.6212 36.3187 35.5447 36.5195 35.5447 36.7195C35.5447 36.9195 35.6212 37.1203 35.7736 37.2726C35.7751 37.2742 35.7767 37.2742 35.7783 37.2758L36.5556 38.0523C36.708 38.2047 36.908 38.2812 37.108 38.2812C37.308 38.2812 37.508 38.2047 37.6603 38.0523C37.9658 37.7469 37.9658 37.2523 37.6603 36.9476L37.4322 36.7195L37.6603 36.4914C37.9658 36.1867 37.9658 35.6922 37.6603 35.3867Z"></path><path d="M39.0805 34.964L38.3008 38.0874C38.1969 38.5062 38.4508 38.9304 38.8704 39.0351C38.9337 39.0507 38.9977 39.0578 39.0602 39.0578C39.4102 39.0578 39.7282 38.8203 39.818 38.4656L40.5977 35.3421C40.7016 34.9234 40.4477 34.4992 40.0282 34.3945C39.6079 34.2921 39.1852 34.546 39.0805 34.964Z"></path><path d="M11.5531 38.0524C11.7054 38.2047 11.9054 38.2813 12.1054 38.2813C12.3054 38.2813 12.5054 38.2047 12.6578 38.0524L13.4351 37.2758C13.4367 37.2742 13.4382 37.2742 13.4398 37.2727C13.5921 37.1203 13.6687 36.9196 13.6687 36.7196C13.6687 36.5196 13.5921 36.3188 13.4398 36.1664C13.4382 36.1649 13.4367 36.1649 13.4351 36.1633L12.6617 35.3899C12.3562 35.0844 11.8625 35.0844 11.557 35.3899C11.2515 35.6953 11.2515 36.1891 11.557 36.4946L11.782 36.7196L11.5531 36.9477C11.2476 37.2524 11.2476 37.7469 11.5531 38.0524Z"></path><path d="M7.97573 35.3867C7.67026 35.0812 7.17651 35.0812 6.87104 35.3867L6.0937 36.1633C6.09214 36.1648 6.09058 36.1648 6.08901 36.1664C5.93667 36.3187 5.86011 36.5195 5.86011 36.7195C5.86011 36.9195 5.93667 37.1203 6.08901 37.2726C6.09058 37.2742 6.09214 37.2742 6.0937 37.2758L6.87104 38.0523C7.02339 38.2047 7.22339 38.2812 7.42339 38.2812C7.62339 38.2812 7.82339 38.2047 7.97573 38.0523C8.2812 37.7469 8.2812 37.2523 7.97573 36.9476L7.74761 36.7195L7.97573 36.4914C8.2812 36.1867 8.2812 35.6922 7.97573 35.3867Z"></path><path d="M9.39621 34.964L8.61652 38.0874C8.51261 38.5062 8.76652 38.9304 9.18605 39.0351C9.24933 39.0507 9.31339 39.0578 9.37589 39.0578C9.72589 39.0578 10.0439 38.8203 10.1337 38.4656L10.9134 35.3421C11.0173 34.9234 10.7634 34.4992 10.3439 34.3945C9.92589 34.2921 9.50089 34.546 9.39621 34.964Z"></path><path d="M18.514 16.0969L18.5156 16.0977V16.0984C18.5257 16.1117 18.5406 16.1156 18.5515 16.1281C18.6046 16.1914 18.6687 16.2406 18.7398 16.2836C18.7601 16.2969 18.7749 16.3195 18.796 16.3305C18.8023 16.3336 18.8093 16.332 18.8148 16.3352C18.914 16.3813 19.0226 16.4102 19.139 16.4102H19.1398C19.221 16.4102 19.3031 16.3969 19.3827 16.3711C19.3906 16.3687 19.396 16.3633 19.4023 16.3609C19.407 16.3594 19.4109 16.3555 19.4156 16.3539C19.4468 16.3422 19.4726 16.325 19.5015 16.3094C19.5367 16.2906 19.5749 16.2789 19.6077 16.2539L19.6093 16.2523L21.1695 15.0773C21.514 14.818 21.5827 14.3281 21.3234 13.9836C21.0648 13.6406 20.5765 13.5703 20.2296 13.8297L20.1773 13.8695C20.9398 11.2781 23.3359 9.37891 26.171 9.37891C28.0656 9.37891 29.8359 10.225 31.0304 11.7C31.3015 12.0352 31.7937 12.0867 32.1288 11.8156C32.4648 11.5437 32.5163 11.0516 32.2445 10.7172C30.7523 8.87422 28.539 7.81641 26.171 7.81641C22.5523 7.81641 19.5093 10.293 18.6257 13.6375L18.5945 13.5961C18.3367 13.2523 17.846 13.1797 17.5007 13.4391C17.1562 13.6977 17.0851 14.1875 17.3437 14.5328L18.514 16.0969Z"></path></svg>', 'title' => 'Cloud, Docker y DevOps', 'url' => ['url' => 'https://wa.me/51986713925?text=Hola,%20quisiera%20cotizar%20un%20proyecto%20de%20desarrollo%20de%20software.'], 'desc' => 'Infraestructura en la nube, contenedores, CI/CD y alta disponibilidad.', 'btn_text' => 'Ver Detalles'], ['icon' => '<svg xmlns="http://www.w3.org/2000/svg" width="50" height="50" viewBox="0 0 50 50"><g><path d="M24.6202 36.932C19.9804 36.932 16.2057 40.7064 16.2057 45.3459C16.2057 46.2565 16.7033 47.5251 19.0738 48.3978C20.5486 48.9409 22.5182 49.2399 24.62 49.2399C28.8082 49.2399 33.0343 48.0359 33.0343 45.346C33.0342 40.7065 29.2598 36.932 24.6202 36.932ZM24.62 47.8444C20.6842 47.8444 17.6012 46.747 17.6012 45.346C17.6012 41.476 20.7499 38.3276 24.6202 38.3276C28.4903 38.3276 31.6388 41.476 31.6388 45.346C31.6387 46.747 28.5558 47.8444 24.62 47.8444ZM24.6202 36.2721C26.9715 36.2721 28.8845 34.3593 28.8845 32.008C28.8845 29.657 26.9716 27.7444 24.6202 27.7444C22.2689 27.7444 20.356 29.657 20.356 32.008C20.356 34.3593 22.2689 36.2721 24.6202 36.2721ZM24.6202 29.1398C26.2021 29.1398 27.489 30.4265 27.489 32.008C27.489 33.5898 26.2021 34.8767 24.6202 34.8767C23.0384 34.8767 21.7515 33.5898 21.7515 32.008C21.7515 30.4265 23.0384 29.1398 24.6202 29.1398ZM9.16351 20.9464C9.28391 20.9464 9.40442 20.9153 9.51237 20.8529L17.9781 15.9652C18.194 15.8405 18.327 15.6101 18.327 15.3609V5.58542C18.327 5.33613 18.194 5.10578 17.9781 4.98118L9.51237 0.0934736C9.29647 -0.0311213 9.03054 -0.0311213 8.81464 0.0934736L0.348866 4.98118C0.133067 5.10588 0 5.33613 0 5.58542V15.3608C0 15.6101 0.132968 15.8405 0.348866 15.9651L8.81464 20.8528C8.92259 20.9152 9.043 20.9464 9.16351 20.9464ZM12.9166 9.11205L13.8761 8.55805V11.0197L12.9166 11.5738V9.11205ZM12.2189 7.90348L5.14856 3.82135L6.10804 3.26735L13.1783 7.34938L12.2189 7.90348ZM10.8233 8.70916L9.16351 9.66745L2.09319 5.58542L3.753 4.62713L10.8233 8.70916ZM9.86124 19.0401V10.876L11.5211 9.91763V12.7822C11.5211 13.0315 11.6541 13.2619 11.87 13.3865C11.978 13.4488 12.0985 13.48 12.2189 13.48C12.3393 13.48 12.4598 13.4489 12.5677 13.3865L14.9227 12.0267C15.1386 11.9021 15.2715 11.6717 15.2715 11.4224V7.75237L16.9314 6.79399V14.958L9.86124 19.0401ZM9.16351 1.50339L16.2338 5.58542L14.5738 6.5438L7.5036 2.46177L9.16351 1.50339ZM1.39546 6.79399L8.46577 10.876V19.0401L1.39546 14.958V6.79399ZM47.9861 7.06331C47.4951 7.06331 47.0895 6.79169 46.901 6.33687C46.7125 5.88195 46.8074 5.40301 47.1546 5.05574C47.6433 4.56693 47.6433 3.77142 47.1546 3.2825L45.9573 2.0852C45.7204 1.84847 45.4056 1.71799 45.0707 1.71799C44.7356 1.71799 44.4208 1.84847 44.184 2.0852C43.8368 2.43247 43.3579 2.52716 42.903 2.33877C42.4482 2.15029 42.1766 1.7447 42.1766 1.2537C42.1766 0.562249 41.6141 -0.00012207 40.9227 -0.00012207H39.2296C38.5382 -0.00012207 37.9757 0.562349 37.9757 1.2537C37.9757 1.7447 37.7041 2.15029 37.2493 2.33877C36.7944 2.52706 36.3155 2.43237 35.9683 2.0852C35.4794 1.59639 34.6838 1.59639 34.195 2.0852L32.9977 3.2825C32.5088 3.77142 32.5088 4.56693 32.9977 5.05584C33.3449 5.40291 33.4397 5.88185 33.2512 6.33687C33.0628 6.79169 32.6572 7.06331 32.1662 7.06331C31.4748 7.06331 30.9123 7.62578 30.9123 8.31714V10.0102C30.9123 10.7017 31.4748 11.2641 32.1662 11.2641C32.6572 11.2641 33.0628 11.5357 33.2512 11.9905C33.4397 12.4453 33.3448 12.9243 32.9977 13.2714C32.7609 13.5083 32.6304 13.8231 32.6304 14.1581C32.6304 14.4932 32.7609 14.8081 32.9977 15.0449L34.195 16.2422C34.6838 16.731 35.4794 16.731 35.9683 16.2422C36.316 15.8942 36.7952 15.7991 37.2498 15.9872C37.7043 16.1756 37.9757 16.5817 37.9757 17.0736C37.9757 17.765 38.5382 18.3274 39.2296 18.3274H40.9227C41.6141 18.3274 42.1766 17.7649 42.1766 17.0736C42.1766 16.5826 42.4482 16.177 42.903 15.9885C43.3579 15.8 43.8369 15.8949 44.184 16.242C44.4208 16.4788 44.7357 16.6093 45.0708 16.6093C45.4057 16.6093 45.7205 16.4788 45.9574 16.2421L47.1546 15.0448C47.3914 14.808 47.5219 14.4932 47.5219 14.158C47.5219 13.8232 47.3915 13.5083 47.1547 13.2713C46.8075 12.9243 46.7127 12.4453 46.9011 11.9904C47.0895 11.5355 47.4951 11.264 47.9862 11.264C48.6775 11.264 49.24 10.7015 49.24 10.0101V8.31714C49.2399 7.62578 48.6774 7.06331 47.9861 7.06331ZM47.8444 9.87238C46.8466 9.92411 45.9992 10.5211 45.6118 11.4566C45.2244 12.3922 45.4014 13.4136 46.0704 14.1556L45.0682 15.1578C44.326 14.4888 43.3046 14.3116 42.369 14.6993C41.4335 15.0868 40.8365 15.9342 40.7848 16.9319H39.3676C39.3159 15.9332 38.7191 15.0853 37.7838 14.698C36.8487 14.3104 35.8271 14.4881 35.0843 15.1577L34.0821 14.1555C34.7511 13.4134 34.9281 12.3921 34.5406 11.4565C34.1531 10.521 33.3057 9.92401 32.308 9.87228V8.45509C33.3058 8.40335 34.1532 7.8064 34.5406 6.87084C34.928 5.93528 34.7511 4.9139 34.0821 4.17181L35.0843 3.16967C35.8264 3.8386 36.8477 4.01562 37.7834 3.62818C38.7189 3.24064 39.3159 2.3933 39.3676 1.39554H40.7848C40.8365 2.3934 41.4335 3.24074 42.369 3.62818C43.3046 4.01562 44.3259 3.8387 45.0682 3.16967L46.0704 4.17191C45.4014 4.914 45.2244 5.93528 45.6119 6.87094C45.9993 7.8065 46.8467 8.40345 47.8445 8.45519V9.87238H47.8444ZM40.0762 4.3288C37.4103 4.3288 35.2413 6.49775 35.2413 9.16378C35.2413 11.8297 37.4103 13.9987 40.0762 13.9987C42.7422 13.9987 44.9111 11.8297 44.9111 9.16378C44.9111 6.49765 42.7421 4.3288 40.0762 4.3288ZM40.0762 12.6031C38.1798 12.6031 36.6368 11.0602 36.6368 9.16368C36.6368 7.26715 38.1797 5.72417 40.0762 5.72417C41.9727 5.72417 43.5156 7.26705 43.5156 9.16368C43.5156 11.0602 41.9727 12.6031 40.0762 12.6031ZM20.6294 10.4978C20.6294 10.1125 20.9418 9.80011 21.3272 9.80011H26.2282L25.7962 9.36812C25.5237 9.0956 25.5237 8.65384 25.7962 8.38133C26.0686 8.10901 26.5105 8.10901 26.7829 8.38133L28.406 10.0044C28.6786 10.277 28.6786 10.7187 28.406 10.9912L26.7829 12.6145C26.6467 12.7506 26.4681 12.8188 26.2895 12.8188C26.1109 12.8188 25.9324 12.7506 25.7961 12.6145C25.5236 12.3419 25.5236 11.9002 25.7961 11.6277L26.2281 11.1957H21.3271C20.9418 11.1956 20.6294 10.8833 20.6294 10.4978ZM40.7739 23.0562V39.0989C40.7739 39.4842 40.4615 39.7966 40.0762 39.7966H36.3336L36.7656 40.2286C37.0381 40.5011 37.0381 40.9429 36.7656 41.2154C36.6293 41.3515 36.4508 41.4197 36.2722 41.4197C36.0935 41.4197 35.915 41.3515 35.7788 41.2154L34.1556 39.5922C33.8831 39.3197 33.8831 38.878 34.1556 38.6055L35.7788 36.9823C36.0512 36.71 36.493 36.71 36.7655 36.9823C37.038 37.2548 37.038 37.6966 36.7655 37.9691L36.3335 38.4011H39.3784V23.0562C39.3784 22.6709 39.6908 22.3585 40.0761 22.3585C40.4614 22.3585 40.7739 22.6709 40.7739 23.0562ZM15.0843 38.6055C15.2151 38.7363 15.2886 38.9139 15.2886 39.0989C15.2886 39.2839 15.2151 39.4614 15.0843 39.5922L13.461 41.2154C13.3248 41.3515 13.1462 41.4197 12.9676 41.4197C12.789 41.4197 12.6105 41.3515 12.4742 41.2153C12.2017 40.9429 12.2017 40.5011 12.4742 40.2286L12.9062 39.7966H9.16361C8.77826 39.7966 8.46587 39.4842 8.46587 39.0989V23.0562C8.46587 22.6709 8.77826 22.3585 9.16361 22.3585C9.54895 22.3585 9.86134 22.6709 9.86134 23.0562V38.4011H12.9062L12.4742 37.9691C12.2017 37.6966 12.2017 37.2548 12.4742 36.9824C12.7467 36.7099 13.1885 36.71 13.4609 36.9823L15.0843 38.6055Z"></path></g></svg>', 'title' => 'Soporte y Evolución TI', 'url' => ['url' => 'https://wa.me/51986713925?text=Hola,%20quisiera%20cotizar%20un%20proyecto%20de%20desarrollo%20de%20software.'], 'desc' => 'Mesa de ayuda, monitoreo 24/7 y mantenimiento evolutivo de tus sistemas.', 'btn_text' => 'Ver Detalles']]]);
            $this->end_controls_section();
            $this->add_style_controls('h1, h2, h3, h4', 'p');
        }
        protected function render() {
            $s = $this->get_settings_for_display();
            $items = (array) ($s['items'] ?? []);
            $default_badges = ['-70% tiempo', '0% errores', 'Tiempo real', 'Sin límites'];
            ?>
<div class="our-service-section style-2">
    <div class="container">
        <div class="benefits-surface">
            <div class="row">
                <div class="col-lg-12 mb-60">
                    <div class="section-title three">
                        <div class="left-content">
                            <span><?php echo esc_html($s['subtitle']); ?></span>
                            <h2 class="text-anim"><?php echo esc_html($s['title']); ?></h2>
                        </div>
                        <div class="right-content">
                            <p class="text-anim"><?php echo esc_html($s['lead']); ?></p>
                            <a href="<?php echo esc_url($s['btn_url']['url'] ?? '#'); ?>" class="view-more-btn">
                                <?php echo esc_html($s['btn_text']); ?>
                                <svg class="arrow" width="20" height="20" viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg">
                                    <g>
                                        <path d="M6.36416 4.94971C6.37964 5.45636 8.04642 6.14449 8.42737 6.15336L12.6752 6.15336L4.95937 13.8691C4.68614 14.1424 4.68613 14.5854 4.95937 14.8586C5.23261 15.1319 5.67561 15.1319 5.94884 14.8586L13.6646 7.14283L13.6646 11.3906C13.6647 11.777 14.4631 13.4349 14.8494 13.435C15.2358 13.4349 15.0638 11.777 15.0638 11.3906L15.0638 5.45375C15.0637 5.06741 14.7506 4.75424 14.3642 4.75416L8.42738 4.75416C8.0235 4.75908 6.35447 4.48628 6.36416 4.94971Z"></path>
                                    </g>
                                </svg>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            <div class="alesstec-benefits-track">
                <?php foreach ($items as $i => $item):
                    $badge = trim((string) ($item['badge'] ?? ''));
                    if ($badge === '' && isset($default_badges[$i])) {
                        $badge = $default_badges[$i];
                    }
                    $step_num = str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT);
                ?><div class="alesstec-benefits-item">
                    <div class="service-card style-2">
                        <div class="service-card-content">
                            <div class="service-card-top">
                                <div class="icon">
                                    <?php echo $item['icon']; ?>
                                </div>
                                <div class="service-card-meta">
                                    <?php if ($badge !== ''): ?>
                                        <span class="benefit-badge"><?php echo esc_html($badge); ?></span>
                                    <?php endif; ?>
                                    <span class="benefit-index"><?php echo esc_html($step_num); ?></span>
                                </div>
                            </div>
                            <h3><a href="<?php echo esc_url($item['url']['url'] ?? '#'); ?>"><?php echo esc_html($item['title']); ?></a></h3>
                            <p><?php echo esc_html($item['desc']); ?></p>
                            <div class="service-card-footer">
                                <a href="<?php echo esc_url($item['url']['url'] ?? '#'); ?>" class="view-details-btn">
                                    <?php echo esc_html($item['btn_text']); ?>
                                    <svg class="arrow" width="18" height="18" viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg">
                                        <g>
                                            <path d="M6.36416 4.94971C6.37964 5.45636 8.04642 6.14449 8.42737 6.15336L12.6752 6.15336L4.95937 13.8691C4.68614 14.1424 4.68613 14.5854 4.95937 14.8586C5.23261 15.1319 5.67561 15.1319 5.94884 14.8586L13.6646 7.14283L13.6646 11.3906C13.6647 11.777 14.4631 13.4349 14.8494 13.435C15.2358 13.4349 15.0638 11.777 15.0638 11.3906L15.0638 5.45375C15.0637 5.06741 14.7506 4.75424 14.3642 4.75416L8.42738 4.75416C8.0235 4.75908 6.35447 4.48628 6.36416 4.94971Z"></path>
                                        </g>
                                    </svg>
                                </a>
                            </div>
                        </div>
                    </div>
                </div><?php endforeach; ?>
            </div>
        </div>
    </div>
</div>
            <?php
        }
    }
    // softro_portfolio
    class Softro_Portfolio_Widget extends Softro_Base_Widget {
        public function get_name() { return 'softro_portfolio'; }
        public function get_title() { return __('Alesstec Portafolio Software', 'softro-wp'); }
        public function get_icon() { return 'eicon-gallery-grid'; }
        protected function register_controls() {
            $this->start_controls_section('content', ['label' => __('Contenido', 'softro-wp')]);
            $this->add_control('subtitle', ['label' => 'Subtítulo', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Portafolio']);
            $this->add_control('title', ['label' => 'Título', 'type' => \Elementor\Controls_Manager::TEXTAREA, 'default' => 'Proyectos de Software que Impulsan Empresas']);
            $this->add_control('lead', ['label' => 'Texto derecho', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Soluciones reales desplegadas en Perú']);
            $this->add_control('btn_url', ['label' => 'Enlace botón', 'type' => \Elementor\Controls_Manager::URL, 'default' => ['url' => 'https://alesstec.com/#portfolio']]);
            $this->add_control('btn_text', ['label' => 'Texto botón', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Ver Más']);
            $this->add_control('cta_title', ['label' => 'Título CTA inferior', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Impulsa tu empresa con software a medida']);
            $this->add_control('cta_url', ['label' => 'Enlace CTA inferior', 'type' => \Elementor\Controls_Manager::URL, 'default' => ['url' => 'https://wa.me/51986713925?text=Hola,%20quisiera%20cotizar%20un%20proyecto%20de%20desarrollo%20de%20software.']]);
            $this->add_control('cta_text', ['label' => 'Texto CTA inferior', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Contáctanos']);
            $rep = new \Elementor\Repeater();
            $rep->add_control('title', ['label' => 'Título', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Sistema Integral de Ventas e Inventario']);
            $rep->add_control('url', ['label' => 'Enlace', 'type' => \Elementor\Controls_Manager::URL, 'default' => ['url' => 'https://alesstec.com/#portfolio']]);
            $rep->add_control('img', ['label' => 'Imagen', 'type' => \Elementor\Controls_Manager::MEDIA, 'default' => ['url' => '/wp-content/themes/softro-wp/assets/uploads/uploads/2026/03/portfolio-12.webp']]);
            $rep->add_control('tags', ['label' => 'Etiquetas (coma)', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'ERP, Stock en tiempo real, Cloud']);
            $this->add_control('items', ['label' => __('Elementos', 'softro-wp'), 'type' => \Elementor\Controls_Manager::REPEATER, 'fields' => $rep->get_controls(), 'title_field' => '{{{ title }}}', 'default' => [['title' => 'Sistema Integral de Ventas e Inventario', 'url' => ['url' => 'https://alesstec.com/#portfolio'], 'img' => ['url' => '/wp-content/themes/softro-wp/assets/uploads/uploads/2026/03/portfolio-12.webp'], 'tags' => 'ERP, Stock en tiempo real, Cloud'], ['title' => 'Plataforma de Continuidad Operativa', 'url' => ['url' => 'https://alesstec.com/#portfolio'], 'img' => ['url' => '/wp-content/themes/softro-wp/assets/uploads/uploads/2026/03/portfolio-11.webp'], 'tags' => 'Servidores, Infraestructura, Soporte'], ['title' => 'Despliegue Corporativo Multi-Sede', 'url' => ['url' => 'https://alesstec.com/#portfolio'], 'img' => ['url' => '/wp-content/themes/softro-wp/assets/uploads/uploads/2026/03/portfolio-10.webp'], 'tags' => 'Redes, Configuración, Multi-sede'], ['title' => 'Facturación Electrónica y SUNAT', 'url' => ['url' => 'https://alesstec.com/#portfolio'], 'img' => ['url' => '/wp-content/themes/softro-wp/assets/uploads/uploads/2026/03/portfolio-9.webp'], 'tags' => 'APIs, Automatización, SUNAT'], ['title' => 'Dashboard de Datos Financieros', 'url' => ['url' => 'https://alesstec.com/#portfolio'], 'img' => ['url' => '/wp-content/themes/softro-wp/assets/uploads/uploads/2026/03/portfolio-8.webp'], 'tags' => 'BI, Datos, Dashboards'], ['title' => 'E-commerce B2B con Sincronización de Stock', 'url' => ['url' => 'https://alesstec.com/#portfolio'], 'img' => ['url' => '/wp-content/themes/softro-wp/assets/uploads/uploads/2026/03/portfolio-7.webp'], 'tags' => 'E-commerce, Web App, Integraciones']]]);
            $this->end_controls_section();
            $this->add_style_controls('h1, h2, h3, h4', 'p');
        }
        protected function render() {
            $s = $this->get_settings_for_display();
            $items = (array) ($s['items'] ?? []);
            ?>
<div class="home2-portfolio-section">
            <div class="container">
                                    <div class="row gy-md-5 gy-4 align-items-center justify-content-between mb-70">
                        <div class="section-title three white-color">
                            <div class="left-content">
                                                                    <span><?php echo esc_html($s['subtitle']); ?></span>
                                
                                                                    <h2 class="text-anim"><?php echo esc_html($s['title']); ?></h2>
                                                            </div>
                            <div class="right-content">
                                                                    <p class="text-anim"><?php echo esc_html($s['lead']); ?></p>
                                
                                                                    <a class="view-more-btn"  href="<?php echo esc_url($s['btn_url']['url'] ?? '#'); ?>">
                                        <?php echo esc_html($s['btn_text']); ?>                                        <svg class="arrow" width="20" height="20" viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg">
                                            <g>
                                                <path d="M6.36416 4.94965C6.37964 5.4563 8.04642 6.14443 8.42737 6.1533L12.6752 6.1533L4.95937 13.8691C4.68614 14.1423 4.68613 14.5853 4.95937 14.8586C5.23261 15.1318 5.67561 15.1318 5.94884 14.8586L13.6646 7.14277L13.6646 11.3906C13.6647 11.7769 14.4631 13.4349 14.8494 13.4349C15.2358 13.4349 15.0638 11.7769 15.0638 11.3905L15.0638 5.45369C15.0637 5.06735 14.7506 4.75418 14.3642 4.7541L8.42738 4.7541C8.0235 4.75902 6.35447 4.48622 6.36416 4.94965Z" />
                                            </g>
                                        </svg>
                                    </a>
                                                            </div>
                        </div>
                    </div>
                
                                    <ul class="portfolio-wrap">
                                                    <?php foreach ($items as $i => $item): ?><li class="single-portfolio wow animate fadeInDown" data-wow-delay="<?php echo ($i + 1) * 100; ?>ms" data-wow-duration="1500ms">
                                <div class="content">
                                                                            <h3><a href="<?php echo esc_url($item['url']['url'] ?? '#'); ?>"><?php echo esc_html($item['title']); ?></a></h3>
                                                                    </div>

                                <div class="portfolio-img">
                                    <img decoding="async" src="<?php echo esc_url($item['img']['url'] ?? ''); ?>" alt="<?php echo esc_attr($item['title']); ?>">
                                </div>

                                                                    <div class="list-item">
                                        <ul><?php foreach (array_filter(array_map('trim', explode(',', (string) $item['tags']))) as $t): ?><li><a href="<?php echo esc_url($item['url']['url'] ?? '#'); ?>"><?php echo esc_html($t); ?></a></li><?php endforeach; ?></ul>
                                    </div>
                                
                                <a class="details-btn" href="<?php echo esc_url($item['url']['url'] ?? '#'); ?>">
                                    <div class="icon">
                                        <svg width="23" height="23" viewBox="0 0 23 23" xmlns="http://www.w3.org/2000/svg"><path d="M6.48587 4.91838C6.55342 5.54426 8.67525 6.53409 9.146 6.57738L14.3857 6.93811L5.60611 15.7944C5.2952 16.108 5.33757 16.6541 5.70074 17.0142C6.06392 17.3742 6.61038 17.4118 6.92129 17.0982L15.7009 8.24191L16.1072 13.4783C16.1442 13.9546 17.2876 16.0662 17.7642 16.0991C18.2408 16.1319 17.87 14.0734 17.8331 13.5971L17.2653 6.27854C17.2283 5.80227 16.812 5.38962 16.3354 5.35671L9.01219 4.85254C8.51447 4.8243 6.42959 4.34627 6.48587 4.91838Z" /></svg>                                    </div>
                                </a>
                            </li><?php endforeach; ?>
                                            </ul>
                
                                    <div class="row justify-content-center">
                        <div class="col-lg-8 pt-80">
                            <div class="contact-area">
                                                                    <h4><?php echo esc_html($s['cta_title']); ?></h4>
                                
                                                                    <a class="primary-btn1"  href="#">
                                        <span>
                                            <?php echo esc_html($s['cta_text']); ?>                                            <svg width="20" height="20" viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg"><g><path d="M6.36416 4.94971C6.37964 5.45636 8.04642 6.14449 8.42737 6.15336L12.6752 6.15336L4.95937 13.8691C4.68614 14.1424 4.68613 14.5854 4.95937 14.8586C5.23261 15.1319 5.67561 15.1319 5.94884 14.8586L13.6646 7.14283L13.6646 11.3906C13.6647 11.777 14.4631 13.4349 14.8494 13.435C15.2358 13.4349 15.0638 11.777 15.0638 11.3906L15.0638 5.45375C15.0637 5.06741 14.7506 4.75424 14.3642 4.75416L8.42738 4.75416C8.0235 4.75908 6.35447 4.48628 6.36416 4.94971Z" /></g></svg>                                        </span>
                                        <span>
                                            <?php echo esc_html($s['cta_text']); ?>                                            <svg width="20" height="20" viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg"><g><path d="M6.36416 4.94971C6.37964 5.45636 8.04642 6.14449 8.42737 6.15336L12.6752 6.15336L4.95937 13.8691C4.68614 14.1424 4.68613 14.5854 4.95937 14.8586C5.23261 15.1319 5.67561 15.1319 5.94884 14.8586L13.6646 7.14283L13.6646 11.3906C13.6647 11.777 14.4631 13.4349 14.8494 13.435C15.2358 13.4349 15.0638 11.777 15.0638 11.3906L15.0638 5.45375C15.0637 5.06741 14.7506 4.75424 14.3642 4.75416L8.42738 4.75416C8.0235 4.75908 6.35447 4.48628 6.36416 4.94971Z" /></g></svg>                                        </span>
                                    </a>
                                                            </div>
                        </div>
                    </div>
                            </div>
        </div>
            <?php
        }
    }
    // softro_process
    class Softro_Process_Widget extends Softro_Base_Widget {
        public function get_name() { return 'softro_process'; }
        public function get_title() { return __('Alesstec Proceso de Desarrollo', 'softro-wp'); }
        public function get_icon() { return 'eicon-time-line'; }
        protected function register_controls() {
            $this->start_controls_section('content', ['label' => __('Contenido', 'softro-wp')]);
            $this->add_control('subtitle', ['label' => 'Subtítulo', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Nuestro Proceso']);
            $this->add_control('title', ['label' => 'Título', 'type' => \Elementor\Controls_Manager::TEXTAREA, 'default' => 'Cómo Transformamos Retos en Software Real']);
            $this->add_control('lead', ['label' => 'Subtexto', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Metodología ágil paso a paso']);
            $rep = new \Elementor\Repeater();
            $rep->add_control('step', ['label' => 'Paso', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Paso-01 :']);
            $rep->add_control('title', ['label' => 'Título (HTML)', 'type' => \Elementor\Controls_Manager::TEXTAREA, 'default' => 'Descubrimiento y <br>Análisis']);
            $rep->add_control('desc', ['label' => 'Descripción', 'type' => \Elementor\Controls_Manager::TEXTAREA, 'default' => 'Entendemos tus procesos, objetivos y retos operativos.']);
            $rep->add_control('li1', ['label' => 'Punto 1', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Reunión inicial']);
            $rep->add_control('li2', ['label' => 'Punto 2', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Levantamiento de requerimientos']);
            $rep->add_control('li3', ['label' => 'Punto 3', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Análisis de mercado']);
            $this->add_control('items', ['label' => __('Elementos', 'softro-wp'), 'type' => \Elementor\Controls_Manager::REPEATER, 'fields' => $rep->get_controls(), 'title_field' => '{{{ step }}}', 'default' => [['step' => 'Paso-01 :', 'title' => 'Descubrimiento y <br>Análisis', 'desc' => 'Entendemos tus procesos, objetivos y retos operativos.', 'li1' => 'Reunión inicial', 'li2' => 'Levantamiento de requerimientos', 'li3' => 'Análisis de mercado'], ['step' => 'Paso-02 :', 'title' => 'Arquitectura y <br>UX/UI', 'desc' => 'Diseñamos prototipos claros y una arquitectura segura y escalable.', 'li1' => 'Wireframes', 'li2' => 'Diseño UI avanzado', 'li3' => 'Ciclo de feedback'], ['step' => 'Paso-03 :', 'title' => 'Desarrollo <br>Ágil', 'desc' => 'Entregas iterativas semanales con código limpio y mantenible.', 'li1' => 'Pruebas funcionales', 'li2' => 'Corrección de errores', 'li3' => 'Pruebas de aceptación'], ['step' => 'Paso-04 :', 'title' => 'Control de <br>Calidad (QA)', 'desc' => 'Pruebas funcionales, de carga y de seguridad antes de producción.', 'li1' => 'Despliegue en la nube', 'li2' => 'Monitoreo 24/7', 'li3' => 'Soporte continuo'], ['step' => 'Paso-05 :', 'title' => 'Despliegue y <br>Soporte', 'desc' => 'Puesta en marcha y acompañamiento continuo para que tu software crezca.', 'li1' => 'Análisis de datos', 'li2' => 'Optimización continua', 'li3' => 'Nuevas funcionalidades']]]);
            $this->end_controls_section();
            $this->add_style_controls('h1, h2, h3, h4', 'p');
        }
        protected function render() {
            $s = $this->get_settings_for_display();
            $items = (array) ($s['items'] ?? []);
            ?>
<div class="home2-process-section">
            <div class="container">
                <div class="process-wrapper">
                    <div class="row justify-content-center">
                        <div class="col-lg-6 mb-80">
                            <div class="section-title text-center two">
                                                                    <span><?php echo esc_html($s['subtitle']); ?></span>
                                                                                                    <h2 class="text-anim"><?php echo esc_html($s['title']); ?></h2>
                                                                                                    <p class="text-anim"><?php echo esc_html($s['lead']); ?></p>
                                                            </div>
                        </div>
                    </div>
                    <div class="process-slider-area">
                        <svg class="line" width="1320" height="6" viewBox="0 0 1320 6" xmlns="http://www.w3.org/2000/svg">
                            <path d="M5 2.38696L-2.52368e-07 0.000211477L2.52368e-07 5.77371L5 3.38696L5 2.38696ZM1315 3.38685L1320 5.7736L1320 9.60792e-05L1315 2.38685L1315 3.38685ZM4.5 2.88696L4.5 3.38696L1315.5 3.38685L1315.5 2.88685L1315.5 2.38685L4.5 2.38696L4.5 2.88696Z" />
                        </svg>
                        <div class="row justify-content-center">
                            <div class="col-lg-12">
                                                                    <div class="swiper home1-process-slider">
                                        <div class="swiper-wrapper">
                                                                                            <?php foreach ($items as $i => $item): ?><div class="swiper-slide">
                                                    <div class="process-card">
                                                        <div class="step-no-and-icon">
                                                            <span><?php echo esc_html($item['step']); ?></span>
                                                            <div class="icon">
                                                                <i class="bi bi-check-lg"></i>
                                                            </div>
                                                        </div>
                                                        <div class="process-content">
                                                                                                                            <h3><?php echo wp_kses_post($item['title']); ?></h3>
                                                                                                                                                                                        <p><?php echo esc_html($item['desc']); ?></p>
                                                                                                                                                                                        <ul>
                                                                                                                                            <li>
                                                                                    <svg width="16" height="16" viewBox="0 0 16 16" xmlns="http://www.w3.org/2000/svg">
            <circle cx="8" cy="8" r="8" />
            <path d="M6.8 10.8 4.7 8.7 5.5 7.9l1.3 1.3 3.7-3.7.8.8-4.5 4.5Z" />
        </svg>
                                                                                <?php echo esc_html($item['li1']); ?>                                                                        </li>
                                                                                                                                            <li>
                                                                                    <svg width="16" height="16" viewBox="0 0 16 16" xmlns="http://www.w3.org/2000/svg">
            <circle cx="8" cy="8" r="8" />
            <path d="M6.8 10.8 4.7 8.7 5.5 7.9l1.3 1.3 3.7-3.7.8.8-4.5 4.5Z" />
        </svg>
                                                                                <?php echo esc_html($item['li2']); ?>                                                                        </li>
                                                                                                                                            <li>
                                                                                    <svg width="16" height="16" viewBox="0 0 16 16" xmlns="http://www.w3.org/2000/svg">
            <circle cx="8" cy="8" r="8" />
            <path d="M6.8 10.8 4.7 8.7 5.5 7.9l1.3 1.3 3.7-3.7.8.8-4.5 4.5Z" />
        </svg>
                                                                                <?php echo esc_html($item['li3']); ?>                                                                        </li>
                                                                                                                                    </ul>
                                                                                                                    </div>
                                                    </div>
                                                </div><?php endforeach; ?>
                                                                                    </div>
                                    </div>
                                                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
            <?php
        }
    }
    // 6. CLIENTS MARQUEE
    class Softro_Clients_Widget extends Softro_Base_Widget {
        public function get_name() { return 'softro_clients'; }
        public function get_title() { return __('Alesstec Clientes Marquee', 'softro-wp'); }
        public function get_icon() { return 'eicon-carousel'; }

        protected function register_controls() {
            $this->start_controls_section('content', ['label' => __('Clientes', 'softro-wp')]);
            $this->add_control('title', ['label' => __('Título', 'softro-wp'), 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Empresas en Perú que Confían en Alesstec']);
            $rep = new \Elementor\Repeater();
            $rep->add_control('logo', ['label' => __('Logo', 'softro-wp'), 'type' => \Elementor\Controls_Manager::MEDIA, 'default' => ['url' => '/wp-content/themes/softro-wp/assets/alesstec/client-gategourmet.png']]);
            $rep->add_control('alt', ['label' => __('Nombre', 'softro-wp'), 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Cliente Alesstec']);
            $rep->add_control('url', ['label' => __('Enlace', 'softro-wp'), 'type' => \Elementor\Controls_Manager::URL, 'default' => ['url' => '#']]);
            $this->add_control('logos', [
                'label'       => __('Logos de Clientes', 'softro-wp'),
                'type'        => \Elementor\Controls_Manager::REPEATER,
                'fields'      => $rep->get_controls(),
                'title_field' => '{{{ alt }}}',
                'default'     => [
                    ['logo' => ['url' => '/wp-content/themes/softro-wp/assets/alesstec/client-gategourmet.png'], 'alt' => 'GateGourmet'],
                    ['logo' => ['url' => '/wp-content/themes/softro-wp/assets/alesstec/client-costadelsol.png'], 'alt' => 'Hotel Costa del Sol'],
                    ['logo' => ['url' => '/wp-content/themes/softro-wp/assets/alesstec/client-myg.png'], 'alt' => 'M&G Concesiones'],
                    ['logo' => ['url' => '/wp-content/themes/softro-wp/assets/alesstec/client-papajohns.webp'], 'alt' => "Papa John's"],
                    ['logo' => ['url' => '/wp-content/themes/softro-wp/assets/alesstec/client-prestamype.webp'], 'alt' => 'Prestamype'],
                    ['logo' => ['url' => '/wp-content/themes/softro-wp/assets/alesstec/client-bigbox.webp'], 'alt' => 'Bigbox'],
                ],
            ]);
            $this->end_controls_section();
            $this->add_style_controls('h3', 'span');
        }

        protected function render() {
            $s = $this->get_settings_for_display();
            $logos = (array)$s['logos'];
            $default_logos = $this->get_controls('logos')['default'] ?? [];
            ?>
            <div class="partner-section">
                <div class="container">
                    <div class="partner-title text-center wow animate fadeInDown" data-wow-delay="200ms" data-wow-duration="1500ms">
                        <h2><?php echo esc_html($s['title']); ?></h2>
                    </div>
                    <div class="partner-wrap">
                        <div class="marquee">
                            <?php for ($g = 0; $g < 2; $g++): ?>
                            <div class="marquee__group" <?php echo $g === 1 ? 'aria-hidden="true"' : ''; ?>>
                                <?php foreach ($logos as $i => $l):
                                    $u = !empty($l['url']['url']) ? $l['url']['url'] : '#';
                                    $fb = $default_logos[$i]['logo']['url'] ?? ($default_logos[0]['logo']['url'] ?? '');
                                    $img = $this->resolve_media($l['logo']['url'] ?? '', $fb);
                                ?>
                                <a href="<?php echo esc_url($u); ?>"><img <?php echo $this->img_attrs($img); ?> src="<?php echo esc_url($img); ?>" alt="<?php echo esc_attr($l['alt']); ?>" style="max-height:48px;width:auto;object-fit:contain;"></a>
                                <?php endforeach; ?>
                            </div>
                            <?php endfor; ?>
                        </div>
                    </div>
                </div>
            </div>
            <?php
        }
    }

    // softro_testimonial
    class Softro_Testimonial_Widget extends Softro_Base_Widget {
        public function get_name() { return 'softro_testimonial'; }
        public function get_title() { return __('Alesstec Testimonios', 'softro-wp'); }
        public function get_icon() { return 'eicon-testimonial-carousel'; }

        protected function render_stars($rating) {
            $rating = max(0, min(5, (float) $rating));
            for ($star = 1; $star <= 5; $star++) {
                if ($rating >= $star) {
                    echo '<li><i class="bi bi-star-fill"></i></li>';
                } elseif ($rating >= $star - 0.5) {
                    echo '<li><i class="bi bi-star-half"></i></li>';
                } else {
                    echo '<li><i class="bi bi-star"></i></li>';
                }
            }
        }

        protected function register_controls() {
            $this->start_controls_section('content', ['label' => __('Contenido', 'softro-wp')]);
            $this->add_control('subtitle', ['label' => 'Subtítulo', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Testimonios']);
            $this->add_control('title', ['label' => 'Título', 'type' => \Elementor\Controls_Manager::TEXTAREA, 'default' => 'Lo que Dicen Nuestros Clientes']);
            $rep = new \Elementor\Repeater();
            $rep->add_control('img', ['label' => 'Foto', 'type' => \Elementor\Controls_Manager::MEDIA, 'default' => ['url' => '/wp-content/themes/softro-wp/assets/uploads/uploads/2026/03/testimonial-img.webp']]);
            $rep->add_control('logo_light', ['label' => 'Logo (modo claro)', 'type' => \Elementor\Controls_Manager::MEDIA, 'default' => ['url' => '/wp-content/themes/softro-wp/assets/alesstec/client-myg.png']]);
            $rep->add_control('logo_dark', ['label' => 'Logo (modo oscuro)', 'type' => \Elementor\Controls_Manager::MEDIA, 'default' => ['url' => '/wp-content/themes/softro-wp/assets/alesstec/client-myg.png']]);
            $rep->add_control('rating', ['label' => 'Calificación (0 a 5)', 'type' => \Elementor\Controls_Manager::NUMBER, 'min' => 0, 'max' => 5, 'step' => 0.5, 'default' => 4.5]);
            $rep->add_control('quote', ['label' => 'Testimonio', 'type' => \Elementor\Controls_Manager::TEXTAREA, 'default' => 'Alesstec desarrolló un sistema a medida que automatiza ventas e inventario, con reportes en tiempo real y alertas de stock mínimo.']);
            $rep->add_control('name', ['label' => 'Nombre', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'M&G Concesiones']);
            $rep->add_control('role', ['label' => 'Cargo', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Software de Ventas e Inventario']);
            $this->add_control('items', ['label' => __('Elementos', 'softro-wp'), 'type' => \Elementor\Controls_Manager::REPEATER, 'fields' => $rep->get_controls(), 'title_field' => '{{{ name }}}', 'default' => [['img' => ['url' => '/wp-content/themes/softro-wp/assets/uploads/uploads/2026/03/testimonial-img.webp'], 'logo_light' => ['url' => '/wp-content/themes/softro-wp/assets/alesstec/client-myg.png'], 'logo_dark' => ['url' => '/wp-content/themes/softro-wp/assets/alesstec/client-myg.png'], 'rating' => 4.5, 'quote' => 'Alesstec desarrolló un sistema a medida que automatiza ventas e inventario, con reportes en tiempo real y alertas de stock mínimo.', 'name' => 'M&G Concesiones', 'role' => 'Software de Ventas e Inventario'], ['img' => ['url' => '/wp-content/themes/softro-wp/assets/uploads/uploads/2026/03/testimonial-img2.webp'], 'logo_light' => ['url' => '/wp-content/themes/softro-wp/assets/alesstec/client-gategourmet.png'], 'logo_dark' => ['url' => '/wp-content/themes/softro-wp/assets/alesstec/client-gategourmet.png'], 'rating' => 4.5, 'quote' => 'Su intervención fue eficiente y personalizada, y aseguró la continuidad operativa de nuestros sistemas críticos.', 'name' => 'GateGourmet', 'role' => 'Continuidad Operativa TI'], ['img' => ['url' => '/wp-content/themes/softro-wp/assets/uploads/uploads/2026/03/testimonial-img3.webp'], 'logo_light' => ['url' => '/wp-content/themes/softro-wp/assets/alesstec/client-costadelsol.png'], 'logo_dark' => ['url' => '/wp-content/themes/softro-wp/assets/alesstec/client-costadelsol.png'], 'rating' => 4.5, 'quote' => 'Nos entregaron equipos y software listos para uso inmediato, con redes estables para todas nuestras actividades.', 'name' => 'Hotel Costa del Sol', 'role' => 'Implementación Tecnológica']]]);
            $this->end_controls_section();

            $this->start_controls_section('reviews_section', ['label' => __('Plataformas de Reseñas', 'softro-wp')]);
            $this->add_control('show_reviews', [
                'label'        => __('Mostrar reseñas en cabecera', 'softro-wp'),
                'type'         => \Elementor\Controls_Manager::SWITCHER,
                'label_on'     => __('Sí', 'softro-wp'),
                'label_off'    => __('No', 'softro-wp'),
                'return_value' => 'yes',
                'default'      => 'yes',
            ]);
            $rev = new \Elementor\Repeater();
              $rev->add_control('logo_light', ['label' => 'Logo (modo claro)', 'type' => \Elementor\Controls_Manager::MEDIA, 'default' => ['url' => '/wp-content/themes/softro-wp/assets/uploads/themes/softro/assets/image/start-up/vector/clutchco-logo.svg']]);
            $rev->add_control('logo_dark', ['label' => 'Logo (modo oscuro, opcional)', 'type' => \Elementor\Controls_Manager::MEDIA, 'default' => ['url' => '']]);
            $rev->add_control('rating', ['label' => 'Calificación (0 a 5)', 'type' => \Elementor\Controls_Manager::NUMBER, 'min' => 0, 'max' => 5, 'step' => 0.5, 'default' => 5]);
            $rev->add_control('reviews_text', ['label' => 'Texto de cantidad', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => '(20 Reviews)']);
            $rev->add_control('style_variant', [
                'label'   => 'Estilo de calificación',
                'type'    => \Elementor\Controls_Manager::SELECT,
                'options' => [
                    ''        => 'Estándar',
                    'style-2' => 'Estilo 2',
                ],
                'default' => '',
            ]);
            $this->add_control('reviews', [
                'label'       => __('Plataformas', 'softro-wp'),
                'type'        => \Elementor\Controls_Manager::REPEATER,
                'fields'      => $rev->get_controls(),
                'title_field' => '{{{ label }}} {{{ reviews_text }}}',
                'condition'   => ['show_reviews' => 'yes'],
                
            ]);
            $this->end_controls_section();

            $this->add_style_controls('h1, h2, h3, h4', 'p');
        }
        protected function render() {
            $s = $this->get_settings_for_display();
            $items = (array) ($s['items'] ?? []);
            $show_reviews = ($s['show_reviews'] ?? 'yes') === 'yes';
            $reviews = (array) ($s['reviews'] ?? []);
            ?>
<div class="home2-testimonial-section">
            <div class="container">
                <div class="row">
                    <div class="col-lg-12 mb-60">
                        <div class="section-title three">
                            <div class="left-content">
                                <span><?php echo esc_html($s['subtitle'] ?? ''); ?></span>
                                <h2 class="text-anim"><?php echo esc_html($s['title'] ?? ''); ?></h2>
                            </div>
                            <?php if ($show_reviews && !empty($reviews)): ?>
                            <div class="right-content">
                                <ul class="review-area">
                                    <?php foreach ($reviews as $rev):
                                        $rev_url = $rev['url']['url'] ?? '#';
                                        $rev_target = !empty($rev['url']['is_external']) ? ' target="_blank"' : '';
                                        $rev_rel = !empty($rev['url']['nofollow']) ? ' rel="nofollow"' : '';
                                        $rev_light = $rev['logo_light']['url'] ?? '';
                                        $rev_dark = $rev['logo_dark']['url'] ?? '';
                                        $rev_style = !empty($rev['style_variant']) ? ' ' . esc_attr($rev['style_variant']) : '';
                                        $rev_rating = isset($rev['rating']) && $rev['rating'] !== '' ? (float) $rev['rating'] : 5;
                                    ?>
                                    <li>
                                        <a href="<?php echo esc_url($rev_url); ?>" class="rating-area"<?php echo $rev_target . $rev_rel; ?>>
                                            <div class="review">
                                                <?php if (!empty($rev['label'])): ?>
                                                    <span><?php echo esc_html($rev['label']); ?></span>
                                                <?php endif; ?>
                                                <?php if ($rev_light && $rev_dark): ?>
                                                    <img decoding="async" class="light-logo" src="<?php echo esc_url($rev_light); ?>" alt="<?php echo esc_attr($rev['label'] ?? 'Review'); ?>">
                                                    <img decoding="async" class="dark-logo" src="<?php echo esc_url($rev_dark); ?>" alt="<?php echo esc_attr($rev['label'] ?? 'Review'); ?>">
                                                <?php elseif ($rev_light): ?>
                                                    <img decoding="async" src="<?php echo esc_url($rev_light); ?>" alt="<?php echo esc_attr($rev['label'] ?? 'Review'); ?>">
                                                <?php endif; ?>
                                            </div>
                                            <div class="rating<?php echo $rev_style; ?>">
                                                <ul class="star">
                                                    <?php $this->render_stars($rev_rating); ?>
                                                </ul>
                                                <?php if (!empty($rev['reviews_text'])): ?>
                                                    <span><?php echo esc_html($rev['reviews_text']); ?></span>
                                                <?php endif; ?>
                                            </div>
                                        </a>
                                    </li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                                    <div class="testimonial-slider-area">
                        <div class="swiper home2-testimonial-slider">
                            <div class="swiper-wrapper">
                                <?php $default_items = $this->get_controls('items')['default'] ?? [];
                                foreach ($items as $i => $item):
                                    $item_rating = isset($item['rating']) && $item['rating'] !== '' ? (float) $item['rating'] : 4.5;
                                    $item_name = $item['name'] ?? '';
                                    $def_item = $default_items[$i] ?? ($default_items[0] ?? []);
                                    $t_img = $this->resolve_media($item['img']['url'] ?? '', $def_item['img']['url'] ?? '');
                                    $t_logo_light = $this->resolve_media($item['logo_light']['url'] ?? '', $def_item['logo_light']['url'] ?? '');
                                    $t_logo_dark = $this->resolve_media($item['logo_dark']['url'] ?? '', $def_item['logo_dark']['url'] ?? '');
                                ?><div class="swiper-slide">
                                        <div class="testimonial-card2">
                                            <div class="row gy-4">
                                                <div class="col-lg-4 col-md-7">
                                                    <div class="testimonial-img-wrap">
                                                        <div class="testimonial-img">
                                                            <img <?php echo $this->img_attrs($t_img); ?> src="<?php echo esc_url($t_img); ?>" alt="<?php echo esc_attr($item_name ?: 'image'); ?>">
                                                            <div class="shape-area">
                                                                <span class="single-shape"></span><span class="single-shape"></span><span class="single-shape"></span><span class="single-shape"></span><span class="single-shape"></span>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-lg-8">
                                                    <div class="testimonial-content-wrap">
                                                        <div class="company-logo">
                                                            <img <?php echo $this->img_attrs($t_logo_light); ?> class="light" src="<?php echo esc_url($t_logo_light); ?>" alt="<?php echo esc_attr($item_name ?: 'image'); ?>">
                                                            <img <?php echo $this->img_attrs($t_logo_dark); ?> src="<?php echo esc_url($t_logo_dark); ?>" alt="<?php echo esc_attr($item_name ?: 'image'); ?>" class="dark">
                                                        </div>
                                                        <div class="testimonial-content">
                                                            <ul class="rating-area">
                                                                <?php $this->render_stars($item_rating); ?>
                                                            </ul>
                                                            <p><?php echo esc_html($item['quote'] ?? ''); ?></p>
                                                        </div>
                                                        <div class="author-area">
                                                            <h3><?php echo esc_html($item_name); ?></h3>
                                                            <span><?php echo esc_html($item['role'] ?? ''); ?></span>
                                                        </div>
                                                                <svg class="quote" width="90" height="66" viewBox="0 0 90 66" xmlns="http://www.w3.org/2000/svg">
            <path d="M2.14042 65.4859L2.13985 65.486C0.465777 65.6958 -0.145829 63.4059 1.3666 62.74L1.36702 62.7398C10.6535 58.6405 15.5326 53.3624 16.1668 47.9767L16.1669 47.9766C16.6365 43.9852 14.4641 40.3342 11.5096 39.6286L11.5095 39.6286C8.26933 38.8558 5.52035 36.4554 3.57183 33.1359C1.62485 29.819 0.502964 25.6234 0.502964 21.3522C0.502964 15.8231 2.71671 10.5197 6.65849 6.60885C10.6004 2.69787 15.9476 0.5 21.524 0.5C27.6271 0.5 32.8687 2.99571 36.5916 7.3391C40.3187 11.6874 42.5449 17.9146 42.545 25.3967C42.4673 47.107 26.0325 62.5195 2.14042 65.4859ZM49.0954 65.4859L49.0948 65.486C47.4208 65.6958 46.8091 63.4059 48.3216 62.74L48.322 62.7398C57.6084 58.6405 62.4875 53.3624 63.1218 47.9767L63.1218 47.9766C63.5915 43.9852 61.4191 40.3342 58.4646 39.6286L58.4644 39.6286C55.2243 38.8558 52.4753 36.4554 50.5268 33.1359C48.5798 29.819 47.4579 25.6234 47.4579 21.3522C47.4579 15.8231 49.6717 10.5197 53.6135 6.60885C57.5554 2.69787 62.9026 0.5 68.479 0.5C74.5821 0.5 79.8236 2.99571 83.5466 7.3391C87.2735 11.6872 89.4996 17.914 89.5 25.3957C89.4229 47.1065 72.9879 62.5194 49.0954 65.4859Z" />
        </svg>
                                                                    <svg class="joint1" width="24" height="30" viewBox="0 0 24 30" xmlns="http://www.w3.org/2000/svg">
            <path d="M24 0C14.4 10.6667 4 4.44444 0 0V30C9.2 19.3333 19.8333 25.5556 24 30V0Z" />
        </svg>
                                                                        <svg class="joint2" width="24" height="30" viewBox="0 0 24 30" xmlns="http://www.w3.org/2000/svg">
            <path d="M24 0C14.4 10.6667 4 4.44444 0 0V30C9.2 19.3333 19.8333 25.5556 24 30V0Z" />
        </svg>
                                                            </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div><?php endforeach; ?>
                                                            </div>
                        </div>

                        <div class="slider-btn-area">
                            <div class="franctional-pagi"></div>
                            <div class="slider-btn-grp two">
                                <div class="slider-btn testimonial-slider-prev">
                                            <svg width="9" height="10" viewBox="0 0 9 10" xmlns="http://www.w3.org/2000/svg">
            <path d="M7.85712 9.28577C7.14283 7.50005 3.5714 5.71434 1.42855 5.00005C3.5714 4.28577 6.78569 3.21434 7.85712 0.714339" stroke-width="1.5" stroke-linecap="round" />
        </svg>
                                    </div>
                                <div class="slider-btn testimonial-slider-next">
                                                <svg width="9" height="10" viewBox="0 0 9 10" xmlns="http://www.w3.org/2000/svg">
                <path d="M1.14288 9.28577C1.85717 7.50005 5.4286 5.71434 7.57145 5.00005C5.4286 4.28577 2.21431 3.21434 1.14288 0.714339" stroke-width="1.5" stroke-linecap="round" />
            </svg>
                                        </div>
                            </div>
                        </div>
                    </div>
                            </div>
        </div>
            <?php
        }
    }
    // softro_case_study
    class Softro_Case_Study_Widget extends Softro_Base_Widget {
        public function get_name() { return 'softro_case_study'; }
        public function get_title() { return __('Alesstec Casos de Éxito', 'softro-wp'); }
        public function get_icon() { return 'eicon-posts-grid'; }
        protected function register_controls() {
            $this->start_controls_section('content', ['label' => __('Contenido', 'softro-wp')]);
            $this->add_control('subtitle', ['label' => 'Subtítulo', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Por Qué Elegirnos']);
            $this->add_control('title', ['label' => 'Título', 'type' => \Elementor\Controls_Manager::TEXTAREA, 'default' => 'Beneficios de Trabajar con Nosotros']);
            $this->add_control('lead', ['label' => 'Texto derecho', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Ventajas reales en cada proyecto de software']);
            $this->add_control('btn_url', ['label' => 'Enlace botón', 'type' => \Elementor\Controls_Manager::URL, 'default' => ['url' => 'https://wa.me/51986713925?text=Hola,%20quisiera%20cotizar%20un%20proyecto%20de%20software.']]);
            $this->add_control('btn_text', ['label' => 'Texto botón', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Cotizar Proyecto']);
            $rep = new \Elementor\Repeater();
            $rep->add_control('url', ['label' => 'Enlace', 'type' => \Elementor\Controls_Manager::URL, 'default' => ['url' => 'https://wa.me/51986713925']]);
            $rep->add_control('title', ['label' => 'Título', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Entrega Ágil y Predecible']);
            $rep->add_control('img', ['label' => 'Imagen', 'type' => \Elementor\Controls_Manager::MEDIA, 'default' => ['url' => '/wp-content/themes/softro-wp/assets/uploads/uploads/2026/03/case-st-12-650x510.webp']]);
            $rep->add_control('badge', ['label' => 'Etiqueta', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Metodología']);
            $rep->add_control('desc', ['label' => 'Descripción', 'type' => \Elementor\Controls_Manager::TEXTAREA, 'default' => 'Avances semanales validados contigo desde el primer sprint, con fechas claras y cero sorpresas en el presupuesto.']);
            $rep->add_control('m1_num', ['label' => 'Métrica 1 número', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => '2']);
            $rep->add_control('m1_suf', ['label' => 'Métrica 1 sufijo', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'x']);
            $rep->add_control('m1_lbl', ['label' => 'Métrica 1 etiqueta', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Más Velocidad']);
            $rep->add_control('m2_num', ['label' => 'Métrica 2 número', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => '100']);
            $rep->add_control('m2_suf', ['label' => 'Métrica 2 sufijo', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => '%']);
            $rep->add_control('m2_lbl', ['label' => 'Métrica 2 etiqueta', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Transparencia']);
            $rep->add_control('btn_text', ['label' => 'Texto botón', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Solicitar Info']);
            $this->add_control('items', ['label' => __('Elementos', 'softro-wp'), 'type' => \Elementor\Controls_Manager::REPEATER, 'fields' => $rep->get_controls(), 'title_field' => '{{{ title }}}', 'default' => [['url' => ['url' => 'https://wa.me/51986713925'], 'title' => 'Entrega Ágil y Predecible', 'img' => ['url' => '/wp-content/themes/softro-wp/assets/uploads/uploads/2026/03/case-st-12-650x510.webp'], 'badge' => 'Metodología', 'desc' => 'Avances semanales validados contigo desde el primer sprint, con fechas claras y cero sorpresas en el presupuesto.', 'm1_num' => '2', 'm1_suf' => 'x', 'm1_lbl' => 'Más Velocidad', 'm2_num' => '100', 'm2_suf' => '%', 'm2_lbl' => 'Transparencia', 'btn_text' => 'Solicitar Info'], ['url' => ['url' => 'https://wa.me/51986713925'], 'title' => 'Arquitectura Escalable y Segura', 'img' => ['url' => '/wp-content/themes/softro-wp/assets/uploads/uploads/2026/03/case-st-11-650x510.webp'], 'badge' => 'Calidad', 'desc' => 'Código limpio, pruebas automatizadas e infraestructura cloud preparada para crecer sin caídas ni cuellos de botella.', 'm1_num' => '99', 'm1_suf' => '%', 'm1_lbl' => 'Disponibilidad', 'm2_num' => '40', 'm2_suf' => '%', 'm2_lbl' => 'Menos Costos', 'btn_text' => 'Solicitar Info'], ['url' => ['url' => 'https://wa.me/51986713925'], 'title' => 'Soporte Directo y Evolución Continua', 'img' => ['url' => '/wp-content/themes/softro-wp/assets/uploads/uploads/2026/03/case-st-10-650x510.webp'], 'badge' => 'Acompañamiento', 'desc' => 'Equipo técnico en Perú disponible para resolver incidencias, capacitar a tu personal y escalar nuevas funciones.', 'm1_num' => '24', 'm1_suf' => '/7', 'm1_lbl' => 'Monitoreo', 'm2_num' => '2', 'm2_suf' => 'h', 'm2_lbl' => 'Tiempo de Respuesta', 'btn_text' => 'Solicitar Info']]]);
            $this->end_controls_section();
            $this->add_style_controls('h1, h2, h3, h4', 'p');
        }
        protected function render() {
            $s = $this->get_settings_for_display();
            $items = (array) ($s['items'] ?? []);
            $variants = ['', 'two', 'three', 'four'];
            ?>
<div class="roadmap-section">
    <div class="container">
        <div class="row">
            <div class="col-lg-12 mb-60">
                <div class="section-title three">
                    <div class="left-content">
                        <span><?php echo esc_html($s['subtitle'] ?? ''); ?></span>
                        <h2 class="text-anim"><?php echo esc_html($s['title'] ?? ''); ?></h2>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <?php foreach ($items as $i => $item):
                $variant = $variants[$i % 4];
                $card_url = $item['url']['url'] ?? '';
            ?><div class="col-xl-3 col-lg-6 col-md-6 fade_anim" data-delay=".<?php echo ($i % 4) + 1; ?>">
                <div class="roadmap-card<?php echo $variant ? ' ' . esc_attr($variant) : ''; ?>">
                    <h3>
                        <?php if (!empty($card_url) && $card_url !== '#'): ?>
                            <a href="<?php echo esc_url($card_url); ?>"><?php echo esc_html($item['title'] ?? ''); ?></a>
                        <?php else: ?>
                            <?php echo esc_html($item['title'] ?? ''); ?>
                        <?php endif; ?>
                    </h3>
                    <p><?php echo esc_html($item['desc'] ?? ''); ?></p>
                </div>
            </div><?php endforeach; ?>
        </div>
    </div>
</div>
            <?php
        }
    }
    // softro_industries
    class Softro_Industries_Widget extends Softro_Base_Widget {
        public function get_name() { return 'softro_industries'; }
        public function get_title() { return __('Alesstec Sectores', 'softro-wp'); }
        public function get_icon() { return 'eicon-globe'; }
        protected function register_controls() {
            $this->start_controls_section('content', ['label' => __('Contenido', 'softro-wp')]);
            $this->add_control('subtitle', ['label' => 'Subtítulo', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Sectores que Impulsamos']);
            $this->add_control('title', ['label' => 'Título', 'type' => \Elementor\Controls_Manager::TEXTAREA, 'default' => 'Industrias que Transformamos con Software']);
            $rep = new \Elementor\Repeater();
            $rep->add_control('img', ['label' => 'Imagen izquierda', 'type' => \Elementor\Controls_Manager::MEDIA, 'default' => ['url' => '/wp-content/themes/softro-wp/assets/uploads/uploads/2026/03/our-work-img.webp']]);
            $rep->add_control('pct', ['label' => 'Porcentaje', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => '98']);
            $rep->add_control('metric', ['label' => 'Métrica', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Efectividad']);
            $rep->add_control('right_icon', ['label' => 'Icono SVG derecha', 'type' => \Elementor\Controls_Manager::ICONS, 'default' => ['value' => '', 'library' => '']]);
            $rep->add_control('title', ['label' => 'Sector', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Retail y Concesionarios']);
            $rep->add_control('url', ['label' => 'Enlace', 'type' => \Elementor\Controls_Manager::URL, 'default' => ['url' => 'https://alesstec.com/#services']]);
            $rep->add_control('desc', ['label' => 'Descripción', 'type' => \Elementor\Controls_Manager::TEXTAREA, 'default' => 'Control de ventas, inventarios, puntos de venta y reportes en tiempo real para concesionarios y comercios.']);
            $this->add_control('items', ['label' => __('Elementos', 'softro-wp'), 'type' => \Elementor\Controls_Manager::REPEATER, 'fields' => $rep->get_controls(), 'title_field' => '{{{ title }}}', 'default' => [['img' => ['url' => '/wp-content/themes/softro-wp/assets/uploads/uploads/2026/03/our-work-img.webp'], 'pct' => '98', 'metric' => 'Efectividad', 'img2' => ['url' => '/wp-content/themes/softro-wp/assets/uploads/uploads/2026/03/our-work-right-img1.webp'], 'title' => 'Retail y Concesionarios', 'url' => ['url' => 'https://alesstec.com/#services'], 'desc' => 'Control de ventas, inventarios, puntos de venta y reportes en tiempo real para concesionarios y comercios.'], ['img' => ['url' => '/wp-content/themes/softro-wp/assets/uploads/uploads/2026/03/our-work-img2.webp'], 'pct' => '96', 'metric' => 'Efectividad', 'img2' => ['url' => '/wp-content/themes/softro-wp/assets/uploads/uploads/2026/03/our-work-right-img2.webp'], 'title' => 'Finanzas y Fintech', 'url' => ['url' => 'https://alesstec.com/#services'], 'desc' => 'Plataformas seguras, análisis de indicadores financieros y flujos automatizados.'], ['img' => ['url' => '/wp-content/themes/softro-wp/assets/uploads/uploads/2026/03/our-work-img3.webp'], 'pct' => '95', 'metric' => 'Efectividad', 'img2' => ['url' => '/wp-content/themes/softro-wp/assets/uploads/uploads/2026/03/our-work-right-img3.webp'], 'title' => 'Logística y Transporte', 'url' => ['url' => 'https://alesstec.com/#services'], 'desc' => 'Trazabilidad operativa, control de flotas y gestión documental.'], ['img' => ['url' => '/wp-content/themes/softro-wp/assets/uploads/uploads/2026/03/our-work-img4.webp'], 'pct' => '97', 'metric' => 'Efectividad', 'img2' => ['url' => '/wp-content/themes/softro-wp/assets/uploads/uploads/2026/03/our-work-right-img4.webp'], 'title' => 'E-commerce y Ventas', 'url' => ['url' => 'https://alesstec.com/#services'], 'desc' => 'Tiendas online rápidas integradas con stock y pasarelas de pago locales.'], ['img' => ['url' => '/wp-content/themes/softro-wp/assets/uploads/uploads/2026/03/our-work-img5.webp'], 'pct' => '95', 'metric' => 'Efectividad', 'img2' => ['url' => '/wp-content/themes/softro-wp/assets/uploads/uploads/2026/03/our-work-right-img5.webp'], 'title' => 'Educación y EdTech', 'url' => ['url' => 'https://alesstec.com/#services'], 'desc' => 'Aulas virtuales, portales académicos e infraestructura estable.'], ['img' => ['url' => '/wp-content/themes/softro-wp/assets/uploads/uploads/2026/03/our-work-img6.webp'], 'pct' => '99', 'metric' => 'Efectividad', 'img2' => ['url' => '/wp-content/themes/softro-wp/assets/uploads/uploads/2026/03/our-work-right-img6.webp'], 'title' => 'Hotelería y Catering', 'url' => ['url' => 'https://alesstec.com/#services'], 'desc' => 'Sistemas críticos de alta disponibilidad para operaciones 24/7.']]]);
            $this->end_controls_section();
            $this->add_style_controls('h1, h2, h3, h4', 'p');
        }
        protected function render() {
            $s = $this->get_settings_for_display();
            $items = (array) ($s['items'] ?? []);
            ?>
<div class="home2-our-work-section">
            <div class="container one">
                                    <div class="row">
                        <div class="col-lg-12 mb-60">
                            <div class="section-title three">
                                <div class="left-content">
                                                                            <span><?php echo esc_html($s['subtitle']); ?></span>
                                                                                                                <h2 class="text-anim"><?php echo esc_html($s['title']); ?></h2>
                                                                    </div>
                                                            </div>
                        </div>
                    </div>
                
                <div class="row">
                    <div class="our-work-wrapper">
                        <div class="row justify-content-between align-items-center">
                            <div class="col-lg-4 col-md-5 d-md-block d-none">
                                <div class="our-work-img">
                                    <ul>
                                                                                                                                <?php foreach ($items as $i => $item): ?><li class="<?php echo $i === 0 ? 'active' : ''; ?>">
                                                <div class="single-img">
                                                    <img decoding="async" src="<?php echo esc_url($item['img']['url'] ?? ''); ?>" alt="<?php echo esc_attr($item['title']); ?>">
                                                </div>
                                                <div class="counter-wrap">
                                                    <div class="counter-content">
                                                        <div class="number">
                                                            <h3><?php echo esc_html($item['pct']); ?></h3>
                                                            <span>%</span>
                                                        </div>
                                                        <span><?php echo esc_html($item['metric']); ?></span>
                                                    </div>
                                                    <svg class="arrow" width="15" height="15" viewBox="0 0 15 15" xmlns="http://www.w3.org/2000/svg">
                                                        <path d="M1 14L13 2M13 2C10.3333 2.5 4.5 3.5 1 2M13 2C12.5 4.5 11.5 10 13 14" stroke-width="2" stroke-linecap="round" />
                                                    </svg>
                                                </div>
                                            </li><?php endforeach; ?>
                                                                            </ul>
                                </div>
                            </div>

                            <div class="col-lg-7 col-md-6">
                                <div class="row justify-content-between align-items-center">
                                    <div class="col-xxl-8 col-lg-7">
                                        <div class="our-work-list">
                                            <ul>
                                                                                                                                                        <?php foreach ($items as $i => $item): ?><li class="<?php echo $i === 0 ? 'active ' : ''; ?>fade_anim" data-delay=".2" data-fade-from="top">
                                                        <h2>
                                                            <a href="<?php echo esc_url($item['url']['url'] ?? '#'); ?>" >
                                                                <?php echo esc_html($item['title']); ?>                                                            </a>
                                                        </h2>
                                                                                                                    <div class="our-work-content">
                                                                <p><?php echo esc_html($item['desc']); ?></p>
                                                            </div>
                                                                                                            </li><?php endforeach; ?>
                                                                                            </ul>
                                        </div>
                                    </div>

                                    <div class="col-lg-4 d-lg-block d-none">
                                        <div class="our-work-img two">
                                            <ul>
                                                <?php
                                                $default_svgs = [
                                                    '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 9l1-5h16l1 5"/><path d="M3 9a3 3 0 0 0 6 0 3 3 0 0 0 6 0 3 3 0 0 0 6 0"/><path d="M5 12v8h14v-8"/><path d="M9 20v-5h6v5"/></svg>',
                                                    '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 3v18h18"/><path d="M7 14l4-4 3 3 5-6"/><circle cx="19" cy="7" r="1.5"/></svg>',
                                                    '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="1" y="5" width="14" height="10" rx="1.5"/><path d="M15 9h4l3 3v3h-7V9z"/><circle cx="5.5" cy="17.5" r="2"/><circle cx="18.5" cy="17.5" r="2"/></svg>',
                                                    '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 7h12l-1 13H7L6 7z"/><path d="M9 7a3 3 0 0 1 6 0"/><path d="M10 12h4"/></svg>',
                                                    '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 10l10-5 10 5-10 5-10-5z"/><path d="M6 12v5c0 1.7 2.7 3 6 3s6-1.3 6-3v-5"/></svg>',
                                                    '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 21V7a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v14"/><path d="M2 21h20"/><path d="M9 9h2m2 0h2M9 13h2m2 0h2M10 21v-4h4v4"/></svg>',
                                                ];
                                                foreach ($items as $i => $item): ?>
                                                <li class="<?php echo $i === 0 ? 'active' : ''; ?>">
                                                    <div class="single-img alesstec-industry-icon-box">
                                                        <?php
                                                        if (!empty($item['right_icon']['value'])) {
                                                            \Elementor\Icons_Manager::render_icon($item['right_icon'], ['aria-hidden' => 'true']);
                                                        } else {
                                                            echo $default_svgs[$i % count($default_svgs)];
                                                        }
                                                        ?>
                                                    </div>
                                                </li>
                                                <?php endforeach; ?>
                                            </ul></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
            <?php
        }
    }
    // softro_blog
    class Softro_Blog_Widget extends Softro_Base_Widget {
        public function get_name() { return 'softro_blog'; }
        public function get_title() { return __('Alesstec Publicaciones', 'softro-wp'); }
        public function get_icon() { return 'eicon-post-list'; }
        protected function register_controls() {
            $this->start_controls_section('content', ['label' => __('Contenido', 'softro-wp')]);
            $this->add_control('subtitle', ['label' => 'Subtítulo', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Publicaciones']);
            $this->add_control('title', ['label' => 'Título', 'type' => \Elementor\Controls_Manager::TEXTAREA, 'default' => 'Guías y Artículos de Tecnología en Perú']);
            $this->add_control('lead', ['label' => 'Texto derecho', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Ideas, guías prácticas y casos reales']);
            $this->add_control('btn_url', ['label' => 'Enlace botón', 'type' => \Elementor\Controls_Manager::URL, 'default' => ['url' => 'https://alesstec.com/']]);
            $this->add_control('btn_text', ['label' => 'Texto botón', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Ver Más']);
            $rep = new \Elementor\Repeater();
            $rep->add_control('url', ['label' => 'Enlace', 'type' => \Elementor\Controls_Manager::URL, 'default' => ['url' => 'https://alesstec.com/']]);
            $rep->add_control('img', ['label' => 'Imagen', 'type' => \Elementor\Controls_Manager::MEDIA, 'default' => ['url' => '/wp-content/themes/softro-wp/assets/uploads/uploads/2026/03/blog-post-2-425x370.webp']]);
            $rep->add_control('cat', ['label' => 'Categoría', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Software & TI']);
            $rep->add_control('date', ['label' => 'Fecha', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => '10 Marzo, 2026']);
            $rep->add_control('title', ['label' => 'Título', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Soluciones Informáticas: La Guía Completa para Empresas en 2026']);
            $rep->add_control('btn_text', ['label' => 'Texto botón', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Leer Más']);
            $this->add_control('items', ['label' => __('Elementos', 'softro-wp'), 'type' => \Elementor\Controls_Manager::REPEATER, 'fields' => $rep->get_controls(), 'title_field' => '{{{ title }}}', 'default' => [['url' => ['url' => 'https://alesstec.com/'], 'img' => ['url' => '/wp-content/themes/softro-wp/assets/uploads/uploads/2026/03/blog-post-2-425x370.webp'], 'cat' => 'Software & TI', 'date' => '10 Marzo, 2026', 'title' => 'Soluciones Informáticas: La Guía Completa para Empresas en 2026', 'btn_text' => 'Leer Más'], ['url' => ['url' => 'https://alesstec.com/'], 'img' => ['url' => '/wp-content/themes/softro-wp/assets/uploads/uploads/2026/03/blog-post-3-425x370.webp'], 'cat' => 'Ciberseguridad', 'date' => '05 Marzo, 2026', 'title' => 'Seguridad Informática: Los 7 Riesgos más Grandes para tu PYME', 'btn_text' => 'Leer Más'], ['url' => ['url' => 'https://alesstec.com/'], 'img' => ['url' => '/wp-content/themes/softro-wp/assets/uploads/uploads/2026/03/blog-post-4-425x370.webp'], 'cat' => 'Infraestructura', 'date' => '01 Marzo, 2026', 'title' => 'Soporte TI para Empresas: Guía Definitiva en Perú', 'btn_text' => 'Leer Más']]]);
            $this->end_controls_section();
            $this->add_style_controls('h1, h2, h3, h4', 'p');
        }
        protected function render() {
            $s = $this->get_settings_for_display();
            $items = (array) ($s['items'] ?? []);
            ?>
<div class="home1-blog-section">
            <div class="container">
                                    <div class="row">
                        <div class="col-lg-12 mb-60">
                            <div class="section-title three">
                                <div class="left-content">
                                                                            <span><?php echo esc_html($s['subtitle']); ?></span>
                                                                                                                <h2 class="text-anim"><?php echo esc_html($s['title']); ?></h2>
                                                                    </div>
                                                                    <div class="right-content">
                                                                                    <p class="text-anim"><?php echo esc_html($s['lead']); ?></p>
                                                                                                                                    <a href="<?php echo esc_url($s['btn_url']['url'] ?? '#'); ?>" class="view-more-btn" >
            <?php echo esc_html($s['btn_text']); ?>            <svg class="arrow" width="20" height="20" viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg">
                <g>
                    <path d="M6.36416 4.94965C6.37964 5.4563 8.04642 6.14443 8.42737 6.1533L12.6752 6.1533L4.95937 13.8691C4.68614 14.1423 4.68613 14.5853 4.95937 14.8586C5.23261 15.1318 5.67561 15.1318 5.94884 14.8586L13.6646 7.14277L13.6646 11.3906C13.6647 11.7769 14.4631 13.4349 14.8494 13.4349C15.2358 13.4349 15.0638 11.7769 15.0638 11.3905L15.0638 5.45369C15.0637 5.06735 14.7506 4.75418 14.3642 4.7541L8.42738 4.7541C8.0235 4.75902 6.35447 4.48622 6.36416 4.94965Z" />
                </g>
            </svg>
        </a>
                                                                                </div>
                                                            </div>
                        </div>
                    </div>
                
                <div class="row gy-4 gx-xxl-4 gx-3">
                                                                                                                            <?php foreach ($items as $i => $item): ?><div class="col-lg-4 col-md-6 fade_anim" data-delay=".<?php echo $i + 1; ?>">
                                <div class="blog-card style-2">
                                    <div class="blog-image-wrap">
                                        <a class="blog-img shape-hover-item" href="<?php echo esc_url($item['url']['url'] ?? '#'); ?>">
                                            <div class="shape-hover-img" data-displacement="/wp-content/themes/softro-wp/assets/uploads/uploads/2026/03/hover-img-shape2.webp" data-intensity="0.6" data-speedin="1" data-speedout="1">
                                                <img decoding="async" src="<?php echo esc_url($item['img']['url'] ?? ''); ?>" alt="<?php echo esc_attr($item['title']); ?>">
                                            </div>
                                        </a>
                                                                                    <div class="icon">
                                                <a href="<?php echo esc_url($item['url']['url'] ?? '#'); ?>">
                                                            <svg width="23" height="23" viewBox="0 0 23 23" xmlns="http://www.w3.org/2000/svg">
            <path d="M6.48587 4.91838C6.55342 5.54426 8.67525 6.53409 9.146 6.57738L14.3857 6.93811L5.60611 15.7944C5.2952 16.108 5.33757 16.6541 5.70074 17.0142C6.06392 17.3742 6.61038 17.4118 6.92129 17.0982L15.7009 8.24191L16.1072 13.4783C16.1442 13.9546 17.2876 16.0662 17.7642 16.0991C18.2408 16.1319 17.87 14.0734 17.8331 13.5971L17.2653 6.27854C17.2283 5.80227 16.812 5.38962 16.3354 5.35671L9.01219 4.85254C8.51447 4.8243 6.42959 4.34627 6.48587 4.91838Z" />
        </svg>
                                                    </a>
                                            </div>
                                                                            </div>
                                    <div class="blog-content">
                                                <ul class="blog-meta">
                            <li>
                                            <a href="#"><?php echo esc_html($item['cat']); ?></a>
                                    </li>
            
                            <li>
                                                    <svg width="37" height="6" viewBox="0 0 37 6" xmlns="http://www.w3.org/2000/svg">
            <path d="M32 3.38672L37 5.77347L37 -3.26633e-05L32 2.38672L32 3.38672ZM5 2.38672L2.18264e-07 -3.54609e-05L-2.18264e-07 5.77347L5 3.38672L5 2.38672ZM32.5 2.88672L32.5 2.38672L4.5 2.38672L4.5 2.88672L4.5 3.38672L32.5 3.38672L32.5 2.88672Z" />
        </svg>
                                        </li>
            
                            <li>
                    <a href="#"><?php echo esc_html($item['date']); ?></a>
                </li>
                    </ul>
                                            <h2><a href="<?php echo esc_url($item['url']['url'] ?? '#'); ?>"><?php echo esc_html($item['title']); ?></a></h2>
                                                                                    <a href="<?php echo esc_url($item['url']['url'] ?? '#'); ?>" class="view-details-btn">
                                                <?php echo esc_html($item['btn_text']); ?>                                                        <svg class="arrow" width="20" height="20" viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg">
            <g>
                <path d="M6.36416 4.94946C6.37964 5.45612 8.04642 6.14424 8.42737 6.15312L12.6752 6.15311L4.95937 13.8689C4.68614 14.1421 4.68613 14.5851 4.95937 14.8584C5.23261 15.1316 5.67561 15.1316 5.94884 14.8584L13.6646 7.14259L13.6646 11.3904C13.6647 11.7767 14.4631 13.4347 14.8494 13.4347C15.2358 13.4347 15.0638 11.7767 15.0638 11.3904L15.0638 5.45351C15.0637 5.06717 14.7506 4.754 14.3642 4.75392L8.42738 4.75392C8.0235 4.75884 6.35447 4.48604 6.36416 4.94946Z" />
            </g>
        </svg>
                                                </a>
                                                                            </div>
                                </div>
                            </div><?php endforeach; ?>
                                                                                                                </div>
                            </div>
        </div>
            <?php
        }
    }
    // softro_cta
    class Softro_Cta_Widget extends Softro_Base_Widget {
        public function get_name() { return 'softro_cta'; }
        public function get_title() { return __('Alesstec CTA Final', 'softro-wp'); }
        public function get_icon() { return 'eicon-call-to-action'; }
        protected function register_controls() {
            $this->start_controls_section('content', ['label' => __('Contenido', 'softro-wp')]);
            $this->add_control('bg', ['label' => 'Imagen de fondo', 'type' => \Elementor\Controls_Manager::MEDIA, 'default' => ['url' => '/wp-content/themes/softro-wp/assets/uploads/uploads/2026/03/footer-top-bg.webp']]);
            $this->add_control('title', ['label' => 'Título', 'type' => \Elementor\Controls_Manager::TEXTAREA, 'default' => '¿Listo para Construir tu Próximo Software?']);
            $this->add_control('desc', ['label' => 'Descripción (HTML)', 'type' => \Elementor\Controls_Manager::TEXTAREA, 'default' => 'Agenda una <span>asesoría gratuita de 30 minutos</span> con nuestro equipo de ingeniería en Lima para evaluar tu proyecto.']);
            $this->add_control('btn_url', ['label' => 'Enlace botón', 'type' => \Elementor\Controls_Manager::URL, 'default' => ['url' => 'https://wa.me/51986713925?text=Hola,%20quisiera%20cotizar%20un%20proyecto%20de%20desarrollo%20de%20software.']]);
            $this->add_control('btn_text', ['label' => 'Texto botón', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Hablar por WhatsApp']);
            $rep = new \Elementor\Repeater();
            $rep->add_control('img', ['label' => 'Imagen', 'type' => \Elementor\Controls_Manager::MEDIA, 'default' => ['url' => '/wp-content/themes/softro-wp/assets/uploads/uploads/2026/03/footer-top-img.webp']]);
            $rep->add_control('alt', ['label' => 'Texto alternativo (alt)', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'image']);
            $this->add_control('images', [
                'label'       => __('Imágenes decorativas', 'softro-wp'),
                'type'        => \Elementor\Controls_Manager::REPEATER,
                'fields'      => $rep->get_controls(),
                'title_field' => '{{{ alt }}}',
                'default'     => [
                    ['img' => ['url' => '/wp-content/themes/softro-wp/assets/uploads/uploads/2026/03/footer-top-img.webp'], 'alt' => 'Imagen 1'],
                    ['img' => ['url' => '/wp-content/themes/softro-wp/assets/uploads/uploads/2026/03/footer-top-img-2.webp'], 'alt' => 'Imagen 2'],
                    ['img' => ['url' => '/wp-content/themes/softro-wp/assets/uploads/uploads/2026/03/footer-top-img-3.webp'], 'alt' => 'Imagen 3'],
                    ['img' => ['url' => '/wp-content/themes/softro-wp/assets/uploads/uploads/2026/03/footer-top-img-4.webp'], 'alt' => 'Imagen 4'],
                    ['img' => ['url' => '/wp-content/themes/softro-wp/assets/uploads/uploads/2026/03/footer-top-img-5.webp'], 'alt' => 'Imagen 5'],
                    ['img' => ['url' => '/wp-content/themes/softro-wp/assets/uploads/uploads/2026/03/footer-top-img-6.webp'], 'alt' => 'Imagen 6'],
                    ['img' => ['url' => '/wp-content/themes/softro-wp/assets/uploads/uploads/2026/03/footer-top-img-7.webp'], 'alt' => 'Imagen 7'],
                ],
            ]);
            $this->end_controls_section();
            $this->add_style_controls('h1, h2, h3, h4', 'p');
        }
        protected function render() {
            $s = $this->get_settings_for_display();
            $images = (array) ($s['images'] ?? []);
            $default_images = $this->get_controls('images')['default'] ?? [];
            $bg_url = $this->resolve_media($s['bg']['url'] ?? '', '/wp-content/themes/softro-wp/assets/uploads/uploads/2026/03/footer-top-bg.webp');
            $bg_style = ($bg_url && strpos($bg_url, 'footer-top-bg.webp') === false)
                ? ' style="background-image: url(' . esc_url($bg_url) . ');"'
                : '';
            ?>
<div class="home2-footer-top-section"<?php echo $bg_style; ?>>
            <div class="container">
                <div class="row justify-content-center">
                    <div class="col-xl-6 col-lg-8">
                        <div class="footer-top-wrapper">
                            <div class="footer-top-content text-center">
                                                                    <h2><?php echo esc_html($s['title']); ?></h2>
                                                                                                    <p><?php echo wp_kses_post($s['desc']); ?></p>
                                                            </div>

                            <div class="footer-top-btn-area">
                                        <a href="<?php echo esc_url($s['btn_url']['url'] ?? '#'); ?>" class="primary-btn1" >
            <span>
                <?php echo esc_html($s['btn_text']); ?>                <svg width="19" height="19" viewBox="0 0 19 19" xmlns="http://www.w3.org/2000/svg">
                    <path d="M5.69375 4.27956C5.70923 4.78621 7.37601 5.47434 7.75696 5.48321L12.0047 5.48321L4.28896 13.199C4.01573 13.4722 4.01572 13.9152 4.28896 14.1885C4.5622 14.4617 5.0052 14.4617 5.27843 14.1885L12.9942 6.47268L12.9942 10.7205C12.9943 11.1068 13.7927 12.7648 14.179 12.7648C14.5654 12.7648 14.3934 11.1068 14.3934 10.7205L14.3934 4.7836C14.3933 4.39726 14.0802 4.08409 13.6938 4.08401L7.75697 4.08401C7.35309 4.08893 5.68406 3.81613 5.69375 4.27956Z" />
                </svg>
            </span>
            <span>
                <?php echo esc_html($s['btn_text']); ?>                <svg width="19" height="19" viewBox="0 0 19 19" xmlns="http://www.w3.org/2000/svg">
                    <path d="M5.69375 4.27956C5.70923 4.78621 7.37601 5.47434 7.75696 5.48321L12.0047 5.48321L4.28896 13.199C4.01573 13.4722 4.01572 13.9152 4.28896 14.1885C4.5622 14.4617 5.0052 14.4617 5.27843 14.1885L12.9942 6.47268L12.9942 10.7205C12.9943 11.1068 13.7927 12.7648 14.179 12.7648C14.5654 12.7648 14.3934 11.1068 14.3934 10.7205L14.3934 4.7836C14.3933 4.39726 14.0802 4.08409 13.6938 4.08401L7.75697 4.08401C7.35309 4.08893 5.68406 3.81613 5.69375 4.27956Z" />
                </svg>
            </span>
        </a>
                                </div>

                            <?php if (!empty($images)): ?>
                            <ul class="img-list">
                                <?php foreach ($images as $i => $img_item):
                                    $fb = $default_images[$i]['img']['url'] ?? ($default_images[0]['img']['url'] ?? '');
                                    $img_url = $this->resolve_media($img_item['img']['url'] ?? '', $fb);
                                    if (!$img_url) {
                                        continue;
                                    }
                                ?>
                                <li><img <?php echo $this->img_attrs($img_url); ?> src="<?php echo esc_url($img_url); ?>" alt="<?php echo esc_attr($img_item['alt'] ?? 'image'); ?>"></li>
                                <?php endforeach; ?>
                            </ul>
                            <?php endif; ?>
                                                    </div>
                    </div>
                </div>
            </div>
        </div>
            <?php
        }
    }

    // softro_pain_points (Empatía / Problema usando diseño .case-study-section.style-2 idéntico a Beneficios)
    class Softro_Pain_Points_Widget extends Softro_Base_Widget {
        public function get_name() { return 'softro_pain_points'; }
        public function get_title() { return __('Alesstec Problemas / Empatía', 'softro-wp'); }
        public function get_icon() { return 'eicon-alert'; }

        protected function register_controls() {
            $wa = 'https://wa.me/51986713925?text=Hola,%20quiero%20automatizar%20los%20procesos%20de%20mi%20empresa.';
            $this->start_controls_section('content', ['label' => __('Contenido', 'softro-wp')]);
            $this->add_control('subtitle', ['label' => 'Subtítulo', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => '¿Te sientes identificado?']);
            $this->add_control('title', ['label' => 'Título', 'type' => \Elementor\Controls_Manager::TEXTAREA, 'default' => '¿Tu empresa trabaja con Excel, procesos manuales o sistemas que no se adaptan?']);
            $this->add_control('lead', ['label' => 'Texto derecho', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Convertimos ese desorden operativo en software a medida']);
            $this->add_control('btn_url', ['label' => 'Enlace botón', 'type' => \Elementor\Controls_Manager::URL, 'default' => ['url' => $wa]]);
            $this->add_control('btn_text', ['label' => 'Texto botón', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Solicitar Diagnóstico']);

            $rep = new \Elementor\Repeater();
            $rep->add_control('url', ['label' => 'Enlace', 'type' => \Elementor\Controls_Manager::URL, 'default' => ['url' => $wa]]);
            $rep->add_control('title', ['label' => 'Título del problema', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Procesos lentos y manuales']);
            $rep->add_control('img', ['label' => 'Imagen', 'type' => \Elementor\Controls_Manager::MEDIA, 'default' => ['url' => '/wp-content/themes/softro-wp/assets/uploads/uploads/2026/03/portfolio-7.webp']]);
            $rep->add_control('badge', ['label' => 'Etiqueta', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Cuello de botella']);
            $rep->add_control('desc', ['label' => 'Descripción', 'type' => \Elementor\Controls_Manager::TEXTAREA, 'default' => 'Tu equipo pierde horas copiando datos entre hojas de Excel, correos y WhatsApp en lugar de enfocarse en vender.']);
            $rep->add_control('m1_num', ['label' => 'Métrica 1 número', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => '15']);
            $rep->add_control('m1_suf', ['label' => 'Métrica 1 sufijo', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => '+']);
            $rep->add_control('m1_lbl', ['label' => 'Métrica 1 etiqueta', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Horas perdidas/sem']);
            $rep->add_control('m2_num', ['label' => 'Métrica 2 número', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => '3']);
            $rep->add_control('m2_suf', ['label' => 'Métrica 2 sufijo', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'x']);
            $rep->add_control('m2_lbl', ['label' => 'Métrica 2 etiqueta', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Más reprocesos']);
            $rep->add_control('btn_text', ['label' => 'Texto botón', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Automatizar ahora']);

            $this->add_control('items', [
                'label'       => __('Elementos', 'softro-wp'),
                'type'        => \Elementor\Controls_Manager::REPEATER,
                'fields'      => $rep->get_controls(),
                'title_field' => '{{{ title }}}',
                'default'     => [
                    [
                        'url'      => ['url' => $wa],
                        'title'    => 'Procesos lentos y manuales',
                        'img'      => ['url' => '/wp-content/themes/softro-wp/assets/uploads/uploads/2026/03/portfolio-7.webp'],
                        'badge'    => 'Cuello de botella',
                        'desc'     => 'Tu equipo pierde horas copiando datos entre hojas de Excel, correos y WhatsApp en lugar de enfocarse en vender.',
                        'm1_num'   => '15',
                        'm1_suf'   => '+',
                        'm1_lbl'   => 'Horas perdidas/sem',
                        'm2_num'   => '3',
                        'm2_suf'   => 'x',
                        'm2_lbl'   => 'Más reprocesos',
                        'btn_text' => 'Automatizar ahora',
                    ],
                    [
                        'url'      => ['url' => $wa],
                        'title'    => 'Pérdida de información y errores',
                        'img'      => ['url' => '/wp-content/themes/softro-wp/assets/uploads/uploads/2026/03/portfolio-8.webp'],
                        'badge'    => 'Alto riesgo',
                        'desc'     => 'Archivos desactualizados, duplicidad de datos y errores de digitación cuando varias personas editan reportes a la vez.',
                        'm1_num'   => '30',
                        'm1_suf'   => '%',
                        'm1_lbl'   => 'Errores manuales',
                        'm2_num'   => '0',
                        'm2_suf'   => '',
                        'm2_lbl'   => 'Trazabilidad real',
                        'btn_text' => 'Centralizar datos',
                    ],
                    [
                        'url'      => ['url' => $wa],
                        'title'    => 'Sistemas que no se adaptan',
                        'img'      => ['url' => '/wp-content/themes/softro-wp/assets/uploads/uploads/2026/03/portfolio-9.webp'],
                        'badge'    => 'Sin escalabilidad',
                        'desc'     => 'Pagas licencias por plataformas rígidas que no encajan con tus flujos reales ni se integran con tu facturación o stock.',
                        'm1_num'   => '100',
                        'm1_suf'   => '%',
                        'm1_lbl'   => 'Dependencia rígida',
                        'm2_num'   => '0',
                        'm2_suf'   => '',
                        'm2_lbl'   => 'Integración nativa',
                        'btn_text' => 'Cotizar a medida',
                    ],
                ],
            ]);
            $this->end_controls_section();
            $this->add_style_controls('h1, h2, h3, h4', 'p');
        }

        protected function render() {
            $s = $this->get_settings_for_display();
            $items = (array) ($s['items'] ?? []);
            $arrow_svg = '<svg class="arrow" width="20" height="20" viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg"><g><path d="M6.36416 4.94965C6.37964 5.4563 8.04642 6.14443 8.42737 6.1533L12.6752 6.1533L4.95937 13.8691C4.68614 14.1423 4.68613 14.5853 4.95937 14.8586C5.23261 15.1318 5.67561 15.1318 5.94884 14.8586L13.6646 7.14277L13.6646 11.3906C13.6647 11.7769 14.4631 13.4349 14.8494 13.4349C15.2358 13.4349 15.0638 11.7769 15.0638 11.3905L15.0638 5.45369C15.0637 5.06735 14.7506 4.75418 14.3642 4.7541L8.42738 4.7541C8.0235 4.75902 6.35447 4.48622 6.36416 4.94965Z" /></g></svg>';
            ?>
<div class="case-study-section style-2">
    <div class="container">
        <div class="row">
            <div class="col-lg-12 mb-60">
                <div class="section-title three">
                    <div class="left-content">
                        <span><?php echo esc_html($s['subtitle'] ?? ''); ?></span>
                        <h2 class="text-anim"><?php echo esc_html($s['title'] ?? ''); ?></h2>
                    </div>
                    <div class="right-content">
                        <?php if (!empty($s['lead'])): ?>
                            <p class="text-anim"><?php echo esc_html($s['lead']); ?></p>
                        <?php endif; ?>
                        <?php if (!empty($s['btn_text'])): ?>
                            <a class="view-more-btn" href="<?php echo esc_url($s['btn_url']['url'] ?? '#'); ?>">
                                <?php echo esc_html($s['btn_text']); ?> <?php echo $arrow_svg; ?>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="row gy-4">
            <?php $default_items = $this->get_controls('items')['default'] ?? [];
            $disp_url = $this->resolve_media('/wp-content/themes/softro-wp/assets/uploads/themes/softro/assets/image/start-up/hover-img-shape2.png');
            foreach ($items as $i => $item):
                $def_item = $default_items[$i] ?? ($default_items[0] ?? []);
                $pp_img = $this->resolve_media($item['img']['url'] ?? '', $def_item['img']['url'] ?? '');
            ?>
            <div class="col-lg-4 col-md-6 fade_anim" data-delay=".<?php echo $i + 1; ?>" data-duration="2" data-ease="bounce">
                <div class="case-study-card style-2">
                    <div class="case-study-img-wrap">
                        <a class="case-study-img shape-hover-item" href="<?php echo esc_url($item['url']['url'] ?? '#'); ?>">
                            <div class="shape-hover-img" data-displacement="<?php echo esc_url($disp_url); ?>" data-intensity="0.6" data-speedin="1" data-speedout="1">
                                <img <?php echo $this->img_attrs($pp_img); ?> src="<?php echo esc_url($pp_img); ?>" alt="<?php echo esc_attr($item['title'] ?? ''); ?>">
                            </div>
                        </a>
                        <?php if (!empty($item['badge'])): ?>
                            <div class="batch">
                                <span><?php echo esc_html($item['badge']); ?></span>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="case-study-content">
                        <h3><a href="<?php echo esc_url($item['url']['url'] ?? '#'); ?>"><?php echo esc_html($item['title'] ?? ''); ?></a></h3>
                        <p><?php echo esc_html($item['desc'] ?? ''); ?></p>
                        <ul>
                            <li>
                                <div class="counter-content">
                                    <div class="number">
                                        <span class="counter"><?php echo esc_html($item['m1_num'] ?? ''); ?></span>
                                        <span><?php echo esc_html($item['m1_suf'] ?? ''); ?></span>
                                    </div>
                                    <p><?php echo esc_html($item['m1_lbl'] ?? ''); ?></p>
                                </div>
                            </li>
                            <li>
                                <div class="counter-content">
                                    <div class="number">
                                        <span class="counter"><?php echo esc_html($item['m2_num'] ?? ''); ?></span>
                                        <span><?php echo esc_html($item['m2_suf'] ?? ''); ?></span>
                                    </div>
                                    <p><?php echo esc_html($item['m2_lbl'] ?? ''); ?></p>
                                </div>
                            </li>
                        </ul>
                        <?php if (!empty($item['btn_text'])): ?>
                            <a href="<?php echo esc_url($item['url']['url'] ?? '#'); ?>" class="view-details-btn">
                                <?php echo esc_html($item['btn_text']); ?> <?php echo $arrow_svg; ?>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
            <?php
        }
    }

    // softro_solutions (Valor / Solución usando diseño .home2-our-work-section idéntico a Industrias)
    class Softro_Solutions_Widget extends Softro_Base_Widget {
        public function get_name() { return 'softro_solutions'; }
        public function get_title() { return __('Alesstec Soluciones a Medida', 'softro-wp'); }
        public function get_icon() { return 'eicon-cogs'; }

        protected function register_controls() {
            $wa = 'https://wa.me/51986713925?text=Hola,%20quisiera%20cotizar%20una%20solucion%20de%20software%20a%20medida.';
            $this->start_controls_section('content', ['label' => __('Contenido', 'softro-wp')]);
            $this->add_control('subtitle', ['label' => 'Subtítulo', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Nuestras Soluciones']);
            $this->add_control('title', ['label' => 'Título', 'type' => \Elementor\Controls_Manager::TEXTAREA, 'default' => 'Soluciones a medida para optimizar tu negocio']);

            $rep = new \Elementor\Repeater();
            $rep->add_control('img', ['label' => 'Imagen izquierda', 'type' => \Elementor\Controls_Manager::MEDIA, 'default' => ['url' => '/wp-content/themes/softro-wp/assets/uploads/uploads/2026/03/portfolio-10.webp']]);
            $rep->add_control('pct', ['label' => 'Porcentaje', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => '99']);
            $rep->add_control('metric', ['label' => 'Métrica', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Control operativo']);
            $rep->add_control('right_icon', ['label' => 'Icono derecha', 'type' => \Elementor\Controls_Manager::ICONS, 'default' => ['value' => '', 'library' => '']]);
            $rep->add_control('title', ['label' => 'Solución', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Sistemas de gestión empresarial (ERP)']);
            $rep->add_control('url', ['label' => 'Enlace', 'type' => \Elementor\Controls_Manager::URL, 'default' => ['url' => $wa]]);
            $rep->add_control('desc', ['label' => 'Descripción', 'type' => \Elementor\Controls_Manager::TEXTAREA, 'default' => 'Control integral de ventas, inventarios, compras y reportes gerenciales adaptados a tu operación.']);

            $this->add_control('items', [
                'label'       => __('Elementos', 'softro-wp'),
                'type'        => \Elementor\Controls_Manager::REPEATER,
                'fields'      => $rep->get_controls(),
                'title_field' => '{{{ title }}}',
                'default'     => [
                    [
                        'img'    => ['url' => '/wp-content/themes/softro-wp/assets/uploads/uploads/2026/03/portfolio-10.webp'],
                        'pct'    => '99',
                        'metric' => 'Control operativo',
                        'title'  => 'Sistemas de gestión empresarial (ERP)',
                        'url'    => ['url' => $wa],
                        'desc'   => 'Control integral de ventas, inventarios, compras y reportes gerenciales adaptados a tu operación.',
                    ],
                    [
                        'img'    => ['url' => '/wp-content/themes/softro-wp/assets/uploads/uploads/2026/03/portfolio-11.webp'],
                        'pct'    => '85',
                        'metric' => 'Ahorro de tiempo',
                        'title'  => 'Automatización de procesos',
                        'url'    => ['url' => $wa],
                        'desc'   => 'Eliminamos tareas manuales repetitivas conectando flujos de trabajo, alertas automáticas y aprobaciones.',
                    ],
                    [
                        'img'    => ['url' => '/wp-content/themes/softro-wp/assets/uploads/uploads/2026/03/portfolio-12.webp'],
                        'pct'    => '100',
                        'metric' => 'A tu medida',
                        'title'  => 'Aplicaciones web a medida',
                        'url'    => ['url' => $wa],
                        'desc'   => 'Plataformas rápidas, seguras y accesibles desde cualquier dispositivo, diseñadas para tu flujo real.',
                    ],
                    [
                        'img'    => ['url' => '/wp-content/themes/softro-wp/assets/uploads/uploads/2026/03/award-img.webp'],
                        'pct'    => '100',
                        'metric' => 'Sincronización API',
                        'title'  => 'Integraciones con otros sistemas',
                        'url'    => ['url' => $wa],
                        'desc'   => 'Conectamos tu software con SUNAT, pasarelas de pago, WhatsApp, CRM y ERPs existentes vía API.',
                    ],
                ],
            ]);
            $this->end_controls_section();
            $this->add_style_controls('h1, h2, h3, h4', 'p');
        }

        protected function render() {
            $s = $this->get_settings_for_display();
            $items = (array) ($s['items'] ?? []);
            $default_svgs = [
                '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg>',
                '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09a1.65 1.65 0 0 0-1-1.51 1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09a1.65 1.65 0 0 0 1.51-1 1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33h.09a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82v.09a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>',
                '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="M2 8h20"/><path d="M9 12l-2 2 2 2"/><path d="M15 12l2 2-2 2"/><path d="M13 11l-2 6"/></svg>',
                '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="6" cy="12" r="2.5"/><circle cx="18" cy="6" r="2.5"/><circle cx="18" cy="18" r="2.5"/><path d="M8.3 10.9l7.4-3.8"/><path d="M8.3 13.1l7.4 3.8"/></svg>',
            ];
            ?>
<div class="home2-our-work-section">
    <div class="container one">
        <div class="row">
            <div class="col-lg-12 mb-60">
                <div class="section-title three">
                    <div class="left-content">
                        <span><?php echo esc_html($s['subtitle'] ?? ''); ?></span>
                        <h2 class="text-anim"><?php echo esc_html($s['title'] ?? ''); ?></h2>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="our-work-wrapper">
                <div class="row justify-content-between align-items-center">
                    <div class="col-lg-4 col-md-5 d-md-block d-none">
                        <div class="our-work-img">
                            <ul>
                                <?php $default_items = $this->get_controls('items')['default'] ?? [];
                                foreach ($items as $i => $item):
                                    $def_item = $default_items[$i] ?? ($default_items[0] ?? []);
                                    $sol_img = $this->resolve_media($item['img']['url'] ?? '', $def_item['img']['url'] ?? '');
                                ?>
                                <li class="<?php echo $i === 0 ? 'active' : ''; ?>">
                                    <div class="single-img">
                                        <img <?php echo $this->img_attrs($sol_img); ?> src="<?php echo esc_url($sol_img); ?>" alt="<?php echo esc_attr($item['title'] ?? ''); ?>">
                                    </div>
                                    <div class="counter-wrap">
                                        <div class="counter-content">
                                            <div class="number">
                                                <span class="pct-num"><?php echo esc_html($item['pct'] ?? ''); ?></span>
                                                <span>%</span>
                                            </div>
                                            <span><?php echo esc_html($item['metric'] ?? ''); ?></span>
                                        </div>
                                        <svg class="arrow" width="15" height="15" viewBox="0 0 15 15" xmlns="http://www.w3.org/2000/svg">
                                            <path d="M1 14L13 2M13 2C10.3333 2.5 4.5 3.5 1 2M13 2C12.5 4.5 11.5 10 13 14" stroke-width="2" stroke-linecap="round" />
                                        </svg>
                                    </div>
                                </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    </div>

                    <div class="col-lg-7 col-md-6">
                        <div class="row justify-content-between align-items-center">
                            <div class="col-xxl-8 col-lg-7">
                                <div class="our-work-list">
                                    <ul>
                                        <?php foreach ($items as $i => $item): ?>
                                        <li class="<?php echo $i === 0 ? 'active ' : ''; ?>fade_anim" data-delay=".2" data-fade-from="top">
                                            <h3>
                                                <a href="<?php echo esc_url($item['url']['url'] ?? '#'); ?>">
                                                    <?php echo esc_html($item['title'] ?? ''); ?>
                                                </a>
                                            </h3>
                                            <div class="our-work-content">
                                                <p><?php echo esc_html($item['desc'] ?? ''); ?></p>
                                            </div>
                                        </li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                            </div>

                            <div class="col-lg-4 d-lg-block d-none">
                                <div class="our-work-img two">
                                    <ul>
                                        <?php foreach ($items as $i => $item): ?>
                                        <li class="<?php echo $i === 0 ? 'active' : ''; ?>">
                                            <div class="single-img alesstec-industry-icon-box">
                                                <?php
                                                if (!empty($item['right_icon']['value'])) {
                                                    \Elementor\Icons_Manager::render_icon($item['right_icon'], ['aria-hidden' => 'true']);
                                                } else {
                                                    echo $default_svgs[$i % count($default_svgs)];
                                                }
                                                ?>
                                            </div>
                                        </li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
            <?php
        }
    }

    // softro_faq (Preguntas Frecuentes usando diseño nativo .home5-faq-section + .faq-wrap.two.style-2)
    class Softro_Faq_Widget extends Softro_Base_Widget {
        public function get_name() { return 'softro_faq'; }
        public function get_title() { return __('Alesstec Preguntas Frecuentes (FAQ)', 'softro-wp'); }
        public function get_icon() { return 'eicon-accordion'; }

        protected function register_controls() {
            $wa = 'https://wa.me/51986713925?text=Hola,%20tengo%20una%20consulta%20sobre%20desarrollo%20de%20software.';
            $this->start_controls_section('content', ['label' => __('Contenido', 'softro-wp')]);
            $this->add_control('subtitle', ['label' => 'Subtítulo', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Resolvemos tus Dudas']);
            $this->add_control('title', ['label' => 'Título', 'type' => \Elementor\Controls_Manager::TEXTAREA, 'default' => 'Preguntas frecuentes - FAQ']);
            $this->add_control('lead', ['label' => 'Descripción', 'type' => \Elementor\Controls_Manager::TEXTAREA, 'default' => 'Todo lo que necesitas saber antes de iniciar tu proyecto de software a medida con Alesstec.']);
            $this->add_control('btn_url', ['label' => 'Enlace botón', 'type' => \Elementor\Controls_Manager::URL, 'default' => ['url' => $wa]]);
            $this->add_control('btn_text', ['label' => 'Texto botón', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => 'Consultar por WhatsApp']);

            $rep = new \Elementor\Repeater();
            $rep->add_control('question', ['label' => 'Pregunta', 'type' => \Elementor\Controls_Manager::TEXT, 'default' => '¿Cuánto cuesta un software a medida?']);
            $rep->add_control('answer', ['label' => 'Respuesta', 'type' => \Elementor\Controls_Manager::TEXTAREA, 'default' => 'El costo depende del alcance, módulos e integraciones que necesite tu empresa. Tras una breve reunión de diagnóstico gratuita te entregamos una propuesta cerrada sin sorpresas.']);

            $this->add_control('items', [
                'label'       => __('Preguntas', 'softro-wp'),
                'type'        => \Elementor\Controls_Manager::REPEATER,
                'fields'      => $rep->get_controls(),
                'title_field' => '{{{ question }}}',
                'default'     => [
                    [
                        'question' => '¿Cuánto cuesta un software a medida?',
                        'answer'   => 'El costo depende del alcance, módulos e integraciones que necesite tu empresa. Tras una breve reunión de diagnóstico gratuita te entregamos una propuesta cerrada sin costos ocultos ni licencias por usuario.',
                    ],
                    [
                        'question' => '¿Cuánto tiempo toma el desarrollo?',
                        'answer'   => 'Un MVP o sistema modular suele estar listo entre 4 y 8 semanas, con avances semanales validados contigo desde el primer sprint.',
                    ],
                    [
                        'question' => '¿Brindan atención y soporte en Lima?',
                        'answer'   => 'Sí, contamos con equipo de ingeniería en Lima, Perú (sedes SMP y Los Olivos), con atención presencial o remota según lo requiera tu operación.',
                    ],
                    [
                        'question' => '¿Qué sucede después de la entrega del sistema?',
                        'answer'   => 'Capacitamos a tu equipo, entregamos documentación y te acompañamos con soporte técnico continuo, monitoreo y evolución de nuevas funcionalidades.',
                    ],
                    [
                        'question' => '¿Puedo solicitar una demostración o demo?',
                        'answer'   => 'Por supuesto. Agenda una asesoría gratuita de 30 minutos y te mostraremos casos reales y flujos funcionando en vivo.',
                    ],
                ],
            ]);
            $this->end_controls_section();
            $this->add_style_controls('h1, h2, h3, h4', 'p');
        }

        protected function render() {
            $s = $this->get_settings_for_display();
            $items = (array) ($s['items'] ?? []);
            $acc_id = 'faqAccordion-' . esc_attr($this->get_id());
            ?>
<div class="home5-faq-section">
    <div class="faq-section-area">
        <div class="container">
            <div class="row gy-4 align-items-start justify-content-between">
                <div class="col-lg-5">
                    <div class="section-title alesstec-faq-title">
                        <?php if (!empty($s['subtitle'])): ?>
                            <span><?php echo esc_html($s['subtitle']); ?></span>
                        <?php endif; ?>
                        <h2 class="text-anim"><?php echo esc_html($s['title'] ?? ''); ?></h2>
                        <?php if (!empty($s['lead'])): ?>
                            <p><?php echo esc_html($s['lead']); ?></p>
                        <?php endif; ?>
                        <?php if (!empty($s['btn_text'])): ?>
                            <div class="alesstec-faq-cta">
                                <a href="<?php echo esc_url($s['btn_url']['url'] ?? '#'); ?>" class="primary-btn1">
                                    <span><?php echo esc_html($s['btn_text']); ?> <?php echo $this->btn_arrow_svg(); ?></span>
                                    <span><?php echo esc_html($s['btn_text']); ?> <?php echo $this->btn_arrow_svg(); ?></span>
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="col-lg-7">
                    <div class="faq-wrap two style-2">
                        <div class="accordion" id="<?php echo $acc_id; ?>">
                            <?php foreach ($items as $i => $item):
                                $item_id = $acc_id . '-item-' . $i;
                                $is_first = ($i === 0);
                            ?>
                            <div class="accordion-item">
                                <h3 class="accordion-header" id="<?php echo $item_id; ?>-head">
                                    <button class="accordion-button<?php echo $is_first ? '' : ' collapsed'; ?>" type="button" data-bs-toggle="collapse" data-bs-target="#<?php echo $item_id; ?>-body" aria-expanded="<?php echo $is_first ? 'true' : 'false'; ?>" aria-controls="<?php echo $item_id; ?>-body">
                                        <?php echo esc_html($item['question'] ?? ''); ?>
                                    </button>
                                </h3>
                                <div id="<?php echo $item_id; ?>-body" class="accordion-collapse collapse<?php echo $is_first ? ' show' : ''; ?>" aria-labelledby="<?php echo $item_id; ?>-head" data-bs-parent="#<?php echo $acc_id; ?>">
                                    <div class="accordion-body">
                                        <?php echo esc_html($item['answer'] ?? ''); ?>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
            <?php
            $is_preview = function_exists('softro_is_elementor_preview') && softro_is_elementor_preview();
            if (!$is_preview && !empty($items)) {
                $faq_entities = [];
                foreach ($items as $item) {
                    $q = trim(wp_strip_all_tags($item['question'] ?? ''));
                    $a = trim(wp_strip_all_tags($item['answer'] ?? ''));
                    if ($q !== '' && $a !== '') {
                        $faq_entities[] = [
                            '@type' => 'Question',
                            'name' => $q,
                            'acceptedAnswer' => [
                                '@type' => 'Answer',
                                'text' => $a,
                            ],
                        ];
                    }
                }
                if (!empty($faq_entities)) {
                    echo "\n" . '<script type="application/ld+json">' . wp_json_encode([
                        '@context' => 'https://schema.org',
                        '@type' => 'FAQPage',
                        'mainEntity' => $faq_entities,
                    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . '</script>' . "\n";
                }
            }
        }
    }

    $widgets = [
        new Softro_Hero_Widget(),
        new Softro_About_Widget(),
        new Softro_Services_Widget(),
        new Softro_Portfolio_Widget(),
        new Softro_Process_Widget(),
        new Softro_Clients_Widget(),
        new Softro_Pain_Points_Widget(),
        new Softro_Solutions_Widget(),
        new Softro_Testimonial_Widget(),
        new Softro_Case_Study_Widget(),
        new Softro_Industries_Widget(),
        new Softro_Blog_Widget(),
        new Softro_Faq_Widget(),
        new Softro_Cta_Widget(),
    ];
    foreach ($widgets as $w) {
        $widgets_manager->register($w);
    }
});
