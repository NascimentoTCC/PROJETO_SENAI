<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'projeto_senai'); // Alterado de sistema_senai para projeto_senai

try {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    
    if ($conn->connect_error) {
        die("Erro na conexão: " . $conn->connect_error);
    }
    
    $conn->set_charset("utf8");
    
} catch (Exception $e) {
    die("Erro ao conectar ao banco: " . $e->getMessage());
}

function sanitize($input) {
    global $conn;
    return $conn->real_escape_string(trim($input));
}

function validarEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

function validarCPF($cpf) {
    $cpf = preg_replace('/\D/', '', $cpf);
    if (strlen($cpf) != 11 || preg_match('/^(\d)\1{10}$/', $cpf)) {
        return false;
    }
    
    $soma = 0;
    for ($i = 0; $i < 9; $i++) {
        $soma += $cpf[$i] * (10 - $i);
    }
    $resto = (($soma * 10) % 11) % 10;
    if ($resto != $cpf[9]) return false;
    
    $soma = 0;
    for ($i = 0; $i < 10; $i++) {
        $soma += $cpf[$i] * (11 - $i);
    }
    $resto = (($soma * 10) % 11) % 10;
    if ($resto != $cpf[10]) return false;
    
    return true;
}

function validarTelefone($telefone) {
    $numero = preg_replace('/\D/', '', $telefone);
    return strlen($numero) == 11;
}

function hash_senha($senha) {
    return password_hash($senha, PASSWORD_BCRYPT);
}

function verificar_senha($senha, $hash) {
    return password_verify($senha, $hash);
}
?>
