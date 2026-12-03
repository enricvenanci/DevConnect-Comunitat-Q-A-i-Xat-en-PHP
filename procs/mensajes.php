<?php
// PROCESO: MENSAJES DEL CHAT
// Este archivo hace dos cosas:
//  1) Si llega un POST, guarda un mensaje nuevo.
//  2) Si no, prepara los datos (amigos y mensajes) y los devuelve con return
//     para que los use vistas/chat.php.
session_start();

require_once __DIR__ . '/../includes/funciones.php';
exigir_login('../vistas/login.php');

// Si alguien abre este archivo directamente en el navegador (sin POST),
// lo mandamos a la página del chat.
if (
    isset($_SERVER['SCRIPT_FILENAME']) &&
    realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__ &&
    $_SERVER['REQUEST_METHOD'] !== 'POST'
) {
    header('Location: ../vistas/chat.php');
    exit;
}

require_once __DIR__ . '/../bd/conexion.php';

$userId = (int) $_SESSION['usuario'];
$username = $_SESSION['nom_real'];

// LISTA DE AMIGOS: solicitudes aceptadas donde yo soy el emisor o el receptor.
// El CASE elige "la otra persona" de cada solicitud (la que no soy yo).
$sqlFriends = 'SELECT users.id_usuario AS id_users,
                      users.username AS username_users
               FROM tbl_solicitudes AS requests
               INNER JOIN tbl_usuarios AS users
                 ON users.id_usuario = CASE
                    WHEN requests.id_emisor = :sender_case THEN requests.id_receptor
                    ELSE requests.id_emisor
                 END
               WHERE (requests.id_emisor = :sender_filter
                      OR requests.id_receptor = :receiver_filter)
                 AND requests.status = :status
               ORDER BY users.username';
$friendsStatement = $conexion->prepare($sqlFriends);
$friendsStatement->bindParam(':sender_case', $userId, PDO::PARAM_INT);
$friendsStatement->bindParam(':sender_filter', $userId, PDO::PARAM_INT);
$friendsStatement->bindParam(':receiver_filter', $userId, PDO::PARAM_INT);
$estadoAceptada = 'aceptada';
$friendsStatement->bindParam(':status', $estadoAceptada, PDO::PARAM_STR);
$friendsStatement->execute();
$friends = $friendsStatement->fetchAll(PDO::FETCH_ASSOC);

// ===== ENVIAR UN MENSAJE =====
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $receiverId = filter_var($_POST['receiver_id'] ?? null, FILTER_VALIDATE_INT);
    if ($receiverId === false || $receiverId === null) {
        http_response_code(400);
        exit('El destinatario del mensaje no es válido.');
    }

    // Solo dejamos enviar mensajes a personas que están en nuestra lista de amigos.
    $isFriend = false;
    foreach ($friends as $friend) {
        if ((int) $friend['id_users'] === $receiverId) {
            $isFriend = true;
            break;
        }
    }
    if (!$isFriend) {
        http_response_code(403);
        exit('Solo puedes enviar mensajes a amistades aceptadas.');
    }

    $content = $_POST['content'] ?? '';
    $content = is_string($content) ? trim($content) : '';
    if ($content === '' || mb_strlen($content, 'UTF-8') > 500) {
        header('Location: ../vistas/chat.php?friend=' . $receiverId . '&error=invalid');
        exit;
    }

    $insertMessage = $conexion->prepare(
        'INSERT INTO tbl_mensajes (id_emisor, id_receptor, contenido)
         VALUES (:sender, :receiver, :content)'
    );
    $insertMessage->bindParam(':sender', $userId, PDO::PARAM_INT);
    $insertMessage->bindParam(':receiver', $receiverId, PDO::PARAM_INT);
    $insertMessage->bindParam(':content', $content, PDO::PARAM_STR);
    $insertMessage->execute();

    header('Location: ../vistas/chat.php?friend=' . $receiverId);
    exit;
}

// ===== MOSTRAR EL CHAT =====
// Amigo elegido en la URL (chat.php?friend=id). Si no hay, abrimos el primero.
$selectedFriendId = filter_input(INPUT_GET, 'friend', FILTER_VALIDATE_INT);
if (!$selectedFriendId && count($friends) > 0) {
    $selectedFriendId = (int) $friends[0]['id_users'];
}

$selectedFriend = null;
$messages = array();

foreach ($friends as $friend) {
    if ((int) $friend['id_users'] === $selectedFriendId) {
        $selectedFriend = $friend;
        break;
    }
}

if ($selectedFriend !== null) {
    // Cargamos los mensajes entre yo y ese amigo (en los dos sentidos),
    // del más antiguo al más nuevo.
    $sqlMessages = 'SELECT messages.contenido AS content,
                           messages.hora_envio AS sent_at,
                           users.username AS sender_username
                    FROM tbl_mensajes AS messages
                    INNER JOIN tbl_usuarios AS users
                      ON users.id_usuario = messages.id_emisor
                    WHERE (messages.id_emisor = :my_sender
                           AND messages.id_receptor = :friend_receiver)
                       OR (messages.id_emisor = :friend_sender
                           AND messages.id_receptor = :my_receiver)
                    ORDER BY messages.hora_envio ASC, messages.id_mensaje ASC';
    $messagesStatement = $conexion->prepare($sqlMessages);
    $messagesStatement->bindParam(':my_sender', $userId, PDO::PARAM_INT);
    $messagesStatement->bindParam(':friend_receiver', $selectedFriendId, PDO::PARAM_INT);
    $messagesStatement->bindParam(':friend_sender', $selectedFriendId, PDO::PARAM_INT);
    $messagesStatement->bindParam(':my_receiver', $userId, PDO::PARAM_INT);
    $messagesStatement->execute();
    $messages = $messagesStatement->fetchAll(PDO::FETCH_ASSOC);
}

// Devolvemos los datos a vistas/chat.php, que los recoge con:
// $chatData = require __DIR__ . '/../procs/mensajes.php';
return array(
    'username' => $username,
    'friends' => $friends,
    'selectedFriendId' => $selectedFriendId,
    'selectedFriend' => $selectedFriend,
    'messages' => $messages,
    'messageError' => $_GET['error'] ?? ''
);