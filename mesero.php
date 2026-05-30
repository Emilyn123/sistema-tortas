<?php 
session_start(); 
include 'conexion.php'; 

if (!isset($_SESSION['rol']) || ($_SESSION['rol'] != 'mesero' && $_SESSION['rol'] != 'admin')) {
    header("Location: index.php");
    exit();
}

// Generamos un folio único para esta sesión de venta (se puede usar uniqid o un random)
$folio_actual = "T-" . strtoupper(substr(md5(time()), 0, 6));
$id_empleado = $_SESSION['usuario_id']; // Tomado del login
$nombre_empleado = $_SESSION['nombre'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <link rel="stylesheet" href="estilos.css">
    <title>Panel Mesero</title>
    <style>
        .grid-mesero { 
            display: grid; 
            grid-template-columns: 1fr 1fr; 
            gap: 20px; 
            /* Esta línea hace que el contenedor mida al menos el 70% de la pantalla */
            min-height: 70vh; 
            align-items: stretch;
        }

        .card {
            background: white;
            border-radius: 8px;
            padding: 25px; /* Un poco más de espacio interno */
            margin-bottom: 20px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            border-left: 5px solid var(--naranja);
            display: flex;
            flex-direction: column;
        }

        .card h3 {
            font-size: 1.2rem; /* Aumenta el tamaño de los títulos */
            margin-bottom: 2px;
        }

        .card p {
            font-size: 1rem; /* Instrucción "Haz clic..." más grande */
        }

        .card b {
            font-size: 1rem; /* Aumenta el tamaño de los títulos */
            margin-bottom: 2px;
        }

        .menu-tortas { 
            display: grid; 
            grid-template-columns: 1fr; 
            gap: 10px; 
        }

        .torta-opcion { 
            background: #fff; 
            border: 2px solid var(--cafe); 
            padding: 15px; 
            border-radius: 8px; 
            cursor: pointer; 
            transition: 0.3s;
        }

        .torta-opcion:hover { 
            border-color: var(--naranja); 
            background: var(--crema); 
        }
        
        /* 3. Centramos el mensaje de "Pedido vacío" en el espacio disponible */
        #lista-pedido { 
            flex-grow: 1; 
            display: flex;
            flex-direction: column;
            justify-content: center; /* Centra el contenido verticalmente */
            min-height: 200px;
        }

        #vacio-msg {
            margin: auto; /* Centrado perfecto */
            font-size: 1.1em;
            color: #aaa;
        }

        .lista-pedido { 
            flex-grow: 1;
            max-height: 400px; 
            overflow-y: auto; 
            margin-bottom: 15px; 
        }

        .torta-agregada { 
            background: #fff; border-left: 5px solid var(--naranja); 
            padding: 10px; margin-bottom: 10px; position: relative; 
            font-size: 0.9em; box-shadow: 2px 2px 5px rgba(0,0,0,0.05);
        }
        .btn-eliminar { 
            position: absolute; top: 5px; right: 5px; background: var(--rojo); 
            color: white; border: none; border-radius: 50%; width: 25px; height: 25px; cursor: pointer; 
        }
        .ingredientes-check { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 5px; border-top: 1px solid #eee; padding-top: 5px;}
        .total-box { border-top: 3px solid var(--cafe); padding-top: 10px; font-weight: bold; text-align: right; }
        
        /* Estilos para los datos del ticket */
        .info-ticket { font-size: 0.85em; margin-bottom: 15px; color: #555; line-height: 1.4; }
        .info-ticket b { color: var(--cafe); }
    </style>
</head>
<body>

<style>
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

    .notif-listo {
        background-color: #28a745; /* Un verde suave de éxito */
        color: white;
        padding: 15px 20px;
        margin-bottom: 10px;
        border-radius: 10px;
        box-shadow: 0 6px 12px rgba(0,0,0,0.2);
        display: flex;
        justify-content: space-between;
        align-items: center;
        font-family: Arial, sans-serif;
        cursor: default;
        border-left: 6px solid #1c7430; /* Un borde más oscuro a la izquierda */
    }
</style>

<nav class="barra-navegacion">
    <a href="mesero.php" class="boton-nav activo">🛒 Mesero</a>
    <a href="cocina.php" class="boton-nav">👨‍🍳 Cocina</a>
    <a href="inventario.php" class="boton-nav">📦 Inventario</a>
    <a href="ventas.php" class="boton-nav">📊 Ventas</a>
    <a href="logout.php" class="boton-nav">Cerrar sesión 🚪</a>
</nav>

<div style="height: 20px;"></div>

<div class="navbar" style="background-color: white; padding: 20px; border-radius: 10px 10px 0 0; border-bottom: 2px solid var(--crema);">
    
    <h1 style="color: var(--cafe); margin: 0; font-size: 2rem;">
        📊 Ordenes
    </h1>

    <div style="margin-top: 5px; color: #666; font-size: 0.9rem;">
        <strong>📍 Mesero:</strong> <?php echo $nombre_empleado; ?>
    </div>

</div>

<div id="notificaciones-cocina" style="position: fixed; top: 80px; right: 20px; z-index: 9999; width: 250px;">
    </div>

<div class="contenedor">
    <div class="grid-mesero">
        
        <div class="card">
            <h3>🥪 Menú de tortas</h3>
            <p><small>Haz clic en una torta para agregarla al pedido:</small></p>
            
            <div class="menu-tortas">
                <div class="torta-opcion" onclick="agregarTorta('Torta Sencilla', 50, ['Jamón', 'Queso', 'Mayonesa', 'Lechuga'])">
                    <strong>+ Torta Sencilla ($50.00)</strong>
                </div>
                <div class="torta-opcion" onclick="agregarTorta('Torta Asada', 75, ['Carne Asada', 'Cebolla', 'Cilantro', 'Tomate'])">
                    <strong>+ Torta Asada ($75.00)</strong>
                </div>
                <div class="torta-opcion" onclick="agregarTorta('Torta Milanesa', 80, ['Milanesa', 'Frijol', 'Mayonesa', 'Tomate'])">
                    <strong>+ Torta Milanesa ($80.00)</strong>
                </div>
            </div>

            <div style="margin-top:20px;">
                <label>Tipo de orden:</label>
                <select id="tipo_servicio">
                    <option value="mesa">Mesa</option>
                    <option value="llevar">Para llevar</option>
                </select>
            </div>
        </div>

        <div class="card" id="area-ticket" >
            <h3>🧾 Ticket de venta</h3>
            
            <div class="info-ticket">
                <div><b>Folio:</b> <?php echo $folio_actual; ?></div>
                <div><b>ID Empleado:</b> <?php echo $id_empleado; ?> (<?php echo $nombre_empleado; ?>)</div>
                <div><b>Fecha:</b> <?php echo date("d/m/Y"); ?> | <b>Hora:</b> <?php echo date("H:i:s"); ?></div>
            </div>

            <div id="lista-pedido" class="lista-pedido">
                <p id="vacio-msg" style="color:#888; text-align:center;">El pedido está vacío.</p>
            </div>

            <div id="resumen-pago" class="total-box" style="display:none;">
                Subtotal: $<span id="lbl-subtotal">0.00</span><br>
                IVA (16%): $<span id="lbl-iva">0.00</span><br>
                <span style="font-size: 1.4em; color: var(--rojo);">TOTAL: $<span id="lbl-total">0.00</span></span>
                
                <button class="btn btn-cobrar" style="margin-top:15px;" onclick="finalizarPedido()">PAGAR E IMPRIMIR</button>
            </div>
        </div>

    </div>
</div>

<script>
let carrito = [];

function agregarTorta(nombre, precio, ingredientes) {
    const idUnico = Date.now();
    const nuevaTorta = {
        id: idUnico,
        nombre: nombre,
        precio: precio,
        ingredientes: [...ingredientes]
    };
    carrito.push(nuevaTorta);
    actualizarBorrador();
}

function eliminarTorta(id) {
    carrito = carrito.filter(t => t.id !== id);
    actualizarBorrador();
}

function toggleIngrediente(tortaId, ingrediente) {
    const torta = carrito.find(t => t.id === tortaId);
    if (torta.ingredientes.includes(ingrediente)) {
        torta.ingredientes = torta.ingredientes.filter(i => i !== ingrediente);
    } else {
        torta.ingredientes.push(ingrediente);
    }
    // Nota: Aquí no refrescamos todo el HTML para evitar que el scroll salte 
    // pero actualizamos los cálculos por si acaso
    actualizarTotales(); 
}

function actualizarBorrador() {
    const contenedor = document.getElementById('lista-pedido');
    const resumen = document.getElementById('resumen-pago');
    
    if (carrito.length === 0) {
        contenedor.innerHTML = '<p id="vacio-msg" style="color:#888; text-align:center;">El pedido está vacío.</p>';
        resumen.style.display = 'none';
        return;
    }

    resumen.style.display = 'block';
    contenedor.innerHTML = '';
    
    carrito.forEach(torta => {
        const div = document.createElement('div');
        div.className = 'torta-agregada';
        
        let posibles = [];
        if(torta.nombre === 'Torta Sencilla') posibles = ['Jamón', 'Queso', 'Mayonesa', 'Lechuga'];
        if(torta.nombre === 'Torta Asada') posibles = ['Carne Asada', 'Cebolla', 'Cilantro', 'Tomate'];
        if(torta.nombre === 'Torta Milanesa') posibles = ['Milanesa', 'Frijol', 'Mayonesa', 'Tomate'];

        let checksHtml = posibles.map(ing => `
            <label style="margin-right:10px;">
                <input type="checkbox" ${torta.ingredientes.includes(ing) ? 'checked' : ''} 
                onclick="toggleIngrediente(${torta.id}, '${ing}')"> ${ing}
            </label>
        `).join('');

        div.innerHTML = `
            <button class="btn-eliminar" onclick="eliminarTorta(${torta.id})">×</button>
            <strong>${torta.nombre} - $${torta.precio.toFixed(2)}</strong>
            <div class="ingredientes-check">
                ${checksHtml}
            </div>
        `;
        contenedor.appendChild(div);
    });

    actualizarTotales();
}

function actualizarTotales() {
    let subtotal = 0;
    carrito.forEach(torta => subtotal += torta.precio);
    
    const iva = subtotal * 0.16;
    const total = subtotal + iva;

    document.getElementById('lbl-subtotal').innerText = subtotal.toFixed(2);
    document.getElementById('lbl-iva').innerText = iva.toFixed(2);
    document.getElementById('lbl-total').innerText = total.toFixed(2);
}

function finalizarPedido() {
    if (carrito.length === 0) return alert("Agrega al menos una torta");

    if(confirm("¿Confirmar cobro y descontar inventario?")) {
        const subtotal = carrito.reduce((acc, t) => acc + t.precio, 0);
        const iva = subtotal * 0.16;
        const total = subtotal + iva;

        fetch('procesar_venta.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                folio: '<?php echo $folio_actual; ?>',
                mesero_id: <?php echo $id_empleado; ?>,
                tipo_orden: document.getElementById('tipo_servicio').value,
                subtotal: subtotal,
                iva: iva,
                total: total,
                items: carrito
            })
        })
        .then(res => res.json()) // <-- ESTA LÍNEA ES VITAL PARA LEER LA RESPUESTA
        .then(data => {
            if(data.status === 'success') {
                alert("✅ Venta guardada correctamente");
                window.print();
                window.location.reload();
            } else {
                // Aquí se mostrará el mensaje de "No hay suficiente stock de: Bolillo"
                alert("⚠️ ATENCIÓN: " + data.message); 
            }
        })
        .catch(error => {
            console.error(error);
            alert("Error de conexión con el servidor.");
        });
    }
}


function revisarPedidosListos() {
        fetch('consultar_listos.php')
        .then(res => res.json())
        .then(ordenes => {
            const divNotif = document.getElementById('notificaciones-cocina');
            divNotif.innerHTML = ''; // Limpiamos para mostrar los actuales

            ordenes.forEach(o => {
                const alerta = document.createElement('div');
                alerta.className = 'notif-listo'; // Usamos la nueva clase verde
                
                // Estructuramos el contenido mejor, con un botón de cerrar 'X'
                alerta.innerHTML = `
                    <div>
                        <strong style="font-size: 1.2rem;">🔔 Pedido Listo</strong><br>
                        Folio: <span style="font-weight:bold; font-size:1.1rem;">${o.folio}</span>
                    </div>
                    <button type="button" class="btn-close-notif" style="background:none; border:none; color:white; font-size:1.4rem; cursor:pointer; padding:0 0 0 15px;">&times;</button>
                `;
                
                // Al hacer clic en la 'X', se quita el aviso
                alerta.querySelector('.btn-close-notif').onclick = () => {
                    // 1. Le avisamos a la base de datos que ya lo vimos
                    const datos = new URLSearchParams();
                    datos.append('folio', o.folio);

                    fetch('marcar_entregado.php', {
                        method: 'POST',
                        body: datos
                    })
                    .then(res => res.text())
                    .then(respuesta => {
                        if (respuesta.trim() === "success") {
                            // 2. Si la base de datos se actualizó, quitamos la burbuja de la pantalla
                            alerta.remove(); 
                        }
                    });
                };
                
                divNotif.appendChild(alerta);

                // Auto-eliminación después de 15 segundos para que no estorbe
                setTimeout(() => {
                    if (alerta && alerta.parentNode) {
                        alerta.remove();
                    }
                }, 15000); 
            });
        });
    }

    // Se ejecuta cada 10 segundos
    setInterval(revisarPedidosListos, 10000);
</script>

</body>
</html>