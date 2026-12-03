<?php
session_start();
require_once __DIR__ . '/../includes/funciones.php';
exigir_login('login.php');
require_once __DIR__ . '/../bd/conexion.php';

// SOLICITUDES DE AMISTAD PENDIENTES
// Buscamos las solicitudes que me han enviado y que todavía no he respondido.
$userId = (int) $_SESSION['usuario'];
$estadoPendiente = 'pendiente';
$pendingRequestsStatement = $conexion->prepare(
    'SELECT requests.id_solicitud, users.username
     FROM tbl_solicitudes AS requests
     INNER JOIN tbl_usuarios AS users ON users.id_usuario = requests.id_emisor
     WHERE requests.id_receptor = :id_receptor
       AND requests.status = :status
     ORDER BY requests.hora_subida DESC'
);
$pendingRequestsStatement->bindParam(':id_receptor', $userId, PDO::PARAM_INT);
$pendingRequestsStatement->bindParam(':status', $estadoPendiente, PDO::PARAM_STR);
$pendingRequestsStatement->execute();
$pendingRequests = $pendingRequestsStatement->fetchAll(PDO::FETCH_ASSOC);

// Cogemos lo que escribe el usuario en el buscador por GET (si no viene nada, lo dejamos vacío)
$buscar = $_GET['buscar'] ?? '';
// Comprobamos que sea texto para evitar errores si mandan algo raro por la URL
if (!is_string($buscar)) {
    $buscar = '';
}
// Quitamos los espacios de delante y de atrás
$buscar = trim($buscar);
// PAGINACIÓN: página que se quiere ver (dashboard.php?pagina=2).
// Si no es un número válido, mostramos la página 1.
$paginaSolicitada = $_GET['pagina'] ?? 1;
$paginaSolicitada = is_scalar($paginaSolicitada)
    ? filter_var($paginaSolicitada, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
    : false;
$pagina = $paginaSolicitada === false ? 1 : (int) $paginaSolicitada;
$preguntasPorPagina = 10;
$totalPreguntas = 0;
$totalPaginas = 1;
$offset = 0;

// Preparamos los arrays vacíos para guardar los resultados
$usuariosEncontrados = [];
$preguntasEncontradas = [];
$preguntas = [];

// Si el usuario ha escrito algo en el buscador, buscamos solo usuarios y títulos de preguntas
if ($buscar !== '') {
    // Escapamos !, % y _ para que SQL los busque de forma literal y no como comodines
    $buscarLiteral = strtr($buscar, [
        '!' => '!!',
        '%' => '!%',
        '_' => '!_'
    ]);
    // Ponemos % delante y detrás para que encuentre el texto en cualquier parte 
    $textoBuscar = '%' . $buscarLiteral . '%';

    // Contamos cuántas preguntas coinciden para saber cuántas páginas hay.
    // OFFSET = cuántas preguntas nos saltamos para llegar a la página pedida.
    $totalPreguntasStatement = $conexion->prepare(
        "SELECT COUNT(*) FROM tbl_preguntas
         WHERE titulo LIKE :buscar_titulo ESCAPE '!'"
    );
    $totalPreguntasStatement->bindParam(':buscar_titulo', $textoBuscar, PDO::PARAM_STR);
    $totalPreguntasStatement->execute();
    $totalPreguntas = (int) $totalPreguntasStatement->fetchColumn();
    $totalPaginas = max(1, (int) ceil($totalPreguntas / $preguntasPorPagina));
    $pagina = min($pagina, $totalPaginas);
    $offset = ($pagina - 1) * $preguntasPorPagina;

    // Buscamos usuarios cuyo username o nombre contenga literalmente el texto buscado
    $sqlUsuarios = "SELECT id_usuario, username, nombre
                    FROM tbl_usuarios
                    WHERE username LIKE :buscar_username ESCAPE '!'
                       OR nombre LIKE :buscar_nombre ESCAPE '!'
                    ORDER BY nombre, username";
    // Preparamos la consulta y le pasamos el texto a buscar
    $stmtUsuarios = $conexion->prepare($sqlUsuarios);
    $stmtUsuarios->bindParam(':buscar_username', $textoBuscar, PDO::PARAM_STR);
    $stmtUsuarios->bindParam(':buscar_nombre', $textoBuscar, PDO::PARAM_STR);
    $stmtUsuarios->execute();
    // Guardamos todos los usuarios encontrados
    $usuariosEncontrados = $stmtUsuarios->fetchAll(PDO::FETCH_ASSOC);

    // Buscamos preguntas cuyo título contenga literalmente el texto buscado (solo en el título)
    $sqlPreguntas = "SELECT p.id_pregunta, p.titulo
                     FROM tbl_preguntas p
                     WHERE p.titulo LIKE :buscar_titulo ESCAPE '!'
                     ORDER BY p.hora_subida DESC, p.id_pregunta DESC
                     LIMIT :limite OFFSET :offset";
    // Preparamos la consulta y le pasamos el texto a buscar
    $stmtPreguntas = $conexion->prepare($sqlPreguntas);
    $stmtPreguntas->bindParam(':buscar_titulo', $textoBuscar, PDO::PARAM_STR);
    $stmtPreguntas->bindParam(':limite', $preguntasPorPagina, PDO::PARAM_INT);
    $stmtPreguntas->bindParam(':offset', $offset, PDO::PARAM_INT);
    $stmtPreguntas->execute();
    // Guardamos los títulos de preguntas encontrados
    $preguntasEncontradas = $stmtPreguntas->fetchAll(PDO::FETCH_ASSOC);
} else {
    // Si no se ha buscado nada, cargamos todas las preguntas del foro como siempre
    // Contamos todas las preguntas para calcular el número de páginas.
    $totalPreguntas = (int) $conexion->query('SELECT COUNT(*) FROM tbl_preguntas')->fetchColumn();
    $totalPaginas = max(1, (int) ceil($totalPreguntas / $preguntasPorPagina));
    $pagina = min($pagina, $totalPaginas);
    $offset = ($pagina - 1) * $preguntasPorPagina;

    // Cargamos las preguntas de esta página con: su autor, el número de respuestas,
    // el número de likes y si yo ya le he dado like (ha_dado_like = 1).
    $sql = 'SELECT p.id_pregunta, p.titulo, p.descripcion, p.hora_subida,
                   u.id_usuario, u.username, u.nombre,
                   (SELECT COUNT(*) FROM tbl_respuestas r WHERE r.id_pregunta = p.id_pregunta) AS total_respuestas,
                   (SELECT COUNT(*) FROM tbl_likes_preguntas lp WHERE lp.id_pregunta = p.id_pregunta) AS total_likes,
                   (SELECT COUNT(*) FROM tbl_likes_preguntas lp
                    WHERE lp.id_pregunta = p.id_pregunta AND lp.id_usuario = :id_usuario) AS ha_dado_like
            FROM tbl_preguntas p
            INNER JOIN tbl_usuarios u ON u.id_usuario = p.id_usuario
            ORDER BY p.hora_subida DESC, p.id_pregunta DESC
            LIMIT :limite OFFSET :offset';
    $stmt = $conexion->prepare($sql);
    $stmt->bindParam(':id_usuario', $userId, PDO::PARAM_INT);
    $stmt->bindParam(':limite', $preguntasPorPagina, PDO::PARAM_INT);
    $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $preguntas = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// ADJUNTOS: los cargamos todos con una sola consulta (WHERE id_pregunta IN (?, ?, ...))
// y los agrupamos por pregunta, en vez de hacer una consulta por cada pregunta.
$adjuntosPorPregunta = [];
if (!empty($preguntas)) {
    $idsPregunta = array_map('intval', array_column($preguntas, 'id_pregunta'));
    $marcadores = implode(', ', array_fill(0, count($idsPregunta), '?'));
    $adjuntosStatement = $conexion->prepare(
        'SELECT id_pregunta, ruta_archivo, nombre_original_archivo, tipo_archivo
         FROM tbl_adjuntos_preguntas
         WHERE id_pregunta IN (' . $marcadores . ')
         ORDER BY id_pregunta, id_adjunto'
    );
    $adjuntosStatement->execute($idsPregunta);
    foreach ($adjuntosStatement->fetchAll(PDO::FETCH_ASSOC) as $adjunto) {
        $adjuntosPorPregunta[(int) $adjunto['id_pregunta']][] = $adjunto;
    }
}
// Mensajes que han dejado los procesos (por ejemplo "Solicitud de amistad enviada").
$error = obtener_mensaje_error();
$mensaje = $_SESSION['mensaje'] ?? '';
unset($_SESSION['mensaje']);

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Preguntas - DevConnect</title>
    <link rel="stylesheet" href="../css/estilos.css">
</head>
<body class="pagina-foro">
    <header class="barra-superior">
        <a class="marca marca-foro" href="dashboard.php"><span class="marca-icono">D</span>DevConnect</a>
        <div class="usuario-activo">Conectado como <strong><?php echo escapar($_SESSION['nom_real']); ?></strong></div>
        <nav class="barra-acciones" aria-label="Cuenta">
            <a class="boton-secundario" href="chat.php">Ir a chats</a>
            <a class="boton-secundario" href="perfil.php">Mi perfil</a>
            <form action="../procs/logout_proc.php" method="POST">
                <button class="boton-secundario" type="submit">Cerrar sesión</button>
            </form>
        </nav>
    </header>

    <main class="foro-contenedor">
        <?php if ($error !== ''): ?>
            <div class="alerta alerta-error" role="alert"><?php echo escapar($error); ?></div>
        <?php endif; ?>
        <?php if ($mensaje !== ''): ?>
            <div class="alerta alerta-exito" role="status"><?php echo escapar($mensaje); ?></div>
        <?php endif; ?>

        <!-- Solicitudes de amistad pendientes, con botones para aceptar o rechazar -->
        <aside class="tarjeta-pregunta" aria-label="Solicitudes de amistad">
            <h2>Solicitudes de amistad <span class="contador"><?php echo count($pendingRequests); ?></span></h2>
            <?php if (empty($pendingRequests)): ?>
                <p class="texto-secundario">No tienes solicitudes pendientes.</p>
            <?php else: ?>
                <div class="resultados-busqueda">
                    <?php foreach ($pendingRequests as $request): ?>
                        <div class="usuario-encontrado">
                            <strong>@<?php echo escapar($request['username']); ?></strong>
                            <form class="barra-acciones" action="../procs/solicitud_proc.php" method="post">
                                <input type="hidden" name="id_solicitud" value="<?php echo (int) $request['id_solicitud']; ?>">
                                <button class="boton-secundario" type="submit" name="action" value="aceptar">Aceptar</button>
                                <button class="boton-secundario" type="submit" name="action" value="rechazar">Rechazar</button>
                            </form>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </aside>

        <!-- Buscador arriba centrado que envía la búsqueda por GET a esta misma página -->
        <section class="buscador-superior" aria-label="Buscador">
            <form id="buscador" action="dashboard.php" method="GET">
                <!-- Icono de lupa dentro del campo -->
                <svg class="buscador-icono" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="11" cy="11" r="8"></circle>
                    <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                </svg>
                <!-- Caja de texto donde se mantiene escrito lo que buscó el usuario -->
                <input type="search" name="buscar" placeholder="Buscar usuarios o títulos de preguntas" value="<?php echo escapar($buscar); ?>" aria-label="Buscar usuarios o títulos de preguntas">
                <button class="boton-buscar" type="submit">Buscar</button>
                <!-- Si hay una búsqueda activa, mostramos el botón para limpiar y volver a ver todo -->
                <?php if ($buscar !== ''): ?>
                    <a class="boton-secundario buscador-limpiar" href="dashboard.php">Limpiar</a>
                <?php endif; ?>
            </form>
        </section>

        <!-- Si se ha buscado algo, solo mostramos los resultados: primero usuarios y luego títulos de preguntas -->
        <?php if ($buscar !== ''): ?>
            <section class="resultados-busqueda" aria-label="Resultados de búsqueda">
                <!-- Primer bloque: usuarios encontrados -->
                <div id="resultados-usuarios">
                    <h2>Usuarios</h2>
                    <?php if (empty($usuariosEncontrados)): ?>
                        <p class="texto-secundario">No se encontraron usuarios.</p>
                    <?php else: ?>
                        <ul>
                            <!-- Recorremos cada usuario encontrado y mostramos su nombre y @username -->
                            <?php foreach ($usuariosEncontrados as $usuarioEncontrado): ?>
                                <li>
                                    <div class="usuario-encontrado">
                                        <strong><?php echo escapar($usuarioEncontrado['nombre']); ?></strong>
                                        <span>@<?php echo escapar($usuarioEncontrado['username']); ?></span>
                                        <form action="perfil.php" method="POST">
                                            <input type="hidden" name="username" value="<?php echo escapar($usuarioEncontrado['username']); ?>">
                                            <button class="boton-secundario" type="submit">Ver perfil</button>
                                        </form>                                    
                                    </div>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>

                <!-- Segundo bloque: títulos de preguntas encontrados -->
                <div id="resultados-preguntas">
                    <h2>Títulos de preguntas</h2>
                    <?php if (empty($preguntasEncontradas)): ?>
                        <p class="texto-secundario">No se encontraron títulos de preguntas.</p>
                    <?php else: ?>
                        <ul>
                            <!-- Recorremos cada pregunta y mostramos solo su título con enlace para abrirla -->
                            <?php foreach ($preguntasEncontradas as $preguntaEncontrada): ?>
                                <li>
                                    <a class="pregunta-encontrada" href="pregunta.php?id=<?php echo (int) $preguntaEncontrada['id_pregunta']; ?>">
                                        <?php echo escapar($preguntaEncontrada['titulo']); ?>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            </section>
        <?php else: ?>
            <!-- Si no hay búsqueda, mostramos la cabecera del foro y todas las preguntas -->
            <section class="foro-intro">
                <div>
                    <span class="auth-etiqueta">Comunidad de desarrolladores</span>
                    <h1>Preguntas de la comunidad</h1>
                    <p>Comparte una duda o ayuda a otros usuarios con sus respuestas.</p>
                </div>
                <a class="boton-principal boton-enlace" href="pregunta_form.php">Publicar pregunta</a>
            </section>

            <?php if (empty($preguntas)): ?>
                <section class="panel-vacio">
                    <h2>Aún no hay preguntas</h2>
                    <p>Sé la primera persona en compartir una pregunta con la comunidad.</p>
                </section>
            <?php else: ?>
                <section class="lista-preguntas" aria-label="Listado de preguntas">
                    <?php foreach ($preguntas as $pregunta): ?>
                        <?php
                        $adjuntosPregunta = $adjuntosPorPregunta[(int) $pregunta['id_pregunta']] ?? [];
                        ?>
                        <article class="tarjeta-pregunta">
                            <div class="pregunta-meta">
                                <span>Por <strong><?php echo escapar($pregunta['nombre']); ?></strong>
                                    (@<?php echo escapar($pregunta['username']); ?>)</span>
                                <time datetime="<?php echo escapar($pregunta['hora_subida']); ?>">
                                    <?php echo date('d/m/Y H:i', strtotime($pregunta['hora_subida'])); ?>
                                </time>
                            </div>
                            <h2><a href="pregunta.php?id=<?php echo (int) $pregunta['id_pregunta']; ?>"><?php echo escapar($pregunta['titulo']); ?></a></h2>
                            <p class="texto-pregunta"><?php echo nl2br(escapar($pregunta['descripcion'])); ?></p>
                            <?php if (!empty($adjuntosPregunta)): ?>
                                <!-- Muestra imágenes como vista previa y el resto como enlaces. -->
                                <div class="lista-adjuntos">
                                    <?php foreach ($adjuntosPregunta as $adjunto): ?>
                                        <a class="adjunto-archivo" href="../<?php echo escapar($adjunto['ruta_archivo']); ?>" target="_blank" rel="noopener noreferrer">
                                            <?php if (strpos($adjunto['tipo_archivo'], 'image/') === 0): ?>
                                                <img src="../<?php echo escapar($adjunto['ruta_archivo']); ?>"
                                                     alt="<?php echo escapar($adjunto['nombre_original_archivo']); ?>">
                                            <?php else: ?>
                                                <span><?php echo escapar($adjunto['nombre_original_archivo']); ?></span>
                                            <?php endif; ?>
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                            <div class="pregunta-pie">
                                <a href="pregunta.php?id=<?php echo (int) $pregunta['id_pregunta']; ?>">
                                    Ver pregunta y <?php echo (int) $pregunta['total_respuestas']; ?>
                                    <?php echo (int) $pregunta['total_respuestas'] === 1 ? 'respuesta' : 'respuestas'; ?>
                                </a>
                                <!-- Botón de like. Con JavaScript se envía sin recargar la página (ver js/validaciones.js) -->
                                <form class="form-like" action="../procs/like_proc.php" method="POST">
                                    <input type="hidden" name="tipo" value="pregunta">
                                    <input type="hidden" name="origen" value="dashboard">
                                    <input type="hidden" name="id_pregunta" value="<?php echo (int) $pregunta['id_pregunta']; ?>">
                                    <button class="boton-like <?php echo (int) $pregunta['ha_dado_like'] === 1 ? 'like-activo' : ''; ?>" type="submit">
                                        &#9829; <span><?php echo (int) $pregunta['total_likes']; ?></span>
                                    </button>
                                </form>
                                <!-- Editar y Eliminar solo aparecen si la pregunta es mía -->
                                <?php if ((int) $pregunta['id_usuario'] === (int) $_SESSION['usuario']): ?>
                                    <span class="acciones-propias">
                                        <a href="pregunta_form.php?id=<?php echo (int) $pregunta['id_pregunta']; ?>">Editar</a>
                                        <form action="../procs/eliminar_pregunta_proc.php" method="POST">
                                            <input type="hidden" name="accion" value="eliminar">
                                            <input type="hidden" name="id_pregunta" value="<?php echo (int) $pregunta['id_pregunta']; ?>">
                                            <button class="enlace-peligro" type="submit">Eliminar</button>
                                        </form>
                                    </span>
                                <?php endif; ?>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </section>
            <?php endif; ?>
        <?php endif; ?>
        <!-- Enlaces de Anterior / Siguiente (solo si hay más de una página) -->
        <?php if ($totalPaginas > 1): ?>
            <?php
            $parametrosPagina = $buscar !== '' ? ['buscar' => $buscar] : [];
            $parametrosPagina['pagina'] = $pagina - 1;
            $urlPaginaAnterior = 'dashboard.php?' . http_build_query($parametrosPagina);
            $parametrosPagina['pagina'] = $pagina + 1;
            $urlPaginaSiguiente = 'dashboard.php?' . http_build_query($parametrosPagina);
            ?>
            <nav class="paginacion" aria-label="Paginación de preguntas">
                <?php if ($pagina > 1): ?>
                    <a class="boton-secundario" rel="prev" href="<?php echo escapar($urlPaginaAnterior); ?>">Anterior</a>
                <?php endif; ?>
                <span class="paginacion-info">
                    Página <?php echo $pagina; ?> de <?php echo $totalPaginas; ?>
                    (<?php echo $totalPreguntas; ?> preguntas)
                </span>
                <?php if ($pagina < $totalPaginas): ?>
                    <a class="boton-secundario" rel="next" href="<?php echo escapar($urlPaginaSiguiente); ?>">Siguiente</a>
                <?php endif; ?>
            </nav>
        <?php endif; ?>
    </main>
    <script src="../js/validaciones.js"></script>
</body>
</html>
