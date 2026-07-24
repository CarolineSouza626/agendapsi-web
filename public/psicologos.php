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
            $stmt = $pdo->prepare('UPDATE psicologos SET ativo = CASE WHEN ativo = 1 THEN 0 ELSE 1 END WHERE id = ?');
            $stmt->execute([$id]);
            audit($pdo, 'alterar_situacao', 'psicologo', (int) $id);
            flash('success', 'Situação do psicólogo atualizada.');
        }

        redirect('psicologos.php');
    }

    $nome = trim((string) ($_POST['nome'] ?? ''));
    $crp = trim((string) ($_POST['crp'] ?? ''));
    $telefone = trim((string) ($_POST['telefone'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));

    if ($nome === '' || $crp === '') {
        flash('danger', 'Informe o nome e o CRP.');
        redirect('psicologos.php');
    }

    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        flash('danger', 'Informe um e-mail válido.');
        redirect('psicologos.php');
    }

    try {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        if ($action === 'update' && $id) {
            $stmt = $pdo->prepare('UPDATE psicologos SET nome = ?, crp = ?, telefone = ?, email = ? WHERE id = ?');
            $stmt->execute([$nome, $crp, $telefone ?: null, $email ?: null, $id]);
            audit($pdo, 'editar', 'psicologo', (int) $id);
            flash('success', 'Profissional atualizado com sucesso.');
        } else {
            $stmt = $pdo->prepare('INSERT INTO psicologos (nome, crp, telefone, email) VALUES (?, ?, ?, ?)');
            $stmt->execute([$nome, $crp, $telefone ?: null, $email ?: null]);
            audit($pdo, 'criar', 'psicologo', (int) $pdo->lastInsertId());
            flash('success', 'Psicólogo cadastrado com sucesso.');
        }
    } catch (PDOException $exception) {
        $message = str_contains($exception->getMessage(), 'UNIQUE')
            ? 'Já existe um psicólogo cadastrado com esse CRP.'
            : 'Não foi possível cadastrar o psicólogo.';

        flash('danger', $message);
    }

    redirect('psicologos.php');
}

$editId = filter_input(INPUT_GET, 'editar', FILTER_VALIDATE_INT);
$editing = null;
if ($editId) {
    $stmt = $pdo->prepare('SELECT * FROM psicologos WHERE id = ?');
    $stmt->execute([$editId]);
    $editing = $stmt->fetch() ?: null;
}
$search = trim((string) ($_GET['busca'] ?? ''));
$sql = <<<'SQL'
    SELECT
        ps.*,
        COUNT(a.id) AS total_agendamentos
    FROM psicologos ps
    LEFT JOIN agendamentos a ON a.psicologo_id = ps.id
SQL;
$params = [];
if ($search !== '') {
    $sql .= ' WHERE ps.nome LIKE :busca OR ps.crp LIKE :busca OR ps.email LIKE :busca';
    $params['busca'] = '%' . $search . '%';
}
$sql .= ' GROUP BY ps.id ORDER BY ps.ativo DESC, ps.nome';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$psicologos = $stmt->fetchAll();

renderHeader('Psicólogos', 'psicologos');
?>

<section class="grid grid-2">
    <article class="card form-card">
        <div class="section-heading">
            <div>
                <h2><?= $editing ? 'Editar profissional' : 'Novo psicólogo' ?></h2>
                <p>Cadastre apenas informações profissionais e administrativas.</p>
            </div>
        </div>

        <form method="post">
            <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
            <input type="hidden" name="action" value="<?= $editing ? 'update' : 'create' ?>">
            <?php if ($editing): ?><input type="hidden" name="id" value="<?= (int) $editing['id'] ?>"><?php endif; ?>

            <div class="form-grid">
                <div class="form-group full">
                    <label for="nome">Nome completo *</label>
                    <input id="nome" name="nome" required maxlength="120" placeholder="Ex.: Dra. Ana Souza" value="<?= e($editing['nome'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label for="crp">CRP *</label>
                    <input id="crp" name="crp" required maxlength="30" placeholder="Ex.: 18/12345" value="<?= e($editing['crp'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label for="telefone">Telefone</label>
                    <input id="telefone" name="telefone" maxlength="30" placeholder="(65) 99999-9999" value="<?= e($editing['telefone'] ?? '') ?>">
                </div>

                <div class="form-group full">
                    <label for="email">E-mail</label>
                    <input id="email" name="email" type="email" maxlength="120" placeholder="profissional@exemplo.com" value="<?= e($editing['email'] ?? '') ?>">
                </div>
            </div>

            <div class="form-actions">
                <?php if ($editing): ?><a class="btn btn-secondary" href="psicologos.php">Cancelar</a><?php endif; ?>
                <button class="btn btn-primary" type="submit"><?= $editing ? 'Salvar alterações' : 'Salvar psicólogo' ?></button>
            </div>
        </form>
    </article>

    <article class="card">
        <div class="card-body">
            <div class="section-heading">
                <div>
                    <h2>Profissionais cadastrados</h2>
                    <p><?= count($psicologos) ?> registro(s).</p>
                </div>
            </div>
            <form class="search-form" method="get">
                <input name="busca" type="search" placeholder="Buscar nome, CRP ou e-mail" value="<?= e($search) ?>">
                <button class="btn btn-secondary" type="submit">Buscar</button>
            </form>
        </div>

        <div class="table-wrapper">
            <?php if (!$psicologos): ?>
                <div class="empty-state">Nenhum psicólogo cadastrado.</div>
            <?php else: ?>
                <table>
                    <thead>
                    <tr>
                        <th>Profissional</th>
                        <th>CRP</th>
                        <th>Agenda</th>
                        <th>Situação</th>
                        <th>Ação</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($psicologos as $psicologo): ?>
                        <tr>
                            <td data-label="Profissional">
                                <strong><?= e($psicologo['nome']) ?></strong><br>
                                <small><?= e($psicologo['email'] ?: 'Sem e-mail') ?></small>
                            </td>
                            <td data-label="CRP"><?= e($psicologo['crp']) ?></td>
                            <td data-label="Agenda"><?= (int) $psicologo['total_agendamentos'] ?></td>
                            <td data-label="Situação">
                                <span class="badge <?= (int) $psicologo['ativo'] === 1 ? 'badge-success' : 'badge-neutral' ?>">
                                    <?= (int) $psicologo['ativo'] === 1 ? 'Ativo' : 'Inativo' ?>
                                </span>
                            </td>
                            <td class="actions-cell">
                                <div class="actions">
                                <a class="btn btn-secondary btn-small" href="?editar=<?= (int) $psicologo['id'] ?>">Editar</a>
                                <form method="post">
                                    <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                                    <input type="hidden" name="action" value="toggle">
                                    <input type="hidden" name="id" value="<?= (int) $psicologo['id'] ?>">
                                    <button class="btn btn-secondary btn-small" type="submit">
                                        <?= (int) $psicologo['ativo'] === 1 ? 'Desativar' : 'Ativar' ?>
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
