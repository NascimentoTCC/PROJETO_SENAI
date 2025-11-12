<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1 style='color: #003DA5;'>Teste de Conexão - Sistema SENAI</h1>";

$conn = new mysqli('localhost', 'root', '', 'projeto_senai');

if ($conn->connect_error) {
    echo "<p style='color: red;'><strong>✗ ERRO:</strong> Não consegui conectar ao banco de dados.</p>";
    echo "<p>Erro: " . $conn->connect_error . "</p>";
    echo "<p><strong>Verifique:</strong></p>";
    echo "<ul>";
    echo "<li>Se MySQL está rodando (WampServer 🟢 verde)</li>";
    echo "<li>Se o banco 'projeto_senai' foi criado no phpMyAdmin</li>";
    echo "<li>Se o arquivo projeto_senai.sql foi importado corretamente</li>";
    echo "</ul>";
} else {
    echo "<p style='color: green;'><strong>✓ SUCESSO:</strong> Conectado ao banco de dados!</p>";
    
    // Listar tabelas
    $result = $conn->query("SHOW TABLES");
    echo "<p><strong>Tabelas encontradas:</strong></p>";
    echo "<ul>";
    while ($row = $result->fetch_row()) {
        echo "<li>" . $row[0] . "</li>";
    }
    echo "</ul>";
    
    // Contar usuários
    $result = $conn->query("SELECT COUNT(*) as total FROM usuarios");
    $row = $result->fetch_assoc();
    echo "<p><strong>Usuários cadastrados:</strong> " . $row['total'] . "</p>";
    
    echo "<hr>";
    echo "<p><strong>Próximos passos:</strong></p>";
    echo "<ol>";
    echo "<li>Acesse <a href='login.php'>login.php</a> para acessar o sistema</li>";
    echo "<li>Crie uma conta de professor ou coordenador</li>";
    echo "<li>Faça login e explore o dashboard</li>";
    echo "<li>Adicione professores na seção 'Professores'</li>";
    echo "</ol>";
}
?>
