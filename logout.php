<?php
session_start();
session_unset();
session_destroy();

// Intentamos redirigir por PHP primero
if (!headers_sent()) {
    header("Location: index.php");
    exit();
} else {
    // Si falla el header, este código de JS te saca sí o sí
    echo '<script type="text/javascript">window.location.href="index.php";</script>';
    exit();
}
?>