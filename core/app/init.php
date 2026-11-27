<?php

/// en caso de que el parametro action este definido evitamos que se muestre
/// el layout por defecto y ejecutamos el action sin mostrar nada de vista
if(!isset($_GET["action"])){
    // Si se solicita la vista pública de reporte externo, cargarla directamente
    if(isset($_GET["view"]) && $_GET["view"] == "externalreport"){
        include "core/app/view/externalreport-view.php";
    }else{
        Module::loadLayout("index");
    }
}else{
    Action::load($_GET["action"]);
}

?>
