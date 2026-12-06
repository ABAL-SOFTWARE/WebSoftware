(function () {
  var VERT_SRC = [
    'attribute vec2 a_pos;',
    'varying vec2 v_uv;',
    'void main() {',
    '  v_uv = a_pos * 0.5 + 0.5;',
    '  gl_Position = vec4(a_pos, 0.0, 1.0);',
    '}'
  ].join('\n');

  // Shader WebGL Raymarched 3D: Cubo 7x7x7 de sub-cubos biselados deformándose con onda horizontal + iluminación de estudio + AO
  var FRAG_SRC = [
    'precision highp float;',
    'varying vec2 v_uv;',
    'uniform vec2 u_res;',
    'uniform float u_time;',
    'uniform vec2 u_mouse;',
    '',
    'mat2 rot(float a) {',
    '  float s = sin(a), c = cos(a);',
    '  return mat2(c, -s, s, c);',
    '}',
    '',
    'float sdRoundBox(vec3 p, vec3 b, float r) {',
    '  vec3 q = abs(p) - b;',
    '  return length(max(q, 0.0)) + min(max(q.x, max(q.y, q.z)), 0.0) - r;',
    '}',
    '',
    '// Devuelve vec2(distancia, factorShrink 0..1)',
    'vec2 mapCube(vec3 p) {',
    '  // Rotación 3D elegante en bucle suave + seguimiento del cursor',
    '  float t = u_time;',
    '  p.xz *= rot(t * 0.34 + u_mouse.x * 0.45);',
    '  p.xy *= rot(sin(t * 0.45) * 0.32 + u_mouse.y * 0.32);',
    '  p.yz *= rot(0.35 + cos(t * 0.38) * 0.22);',
    '',
    '  // Caja delimitadora rápida para saltar el espacio vacío',
    '  float bound = sdRoundBox(p, vec3(1.68), 0.05);',
    '  if (bound > 0.35) {',
    '    return vec2(bound, 0.0);',
    '  }',
    '',
    '  // Repetición de dominio 7x7x7 (índices -3..+3)',
    '  float spacing = 0.42;',
    '  vec3 id = clamp(floor(p / spacing + 0.5), -3.0, 3.0);',
    '  vec3 q = p - id * spacing;',
    '',
    '  // Onda horizontal + leve cascada diagonal barriendo el cubo (como el video)',
    '  float wavePhase = id.x * 0.58 - id.y * 0.14 + id.z * 0.08 - t * 1.55;',
    '  float w = 0.5 + 0.5 * cos(wavePhase);',
    '',
    '  // Perfil nítido: cresta sólida (1.0), transición suave y valle con cubitos diminutos (0.14)',
    '  float scale = smoothstep(0.08, 0.78, w);',
    '  float shrink = 1.0 - scale;',
    '',
    '  // Ligero desplazamiento horizontal en los cubitos encogidos',
    '  q.x -= sin(wavePhase) * shrink * 0.055;',
    '',
    '  // Sub-cubo con bordes biselados reales (brillan con la luz de estudio)',
    '  float halfSize = mix(0.032, 0.172, scale);',
    '  float bevel = mix(0.008, 0.024, scale);',
    '  float d = sdRoundBox(q, vec3(halfSize), bevel);',
    '',
    '  return vec2(d, shrink);',
    '}',
    '',
    'vec3 calcNormal(vec3 p) {',
    '  vec2 e = vec2(0.0022, 0.0);',
    '  return normalize(vec3(',
    '    mapCube(p + e.xyy).x - mapCube(p - e.xyy).x,',
    '    mapCube(p + e.yxy).x - mapCube(p - e.yxy).x,',
    '    mapCube(p + e.yyx).x - mapCube(p - e.yyx).x',
    '  ));',
    '}',
    '',
    '// Oclusión ambiental suave en las rendijas entre cubos (look Cinema4D / Blender)',
    'float calcAO(vec3 pos, vec3 nor) {',
    '  float occ = 0.0;',
    '  float sca = 1.0;',
    '  for (int i = 0; i < 4; i++) {',
    '    float h = 0.04 + 0.11 * float(i);',
    '    float d = mapCube(pos + h * nor).x;',
    '    occ += (h - d) * sca;',
    '    sca *= 0.72;',
    '  }',
    '  return clamp(1.0 - 2.4 * occ, 0.18, 1.0);',
    '}',
    '',
    'void main() {',
    '  vec2 uv = (gl_FragCoord.xy - 0.5 * u_res) / min(u_res.x, u_res.y);',
    '',
    '  // Paleta corporativa Alesstec',
    '  vec3 colRoyal = vec3(0.082, 0.204, 0.800);',
    '  vec3 colElec  = vec3(0.180, 0.540, 1.000);',
    '  vec3 colCyan  = vec3(0.680, 0.930, 1.000);',
    '  vec3 colGold  = vec3(0.988, 0.765, 0.141);',
    '',
    '  // Fondo oscuro profundo con halo sutil Alesstec detrás del cubo',
    '  float r2 = dot(uv, uv);',
    '  vec3 col = vec3(0.006, 0.012, 0.036);',
    '  col += colRoyal * exp(-r2 * 3.4) * 0.42;',
    '  col += colElec * exp(-r2 * 8.0) * 0.16;',
    '',
    '  // Cámara 3D',
    '  vec3 ro = vec3(0.0, 0.0, 5.15);',
    '  vec3 rd = normalize(vec3(uv, -1.65));',
    '',
    '  float t = 0.0;',
    '  float minD = 10.0;',
    '  float hitShrink = 0.0;',
    '  bool hit = false;',
    '',
    '  for (int i = 0; i < 96; i++) {',
    '    vec3 p = ro + rd * t;',
    '    vec2 res = mapCube(p);',
    '    minD = min(minD, res.x);',
    '    if (res.x < 0.002) {',
    '      hit = true;',
    '      hitShrink = res.y;',
    '      break;',
    '    }',
    '    // Paso conservador dentro del volumen para evitar artefactos en bordes de celda',
    '    t += max(res.x * 0.52, 0.004);',
    '    if (t > 9.5) break;',
    '  }',
    '',
    '  // Brillo volumétrico suave rodeando el cubo',
    '  col += mix(colRoyal, colElec, 0.55) * exp(-minD * 5.2) * 0.32;',
    '',
    '  if (hit) {',
    '    vec3 p = ro + rd * t;',
    '    vec3 n = calcNormal(p);',
    '    vec3 v = -rd;',
    '    float ao = calcAO(p, n);',
    '',
    '    // Iluminación de estudio de 3 puntos',
    '    vec3 l1 = normalize(vec3(0.60 + u_mouse.x * 0.35, 0.80 - u_mouse.y * 0.35, 0.75));',
    '    vec3 l2 = normalize(vec3(-0.75, -0.35, 0.55));',
    '    vec3 l3 = normalize(vec3(0.35, -0.85, -0.35));',
    '',
    '    float diff1 = max(dot(n, l1), 0.0);',
    '    float diff2 = max(dot(n, l2), 0.0);',
    '    float spec1 = pow(max(dot(reflect(-l1, n), v), 0.0), 36.0);',
    '    float spec3 = pow(max(dot(reflect(-l3, n), v), 0.0), 16.0);',
    '    float fresnel = pow(1.0 - max(dot(n, v), 0.0), 3.0);',
    '',
    '    // Color del material: azul real sólido -> azul eléctrico -> cyan luminoso / destello dorado al encogerse',
    '    vec3 matCol = mix(colRoyal, colElec, smoothstep(0.0, 0.55, hitShrink));',
    '    matCol = mix(matCol, colCyan, smoothstep(0.45, 1.0, hitShrink));',
    '',
    '    // Destello dorado sutil en las crestas de máxima deformación',
    '    float goldMask = smoothstep(0.72, 0.98, hitShrink) * (0.5 + 0.5 * sin(p.y * 6.0 + u_time * 2.0));',
    '    matCol = mix(matCol, colGold, goldMask * 0.55);',
    '',
    '    vec3 lit = matCol * (0.34 + 0.85 * diff1 + 0.32 * diff2) * ao;',
    '    // Auto-luminosidad en los cubitos encogidos de la onda',
    '    lit += mix(colElec, colCyan, 0.6) * hitShrink * 0.42;',
    '    // Reflejos especulares en los biseles + borde Fresnel',
    '    lit += vec3(0.85, 0.95, 1.0) * spec1 * 0.95;',
    '    lit += colGold * spec3 * 0.45;',
    '    lit += mix(colElec, colGold, 0.25) * fresnel * 0.85 * ao;',
    '',
    '    col = lit;',
    '  }',
    '',
    '  // Tone mapping cinematográfico + viñeta suave',
    '  col = col / (col + vec3(0.82));',
    '  col = pow(col, vec3(0.92));',
    '  float vig = 1.0 - r2 * 0.34;',
    '  col *= clamp(vig, 0.45, 1.0);',
    '',
    '  gl_FragColor = vec4(col, 1.0);',
    '}'
  ].join('\n');

  function compileShader(gl, type, src) {
    var sh = gl.createShader(type);
    gl.shaderSource(sh, src);
    gl.compileShader(sh);
    if (!gl.getShaderParameter(sh, gl.COMPILE_STATUS)) {
      gl.deleteShader(sh);
      return null;
    }
    return sh;
  }

  function initHeroWebGL(canvas) {
    if (!canvas || canvas.dataset.initialized === '1') {
      return;
    }
    canvas.dataset.initialized = '1';

    var gl = canvas.getContext('webgl', { antialias: true, alpha: false, powerPreference: 'high-performance' })
          || canvas.getContext('experimental-webgl');

    if (!gl) {
      canvas.style.background = 'radial-gradient(circle at 50% 48%, #1534cc 0%, #051136 48%, #020614 100%)';
      return;
    }

    var vs = compileShader(gl, gl.VERTEX_SHADER, VERT_SRC);
    var fs = compileShader(gl, gl.FRAGMENT_SHADER, FRAG_SRC);
    if (!vs || !fs) return;

    var prog = gl.createProgram();
    gl.attachShader(prog, vs);
    gl.attachShader(prog, fs);
    gl.linkProgram(prog);
    if (!gl.getProgramParameter(prog, gl.LINK_STATUS)) return;
    gl.useProgram(prog);

    var buf = gl.createBuffer();
    gl.bindBuffer(gl.ARRAY_BUFFER, buf);
    gl.bufferData(gl.ARRAY_BUFFER, new Float32Array([-1, -1, 1, -1, -1, 1, 1, 1]), gl.STATIC_DRAW);

    var posLoc = gl.getAttribLocation(prog, 'a_pos');
    gl.enableVertexAttribArray(posLoc);
    gl.vertexAttribPointer(posLoc, 2, gl.FLOAT, false, 0, 0);

    var uRes   = gl.getUniformLocation(prog, 'u_res');
    var uTime  = gl.getUniformLocation(prog, 'u_time');
    var uMouse = gl.getUniformLocation(prog, 'u_mouse');

    var parent = canvas.parentElement;
    var targetMouseX = 0;
    var targetMouseY = 0;
    var mouseX = 0;
    var mouseY = 0;

    window.addEventListener('pointermove', function (e) {
      targetMouseX = (e.clientX / Math.max(1, window.innerWidth) - 0.5) * 2;
      targetMouseY = (e.clientY / Math.max(1, window.innerHeight) - 0.5) * 2;
    }, { passive: true });

    function resize() {
      var w = (parent && parent.clientWidth) || window.innerWidth || 1280;
      var h = (parent && parent.clientHeight) || window.innerHeight || 760;
      if (w <= 0 || h <= 0) return;
      var dpr = Math.min(window.devicePixelRatio || 1, 1.5);
      canvas.width = Math.round(w * dpr);
      canvas.height = Math.round(h * dpr);
      gl.viewport(0, 0, canvas.width, canvas.height);
    }

    resize();
    if (window.ResizeObserver && parent) {
      new ResizeObserver(resize).observe(parent);
    } else {
      window.addEventListener('resize', resize);
    }

    var reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var isVisible = true;
    var rafId = null;
    var start = null;

    if (window.IntersectionObserver) {
      new IntersectionObserver(function (entries) {
        var entry = entries[0];
        if (!entry) return;
        isVisible = entry.isIntersecting || entry.boundingClientRect.height === 0;
        if (isVisible && !reducedMotion && !rafId) {
          rafId = requestAnimationFrame(animate);
        }
      }, { threshold: 0.01 }).observe(canvas);
    }

    document.addEventListener('visibilitychange', function () {
      if (!document.hidden && isVisible && !reducedMotion && !rafId) {
        rafId = requestAnimationFrame(animate);
      }
    });

    function render(t) {
      mouseX += (targetMouseX - mouseX) * 0.05;
      mouseY += (targetMouseY - mouseY) * 0.05;
      gl.uniform2f(uRes, canvas.width, canvas.height);
      gl.uniform1f(uTime, t);
      gl.uniform2f(uMouse, mouseX, mouseY);
      gl.drawArrays(gl.TRIANGLE_STRIP, 0, 4);
    }

    function animate(now) {
      if (!isVisible || document.hidden) {
        rafId = null;
        return;
      }
      if (start === null) start = now;
      render((now - start) * 0.001 + 1.5);
      rafId = requestAnimationFrame(animate);
    }

    render(1.5);
    if (!reducedMotion) {
      rafId = requestAnimationFrame(animate);
    }
  }

  function boot() {
    var nodes = document.querySelectorAll('.alesstec-hero-3d-canvas[data-hero-3d]');
    for (var i = 0; i < nodes.length; i++) {
      initHeroWebGL(nodes[i]);
    }
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot);
  } else {
    boot();
  }

  // Re-inicializar si Elementor re-renderiza el widget en vivo dentro del editor
  window.addEventListener('elementor/frontend/init', function () {
    if (window.elementorFrontend && window.elementorFrontend.hooks) {
      window.elementorFrontend.hooks.addAction('frontend/element_ready/softro_hero.default', function ($scope) {
        var canvas = $scope && $scope[0] ? $scope[0].querySelector('.alesstec-hero-3d-canvas[data-hero-3d]') : null;
        if (canvas) {
          initHeroWebGL(canvas);
        }
      });
    }
  });
})();
