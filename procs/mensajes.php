<?php
session_start();

require_once __DIR__ . '/../includes/funciones.php';
exigir_login('../vistas/login.php');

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
$friendsStatement->bindValue(':sender_case', $userId, PDO::PARAM_INT);
$friendsStatement->bindValue(':sender_filter', $userId, PDO::PARAM_INT);
$friendsStatement->bindValue(':receiver_filter', $userId, PDO::PARAM_INT);
$friendsStatement->bindValue(':status', 'aceptada', PDO::PARAM_STR);
$friendsStatement->execute();
$friends = $friendsStatement->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $chatLocation = ($_POST['chat_location'] ?? '') === 'root'
        ? '../chat.php'
        : '../vistas/chat.php';
    $receiverId = filter_var($_POST['receiver_id'] ?? null, FILTER_VALIDATE_INT);
    if ($receiverId === false || $receiverId === null) {
        http_response_code(400);
        exit('El destinatario del mensaje no es válido.');
    }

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
        header('Location: ' . $chatLocation . '?friend=' . $receiverId . '&error=invalid');
        exit;
    }

    $insertMessage = $conexion->prepare(
        'INSERT INTO tbl_mensajes (id_emisor, id_receptor, contenido)
         VALUES (:sender, :receiver, :content)'
    );
    $insertMessage->execute([
        ':sender' => $userId,
        ':receiver' => $receiverId,
        ':content' => $content
    ]);

    header('Location: ' . $chatLocation . '?friend=' . $receiverId);
    exit;
}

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
    $messagesStatement->bindValue(':my_sender', $userId, PDO::PARAM_INT);
    $messagesStatement->bindValue(':friend_receiver', $selectedFriendId, PDO::PARAM_INT);
    $messagesStatement->bindValue(':friend_sender', $selectedFriendId, PDO::PARAM_INT);
    $messagesStatement->bindValue(':my_receiver', $userId, PDO::PARAM_INT);
    $messagesStatement->execute();
    $messages = $messagesStatement->fetchAll(PDO::FETCH_ASSOC);
}

return array(
    'username' => $username,
    'friends' => $friends,
    'selectedFriendId' => $selectedFriendId,
    'selectedFriend' => $selectedFriend,
    'messages' => $messages,
    'messageError' => $_GET['error'] ?? ''
);