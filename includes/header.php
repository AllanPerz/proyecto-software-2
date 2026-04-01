<?php
// Evitar errores de ruta
require_once __DIR__ . '/db.php';

// Iniciar sesión si no está iniciada
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Si no hay usuario, mandar al login
if (!isset($_SESSION['id_usuario'])) {
    header("Location: login.php");
    exit();
}

// --- LÓGICA DE PERMISOS INFALIBLE ---
// Definimos una lista de palabras que el sistema acepta como "Jefe"
$roles_admin = ['Admin', 'admin', 'Administrador', 'ADMINISTRADOR', 'Administrador General'];

// Verificamos si el rol actual está en la lista
$rol_actual = isset($_SESSION['rol']) ? $_SESSION['rol'] : 'Sin Rol';
$es_admin = in_array($rol_actual, $roles_admin);

// Contador de pedidos web
$pendientes = 0;
if (isset($conexion)) {
    $sql_count = "SELECT COUNT(*) FROM cotizaciones_web WHERE estado = 'PENDIENTE'";
    $pendientes = $conexion->query($sql_count)->fetchColumn();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Apex Parts - Sistema</title>
    <link rel="stylesheet" href="content/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>

<div class="dashboard-container">
    <aside class="sidebar">
        <div class="sidebar-header">
            <div class="brand-logo" style="font-size: 1.5rem;">Apex<span>Parts</span></div>
            <div style="font-size: 0.7rem; color: #666; margin-top: 5px;">
                Rol detectado: <span style="color: #fff;"><?php echo $rol_actual; ?></span>
            </div>
        </div>

        <ul class="sidebar-menu">
            <li>
               <a href="dashboard.php" class="<?php echo (basename($_SERVER['PHP_SELF'])=='dashboard.php')?'active':''; ?>">
                    <i class="fas fa-tachometer-alt"></i> Dashboard
                </a>
            </li>

            <li>
                <a href="inventario.php" class="<?php echo (basename($_SERVER['PHP_SELF'])=='inventario.php')?'active':''; ?>">
                    <i class="fas fa-box"></i> Inventario
                </a>
            </li>

            <?php if($es_admin): ?>
            <li>
                <a href="categorias.php" class="<?php echo (basename($_SERVER['PHP_SELF'])=='categorias.php')?'active':''; ?>">
                    <i class="fas fa-tags"></i> Categorías
                </a>
            </li>
            <?php endif; ?>

            <?php if($es_admin): ?>
            <li>
                <a href="movimientos.php" class="<?php echo (basename($_SERVER['PHP_SELF'])=='movimientos.php')?'active':''; ?>">
                    <i class="fas fa-exchange-alt"></i> Movimientos
                </a>
            </li>
            <?php endif; ?>

            <li>
                <a href="ventas.php" class="<?php echo (basename($_SERVER['PHP_SELF'])=='ventas.php')?'active':''; ?>">
                    <i class="fas fa-shopping-cart"></i> Nueva Venta
                </a>
            </li>

            <li>
                <a href="pedidos_web.php" class="<?php echo (basename($_SERVER['PHP_SELF'])=='pedidos_web.php')?'active':''; ?>">
                    <i class="fas fa-globe"></i> Pedidos Web
                    <?php if($pendientes > 0): ?>
                        <span style="background:#ff5252; color:white; padding:2px 6px; font-size:0.7rem; border-radius:50%; margin-left:5px; font-weight:bold;">
                            <?php echo $pendientes; ?>
                        </span>
                    <?php endif; ?>
                </a>
            </li>

            <?php if($es_admin): ?>
            <li>
                <a href="gestion_tips.php" class="<?php echo (basename($_SERVER['PHP_SELF'])=='gestion_tips.php')?'active':''; ?>">
                    <i class="fas fa-newspaper"></i> Gestión de Tips
                </a>
            </li>
            <?php endif; ?>
            
            <li>
                <a href="historial.php" class="<?php echo (basename($_SERVER['PHP_SELF'])=='historial.php')?'active':''; ?>">
                    <i class="fas fa-history"></i> Historial
                </a>
            </li>

            <li>
                <a href="clientes.php" class="<?php echo (basename($_SERVER['PHP_SELF'])=='clientes.php')?'active':''; ?>">
                    <i class="fas fa-address-book"></i> Clientes
                </a>
            </li>

            <?php if($es_admin): ?>
            <li>
                <a href="proveedores.php" class="<?php echo (basename($_SERVER['PHP_SELF'])=='proveedores.php')?'active':''; ?>">
                    <i class="fas fa-truck"></i> Proveedores
                </a>
            </li>
            <?php endif; ?>

            <?php if($es_admin): ?>
            <li>
                <a href="usuarios.php" class="<?php echo (basename($_SERVER['PHP_SELF'])=='usuarios.php')?'active':''; ?>">
                    <i class="fas fa-users"></i> Usuarios
                </a>
            </li>
            <?php endif; ?>

             <?php if($es_admin): ?>
            <li>
                <a href="configuracion.php" class="<?php echo (basename($_SERVER['PHP_SELF'])=='configuracion.php')?'active':''; ?>">
                    <i class="fas fa-cogs"></i> Configuración
                </a>
            </li>
            <?php endif; ?>

            <?php if($es_admin): ?>
            <li>
                <a href="gastos.php" class="<?php echo (basename($_SERVER['PHP_SELF'])=='gastos.php')?'active':''; ?>">
                    <i class="fas fa-money-bill-wave"></i> Gastos / Salidas
                </a>
            </li>
            <?php endif; ?>

            <li>
                <a href="corte.php" class="<?php echo (basename($_SERVER['PHP_SELF'])=='corte.php')?'active':''; ?>">
                    <i class="fas fa-cash-register"></i> Cierre de Caja (Z)
                </a>
            </li>
            
            <?php if($es_admin): ?>
            <li>
                <a href="reportes.php" class="<?php echo (basename($_SERVER['PHP_SELF'])=='reportes.php')?'active':''; ?>">
                    <i class="fas fa-chart-line"></i> Reportes
                </a>
            </li>
            <?php endif; ?>
            
            <li style="margin-top: 20px; border-top: 1px solid #333;">
                <a href="logout.php" style="color: #ff5252;">
                    <i class="fas fa-sign-out-alt"></i> Salir
                </a>
            </li>
        </ul>
    </aside>
    
    <main class="main-content">
        <div class="content-wrapper">