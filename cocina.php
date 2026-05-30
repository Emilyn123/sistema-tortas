<?php 
session_start(); 
include 'conexion.php'; 

// Seguridad: Solo admin y cocina pueden entrar
if (!isset($_SESSION['rol']) || ($_SESSION['rol'] != 'cocina' && $_SESSION['rol'] != 'admin')) {
    header("Location: index.php");
    exit();
}

$nombre_usuario = $_SESSION['nombre'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <link rel="stylesheet" href="estilos.css"> 
    <title>Panel de Cocina</title>
    <style>
        /* Ajustes específicos para que las órdenes se vean en cuadrícula */
        .grid-cocina { 
            display: grid; 
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr)); 
            gap: 20px; 
            min-height: 60vh;
        }
        .orden-card { 
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        .lista-ingredientes {
            background: #f9f9f9;
            padding: 10px;
            border-radius: 5px;
            margin: 10px 0;
            font-size: 1.1rem;
        }
        .estado-badge {
            padding: 4px 10px;
            border-radius: 10px;
            font-size: 0.8rem;
            font-weight: bold;
            text-transform: uppercase;
        }
        .recibido { background: #e0e0e0; color: #666; }
        .proceso { background: #fff3cd; color: #856404; border: 1px solid #ffeeba; }

        .barra-navegacion {
        background-color: #3D2011;
        padding: 15px;
        display: flex;
        justify-content: center;
        gap: 20px;
        box-shadow: 0 4px 8px rgba(0,0,0,0.2);
        }
        .boton-nav {
            color: white;
            text-decoration: none;
            font-weight: bold;
            padding: 8px 15px;
            border-radius: 5px;
            font-family: Arial, sans-serif;
            transition: 0.3s;
        }

        /* ESTO ES LO QUE TE FALTABA: */
        .activo {
            background-color: #FF6700 !important; /* El color naranja */
            color: white !important;
        }
        
        .boton-nav:hover {
            background-color: rgba(255, 103, 0, 0.5);
        }
    </style>
</head>
<body>

<nav class="barra-navegacion">
    <a href="mesero.php" class="boton-nav">🛒 Mesero</a>
    <a href="cocina.php" class="boton-nav activo">👨‍🍳 Cocina</a>
    <a href="inventario.php" class="boton-nav">📦 Inventario</a>
    <a href="ventas.php" class="boton-nav">📊 Ventas</a>
    <a href="logout.php" class="boton-nav">Cerrar sesión 🚪</a>
</nav>

<div class="contenedor">
    <div class="navbar" style="background-color: white; padding: 15px 25px; border-radius: 10px; border-bottom: 2px solid var(--crema); display: flex; align-items: center; justify-content: space-between; margin-bottom: 20px;">
        <h1 style="color: var(--cafe); margin: 0; font-size: 1.6rem;">👨‍🍳 Pedidos en Cocina</h1>
        <div style="color: #666; font-size: 0.9rem;">
            <strong>📍 Usuario:</strong> <?php echo $nombre_usuario; ?>
        </div>
    </div>

    <?php
    $sqlAlertas = "SELECT nombre, stock_global, stock_minimo FROM insumos WHERE stock_global <= stock_minimo";
    $resAlertas = $pdo->query($sqlAlertas);
    while($alerta = $resAlertas->fetch(PDO::FETCH_ASSOC)) {
        echo "<div class='alerta-stock'>⚠️ stock bajo: " . $alerta['nombre'] . " (Quedan: " . $alerta['stock_global'] . ")</div>";
    }
    ?>

    <div class="grid-cocina">
        <?php
        // Consultamos órdenes que están en cocina
        $sql = "SELECT * FROM ordenes WHERE estado_cocina IN ('en cocina', 'en proceso') ORDER BY fecha_hora ASC";
        $ordenes = $pdo->query($sql);
        
        if ($ordenes->rowCount() == 0) {
            echo "<p style='text-align:center; grid-column: 1/-1; color: #888;'>No hay pedidos pendientes por ahora. ¡Buen trabajo!</p>";
        }

        while($o = $ordenes->fetch(PDO::FETCH_ASSOC)): 
        ?>
        <div class="card orden-card">
            <div>
                <div style="display:flex; justify-content:space-between; align-items: center;">
                    <strong>Folio: <?php echo $o['folio']; ?></strong>
                    <span class="estado-badge <?php echo ($o['estado_cocina'] == 'en cocina') ? 'recibido' : 'proceso'; ?>">
                        <?php echo $o['estado_cocina']; ?>
                    </span>
                </div>
                <p><small>🕒 <?php echo date('H:i', strtotime($o['fecha_hora'])); ?> - <?php echo strtoupper($o['tipo']); ?></small></p>
                <hr>
                
                <div class="lista-ingredientes">
                    <?php
                    // Buscamos los detalles de cada orden
                    $stmtDet = $pdo->prepare("SELECT * FROM detalles_orden WHERE folio_orden = ?");
                    $stmtDet->execute([$o['folio']]);

                    $detalles = $stmtDet->fetchAll(PDO::FETCH_ASSOC);

                    // 2. Si encontró algo, lo mostramos
                    if (count($detalles) > 0) {
                        foreach ($detalles as $d) {
                            echo "<div style='margin-bottom: 8px;'>";
                            echo "<strong>• " . $d['nombre_producto'] . "</strong><br>";
                            echo "<small style='color: #555; margin-left: 15px;'>Ingredientes: " . $d['ingredientes'] . "</small>";
                            echo "</div>";
                        }
                    } 
                    // 3. Si no encontró nada, nos avisa con el texto en rojo
                    else {
                        echo "<p style='color:red; font-size:0.8rem;'>⚠️ Sin detalles registrados</p>";
                    }
                    ?>
                </div>
            </div>

            <div style="margin-top: 15px;">
                <?php if($o['estado_cocina'] == 'en cocina'): ?>
                    <button class="btn" style="width: 100%;" onclick="cambiarEstado(<?php echo $o['id']; ?>, 'en proceso')">EMPEZAR PREPARACIÓN 🔪</button>
                <?php else: ?>
                    <button class="btn" style="width: 100%; background-color: #28a745;" onclick="cambiarEstado(<?php echo $o['id']; ?>, 'listo')">MARCAR COMO LISTO ✅</button>
                <?php endif; ?>
            </div>
        </div>
        <?php endwhile; ?>
    </div>
</div>

<script>
function cambiarEstado(id, nuevoEstado) {
    const datos = new URLSearchParams();
    datos.append('id', id);
    datos.append('estado', nuevoEstado);

    fetch('actualizar_estado_cocina.php', {
        method: 'POST',
        body: datos
    })
    .then(res => res.text())
    .then(res => {
        if(res.trim() === 'success') {
            location.reload(); // Recargamos para ver los cambios
        } else {
            alert("Error al actualizar: " + res);
        }
    });
}
</script>
</body>
</html>