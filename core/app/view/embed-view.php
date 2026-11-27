<?php
// embed-view.php
// Visor para plataformas del ecosistema tecnologico

if (!isset($_SESSION["user_id"])) {
    Core::redir("./");
}

$app = isset($_GET["app"]) ? trim($_GET["app"]) : "superset";

$apps_config = [
    "superset" => [
        "id"                 => "superset",
        "title"              => "Superset",
        "tagline"            => "Psicofarma BI",
        "desc"               => "Plataforma de Business Intelligence, dashboards y metricas operativas",
        "url"                => "https://bi.psicofarma.tech/welcome/",
        "icon"               => "cil-chart-line",
        "icon_color"         => "#0284c7",
        "badge_bg"           => "#e0f2fe",
        "badge_color"        => "#0369a1",
        "border_color"       => "#38bdf8",
        "frame_restricted"   => false,
        "security_reason"    => ""
    ],
    "agentplatform" => [
        "id"                 => "agentplatform",
        "title"              => "Agent Platform",
        "tagline"            => "NeolChat",
        "desc"               => "Ecosistema de agentes inteligentes, automatizaciones y asistencia conversacional",
        "url"                => "https://www.extenciones.psicofarma.tech/neolchat/",
        "icon"               => "cil-speech",
        "icon_color"         => "#7c3aed",
        "badge_bg"           => "#f3e8ff",
        "badge_color"        => "#6b21a8",
        "border_color"       => "#c084fc",
        "frame_restricted"   => false,
        "security_reason"    => ""
    ],
    "whatsappapi" => [
        "id"                 => "whatsappapi",
        "title"              => "WhatsApp API",
        "tagline"            => "Gateway & Notificaciones",
        "desc"               => "Servicios de mensajeria empresarial, gestion de plantillas y webhooks",
        "url"                => "https://www.extenciones.psicofarma.tech/",
        "icon"               => "cil-paper-plane",
        "icon_color"         => "#059669",
        "badge_bg"           => "#d1fae5",
        "badge_color"        => "#065f46",
        "border_color"       => "#34d399",
        "frame_restricted"   => false,
        "security_reason"    => ""
    ],
    "deepseek" => [
        "id"                 => "deepseek",
        "title"              => "DeepSeek Platform",
        "tagline"            => "Consumo & Tokens",
        "desc"               => "Monitoreo de saldo de API, consumo de tokens, llaves de acceso y metricas de modelos",
        "url"                => "https://platform.deepseek.com/usage",
        "icon"               => "cil-code",
        "icon_color"         => "#2563eb",
        "badge_bg"           => "#eff6ff",
        "badge_color"        => "#1d4ed8",
        "border_color"       => "#60a5fa",
        "frame_restricted"   => true,
        "security_reason"    => "DeepSeek Platform implementa proteccion perimetral Cloudflare y directivas de cabecera de seguridad (X-Frame-Options / frame-ancestors) que impiden a los navegadores web incrustar la consola dentro de marcos en origenes cruzados o entornos locales."
    ],
    "n8n" => [
        "id"                 => "n8n",
        "title"              => "n8n Workflows",
        "tagline"            => "Automatizacion Neolpharma",
        "desc"               => "Orquestacion de flujos de trabajo, pipelines, integracion de agentes y webhooks empresariales",
        "url"                => "https://neolpharma.app.n8n.cloud/home/workflows",
        "icon"               => "cil-sitemap",
        "icon_color"         => "#ea580c",
        "badge_bg"           => "#ffedd5",
        "badge_color"        => "#c2410c",
        "border_color"       => "#fb923c",
        "frame_restricted"   => true,
        "security_reason"    => "La instancia cloud de n8n Neolpharma envia la cabecera de seguridad estricta 'X-Frame-Options: SAMEORIGIN' y 'Content-Security-Policy: frame-ancestors self'. Por estandar de ciberseguridad, los navegadores rechazan renderizarla dentro de un marco ajeno para prevenir tecnicas de clickjacking."
    ],
    "cloudflare" => [
        "id"                 => "cloudflare",
        "title"              => "Cloudflare",
        "tagline"            => "DNS, CDN & Seguridad",
        "desc"               => "Panel de administracion perimetral, gestion de zonas DNS, reglas WAF, SSL y rendimiento web",
        "url"                => "https://dash.cloudflare.com/",
        "icon"               => "cil-cloud",
        "icon_color"         => "#f38020",
        "badge_bg"           => "#fff7ed",
        "badge_color"        => "#c2410c",
        "border_color"       => "#fdba74",
        "frame_restricted"   => true,
        "security_reason"    => "Cloudflare aplica de forma estricta X-Frame-Options: DENY y directivas CSP que impiden la incrustacion de su consola en cualquier marco ajeno para proteger la seguridad de zonas y certificados."
    ]
];

if (!isset($apps_config[$app])) {
    $app = "superset";
}

$current_app = $apps_config[$app];
?>

<div class="container-fluid px-0 px-md-2 py-1">
  
  <!-- Barra Superior de Control de Plataformas -->
  <div class="card mb-3 shadow-sm border-0" style="border-radius: 12px; background-color: #ffffff; border: 1.5px solid #cbd5e1 !important;">
    <div class="card-body py-2 px-3">
      <div class="d-flex justify-content-between align-items-center flex-wrap" style="gap: 12px;">
        
        <!-- Identificacion de la Plataforma -->
        <div class="d-flex align-items-center">
          <div class="mr-3 d-flex align-items-center justify-content-center flex-shrink-0" 
               style="width: 42px; height: 42px; border-radius: 10px; background-color: <?php echo $current_app['badge_bg']; ?>; border: 1.5px solid <?php echo $current_app['border_color']; ?>;">
            <svg class="c-icon" style="width: 22px; height: 22px; color: <?php echo $current_app['icon_color']; ?>;">
              <use xlink:href="vendors/@coreui/icons/svg/free.svg#<?php echo $current_app['icon']; ?>"></use>
            </svg>
          </div>
          <div>
            <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
              <h4 class="font-weight-bold mb-0" style="color: #0f172a; font-size: 1.15rem; letter-spacing: -0.01em;">
                <?php echo htmlspecialchars($current_app['title']); ?>
              </h4>
              <span class="badge" style="background-color: <?php echo $current_app['badge_bg']; ?>; color: <?php echo $current_app['badge_color']; ?>; font-weight: 700; font-size: 0.72rem; border-radius: 6px; padding: 4px 8px;">
                <?php echo htmlspecialchars($current_app['tagline']); ?>
              </span>
              <span class="badge badge-light border text-success font-weight-bold d-none d-sm-inline" style="font-size: 0.72rem; border-color: #bbf7d0 !important; background-color: #f0fdf4; color: #15803d !important;">
                En Linea
              </span>
            </div>
            <small class="text-muted d-block text-truncate" style="font-size: 0.78rem; max-width: 540px;">
              <?php echo htmlspecialchars($current_app['desc']); ?>
            </small>
          </div>
        </div>

        <!-- Acciones y Selector de Plataforma -->
        <div class="d-flex align-items-center flex-wrap" style="gap: 8px;">
          <!-- Selector rapido de plataformas embebidas -->
          <div class="btn-group btn-group-sm mr-2" role="group">
            <a href="./?view=embed&app=superset" class="btn <?php echo ($app == 'superset') ? 'btn-primary font-weight-bold' : 'btn-outline-secondary'; ?>" style="font-size: 0.78rem;">
              Superset BI
            </a>
            <a href="./?view=embed&app=agentplatform" class="btn <?php echo ($app == 'agentplatform') ? 'btn-primary font-weight-bold' : 'btn-outline-secondary'; ?>" style="font-size: 0.78rem;">
              Agent Platform
            </a>
            <a href="./?view=embed&app=whatsappapi" class="btn <?php echo ($app == 'whatsappapi') ? 'btn-primary font-weight-bold' : 'btn-outline-secondary'; ?>" style="font-size: 0.78rem;">
              WhatsApp API
            </a>
          </div>

          <!-- Boton Ventana de App -->
          <button type="button" class="btn btn-primary btn-sm font-weight-bold d-flex align-items-center" onclick="launchAppWindow('<?php echo htmlspecialchars($current_app['url']); ?>', '<?php echo htmlspecialchars($current_app['title']); ?>')" style="border-radius: 6px; font-size: 0.8rem; gap: 5px; box-shadow: 0 1px 3px rgba(37,99,235,0.2);">
            <svg class="c-icon" style="width: 13px; height: 13px;">
              <use xlink:href="vendors/@coreui/icons/svg/free.svg#cil-laptop"></use>
            </svg>
            <span>Ventana de App</span>
          </button>

          <!-- Boton Abrir Pestana Externa -->
          <a href="<?php echo htmlspecialchars($current_app['url']); ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline-secondary btn-sm font-weight-bold d-flex align-items-center" style="border: 1.5px solid #cbd5e1; border-radius: 6px; font-size: 0.8rem; gap: 5px;" title="Abrir en pestana independiente">
            <svg class="c-icon" style="width: 13px; height: 13px;">
              <use xlink:href="vendors/@coreui/icons/svg/free.svg#cil-external-link"></use>
            </svg>
            <span>Abrir en Pestana</span>
          </a>

          <?php if (!$current_app['frame_restricted']): ?>
            <!-- Boton Recargar Marco -->
            <button type="button" class="btn btn-outline-secondary btn-sm font-weight-bold d-flex align-items-center" id="btnReloadEmbed" style="border: 1.5px solid #cbd5e1; border-radius: 6px; font-size: 0.8rem; gap: 4px;" title="Recargar plataforma">
              <svg class="c-icon" style="width: 14px; height: 14px;">
                <use xlink:href="vendors/@coreui/icons/svg/free.svg#cil-reload"></use>
              </svg>
              <span class="d-none d-lg-inline">Recargar</span>
            </button>

            <!-- Boton Pantalla Completa -->
            <button type="button" class="btn btn-outline-secondary btn-sm font-weight-bold d-flex align-items-center" id="btnFullscreenEmbed" style="border: 1.5px solid #cbd5e1; border-radius: 6px; font-size: 0.8rem; gap: 4px;" title="Pantalla completa">
              <svg class="c-icon" style="width: 14px; height: 14px;">
                <use xlink:href="vendors/@coreui/icons/svg/free.svg#cil-fullscreen"></use>
              </svg>
              <span class="d-none d-lg-inline">Maximizar</span>
            </button>
          <?php endif; ?>
        </div>

      </div>
    </div>
  </div>

  <!-- Contenedor Principal de la Plataforma -->
  <div id="embedFrameContainer" class="card shadow-sm border-0 position-relative" style="border-radius: 12px; overflow: hidden; border: 1.5px solid #cbd5e1 !important; height: calc(100vh - 185px); min-height: 720px; background-color: #ffffff;">
    
    <?php if ($current_app['frame_restricted']): ?>
      <!-- Panel de Lanzamiento para n8n y DeepSeek -->
      <div id="restrictedPlatformHub" class="d-flex flex-column align-items-center justify-content-center p-4 text-center h-100" style="background: radial-gradient(circle at 50% 30%, #f8fafc 0%, #edf2f7 100%);">
        
        <div class="card shadow border-0 p-4 p-md-5" style="max-width: 760px; width: 100%; border-radius: 16px; background: #ffffff; border: 1.5px solid #cbd5e1 !important;">
          
          <!-- Icono de la Plataforma -->
          <div class="d-inline-flex align-items-center justify-content-center mx-auto mb-3" 
               style="width: 72px; height: 72px; border-radius: 18px; background-color: <?php echo $current_app['badge_bg']; ?>; border: 2px solid <?php echo $current_app['border_color']; ?>; box-shadow: 0 8px 16px rgba(15,23,42,0.06);">
            <svg class="c-icon" style="width: 36px; height: 36px; color: <?php echo $current_app['icon_color']; ?>;">
              <use xlink:href="vendors/@coreui/icons/svg/free.svg#<?php echo $current_app['icon']; ?>"></use>
            </svg>
          </div>

          <!-- Titulo y Detalle -->
          <h3 class="font-weight-bold mb-2" style="color: #0f172a; letter-spacing: -0.02em;">
            <?php echo htmlspecialchars($current_app['title']); ?>
          </h3>
          <p class="text-muted mb-3" style="font-size: 0.95rem; max-width: 600px; margin: 0 auto;">
            <?php echo htmlspecialchars($current_app['desc']); ?>
          </p>

          <!-- Indicador de URL Oficial -->
          <div class="mb-4">
            <span class="badge px-3 py-2" style="background-color: #f1f5f9; color: #334155; font-family: monospace; font-size: 0.85rem; border: 1px solid #cbd5e1; border-radius: 8px;">
              <?php echo htmlspecialchars($current_app['url']); ?>
            </span>
          </div>

          <!-- Tarjeta Informativa de Seguridad del Proveedor -->
          <div class="alert text-left mb-4 p-3" style="background-color: #f8fafc; border: 1.5px solid #e2e8f0; border-left: 4px solid <?php echo $current_app['icon_color']; ?>; border-radius: 10px;">
            <div class="d-flex align-items-start">
              <svg class="c-icon mr-2 flex-shrink-0 mt-1" style="width: 18px; height: 18px; color: <?php echo $current_app['icon_color']; ?>;">
                <use xlink:href="vendors/@coreui/icons/svg/free.svg#cil-lock-locked"></use>
              </svg>
              <div>
                <div class="font-weight-bold" style="font-size: 0.88rem; color: #0f172a;">
                  Politica de Seguridad Oficial (SAMEORIGIN / Proteccion Web)
                </div>
                <div class="text-muted mt-1" style="font-size: 0.82rem; line-height: 1.45;">
                  <?php echo htmlspecialchars($current_app['security_reason']); ?>
                  Para garantizar la autenticacion activa y prevenir bloqueos del navegador en local, utilice el <strong>Modo Ventana de Aplicacion</strong>.
                </div>
              </div>
            </div>
          </div>

          <!-- Botones Principales de Accion -->
          <div class="d-flex flex-column flex-sm-row justify-content-center align-items-center" style="gap: 14px;">
            <!-- Boton Primario: Ventana Dedicada -->
            <button type="button" class="btn btn-primary btn-lg font-weight-bold px-4 py-2 d-flex align-items-center justify-content-center" 
                    onclick="launchAppWindow('<?php echo htmlspecialchars($current_app['url']); ?>', '<?php echo htmlspecialchars($current_app['title']); ?>')" 
                    style="border-radius: 10px; font-size: 0.95rem; gap: 8px; box-shadow: 0 4px 12px rgba(37,99,235,0.25); min-width: 250px;">
              <svg class="c-icon" style="width: 18px; height: 18px;">
                <use xlink:href="vendors/@coreui/icons/svg/free.svg#cil-laptop"></use>
              </svg>
              <span>Abrir en Ventana de App</span>
            </button>

            <!-- Boton Secundario: Nueva Pestana -->
            <a href="<?php echo htmlspecialchars($current_app['url']); ?>" target="_blank" rel="noopener noreferrer" 
               class="btn btn-outline-dark btn-lg font-weight-bold px-4 py-2 d-flex align-items-center justify-content-center" 
               style="border-radius: 10px; font-size: 0.95rem; border: 1.5px solid #cbd5e1; gap: 8px; min-width: 220px; background-color: #ffffff;">
              <svg class="c-icon" style="width: 18px; height: 18px;">
                <use xlink:href="vendors/@coreui/icons/svg/free.svg#cil-external-link"></use>
              </svg>
              <span>Abrir en Pestana</span>
            </a>
          </div>

          <!-- Opcion Auto-abrir -->
          <div class="mt-4 pt-3 border-top d-flex flex-column align-items-center" style="gap: 10px;">
            <div class="form-check">
              <input class="form-check-input" type="checkbox" id="chkAutoOpenApp" style="cursor: pointer;">
              <label class="form-check-label text-muted small" for="chkAutoOpenApp" style="cursor: pointer; font-size: 0.8rem;">
                Abrir automaticamente en ventana de aplicacion al seleccionar esta plataforma
              </label>
            </div>
          </div>

        </div>

      </div>

    <?php else: ?>
      <!-- Barra Delgada de Progreso Superior (No bloqueante, desaparece en menos de 1 segundo) -->
      <div id="platformProgressBar" style="position: absolute; top: 0; left: 0; right: 0; height: 3px; z-index: 5; background: linear-gradient(90deg, #3b82f6, #06b6d4, #10b981); width: 100%; transition: opacity 0.4s ease;"></div>

      <!-- Marco Directo con la Plataforma Externa -->
      <iframe id="mainPlatformIframe" 
              src="<?php echo htmlspecialchars($current_app['url']); ?>" 
              style="width: 100%; height: 100%; border: none; display: block;" 
              allow="camera; microphone; clipboard-read; clipboard-write; fullscreen"
              onload="var b=document.getElementById('platformProgressBar'); if(b) b.style.opacity='0';">
      </iframe>
    <?php endif; ?>

  </div>

</div>

<script>
// Lanzador de Ventana de Aplicacion Standalone (Bypasses SAMEORIGIN & CSP frame-ancestors)
function launchAppWindow(url, title) {
  var width = 1380;
  var height = 880;
  var left = Math.max(0, Math.floor((screen.width - width) / 2));
  var top = Math.max(0, Math.floor((screen.height - height) / 2));
  var windowFeatures = 'width=' + width + ',height=' + height + ',top=' + top + ',left=' + left + ',scrollbars=yes,resizable=yes,status=no,toolbar=no,menubar=no,location=yes';
  var windowName = 'app_win_' + title.replace(/[^a-zA-Z0-9]/g, '_');
  
  var appWindow = window.open(url, windowName, windowFeatures);
  if (appWindow) {
    appWindow.focus();
  } else {
    window.open(url, '_blank');
  }
}

$(document).ready(function() {
  var container = document.getElementById('embedFrameContainer');
  var currentAppId = "<?php echo $current_app['id']; ?>";
  var isRestricted = <?php echo $current_app['frame_restricted'] ? 'true' : 'false'; ?>;
  var targetUrl = "<?php echo $current_app['url']; ?>";
  var targetTitle = "<?php echo $current_app['title']; ?>";

  // Gestion de checkbox auto-abrir para plataformas restringidas
  if (isRestricted) {
    var storageKey = 'ia_ticket_auto_open_' + currentAppId;
    var autoOpenSetting = localStorage.getItem(storageKey);
    var chk = document.getElementById('chkAutoOpenApp');
    if (chk) {
      if (autoOpenSetting === 'true') {
        chk.checked = true;
        setTimeout(function() {
          launchAppWindow(targetUrl, targetTitle);
        }, 300);
      }
      chk.addEventListener('change', function() {
        localStorage.setItem(storageKey, this.checked ? 'true' : 'false');
      });
    }
  } else {
    // Para plataformas directas, desvanecer la barra de progreso rapidamente
    var progressBar = document.getElementById('platformProgressBar');
    setTimeout(function() {
      if (progressBar) {
        progressBar.style.opacity = '0';
      }
    }, 1000);
  }

  // Recargar plataforma directa
  $('#btnReloadEmbed').on('click', function() {
    var iframe = document.getElementById('mainPlatformIframe');
    var progressBar = document.getElementById('platformProgressBar');
    if (iframe && iframe.src) {
      if (progressBar) {
        progressBar.style.opacity = '1';
        setTimeout(function() { progressBar.style.opacity = '0'; }, 1000);
      }
      iframe.src = iframe.src;
    }
  });

  // Alternar pantalla completa
  $('#btnFullscreenEmbed').on('click', function() {
    if (!document.fullscreenElement) {
      if (container.requestFullscreen) {
        container.requestFullscreen();
      } else if (container.webkitRequestFullscreen) {
        container.webkitRequestFullscreen();
      } else if (container.msRequestFullscreen) {
        container.msRequestFullscreen();
      }
    } else {
      if (document.exitFullscreen) {
        document.exitFullscreen();
      }
    }
  });
});
</script>
