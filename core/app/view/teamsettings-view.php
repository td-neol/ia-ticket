<?php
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
$error_messages = [
    "name" => "Escribe un nombre de equipo de hasta 50 caracteres.",
    "exists" => "Ese nombre de equipo ya está en uso.",
    "current_password" => "La contraseña actual no es correcta.",
    "password" => "La nueva contraseña debe tener al menos 8 caracteres.",
    "confirm" => "La confirmación no coincide con la nueva contraseña.",
    "avatar" => "Selecciona una imagen PNG, JPG o WEBP de hasta 2 MB.",
    "member" => "Completa el nombre y el puesto del integrante dentro de los límites permitidos.",
    "member_avatar" => "La foto debe ser PNG, JPG o WEBP y no superar 2 MB.",
    "member_not_found" => "No se encontró ese integrante en tu equipo."
];
?>

<div class="container-fluid px-0 px-md-3 py-2">
  <div class="mb-4 pb-3 border-bottom" style="border-bottom: 1.5px solid #e2e8f0 !important;">
    <span class="badge badge-light border mb-2">Equipo</span>
    <h2 class="font-weight-bold mb-1" style="color: #0f172a;">Configuración del equipo</h2>
    <p class="text-muted mb-0">Administra la identidad, el acceso y el directorio privado de tu equipo.</p>
  </div>

  <?php if ($saved === "name"): ?>
    <div class="alert alert-success">El nombre del equipo se actualizó correctamente.</div>
  <?php elseif ($saved === "password"): ?>
    <div class="alert alert-success">La contraseña compartida se actualizó correctamente.</div>
  <?php elseif ($saved === "avatar"): ?>
    <div class="alert alert-success">El avatar del equipo se actualizó correctamente.</div>
  <?php elseif ($saved === "member"): ?>
    <div class="alert alert-success">El integrante se agregó correctamente.</div>
  <?php elseif ($saved === "member_updated"): ?>
    <div class="alert alert-success">Los datos del integrante se actualizaron correctamente.</div>
  <?php elseif ($saved === "member_deleted"): ?>
    <div class="alert alert-success">El integrante se eliminó del directorio del equipo.</div>
  <?php endif; ?>

  <?php if (isset($error_messages[$error])): ?>
    <div class="alert alert-danger"><?php echo htmlspecialchars($error_messages[$error], ENT_QUOTES, "UTF-8"); ?></div>
  <?php endif; ?>

  <div class="row">
    <div class="col-lg-8">
      <div class="card mb-4 shadow-sm">
        <div class="card-body">
          <h5 class="font-weight-bold">Nombre del equipo</h5>
          <p class="text-muted">Este nombre también será el identificador que usarán los integrantes para iniciar sesión.</p>
          <form method="post" action="./?action=teamsettings&opt=updatename">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($team_settings_token, ENT_QUOTES, "UTF-8"); ?>">
            <div class="form-group">
              <label for="team-name">Nombre</label>
              <input id="team-name" class="form-control" type="text" name="team_name" maxlength="50" value="<?php echo htmlspecialchars($team_account->name, ENT_QUOTES, "UTF-8"); ?>" required>
            </div>
            <button type="submit" class="btn btn-primary">Guardar nombre</button>
          </form>
        </div>
      </div>

      <div class="card mb-4 shadow-sm">
        <div class="card-body">
          <h5 class="font-weight-bold">Avatar del equipo</h5>
          <p class="text-muted">Este avatar se mostrará en el menú de tu espacio de equipo.</p>
          <div class="d-flex align-items-center flex-wrap mb-3" style="gap: 16px;">
            <?php if (!empty($team_account->image) && file_exists($team_account->image)): ?>
              <img src="<?php echo htmlspecialchars($team_account->image, ENT_QUOTES, "UTF-8"); ?>" alt="Avatar del equipo" style="width: 72px; height: 72px; object-fit: cover; border-radius: 12px; border: 1px solid #cbd5e1;">
            <?php else: ?>
              <div class="d-flex align-items-center justify-content-center font-weight-bold text-white" style="width: 72px; height: 72px; border-radius: 12px; background: #334155;">
                <?php echo htmlspecialchars(strtoupper(substr($team_account->name, 0, 2)), ENT_QUOTES, "UTF-8"); ?>
              </div>
            <?php endif; ?>
          </div>
          <form method="post" action="./?action=teamsettings&opt=updateavatar" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($team_settings_token, ENT_QUOTES, "UTF-8"); ?>">
            <div class="form-group">
              <label for="team-avatar">Seleccionar imagen</label>
              <input id="team-avatar" class="form-control-file" type="file" name="team_avatar" accept="image/png,image/jpeg,image/webp" required>
              <small class="form-text text-muted">PNG, JPG o WEBP; máximo 2 MB.</small>
            </div>
            <button type="submit" class="btn btn-primary">Guardar avatar</button>
          </form>
        </div>
      </div>

      <div class="card shadow-sm">
        <div class="card-body">
          <h5 class="font-weight-bold">Contraseña compartida</h5>
          <p class="text-muted">Al cambiarla, comparte la nueva contraseña solo con las personas autorizadas del equipo.</p>
          <form method="post" action="./?action=teamsettings&opt=updatepassword">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($team_settings_token, ENT_QUOTES, "UTF-8"); ?>">
            <div class="form-group">
              <label for="current-password">Contraseña actual</label>
              <input id="current-password" class="form-control" type="password" name="current_password" autocomplete="current-password" required>
            </div>
            <div class="form-group">
              <label for="new-password">Nueva contraseña</label>
              <input id="new-password" class="form-control" type="password" name="new_password" minlength="8" autocomplete="new-password" required>
              <small class="form-text text-muted">Usa al menos 8 caracteres.</small>
            </div>
            <div class="form-group">
              <label for="confirm-password">Confirmar nueva contraseña</label>
              <input id="confirm-password" class="form-control" type="password" name="confirm_password" minlength="8" autocomplete="new-password" required>
            </div>
            <button type="submit" class="btn btn-primary">Actualizar contraseña</button>
          </form>
        </div>
      </div>

      <div class="card mt-4 shadow-sm">
        <div class="card-header bg-white">
          <h5 class="font-weight-bold mb-1">Integrantes del equipo</h5>
          <small class="text-muted">Directorio privado del equipo; estos perfiles no tienen acceso individual.</small>
        </div>
        <div class="card-body">
          <form method="post" action="./?action=teamsettings&opt=addmember" enctype="multipart/form-data" class="mb-4">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($team_settings_token, ENT_QUOTES, "UTF-8"); ?>">
            <div class="form-row align-items-end">
              <div class="form-group col-md-4">
                <label for="member-name">Nombre</label>
                <input id="member-name" class="form-control" type="text" name="member_name" maxlength="100" required>
              </div>
              <div class="form-group col-md-4">
                <label for="member-role">Puesto o función</label>
                <input id="member-role" class="form-control" type="text" name="role_title" maxlength="150" required>
              </div>
              <div class="form-group col-md-3">
                <label for="member-image">Foto</label>
                <input id="member-image" class="form-control-file" type="file" name="member_image" accept="image/png,image/jpeg,image/webp">
                <small class="form-text text-muted">Máximo 2 MB.</small>
              </div>
              <div class="form-group col-md-1">
                <button type="submit" class="btn btn-primary btn-block">Agregar</button>
              </div>
            </div>
          </form>

          <?php if (empty($team_members)): ?>
            <p class="text-muted mb-0">Aún no hay integrantes registrados.</p>
          <?php else: ?>
            <?php foreach ($team_members as $member): ?>
              <div class="border rounded p-3 mb-2">
                <div class="d-flex align-items-center mb-3" style="gap: 10px;">
                  <?php if (!empty($member->image) && file_exists($member->image)): ?>
                    <img src="<?php echo htmlspecialchars($member->image, ENT_QUOTES, "UTF-8"); ?>" alt="<?php echo htmlspecialchars($member->name, ENT_QUOTES, "UTF-8"); ?>" style="width: 44px; height: 44px; object-fit: cover; border-radius: 50%; border: 1px solid #cbd5e1;">
                  <?php else: ?>
                    <div class="d-flex align-items-center justify-content-center font-weight-bold text-white" style="width: 44px; height: 44px; border-radius: 50%; background: #475569;">
                      <?php echo htmlspecialchars(strtoupper(substr($member->name, 0, 1)), ENT_QUOTES, "UTF-8"); ?>
                    </div>
                  <?php endif; ?>
                  <div class="small text-muted">Foto del integrante</div>
                </div>
                <form method="post" action="./?action=teamsettings&opt=updatemember" enctype="multipart/form-data" class="mb-2">
                  <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($team_settings_token, ENT_QUOTES, "UTF-8"); ?>">
                  <input type="hidden" name="member_id" value="<?php echo intval($member->id); ?>">
                  <div class="form-row align-items-end">
                    <div class="form-group col-md-4 mb-2">
                      <label for="member-name-<?php echo intval($member->id); ?>">Nombre</label>
                      <input id="member-name-<?php echo intval($member->id); ?>" class="form-control" type="text" name="member_name" maxlength="100" value="<?php echo htmlspecialchars($member->name, ENT_QUOTES, "UTF-8"); ?>" required>
                    </div>
                    <div class="form-group col-md-4 mb-2">
                      <label for="member-role-<?php echo intval($member->id); ?>">Puesto o función</label>
                      <input id="member-role-<?php echo intval($member->id); ?>" class="form-control" type="text" name="role_title" maxlength="150" value="<?php echo htmlspecialchars($member->role_title, ENT_QUOTES, "UTF-8"); ?>" required>
                    </div>
                    <div class="form-group col-md-3 mb-2">
                      <label for="member-image-<?php echo intval($member->id); ?>">Cambiar foto</label>
                      <input id="member-image-<?php echo intval($member->id); ?>" class="form-control-file" type="file" name="member_image" accept="image/png,image/jpeg,image/webp">
                    </div>
                    <div class="form-group col-md-1 mb-2">
                      <button type="submit" class="btn btn-outline-primary btn-block">Guardar</button>
                    </div>
                  </div>
                </form>
                <form method="post" action="./?action=teamsettings&opt=deletemember" onsubmit="return confirm('¿Eliminar este integrante del equipo?');">
                  <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($team_settings_token, ENT_QUOTES, "UTF-8"); ?>">
                  <input type="hidden" name="member_id" value="<?php echo intval($member->id); ?>">
                  <button type="submit" class="btn btn-link btn-sm text-danger p-0">Eliminar integrante</button>
                </form>
              </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</div>
