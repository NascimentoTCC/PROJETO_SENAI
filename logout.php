<?php
session_start();
require_once 'config.php';

// Registrar log de logout se o usuário estiver logado
if (isset($_SESSION['usuario_id'])) {
    $usuario_id = $_SESSION['usuario_id'];
    
    $stmt = $conn->prepare("INSERT INTO logs_sistema (usuario_id, acao, ip_address, user_agent) VALUES (?, 'Logout realizado', ?, ?)");
    $ip = $_SERVER['REMOTE_ADDR'];
    $userAgent = $_SERVER['HTTP_USER_AGENT'];
    $stmt->bind_param("iss", $usuario_id, $ip, $userAgent);
    $stmt->execute();
}

// Destruir sessão
session_unset();
session_destroy();

// Redirecionar para login
header('Location: login.php');
exit;
?>
