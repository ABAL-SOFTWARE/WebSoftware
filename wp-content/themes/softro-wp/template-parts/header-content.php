<?php
/**
 * Preview Header heredado de https://alesstec.com/
 * (Se sobrescribe automáticamente si Elementor Theme Builder define ubicación 'header').
 */
if (!defined('ABSPATH')) {
    exit;
}
?>
<header id="rs-header" class="alesstec-home-header">
    <!-- Topbar + Barra glassmorphism flotante -->
    <div class="alesstec-topbar-wrap">
        <div class="alesstec-topbar">
            <div class="alesstec-topbar-info">
                <a href="mailto:ventas@alesstec.com"><i class="fas fa-envelope" aria-hidden="true"></i> ventas@alesstec.com</a>
                <span><i class="fas fa-clock" aria-hidden="true"></i> Lun - Dom: 9:00 AM - 10:00 PM</span>
                <span><i class="fas fa-map-marker-alt" aria-hidden="true"></i> Lima - Perú</span>
            </div>
            <div class="alesstec-topbar-socials">
                <a href="https://www.facebook.com/profile.php?id=61572458327042" target="_blank" rel="noopener" aria-label="Facebook"><i class="fab fa-facebook-f" aria-hidden="true"></i></a>
                <a href="https://www.instagram.com/aless.tec/" target="_blank" rel="noopener" aria-label="Instagram"><i class="fab fa-instagram" aria-hidden="true"></i></a>
                <a href="https://www.linkedin.com/company/alesstec/" target="_blank" rel="noopener" aria-label="LinkedIn"><i class="fab fa-linkedin-in" aria-hidden="true"></i></a>
            </div>
        </div>

        <div class="alesstec-glass-bar">
            <div class="alesstec-header-logo">
                <a href="https://alesstec.com">
                    <img src="https://alesstec.com/wp-content/uploads/2026/02/Logo.png" alt="Alesstec" class="logo-color">
                    <img src="https://alesstec.com/wp-content/uploads/2026/02/Logo_alt.png" alt="Alesstec" class="logo-white">
                </a>
            </div>

            <nav class="alesstec-header-nav" aria-label="Menu">
                <ul class="alesstec-nav-list">
                    <li><a href="https://alesstec.com/">Home</a></li>
                    <li><a href="https://alesstec.com/#about">Nosotros</a></li>
                    <li class="has-children">
                        <a href="https://alesstec.com/#services">Servicios <i class="fas fa-chevron-down" aria-hidden="true"></i></a>
                        <ul class="alesstec-sub-menu">
                            <li><a href="https://alesstec.com/soluciones-de-videovigilancia/">Soluciones de Videovigilancia</a></li>
                            <li><a href="https://alesstec.com/soporte-ti/">Soporte TI</a></li>
                            <li><a href="https://alesstec.com/marketing-creativo-digital/">Marketing Creativo Digital</a></li>
                        </ul>
                    </li>
                    <li><a href="https://alesstec.com/#portfolio">Casos de Éxito</a></li>
                    <li><a href="https://alesstec.com/#contact">Contacto</a></li>
                </ul>

                <button type="button" class="alesstec-mobile-toggle" aria-label="Alternar menú" aria-expanded="false">
                    <span></span>
                </button>
            </nav>

            <div class="alesstec-header-cta">
                <a class="alesstec-cta-btn" href="https://wa.me/51986713925?text=Hola,%20quisiera%20información%20sobre%20sus%20servicios.%20Gracias." target="_blank" rel="noopener">Cotiza Aquí</a>
            </div>
        </div>
    </div>

    <nav class="alesstec-mobile-drawer" aria-label="Menú móvil" aria-hidden="true">
        <ul>
            <li><a href="https://alesstec.com/">Home</a></li>
            <li><a href="https://alesstec.com/#about">Nosotros</a></li>
            <li>
                <a href="https://alesstec.com/#services">Servicios</a>
                <ul>
                    <li><a href="https://alesstec.com/soluciones-de-videovigilancia/">Soluciones de Videovigilancia</a></li>
                    <li><a href="https://alesstec.com/soporte-ti/">Soporte TI</a></li>
                    <li><a href="https://alesstec.com/marketing-creativo-digital/">Marketing Creativo Digital</a></li>
                </ul>
            </li>
            <li><a href="https://alesstec.com/#portfolio">Casos de Éxito</a></li>
            <li><a href="https://alesstec.com/#contact">Contacto</a></li>
        </ul>
    </nav>
</header>
<script>
(function () {
    var header = document.getElementById('rs-header');
    if (!header) return;
    function onScroll() {
        header.classList.toggle('is-sticky', window.scrollY > 80);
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
