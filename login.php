<?php
session_start();
require_once 'config.php';

// Se já estiver logado, redireciona para o dashboard
if (isset($_SESSION['usuario_id'])) {
    header('Location: index.php');
    exit;
}

$erro = '';
$sucesso = '';

// Processar Login
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'login') {
    $email = sanitize($_POST['email']);
    $senha = $_POST['password'];
    
    if (empty($email) || empty($senha)) {
        $erro = 'Preencha todos os campos';
    } elseif (!validarEmail($email)) {
        $erro = 'Email inválido';
    } else {
        $stmt = $conn->prepare("SELECT id, nome, email, senha, papel, status FROM usuarios WHERE email = ? AND status = 'ativo'");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 1) {
            $usuario = $result->fetch_assoc();
            
            if (verificar_senha($senha, $usuario['senha'])) {
                // Atualizar último acesso
                $updateStmt = $conn->prepare("UPDATE usuarios SET ultimo_acesso = NOW() WHERE id = ?");
                $updateStmt->bind_param("i", $usuario['id']);
                $updateStmt->execute();
                
                // Criar sessão
                $_SESSION['usuario_id'] = $usuario['id'];
                $_SESSION['usuario_nome'] = $usuario['nome'];
                $_SESSION['usuario_email'] = $usuario['email'];
                $_SESSION['usuario_papel'] = $usuario['papel'];
                
                // Registrar log
                $logStmt = $conn->prepare("INSERT INTO logs_sistema (usuario_id, acao, ip_address, user_agent) VALUES (?, 'Login realizado', ?, ?)");
                $ip = $_SERVER['REMOTE_ADDR'];
                $userAgent = $_SERVER['HTTP_USER_AGENT'];
                $logStmt->bind_param("iss", $usuario['id'], $ip, $userAgent);
                $logStmt->execute();
                
                header('Location: index.php');
                exit;
            } else {
                $erro = 'Email ou senha incorretos';
            }
        } else {
            $erro = 'Email ou senha incorretos';
        }
    }
}

// Processar Cadastro
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'register') {
    $nome = sanitize($_POST['nome']);
    $email = sanitize($_POST['email']);
    $cpf = sanitize($_POST['cpf']);
    $telefone = sanitize($_POST['telefone']);
    $papel = sanitize($_POST['papel']);
    $senha = $_POST['password'];
    $senhaConfirm = $_POST['passwordConfirm'];
    
    // Validações
    if (empty($nome) || empty($email) || empty($cpf) || empty($telefone) || empty($papel) || empty($senha)) {
        $erro = 'Preencha todos os campos obrigatórios';
    } elseif (!validarEmail($email)) {
        $erro = 'Email inválido';
    } elseif (!validarCPF($cpf)) {
        $erro = 'CPF inválido';
    } elseif (!validarTelefone($telefone)) {
        $erro = 'Telefone inválido';
    } elseif ($senha !== $senhaConfirm) {
        $erro = 'Senhas não coincidem';
    } elseif (strlen($senha) < 8) {
        $erro = 'Senha deve ter no mínimo 8 caracteres';
    } else {
        // Verificar se email já existe
        $stmt = $conn->prepare("SELECT id FROM usuarios WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            $erro = 'Email já cadastrado';
        } else {
            // Verificar se CPF já existe
            $stmt = $conn->prepare("SELECT id FROM usuarios WHERE cpf = ?");
            $stmt->bind_param("s", $cpf);
            $stmt->execute();
            if ($stmt->get_result()->num_rows > 0) {
                $erro = 'CPF já cadastrado';
            } else {
                // Inserir usuário
                $senhaHash = hash_senha($senha);
                $stmt = $conn->prepare("INSERT INTO usuarios (nome, email, cpf, telefone, senha, papel, status) VALUES (?, ?, ?, ?, ?, ?, 'ativo')");
                $stmt->bind_param("ssssss", $nome, $email, $cpf, $telefone, $senhaHash, $papel);
                
                if ($stmt->execute()) {
                    $usuario_id = $conn->insert_id;
                    
                    // Se for professor, criar registro na tabela professores
                    if ($papel === 'professor') {
                        $especialidade = 'A definir';
                        $cargaHoraria = 40;
                        $stmtProf = $conn->prepare("INSERT INTO professores (usuario_id, especialidade, carga_horaria_semanal, data_admissao) VALUES (?, ?, ?, CURDATE())");
                        $stmtProf->bind_param("isi", $usuario_id, $especialidade, $cargaHoraria);
                        $stmtProf->execute();
                    }
                    
                    $sucesso = 'Conta criada com sucesso! Você será redirecionado para o login.';
                    echo "<script>
                        setTimeout(function() {
                            window.location.href = 'login.php?sucesso=1';
                        }, 2000);
                    </script>";
                } else {
                    $erro = 'Erro ao criar conta. Tente novamente.';
                }
            }
        }
    }
}

// Mensagem de sucesso do cadastro
if (isset($_GET['sucesso'])) {
    $sucesso = 'Conta criada com sucesso! Faça login para continuar.';
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Sistema SENAI</title>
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
            background: linear-gradient(135deg, var(--primary-blue) 0%, #002570 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .auth-container {
            display: flex;
            gap: 30px;
            max-width: 1000px;
            width: 100%;
            flex-wrap: wrap;
            justify-content: center;
        }
        
        .login-container {
            background: var(--white);
            border-radius: 20px;
            max-width: 440px;
            width: 100%;
            padding: 60px 40px;
            box-shadow: 0 25px 50px rgba(0,61,165,0.4);
            animation: fadeIn 0.6s ease-out;
            border: 3px solid var(--primary-blue);
        }

        .register-container {
            background: var(--white);
            border-radius: 20px;
            max-width: 440px;
            width: 100%;
            padding: 60px 40px;
            box-shadow: 0 25px 50px rgba(0,61,165,0.4);
            animation: fadeIn 0.6s ease-out 0.2s both;
            border: 3px solid var(--bright-yellow);
            display: none;
        }

        .register-container.active {
            display: block;
        }

        .login-container.hidden {
            display: none;
        }
        
        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .logo {
            width: 60px;
            height: 60px;
            background: var(--bright-yellow);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 900;
            font-size: 32px;
            margin: 0 auto 40px;
            color: var(--primary-blue);
            letter-spacing: -2px;
            border-radius: 50%;
        }

        .register-container .logo {
            background: var(--primary-blue);
            color: var(--bright-yellow);
        }
        
        h2 {
            color: var(--primary-blue);
            font-size: 28px;
            font-weight: 700;
            text-align: center;
            margin-bottom: 10px;
            letter-spacing: -0.5px;
        }
        
        .subtitle {
            color: #666;
            text-align: center;
            margin-bottom: 40px;
            font-size: 14px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: var(--primary-blue);
            font-weight: 600;
            font-size: 13px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .form-group input,
        .form-group select {
            width: 100%;
            padding: 16px;
            border: 2px solid var(--medium-gray);
            background: var(--white);
            font-size: 15px;
            transition: all 0.3s;
            color: var(--black);
            border-radius: 12px;
        }
        
        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: var(--primary-blue);
            background: var(--light-gray);
            box-shadow: 0 0 0 3px rgba(0, 61, 165, 0.1);
        }
        
        .form-options {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            font-size: 13px;
        }
        
        .checkbox-wrapper {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .checkbox-wrapper input[type="checkbox"] {
            width: 16px;
            height: 16px;
            cursor: pointer;
            accent-color: var(--primary-blue);
        }
        
        .checkbox-wrapper label {
            color: #666;
            cursor: pointer;
            margin: 0;
            font-weight: normal;
        }
        
        .btn-login,
        .btn-register {
            width: 100%;
            padding: 18px;
            background: var(--primary-blue);
            color: var(--white);
            border: none;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s;
            text-transform: uppercase;
            letter-spacing: 1px;
            border-radius: 40px;
            box-shadow: 0 4px 12px rgba(0, 61, 165, 0.3);
        }
        
        .btn-login:hover,
        .btn-register:hover {
            background: var(--bright-yellow);
            color: var(--black);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(255, 215, 0, 0.4);
        }

        .form-toggle {
            display: flex;
            gap: 10px;
            margin-bottom: 30px;
        }

        .toggle-btn {
            flex: 1;
            padding: 12px;
            border: 2px solid var(--primary-blue);
            background: var(--white);
            color: var(--primary-blue);
            border-radius: 30px;
            cursor: pointer;
            font-weight: 700;
            font-size: 13px;
            text-transform: uppercase;
            transition: all 0.3s;
        }

        .toggle-btn.active {
            background: var(--primary-blue);
            color: var(--white);
        }
        
        .alert {
            padding: 16px;
            margin-bottom: 25px;
            font-size: 14px;
            font-weight: 500;
            animation: slideIn 0.4s;
            border-left: 4px solid;
            border-radius: 8px;
        }
        
        @keyframes slideIn {
            from { 
                transform: translateX(-20px); 
                opacity: 0; 
            }
            to { 
                transform: translateX(0); 
                opacity: 1; 
            }
        }
        
        .alert-success {
            background: #e8f4fd;
            color: var(--primary-blue);
            border-left-color: var(--primary-blue);
        }
        
        .alert-danger {
            background: #fffaed;
            color: var(--black);
            border-left-color: var(--bright-yellow);
        }
        
        @media (max-width: 768px) {
            .auth-container {
                flex-direction: column;
                gap: 20px;
            }

            .login-container,
            .register-container {
                max-width: 100%;
            }
        }
    </style>
</head>
<body>
    <div class="auth-container">
        <!-- Login Form -->
        <div class="login-container" id="loginForm">
            <div class="logo">S</div>
            
            <h2>Sistema SENAI</h2>
            <p class="subtitle">Entre com suas credenciais</p>

            <div class="form-toggle">
                <button type="button" class="toggle-btn active" onclick="mostrarLogin()">Login</button>
                <button type="button" class="toggle-btn" onclick="mostrarRegistro()">Cadastro</button>
            </div>
            
            <?php if ($erro && !isset($_POST['action']) || (isset($_POST['action']) && $_POST['action'] === 'login')): ?>
                <div class="alert alert-danger"><?php echo $erro; ?></div>
            <?php endif; ?>
            
            <?php if ($sucesso && isset($_GET['sucesso'])): ?>
                <div class="alert alert-success"><?php echo $sucesso; ?></div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <input type="hidden" name="action" value="login">
                
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" placeholder="seu.email@senai.br" required>
                </div>
                
                <div class="form-group">
                    <label for="password">Senha</label>
                    <input type="password" id="password" name="password" placeholder="••••••••" required>
                </div>
                
                <div class="form-options">
                    <div class="checkbox-wrapper">
                        <input type="checkbox" id="remember" name="remember">
                        <label for="remember">Lembrar-me</label>
                    </div>
                </div>
                
                <button type="submit" class="btn-login">Entrar</button>
            </form>
        </div>

        <!-- Register Form -->
        <div class="register-container" id="registerForm">
            <div class="logo">S</div>
            
            <h2>Criar Conta</h2>
            <p class="subtitle">Preencha seus dados abaixo</p>

            <div class="form-toggle">
                <button type="button" class="toggle-btn" onclick="mostrarLogin()">Login</button>
                <button type="button" class="toggle-btn active" onclick="mostrarRegistro()">Cadastro</button>
            </div>
            
            <?php if ($erro && isset($_POST['action']) && $_POST['action'] === 'register'): ?>
                <div class="alert alert-danger"><?php echo $erro; ?></div>
            <?php endif; ?>
            
            <?php if ($sucesso && !isset($_GET['sucesso'])): ?>
                <div class="alert alert-success"><?php echo $sucesso; ?></div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <input type="hidden" name="action" value="register">
                
                <div class="form-group">
                    <label for="nomeCompleto">Nome Completo</label>
                    <input type="text" id="nomeCompleto" name="nome" placeholder="Seu nome completo" required>
                </div>

                <div class="form-group">
                    <label for="emailCadastro">Email</label>
                    <input type="email" id="emailCadastro" name="email" placeholder="seu.email@senai.br" required>
                </div>

                <div class="form-group">
                    <label for="cpfCadastro">CPF</label>
                    <input type="text" id="cpfCadastro" name="cpf" placeholder="000.000.000-00" maxlength="11" required>
                </div>

                <div class="form-group">
                    <label for="telefoneCadastro">Telefone</label>
                    <input type="tel" id="telefoneCadastro" name="telefone" placeholder="(11) 99999-9999" maxlength="11" required>
                </div>

                <div class="form-group">
                    <label for="papel">Tipo de Conta</label>
                    <select id="papel" name="papel" required>
                        <option value="">-- Selecione --</option>
                        <option value="professor">Professor</option>
                        <option value="coordenador">Coordenador</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="passwordCadastro">Senha</label>
                    <input type="password" id="passwordCadastro" name="password" placeholder="••••••••" required>
                </div>

                <div class="form-group">
                    <label for="passwordConfirm">Confirmar Senha</label>
                    <input type="password" id="passwordConfirm" name="passwordConfirm" placeholder="••••••••" required>
                </div>

                <div class="checkbox-wrapper" style="margin-bottom: 30px;">
                    <input type="checkbox" id="termos" name="termos" required>
                    <label for="termos" style="margin: 0; font-weight: normal;">Concordo com os termos de uso</label>
                </div>
                
                <button type="submit" class="btn-register">Criar Conta</button>
            </form>
        </div>
    </div>
    
    <script>
        function mostrarLogin() {
            document.getElementById('loginForm').classList.remove('hidden');
            document.getElementById('registerForm').classList.remove('active');
        }

        function mostrarRegistro() {
            document.getElementById('loginForm').classList.add('hidden');
            document.getElementById('registerForm').classList.add('active');
        }
        
        <?php if ($erro && isset($_POST['action']) && $_POST['action'] === 'register'): ?>
            mostrarRegistro();
        <?php endif; ?>
    </script>
</body>
</html>