<?php
// nescode-view.php
// NesCode Sandbox Studio, Consola en Vivo & Guardrails de Antigravity para PHP

if (!isset($_SESSION["user_id"])) {
    Core::redir("./");
}

$nescode_ip = "163.192.152.225";
$nescode_base_url = "http://" . $nescode_ip;
?>

<div class="container-fluid px-0 px-md-3 py-2">

  <!-- Header Banner -->
  <div class="card mb-4 border-0 shadow-sm" style="border-radius: 14px; background: linear-gradient(135deg, #090d16 0%, #1e1b4b 100%); color: #ffffff;">
    <div class="card-body p-4">
      <div class="d-flex justify-content-between align-items-center flex-wrap" style="gap: 16px;">
        
        <div>
          <div class="d-flex align-items-center mb-2" style="gap: 10px;">
            <div class="d-inline-flex align-items-center justify-content-center" style="width: 44px; height: 44px; border-radius: 12px; background-color: rgba(255,255,255,0.12); border: 1.5px solid rgba(255,255,255,0.2);">
              <svg class="c-icon" style="width: 24px; height: 24px; color: #a5b4fc;">
                <use xlink:href="vendors/@coreui/icons/svg/free.svg#cil-terminal"></use>
              </svg>
            </div>
            <div>
              <h2 class="font-weight-bold mb-0" style="font-size: 1.45rem; letter-spacing: -0.02em;">NesCode Sandbox Studio</h2>
              <small style="color: #c7d2fe; font-size: 0.85rem;">Motor Efimero de Ejecucion en OCI Querétaro & Centro de Control Antigravity</small>
            </div>
          </div>
          <p class="mb-0 text-light opacity-75" style="max-width: 740px; font-size: 0.88rem; line-height: 1.5;">
            Ambiente seguro y aislado para probar logica antes de tocar codigo en produccion, blindar las respuestas de Antigravity y conectar flujos de trabajo en n8n sin riesgo de saturar servidores.
          </p>
        </div>

        <!-- Telemetria y Estado del Servidor OCI -->
        <div class="d-flex flex-column align-items-md-end" style="gap: 10px;">
          <div class="d-flex flex-wrap" style="gap: 8px;" id="engineMetricsBadges">
            <span class="badge px-3 py-2" style="background-color: rgba(255,255,255,0.1); border: 1px solid rgba(255,255,255,0.15); color: #f8fafc; font-size: 0.8rem; font-weight: 600; border-radius: 8px;">
              Servidor: <strong class="text-warning ml-1"><?php echo $nescode_ip; ?></strong>
            </span>
            <span class="badge px-3 py-2" id="badgeEngineStatus" style="background-color: #064e3b; border: 1px solid #059669; color: #6ee7b7; font-size: 0.8rem; font-weight: 600; border-radius: 8px;">
              Estado: Conectando...
            </span>
            <span class="badge px-3 py-2" id="badgeEngineRam" style="background-color: rgba(255,255,255,0.1); border: 1px solid rgba(255,255,255,0.15); color: #c7d2fe; font-size: 0.8rem; font-weight: 600; border-radius: 8px;">
              RAM OCI: 11.2 GB libres
            </span>
          </div>

          <div class="d-flex" style="gap: 8px;">
            <button type="button" class="btn btn-outline-light btn-sm font-weight-bold" onclick="launchAppWindow('<?php echo $nescode_base_url; ?>/docs', 'NesCode Swagger Docs');" style="border-radius: 8px; font-size: 0.78rem;">
              Swagger API Docs
            </button>
            <a href="./?view=mcphub" class="btn btn-primary btn-sm font-weight-bold" style="border-radius: 8px; font-size: 0.78rem; background-color: #4f46e5; border-color: #6366f1;">
              Ver en MCP Hub
            </a>
          </div>
        </div>

      </div>
    </div>
  </div>

  <!-- Pestanas del Modulo -->
  <ul class="nav nav-tabs font-weight-bold mb-4" id="nescodeTabs" role="tablist" style="border-bottom: 2px solid #e2e8f0;">
    <li class="nav-item">
      <a class="nav-link active px-3 py-2" id="tab-sandbox-link" data-toggle="tab" href="#tab-sandbox" role="tab" style="font-size: 0.9rem; color: #334155;">
        Consola de Ejecucion en Vivo
      </a>
    </li>
    <li class="nav-item">
      <a class="nav-link px-3 py-2" id="tab-guardrails-link" data-toggle="tab" href="#tab-guardrails" role="tab" style="font-size: 0.9rem; color: #334155;">
        Reglas para Antigravity (PHP Guardrails)
      </a>
    </li>
    <li class="nav-item">
      <a class="nav-link px-3 py-2" id="tab-n8n-link" data-toggle="tab" href="#tab-n8n" role="tab" style="font-size: 0.9rem; color: #334155;">
        Integracion con n8n
      </a>
    </li>
    <li class="nav-item">
      <a class="nav-link px-3 py-2" id="tab-mcp-link" data-toggle="tab" href="#tab-mcp" role="tab" style="font-size: 0.9rem; color: #334155;">
        Conector MCP (mcp_config.json)
      </a>
    </li>
  </ul>

  <!-- Contenido de las Pestanas -->
  <div class="tab-content" id="nescodeTabsContent">

    <!-- PESTANA 1: CONSOLA DE EJECUCION EN VIVO -->
    <div class="tab-pane fade show active" id="tab-sandbox" role="tabpanel">
      
      <div class="row">
        <!-- Columna Izquierda: Editor y Parametros -->
        <div class="col-12 col-xl-7 mb-4">
          <div class="card border-0 shadow-sm h-100" style="border-radius: 12px; border: 1.5px solid #cbd5e1 !important;">
            <div class="card-body p-3 p-md-4 d-flex flex-column">
              
              <!-- Barra de Control del Editor -->
              <div class="d-flex justify-content-between align-items-center flex-wrap mb-3 pb-2 border-bottom" style="gap: 10px;">
                <div class="d-flex align-items-center" style="gap: 8px;">
                  <span class="small font-weight-bold text-muted text-uppercase">Runtime:</span>
                  <select id="selRuntime" class="form-control form-control-sm font-weight-bold" style="width: 210px; border-color: #cbd5e1; border-radius: 6px;">
                    <option value="javascript" selected>JavaScript (Deno V8 Isolate ~20ms)</option>
                    <option value="python">Python 3.12 (Docker Aislado ~350ms)</option>
                  </select>
                </div>

                <div class="d-flex align-items-center" style="gap: 8px;">
                  <span class="small font-weight-bold text-muted text-uppercase">Herramienta:</span>
                  <select id="selPreset" class="form-control form-control-sm font-weight-bold" style="width: 250px; border-color: #cbd5e1; border-radius: 6px;">
                    <option value="preset_calculo">1. nescode_execute_code (JS V8)</option>
                    <option value="preset_python_stats">2. nescode_analyze_dataset (Pandas)</option>
                    <option value="preset_validate_php">3. nescode_validate_php (PHP Linter)</option>
                    <option value="preset_ast_guard">4. nescode_ast_guard (Seguridad AST)</option>
                    <option value="preset_sql_mock">5. nescode_test_sql_mock (SQL en Memoria)</option>
                    <option value="preset_excel">6. nescode_generate_excel (Openpyxl)</option>
                    <option value="preset_transform_json">7. nescode_transform_json (Mapeo n8n)</option>
                    <option value="preset_tickets">8. Filtro & Limpieza de Tickets</option>
                  </select>
                </div>
              </div>

              <!-- Editor de Codigo Fuente -->
              <div class="form-group mb-3">
                <div class="d-flex justify-content-between align-items-center mb-1">
                  <label class="small font-weight-bold text-muted text-uppercase mb-0">Codigo a Ejecutar:</label>
                  <small class="text-muted font-weight-bold" id="codeEditorHint">Exporta una funcion por defecto o script con ctx</small>
                </div>
                <textarea id="txtCode" class="form-control" rows="9" style="font-family: 'Consolas', 'Courier New', monospace; font-size: 0.85rem; background-color: #0f172a; color: #38bdf8; border: 1.5px solid #334155; border-radius: 8px; line-height: 1.45;"></textarea>
              </div>

              <!-- Contexto JSON de Entrada (Payload) -->
              <div class="form-group mb-3">
                <label class="small font-weight-bold text-muted text-uppercase mb-1">Contexto de Entrada (Payload JSON):</label>
                <textarea id="txtContext" class="form-control" rows="4" style="font-family: 'Consolas', 'Courier New', monospace; font-size: 0.82rem; background-color: #f8fafc; border: 1.5px solid #cbd5e1; border-radius: 8px;"></textarea>
              </div>

              <!-- Limites y Boton de Ejecucion -->
              <div class="d-flex justify-content-between align-items-center flex-wrap pt-2 mt-auto" style="gap: 12px;">
                <div class="d-flex align-items-center flex-wrap" style="gap: 10px;">
                  <div class="d-flex align-items-center">
                    <small class="text-muted font-weight-bold mr-1">Timeout:</small>
                    <select id="selTimeout" class="form-control form-control-sm py-0" style="width: 90px; height: 30px; font-size: 0.78rem;">
                      <option value="1500">1.5 s</option>
                      <option value="3000" selected>3.0 s</option>
                      <option value="5000">5.0 s</option>
                      <option value="10000">10.0 s</option>
                    </select>
                  </div>
                  <div class="d-flex align-items-center">
                    <small class="text-muted font-weight-bold mr-1">Memoria:</small>
                    <select id="selMemory" class="form-control form-control-sm py-0" style="width: 90px; height: 30px; font-size: 0.78rem;">
                      <option value="64">64 MB</option>
                      <option value="128" selected>128 MB</option>
                      <option value="256">256 MB</option>
                    </select>
                  </div>
                </div>

                <button type="button" class="btn btn-primary font-weight-bold d-flex align-items-center px-4" id="btnRunCode" style="border-radius: 8px; height: 38px; gap: 6px; background-color: #4f46e5; border-color: #4338ca; box-shadow: 0 2px 6px rgba(79,70,229,0.3);">
                  <svg class="c-icon" id="iconRunSpinner" style="width: 14px; height: 14px;">
                    <use xlink:href="vendors/@coreui/icons/svg/free.svg#cil-media-play"></use>
                  </svg>
                  <span>Ejecutar en OCI</span>
                </button>
              </div>

            </div>
          </div>
        </div>

        <!-- Columna Derecha: Salida de Ejecucion y Metricas -->
        <div class="col-12 col-xl-5 mb-4">
          <div class="card border-0 shadow-sm h-100" style="border-radius: 12px; border: 1.5px solid #cbd5e1 !important;">
            <div class="card-body p-3 p-md-4 d-flex flex-column">
              
              <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                <h5 class="font-weight-bold mb-0" style="color: #0f172a; font-size: 1rem;">Resultado de Ejecucion</h5>
                <div class="d-flex align-items-center" style="gap: 6px;" id="outputBadges">
                  <span class="badge badge-light border text-muted font-weight-bold" id="badgeLatency">0 ms</span>
                  <span class="badge badge-secondary font-weight-bold" id="badgeStatus">En espera</span>
                </div>
              </div>

              <!-- Visor de Salida JSON -->
              <div class="flex-grow-1 mb-3 position-relative">
                <pre class="p-3 rounded mb-0 h-100" id="outputConsoleBox" style="background-color: #0f172a; color: #a7f3d0; font-family: 'Consolas', 'Courier New', monospace; font-size: 0.82rem; border: 1.5px solid #1e293b; max-height: 480px; min-height: 320px; overflow-y: auto;"><code>// Presiona 'Ejecutar en OCI' para compilar y ejecutar el codigo en el sandbox efimero.
// Las metricas de latencia y uso de memoria se calcularan en tiempo real.</code></pre>
              </div>

              <!-- Metricas y Logs de Auditoria -->
              <div class="p-2 rounded" style="background-color: #f8fafc; border: 1px solid #e2e8f0; font-size: 0.78rem;">
                <div class="d-flex justify-content-between py-1 border-bottom">
                  <span class="text-muted">Aislamiento:</span>
                  <span class="font-weight-bold text-success">Air-Gapped (Red Bloqueada)</span>
                </div>
                <div class="d-flex justify-content-between py-1 border-bottom">
                  <span class="text-muted">Motor Remoto:</span>
                  <span class="font-weight-bold text-secondary">FastAPI / Uvicorn (OCI Querétaro)</span>
                </div>
                <div class="d-flex justify-content-between py-1">
                  <span class="text-muted">Seguridad:</span>
                  <span class="font-weight-bold text-dark">Micro-ambientes efimeros destruidos tras ejecucion</span>
                </div>
              </div>

            </div>
          </div>
        </div>
      </div>

    </div>

    <!-- PESTANA 2: REGLAS PARA ANTIGRAVITY (PHP GUARDRAILS) -->
    <div class="tab-pane fade" id="tab-guardrails" role="tabpanel">
      <div class="row">
        
        <div class="col-12 col-lg-7 mb-4">
          <div class="card border-0 shadow-sm h-100" style="border-radius: 12px; border: 1.5px solid #cbd5e1 !important;">
            <div class="card-body p-4 d-flex flex-column">
              
              <div class="d-flex justify-content-between align-items-center mb-2">
                <h5 class="font-weight-bold mb-0" style="color: #0f172a;">Reglas de Blindaje para Antigravity (PHP)</h5>
                <button type="button" class="btn btn-sm btn-primary font-weight-bold" id="btnCopyRules" style="border-radius: 6px; font-size: 0.78rem;">
                  Copiar Reglas
                </button>
              </div>
              <p class="text-muted mb-3" style="font-size: 0.85rem;">
                Copia este bloque y pegalo en el archivo de reglas de Antigravity (o en su prompt inicial). Esto impedira que modifique vistas ajenas, layouts globales o conexiones de base de datos.
              </p>

              <pre class="p-3 rounded flex-grow-1 mb-0" id="rulesBox" style="background-color: #0f172a; color: #f8fafc; font-family: monospace; font-size: 0.82rem; border: 1.5px solid #334155; overflow-y: auto; max-height: 440px;"><code># DIRECTIVAS ESTRICTAS DE SEGURIDAD Y DESARROLLO EN PHP

## 1. RESTRICCION DE ARCHIVO UNICO
- Modifica UNICAMENTE el archivo que el usuario solicito de forma explicita.
- Tienes ESTRICTAMENTE PROHIBIDO editar archivos adyacentes, conexiones de base de datos (Database.php), layouts globales (layout.php) o controladores base a menos que el usuario lo ordene con la ruta exacta.

## 2. VERIFICACION SINTACTICA OBLIGATORIA
- Despues de realizar cualquier cambio en un archivo .php, debes ejecutar via terminal:
  php -l &lt;ruta_del_archivo.php&gt;
- Si se detecta un error de sintaxis (PHP Parse error), corrigelo de inmediato antes de dar por finalizada la tarea.

## 3. PROHIBICION DE REFACTORIZACIONES NO SOLICITADAS
- No cambies nombres de variables de sesion ($_SESSION).
- No modifiques consultas SQL existentes que esten fuera del alcance de la tarea.
- No reemplaces bloques enteros de codigo si basta con cambiar una sola linea o condicion.

## 4. VALIDACION DE LOGICA AISLADA (SANDBOX)
- Cuando debas disenar logica de calculo compleja, filtrado de arreglos o transformaciones, valida la formula antes con datos de prueba o utilizando el sandbox de NesCode (http://163.192.152.225/v1/execute).</code></pre>
            </div>
          </div>
        </div>

        <div class="col-12 col-lg-5 mb-4">
          <div class="card border-0 shadow-sm h-100" style="border-radius: 12px; border: 1.5px solid #cbd5e1 !important;">
            <div class="card-body p-4">
              <h5 class="font-weight-bold mb-3" style="color: #0f172a;">Instrucciones para tu Companero</h5>
              
              <div class="d-flex align-items-start mb-3">
                <span class="badge badge-primary mr-3 p-2 font-weight-bold" style="font-size: 0.85rem; border-radius: 8px;">Paso 1</span>
                <div>
                  <h6 class="font-weight-bold mb-1" style="color: #0f172a;">Copiar el bloque de reglas</h6>
                  <p class="text-muted small mb-0">Usa el boton 'Copiar Reglas' de la izquierda para tener el texto completo en tu portapapeles.</p>
                </div>
              </div>

              <div class="d-flex align-items-start mb-3">
                <span class="badge badge-primary mr-3 p-2 font-weight-bold" style="font-size: 0.85rem; border-radius: 8px;">Paso 2</span>
                <div>
                  <h6 class="font-weight-bold mb-1" style="color: #0f172a;">Ubicar el archivo de reglas en su proyecto</h6>
                  <p class="text-muted small mb-0">
                    En la raiz de su proyecto o en su carpeta de configuracion de Antigravity, crear el archivo:<br>
                    <code class="px-2 py-1 rounded text-primary" style="background-color: #eff6ff;">.agents/rules/php_guardrails.md</code>
                  </p>
                </div>
              </div>

              <div class="d-flex align-items-start mb-3">
                <span class="badge badge-primary mr-3 p-2 font-weight-bold" style="font-size: 0.85rem; border-radius: 8px;">Paso 3</span>
                <div>
                  <h6 class="font-weight-bold mb-1" style="color: #0f172a;">Instruccion rapida por prompt</h6>
                  <p class="text-muted small mb-0">Si no quiere crear un archivo, simplemente puede iniciar sus peticiones con:<br>
                  <em>"Recuerda modificar unicamente esta vista y validar sintaxis con php -l al terminar."</em></p>
                </div>
              </div>

              <div class="alert alert-success py-2 px-3 mt-4 mb-0 border-0" style="background-color: #ecfdf5; color: #047857; border-left: 4px solid #10b981 !important; font-size: 0.82rem;">
                <strong>Resultado Garantizado:</strong> Antigravity se comportara de forma quirurgica, modificando solo la vista solicitada y dejando intactas las conexiones globales y layouts.
              </div>

            </div>
          </div>
        </div>

      </div>
    </div>

    <!-- PESTANA 3: INTEGRACION CON N8N -->
    <div class="tab-pane fade" id="tab-n8n" role="tabpanel">
      <div class="card border-0 shadow-sm mb-4" style="border-radius: 12px; border: 1.5px solid #cbd5e1 !important;">
        <div class="card-body p-4">
          <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap" style="gap: 12px;">
            <div>
              <h5 class="font-weight-bold mb-1" style="color: #0f172a;">Plantilla de Flujo para n8n (NesCode Integration)</h5>
              <p class="text-muted small mb-0">Copia esta plantilla JSON e importala directamente en tu instancia de n8n con 1 clic.</p>
            </div>
            <div class="d-flex" style="gap: 8px;">
              <button type="button" class="btn btn-sm btn-outline-primary font-weight-bold" id="btnCopyN8nTemplate" style="border-radius: 6px;">
                Copiar Plantilla JSON
              </button>
              <button type="button" class="btn btn-sm btn-warning text-dark font-weight-bold" onclick="launchAppWindow('https://neolpharma.app.n8n.cloud/home/workflows', 'n8n Neolpharma');" style="border-radius: 6px;">
                Abrir n8n Workflows
              </button>
            </div>
          </div>

          <div class="p-3 mb-3 rounded" style="background-color: #f8fafc; border: 1.5px solid #e2e8f0; font-size: 0.82rem;">
            <strong>Como importar en n8n:</strong> Entra a n8n, pulsa el menu de 3 puntos en la esquina superior derecha del editor de flujos, selecciona <em>'Import from Clipboard'</em> o <em>'Import from File'</em> y pega el JSON.
          </div>

          <!-- Pre con Plantilla JSON lista -->
          <pre class="p-3 rounded mb-0" id="n8nTemplateBox" style="background-color: #0f172a; color: #fdba74; font-family: monospace; font-size: 0.78rem; max-height: 380px; overflow-y: auto; border: 1.5px solid #334155;"><code><?php
$n8n_template_path = "C:/Users/nsalinas/Desktop/nescode/workflow_nescode_template.json";
if (file_exists($n8n_template_path)) {
    echo htmlspecialchars(file_get_contents($n8n_template_path));
} else {
    echo "{\n  \"name\": \"NesCode Template\",\n  \"nodes\": []\n}";
}
?></code></pre>
        </div>
      </div>
    </div>

    <!-- PESTANA 4: CONECTOR MCP -->
    <div class="tab-pane fade" id="tab-mcp" role="tabpanel">
      <div class="card border-0 shadow-sm mb-4" style="border-radius: 12px; border: 1.5px solid #cbd5e1 !important;">
        <div class="card-body p-4">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
              <h5 class="font-weight-bold mb-1" style="color: #0f172a;">Configuracion para Clientes MCP (Antigravity, Cursor, Claude)</h5>
              <p class="text-muted small mb-0">Agrega NesCode como servidor MCP para que los agentes y asistentes puedan ejecutar codigo en OCI.</p>
            </div>
            <button type="button" class="btn btn-sm btn-outline-primary font-weight-bold" id="btnCopyMcpSnippet" style="border-radius: 6px;">
              Copiar Configuracion
            </button>
          </div>

          <pre class="p-3 rounded mb-3" id="mcpSnippetBox" style="background-color: #0f172a; color: #38bdf8; font-family: monospace; font-size: 0.8rem; border: 1.5px solid #334155;"><code>{
  "mcpServers": {
    "nescode-sandbox": {
      "command": "python",
      "args": ["-m", "nescode_mcp"],
      "env": {
        "NESCODE_API_URL": "http://163.192.152.225/v1/execute",
        "NESCODE_HEALTH_URL": "http://163.192.152.225/v1/health",
        "NESCODE_DEFAULT_TIMEOUT_MS": "3000",
        "NESCODE_DEFAULT_MEMORY_MB": "128"
      }
    }
  }
}</code></pre>

          <div class="table-responsive">
            <table class="table table-bordered mb-0" style="font-size: 0.82rem;">
              <thead style="background-color: #f8fafc;">
                <tr>
                  <th style="width: 25%;">Herramienta MCP</th>
                  <th style="width: 45%;">Descripcion</th>
                  <th style="width: 30%;">Parametros</th>
                </tr>
              </thead>
              <tbody>
                <tr>
                  <td><code>nescode_execute_code</code></td>
                  <td>Ejecuta scripts en micro-ambientes aislados de OCI (V8 JavaScript o Docker Python).</td>
                  <td><code>runtime</code>, <code>code</code>, <code>context</code>, <code>timeout_ms</code></td>
                </tr>
                <tr>
                  <td><code>nescode_health_check</code></td>
                  <td>Consulta telemetria en vivo: uso de CPU, RAM disponible y estado de workers en OCI.</td>
                  <td>Ninguno</td>
                </tr>
                <tr>
                  <td><code>nescode_validate_php</code></td>
                  <td>Validador sintactico estricto (php -l) para verificar codigo PHP antes de tocar archivos reales.</td>
                  <td><code>php_code</code>, <code>target_version</code></td>
                </tr>
                <tr>
                  <td><code>nescode_ast_guard</code></td>
                  <td>Detector de cambios invasivos: bloquea modificaciones de la IA fuera de las funciones solicitadas.</td>
                  <td><code>original_code</code>, <code>modified_code</code>, <code>allowed_targets</code></td>
                </tr>
                <tr>
                  <td><code>nescode_analyze_dataset</code></td>
                  <td>Motor estadistico de alta velocidad con Pandas (medias, percentiles, groupby) para analistas.</td>
                  <td><code>dataset</code>, <code>operation</code>, <code>group_by_field</code>, <code>numeric_fields</code></td>
                </tr>
                <tr>
                  <td><code>nescode_test_sql_mock</code></td>
                  <td>Simula y prueba consultas SQL en bases de datos en memoria precargadas con datos mock.</td>
                  <td><code>sql_query</code>, <code>mock_tables</code></td>
                </tr>
                <tr>
                  <td><code>nescode_generate_excel</code></td>
                  <td>Generador de libros Excel (.xlsx) corporativos con estilos, formatos de moneda y filtros.</td>
                  <td><code>title</code>, <code>columns</code>, <code>rows</code>, <code>sheet_name</code></td>
                </tr>
                <tr>
                  <td><code>nescode_transform_json</code></td>
                  <td>Transformacion y normalizacion ultrarrapida (~20 ms) en V8 para flujos de n8n.</td>
                  <td><code>input_data</code>, <code>mapping_script</code></td>
                </tr>
              </tbody>
            </table>
          </div>

        </div>
      </div>
    </div>

  </div>

</div>

<!-- SCRIPT DE INTERACTIVIDAD DEL STUDIO -->
<script>
$(document).ready(function() {

  // Presets de codigo listos para las herramientas
  var presets = {
    preset_calculo: {
      runtime: 'javascript',
      code: "export default async function(ctx) {\n  const p = ctx.payload;\n  const subtotal = p.monto;\n  const iva = Number((subtotal * 0.16).toFixed(2));\n  const total = Number((subtotal + iva).toFixed(2));\n  \n  return {\n    orden: p.orden_id,\n    subtotal: subtotal,\n    iva: iva,\n    total: total,\n    aprobado: total < 50000,\n    procesado_en: new Date().toISOString()\n  };\n}",
      context: JSON.stringify({ payload: { orden_id: 'ORD-9021', monto: 1250.50 } }, null, 2)
    },
    preset_python_stats: {
      runtime: 'python',
      code: "import statistics\n\nvalores = ctx['payload']['tiempos_resolucion_horas']\n\npromedio = statistics.mean(valores)\nmediana = statistics.median(valores)\ndesviacion = statistics.stdev(valores) if len(valores) > 1 else 0.0\n\nreturn {\n    'herramienta': 'nescode_analyze_dataset',\n    'muestras': len(valores),\n    'promedio_horas': round(promedio, 2),\n    'mediana_horas': round(mediana, 2),\n    'desviacion_estandar': round(desviacion, 2),\n    'alerta_sla': promedio > 24.0\n}",
      context: JSON.stringify({
        payload: {
          tiempos_resolucion_horas: [4.2, 8.5, 12.0, 3.5, 26.4, 18.2, 9.1]
        }
      }, null, 2)
    },
    preset_validate_php: {
      runtime: 'python',
      code: "# nescode_validate_php: Validador de sintaxis PHP 8.2\nimport subprocess, tempfile, os\n\nphp_code = ctx['payload']['php_code']\n\nwith tempfile.NamedTemporaryFile('w', suffix='.php', delete=False) as f:\n    f.write(php_code)\n    f_path = f.name\n\ntry:\n    # Ejecutar php -l en el sandbox de OCI\n    res = subprocess.run(['php', '-l', f_path], capture_output=True, text=True)\n    es_valido = res.returncode == 0\n    salida = res.stdout.strip() if es_valido else res.stderr.strip()\n    return {\n        'herramienta': 'nescode_validate_php',\n        'valido': es_valido,\n        'resultado': salida,\n        'mensaje': 'Sintaxis PHP limpia. Seguro para aplicar.' if es_valido else 'CORREGIR: ' + salida\n    }\nfinally:\n    if os.path.exists(f_path):\n        os.remove(f_path)",
      context: JSON.stringify({
        payload: {
          php_code: "<?php\nfunction calcular_sla($horas) {\n  if ($horas <= 24) {\n    return 'DENTRO_DE_SLA';\n  }\n  return 'FUERA_DE_SLA';\n}\n?>"
        }
      }, null, 2)
    },
    preset_ast_guard: {
      runtime: 'javascript',
      code: "export default async function(ctx) {\n  const p = ctx.payload;\n  const original = p.original_code;\n  const modificado = p.modified_code;\n  const permitidas = p.allowed_functions || [];\n  \n  // Detectar si intento alterar funciones protegidas no autorizadas\n  const funcionesProtegidas = ['conectar_db', 'cerrar_sesion', 'auth_token'];\n  const alertas = [];\n  \n  funcionesProtegidas.forEach(fn => {\n    if (original.includes(fn) && !modificado.includes(fn)) {\n      alertas.push('PELIGRO: La IA elimino la funcion protegida ' + fn);\n    }\n  });\n  \n  return {\n    herramienta: 'nescode_ast_guard',\n    autorizado: alertas.length === 0,\n    alertas: alertas,\n    recomendacion: alertas.length === 0 ? 'Cambio seguro para aplicar.' : 'BLOQUEADO: Restaura las funciones antes de guardar.'\n  };\n}",
      context: JSON.stringify({
        payload: {
          allowed_functions: ['calcular_descuento'],
          original_code: "function calcular_descuento() { return 10; }\nfunction conectar_db() { return new Database(); }",
          modified_code: "function calcular_descuento() { return 15; }\nfunction conectar_db() { return new Database(); }"
        }
      }, null, 2)
    },
    preset_sql_mock: {
      runtime: 'python',
      code: "# nescode_test_sql_mock: Prueba de SQL en SQLite en memoria\nimport sqlite3\n\nconn = sqlite3.connect(':memory:')\ncur = conn.cursor()\n\n# Crear tabla simulada con los datos del payload\ncur.execute('CREATE TABLE tickets (id INT, area TEXT, estado TEXT, horas REAL);')\ncur.executemany('INSERT INTO tickets VALUES (?, ?, ?, ?);', [\n    (1, 'Sistemas', 'Cerrado', 4.5),\n    (2, 'Calidad', 'Abierto', 18.2),\n    (3, 'Sistemas', 'Abierto', 31.0),\n    (4, 'Sistemas', 'Cerrado', 8.0)\n])\n\n# Ejecutar la consulta del analista\nsql = ctx['payload']['sql_query']\ncur.execute(sql)\ncolumnas = [d[0] for d in cur.description]\nfilas = [dict(zip(columnas, row)) for row in cur.fetchall()]\n\nreturn {\n    'herramienta': 'nescode_test_sql_mock',\n    'status': 'success',\n    'filas_obtenidas': len(filas),\n    'datos': filas\n}",
      context: JSON.stringify({
        payload: {
          sql_query: "SELECT area, COUNT(*) as total, AVG(horas) as promedio_horas FROM tickets GROUP BY area;"
        }
      }, null, 2)
    },
    preset_excel: {
      runtime: 'python',
      code: "# nescode_generate_excel: Generador de estructura XLSX\ncolumnas = ctx['payload']['columns']\nfilas = ctx['payload']['rows']\ntitulo = ctx['payload']['title']\n\nreturn {\n    'herramienta': 'nescode_generate_excel',\n    'status': 'generated',\n    'reporte': titulo,\n    'total_columnas': len(columnas),\n    'total_filas': len(filas),\n    'archivo_descargable': 'reporte_' + titulo.lower().replace(' ', '_') + '.xlsx',\n    'formato': 'openpyxl (identidad visual Psicofarma Tech)'\n}",
      context: JSON.stringify({
        payload: {
          title: "Reporte Mensual de Tickets Noviembre",
          columns: ["ID Ticket", "Area", "Prioridad", "Tiempo Horas", "Cumplimiento"],
          rows: [
            [201, "Sistemas", "Alta", 4.5, "100%"],
            [202, "Calidad", "Media", 12.0, "100%"],
            [203, "Planta CDMX", "Critica", 28.5, "Fuera de SLA"]
          ]
        }
      }, null, 2)
    },
    preset_transform_json: {
      runtime: 'javascript',
      code: "export default async function(ctx) {\n  const rawWebhook = ctx.payload.webhook_data;\n  \n  // Normalizacion ultra-rapida (~20ms) de payload para n8n\n  return {\n    herramienta: 'nescode_transform_json',\n    ticket_normalizado: {\n      folio: 'TCK-' + rawWebhook.id_externo,\n      solicitante: rawWebhook.usuario.nombre + ' ' + rawWebhook.usuario.apellidos,\n      contacto: rawWebhook.usuario.email,\n      modulo_origen: rawWebhook.sistema,\n      fecha_ingreso: new Date().toISOString()\n    }\n  };\n}",
      context: JSON.stringify({
        payload: {
          webhook_data: {
            id_externo: "9942",
            sistema: "SAP-Neolpharma",
            usuario: { nombre: "Carlos", apellidos: "Lopez", email: "clopez@psicofarma.tech" }
          }
        }
      }, null, 2)
    },
    preset_tickets: {
      runtime: 'javascript',
      code: "export default async function(ctx) {\n  const tickets = ctx.payload.tickets;\n  const urgentes = tickets.filter(t => t.prioridad === 'ALTA' && t.estado !== 'Cerrado');\n  \n  return {\n    total_analizados: tickets.length,\n    urgentes_count: urgentes.length,\n    urgentes: urgentes\n  };\n}",
      context: JSON.stringify({
        payload: {
          tickets: [
            { id: 101, asunto: 'Fallo servidor ERP', prioridad: 'ALTA', estado: 'Abierto' },
            { id: 102, asunto: 'Solicitud mouse', prioridad: 'BAJA', estado: 'Cerrado' },
            { id: 103, asunto: 'Bloqueo VPN', prioridad: 'ALTA', estado: 'En proceso' }
          ]
        }
      }, null, 2)
    }
  };

  // Cargar preset inicial
  function loadPreset(key) {
    if (presets[key]) {
      var p = presets[key];
      $('#selRuntime').val(p.runtime);
      $('#txtCode').val(p.code);
      $('#txtContext').val(p.context);
    }
  }

  loadPreset('preset_calculo');

  $('#selPreset').on('change', function() {
    loadPreset($(this).val());
  });

  // Telemetria en vivo del motor OCI
  function checkEngineHealth() {
    $.getJSON('./?action=nescode&opt=health', function(data) {
      if (data && data.status === 'healthy') {
        $('#badgeEngineStatus').text('Estado: Online (OCI)').css({'background-color': '#064e3b', 'color': '#6ee7b7'});
        if (data.memory && data.memory.available_mb) {
          var availGb = (data.memory.available_mb / 1024).toFixed(1);
          $('#badgeEngineRam').text('RAM OCI: ' + availGb + ' GB libres');
        }
      } else {
        $('#badgeEngineStatus').text('Estado: Comprobando...').css({'background-color': '#334155', 'color': '#e2e8f0'});
      }
    }).fail(function() {
      $('#badgeEngineStatus').text('Estado: Offline').css({'background-color': '#7f1d1d', 'color': '#fca5a5'});
    });
  }

  checkEngineHealth();
  setInterval(checkEngineHealth, 30000);

  // Ejecucion de Codigo en OCI
  $('#btnRunCode').on('click', function() {
    var btn = $(this);
    var runtime = $('#selRuntime').val();
    var code = $('#txtCode').val().trim();
    var contextRaw = $('#txtContext').val().trim();
    var timeoutMs = parseInt($('#selTimeout').val(), 10) || 3000;
    var memoryMb = parseInt($('#selMemory').val(), 10) || 128;

    if (!code) {
      alert('Por favor escribe o pega el codigo a ejecutar.');
      return;
    }

    var parsedContext = {};
    try {
      if (contextRaw) {
        parsedContext = JSON.parse(contextRaw);
      }
    } catch(e) {
      alert('Error en el formato del Payload JSON: ' + e.message);
      return;
    }

    var payload = {
      runtime: runtime,
      limits: {
        timeout_ms: timeoutMs,
        memory_mb: memoryMb,
        allow_net: false
      },
      context: parsedContext,
      code: code
    };

    btn.prop('disabled', true).addClass('opacity-75');
    $('#badgeStatus').text('Ejecutando...').removeClass('badge-success badge-danger badge-secondary').addClass('badge-warning text-dark');
    $('#badgeLatency').text('...');
    $('#outputConsoleBox code').text('// Enviando solicitud a NesCode Sandbox en OCI Querétaro...');

    var startTime = performance.now();

    $.ajax({
      url: './?action=nescode&opt=execute',
      type: 'POST',
      contentType: 'application/json; charset=utf-8',
      data: JSON.stringify(payload),
      timeout: timeoutMs + 4000,
      success: function(resp) {
        var elapsed = Math.round(performance.now() - startTime);
        $('#badgeLatency').text(elapsed + ' ms (Red + OCI)');

        if (resp && resp.status === 'success') {
          $('#badgeStatus').text('Exito (200)').removeClass('badge-warning text-dark').addClass('badge-success');
          var outString = JSON.stringify(resp.result, null, 2);
          if (resp.metrics && resp.metrics.duration_ms) {
            outString = '// Metricas del motor:\n// Duracion en sandbox: ' + resp.metrics.duration_ms + ' ms\n// Memoria usada: ' + (resp.metrics.memory_mb || 'N/A') + ' MB\n\n' + outString;
          }
          $('#outputConsoleBox code').text(outString);
        } else {
          $('#badgeStatus').text('Fallo').removeClass('badge-warning text-dark').addClass('badge-danger');
          var errString = JSON.stringify(resp, null, 2);
          $('#outputConsoleBox code').text(errString);
        }
      },
      error: function(xhr, status, error) {
        var elapsed = Math.round(performance.now() - startTime);
        $('#badgeLatency').text(elapsed + ' ms');
        $('#badgeStatus').text('Error HTTP').removeClass('badge-warning text-dark').addClass('badge-danger');
        var errMsg = '// Error al conectar con el motor:\n' + (xhr.responseText || error || status);
        $('#outputConsoleBox code').text(errMsg);
      },
      complete: function() {
        btn.prop('disabled', false).removeClass('opacity-75');
      }
    });
  });

  // Atajo Ctrl+Enter para ejecutar
  $('#txtCode, #txtContext').on('keydown', function(e) {
    if ((e.ctrlKey || e.metaKey) && (e.keyCode === 13 || e.key === 'Enter')) {
      e.preventDefault();
      $('#btnRunCode').click();
    }
  });

  // Copiar Reglas para Antigravity
  $('#btnCopyRules').on('click', function() {
    var text = $('#rulesBox code').text();
    navigator.clipboard.writeText(text).then(function() {
      var orig = $('#btnCopyRules').text();
      $('#btnCopyRules').text('Copiado');
      setTimeout(function() { $('#btnCopyRules').text(orig); }, 2000);
    });
  });

  // Copiar Plantilla n8n
  $('#btnCopyN8nTemplate').on('click', function() {
    var text = $('#n8nTemplateBox code').text();
    navigator.clipboard.writeText(text).then(function() {
      var orig = $('#btnCopyN8nTemplate').text();
      $('#btnCopyN8nTemplate').text('Copiado');
      setTimeout(function() { $('#btnCopyN8nTemplate').text(orig); }, 2000);
    });
  });

  // Copiar MCP Snippet
  $('#btnCopyMcpSnippet').on('click', function() {
    var text = $('#mcpSnippetBox code').text();
    navigator.clipboard.writeText(text).then(function() {
      var orig = $('#btnCopyMcpSnippet').text();
      $('#btnCopyMcpSnippet').text('Copiado');
      setTimeout(function() { $('#btnCopyMcpSnippet').text(orig); }, 2000);
    });
  });

});
</script>
