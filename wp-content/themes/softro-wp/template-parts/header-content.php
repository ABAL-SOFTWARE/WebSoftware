<?php
/**
 * Preview Header heredado de https://alesstec.com/soporte-ti/
 * (Se sobrescribe automáticamente si Elementor Theme Builder define ubicación 'header').
 */
if (!defined('ABSPATH')) {
    exit;
}
?>
<header id="rs-header" class="alesstec-soporte-header">
    <div class="alesstec-header-inner">
        <div class="alesstec-header-logo">
            <a href="https://alesstec.com/">
                <img src="https://alesstec.com/wp-content/uploads/2026/04/Logo-web-blanco-1024x531.png" alt="Alesstec" width="640" height="332">
            </a>
        </div>

        <nav class="alesstec-header-nav" aria-label="Menu">
            <ul class="alesstec-nav-list">
                <li><a href="https://alesstec.com/">Home</a></li>
                <li class="has-children">
                    <a href="#">Servicios <i class="fas fa-caret-down" aria-hidden="true"></i></a>
                    <ul class="alesstec-sub-menu">
                        <li><a href="https://alesstec.com/soluciones-de-videovigilancia/">Soluciones de Videovigilancia</a></li>
                        <li><a href="https://alesstec.com/soporte-ti/">Soporte TI</a></li>
                        <li><a href="https://alesstec.com/marketing-creativo-digital/">Marketing Creativo Digital</a></li>
                    </ul>
                </li>
                <li><a href="https://alesstec.com/#contact">Contacto</a></li>
            </ul>

            <button type="button" class="alesstec-mobile-toggle" aria-label="Alternar menú" aria-expanded="false">
                <span></span>
            </button>
        </nav>

        <div class="alesstec-header-cta">
            <a class="alesstec-cta-btn" href="https://wa.me/51986713925" target="_blank" rel="noopener">Cotiza aquí</a>
        </div>
    </div>

    <nav class="alesstec-mobile-drawer" aria-label="Menú móvil" aria-hidden="true">
        <ul>
            <li><a href="https://alesstec.com/">Home</a></li>
            <li>
                <a href="#">Servicios</a>
                <ul>
                    <li><a href="https://alesstec.com/soluciones-de-videovigilancia/">Soluciones de Videovigilancia</a></li>
                    <li><a href="https://alesstec.com/soporte-ti/">Soporte TI</a></li>
                    <li><a href="https://alesstec.com/marketing-creativo-digital/">Marketing Creativo Digital</a></li>
                </ul>
            </li>
            <li><a href="https://alesstec.com/#contact">Contacto</a></li>
        </ul>
    </nav>
</header>
<script>
(function () {
    var header = document.getElementById('rs-header');
    if (!header) return;
    function onScroll() {
        header.classList.toggle('is-sticky', window.scrollY >= 10);
    }
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();

    var toggle = header.querySelector('.alesstec-mobile-toggle');
    var drawer = header.querySelector('.alesstec-mobile-drawer');
    if (toggle && drawer) {
        toggle.addEventListener('click', function (e) {
            e.stopPropagation();
            var open = drawer.classList.toggle('is-open');
            toggle.classList.toggle('is-active', open);
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            drawer.setAttribute('aria-hidden', open ? 'false' : 'true');
        });
        document.addEventListener('click', function (e) {
            if (!header.contains(e.target) && drawer.classList.contains('is-open')) {
                drawer.classList.remove('is-open');
                toggle.classList.remove('is-active');
                toggle.setAttribute('aria-expanded', 'false');
                drawer.setAttribute('aria-hidden', 'true');
            }
        });
    }
})();
</script>
