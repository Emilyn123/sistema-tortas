<?php
include 'conexion.php';
if (isset($_POST['folio'])) {
    $folio = $_POST['folio'];
    // Cambiamos el estado a 'entregado' para que ya no aparezca en las consultas
    $sql = "UPDATE ordenes SET estado_cocina = 'entregado' WHERE folio = ?";
    $pdo->prepare($sql)->execute([$folio]);
    echo "success";
}
?>