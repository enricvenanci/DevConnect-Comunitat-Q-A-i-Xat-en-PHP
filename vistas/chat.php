<?php
// Toda la lógica está en procs/mensajes.php, que devuelve un array con los datos.
// Aquí solo los guardamos en variables para usarlos en el HTML.
$chatData = require __DIR__ . '/../procs/mensajes.php';
$username = $chatData['username'];
$friends = $chatData['friends'];
$selectedFriendId = $chatData['selectedFriendId'];
$selectedFriend = $chatData['selectedFriend'];
$messages = $chatData['messages'];
$messageError = $chatData['messageError'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DevConnect | Chat</title>
    <link rel="stylesheet" href="../css/estilos.css">
</head>
<body class="pagina-foro">
    <header class="barra-superior">
        <a class="marca marca-foro" href="dashboard.php" aria-label="DevConnect, inicio">
            <span class="marca-icono" aria-hidden="true">D</span>DevConnect
        </a>
        <div class="usuario-activo">Conectado como <strong><?php echo htmlspecialchars($username, ENT_QUOTES, 'UTF-8'); ?></strong></div>
        <nav class="barra-acciones" aria-label="Cuenta">
            <a class="boton-secundario" href="dashboard.php">Inicio</a>
            <a class="boton-secundario" href="perfil.php">Mi perfil</a>
            <form action="../procs/logout_proc.php" method="post">
                <button class="boton-secundario" type="submit">Cerrar sesión</button>
            </form>
        </nav>
    </header>

    <main class="foro-contenedor">
        <div class="foro-intro">
            <div>
                <h1>Mis chats</h1>
                <p>Conversaciones con tus amistades aceptadas.</p>
            </div>
            <a class="boton-principal boton-enlace" href="dashboard.php">Buscar gente</a>
        </div>

        <!-- Lista de amigos: al pulsar uno se abre su conversación -->
        <section class="tarjeta-pregunta" aria-label="Lista de amistades">
            <h2>Amistades</h2>
            <?php if (count($friends) === 0) { ?>
                <p class="texto-secundario">Todavía no tienes amistades aceptadas.</p>
            <?php } else { ?>
                <nav class="resultados-busqueda" aria-label="Selecciona una amistad">
                    <?php foreach ($friends as $friend) { ?>
                        <a
                            class="pregunta-encontrada"
                            href="chat.php?friend=<?php echo (int) $friend['id_users']; ?>"
                            <?php echo $selectedFriendId === (int) $friend['id_users'] ? 'aria-current="page"' : ''; ?>
                        >
                            <span><?php echo htmlspecialchars($friend['username_users'], ENT_QUOTES, 'UTF-8'); ?></span>
                            <?php if ($selectedFriendId === (int) $friend['id_users']) { ?>
                                <span class="contador" aria-label="Conversación seleccionada">✓</span>
                            <?php } ?>
                        </a>
                    <?php } ?>
                </nav>
            <?php } ?>
        </section>

        <section aria-label="Conversación">
            <?php if ($selectedFriend !== null) { ?>
                <section class="tarjeta-pregunta">
                    <h2>Conversación con <?php echo htmlspecialchars($selectedFriend['username_users'], ENT_QUOTES, 'UTF-8'); ?></h2>
                </section>

                <section class="seccion-respuestas" aria-live="polite">
                    <h2>Mensajes <span class="contador"><?php echo count($messages); ?></span></h2>
                    <?php if (count($messages) === 0) { ?>
                        <div class="panel-vacio">
                            <p>Todavía no hay mensajes. ¡Di hola!</p>
                        </div>
                    <?php } else { ?>
                        <?php foreach ($messages as $message) { ?>
                            <article class="tarjeta-respuesta">
                                <div class="pregunta-meta">
                                    <strong><?php echo htmlspecialchars($message['sender_username'], ENT_QUOTES, 'UTF-8'); ?></strong>
                                    <time datetime="<?php echo htmlspecialchars($message['sent_at'], ENT_QUOTES, 'UTF-8'); ?>">
                                        <?php echo date('d/m/Y H:i', strtotime($message['sent_at'])); ?>
                                    </time>
                                </div>
                                <p><?php echo nl2br(htmlspecialchars($message['content'], ENT_QUOTES, 'UTF-8')); ?></p>
                            </article>
                        <?php } ?>
                    <?php } ?>
                </section>

                <?php if ($messageError === 'invalid') { ?>
                    <div class="alerta alerta-error" role="alert">Escribe un mensaje de hasta 500 caracteres.</div>
                <?php } ?>

                <!-- Formulario para enviar un mensaje (lo procesa procs/mensajes.php) -->
                <section class="panel-formulario">
                    <h2>Enviar mensaje</h2>
                    <form id="form_message" action="../procs/mensajes.php" method="post">
                        <input type="hidden" name="receiver_id" value="<?php echo (int) $selectedFriend['id_users']; ?>">
                        <div class="campo">
                            <label for="message-content">Escribe un mensaje (máximo 500 caracteres)</label>
                            <input
                                type="text"
                                id="message-content"
                                name="content"
                                placeholder="Escribe un mensaje..."
                                maxlength="500"
                                required
                            >
                        </div>
                        <button class="boton-principal boton-ajustado" type="submit">Enviar</button>
                    </form>
                </section>
            <?php } else { ?>
                <div class="panel-vacio">
                    <h2>Tu espacio para conversar</h2>
                    <p>Selecciona una amistad aceptada o busca gente para empezar.</p>
                    <a class="boton-secundario" href="dashboard.php">Buscar gente</a>
                </div>
            <?php } ?>
        </section>
    </main>

</body>
</html>