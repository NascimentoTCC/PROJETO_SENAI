<?php

header('Content-Type: application/json');
require_once '../config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $dados = json_decode(file_get_contents("php://input"), true);
    
    $nome = sanitize($dados['nome'] ?? '');
    $email = sanitize($dados['email'] ?? '');
    $cpf = sanitize($dados['cpf'] ?? '');
    $telefone = sanitize($dados['telefone'] ?? '');
    $papel = sanitize($dados['papel'] ?? '');
    $senha = $dados['password'] ?? '';
    
    if (empty($nome) || empty($email) || empty($cpf) || empty($telefone) || empty($papel) || empty($senha)) {
        http_response_code(400);
        echo json_encode(['erro' => 'Todos os campos são obrigatórios']);
        exit;
    }
    
    if (!validarEmail($email)) {
        http_response_code(400);
        echo json_encode(['erro' => 'Email inválido']);
        exit;
    }
    
    if (!validarCPF($cpf)) {
        http_response_code(400);
        echo json_encode(['erro' => 'CPF inválido']);
        exit;
    }
    
    if (!validarTelefone($telefone)) {
        http_response_code(400);
        echo json_encode(['erro' => 'Telefone inválido']);
        exit;
    }
    
    if (!in_array($papel, ['professor', 'coordenador'])) {
        http_response_code(400);
        echo json_encode(['erro' => 'Papel inválido']);
        exit;
    }
    
    $query = "SELECT id FROM usuarios WHERE email = ? OR cpf = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("ss", $email, $cpf);
    $stmt->execute();
    
    if ($stmt->get_result()->num_rows > 0) {
        http_response_code(400);
        echo json_encode(['erro' => 'Email ou CPF já cadastrado']);
        exit;
    }
    
    $senha_hash = hash_senha($senha);
    
    $query = "INSERT INTO usuarios (nome, email, cpf, telefone, papel, senha, criado_em) 
              VALUES (?, ?, ?, ?, ?, ?, NOW())";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("ssssss", $nome, $email, $cpf, $telefone, $papel, $senha_hash);
    
    if ($stmt->execute()) {
        http_response_code(201);
        echo json_encode([
            'sucesso' => true,
            'mensagem' => 'Cadastro realizado com sucesso'
        ]);
    } else {
        http_response_code(500);
        echo json_encode(['erro' => 'Erro ao cadastrar']);
    }
}
?>
