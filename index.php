<?php session_start(); ?>
<!DOCTYPE html>
<html>
<head>
    <link rel="stylesheet" href="estilos.css">
    <title>Acceso al Sistema</title>
    <style>
        .login-box { width: 350px; margin: 100px auto; text-align: center; }
        select, input { width: 100%; padding: 10px; margin: 10px 0; border: 1px solid var(--cafe); }
    </style>
</head>
<body>
    <div class="login-box card">
        <h2 style="color:var(--rojo)">BIENVENIDO</h2>
        <form action="login.php" method="POST">
            <select name="rol">
                <option value="mesero">Mesero</option>
                <option value="cocina">Cocina</option>
                <option value="inventario">Inventario</option>
                <option value="admin">Administrador</option>
            </select>
            <input type="text" name="usuario" placeholder="Usuario" required>
            <input type="password" name="password" placeholder="Contraseña" required>
            <button type="submit" class="btn">INGRESAR</button>
        </form>
    </div>
</body>
</html>