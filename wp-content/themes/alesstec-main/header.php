<?php if (!defined("ABSPATH")) exit; ?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo("charset"); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
<style>
  .alesstec-main-header { position:absolute; top:0; left:0; right:0; width:100%; z-index:999; font-family: "Inter", -apple-system, sans-serif; }
  .alesstec-main-topbar { background:transparent; color:#1e293b; font-size:13px; padding:9px 0; }
  .alesstec-main-topbar-in { max-width:1240px; margin:0 auto; padding:0 24px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; }
  .alesstec-main-topbar-left { display:flex; align-items:center; flex-wrap:wrap; gap:22px; }
  .alesstec-main-topbar-left span, .alesstec-main-topbar-left a { color:#334155; text-decoration:none; display:inline-flex; align-items:center; gap:7px; font-weight:500; }
  .alesstec-main-topbar-left i { color:#1534cc; font-size:13px; }
  .alesstec-main-topbar-right { display:flex; align-items:center; gap:16px; }
  .alesstec-main-topbar-right a { color:#1534cc; text-decoration:none; font-size:15px; }
  .alesstec-main-topbar-right a:hover { color:#fbc014; }

  .alesstec-main-navwrap { position:absolute; left:0; right:0; top:100%; padding:14px 20px 0; pointer-events:none; }
  .alesstec-main-nav { pointer-events:auto; max-width:1200px; margin:0 auto; padding:10px 22px; background:rgba(255,255,255,0.92); backdrop-filter:blur(10px); -webkit-backdrop-filter:blur(10px); border-radius:16px; box-shadow:0 10px 30px rgba(15,23,42,0.08); display:flex; align-items:center; justify-content:space-between; gap:20px; }
  .alesstec-main-nav img { height:42px; width:auto; display:block; }
  .alesstec-main-menu { list-style:none; margin:0; padding:0; display:flex; align-items:center; gap:28px; }
  .alesstec-main-menu > li { position:relative; }
  .alesstec-main-menu > li > a { color:#1534cc; font-weight:600; font-size:14.5px; text-decoration:none; padding:8px 0; display:inline-flex; align-items:center; gap:5px; }
  .alesstec-main-menu > li.is-gold > a, .alesstec-main-menu > li > a:hover { color:#fbc014; }
  .alesstec-main-submenu { display:none; position:absolute; top:100%; left:0; min-width:250px; background:#fff; border:1px solid #e2e8f0; border-radius:10px; box-shadow:0 12px 28px rgba(15,23,42,0.12); list-style:none; padding:8px 0; margin:0; z-index:1000; }
  .alesstec-main-menu > li:hover .alesstec-main-submenu { display:block; }
  .alesstec-main-submenu li a { display:block; padding:9px 16px; color:#1e293b; text-decoration:none; font-size:14px; font-weight:500; }
  .alesstec-main-submenu li a:hover { background:#f1f5f9; color:#1534cc; }

  .alesstec-main-cta { background:#1534cc; color:#ffffff !important; padding:6px 20px 6px 7px; border-radius:999px; font-weight:600; font-size:14px; text-decoration:none; white-space:nowrap; display:inline-flex; align-items:center; gap:10px; transition:background .2s; }
  .alesstec-main-cta:hover { background:#0f2699; }
  .alesstec-main-cta-ic { width:34px; height:34px; border-radius:50%; background:#fbc014; color:#ffffff; display:inline-flex; align-items:center; justify-content:center; font-size:16px; }
  @media (max-width: 991px) { .alesstec-main-topbar, .alesstec-main-menu { display:none; } .alesstec-main-navwrap { position:relative; padding:10px 14px; background:#fff; } }
</style>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<header id="rs-header" class="alesstec-main-header">
  <div class="alesstec-main-topbar elementor-element-4a955d22">
    <div class="alesstec-main-topbar-in">
      <div class="alesstec-main-topbar-left">
        <a href="mailto:ventas@alesstec.com"><i class="fas fa-envelope" aria-hidden="true"></i> ventas@alesstec.com</a>
        <span><i class="fas fa-map-marker-alt" aria-hidden="true"></i> Jr. Thomas Cochrane 3351 - SMP</span>
        <span><i class="fas fa-map-marker-alt" aria-hidden="true"></i> Jr. La Unidad 7954 – Los Olivos</span>
      </div>
      <div class="alesstec-main-topbar-right">
        <a href="https://www.facebook.com/profile.php?id=61572458327042" target="_blank" rel="noopener" aria-label="Facebook"><i class="fab fa-facebook-f"></i></a>
        <a href="https://www.instagram.com/aless.tec/" target="_blank" rel="noopener" aria-label="Instagram"><i class="fab fa-instagram"></i></a>
        <a href="https://www.linkedin.com/company/alesstec/" target="_blank" rel="noopener" aria-label="LinkedIn"><i class="fab fa-linkedin-in"></i></a>
      </div>
    </div>
  </div>
  <div class="alesstec-main-navwrap">
    <nav class="alesstec-main-nav">
      <a href="<?php echo esc_url(home_url("/")); ?>">
        <img src="https://alesstec.com/wp-content/uploads/2026/02/Logo.png" alt="Alesstec">
      </a>
      <ul class="alesstec-main-menu">
        <li class="is-gold"><a href="https://alesstec.com/">Home</a></li>
        <li><a href="https://alesstec.com/#about">Nosotros</a></li>
        <li class="is-gold">
          <a href="https://alesstec.com/#services">Servicios <span style="font-size:10px;">▾</span></a>
          <ul class="alesstec-main-submenu">
            <li><a href="https://alesstec.com/soluciones-de-videovigilancia/">Soluciones de Videovigilancia</a></li>
            <li><a href="https://alesstec.com/soporte-ti/">Soporte TI</a></li>
            <li><a href="https://alesstec.com/marketing-creativo-digital/">Marketing Creativo Digital</a></li>
          </ul>
        </li>
        <li><a href="https://alesstec.com/#portfolio">Casos de Éxito</a></li>
        <li><a href="https://alesstec.com/#contact">Contacto</a></li>
      </ul>
      <a class="alesstec-main-cta" href="https://wa.me/51986713925?text=Hola,%20quisiera%20informaci%C3%B3n%20sobre%20sus%20servicios.%20Gracias." target="_blank" rel="noopener">
        <span class="alesstec-main-cta-ic"><i class="fab fa-whatsapp"></i></span>
        <span>Cotiza Aquí</span>
      </a>
    </nav>
  </div>
</header>
