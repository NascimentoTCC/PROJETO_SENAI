-- ============================================
-- BANCO DE DADOS: SISTEMA SENAI
-- Versão: 1.0
-- Data: 2025-11-12
-- Descrição: Script completo para importação no phpMyAdmin
-- ============================================

-- Desabilitar verificação de chaves estrangeiras durante importação
SET FOREIGN_KEY_CHECKS=0;

-- ============================================
-- CRIAR BANCO DE DADOS
-- ============================================
DROP DATABASE IF EXISTS projeto_senai;

CREATE DATABASE IF NOT EXISTS projeto_senai 
CHARACTER SET utf8mb4 
COLLATE utf8mb4_unicode_ci;

USE projeto_senai;

-- ============================================
-- TABELA: usuarios
-- Descrição: Armazena todos os usuários do sistema
-- ============================================
CREATE TABLE usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    cpf VARCHAR(11) UNIQUE,
    telefone VARCHAR(11),
    senha VARCHAR(255) NOT NULL,
    papel ENUM('admin', 'professor', 'coordenador', 'aluno') NOT NULL,
    status ENUM('ativo', 'inativo', 'bloqueado') DEFAULT 'ativo',
    data_criacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    data_atualizacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    ultimo_acesso TIMESTAMP NULL,
    INDEX idx_email (email),
    INDEX idx_cpf (cpf),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABELA: professores
-- Descrição: Informações específicas dos professores
-- ============================================
CREATE TABLE professores (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    especialidade VARCHAR(255) NOT NULL,
    carga_horaria_semanal INT NOT NULL DEFAULT 40,
    qualificacoes TEXT,
    biografia TEXT,
    data_admissao DATE,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    INDEX idx_usuario (usuario_id),
    INDEX idx_especialidade (especialidade)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABELA: cursos
-- Descrição: Cursos oferecidos pelo SENAI
-- ============================================
CREATE TABLE cursos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(255) NOT NULL,
    descricao TEXT,
    turno ENUM('Manhã', 'Tarde', 'Noite', 'Integral') NOT NULL,
    carga_horaria_total INT NOT NULL,
    duracao_meses INT NOT NULL,
    vagas INT NOT NULL DEFAULT 30,
    status ENUM('ativo', 'inativo', 'planejamento') DEFAULT 'ativo',
    data_inicio DATE,
    data_fim DATE,
    coordenador_id INT,
    data_criacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    data_atualizacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (coordenador_id) REFERENCES usuarios(id) ON DELETE SET NULL,
    INDEX idx_status (status),
    INDEX idx_turno (turno),
    INDEX idx_coordenador (coordenador_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABELA: competencias
-- Descrição: Competências/módulos dos cursos
-- ============================================
CREATE TABLE competencias (
    id INT AUTO_INCREMENT PRIMARY KEY,
    curso_id INT NOT NULL,
    nome VARCHAR(255) NOT NULL,
    descricao TEXT,
    carga_horaria INT NOT NULL,
    ordem INT NOT NULL DEFAULT 1,
    objetivos TEXT,
    conteudo_programatico TEXT,
    FOREIGN KEY (curso_id) REFERENCES cursos(id) ON DELETE CASCADE,
    INDEX idx_curso (curso_id),
    INDEX idx_ordem (ordem)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABELA: turmas
-- Descrição: Turmas específicas de cada curso
-- ============================================
CREATE TABLE turmas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    curso_id INT NOT NULL,
    codigo VARCHAR(50) NOT NULL UNIQUE,
    ano INT NOT NULL,
    semestre INT NOT NULL,
    vagas_disponiveis INT NOT NULL,
    status ENUM('aberta', 'em_andamento', 'concluida', 'cancelada') DEFAULT 'aberta',
    data_inicio DATE NOT NULL,
    data_fim DATE NOT NULL,
    FOREIGN KEY (curso_id) REFERENCES cursos(id) ON DELETE CASCADE,
    INDEX idx_curso (curso_id),
    INDEX idx_status (status),
    INDEX idx_codigo (codigo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABELA: salas
-- Descrição: Salas de aula disponíveis
-- ============================================
CREATE TABLE salas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    numero VARCHAR(50) NOT NULL UNIQUE,
    capacidade INT NOT NULL DEFAULT 30,
    tipo ENUM('Laboratório', 'Sala Teórica', 'Auditório') DEFAULT 'Sala Teórica',
    equipamentos TEXT,
    status ENUM('ativa', 'inativa', 'manutenção') DEFAULT 'ativa',
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABELA: aulas
-- Descrição: Agendamento de aulas
-- ============================================
CREATE TABLE aulas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    turma_id INT NOT NULL,
    competencia_id INT NOT NULL,
    professor_id INT NOT NULL,
    sala_id INT,
    data_aula DATE NOT NULL,
    hora_inicio TIME NOT NULL,
    hora_fim TIME NOT NULL,
    status ENUM('agendada', 'realizada', 'cancelada', 'remarcada') DEFAULT 'agendada',
    observacoes TEXT,
    conteudo_ministrado TEXT,
    data_criacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (turma_id) REFERENCES turmas(id) ON DELETE CASCADE,
    FOREIGN KEY (competencia_id) REFERENCES competencias(id) ON DELETE CASCADE,
    FOREIGN KEY (professor_id) REFERENCES professores(id) ON DELETE CASCADE,
    FOREIGN KEY (sala_id) REFERENCES salas(id) ON DELETE SET NULL,
    INDEX idx_turma (turma_id),
    INDEX idx_professor (professor_id),
    INDEX idx_data (data_aula),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABELA: conflitos_horario
-- Descrição: Registro de conflitos de agendamento
-- ============================================
CREATE TABLE conflitos_horario (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tipo ENUM('professor', 'turma') NOT NULL,
    recurso_id INT NOT NULL,
    data_conflito DATE NOT NULL,
    hora_inicio TIME NOT NULL,
    hora_fim TIME NOT NULL,
    aula_id_1 INT,
    aula_id_2 INT,
    resolvido BOOLEAN DEFAULT FALSE,
    observacoes TEXT,
    data_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_tipo (tipo),
    INDEX idx_data (data_conflito),
    INDEX idx_resolvido (resolvido)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABELA: logs_sistema
-- Descrição: Auditoria de ações no sistema
-- ============================================
CREATE TABLE logs_sistema (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT,
    acao VARCHAR(255) NOT NULL,
    tabela_afetada VARCHAR(100),
    registro_id INT,
    detalhes TEXT,
    ip_address VARCHAR(45),
    user_agent TEXT,
    data_hora TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL,
    INDEX idx_usuario (usuario_id),
    INDEX idx_data (data_hora),
    INDEX idx_tabela (tabela_afetada)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Reabilitar verificação de chaves estrangeiras
SET FOREIGN_KEY_CHECKS=1;

-- ============================================
-- INSERÇÃO DE DADOS INICIAIS
-- ============================================

-- Usuários (senha padrão para todos: senha123)
INSERT INTO usuarios (nome, email, cpf, telefone, senha, papel, status) VALUES
('Administrador', 'admin@senai.br', '12345678901', '11999999999', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 'ativo'),
('João Silva', 'professor@senai.br', '98765432100', '11988888888', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'professor', 'ativo'),
('Maria Santos', 'maria@senai.br', '11122233344', '11977777777', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'professor', 'ativo'),
('Pedro Oliveira', 'pedro@senai.br', '55566677788', '11966666666', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'professor', 'ativo'),
('Ana Costa', 'ana@senai.br', '99988877766', '11955555555', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'professor', 'ativo'),
('Carlos Coordenador', 'coordenador@senai.br', '44455566677', '11944444444', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'coordenador', 'ativo');

-- Professores
INSERT INTO professores (usuario_id, especialidade, carga_horaria_semanal, data_admissao) VALUES
(2, 'Programação Web', 40, '2020-01-15'),
(3, 'Banco de Dados', 40, '2019-03-20'),
(4, 'Redes de Computadores', 30, '2021-06-10'),
(5, 'Design UI/UX', 40, '2020-09-01');

-- Salas
INSERT INTO salas (numero, capacidade, tipo, equipamentos, status) VALUES
('Lab 101', 30, 'Laboratório', 'Computadores, Projetores, Whiteboard', 'ativa'),
('Sala 102', 25, 'Sala Teórica', 'Projetor, Quadro Branco', 'ativa'),
('Auditório 201', 100, 'Auditório', 'Projetor 4K, Sistema de Som', 'ativa'),
('Lab 102', 20, 'Laboratório', 'Computadores, Câmeras, Lights', 'ativa');

-- Cursos
INSERT INTO cursos (nome, descricao, turno, carga_horaria_total, duracao_meses, vagas, status, coordenador_id, data_inicio, data_fim) VALUES
('Desenvolvimento Web Full Stack', 'Curso completo de desenvolvimento web com foco em tecnologias modernas', 'Manhã', 400, 6, 30, 'ativo', 6, '2025-01-15', '2025-07-15'),
('Backend com PHP', 'Especialização em desenvolvimento backend utilizando PHP e frameworks modernos', 'Tarde', 320, 5, 25, 'ativo', 6, '2025-02-01', '2025-07-01'),
('Frontend Avançado', 'Curso avançado de frontend com React, Vue e Angular', 'Noite', 360, 6, 28, 'ativo', 6, '2025-01-20', '2025-07-20');

-- Competências
INSERT INTO competencias (curso_id, nome, carga_horaria, ordem, descricao) VALUES
(1, 'HTML e CSS', 80, 1, 'Fundamentos de HTML5 e CSS3, layouts responsivos'),
(1, 'JavaScript Básico', 60, 2, 'Introdução ao JavaScript, DOM e eventos'),
(1, 'JavaScript Avançado', 80, 3, 'ES6+, Promises, Async/Await, APIs'),
(1, 'React Fundamentals', 100, 4, 'Componentes, Props, State, Hooks'),
(1, 'Backend Node.js', 80, 5, 'Express, APIs RESTful, autenticação'),
(2, 'PHP Backend', 100, 1, 'PHP orientado a objetos, MVC'),
(2, 'Laravel Framework', 120, 2, 'Framework Laravel, Eloquent, Blade'),
(2, 'APIs e Microserviços', 100, 3, 'Desenvolvimento de APIs RESTful com PHP'),
(3, 'JavaScript Moderno', 80, 1, 'ES6+, Módulos, Build Tools'),
(3, 'React Avançado', 120, 2, 'Context API, Redux, Next.js'),
(3, 'Vue.js', 80, 3, 'Vue 3, Composition API, Vuex'),
(3, 'Performance e Otimização', 80, 4, 'Web Performance, PWA, SEO');

-- Turmas
INSERT INTO turmas (curso_id, codigo, ano, semestre, vagas_disponiveis, status, data_inicio, data_fim) VALUES
(1, 'WFS-2025-1', 2025, 1, 30, 'aberta', '2025-01-15', '2025-07-15'),
(2, 'PHP-2025-1', 2025, 1, 25, 'aberta', '2025-02-01', '2025-07-01'),
(3, 'FEA-2025-1', 2025, 1, 28, 'aberta', '2025-01-20', '2025-07-20');

-- Aulas
INSERT INTO aulas (turma_id, competencia_id, professor_id, sala_id, data_aula, hora_inicio, hora_fim, status) VALUES
(1, 1, 1, 1, '2025-01-16', '08:00:00', '12:00:00', 'agendada'),
(2, 6, 2, 2, '2025-01-16', '13:00:00', '17:00:00', 'agendada'),
(3, 9, 4, 3, '2025-01-16', '18:30:00', '22:30:00', 'agendada'),
(1, 1, 1, 1, '2025-01-17', '08:00:00', '12:00:00', 'agendada'),
(2, 6, 2, 2, '2025-01-17', '13:00:00', '17:00:00', 'agendada');

-- ============================================
-- VIEWS ÚTEIS
-- ============================================

CREATE VIEW vw_dashboard_stats AS
SELECT 
    (SELECT COUNT(*) FROM cursos WHERE status = 'ativo') as total_cursos,
    (SELECT COUNT(*) FROM professores) as total_professores,
    (SELECT COUNT(*) FROM aulas WHERE status = 'agendada') as total_aulas_agendadas,
    (SELECT COUNT(*) FROM conflitos_horario WHERE resolvido = FALSE) as total_conflitos;

CREATE VIEW vw_agenda_completa AS
SELECT 
    a.id,
    a.data_aula,
    a.hora_inicio,
    a.hora_fim,
    c.nome as curso,
    t.codigo as turma,
    comp.nome as competencia,
    u.nome as professor,
    s.numero as sala,
    a.status
FROM aulas a
JOIN turmas t ON a.turma_id = t.id
JOIN cursos c ON t.curso_id = c.id
JOIN competencias comp ON a.competencia_id = comp.id
JOIN professores p ON a.professor_id = p.id
JOIN usuarios u ON p.usuario_id = u.id
LEFT JOIN salas s ON a.sala_id = s.id
ORDER BY a.data_aula, a.hora_inicio;

CREATE VIEW vw_carga_horaria_professores AS
SELECT 
    u.nome as professor,
    p.especialidade,
    p.carga_horaria_semanal,
    COUNT(a.id) as total_aulas,
    SUM(TIMESTAMPDIFF(HOUR, a.hora_inicio, a.hora_fim)) as horas_alocadas
FROM professores p
JOIN usuarios u ON p.usuario_id = u.id
LEFT JOIN aulas a ON p.id = a.professor_id AND a.status = 'agendada'
GROUP BY p.id, u.nome, p.especialidade, p.carga_horaria_semanal;

-- ============================================
-- PROCEDURES ÚTEIS
-- ============================================

DELIMITER //

CREATE PROCEDURE sp_verificar_conflitos(
    IN p_data_aula DATE,
    IN p_hora_inicio TIME,
    IN p_hora_fim TIME,
    IN p_professor_id INT
)
BEGIN
    SELECT 'Conflito de Professor' as tipo, a.*
    FROM aulas a
    WHERE a.professor_id = p_professor_id
    AND a.data_aula = p_data_aula
    AND a.status = 'agendada'
    AND (
        (p_hora_inicio BETWEEN a.hora_inicio AND a.hora_fim) OR
        (p_hora_fim BETWEEN a.hora_inicio AND a.hora_fim) OR
        (a.hora_inicio BETWEEN p_hora_inicio AND p_hora_fim)
    );
END //

CREATE PROCEDURE sp_calcular_frequencia(
    IN p_aluno_id INT,
    IN p_turma_id INT
)
BEGIN
    SELECT 
        COUNT(*) as total_aulas,
        a.status as status_aula
    FROM aulas a
    WHERE a.turma_id = p_turma_id
    AND a.status = 'realizada'
    GROUP BY a.status;
END //

DELIMITER ;

-- ============================================
-- ÍNDICES ADICIONAIS PARA PERFORMANCE
-- ============================================

CREATE INDEX idx_aulas_data_professor ON aulas(data_aula, professor_id, status);
CREATE INDEX idx_turmas_curso ON turmas(curso_id);

-- ============================================
-- FIM DO SCRIPT
-- ============================================

SELECT 'Banco de dados projeto_senai criado com sucesso!' as Mensagem;