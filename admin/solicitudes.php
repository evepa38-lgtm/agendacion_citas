<?php
include("db.php");
 
/* APROBAR */
if (isset($_GET['aprobar'])) {
    $id = mysqli_real_escape_string($conexion, $_GET['aprobar']);
 
    /* Obtener datos de la cita */
    $q = mysqli_query($conexion, "SELECT c.*, cl.nombre, cl.correo, p.descripcion AS plan_desc
                                  FROM bdcitas c
                                  INNER JOIN dbclientes cl ON c.id_cliente = cl.id_cliente
                                  LEFT JOIN bdplanes p ON c.id_plan = p.id_plan
                                  WHERE c.id_cita='$id'");
    if ($cita = mysqli_fetch_assoc($q)) {
        /* Pasar a estado "proximo" (confirmada) */
        mysqli_query($conexion, "UPDATE bdhistorial_citas
                                 SET pendiente=0, proximo=1, cancelada=0, completada=0
                                 WHERE id_cita='$id'");
    }
 
    header("Location: solicitudes.php?ok=aprobada");
    exit();
}
 
/* RECHAZAR */
if (isset($_GET['rechazar'])) {
    $id = mysqli_real_escape_string($conexion, $_GET['rechazar']);
 
    /* Eliminar la cita rechazada */
    mysqli_query($conexion, "DELETE FROM bdhistorial_citas WHERE id_cita='$id'");
    mysqli_query($conexion, "DELETE FROM bdcitas WHERE id_cita='$id'");
 
    header("Location: solicitudes.php?ok=rechazada");
    exit();
}
 
/* Listar solicitudes pendientes */
$sql = "SELECT c.id_cita, c.fecha, c.hora, c.motivo, c.duracion,
               cl.id_cliente, cl.nombre, cl.correo, cl.celular,
               p.descripcion AS plan_desc, p.precio
        FROM bdcitas c
        INNER JOIN bdhistorial_citas h ON c.id_cita = h.id_cita
        LEFT JOIN dbclientes cl ON c.id_cliente = cl.id_cliente
        LEFT JOIN bdplanes p ON c.id_plan = p.id_plan
        WHERE h.pendiente = 1
        ORDER BY c.fecha ASC, c.hora ASC";
$pendientes = mysqli_query($conexion, $sql);
$total = mysqli_num_rows($pendientes);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Solicitudes de Cita</title>
    <link rel="stylesheet" href="eu.css"></head>
<body>
<img src="ima/logo.png" class="logo-esquina">
 
<button id="btnMenu" class="btn-menu" onclick="toggleMenu()">☰</button>
<div id="sidebar" class="sidebar">
    <button class="btn-cerrar" onclick="toggleMenu()">✖</button>
    <h3>Menú</h3>
    <div class="submenu-botones">
        <a href="home.php"          class="btn-opcion cerrar">Inicio</a>
        <a href="citas.php"         class="btn-opcion">Citas</a>
        <a href="panel_horario.php" class="btn-opcion">Panel de horario</a>
        <a href="b_citas.php"       class="btn-opcion">Lista de citas</a>
        <a href="inicio.php"        class="btn-opcion cerrar">Cerrar sesión</a>
    </div>
</div>
 
<div class="contenedor-sol">
 
    <a href="home.php" class="btn-volver-arriba">← Volver</a>
 
    <div class="estilo-auto-020">
        <div class="titulo-sol">
            🔔 Solicitudes de cita en espera
            <?php if ($total > 0): ?>
                <span class="badge-conteo"><?php echo $total; ?></span>
            <?php endif; ?>
        </div>
    </div>
 
    <?php if (isset($_GET['ok'])): ?>
        <div class="alerta-ok">
            <?php if ($_GET['ok'] == 'aprobada'): ?>
                ✅ Cita aprobada correctamente.
            <?php else: ?>
                ❌ Cita rechazada.
            <?php endif; ?>
        </div>
    <?php endif; ?>
 
    <?php if ($total == 0): ?>
        <div class="sin-pendientes">
            <div class="ico-grande">🎉</div>
            <h3>¡No hay solicitudes pendientes!</h3>
            <p>Todas las citas están al día. Cuando un cliente solicite una nueva cita,
               aparecerá aquí para tu aprobación.</p>
        </div>
    <?php else: ?>
 
    <div class="grid-solicitudes">
        <?php while($s = mysqli_fetch_assoc($pendientes)): ?>
        <div class="card-solicitud">
            <span class="tag-espera">⏳ EN ESPERA</span>
 
            <div class="nombre-paciente">
                <div class="icono">👤</div>
                <?php echo htmlspecialchars($s['nombre']); ?>
            </div>
            <div class="contacto">
                📧 <?php echo htmlspecialchars($s['correo']); ?>
                <?php if ($s['celular']): ?>
                    · 📱 <?php echo htmlspecialchars($s['celular']); ?>
                <?php endif; ?>
            </div>
 
            <div class="detalles">
                <div class="fecha-hora">
                    <span>📅 <?php echo date('d/m/Y', strtotime($s['fecha'])); ?></span>
                    <span>🕐 <?php echo date('g:i A', strtotime($s['hora'])); ?></span>
                </div>
                <p><strong>Motivo:</strong> <?php echo htmlspecialchars($s['motivo']); ?></p>
                <p><strong>Plan:</strong> <?php echo htmlspecialchars($s['plan_desc'] ?: '—'); ?>
                   <?php if ($s['precio']): ?>
                      <em class="estilo-auto-027">($<?php echo number_format($s['precio'],2); ?>)</em>
                   <?php endif; ?>
                </p>
                <p><strong>Duración:</strong> <?php echo $s['duracion']; ?> min</p>
            </div>
 
            <div class="acciones-card">
                <a href="solicitudes.php?aprobar=<?php echo $s['id_cita']; ?>"
                   class="btn-aprobar">
                    ✓ Aceptar
                </a>
                <a href="solicitudes.php?rechazar=<?php echo $s['id_cita']; ?>"
                   class="btn-rechazar">
                    ✗ Rechazar
                </a>
            </div>
        </div>
        <?php endwhile; ?>
    </div>
 
    <?php endif; ?>
 
</div>
 
<script>
function toggleMenu() {
    var menu = document.getElementById("sidebar");
    var boton = document.getElementById("btnMenu");
    menu.classList.toggle("activo");
    boton.style.display = menu.classList.contains("activo") ? "none" : "block";
}
</script>
</body>
</html>