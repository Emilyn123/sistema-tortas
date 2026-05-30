<?php
include 'conexion.php';
$sql = "SELECT id, nombre, stock_global, unidad_medida, rendimiento_por_unidad, en_uso_porciones, stock_minimo FROM insumos";
$stmt = $pdo->query($sql);
$insumos = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Gestión de Inventario</title>
    <style>
        :root { --cafe: #3D2011; --naranja: #FF6700; --crema: #F7E1AE; }
        body { 
            background-color: var(--crema); 
            font-family: sans-serif; 
            color: var(--cafe);
            margin: 0;
        }

        .contenedor { 
            max-width: 1000px; 
            margin: 20px auto; 
            background: white; 
            padding: 20px; 
            border-radius: 8px; 
            box-shadow: 0 4px 8px rgba(0,0,0,0.1); 
        }

        table { 
            width: 100%; 
            border-collapse: collapse; 
            margin-top: 20px; 
        }

        th { 
            background: #f8f9fa; 
            padding: 12px; 
            border-bottom: 2px solid var(--naranja); 
        }

        td { 
            padding: 10px; 
            border-bottom: 1px solid #eee; 
            text-align: center; 
        }

        input { 
            width: 60px; 
            padding: 5px; 
            text-align: center; 
            border: 1px solid #ccc; 
            border-radius: 4px; 
        }

        .btn-save { 
            background: var(--naranja); 
            color: white; 
            border: none; 
            padding: 8px; 
            border-radius: 4px; 
            cursor: pointer; 
        }

        .barra-navegacion {
            background-color: #3D2011;
            padding: 15px;
            display: flex;
            justify-content: center;
            gap: 20px;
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
    <a href="mesero.php" class="boton-nav ">🛒 Mesero</a>
    <a href="cocina.php" class="boton-nav">👨‍🍳 Cocina</a>
    <a href="inventario.php" class="boton-nav activo">📦 Inventario</a>
    <a href="ventas.php" class="boton-nav">📊 Ventas</a>
    <a href="logout.php" class="boton-nav">Cerrar sesión 🚪</a>
</nav>

<div class="contenedor">
    <h2>📊 Control de Insumos y Porciones</h2>
    <table>
        <thead>
            <tr>
                <th>Insumo</th>
                <th>Stock Global</th>
                <th>Rinde (Porciones)</th>
                <th>EN USO</th>
                <th>Mínimo</th>
                <th>Acción</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($insumos as $i): ?>
            <tr>
                <td><strong><?php echo $i['nombre']; ?></strong></td>
                <td>
                    <input type="number" step="0.01" class="stock" value="<?php echo $i['stock_global']; ?>"> 
                    <small><?php echo $i['unidad_medida']; ?></small>
                </td>
                <td>
                    <input type="number" class="rinde" value="<?php echo $i['rendimiento_por_unidad']; ?>">
                </td>
                <td>
                    <span style="color: blue; font-weight: bold;"><?php echo $i['en_uso_porciones']; ?> porciones</span>
                </td>
                <td>
                    <input type="number" class="minimo" value="<?php echo $i['stock_minimo']; ?>">
                </td>
                <td>
                    <button class="btn-save" onclick="guardarFila(<?php echo $i['id']; ?>, this)">💾</button>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<script>
function guardarFila(id, boton) {
    const fila = boton.closest('tr');
    const stock = fila.querySelector('.stock').value;
    const rinde = fila.querySelector('.rinde').value;
    const minimo = fila.querySelector('.minimo').value;

    const datos = new URLSearchParams();
    datos.append('id', id);
    datos.append('stock', stock);
    datos.append('rinde', rinde);
    datos.append('minimo', minimo);

    fetch('actualizar_inventario.php', {
        method: 'POST',
        body: datos
    })
    .then(res => res.text())
    .then(respuesta => {
        if (respuesta.trim() === "success") {
            alert("✅ Guardado");
        } else {
            alert("❌ Error: " + respuesta);
        }
    });
}
</script>
</body>
</html>