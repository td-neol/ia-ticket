<div class="container">
  <div class="row justify-content-center">
    <div class="col-md-6">
      <div class="card mx-4">
        <div class="card-body p-4">
          <h1>Registro</h1>
          <p class="text-muted">Crea tu cuenta</p>
          <form method="post" action="./?action=users&opt=register">       
          <div class="input-group mb-3">     
            <div class="input-group-prepend"><span class="input-group-text">
                <svg class="c-icon">
                  <use xlink:href="vendors/@coreui/icons/svg/free.svg#cil-user"></use>
                </svg></span></div>
            <input class="form-control" type="text" required name="name" class="form-control" placeholder="Nombre">
          </div>
          <div class="input-group mb-3">
            <div class="input-group-prepend"><span class="input-group-text">
                <svg class="c-icon">
                  <use xlink:href="vendors/@coreui/icons/svg/free.svg#cil-user"></use>
                </svg></span></div>
            <input class="form-control" type="text" required name="lastname" class="form-control" placeholder="Apellidos">
          </div>
          <div class="input-group mb-3">
            <div class="input-group-prepend"><span class="input-group-text">
                <svg class="c-icon">
                  <use xlink:href="vendors/@coreui/icons/svg/free.svg#cil-envelope-open"></use>
                </svg></span></div>
            <input class="form-control" type="text" required name="email" class="form-control" placeholder="Email">
          </div>
          <div class="input-group mb-3">
            <div class="input-group-prepend"><span class="input-group-text">
                <svg class="c-icon">
                  <use xlink:href="vendors/@coreui/icons/svg/free.svg#cil-lock-locked"></use>
                </svg></span></div>
            <input class="form-control" type="password" required name="password" class="form-control" placeholder="Password">
          </div>
          <div class="input-group mb-4">
            <div class="input-group-prepend"><span class="input-group-text">
                <svg class="c-icon">
                  <use xlink:href="vendors/@coreui/icons/svg/free.svg#cil-lock-locked"></use>
                </svg></span></div>
            <input class="form-control" type="password" required name="confirm_password" class="form-control" placeholder="Confirmar Password">
          </div>
          <button class="btn btn-block btn-success" type="submit">Registrarse</button>
        </div>
        </form>
        <!-- <div class="card-footer p-4">
          <div class="row">
            <div class="col-6">
              <button class="btn btn-block btn-facebook" type="button"><span>facebook</span></button>
            </div>
            <div class="col-6">
              <button class="btn btn-block btn-twitter" type="button"><span>twitter</span></button>
            </div>
          </div>
        </div> -->
      </div>
    </div>
  </div>
</div>

<?php
//$user = UserData::getBy("id",2);
//$user->del();
//print_r($user);
?>