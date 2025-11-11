<?php

session_start();

if (!isset($_SESSION['usuario_id'])) {
    header('Location: login.php');
    exit;
}

require_once 'config.php';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema SENAI - Dashboard</title>
    <style>
    </style>
</head>
<body>
    <header>
        <h1>
            <div class="logo">S</div>
            Sistema SENAI
        </h1>
        <nav>
            <button class="active" onclick="showSection('dashboard')">Dashboard</button>
            <button onclick="showSection('gerar')">Gerar</button>
            <button onclick="showSection('agenda')">Agenda</button>
            <button onclick="showSection('professores')">Professores</button>
            <button onclick="fazerLogout()" style="background: var(--bright-yellow); color: var(--primary-blue); border-color: var(--bright-yellow);">Sair</button>
        </nav>
    </header>
    
    <div class="container">
    </div>
    
    <!-- ... existing modal ... -->
    
    <script>
        
        const usuarioAtual = "<?php echo $_SESSION['usuario_nome']; ?>";
        
        function fazerLogout() {
            if (confirm('Tem certeza que deseja sair?')) {
                window.location.href = 'logout.php';
            }
        }
        
        async function carregarProfessoresAPI() {
            try {
                const response = await fetch('api/professores.php');
                const professores = await response.json();
                
                const tbody = document.querySelector('#tabelaProfessores tbody');
                tbody.innerHTML = professores.map(p => `
                    <tr>
                        <td>${p.nome}</td>
                        <td>${p.email}</td>
                        <td>${p.competencia}</td>
                        <td>40h/semana</td>
                        <td><span class="badge badge-active">ativo</span></td>
                        <td>
                            <button class="btn btn-secondary" style="padding: 8px 15px;">Editar</button>
                        </td>
                    </tr>
                `).join('');
            } catch (error) {
                console.error('Erro ao carregar professores:', error);
            }
        }
        
        async function adicionarProfessor(dados) {
            try {
                const response = await fetch('api/professores.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(dados)
                });
                
                const result = await response.json();
                
                if (response.ok) {
                    alert('Professor adicionado com sucesso!');
                    fecharModal();
                    document.getElementById('formProfessor').reset();
                    carregarProfessoresAPI();
                } else {
                    alert(result.erro || 'Erro ao adicionar professor');
                }
            } catch (error) {
                console.error('Erro:', error);
                alert('Erro de conexão com servidor');
            }
        }
        
        document.addEventListener('DOMContentLoaded', function() {
            carregarProfessoresAPI();
        });
        
        document.getElementById('formProfessor').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const nome = document.getElementById('nomeProfessor').value.trim();
            const email = document.getElementById('emailProfessor').value.trim();
            const telefone = document.getElementById('telefoneProfessor').value.trim();
            const especialidade = document.getElementById('especialidadeProfessor').value.trim();
            const carga_horaria = document.getElementById('cargaProfessor').value;
            
            if (!validarNome(nome)) {
                alert('Nome inválido');
                return;
            }
            if (!validarEmail(email)) {
                alert('Email inválido');
                return;
            }
            if (!validarTelefone(telefone)) {
                alert('Telefone inválido');
                return;
            }
            if (!validarEspecialidade(especialidade)) {
                alert('Especialidade inválida');
                return;
            }
            if (!validarCargaHoraria(carga_horaria)) {
                alert('Carga horária inválida');
                return;
            }
            
            adicionarProfessor({
                nome,
                email,
                telefone,
                especialidade,
                carga_horaria
            });
        });
    </script>
</body>
</html>
