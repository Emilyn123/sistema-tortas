<?php
include 'conexion.php';
session_start();

$mesero_id = $_SESSION['usuario_id'];

// Buscamos órdenes del mesero que ya estén listas pero no entregadas
$sql = "SELECT folio FROM ordenes WHERE mesero_id = ? AND estado_cocina = 'listo'";
$stmt = $pdo->prepare($sql);
$stmt->execute([$mesero_id]);
$listas = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode($listas);
?>