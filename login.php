<?php
include 'conexion.php';
session_start();

// Solo validar si se envió el formulario
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['usuario'])) {
    
    $user = $_POST['usuario'];
    $pass = $_POST['password'];
    $rol  = $_POST['rol'];

    $sql = "SELECT * FROM usuarios WHERE usuario = ? AND password = ? AND rol = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$user, $pass, $rol]);
    $usuario = $stmt->fetch();

    if ($usuario) {
        $_SESSION['usuario_id'] = $usuario['id'];
        $_SESSION['rol'] = $usuario['rol'];
        $_SESSION['nombre'] = $usuario['nombre'];

        if($rol == 'admin') {
            header("Location: admin_menu.php");
        } else {
            header("Location: $rol.php");
        }
        exit(); 
    } else {
        echo "<script>alert('Datos incorrectos'); window.location='login.php';</script>";
        exit();
    }
}
// SI LLEGAMOS AQUÍ, ES PORQUE NO SE ENVIÓ NADA (O CERRASTE SESIÓN)
// EL HTML SIGUE ABAJO...
?>
<!DOCTYPE html>
<html>
<head>
    <title>Login</title>
</head>
<body>
    </body>
</html>