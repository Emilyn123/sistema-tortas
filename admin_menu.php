<?php
session_start();
if($_SESSION['rol'] != 'admin') die("Acceso denegado");
?>
<!DOCTYPE html>
<html>
<head>
    <link rel="stylesheet" href="estilos.css">
    <title>Panel Administrador</title>
</head>
<body>
    <div class="navbar"><span>ADMINISTRACIÓN CENTRAL</span></div>
    <div class="contenedor" style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
        <a href="mesero.php" class="card" style="text-decoration:none; color:var(--cafe)"><h3>🛒 Módulo Mesero</h3></a>
        <a href="cocina.php" class="card" style="text-decoration:none; color:var(--cafe)"><h3>🍳 Módulo Cocina</h3></a>
        <a href="inventario.php" class="card" style="text-decoration:none; color:var(--cafe)"><h3>📦 Módulo Inventario</h3></a>
        <a href="ventas.php" class="card" style="text-decoration:none; color:var(--cafe)"><h3>📊 Historial Ventas</h3></a>
    </div>
</body>
</html>