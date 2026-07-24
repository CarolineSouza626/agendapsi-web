<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';
require_once dirname(__DIR__) . '/src/layout.php';
requireAuth();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validateCsrf();

    $action = $_POST['action'] ?? 'create';

    if ($action === 'toggle') {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

        if ($id) {
            $stmt = $pdo->prepare('UPDATE pacientes SET ativo = CASE WHEN ativo = 1 THEN 0 ELSE 1 END WHERE id = ?');
            $stmt->execute([$id]);
            audit($pdo, 'alterar_situacao', 'paciente', (int) $id);
            flash('success', 'Situação do paciente atualizada.');
        }

        redirect('pacientes.php');
    }

    $nome = trim((string) ($_POST['nome'] ?? ''));
    $telefone = trim((string) ($_POST['telefone'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $dataNascimento = trim((string) ($_POST['data_nascimento'] ?? ''));

    if ($nome === '') {
        flash('danger', 'Informe o nome do paciente.');
        redirect('pacientes.php');
    }

    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        flash('danger', 'Informe um e-mail válido.');
        redirect('pacientes.php');
    }

    $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
    if ($action === 'update' && $id) {
        $stmt = $pdo->prepare(
            'UPDATE pacientes SET nome = ?, telefone = ?, email = ?, data_nascimento = ? WHERE id = ?'
        );
        $stmt->execute([$nome, $telefone ?: null, $email ?: null, $dataNascimento ?: null, $id]);
        audit($pdo, 'editar', 'paciente', (int) $id);
        flash('success', 'Paciente atualizado com sucesso.');
    } else {
        $stmt = $pdo->prepare(
            'INSERT INTO pacientes (nome, telefone, email, data_nascimento) VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([$nome, $telefone ?: null, $email ?: null, $dataNascimento ?: null]);
        audit($pdo, 'criar', 'paciente', (int) $pdo->lastInsertId());
        flash('success', 'Paciente cadastrado com sucesso.');
    }
    redirect('pacientes.php');
}

$editId = filter_input(INPUT_GET, 'editar', FILTER_VALIDATE_INT);
$editing = null;
if ($editId) {
    $stmt = $pdo->prepare('SELECT * FROM pacientes WHERE id = ?');
    $stmt->execute([$editId]);
    $editing = $stmt->fetch() ?: null;
}

$search = trim((string) ($_GET['busca'] ?? ''));
$sql = <<<'SQL'
    SELECT
        p.*,
        COUNT(a.id) AS total_agendamentos
    FROM pacientes p
    LEFT JOIN agendamentos a ON a.paciente_id = p.id
SQL;
$params = [];
if ($search !== '') {
    $sql .= ' WHERE p.nome LIKE :busca OR p.telefone LIKE :busca OR p.email LIKE :busca';
    $params['busca'] = '%' . $search . '%';
}
$sql .= ' GROUP BY p.id ORDER BY p.ativo DESC, p.nome';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$pacientes = $stmt->fetchAll();

renderHeader('Pacientes', 'pacientes');
?>

<section class="grid grid-2">
    <article class="card form-card">
        <div class="section-heading">
            <div>
                <h2><?= $editing ? 'Editar paciente' : 'Novo paciente' ?></h2>
                <p>Cadastro administrativo, sem informações clínicas.</p>
            </div>
        </div>

        <form method="post">
            <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
            <input type="hidden" name="action" value="<?= $editing ? 'update' : 'create' ?>">
            <?php if ($editing): ?><input type="hidden" name="id" value="<?= (int) $editing['id'] ?>"><?php endif; ?>

            <div class="form-grid">
                <div class="form-group full">
                    <label for="nome">Nome completo *</label>
                    <input id="nome" name="nome" required maxlength="120" placeholder="Ex.: Mariana Ferreira" value="<?= e($editing['nome'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label for="telefone">Telefone</label>
                    <input id="telefone" name="telefone" maxlength="30" placeholder="(65) 99999-9999" value="<?= e($editing['telefone'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label for="data_nascimento">Data de nascimento</label>
                    <input id="data_nascimento" name="data_nascimento" type="date" value="<?= e($editing['data_nascimento'] ?? '') ?>">
                </div>

                <div class="form-group full">
                    <label for="email">E-mail</label>
                    <input id="email" name="email" type="email" maxlength="120" placeholder="paciente@exemplo.com" value="<?= e($editing['email'] ?? '') ?>">
                </div>
            </div>

            <div class="form-actions">
                <?php if ($editing): ?><a class="btn btn-secondary" href="pacientes.php">Cancelar</a><?php endif; ?>
                <button class="btn btn-primary" type="submit"><?= $editing ? 'Salvar alterações' : 'Salvar paciente' ?></button>
            </div>
        </form>
    </article>

    <article class="card">
        <div class="card-body">
            <div class="section-heading">
                <div>
                    <h2>Pacientes cadastrados</h2>
                    <p><?= count($pacientes) ?> registro(s).</p>
                </div>
            </div>
            <form class="search-form" method="get">
                <input name="busca" type="search" placeholder="Buscar nome, telefone ou e-mail" value="<?= e($search) ?>">
                <button class="btn btn-secondary" type="submit">Buscar</button>
            </form>
        </div>

        <div class="table-wrapper">
            <?php if (!$pacientes): ?>
                <div class="empty-state">Nenhum paciente cadastrado.</div>
            <?php else: ?>
                <table>
                    <thead>
                    <tr>
                        <th>Paciente</th>
                        <th>Contato</th>
                        <th>Nascimento</th>
                        <th>Agenda</th>
                        <th>Ação</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($pacientes as $paciente): ?>
                        <tr>
                            <td data-label="Paciente">
                                <strong><?= e($paciente['nome']) ?></strong><br>
                                <span class="badge <?= (int) $paciente['ativo'] === 1 ? 'badge-success' : 'badge-neutral' ?>">
                                    <?= (int) $paciente['ativo'] === 1 ? 'Ativo' : 'Inativo' ?>
                                </span>
                            </td>
                            <td data-label="Contato">
                                <?= e($paciente['telefone'] ?: '—') ?><br>
                                <small><?= e($paciente['email'] ?: 'Sem e-mail') ?></small>
                            </td>
                            <td data-label="Nascimento"><?= e(formatDateBr($paciente['data_nascimento'])) ?></td>
                            <td data-label="Agenda"><?= (int) $paciente['total_agendamentos'] ?></td>
                            <td class="actions-cell">
                                <div class="actions">
                                <a class="btn btn-secondary btn-small" href="?editar=<?= (int) $paciente['id'] ?>">Editar</a>
                                <form method="post">
                                    <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                                    <input type="hidden" name="action" value="toggle">
                                    <input type="hidden" name="id" value="<?= (int) $paciente['id'] ?>">
                                    <button class="btn btn-secondary btn-small" type="submit">
                                        <?= (int) $paciente['ativo'] === 1 ? 'Desativar' : 'Ativar' ?>
                                    </button>
                                </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </article>
</section>

<?php renderFooter(); ?>
