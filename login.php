<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Sistema SENAI</title>
    <style>
    </style>
</head>
<body>
    
    <script>
        
        async function fazerLogin(email, senha) {
            try {
                const response = await fetch('api/login.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ email, password: senha })
                });
                
                const data = await response.json();
                
                if (response.ok) {
                    mostrarAlerta(`Bem-vindo, ${data.usuario.nome}!`, 'success', 'alertLoginContainer');
                    setTimeout(() => {
                        window.location.href = 'index.php';
                    }, 1500);
                } else {
                    mostrarAlerta(data.erro || 'Erro ao fazer login', 'danger', 'alertLoginContainer');
                }
            } catch (error) {
                mostrarAlerta('Erro de conexão com servidor', 'danger', 'alertLoginContainer');
            }
        }
        
        async function fazerCadastro(dados) {
            try {
                const response = await fetch('api/cadastro.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(dados)
                });
                
                const data = await response.json();
                
                if (response.ok) {
                    mostrarAlerta('Conta criada com sucesso! Redirecionando...', 'success', 'alertRegisterContainer');
                    setTimeout(() => {
                        mostrarLogin();
                        document.getElementById('email').value = dados.email;
                    }, 1500);
                } else {
                    mostrarAlerta(data.erro || 'Erro ao cadastrar', 'danger', 'alertRegisterContainer');
                }
            } catch (error) {
                mostrarAlerta('Erro de conexão com servidor', 'danger', 'alertRegisterContainer');
            }
        }
        
        
        document.getElementById('formLogin').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const email = document.getElementById('email').value.trim();
            const senha = document.getElementById('password').value;
            
            if (!email || !senha) {
                mostrarAlerta('Preencha todos os campos', 'danger', 'alertLoginContainer');
                return;
            }

            if (!validarEmail(email)) {
                mostrarAlerta('Email inválido', 'danger', 'alertLoginContainer');
                return;
            }
            
            fazerLogin(email, senha);
        });

        document.getElementById('formRegister').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const nome = document.getElementById('nomeCompleto').value.trim();
            const email = document.getElementById('emailCadastro').value.trim();
            const cpf = document.getElementById('cpfCadastro').value.trim();
            const telefone = document.getElementById('telefoneCadastro').value.trim();
            const papel = document.getElementById('papel').value;
            const password = document.getElementById('passwordCadastro').value;
            const passwordConfirm = document.getElementById('passwordConfirm').value;
            const termos = document.getElementById('termos').checked;

            if (!nome || !email || !cpf || !telefone || !password || !passwordConfirm || !papel) {
                mostrarAlerta('Preencha todos os campos obrigatórios', 'danger', 'alertRegisterContainer');
                return;
            }

            if (!validarEmail(email)) {
                mostrarAlerta('Email inválido', 'danger', 'alertRegisterContainer');
                return;
            }

            if (!validarCPF(cpf)) {
                mostrarAlerta('CPF inválido', 'danger', 'alertRegisterContainer');
                return;
            }

            if (!validarTelefone(telefone)) {
                mostrarAlerta('Telefone inválido', 'danger', 'alertRegisterContainer');
                return;
            }

            if (password !== passwordConfirm) {
                mostrarAlerta('Senhas diferentes', 'danger', 'alertRegisterContainer');
                return;
            }

            const validacaoSenha = validarSenhaForte(password);
            if (!validacaoSenha.valida) {
                mostrarAlerta('Senha fraca', 'danger', 'alertRegisterContainer');
                return;
            }

            if (!termos) {
                mostrarAlerta('Aceite os termos de uso', 'danger', 'alertRegisterContainer');
                return;
            }
            
            fazerCadastro({ nome, email, cpf, telefone, papel, password });
        });
    </script>
</body>
</html>
