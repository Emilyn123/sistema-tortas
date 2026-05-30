<?php
include 'conexion.php';

if (isset($_POST['id'])) {
    $id = $_POST['id'];
    $stock = $_POST['stock'];
    $rinde = $_POST['rinde'];
    $minimo = $_POST['minimo'];

    try {
        $sql = "UPDATE insumos SET 
                stock_global = ?, 
                rendimiento_por_unidad = ?, 
                stock_minimo = ? 
                WHERE id = ?";
        
        $stmt = $pdo->prepare($sql);
        if ($stmt->execute([$stock, $rinde, $minimo, $id])) {
            echo "success";
        } else {
            echo "error";
        }
    } catch (Exception $e) {
        echo $e->getMessage();
    }
}
?>