<?php 

if(!isset($_SESSION["user_id"])){ Core::redir("./");}
if (UserData::isTeamAccount()) {
    header("Location: ./?view=devcockpit");
    exit;
}
$user= UserData::getById($_SESSION["user_id"]);
// si el id  del usuario no existe.
if($user==null){ Core::redir("./");}

if(isset($_GET["opt"]) && $_GET["opt"]=="all"):?>

<div class="row">
  <div class="col-md-12">
    <div class="card">
      <div class="card-header"><h4>Lista de Usuarios</h4></div>
      <div class="card-body">                  
                
	<!-- <a href="" class="btn btn-secondary"><i class='bi-person'></i> Nuevo</a> -->

  <button class="btn btn-secondary" type="button" onclick="window.location.href='./?view=users&opt=new'">Nuevo</button>
<br><br>
		<?php
		$users = UserData::getAll();
		if(count($users)>0){
			?>
			<div id="DataTables_Table_0_wrapper" class="dataTables_wrapper dt-bootstrap4 no-footer">
			<table class="table table-striped table-bordered datatable dataTable no-footer" id="DataTables_Table_0" role="grid" aria-describedby="DataTables_Table_0_info" style="border-collapse: collapse !important">
			<thead>
			<th>Nombre completo</th>
			<th>Email</th>
      <th>Tipo</th>
			<th></th>
			</thead>
			<?php
			foreach($users as $user):
				?>
				<tr>
				<td><?php echo $user->name." ".$user->lastname; ?></td>
				<td><?php echo $user->email; ?></td>
        <td>
          <?php 
          if($user->kind==1){ echo "Administrador"; }
          else if($user->kind==2){ echo "Usuario normal"; }
          else if($user->kind==3){ echo "Equipo"; }

          ?>
        </td>
				<td style="width:90px;">
          <a href="index.php?view=users&opt=edit&id=<?php echo $user->id;?>" class="btn btn-success">
            <svg class="c-icon">
            <use xlink:href="vendors/@coreui/icons/svg/free.svg#cil-pencil"></use>
            </svg>
          </a>
          <a href="index.php?action=users&opt=del&id=<?php echo $user->id;?>" class="btn btn-danger">
            <svg class="c-icon">
            <use xlink:href="vendors/@coreui/icons/svg/free.svg#cil-trash"></use>
            </svg>
          </a>
				</td>
				</tr>
				<?php	endforeach; ?>
</table>

</div>
<?php		}else{
			?>
			<p class="alert alert-warning">No hay usuarios.</p>
			<?php
		}

		?>
      </div>
    </div>
  </div><!-- /.col-->
</div><!-- /.row-->

<?php elseif(isset($_GET["opt"]) && $_GET["opt"]=="new"):?>

<div class="row">
  <div class="col-md-12">
    <div class="card">
      <div class="card-header"><h4>Agregar Usuario</h4></div>
      <div class="card-body">                  
                
<form class="form-horizontal" method="post" id="addproduct" action="index.php?action=users&opt=add" role="form">
  <div class="form-group">
    <label for="inputEmail1" class="col-lg-2 control-label">Nombre*</label>
    <div class="col-md-6">
      <input type="text" name="name" class="form-control" id="name" placeholder="Nombre">
    </div>
  </div>
  <div class="form-group">
    <label for="inputEmail1" class="col-lg-2 control-label">Apellido*</label>
    <div class="col-md-6">
      <input type="text" name="lastname" required class="form-control" id="lastname" placeholder="Apellido">
    </div>
  </div>
  <div class="form-group">
    <label for="inputEmail1" class="col-lg-2 control-label">Email*</label>
    <div class="col-md-6">
      <input type="text" name="email" class="form-control" id="email" placeholder="Email">
    </div>
  </div>
  <div class="form-group">
    <label for="inputEmail1" class="col-lg-2 control-label">Contrase&ntilde;a</label>
    <div class="col-md-6">
      <input type="password" name="password" class="form-control" id="inputEmail1" placeholder="Contrase&ntilde;a">
    </div>
  </div>

  <div class="form-group">
    <label for="inputEmail1" class="col-lg-2 control-label">Tipo</label>
    <div class="col-md-6">
      <select name="kind" class="form-control" required>
        <option value="2">Usuario normal</option>
        <option value="1">Administrador</option>
      </select>

    </div>
  </div>

  <div class="form-group">
    <div class="col-lg-offset-2 col-lg-10">
      <button type="submit" class="btn btn-primary">Agregar Usuario</button>
    </div>
  </div>
</form>
      </div>
    </div>
  </div><!-- /.col-->
</div><!-- /.row-->


<?php elseif(isset($_GET["opt"]) && $_GET["opt"]=="edit"):?>
<div class="">
<?php $user = UserData::getById($_GET["id"]);?>

<div class="row">
  <div class="col-md-12">
    <div class="card">
      <div class="card-header"><h4>Editar Usuario</h4></div>
      <div class="card-body">                  

		<form class="form-horizontal" method="post" id="addproduct" action="index.php?action=users&opt=upd" role="form">

  <div class="form-group">
    <label for="inputEmail1" class="col-lg-2 control-label">Nombre*</label>
    <div class="col-md-6">
      <input type="text" name="name" value="<?php echo $user->name;?>" class="form-control" id="name" placeholder="Nombre">
    </div>
  </div>
  <div class="form-group">
    <label for="inputEmail1" class="col-lg-2 control-label">Apellido*</label>
    <div class="col-md-6">
      <input type="text" name="lastname" value="<?php echo $user->lastname;?>" required class="form-control" id="lastname" placeholder="Apellido">
    </div>
  </div>
  <div class="form-group">
    <label for="inputEmail1" class="col-lg-2 control-label">Email*</label>
    <div class="col-md-6">
      <input type="text" name="email" value="<?php echo $user->email;?>" class="form-control" id="email" placeholder="Email">
    </div>
  </div>

  <div class="form-group">
    <label for="inputEmail1" class="col-lg-2 control-label">Contrase&ntilde;a</label>
    <div class="col-md-6">
      <input type="password" name="password" class="form-control" id="inputEmail1" placeholder="Contrase&ntilde;a">
<p class="help-block">La contrase&ntilde;a solo se modificara si escribes algo, en caso contrario no se modifica.</p>
    </div>
  </div>
  <div class="form-group">
    <label for="inputEmail1" class="col-lg-2 control-label">Tipo</label>
    <div class="col-md-6">
      <select name="kind" class="form-control" required>
        <option value="2" <?php if($user->kind==2){ echo "selected"; } ?>>Usuario normal</option>
        <option value="1" <?php if($user->kind==1){ echo "selected"; } ?>>Administrador</option>
        <option value="3" <?php if($user->kind==3){ echo "selected"; } ?>>Equipo</option>
      </select>

    </div>
  </div>
  <div class="form-group">
    <div class="col-lg-offset-2 col-lg-10">
    <input type="hidden" name="user_id" value="<?php echo $user->id;?>">
      <button type="submit" class="btn btn-primary">Actualizar Usuario</button>
    </div>
  </div>
</form>

      </div>
    </div>
  </div><!-- /.col-->
</div><!-- /.row-->

<?php endif; ?>