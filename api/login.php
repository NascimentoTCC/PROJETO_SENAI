<?php

header('Content-Type: application/json');
require_once '../config.php';

session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $dados = json_decode(file_get_contents("php://input"), true);
    
    $email = sanitize($dados['email'] ?? '');
    $senha = $dados['password'] ?? '';
    
    if (!validarEmail($email) || empty($senha)) {
        http_response_code(400);
        echo json_encode(['erro' => 'Email ou senha inválidos']);
        exit;
    }
    
    $query = "SELECT id, nome, email, papel, senha FROM usuarios WHERE email = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 1) {
        $usuario = $result->fetch_assoc();
        
        if (verificar_senha($senha, $usuario['senha'])) {
            $_SESSION['usuario_id'] = $usuario['id'];
            $_SESSION['usuario_nome'] = $usuario['nome'];
            $_SESSION['usuario_papel'] = $usuario['papel'];
            
            http_response_code(200);
            echo json_encode([
                'sucesso' => true,
                'mensagem' => 'Login realizado com sucesso',
                'usuario' => [
                    'nome' => $usuario['nome'],
                    'papel' => $usuario['papel']
                ]
            ]);
        } else {
            http_response_code(401);
            echo json_encode(['erro' => 'Email ou senha incorretos']);
        }
    } else {
        http_response_code(401);
        echo json_encode(['erro' => 'Email ou senha incorretos']);
    }
}
?>
