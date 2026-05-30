<?php
// Desactivar visualización de errores HTML para que no rompan el JSON
ini_set('display_errors', 0);
include 'conexion.php';
header('Content-Type: application/json');

// Forma más compatible de recibir el folio
$folio = isset($_GET['folio']) ? $_GET['folio'] : '';

if (empty($folio)) {
    echo json_encode(['status' => 'error', 'message' => 'Folio no recibido']);
    exit;
}

try {
    // Consulta directa a tu tabla detalles_orden
    $sql = "SELECT nombre_producto as nombre, ingredientes, precio 
            FROM detalles_orden 
            WHERE folio_orden = :folio";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['folio' => $folio]);
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Siempre devolvemos éxito, pero enviamos los items (vacíos o llenos)
    echo json_encode([
        'status' => 'success', 
        'items' => $items ? $items : []
    ]);

} catch (PDOException $e) {
    echo json_encode([
        'status' => 'error', 
        'message' => 'Error de base de datos'
    ]);
}
exit;