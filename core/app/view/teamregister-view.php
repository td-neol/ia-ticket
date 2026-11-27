<div class="card asiste-auth-card">
  <div class="card-body asiste-auth-panel">
    <div class="asiste-brand">Asiste<small>by Psicofarma Tech</small></div>
    <h2 class="h4 font-weight-bold mt-4 mb-2">Registra tu equipo</h2>
    <p class="text-muted mb-4">Crea un espacio privado para organizar las solicitudes de tu equipo.</p>

    <?php if(isset($_GET["err"])): ?>
      <?php
        $registrationErrors = [
          "team" => "Escribe un nombre de equipo de hasta 50 caracteres.",
          "password" => "La contraseña debe tener al menos 8 caracteres.",
          "confirm" => "Las contraseñas no coinciden.",
          "exists" => "Ese nombre de equipo ya está registrado."
        ];
        $registrationErrorKey = is_string($_GET["err"]) ? $_GET["err"] : "";
        $registrationError = $registrationErrors[$registrationErrorKey] ?? "No se pudo registrar el equipo.";
      ?>
      <div class="alert alert-danger py-2"><?php echo htmlspecialchars($registrationError, ENT_QUOTES, "UTF-8"); ?></div>
    <?php endif; ?>

    <?php $teamValue = isset($_GET["team"]) && is_string($_GET["team"]) ? $_GET["team"] : ""; ?>
    <form method="post" action="./?action=access&opt=registerteam">
      <div class="form-group">
        <label for="team-name" class="font-weight-bold">Nombre del equipo</label>
        <input id="team-name" class="form-control" type="text" name="team" maxlength="50" autocomplete="organization" value="<?php echo htmlspecialchars($teamValue, ENT_QUOTES, "UTF-8"); ?>" required>
      </div>
      <div class="form-group">
        <label for="team-password" class="font-weight-bold">Contraseña compartida</label>
        <input id="team-password" class="form-control" type="password" name="password" minlength="8" autocomplete="new-password" required>
        <small class="form-text text-muted">Usa al menos 8 caracteres y compártela solo con integrantes autorizados.</small>
      </div>
      <div class="form-group">
        <label for="team-password-confirm" class="font-weight-bold">Confirma la contraseña</label>
        <input id="team-password-confirm" class="form-control" type="password" name="confirm_password" minlength="8" autocomplete="new-password" required>
      </div>
      <button class="btn btn-primary btn-block py-2 font-weight-bold" type="submit">Crear espacio de equipo</button>
    </form>

    <div class="text-center mt-4">
      <a href="./">Volver al inicio de sesión</a>
    </div>
  </div>
</div>
