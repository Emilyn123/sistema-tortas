<?php
include 'conexion.php';

if (isset($_POST['id']) && isset($_POST['estado'])) {
    $id = $_POST['id'];
    $estado = $_POST['estado'];

    try {
        // Actualizamos el campo estado_cocina en la tabla ordenes
        $sql = "UPDATE ordenes SET estado_cocina = ? WHERE id = ?";
        $stmt = $pdo->prepare($sql);
        
        if ($stmt->execute([$estado, $id])) {
            echo "success";
        } else {
            echo "error";
        }
    } catch (Exception $e) {
        echo $e->getMessage();
    }
}
?>