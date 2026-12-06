<?php
/**
 * Preview Footer heredado de https://alesstec.com/
 * (Se sobrescribe automáticamente si Elementor Theme Builder define ubicación 'footer').
 */
if (!defined('ABSPATH')) {
    exit;
}
?>
<footer itemtype="https://schema.org/WPFooter" itemscope="itemscope" id="colophon" role="contentinfo" class="alesstec-home-footer">
    <div class="alesstec-footer-shell">
        <div class="alesstec-footer-card">
            <div class="alesstec-footer-col alesstec-footer-brand">
                <a href="https://alesstec.com">
                    <img src="https://alesstec.com/wp-content/uploads/2026/02/Logo_alt.png" alt="Alesstec">
                </a>
                <div class="alesstec-footer-pills">
                    <a href="https://www.facebook.com/profile.php?id=61572458327042" target="_blank" rel="noopener"><i class="fab fa-facebook-f" aria-hidden="true"></i><span>Facebook</span></a>
                    <a href="https://www.instagram.com/aless.tec/" target="_blank" rel="noopener"><i class="fab fa-instagram" aria-hidden="true"></i><span>Instagram</span></a>
                    <a href="https://www.linkedin.com/company/alesstec/" target="_blank" rel="noopener"><i class="fab fa-linkedin-in" aria-hidden="true"></i><span>LinkedIn</span></a>
                </div>
            </div>

            <div class="alesstec-footer-col">
                <h4>Servicios</h4>
                <ul class="alesstec-footer-links">
                    <li><a href="https://alesstec.com/mantenimiento-de-computadoras-para-empresas/">Mantenimiento de Computadoras</a></li>
                    <li><a href="https://alesstec.com/soporte-ti/mantenimiento-de-servidores/">Mantenimiento de Servidores</a></li>
                    <li><a href="https://alesstec.com/soporte-ti/mantenimiento-laptops-empresas/">Mantenimiento de laptops</a></li>
                    <li><a href="https://alesstec.com/soporte-ti/mantenimiento-de-impresoras/">Mantenimiento de impresoras</a></li>
                    <li><a href="https://alesstec.com/instalacion-de-redes-y-cableado-estructurado/">Cableado Estructurado de Redes</a></li>
                    <li><a href="https://alesstec.com/mantenimiento-de-camaras-de-seguridad/">Mantenimiento de Cámaras de Seguridad</a></li>
                </ul>
            </div>

            <div class="alesstec-footer-col">
                <h4>Contáctanos</h4>
                <div class="alesstec-footer-info-block">
                    <span class="info-label">Nuestras Oficinas</span>
                    <p>Jr. Thomas Cochrane 335 – SMP<br>Jr. La Unidad 7954 – Los Olivos</p>
                </div>
                <div class="alesstec-footer-info-block">
                    <span class="info-label">Llámanos ahora</span>
                    <p><a href="tel:+51986713925">986 713 925</a><br><a href="tel:+51989704603">989 704 603</a></p>
                </div>
            </div>

            <div class="alesstec-footer-col">
                <h4>Contáctanos</h4>
                <p class="alesstec-newsletter-desc">Suscríbete a nuestro boletín semanal y recibe las últimas novedades.</p>
                <form class="alesstec-newsletter-form" onsubmit="event.preventDefault(); this.reset();">
                    <div class="alesstec-newsletter-row">
                        <input type="email" placeholder="Tu correo electrónico" required>
                        <button type="submit" aria-label="Suscribirse"><i class="fas fa-paper-plane" aria-hidden="true"></i></button>
                    </div>
                    <label class="alesstec-newsletter-check">
                        <input type="checkbox" required>
                        <span>Acepto las <a href="#">Políticas de Privacidad.</a></span>
                    </label>
                </form>
            </div>
        </div>

        <div class="alesstec-footer-legal">
            <a href="#">Libro de Reclamaciones</a>
            <span>© 2026</span>
            <a href="#">Políticas de Privacidad</a>
        </div>
    </div>
</footer>
