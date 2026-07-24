<?php

declare(strict_types=1);

function database(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    if (!extension_loaded('pdo_sqlite')) {
        http_response_code(500);

        exit(
            '<h1>Extensão SQLite não habilitada</h1>'
            . '<p>Habilite <code>pdo_sqlite</code> e <code>sqlite3</code> no PHP ou execute o projeto com Docker.</p>'
            . '<p>Consulte as instruções no arquivo <code>README.md</code>.</p>'
        );
    }

    $databaseDirectory = dirname(__DIR__) . '/database';

    if (!is_dir($databaseDirectory)) {
        mkdir($databaseDirectory, 0775, true);
    }

    $pdo = new PDO('sqlite:' . $databaseDirectory . '/agendapsi.sqlite');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec('PRAGMA foreign_keys = ON');

    createSchema($pdo);
    seedDatabase($pdo);

    return $pdo;
}

function createSchema(PDO $pdo): void
{
    $pdo->exec(
        <<<'SQL'
        CREATE TABLE IF NOT EXISTS psicologos (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            nome TEXT NOT NULL,
            crp TEXT NOT NULL UNIQUE,
            telefone TEXT,
            email TEXT,
            ativo INTEGER NOT NULL DEFAULT 1,
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
        );

        CREATE TABLE IF NOT EXISTS pacientes (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            nome TEXT NOT NULL,
            telefone TEXT,
            email TEXT,
            data_nascimento TEXT,
            ativo INTEGER NOT NULL DEFAULT 1,
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
        );

        CREATE TABLE IF NOT EXISTS agendamentos (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            psicologo_id INTEGER NOT NULL,
            paciente_id INTEGER NOT NULL,
            data TEXT NOT NULL,
            horario TEXT NOT NULL,
            modalidade TEXT NOT NULL DEFAULT 'Presencial',
            status TEXT NOT NULL DEFAULT 'Agendada',
            observacao_administrativa TEXT,
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (psicologo_id) REFERENCES psicologos(id) ON DELETE RESTRICT,
            FOREIGN KEY (paciente_id) REFERENCES pacientes(id) ON DELETE RESTRICT,
            UNIQUE (psicologo_id, data, horario)
        );

        CREATE TABLE IF NOT EXISTS usuarios (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            nome TEXT NOT NULL,
            email TEXT NOT NULL UNIQUE,
            senha_hash TEXT NOT NULL,
            perfil TEXT NOT NULL DEFAULT 'recepcao',
            ativo INTEGER NOT NULL DEFAULT 1,
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
        );

        CREATE TABLE IF NOT EXISTS auditoria (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            usuario_id INTEGER,
            acao TEXT NOT NULL,
            entidade TEXT NOT NULL,
            entidade_id INTEGER,
            detalhes TEXT,
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL
        );

        CREATE TABLE IF NOT EXISTS contratos_sessoes (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            psicologo_id INTEGER NOT NULL,
            paciente_id INTEGER NOT NULL,
            data_inicio TEXT NOT NULL,
            data_fim TEXT NOT NULL,
            dia_semana INTEGER NOT NULL,
            horario TEXT NOT NULL,
            modalidade TEXT NOT NULL,
            valor_mensal REAL,
            ativo INTEGER NOT NULL DEFAULT 1,
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (psicologo_id) REFERENCES psicologos(id) ON DELETE RESTRICT,
            FOREIGN KEY (paciente_id) REFERENCES pacientes(id) ON DELETE RESTRICT
        );

        CREATE INDEX IF NOT EXISTS idx_agendamentos_data
            ON agendamentos(data);

        CREATE INDEX IF NOT EXISTS idx_agendamentos_psicologo
            ON agendamentos(psicologo_id);
        SQL
    );

    $appointmentColumns = $pdo->query('PRAGMA table_info(agendamentos)')->fetchAll();
    $hasContractColumn = false;
    foreach ($appointmentColumns as $column) {
        if ($column['name'] === 'contrato_id') {
            $hasContractColumn = true;
            break;
        }
    }
    if (!$hasContractColumn) {
        $pdo->exec('ALTER TABLE agendamentos ADD COLUMN contrato_id INTEGER');
        $pdo->exec('CREATE INDEX IF NOT EXISTS idx_agendamentos_contrato ON agendamentos(contrato_id)');
    }

    $userCount = (int) $pdo->query('SELECT COUNT(*) FROM usuarios')->fetchColumn();
    if ($userCount === 0) {
        $stmt = $pdo->prepare(
            'INSERT INTO usuarios (nome, email, senha_hash, perfil) VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([
            'Administrador',
            'admin@agendapsi.local',
            password_hash('admin123', PASSWORD_DEFAULT),
            'administrador',
        ]);
    }
}

function seedDatabase(PDO $pdo): void
{
    $count = (int) $pdo->query('SELECT COUNT(*) FROM psicologos')->fetchColumn();

    if ($count > 0) {
        return;
    }

    $pdo->beginTransaction();

    try {
        $stmt = $pdo->prepare(
            'INSERT INTO psicologos (nome, crp, telefone, email) VALUES (?, ?, ?, ?)'
        );
        $stmt->execute(['Dra. Ana Souza', '18/12345', '(65) 99999-1001', 'ana@exemplo.com']);
        $stmt->execute(['Dr. Carlos Lima', '18/54321', '(65) 99999-1002', 'carlos@exemplo.com']);

        $stmt = $pdo->prepare(
            'INSERT INTO pacientes (nome, telefone, email, data_nascimento) VALUES (?, ?, ?, ?)'
        );
        $stmt->execute(['Mariana Ferreira', '(65) 98888-2001', 'mariana@exemplo.com', '1992-04-10']);
        $stmt->execute(['João Pereira', '(65) 98888-2002', 'joao@exemplo.com', '1987-09-22']);
        $stmt->execute(['Beatriz Alves', '(65) 98888-2003', 'beatriz@exemplo.com', '1998-12-03']);

        $today = date('Y-m-d');

        $stmt = $pdo->prepare(
            'INSERT INTO agendamentos
            (psicologo_id, paciente_id, data, horario, modalidade, status, observacao_administrativa)
            VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([1, 1, $today, '09:00', 'Presencial', 'Confirmada', 'Confirmado por telefone.']);
        $stmt->execute([2, 2, $today, '10:30', 'Online', 'Agendada', 'Link será enviado antes da sessão.']);
        $stmt->execute([1, 3, $today, '14:00', 'Presencial', 'Agendada', null]);

        $pdo->commit();
    } catch (Throwable $exception) {
        $pdo->rollBack();
        throw $exception;
    }
}
