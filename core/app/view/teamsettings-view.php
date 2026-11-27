<?php
// teamsettings-view.php
// Panel de Configuración de Equipo e Integrantes - Misma plantilla estilo Vercel (Colores Claros)

if (!isset($_SESSION["user_id"]) || !UserData::isTeamAccount() || intval($_SESSION["user_id"]) !== UserData::getCurrentTeamId()) {
    http_response_code(403);
    exit("Acceso no autorizado");
}

$team_account = UserData::getById(UserData::getCurrentTeamId());
if (!$team_account || intval($team_account->kind) !== 3) {
    http_response_code(403);
    exit("Acceso no autorizado");
}

if (!isset($_SESSION["teamsettings_token"]) || !is_string($_SESSION["teamsettings_token"]) || $_SESSION["teamsettings_token"] === "") {
    $_SESSION["teamsettings_token"] = bin2hex(random_bytes(32));
}
$team_settings_token = $_SESSION["teamsettings_token"];

$saved = isset($_GET["saved"]) && is_string($_GET["saved"]) ? $_GET["saved"] : "";
$error = isset($_GET["err"]) && is_string($_GET["err"]) ? $_GET["err"] : "";
$team_members = TeamMemberData::getForTeam(UserData::getCurrentTeamId());
$active_member_id = UserData::getActiveTeamMemberId();
$team_initials = strtoupper(substr(trim($team_account->name), 0, 2)) ?: "EQ";

$error_messages = [
    "name" => "Escribe un nombre de equipo de hasta 50 caracteres.",
    "exists" => "Ese nombre de equipo ya está en uso.",
    "current_password" => "La contraseña actual no es correcta.",
    "password" => "La nueva contraseña debe tener al menos 8 caracteres.",
    "confirm" => "La confirmación no coincide con la nueva contraseña.",
    "avatar" => "Selecciona una imagen PNG, JPG o WEBP de hasta 2 MB.",
    "member" => "Completa el nombre y el puesto del integrante dentro de los límites permitidos.",
    "member_avatar" => "La foto debe ser PNG, JPG o WEBP y no superar 2 MB.",
    "member_not_found" => "No se encontró ese integrante en tu equipo.",
    "delete_password" => "La contraseña ingresada para eliminar el equipo no es correcta."
];

$saved_messages = [
    "name" => "Nombre del equipo actualizado correctamente.",
    "password" => "Contraseña compartida del equipo actualizada correctamente.",
    "avatar" => "Avatar del equipo actualizado correctamente.",
    "member" => "Nuevo integrante agregado exitosamente al equipo.",
    "member_updated" => "Información del integrante guardada exitosamente.",
    "member_deleted" => "El integrante se eliminó del directorio del equipo."
];

$avatar_palette = ['#4f46e5', '#0284c7', '#059669', '#d97706', '#7c3aed'];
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
          <?php echo htmlspecialchars($team_account->name, ENT_QUOTES, "UTF-8"); ?>
        </span>
      </div>
      <h2 class="font-weight-bold mb-1" style="color: #0f172a; font-size: 1.6rem; letter-spacing: -0.02em;">
        Configuración de equipo
      </h2>
      <p class="text-muted mb-0" style="font-size: 0.88rem;">
        Administra la identidad del equipo, credenciales de acceso y los perfiles de los integrantes.
      </p>
    </div>

    <div>
      <a href="./?view=portalsettings" class="btn btn-outline-primary btn-sm font-weight-bold px-3 py-2 d-flex align-items-center shadow-sm" style="border-radius: 8px; font-size: 0.84rem;">
        <svg class="c-icon mr-2" style="width: 14px; height: 14px;"><use xlink:href="vendors/@coreui/icons/svg/free.svg#cil-paint"></use></svg>
        <span>Personalizar Portal Externo &rarr;</span>
      </a>
    </div>
  </div>

  <?php if (isset($saved_messages[$saved])): ?>
    <div class="alert alert-success border-0 shadow-sm mb-4 d-flex align-items-center" style="background-color: #ecfdf5; color: #065f46; border-left: 4px solid #10b981 !important; border-radius: 8px;">
      <span class="font-weight-bold"><?php echo htmlspecialchars($saved_messages[$saved], ENT_QUOTES, "UTF-8"); ?></span>
    </div>
  <?php endif; ?>

  <?php if (isset($error_messages[$error])): ?>
    <div class="alert alert-danger border-0 shadow-sm mb-4 d-flex align-items-center" style="background-color: #fef2f2; color: #991b1b; border-left: 4px solid #ef4444 !important; border-radius: 8px;">
      <span class="font-weight-bold"><?php echo htmlspecialchars($error_messages[$error], ENT_QUOTES, "UTF-8"); ?></span>
    </div>
  <?php endif; ?>

  <div class="row">

    <!-- COLUMNA PRINCIPAL: AJUSTES DE EQUIPO -->
    <div class="col-lg-7 mb-4">

      <!-- SECCIÓN 1: NOMBRE DEL EQUIPO -->
      <div class="card mb-4 shadow-sm" style="border: 1.5px solid #e2e8f0; border-radius: 12px; background-color: #ffffff; overflow: hidden;">
        <form method="post" action="./?action=teamsettings&opt=updatename" class="m-0">
          <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($team_settings_token, ENT_QUOTES, "UTF-8"); ?>">
          <div class="card-body p-4">
            <h5 class="font-weight-bold mb-1" style="color: #0f172a; font-size: 1.05rem;">
              Nombre del Equipo
            </h5>
            <p class="text-muted mb-3" style="font-size: 0.84rem;">
              Este nombre se mostrará en el menú desplegable superior y es el identificador que usan los integrantes para iniciar sesión.
            </p>
            <div class="form-group mb-0" style="max-width: 480px;">
              <input type="text" name="team_name" maxlength="50" class="form-control form-control-sm font-weight-500" value="<?php echo htmlspecialchars($team_account->name, ENT_QUOTES, "UTF-8"); ?>" required style="border: 1.5px solid #cbd5e1; font-size: 0.92rem; height: 38px; border-radius: 8px; color: #0f172a;">
              <small class="text-muted d-block mt-1" style="font-size: 0.74rem;">Máximo 50 caracteres.</small>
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

      <!-- SECCIÓN 2: AVATAR DEL EQUIPO -->
      <div class="card mb-4 shadow-sm" style="border: 1.5px solid #e2e8f0; border-radius: 12px; background-color: #ffffff; overflow: hidden;">
        <form method="post" action="./?action=teamsettings&opt=updateavatar" enctype="multipart/form-data" class="m-0">
          <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($team_settings_token, ENT_QUOTES, "UTF-8"); ?>">
          <div class="card-body p-4">
            <h5 class="font-weight-bold mb-1" style="color: #0f172a; font-size: 1.05rem;">
              Avatar del Equipo
            </h5>
            <p class="text-muted mb-3" style="font-size: 0.84rem;">
              Identificador gráfico o logotipo del equipo para el menú selector superior.
            </p>

            <div class="d-flex align-items-center flex-wrap" style="gap: 20px;">
              <!-- Preview Avatar -->
              <div class="flex-shrink-0">
                <?php if (!empty($team_account->image) && file_exists($team_account->image)): ?>
                  <img src="<?php echo htmlspecialchars($team_account->image, ENT_QUOTES, "UTF-8"); ?>" alt="Avatar del equipo" style="width: 72px; height: 72px; border-radius: 12px; object-fit: cover; border: 1.5px solid #cbd5e1; box-shadow: 0 2px 8px rgba(0,0,0,0.06);">
                <?php else: ?>
                  <div class="d-flex align-items-center justify-content-center font-weight-bold text-white shadow-sm" style="width: 72px; height: 72px; border-radius: 12px; background: linear-gradient(135deg, #0f172a 0%, #334155 100%); font-size: 1.4rem;">
                    <?php echo htmlspecialchars($team_initials, ENT_QUOTES, "UTF-8"); ?>
                  </div>
                <?php endif; ?>
              </div>

              <!-- Input Subir Avatar -->
              <div class="flex-grow-1" style="max-width: 380px;">
                <label class="font-weight-bold text-uppercase small text-muted mb-1" style="font-size: 0.72rem;">Seleccionar Imagen:</label>
                <input type="file" name="team_avatar" class="form-control-file form-control-sm" accept="image/png,image/jpeg,image/webp" required style="font-size: 0.84rem;">
                <small class="text-muted d-block mt-1" style="font-size: 0.74rem;">Se recomienda formato cuadrado (PNG, JPG o WEBP hasta 2 MB).</small>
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

      <!-- SECCIÓN 3: CONTRASEÑA DEL EQUIPO -->
      <div class="card mb-4 shadow-sm" style="border: 1.5px solid #e2e8f0; border-radius: 12px; background-color: #ffffff; overflow: hidden;">
        <form method="post" action="./?action=teamsettings&opt=updatepassword" class="m-0">
          <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($team_settings_token, ENT_QUOTES, "UTF-8"); ?>">
          <div class="card-body p-4">
            <h5 class="font-weight-bold mb-1" style="color: #0f172a; font-size: 1.05rem;">
              Contraseña del Equipo
            </h5>
            <p class="text-muted mb-3" style="font-size: 0.84rem;">
              Contraseña compartida de acceso al espacio del equipo. Al cambiarla, compártela solo con las personas autorizadas.
            </p>
            <div style="max-width: 480px;">
              <div class="form-group mb-2">
                <label class="font-weight-bold text-uppercase small text-muted mb-1" style="font-size: 0.7rem;">Contraseña actual *</label>
                <input type="password" name="current_password" autocomplete="current-password" class="form-control form-control-sm" placeholder="Ingresa la contraseña actual..." required style="border: 1.5px solid #cbd5e1; font-size: 0.9rem; height: 38px; border-radius: 8px; color: #0f172a;">
              </div>
              <div class="form-row">
                <div class="form-group col-md-6 mb-0">
                  <label class="font-weight-bold text-uppercase small text-muted mb-1" style="font-size: 0.7rem;">Nueva contraseña *</label>
                  <input type="password" name="new_password" minlength="8" autocomplete="new-password" class="form-control form-control-sm" placeholder="Mínimo 8 caracteres" required style="border: 1.5px solid #cbd5e1; font-size: 0.9rem; height: 38px; border-radius: 8px; color: #0f172a;">
                </div>
                <div class="form-group col-md-6 mb-0">
                  <label class="font-weight-bold text-uppercase small text-muted mb-1" style="font-size: 0.7rem;">Confirmar contraseña *</label>
                  <input type="password" name="confirm_password" minlength="8" autocomplete="new-password" class="form-control form-control-sm" placeholder="Repite la contraseña" required style="border: 1.5px solid #cbd5e1; font-size: 0.9rem; height: 38px; border-radius: 8px; color: #0f172a;">
                </div>
              </div>
            </div>
          </div>
          <div class="card-footer px-4 py-3 d-flex justify-content-between align-items-center" style="background-color: #f8fafc; border-top: 1.5px solid #e2e8f0;">
            <span class="text-muted small">Se actualizará la contraseña compartida del equipo.</span>
            <button type="submit" class="btn btn-dark btn-sm font-weight-bold px-3 py-1" style="border-radius: 6px; font-size: 0.82rem; background-color: #0f172a; border-color: #0f172a;">
              Actualizar Contraseña
            </button>
          </div>
        </form>
      </div>

      <!-- SECCIÓN 4: BORRAR EQUIPO (ZONA DE PELIGRO) -->
      <div class="card mb-4 shadow-sm" style="border: 1.5px solid #fecaca; border-radius: 12px; background-color: #fffaf0; overflow: hidden;">
        <div class="card-body p-4">
          <h5 class="font-weight-bold mb-1 text-danger" style="font-size: 1.05rem;">
            Borrar Equipo
          </h5>
          <p class="text-muted mb-3" style="font-size: 0.84rem; line-height: 1.5;">
            Esta acción elimina de forma permanente la cuenta del equipo, su directorio de integrantes y sus solicitudes asociadas.
          </p>
          <button type="button" class="btn btn-outline-danger btn-sm font-weight-bold px-3 py-2" data-toggle="modal" data-target="#modalDeleteTeam" style="border-radius: 6px; font-size: 0.82rem;">
            Borrar Equipo
          </button>
        </div>
      </div>

    </div>

    <!-- COLUMNA LATERAL: INTEGRANTES DEL EQUIPO -->
    <div class="col-lg-5 mb-4">
      <div class="card shadow-sm" style="border: 1.5px solid #e2e8f0; border-radius: 12px; background-color: #ffffff; overflow: hidden;">
        <div class="card-header px-4 py-3 bg-white border-bottom d-flex align-items-center justify-content-between flex-wrap" style="border-bottom: 1.5px solid #e2e8f0 !important; gap: 8px;">
          <div>
            <h5 class="font-weight-bold mb-0" style="color: #0f172a; font-size: 1.05rem;">
              Integrantes del Equipo
            </h5>
            <small class="text-muted" style="font-size: 0.78rem;">
              Personaliza el avatar, rol y perfiles para cambio de usuario y asignaciones.
            </small>
          </div>
          <button type="button" class="btn btn-dark btn-sm font-weight-bold d-flex align-items-center" data-toggle="modal" data-target="#modalAddTeamMember" style="border-radius: 6px; font-size: 0.8rem; background-color: #0f172a; border-color: #0f172a; padding: 6px 12px; gap: 6px;">
            <svg class="c-icon" style="width: 14px; height: 14px;">
              <use xlink:href="vendors/@coreui/icons/svg/free.svg#cil-user-plus"></use>
            </svg>
            <span>Agregar Integrante</span>
          </button>
        </div>
        <div class="card-body p-3" style="background-color: #f8fafc;">

          <?php if (empty($team_members)): ?>
            <div class="text-center p-4 bg-white rounded" style="border: 1.5px dashed #cbd5e1; border-radius: 10px;">
              <div class="font-weight-bold text-dark mb-1" style="font-size: 0.92rem;">Aún no hay integrantes registrados</div>
              <p class="text-muted small mb-3">Registra a los miembros de tu equipo para asignarles solicitudes y operar con Cambio de Usuario.</p>
              <button type="button" class="btn btn-dark btn-sm font-weight-bold px-3 py-1" data-toggle="modal" data-target="#modalAddTeamMember" style="border-radius: 6px; background-color: #0f172a; border-color: #0f172a;">
                + Agregar primer integrante
              </button>
            </div>
          <?php else: ?>
            <div class="accordion" id="accordionTeamMembers">
              <?php foreach ($team_members as $m):
                $mid = intval($m->id);
                $bg = $avatar_palette[$mid % count($avatar_palette)];
                $m_parts = preg_split('/\s+/', trim($m->name));
                $initials = strtoupper(substr($m_parts[0] ?? 'I', 0, 1) . substr($m_parts[1] ?? '', 0, 1));
                $collapse_id = "collapseMember_" . $mid;
                $is_active_member = ($active_member_id === $mid);
              ?>
                <div class="card mb-2 shadow-sm border-0" style="border-radius: 10px; overflow: hidden; border: 1.5px solid <?php echo $is_active_member ? '#6366f1' : '#e2e8f0'; ?> !important;">

                  <!-- Encabezado del Integrante (Contraído por defecto) -->
                  <div class="card-header bg-white p-3 d-flex align-items-center justify-content-between" style="cursor: pointer;" data-toggle="collapse" data-target="#<?php echo $collapse_id; ?>" aria-expanded="false">
                    <div class="d-flex align-items-center">
                      <div class="mr-3 flex-shrink-0">
                        <?php if (!empty($m->image) && file_exists($m->image)): ?>
                          <img src="<?php echo htmlspecialchars($m->image, ENT_QUOTES, "UTF-8"); ?>" alt="<?php echo htmlspecialchars($m->name, ENT_QUOTES, "UTF-8"); ?>" style="width: 38px; height: 38px; border-radius: 8px; object-fit: cover; border: 1px solid #cbd5e1;">
                        <?php else: ?>
                          <div class="d-flex align-items-center justify-content-center font-weight-bold text-white shadow-sm" style="width: 38px; height: 38px; border-radius: 8px; background-color: <?php echo $bg; ?>; font-size: 0.85rem;">
                            <?php echo htmlspecialchars($initials ?: 'I', ENT_QUOTES, "UTF-8"); ?>
                          </div>
                        <?php endif; ?>
                      </div>
                      <div>
                        <div class="font-weight-bold" style="color: #0f172a; font-size: 0.9rem;">
                          <?php echo htmlspecialchars($m->name, ENT_QUOTES, "UTF-8"); ?>
                          <?php if ($is_active_member): ?>
                            <span class="badge ml-1" style="background-color: #eef2ff; color: #4338ca; font-size: 0.66rem; border: 1px solid #c7d2fe;">Activo</span>
                          <?php endif; ?>
                        </div>
                        <div class="small font-weight-bold" style="color: #64748b; font-size: 0.74rem;">
                          <?php echo htmlspecialchars($m->getRoleTitle(), ENT_QUOTES, "UTF-8"); ?>
                        </div>
                      </div>
                    </div>
                    <span class="badge badge-light border text-primary font-weight-bold px-2 py-1" style="font-size: 0.7rem; border-radius: 6px;">
                      Editar
                    </span>
                  </div>

                  <!-- Formulario Plegable para Editar Integrante -->
                  <div id="<?php echo $collapse_id; ?>" class="collapse" data-parent="#accordionTeamMembers">
                    <div class="card-body p-3 bg-white border-top" style="border-top: 1.5px solid #f1f5f9 !important;">
                      <form method="post" action="./?action=teamsettings&opt=updatemember" enctype="multipart/form-data" class="m-0">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($team_settings_token, ENT_QUOTES, "UTF-8"); ?>">
                        <input type="hidden" name="member_id" value="<?php echo $mid; ?>">

                        <div class="form-group mb-2">
                          <label class="font-weight-bold text-uppercase small text-muted" style="font-size: 0.7rem;">Nombre completo *</label>
                          <input type="text" name="member_name" maxlength="100" class="form-control form-control-sm font-weight-500" value="<?php echo htmlspecialchars($m->name, ENT_QUOTES, "UTF-8"); ?>" required style="border: 1.5px solid #cbd5e1; border-radius: 6px;">
                        </div>

                        <div class="form-group mb-2">
                          <label class="font-weight-bold text-uppercase small text-muted" style="font-size: 0.7rem;">Rol en el equipo *</label>
                          <input type="text" name="role_title" maxlength="150" class="form-control form-control-sm font-weight-500" value="<?php echo htmlspecialchars($m->role_title, ENT_QUOTES, "UTF-8"); ?>" required style="border: 1.5px solid #cbd5e1; border-radius: 6px;">
                        </div>

                        <div class="form-group mb-3">
                          <label class="font-weight-bold text-uppercase small text-muted" style="font-size: 0.7rem;">Cambiar Avatar:</label>
                          <input type="file" name="member_image" class="form-control-file form-control-sm" accept="image/png,image/jpeg,image/webp" style="font-size: 0.8rem;">
                          <small class="text-muted d-block mt-1" style="font-size: 0.72rem;">PNG, JPG o WEBP; máximo 2 MB.</small>
                        </div>

                        <div class="d-flex justify-content-between align-items-center flex-wrap" style="gap: 8px;">
                          <a href="./?action=access&opt=switchuser&member_id=<?php echo $mid; ?>&return_to=<?php echo urlencode('./?view=devcockpit&dev_id=' . $mid); ?>" class="btn btn-outline-secondary btn-sm font-weight-bold px-2" style="border-radius: 6px; font-size: 0.76rem;">
                            Operar como <?php echo htmlspecialchars(explode(' ', trim($m->name))[0], ENT_QUOTES, "UTF-8"); ?>
                          </a>
                          <button type="submit" class="btn btn-primary btn-sm font-weight-bold px-3" style="background-color: #2563eb; border-color: #2563eb; border-radius: 6px; font-size: 0.8rem;">
                            Guardar Datos
                          </button>
                        </div>
                      </form>

                      <div class="mt-3 pt-2 border-top text-right" style="border-top: 1px solid #f1f5f9 !important;">
                        <form method="post" action="./?action=teamsettings&opt=deletemember" onsubmit="return confirm('¿Eliminar este integrante del equipo? Sus solicitudes pasarán a Sin asignar.');" class="m-0">
                          <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($team_settings_token, ENT_QUOTES, "UTF-8"); ?>">
                          <input type="hidden" name="member_id" value="<?php echo $mid; ?>">
                          <button type="submit" class="btn btn-link btn-sm text-danger p-0 font-weight-bold" style="font-size: 0.76rem;">
                            Eliminar integrante
                          </button>
                        </form>
                      </div>
                    </div>
                  </div>

                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>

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
        <h5 class="modal-title font-weight-bold mb-0">¿Estás seguro de borrar este equipo?</h5>
        <button type="button" class="close text-white" data-dismiss="modal" aria-label="Cerrar">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <form method="post" action="./?action=teamsettings&opt=deleteteam" class="m-0">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($team_settings_token, ENT_QUOTES, "UTF-8"); ?>">
        <div class="modal-body p-4 bg-white">
          <p class="text-muted mb-3" style="font-size: 0.9rem; line-height: 1.5;">
            Esta acción eliminará permanentemente el equipo <strong>"<?php echo htmlspecialchars($team_account->name, ENT_QUOTES, "UTF-8"); ?>"</strong>, sus integrantes registrados y sus solicitudes asociadas.
          </p>
          <div class="p-3 rounded mb-3" style="background-color: #fff5f5; border: 1px solid #fed7d7;">
            <span class="small font-weight-bold text-danger">Atención: Esta acción no se puede deshacer.</span>
          </div>
          <div class="form-group mb-0">
            <label class="font-weight-bold text-uppercase small text-muted mb-1" style="font-size: 0.7rem;">Confirma con la contraseña del equipo *</label>
            <input type="password" name="confirm_password" class="form-control form-control-sm" placeholder="Contraseña actual del equipo" required style="border: 1.5px solid #cbd5e1; border-radius: 6px; height: 38px;">
          </div>
        </div>
        <div class="modal-footer py-2 px-3 bg-light border-top d-flex justify-content-between">
          <button type="button" class="btn btn-secondary btn-sm font-weight-bold" data-dismiss="modal">Cancelar</button>
          <button type="submit" class="btn btn-danger btn-sm font-weight-bold px-3">
            Sí, Borrar Equipo
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Modal Agregar Integrante -->
<div class="modal fade" id="modalAddTeamMember" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered" role="document" style="max-width: 540px;">
    <div class="modal-content border-0 shadow-lg" style="border-radius: 12px; overflow: hidden;">
      <div class="modal-header py-3 px-4 bg-white border-bottom" style="border-bottom: 1.5px solid #e2e8f0 !important;">
        <div>
          <h5 class="modal-title font-weight-bold mb-0" style="color: #0f172a; font-size: 1.05rem;">
            Agregar Integrante al Equipo
          </h5>
          <small class="text-muted" style="font-size: 0.78rem;">
            Registra un nuevo colaborador en el directorio privado de <?php echo htmlspecialchars($team_account->name, ENT_QUOTES, "UTF-8"); ?>
          </small>
        </div>
        <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <form method="post" action="./?action=teamsettings&opt=addmember" enctype="multipart/form-data" class="m-0">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($team_settings_token, ENT_QUOTES, "UTF-8"); ?>">
        <div class="modal-body p-4 bg-white">
          <div class="form-group mb-3">
            <label class="font-weight-bold text-uppercase small text-muted" style="font-size: 0.7rem;">Nombre completo *</label>
            <input type="text" name="member_name" maxlength="100" class="form-control form-control-sm font-weight-500" placeholder="Ej. Carlos Mendoza" required style="border: 1.5px solid #cbd5e1; border-radius: 6px; height: 38px;">
          </div>

          <div class="form-group mb-3">
            <label class="font-weight-bold text-uppercase small text-muted" style="font-size: 0.7rem;">Rol en el equipo *</label>
            <input type="text" name="role_title" maxlength="150" class="form-control form-control-sm font-weight-500" placeholder="Ej. Especialista de Comunicación Interna" required style="border: 1.5px solid #cbd5e1; border-radius: 6px; height: 38px;">
          </div>

          <div class="form-group mb-0">
            <label class="font-weight-bold text-uppercase small text-muted" style="font-size: 0.7rem;">Avatar / Foto (Opcional):</label>
            <input type="file" name="member_image" class="form-control-file form-control-sm" accept="image/png,image/jpeg,image/webp" style="font-size: 0.82rem;">
            <small class="text-muted d-block mt-1" style="font-size: 0.74rem;">Formato cuadrado PNG, JPG o WEBP (máximo 2 MB).</small>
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
