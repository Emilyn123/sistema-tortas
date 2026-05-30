<?php 
session_start(); 
include 'conexion.php'; 

// 1. CONFIGURACIÓN DE HORA
date_default_timezone_set('America/Mexico_City'); 

if (!isset($_SESSION['rol']) || $_SESSION['rol'] != 'admin') {
    header("Location: index.php");
    exit();
}

// 2. CAPTURAR FECHAS (Por defecto hoy)
$fecha_inicio = isset($_GET['desde']) ? $_GET['desde'] : date('Y-m-d');
$fecha_fin    = isset($_GET['hasta']) ? $_GET['hasta'] : date('Y-m-d');

try {
    // 3. CÁLCULO DE GANANCIAS
    $sql_total = "SELECT SUM(total) as gran_total FROM ordenes 
                  WHERE DATE(fecha_hora) >= :desde 
                  AND DATE(fecha_hora) <= :hasta 
                  AND (estado = 'pagado' OR estado = 'PAGADO')";
    
    $stmt_total = $pdo->prepare($sql_total);
    $stmt_total->execute(array('desde' => $fecha_inicio, 'hasta' => $fecha_fin));
    $fila_resumen = $stmt_total->fetch(PDO::FETCH_ASSOC);
    $ganancia_rango = ($fila_resumen['gran_total']) ? $fila_resumen['gran_total'] : 0;

    // 4. CONSULTA DE ÓRDENES (Traemos mesero_id y mesero_nombre)
    $sql_ventas = "SELECT o.*, u.nombre as mesero_nombre 
                   FROM ordenes o 
                   LEFT JOIN usuarios u ON o.mesero_id = u.id 
                   WHERE DATE(o.fecha_hora) >= :desde 
                   AND DATE(o.fecha_hora) <= :hasta 
                   ORDER BY o.fecha_hora DESC";
    
    $stmt_ventas = $pdo->prepare($sql_ventas);
    $stmt_ventas->execute(array('desde' => $fecha_inicio, 'hasta' => $fecha_fin));
    $ventas = $stmt_ventas->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("Error en DB: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Reporte de Ventas</title>
    <style>
        :root { --cafe: #3D2011; --naranja: #FF6700; --crema: #F7E1AE; --rojo: #e74c3c; }
        body { background-color: var(--crema); font-family: 'Segoe UI', Arial, sans-serif; color: var(--cafe); margin: 0; }
        .contenedor { max-width: 1100px; margin: 20px auto; padding: 20px; }
        .filtro-box { background: white; padding: 20px; border-radius: 12px; margin-bottom: 20px; display: flex; align-items: center; gap: 15px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
        .stat-card { background: var(--cafe); color: white; padding: 20px; border-radius: 12px; text-align: center; flex: 1; }
        .card-tabla { background: white; padding: 20px; border-radius: 12px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
        table { width: 100%; border-collapse: collapse; }
        th { border-bottom: 3px solid var(--naranja); padding: 12px; background: #f8f9fa; }
        td { padding: 12px; border-bottom: 1px solid #eee; text-align: center; }
        .id-mesero { background: #E0E0E0; padding: 3px 8px; border-radius: 5px; font-weight: bold; color: #333; font-family: monospace; }
        .nombre-mesero { display: block; font-size: 0.85em; color: #666; margin-top: 4px; }

        /* --- NUEVOS ESTILOS MODAL --- */
        .modal { display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.6); }
        .modal-contenido { background-color: white; margin: 10% auto; padding: 25px; border-radius: 12px; width: 50%; box-shadow: 0 5px 20px rgba(0,0,0,0.3); position: relative; animation: slideDown 0.3s ease-out; }
        @keyframes slideDown { from {transform: translateY(-50px); opacity: 0;} to {transform: translateY(0); opacity: 1;} }
        .cerrar-modal { position: absolute; top: 10px; right: 20px; font-size: 30px; cursor: pointer; color: #888; }
        .cerrar-modal:hover { color: var(--rojo); }
        .btn-ver { background: var(--cafe); color: white; border: none; padding: 8px 12px; border-radius: 6px; cursor: pointer; font-weight: bold; transition: 0.2s; }
        .btn-ver:hover { background: var(--naranja); transform: scale(1.05); }
        .tabla-detalle { width: 100%; margin-top: 15px; border: 1px solid #eee; }
        .tabla-detalle th { background: #333; color: white; font-size: 0.9em; padding: 8px; }
        .tabla-detalle td { padding: 10px; font-size: 0.9em; text-align: left; }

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
    <a href="cocina.php" class="boton-nav">👨‍🍳 Cocina</a>
    <a href="inventario.php" class="boton-nav">📦 Inventario</a>
    <a href="ventas.php" class="boton-nav activo">📊 Ventas</a>
    <a href="logout.php" class="boton-nav">Cerrar sesión 🚪</a>
</nav>

<div class="contenedor">

    <form class="filtro-box" method="GET">
       <h1>  📊 Reporte de Ventas </h1> <br>
        <label>Desde: <input type="date" name="desde" value="<?php echo $fecha_inicio; ?>"></label>
        <label>Hasta: <input type="date" name="hasta" value="<?php echo $fecha_fin; ?>"></label>
        <button type="submit" style="background:var(--naranja); color:white; border:none; padding:10px 20px; border-radius:5px; cursor:pointer; font-weight:bold;">Filtrar Resultados</button>
    </form>

    <div style="display:flex; gap:20px; margin-bottom:20px;">
        <div class="stat-card">
            <p>Ganancia en este rango</p>
            <h2 style="color:var(--naranja); font-size:2.5rem; margin:10px 0;">$<?php echo number_format($ganancia_rango, 2); ?></h2>
        </div>
        <div class="stat-card">
            <p>Periodo seleccionado</p>
            <h3 style="margin-top:15px;"><?php echo date('d/m/Y', strtotime($fecha_inicio)); ?> al <?php echo date('d/m/Y', strtotime($fecha_fin)); ?></h3>
        </div>
    </div>

    <div class="card-tabla">
        <table>
            <thead>
                <tr>
                    <th>Folio</th>
                    <th>Fecha y Hora</th>
                    <th>Mesero (ID)</th>
                    <th>Total</th>
                    <th>Estado</th>
                    <th>Acción</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($ventas) > 0): ?>
                    <?php foreach ($ventas as $v): ?>
                    <tr>
                        <td><strong><?php echo $v['folio']; ?></strong></td>
                        <td><?php echo date('d/m/Y H:i', strtotime($v['fecha_hora'])); ?></td>
                        <td>
                            <span class="id-mesero">ID: <?php echo $v['mesero_id']; ?></span>
                            <span class="nombre-mesero"><?php echo ($v['mesero_nombre']) ? htmlspecialchars($v['mesero_nombre']) : 'S/N'; ?></span>
                        </td>
                        <td style="font-weight:bold;">$<?php echo number_format($v['total'], 2); ?></td>
                        <td style="color:green; font-weight:bold;"><?php echo strtoupper($v['estado']); ?></td>
                        <td>
                            <button class="btn-ver" onclick="verPedido('<?php echo $v['folio']; ?>')">👁️ Detalles</button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="6" style="padding:30px; color:#999;">No hay órdenes en estas fechas.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div id="modalPedido" class="modal">
    <div class="modal-contenido">
        <span class="cerrar-modal" onclick="cerrarModal()">&times;</span>
        <h2 id="modal-titulo" style="border-bottom: 2px solid var(--naranja); padding-bottom: 10px;">Detalle del Pedido</h2>
        <div id="modal-cuerpo">
            </div>
    </div>
</div>

<script>
function verPedido(folio) {
    const modal = document.getElementById('modalPedido');
    const cuerpo = document.getElementById('modal-cuerpo');
    document.getElementById('modal-titulo').innerText = "Pedido: " + folio;
    
    modal.style.display = "block";
    cuerpo.innerHTML = "<p>⌛ Cargando...</p>";

    fetch('obtener_detalle.php?folio=' + folio)
        .then(response => {
            // Si el servidor responde 404 o 500, esto lo atrapará
            if (!response.ok) {
                throw new Error('Error del servidor: ' + response.status);
            }
            return response.text(); // Primero lo leemos como texto plano
        })
        .then(texto => {
            try {
                const data = JSON.parse(texto); // Intentamos convertirlo a JSON
                if (data.status === 'success') {
                    if (data.items.length === 0) {
                        cuerpo.innerHTML = "<p>⚠️ Este pedido no tiene detalles registrados (Venta antigua).</p>";
                        return;
                    }
                    
                    let html = `<table class="tabla-detalle">
                                <thead><tr><th>Producto</th><th>Extras</th><th>Precio</th></tr></thead>
                                <tbody>`;
                    data.items.forEach(item => {
                        html += `<tr>
                                    <td>${item.nombre}</td>
                                    <td>${item.ingredientes}</td>
                                    <td>$${parseFloat(item.precio).toFixed(2)}</td>
                                 </tr>`;
                    });
                    html += `</tbody></table>`;
                    cuerpo.innerHTML = html;
                } else {
                    cuerpo.innerHTML = "<p style='color:red;'>❌ " + data.message + "</p>";
                }
            } catch (e) {
                // SI EL PHP TIENE UN ERROR, SALDRÁ AQUÍ:
                console.error("Respuesta no válida:", texto);
                cuerpo.innerHTML = "<p style='color:red;'>Error: El servidor envió una respuesta inválida. <br><small>Revisa la consola (F12) para ver el error de PHP.</small></p>";
            }
        })
        .catch(error => {
            cuerpo.innerHTML = "<p style='color:red;'>⚠️ Error de conexión: " + error.message + "</p>";
        });
}

function cerrarModal() {
    document.getElementById('modalPedido').style.display = "none";
}

window.onclick = function(event) {
    const modal = document.getElementById('modalPedido');
    if (event.target == modal) cerrarModal();
}
</script>

</body>
</html>