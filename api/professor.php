<?php

header('Content-Type: application/json');
require_once '../config.php';

session_start();

if (!isset($_SESSION['usuario_id'])) {
    http_response_code(401);
    echo json_encode(['erro' => 'Não autenticado']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $query = "SELECT id, nome, email, telefone, competencia, criado_em FROM professores ORDER BY nome";
    $result = $conn->query($query);
    
    $professores = [];
    while ($row = $result->fetch_assoc()) {
        $professores[] = $row;
    }
    
    echo json_encode($professores);
}

elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $dados = json_decode(file_get_contents("php://input"), true);
    
    $nome = sanitize($dados['nome'] ?? '');
    $email = sanitize($dados['email'] ?? '');
    $telefone = sanitize($dados['telefone'] ?? '');
    $competencia = sanitize($dados['especialidade'] ?? '');
    $carga_horaria = sanitize($dados['carga_horaria'] ?? 40);
    
    if (empty($nome) || empty($email) || empty($telefone) || empty($competencia)) {
        http_response_code(400);
        echo json_encode(['erro' => 'Campos obrigatórios faltando']);
        exit;
    }
    
    if (!validarEmail($email)) {
        http_response_code(400);
        echo json_encode(['erro' => 'Email inválido']);
        exit;
    }
    
    if (!validarTelefone($telefone)) {
        http_response_code(400);
        echo json_encode(['erro' => 'Telefone inválido']);
        exit;
    }
    
    $query = "SELECT id FROM professores WHERE email = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("s", $email);
    $stmt->execute();
    
    if ($stmt->get_result()->num_rows > 0) {
        http_response_code(400);
        echo json_encode(['erro' => 'Email já cadastrado']);
        exit;
    }
    
    $query = "INSERT INTO professores (nome, email, telefone, competencia, criado_em) 
              VALUES (?, ?, ?, ?, NOW())";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("ssss", $nome, $email, $telefone, $competencia);
    
    if ($stmt->execute()) {
        http_response_code(201);
        echo json_encode([
            'sucesso' => true,
            'id' => $conn->insert_id,
            'mensagem' => 'Professor adicionado com sucesso'
        ]);
    } else {
        http_response_code(500);
        echo json_encode(['erro' => 'Erro ao adicionar professor']);
    }
}
?>
