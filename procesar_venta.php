<?php
include 'conexion.php'; 
header('Content-Type: application/json');

// Recibimos los datos del mesero
$data = json_decode(file_get_contents('php://input'), true);

if ($data) {
    try {
        $pdo->beginTransaction();

        // 1. VALIDACIÓN DE STOCK TOTAL (TODOS LOS INGREDIENTES)
        $necesidad_total = [];

        foreach ($data['items'] as $item) {
            $ingredientes_sel = isset($item['ingredientes']) ? $item['ingredientes'] : [];
            // Forzamos el Bolillo siempre
            if (!in_array('Bolillo', $ingredientes_sel)) { 
                $ingredientes_sel[] = 'Bolillo'; 
            }

            foreach ($ingredientes_sel as $nombre_ing) {
                if (!isset($necesidad_total[$nombre_ing])) { 
                    $necesidad_total[$nombre_ing] = 0; 
                }
                $necesidad_total[$nombre_ing]++; 
            }
        }

        // VALIDACIÓN MATEMÁTICA REAL (Capacidad vs Pedido)
        foreach ($necesidad_total as $nombre_ing => $cantidad_pedida) {
            $stmtVal = $pdo->prepare("SELECT stock_global, en_uso_porciones, rendimiento_por_unidad, nombre FROM insumos WHERE nombre = ?");
            $stmtVal->execute([$nombre_ing]);
            $insumo = $stmtVal->fetch(PDO::FETCH_ASSOC);

            if (!$insumo) {
                throw new Exception("El ingrediente '$nombre_ing' no existe en el inventario.");
            }

            // CAPACIDAD TOTAL = (Paquetes cerrados * Lo que rinde cada uno) + Porciones abiertas
            $stock_global = (float)$insumo['stock_global'];
            $rendimiento = (int)$insumo['rendimiento_por_unidad'];
            $porciones_abiertas = (int)$insumo['en_uso_porciones'];

            $capacidad_total_porciones = ($stock_global * $rendimiento) + $porciones_abiertas;

            if ($capacidad_total_porciones < $cantidad_pedida) {
                // Si la suma total de porciones es menor a lo que pide el mesero, detenemos todo
                throw new Exception("Stock insuficiente de: " . $insumo['nombre'] . ". Solo alcanzan para " . $capacidad_total_porciones . " unidades y el pedido requiere " . $cantidad_pedida);
            }
        }
        // --- FIN DE LA VALIDACIÓN CORREGIDA ---

        // 2. REGISTRAR LA ORDEN
        $sqlOrden = "INSERT INTO ordenes (folio, mesero_id, fecha_hora, tipo, subtotal, iva, total, estado, estado_cocina) 
                     VALUES (:folio, :mesero, NOW(), :tipo, :subtotal, :iva, :total, 'pagado', 'en cocina')";
        
        $stmt = $pdo->prepare($sqlOrden);
        $stmt->execute([
            'folio'    => $data['folio'],
            'mesero'   => $data['mesero_id'],
            'tipo'     => $data['tipo_orden'],
            'subtotal' => $data['subtotal'],
            'iva'      => $data['iva'],
            'total'    => $data['total']
        ]);


        // ... después de insertar en la tabla 'ordenes' ...

foreach ($data['items'] as $item) {
    $sqlDetalle = "INSERT INTO detalles_orden (folio_orden, nombre_producto, ingredientes, precio) 
                   VALUES (:folio, :nombre, :ingredientes, :precio)";
    
    // Convertimos el array de ingredientes a una cadena de texto para guardarlo
    $ingredientes_texto = isset($item['ingredientes']) ? implode(", ", $item['ingredientes']) : "Sin extras";

    $stmtDet = $pdo->prepare($sqlDetalle);
    $stmtDet->execute([
        'folio'        => $data['folio'],
        'nombre'       => $item['nombre'],
        'ingredientes' => $ingredientes_texto,
        'precio'       => $item['precio']
    ]);
}

        // 3. DESCUENTO DE INVENTARIO
        foreach ($data['items'] as $item) {
            $ingredientes = isset($item['ingredientes']) ? $item['ingredientes'] : [];

            if (!in_array('Bolillo', $ingredientes)) {
                $ingredientes[] = 'Bolillo';
            }

            foreach ($ingredientes as $nombre_ing) {
                $sqlBusca = "SELECT id, stock_global, en_uso_porciones, rendimiento_por_unidad FROM insumos WHERE nombre = :nom LIMIT 1";
                $stmtBusca = $pdo->prepare($sqlBusca);
                $stmtBusca->execute(['nom' => $nombre_ing]);
                $insumo = $stmtBusca->fetch(PDO::FETCH_ASSOC);

                if ($insumo) {
                    $en_uso = (int)$insumo['en_uso_porciones'];
                    $global = (float)$insumo['stock_global'];
                    $rinde  = (int)$insumo['rendimiento_por_unidad'];

                    if ($en_uso > 0) {
                        $en_uso--; 
                    } else {
                        if ($global >= 1) {
                            $global--; 
                            $en_uso = $rinde - 1; 
                        }
                    }

                    $sqlUpd = "UPDATE insumos SET stock_global = :g, en_uso_porciones = :p WHERE id = :id";
                    $pdo->prepare($sqlUpd)->execute([
                        'g'  => $global,
                        'p'  => $en_uso,
                        'id' => $insumo['id']
                    ]);
                }
            }
        }

        $pdo->commit();
        echo json_encode(['status' => 'success']);

    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'No se recibieron datos']);
}
?>