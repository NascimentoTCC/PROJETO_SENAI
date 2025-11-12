<?php
session_start();
require_once 'config.php';

// Verificar se está logado
if (!isset($_SESSION['usuario_id'])) {
    header('Location: login.php');
    exit;
}

$usuario_id = $_SESSION['usuario_id'];
$usuario_nome = $_SESSION['usuario_nome'];
$usuario_papel = $_SESSION['usuario_papel'];

// Buscar estatísticas do dashboard
$stmt = $conn->query("SELECT * FROM vw_dashboard_stats");
$stats = $stmt->fetch_assoc();

// Buscar cursos
$cursos = $conn->query("SELECT * FROM cursos WHERE status = 'ativo' ORDER BY nome");

// Buscar professores
$professores = $conn->query("SELECT u.id, u.nome, u.email, u.status, p.especialidade, p.carga_horaria_semanal 
                             FROM usuarios u 
                             JOIN professores p ON u.id = p.usuario_id 
                             WHERE u.papel = 'professor' 
                             ORDER BY u.nome");

// Buscar agenda
$agenda = $conn->query("SELECT * FROM vw_agenda_completa WHERE data_aula >= CURDATE() ORDER BY data_aula, hora_inicio LIMIT 10");

// Processar adição de professor
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_professor') {
    $nome = sanitize($_POST['nome']);
    $email = sanitize($_POST['email']);
    $telefone = sanitize($_POST['telefone']);
    $especialidade = sanitize($_POST['especialidade']);
    $carga_horaria = intval($_POST['carga_horaria']);
    $senha_padrao = hash_senha('senha123');
    
    $conn->begin_transaction();
    
    try {
        // Inserir usuário
        $stmt = $conn->prepare("INSERT INTO usuarios (nome, email, telefone, senha, papel, status) VALUES (?, ?, ?, ?, 'professor', 'ativo')");
        $stmt->bind_param("ssss", $nome, $email, $telefone, $senha_padrao);
        $stmt->execute();
        
        $novo_usuario_id = $conn->insert_id;
        
        // Inserir professor
        $stmt = $conn->prepare("INSERT INTO professores (usuario_id, especialidade, carga_horaria_semanal, data_admissao) VALUES (?, ?, ?, CURDATE())");
        $stmt->bind_param("isi", $novo_usuario_id, $especialidade, $carga_horaria);
        $stmt->execute();
        
        // Registrar log
        $stmt = $conn->prepare("INSERT INTO logs_sistema (usuario_id, acao, tabela_afetada, registro_id) VALUES (?, 'Adicionou professor', 'professores', ?)");
        $stmt->bind_param("ii", $usuario_id, $novo_usuario_id);
        $stmt->execute();
        
        $conn->commit();
        
        echo json_encode(['success' => true, 'message' => 'Professor adicionado com sucesso!']);
        exit;
    } catch (Exception $e) {
        $conn->rollback();
        echo json_encode(['success' => false, 'message' => 'Erro ao adicionar professor: ' . $e->getMessage()]);
        exit;
    }
}

// Processar geração de calendário
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'gerar_calendario') {
    $curso_id = intval($_POST['curso_id']);
    
    // Aqui você implementaria a lógica de geração de calendário
    // Por enquanto, retornamos um resultado simulado
    
    echo json_encode([
        'success' => true,
        'aulas_inseridas' => 45,
        'total_aulas' => 50,
        'conflitos' => ['Conflito em 2025-03-15 para JavaScript']
    ]);
    exit;
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema SENAI - Dashboard</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        :root {
            --primary-blue: #003DA5;
            --bright-yellow: #FFD700;
            --black: #000000;
            --white: #ffffff;
            --light-gray: #f5f5f5;
            --medium-gray: #e0e0e0;
        }
        
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            background: var(--light-gray);
            min-height: 100vh;
        }
        
        header {
            background: var(--primary-blue);
            color: var(--white);
            padding: 20px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 4px solid var(--bright-yellow);
        }
        
        header h1 {
            font-size: 20px;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 15px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .logo {
            width: 40px;
            height: 40px;
            background: var(--bright-yellow);
            color: var(--primary-blue);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 900;
            font-size: 20px;
            letter-spacing: -1px;
            border-radius: 50%;
        }
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .user-info span {
            font-size: 14px;
        }
        
        nav {
            display: flex;
            gap: 5px;
        }
        
        nav button {
            background: transparent;
            border: 2px solid var(--white);
            color: var(--white);
            padding: 10px 20px;
            cursor: pointer;
            font-size: 13px;
            transition: all 0.3s;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-weight: 600;
            border-radius: 30px;
        }
        
        nav button:hover {
            background: var(--bright-yellow);
            color: var(--primary-blue);
            border-color: var(--bright-yellow);
        }
        
        nav button.active {
            background: var(--bright-yellow);
            color: var(--primary-blue);
            border-color: var(--bright-yellow);
        }
        
        .logout-btn {
            background: transparent;
            border: 2px solid var(--white);
            color: var(--white);
            padding: 8px 20px;
            cursor: pointer;
            font-size: 12px;
            transition: all 0.3s;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-weight: 600;
            border-radius: 30px;
            text-decoration: none;
        }
        
        .logout-btn:hover {
            background: var(--bright-yellow);
            color: var(--primary-blue);
            border-color: var(--bright-yellow);
        }
        
        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 40px;
        }
        
        .section {
            display: none;
        }
        
        .section.active {
            display: block;
            animation: fadeIn 0.3s;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
        }
        
        .stat-card {
            border-radius: 20px;
            background: var(--white);
            border: 3px solid var(--primary-blue);
            padding: 30px;
            text-align: center;
            box-shadow: 0 4px 6px rgba(0, 61, 165, 0.1);
        }
        
        .stat-card h3 {
            font-size: 48px;
            font-weight: 900;
            margin-bottom: 10px;
            color: var(--primary-blue);
            letter-spacing: -2px;
        }
        
        .stat-card p {
            color: var(--primary-blue);
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 1px;
            font-weight: 600;
        }
        
        .card {
            background: var(--white);
            border: 3px solid var(--primary-blue);
            padding: 30px;
            margin-bottom: 30px;
            border-radius: 15px;
            box-shadow: 0 4px 6px rgba(0, 61, 165, 0.1);
        }
        
        .card h2 {
            color: var(--primary-blue);
            margin-bottom: 25px;
            font-size: 20px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1px;
            border-bottom: 3px solid var(--bright-yellow);
            padding-bottom: 15px;
        }
        
        .calendar-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 20px;
            margin-top: 25px;
        }
        
        .calendar-card {
            background: var(--primary-blue);
            color: var(--white);
            padding: 25px;
            border: 3px solid var(--primary-blue);
            border-radius: 20px;
            box-shadow: 0 4px 6px rgba(0, 61, 165, 0.2);
        }
        
        .calendar-card h3 {
            margin-bottom: 15px;
            font-size: 18px;
            font-weight: 700;
        }
        
        .calendar-card p {
            font-size: 13px;
            color: var(--bright-yellow);
            margin-bottom: 8px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: var(--primary-blue);
            font-weight: 600;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 14px;
            border: 2px solid var(--medium-gray);
            background: var(--white);
            font-size: 14px;
            transition: all 0.3s;
            color: var(--black);
            font-family: inherit;
            border-radius: 12px;
        }
        
        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: var(--primary-blue);
            background: var(--light-gray);
            box-shadow: 0 0 0 3px rgba(0, 61, 165, 0.1);
        }
        
        .btn {
            padding: 14px 30px;
            border: none;
            cursor: pointer;
            font-size: 13px;
            transition: all 0.3s;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1px;
            font-family: inherit;
            border-radius: 40px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        }
        
        .btn-primary {
            background: var(--white);
            color: var(--primary-blue);
            border: 2px solid var(--primary-blue);
        }
        
        .btn-primary:hover {
            background: var(--bright-yellow);
            color: var(--black);
            border-color: var(--bright-yellow);
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(255, 215, 0, 0.3);
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        
        table thead {
            background: var(--primary-blue);
            color: var(--white);
        }
        
        table th {
            padding: 15px;
            text-align: left;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 1px;
            font-weight: 700;
            border: 2px solid var(--primary-blue);
        }
        
        table td {
            padding: 15px;
            text-align: left;
            border: 1px solid var(--medium-gray);
            font-size: 14px;
        }
        
        table tbody tr:hover {
            background: var(--light-gray);
        }
        
        .badge {
            display: inline-block;
            padding: 5px 12px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border-radius: 20px;
            border: 1px solid var(--primary-blue);
        }
        
        .badge-active {
            background: var(--primary-blue);
            color: var(--white);
        }
        
        .alert {
            padding: 20px;
            margin: 20px 0;
            border-left: 4px solid var(--primary-blue);
            animation: slideIn 0.3s;
            border-radius: 8px;
        }
        
        @keyframes slideIn {
            from { transform: translateX(-20px); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
        
        .alert-success {
            background: #e8f4fd;
            color: var(--primary-blue);
        }
        
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.8);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }
        
        .modal.active {
            display: flex;
        }
        
        .modal-content {
            background: var(--white);
            padding: 40px;
            border: 3px solid var(--primary-blue);
            border-radius: 20px;
            max-width: 600px;
            width: 90%;
            max-height: 80vh;
            overflow-y: auto;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.3);
        }
        
        .close-modal {
            float: right;
            font-size: 24px;
            cursor: pointer;
            color: var(--primary-blue);
            font-weight: bold;
            line-height: 1;
        }
        
        .close-modal:hover {
            color: var(--bright-yellow);
        }
        
        @media (max-width: 768px) {
            header {
                flex-direction: column;
                gap: 20px;
                padding: 20px;
            }
            
            nav {
                width: 100%;
                flex-wrap: wrap;
            }
            
            nav button {
                flex: 1;
                min-width: 120px;
            }
            
            .container {
                padding: 20px;
            }
            
            .stats {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <header>
        <h1>
            <div class="logo">S</div>
            Sistema SENAI
        </h1>
        <div class="user-info">
            <span>Olá, <?php echo htmlspecialchars($usuario_nome); ?> (<?php echo ucfirst($usuario_papel); ?>)</span>
            <a href="logout.php" class="logout-btn">Sair</a>
        </div>
    </header>
    
    <nav style="background: var(--primary-blue); padding: 10px 40px;">
        <button class="active" onclick="showSection('dashboard')">Dashboard</button>
        <button onclick="showSection('gerar')">Gerar</button>
        <button onclick="showSection('agenda')">Agenda</button>
        <button onclick="showSection('professores')">Professores</button>
    </nav>
    
    <div class="container">
        <!-- Dashboard Section -->
        <div id="dashboard" class="section active">
            <div class="stats">
                <div class="stat-card">
                    <h3><?php echo $stats['total_cursos']; ?></h3>
                    <p>Cursos Ativos</p>
                </div>
                <div class="stat-card">
                    <h3><?php echo $stats['total_professores']; ?></h3>
                    <p>Professores</p>
                </div>
                <div class="stat-card">
                    <h3><?php echo $stats['total_aulas_agendadas']; ?></h3>
                    <p>Aulas Agendadas</p>
                </div>
                <div class="stat-card">
                    <h3><?php echo $stats['total_conflitos']; ?></h3>
                    <p>Conflitos</p>
                </div>
            </div>
            
            <div class="card">
                <h2>Cursos Disponíveis</h2>
                <div class="calendar-grid">
                    <?php while ($curso = $cursos->fetch_assoc()): ?>
                        <div class="calendar-card">
                            <h3><?php echo htmlspecialchars($curso['nome']); ?></h3>
                            <p>Turno: <?php echo htmlspecialchars($curso['turno']); ?></p>
                            <p>Carga Horária: <?php echo $curso['carga_horaria_total']; ?>h</p>
                            <p>Status: <span class="badge badge-active"><?php echo ucfirst($curso['status']); ?></span></p>
                        </div>
                    <?php endwhile; ?>
                </div>
            </div>
        </div>
        
        <!-- Gerar Calendário Section -->
        <div id="gerar" class="section">
            <div class="card">
                <h2>Gerar Calendário Automático</h2>
                <p style="margin-bottom: 25px; color: #666; font-size: 14px;">
                    Selecione um curso para gerar automaticamente o calendário de aulas.
                </p>
                
                <form id="formGerarCalendario">
                    <div class="form-group">
                        <label for="cursoSelect">Selecione o Curso</label>
                        <select id="cursoSelect" required>
                            <option value="">-- Selecione --</option>
                            <?php 
                            $cursos->data_seek(0);
                            while ($curso = $cursos->fetch_assoc()): 
                            ?>
                                <option value="<?php echo $curso['id']; ?>"><?php echo htmlspecialchars($curso['nome']); ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">Gerar Calendário</button>
                </form>
                
                <div id="resultadoGeracao"></div>
            </div>
        </div>
        
        <!-- Ver Agenda Section -->
        <div id="agenda" class="section">
            <div class="card">
                <h2>Agenda de Aulas</h2>
                
                <table>
                    <thead>
                        <tr>
                            <th>Data</th>
                            <th>Horário</th>
                            <th>Curso</th>
                            <th>Turma</th>
                            <th>Professor</th>
                            <th>Competência</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($aula = $agenda->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo date('d/m/Y', strtotime($aula['data_aula'])); ?></td>
                                <td><?php echo substr($aula['hora_inicio'], 0, 5) . ' - ' . substr($aula['hora_fim'], 0, 5); ?></td>
                                <td><?php echo htmlspecialchars($aula['curso']); ?></td>
                                <td><?php echo htmlspecialchars($aula['turma']); ?></td>
                                <td><?php echo htmlspecialchars($aula['professor']); ?></td>
                                <td><?php echo htmlspecialchars($aula['competencia']); ?></td>
                                <td><span class="badge badge-active"><?php echo ucfirst($aula['status']); ?></span></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <!-- Professores Section -->
        <div id="professores" class="section">
            <div class="card">
                <h2>Gestão de Professores</h2>
                
                <button class="btn btn-primary" onclick="abrirModalProfessor()" style="margin-bottom: 25px;">
                    Adicionar Professor
                </button>
                
                <table>
                    <thead>
                        <tr>
                            <th>Nome</th>
                            <th>Email</th>
                            <th>Especialidade</th>
                            <th>Carga Horária</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($prof = $professores->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($prof['nome']); ?></td>
                                <td><?php echo htmlspecialchars($prof['email']); ?></td>
                                <td><?php echo htmlspecialchars($prof['especialidade']); ?></td>
                                <td><?php echo $prof['carga_horaria_semanal']; ?>h/semana</td>
                                <td><span class="badge badge-active"><?php echo ucfirst($prof['status']); ?></span></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <!-- Modal Professor -->
    <div id="modalProfessor" class="modal">
        <div class="modal-content">
            <span class="close-modal" onclick="fecharModal()">&times;</span>
            <h2 style="margin-bottom: 30px; font-size: 20px; text-transform: uppercase; letter-spacing: 1px; color: var(--primary-blue);">Adicionar Professor</h2>
            
            <form id="formProfessor">
                <div class="form-group">
                    <label>Nome</label>
                    <input type="text" id="nomeProfessor" name="nome" placeholder="Nome completo" required>
                </div>
                
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" id="emailProfessor" name="email" placeholder="email@senai.br" required>
                </div>
                
                <div class="form-group">
                    <label>Telefone</label>
                    <input type="tel" id="telefoneProfessor" name="telefone" maxlength="11" placeholder="11999999999" required>
                </div>
                
                <div class="form-group">
                    <label>Especialidade</label>
                    <input type="text" id="especialidadeProfessor" name="especialidade" placeholder="ex: Programação Web" required>
                </div>
                
                <div class="form-group">
                    <label>Carga Horária Semanal</label>
                    <input type="number" id="cargaProfessor" name="carga_horaria" value="40" min="1" max="60" required>
                </div>
                
                <button type="submit" class="btn btn-primary">Salvar</button>
            </form>
        </div>
    </div>
    
    <script>
        function showSection(sectionId) {
            document.querySelectorAll('.section').forEach(s => s.classList.remove('active'));
            document.querySelectorAll('nav button').forEach(b => b.classList.remove('active'));
            
            document.getElementById(sectionId).classList.add('active');
            event.target.classList.add('active');
        }
        
        function abrirModalProfessor() {
            document.getElementById('modalProfessor').classList.add('active');
        }
        
        function fecharModal() {
            document.getElementById('modalProfessor').classList.remove('active');
        }
        
        document.getElementById('formProfessor').addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            formData.append('action', 'add_professor');
            
            try {
                const response = await fetch('index.php', {
                    method: 'POST',
                    body: formData
                });
                
                const data = await response.json();
                
                if (data.success) {
                    alert(data.message);
                    fecharModal();
                    this.reset();
                    location.reload();
                } else {
                    alert(data.message);
                }
            } catch (error) {
                alert('Erro ao adicionar professor');
            }
        });
        
        document.getElementById('formGerarCalendario').addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const cursoId = document.getElementById('cursoSelect').value;
            const resultadoDiv = document.getElementById('resultadoGeracao');
            
            resultadoDiv.innerHTML = '<div class="alert alert-success">Gerando calendário...</div>';
            
            const formData = new FormData();
            formData.append('action', 'gerar_calendario');
            formData.append('curso_id', cursoId);
            
            try {
                const response = await fetch('index.php', {
                    method: 'POST',
                    body: formData
                });
                
                const data = await response.json();
                
                if (data.success) {
                    let html = '<div class="alert alert-success">Calendário gerado com sucesso!</div>';
                    html += `<p style="margin-top: 15px;"><strong>Aulas Agendadas:</strong> ${data.aulas_inseridas} de ${data.total_aulas}</p>`;
                    resultadoDiv.innerHTML = html;
                }
            } catch (error) {
                resultadoDiv.innerHTML = '<div class="alert alert-danger">Erro ao gerar calendário</div>';
            }
        });
    </script>
</body>
</html>