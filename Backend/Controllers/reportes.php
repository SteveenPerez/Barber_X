<?php
// Recibe solicitudes para consultar y descargar reportes. POO: no aplica un pilar; delega en una funcion (linea 8).
// Capa: controlador PHP que recibe solicitudes HTTP y delega al servicio.
// Importa dependencias necesarias para que esta capa trabaje con servicios, controladores o MySQL.
require_once __DIR__ . "/ApiResponse.php";
require_once __DIR__ . "/../services/reportes.php";

sendApiResponse("handleReportesService");
