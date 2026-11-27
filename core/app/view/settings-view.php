<?php
// settings-view.php
// Panel de Configuración de Equipo e Integrantes - Estilo Vercel (Colores Claros)

if (!isset($_SESSION["user_id"])) {
    Core::redir("./");
}
if (UserData::isTeamAccount()) {
    header("Location: ./?view=devcockpit");
    exit;
}

$team_name_setting = SettingData::getByPreffix("team_name");
$team_name = ($team_name_setting && !empty($team_name_setting->val)) ? $team_name_setting->val : "Transformación Digital";

$team_avatar_setting = SettingData::getByPreffix("team_avatar");
$team_avatar = ($team_avatar_setting && !empty($team_avatar_setting->val)) ? $team_avatar_setting->val : "";

$team_pass_setting = SettingData::getByPreffix("team_password");
$team_password = ($team_pass_setting && !empty($team_pass_setting->val)) ? $team_pass_setting->val : "";

$team_members = UserData::getBySQL("SELECT * FROM user WHERE kind != 3 ORDER BY id ASC");

$saved = isset($_GET["saved"]) ? $_GET["saved"] : "";
$reset = isset($_GET["reset"]) ? $_GET["reset"] : "";

$avatar_bg = [
    1 => '#4f46e5',
    2 => '#0284c7',
    3 => '#059669',
    4 => '#d97706',
    5 => '#7c3aed'
];
?>

<div class="container-fluid px-0 px-md-3 py-2">
  
  <!-- Encabezado Estilo Vercel -->
  <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap pb-3 border-bottom" style="border-bottom: 1.5px solid #e2e8f0 !important; gap: 12px;">
    <div>
      <div class="d-flex align-items-center mb-1" style="gap: 8px;">
        <span class="badge" style="background-color: #f1f5f9; color: #475569; font-weight: 700; border: 1px solid #cbd5e1; font-size: 0.72rem; padding: 3px 8px; border-radius: 6px;">
          Equipo
        </span>
        <span class="text-muted" style="font-size: 0.85rem;">/</span>
        <span class="font-weight-bold" style="color: #0f172a; font-size: 0.88rem;">
          <?php echo htmlspecialchars($team_name); ?>
        </span>
      </div>
      <h2 class="font-weight-bold mb-1" style="color: #0f172a; font-size: 1.6rem; letter-spacing: -0.02em;">
        Settings
      </h2>
      <p class="text-muted mb-0" style="font-size: 0.88rem;">
        Administra la identidad del equipo, credenciales de acceso y los perfiles de los desarrolladores.
      </p>
    </div>
  </div>

  <?php if ($saved === "team"): ?>
    <div class="alert alert-success border-0 shadow-sm mb-4 d-flex align-items-center" style="background-color: #ecfdf5; color: #065f46; border-left: 4px solid #10b981 !important; border-radius: 8px;">
      <span class="font-weight-bold">Ajustes del equipo actualizados correctamente.</span>
    </div>
  <?php elseif ($saved === "dev"): ?>
    <div class="alert alert-success border-0 shadow-sm mb-4 d-flex align-items-center" style="background-color: #ecfdf5; color: #065f46; border-left: 4px solid #10b981 !important; border-radius: 8px;">
      <span class="font-weight-bold">Información del desarrollador guardada exitosamente.</span>
    </div>
  <?php elseif ($saved === "newdev"): ?>
    <div class="alert alert-success border-0 shadow-sm mb-4 d-flex align-items-center" style="background-color: #ecfdf5; color: #065f46; border-left: 4px solid #10b981 !important; border-radius: 8px;">
      <span class="font-weight-bold">Nuevo integrante agregado exitosamente al equipo.</span>
    </div>
  <?php elseif ($reset === "team"): ?>
    <div class="alert alert-warning border-0 shadow-sm mb-4 d-flex align-items-center" style="background-color: #fffbeb; color: #92400e; border-left: 4px solid #f59e0b !important; border-radius: 8px;">
      <span class="font-weight-bold">Los valores predeterminados del equipo han sido restablecidos.</span>
    </div>
  <?php endif; ?>

  <div class="row">
    
    <!-- COLUMNA PRINCIPAL: AJUSTES DE EQUIPO -->
    <div class="col-lg-7 mb-4">
      
      <!-- SECCION 1: NOMBRE DEL EQUIPO -->
      <div class="card mb-4 shadow-sm" style="border: 1.5px solid #e2e8f0; border-radius: 12px; background-color: #ffffff; overflow: hidden;">
        <form method="post" action="./?action=settings&opt=updateteam" enctype="multipart/form-data" class="m-0">
          <div class="card-body p-4">
            <h5 class="font-weight-bold mb-1" style="color: #0f172a; font-size: 1.05rem;">
              Nombre del Equipo
            </h5>
            <p class="text-muted mb-3" style="font-size: 0.84rem;">
              Este nombre se mostrará en el menú desplegable superior, la barra de navegación y las pantallas de gestión.
            </p>
            <div class="form-group mb-0" style="max-width: 480px;">
              <input type="text" name="team_name" class="form-control form-control-sm font-weight-500" value="<?php echo htmlspecialchars($team_name); ?>" required style="border: 1.5px solid #cbd5e1; font-size: 0.92rem; height: 38px; border-radius: 8px; color: #0f172a;">
              <small class="text-muted d-block mt-1" style="font-size: 0.74rem;">Máximo 60 caracteres.</small>
            </div>
          </div>
          <div class="card-footer px-4 py-3 d-flex justify-content-between align-items-center" style="background-color: #f8fafc; border-top: 1.5px solid #e2e8f0;">
            <span class="text-muted small">Los cambios se aplican de forma inmediata en el sistema.</span>
            <button type="submit" class="btn btn-dark btn-sm font-weight-bold px-3 py-1" style="border-radius: 6px; font-size: 0.82rem; background-color: #0f172a; border-color: #0f172a;">
              Guardar Nombre
            </button>
          </div>
        </form>
      </div>

      <!-- SECCION 2: AVATAR DEL EQUIPO -->
      <div class="card mb-4 shadow-sm" style="border: 1.5px solid #e2e8f0; border-radius: 12px; background-color: #ffffff; overflow: hidden;">
        <form method="post" action="./?action=settings&opt=updateteam" enctype="multipart/form-data" class="m-0">
          <div class="card-body p-4">
            <h5 class="font-weight-bold mb-1" style="color: #0f172a; font-size: 1.05rem;">
              Avatar del Equipo
            </h5>
            <p class="text-muted mb-3" style="font-size: 0.84rem;">
              Identificador gráfico o logotipo de la célula para el menú selector estilo Vercel.
            </p>

            <div class="d-flex align-items-center flex-wrap" style="gap: 20px;">
              <!-- Preview Avatar -->
              <div class="flex-shrink-0">
                <?php if (!empty($team_avatar) && file_exists($team_avatar)): ?>
                  <img src="<?php echo htmlspecialchars($team_avatar); ?>" alt="Team Avatar" style="width: 72px; height: 72px; border-radius: 12px; object-fit: cover; border: 1.5px solid #cbd5e1; box-shadow: 0 2px 8px rgba(0,0,0,0.06);">
                <?php else: ?>
                  <div class="d-flex align-items-center justify-content-center font-weight-bold text-white shadow-sm" style="width: 72px; height: 72px; border-radius: 12px; background: linear-gradient(135deg, #0f172a 0%, #334155 100%); font-size: 1.4rem;">
                    TD
                  </div>
                <?php endif; ?>
              </div>

              <!-- Input Subir Avatar -->
              <div class="flex-grow-1" style="max-width: 380px;">
                <label class="font-weight-bold text-uppercase small text-muted mb-1" style="font-size: 0.72rem;">Seleccionar Imagen:</label>
                <input type="file" name="team_avatar" class="form-control-file form-control-sm" accept=".png,.jpg,.jpeg,.webp,.svg" required style="font-size: 0.84rem;">
                <small class="text-muted d-block mt-1" style="font-size: 0.74rem;">Se recomienda formato cuadrado (PNG, JPG, SVG hasta 2MB).</small>
              </div>
            </div>
          </div>
          <div class="card-footer px-4 py-3 d-flex justify-content-between align-items-center" style="background-color: #f8fafc; border-top: 1.5px solid #e2e8f0;">
            <span class="text-muted small">El avatar se mostrará en el menú desplegable principal.</span>
            <button type="submit" class="btn btn-dark btn-sm font-weight-bold px-3 py-1" style="border-radius: 6px; font-size: 0.82rem; background-color: #0f172a; border-color: #0f172a;">
              Subir Avatar
            </button>
          </div>
        </form>
      </div>

      <!-- SECCION 3: CONTRASEÑA DEL EQUIPO -->
      <div class="card mb-4 shadow-sm" style="border: 1.5px solid #e2e8f0; border-radius: 12px; background-color: #ffffff; overflow: hidden;">
        <form method="post" action="./?action=settings&opt=updateteam" class="m-0">
          <div class="card-body p-4">
            <h5 class="font-weight-bold mb-1" style="color: #0f172a; font-size: 1.05rem;">
              Contraseña del Equipo
            </h5>
            <p class="text-muted mb-3" style="font-size: 0.84rem;">
              Clave de seguridad o PIN compartido para autenticación o confirmación de cambios críticos del equipo.
            </p>
            <div class="form-group mb-0" style="max-width: 480px;">
              <input type="password" name="team_password" class="form-control form-control-sm" placeholder="Ingresa la nueva contraseña del equipo..." value="<?php echo htmlspecialchars($team_password); ?>" required style="border: 1.5px solid #cbd5e1; font-size: 0.92rem; height: 38px; border-radius: 8px; color: #0f172a;">
              <small class="text-muted d-block mt-1" style="font-size: 0.74rem;">Protege el acceso y la configuración del equipo.</small>
            </div>
          </div>
          <div class="card-footer px-4 py-3 d-flex justify-content-between align-items-center" style="background-color: #f8fafc; border-top: 1.5px solid #e2e8f0;">
            <span class="text-muted small">Se actualizará la contraseña maestra del equipo.</span>
            <button type="submit" class="btn btn-dark btn-sm font-weight-bold px-3 py-1" style="border-radius: 6px; font-size: 0.82rem; background-color: #0f172a; border-color: #0f172a;">
              Actualizar Contraseña
            </button>
          </div>
        </form>
      </div>

      <!-- SECCION 4: BORRAR EQUIPO (ZONA DE PELIGRO) -->
      <div class="card mb-4 shadow-sm" style="border: 1.5px solid #fecaca; border-radius: 12px; background-color: #fffaf0; overflow: hidden;">
        <div class="card-body p-4">
          <h5 class="font-weight-bold mb-1 text-danger" style="font-size: 1.05rem;">
            Borrar / Restablecer Equipo
          </h5>
          <p class="text-muted mb-3" style="font-size: 0.84rem; line-height: 1.5;">
            Esta acción restablece el nombre, avatar y la configuración general de la célula a sus valores iniciales de fábrica.
          </p>
          <button type="button" class="btn btn-outline-danger btn-sm font-weight-bold px-3 py-2" data-toggle="modal" data-target="#modalDeleteTeam" style="border-radius: 6px; font-size: 0.82rem;">
            Borrar Equipo
          </button>
        </div>
      </div>

    </div>

    <!-- COLUMNA LATERAL: INTEGRANTES Y DEVS -->
    <div class="col-lg-5 mb-4">
      <div class="card shadow-sm" style="border: 1.5px solid #e2e8f0; border-radius: 12px; background-color: #ffffff; overflow: hidden;">
        <div class="card-header px-4 py-3 bg-white border-bottom d-flex align-items-center justify-content-between flex-wrap" style="border-bottom: 1.5px solid #e2e8f0 !important; gap: 8px;">
          <div>
            <h5 class="font-weight-bold mb-0" style="color: #0f172a; font-size: 1.05rem;">
              Integrantes del Equipo
            </h5>
            <small class="text-muted" style="font-size: 0.78rem;">
              Personaliza el avatar y la información de cada dev.
            </small>
          </div>
          <button type="button" class="btn btn-dark btn-sm font-weight-bold d-flex align-items-center" data-toggle="modal" data-target="#modalAddDev" style="border-radius: 6px; font-size: 0.8rem; background-color: #0f172a; border-color: #0f172a; padding: 6px 12px; gap: 6px;">
            <svg class="c-icon" style="width: 14px; height: 14px;">
              <use xlink:href="vendors/@coreui/icons/svg/free.svg#cil-user-plus"></use>
            </svg>
            <span>Agregar Integrante</span>
          </button>
        </div>
        <div class="card-body p-3" style="background-color: #f8fafc;">
          
          <div class="accordion" id="accordionDevs">
            <?php foreach ($team_members as $m_idx => $m): 
              $bg = isset($avatar_bg[$m->id]) ? $avatar_bg[$m->id] : '#475569';
              $initials = strtoupper(substr($m->name, 0, 1) . substr($m->lastname, 0, 1));
              $collapse_id = "collapseDev_" . $m->id;
            ?>
              <div class="card mb-2 shadow-sm border-0" style="border-radius: 10px; overflow: hidden; border: 1.5px solid #e2e8f0 !important;">
                
                <!-- Encabezado del Dev (Contraido por defecto) -->
                <div class="card-header bg-white p-3 d-flex align-items-center justify-content-between" style="cursor: pointer;" data-toggle="collapse" data-target="#<?php echo $collapse_id; ?>" aria-expanded="false">
                  <div class="d-flex align-items-center">
                    <div class="mr-3 flex-shrink-0">
                      <?php if (!empty($m->image) && file_exists($m->image)): ?>
                        <img src="<?php echo htmlspecialchars($m->image); ?>" alt="<?php echo htmlspecialchars($m->name); ?>" style="width: 38px; height: 38px; border-radius: 8px; object-fit: cover; border: 1px solid #cbd5e1;">
                      <?php else: ?>
                        <div class="d-flex align-items-center justify-content-center font-weight-bold text-white shadow-sm" style="width: 38px; height: 38px; border-radius: 8px; background-color: <?php echo $bg; ?>; font-size: 0.85rem;">
                          <?php echo $initials; ?>
                        </div>
                      <?php endif; ?>
                    </div>
                    <div>
                      <div class="font-weight-bold" style="color: #0f172a; font-size: 0.9rem;">
                        <?php echo htmlspecialchars($m->name . " " . $m->lastname); ?>
                      </div>
                      <div class="small font-weight-bold" style="color: #64748b; font-size: 0.74rem;">
                        <?php echo htmlspecialchars($m->getRoleTitle()); ?>
                      </div>
                    </div>
                  </div>
                  <span class="badge badge-light border text-primary font-weight-bold px-2 py-1" style="font-size: 0.7rem; border-radius: 6px;">
                    Editar
                  </span>
                </div>

                <!-- Formulario Plegable para Editar Dev -->
                <div id="<?php echo $collapse_id; ?>" class="collapse" data-parent="#accordionDevs">
                  <div class="card-body p-3 bg-white border-top" style="border-top: 1.5px solid #f1f5f9 !important;">
                    <form method="post" action="./?action=settings&opt=updatedev" enctype="multipart/form-data" class="m-0">
                      <input type="hidden" name="dev_id" value="<?php echo $m->id; ?>">

                      <div class="form-row">
                        <div class="form-group col-md-6 mb-2">
                          <label class="font-weight-bold text-uppercase small text-muted" style="font-size: 0.7rem;">Nombre *</label>
                          <input type="text" name="name" class="form-control form-control-sm font-weight-500" value="<?php echo htmlspecialchars($m->name); ?>" required style="border: 1.5px solid #cbd5e1; border-radius: 6px;">
                        </div>
                        <div class="form-group col-md-6 mb-2">
                          <label class="font-weight-bold text-uppercase small text-muted" style="font-size: 0.7rem;">Apellidos *</label>
                          <input type="text" name="lastname" class="form-control form-control-sm font-weight-500" value="<?php echo htmlspecialchars($m->lastname); ?>" required style="border: 1.5px solid #cbd5e1; border-radius: 6px;">
                        </div>
                      </div>

                      <div class="form-group mb-2">
                        <label class="font-weight-bold text-uppercase small text-muted" style="font-size: 0.7rem;">Rol en el equipo *</label>
                        <input type="text" name="role_title" class="form-control form-control-sm font-weight-500" value="<?php echo htmlspecialchars($m->getRoleTitle()); ?>" required style="border: 1.5px solid #cbd5e1; border-radius: 6px;">
                      </div>

                      <div class="form-row">
                        <div class="form-group col-md-6 mb-2">
                          <label class="font-weight-bold text-uppercase small text-muted" style="font-size: 0.7rem;">Usuario *</label>
                          <input type="text" name="username" class="form-control form-control-sm font-monospace font-weight-bold" value="<?php echo htmlspecialchars($m->username); ?>" required style="border: 1.5px solid #cbd5e1; border-radius: 6px;">
                        </div>
                        <div class="form-group col-md-6 mb-2">
                          <label class="font-weight-bold text-uppercase small text-muted" style="font-size: 0.7rem;">Correo Institucional *</label>
                          <input type="email" name="email" class="form-control form-control-sm font-weight-500" value="<?php echo htmlspecialchars($m->email); ?>" required style="border: 1.5px solid #cbd5e1; border-radius: 6px;">
                        </div>
                      </div>

                      <div class="form-group mb-3">
                        <label class="font-weight-bold text-uppercase small text-muted" style="font-size: 0.7rem;">Cambiar Avatar:</label>
                        <input type="file" name="dev_avatar" class="form-control-file form-control-sm" accept=".png,.jpg,.jpeg,.webp" style="font-size: 0.8rem;">
                      </div>

                      <div class="text-right">
                        <button type="submit" class="btn btn-primary btn-sm font-weight-bold px-3" style="background-color: #2563eb; border-color: #2563eb; border-radius: 6px; font-size: 0.8rem;">
                          Guardar Datos de <?php echo htmlspecialchars($m->name); ?>
                        </button>
                      </div>
                    </form>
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

<!-- Modal Confirmación Borrar Equipo -->
<div class="modal fade" id="modalDeleteTeam" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered" role="document">
    <div class="modal-content border-0 shadow-lg" style="border-radius: 12px; overflow: hidden;">
      <div class="modal-header py-3 px-4 bg-danger text-white">
        <h5 class="modal-title font-weight-bold mb-0">¿Estás seguro de borrar / restablecer el equipo?</h5>
        <button type="button" class="close text-white" data-dismiss="modal" aria-label="Cerrar">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body p-4 bg-white">
        <p class="text-muted mb-3" style="font-size: 0.9rem; line-height: 1.5;">
          Esta acción restablecerá el nombre a <strong>"Transformación Digital"</strong>, eliminará el avatar configurado y limpiará la contraseña general del equipo.
        </p>
        <div class="p-3 rounded mb-2" style="background-color: #fff5f5; border: 1px solid #fed7d7;">
          <span class="small font-weight-bold text-danger">Atención: Esta acción no se puede deshacer de manera automática.</span>
        </div>
      </div>
      <div class="modal-footer py-2 px-3 bg-light border-top d-flex justify-content-between">
        <button type="button" class="btn btn-secondary btn-sm font-weight-bold" data-dismiss="modal">Cancelar</button>
        <a href="./?action=settings&opt=deleteteam" class="btn btn-danger btn-sm font-weight-bold px-3">
          Sí, Restablecer Equipo
        </a>
      </div>
    </div>
  </div>
</div>

<!-- Modal Agregar Integrante -->
<div class="modal fade" id="modalAddDev" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered" role="document" style="max-width: 540px;">
    <div class="modal-content border-0 shadow-lg" style="border-radius: 12px; overflow: hidden;">
      <div class="modal-header py-3 px-4 bg-white border-bottom" style="border-bottom: 1.5px solid #e2e8f0 !important;">
        <div>
          <h5 class="modal-title font-weight-bold mb-0" style="color: #0f172a; font-size: 1.05rem;">
            Agregar Integrante al Equipo
          </h5>
          <small class="text-muted" style="font-size: 0.78rem;">
            Registra un nuevo desarrollador o colaborador en la célula
          </small>
        </div>
        <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <form method="post" action="./?action=settings&opt=adddev" enctype="multipart/form-data" class="m-0">
        <div class="modal-body p-4 bg-white">
          <div class="form-row">
            <div class="form-group col-md-6 mb-3">
              <label class="font-weight-bold text-uppercase small text-muted" style="font-size: 0.7rem;">Nombre *</label>
              <input type="text" name="name" class="form-control form-control-sm font-weight-500" placeholder="Ej. Carlos" required style="border: 1.5px solid #cbd5e1; border-radius: 6px; height: 38px;">
            </div>
            <div class="form-group col-md-6 mb-3">
              <label class="font-weight-bold text-uppercase small text-muted" style="font-size: 0.7rem;">Apellidos *</label>
              <input type="text" name="lastname" class="form-control form-control-sm font-weight-500" placeholder="Ej. Mendoza" required style="border: 1.5px solid #cbd5e1; border-radius: 6px; height: 38px;">
            </div>
          </div>

          <div class="form-group mb-3">
            <label class="font-weight-bold text-uppercase small text-muted" style="font-size: 0.7rem;">Rol en el equipo *</label>
            <input type="text" name="role_title" class="form-control form-control-sm font-weight-500" placeholder="Ej. Desarrollador Frontend & UX" required style="border: 1.5px solid #cbd5e1; border-radius: 6px; height: 38px;">
          </div>

          <div class="form-row">
            <div class="form-group col-md-6 mb-3">
              <label class="font-weight-bold text-uppercase small text-muted" style="font-size: 0.7rem;">Usuario *</label>
              <input type="text" name="username" class="form-control form-control-sm font-monospace font-weight-bold" placeholder="Ej. cmendoza" required style="border: 1.5px solid #cbd5e1; border-radius: 6px; height: 38px;">
            </div>
            <div class="form-group col-md-6 mb-3">
              <label class="font-weight-bold text-uppercase small text-muted" style="font-size: 0.7rem;">Correo Institucional *</label>
              <input type="email" name="email" class="form-control form-control-sm font-weight-500" placeholder="cmendoza@psicofarma.com.mx" required style="border: 1.5px solid #cbd5e1; border-radius: 6px; height: 38px;">
            </div>
          </div>

          <div class="form-group mb-3">
            <label class="font-weight-bold text-uppercase small text-muted" style="font-size: 0.7rem;">Contraseña de Acceso</label>
            <input type="password" name="password" class="form-control form-control-sm" placeholder="Opcional: por defecto será 'admin'" style="border: 1.5px solid #cbd5e1; border-radius: 6px; height: 38px;">
            <small class="text-muted d-block mt-1" style="font-size: 0.74rem;">Si se deja vacío, la contraseña inicial será "admin".</small>
          </div>

          <div class="form-group mb-0">
            <label class="font-weight-bold text-uppercase small text-muted" style="font-size: 0.7rem;">Avatar / Foto (Opcional):</label>
            <input type="file" name="dev_avatar" class="form-control-file form-control-sm" accept=".png,.jpg,.jpeg,.webp" style="font-size: 0.82rem;">
            <small class="text-muted d-block mt-1" style="font-size: 0.74rem;">Formato cuadrado PNG, JPG o WEBP.</small>
          </div>
        </div>
        <div class="modal-footer py-3 px-4 bg-light border-top d-flex justify-content-between">
          <button type="button" class="btn btn-secondary btn-sm font-weight-bold" data-dismiss="modal" style="border-radius: 6px;">
            Cancelar
          </button>
          <button type="submit" class="btn btn-primary btn-sm font-weight-bold px-3 py-2" style="background-color: #2563eb; border-color: #2563eb; border-radius: 6px;">
            Registrar Integrante
          </button>
        </div>
      </form>
    </div>
  </div>
</div>