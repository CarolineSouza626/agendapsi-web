<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';
require_once dirname(__DIR__) . '/src/layout.php';
requireAuth();

$allowedStatuses = ['Agendada', 'Confirmada', 'Realizada', 'Cancelada', 'Não compareceu'];
$allowedModalities = ['Presencial', 'Online'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validateCsrf();

    $action = $_POST['action'] ?? 'create';

    if ($action === 'status') {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        $status = trim((string) ($_POST['status'] ?? ''));

        if ($id && in_array($status, $allowedStatuses, true)) {
            $stmt = $pdo->prepare('UPDATE agendamentos SET status = ? WHERE id = ?');
            $stmt->execute([$status, $id]);
            audit($pdo, 'alterar_status', 'agendamento', (int) $id, $status);
            flash('success', 'Status do agendamento atualizado.');
        }

        redirect('agendamentos.php');
    }

    if ($action === 'delete') {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

        if ($id) {
            $stmt = $pdo->prepare('DELETE FROM agendamentos WHERE id = ?');
            $stmt->execute([$id]);
            audit($pdo, 'excluir', 'agendamento', (int) $id);
            flash('success', 'Agendamento excluído.');
        }

        redirect('agendamentos.php');
    }

    $psicologoId = filter_input(INPUT_POST, 'psicologo_id', FILTER_VALIDATE_INT);
    $pacienteId = filter_input(INPUT_POST, 'paciente_id', FILTER_VALIDATE_INT);
    $data = trim((string) ($_POST['data'] ?? ''));
    $horario = trim((string) ($_POST['horario'] ?? ''));
    $modalidade = trim((string) ($_POST['modalidade'] ?? ''));
    $observacao = trim((string) ($_POST['observacao_administrativa'] ?? ''));
    $recorrente = ($_POST['recorrente'] ?? '') === '1';
    $duracaoMeses = max(1, min(12, (int) ($_POST['duracao_meses'] ?? 1)));
    $valorMensalRaw = str_replace(',', '.', trim((string) ($_POST['valor_mensal'] ?? '')));
    $valorMensal = $valorMensalRaw !== '' ? (float) $valorMensalRaw : null;

    if (!$psicologoId || !$pacienteId || $data === '' || $horario === '') {
        flash('danger', 'Preencha profissional, paciente, data e horário.');
        redirect('agendamentos.php');
    }

    if (!in_array($modalidade, $allowedModalities, true)) {
        $modalidade = 'Presencial';
    }

    try {
        $pdo->beginTransaction();
        $dates = [$data];
        $contractId = null;

        if ($recorrente) {
            $start = new DateTimeImmutable($data);
            $end = $start->modify('+' . $duracaoMeses . ' months')->modify('-1 day');
            $dates = [];
            for ($date = $start; $date <= $end; $date = $date->modify('+7 days')) {
                $dates[] = $date->format('Y-m-d');
            }

            $stmt = $pdo->prepare(
                'INSERT INTO contratos_sessoes
                (psicologo_id, paciente_id, data_inicio, data_fim, dia_semana, horario, modalidade, valor_mensal)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $psicologoId,
                $pacienteId,
                $start->format('Y-m-d'),
                $end->format('Y-m-d'),
                (int) $start->format('N'),
                $horario,
                $modalidade,
                $valorMensal,
            ]);
            $contractId = (int) $pdo->lastInsertId();
        }

        $conflict = $pdo->prepare(
            'SELECT COUNT(*) FROM agendamentos WHERE psicologo_id = ? AND data = ? AND horario = ?'
        );
        foreach ($dates as $sessionDate) {
            $conflict->execute([$psicologoId, $sessionDate, $horario]);
            if ((int) $conflict->fetchColumn() > 0) {
                throw new RuntimeException('Conflito em ' . formatDateBr($sessionDate));
            }
        }

        $stmt = $pdo->prepare(
            'INSERT INTO agendamentos
            (psicologo_id, paciente_id, data, horario, modalidade, status, observacao_administrativa, contrato_id)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        foreach ($dates as $sessionDate) {
            $stmt->execute([
                $psicologoId,
                $pacienteId,
                $sessionDate,
                $horario,
                $modalidade,
                'Agendada',
                $observacao ?: null,
                $contractId,
            ]);
        }

        audit(
            $pdo,
            $recorrente ? 'criar_recorrencia' : 'criar',
            $recorrente ? 'contrato_sessao' : 'agendamento',
            $contractId ?: (int) $pdo->lastInsertId(),
            count($dates) . ' sessão(ões)'
        );
        $pdo->commit();
        flash('success', $recorrente
            ? count($dates) . ' sessões semanais criadas para o período contratado.'
            : 'Agendamento criado com sucesso.');
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $message = str_contains($exception->getMessage(), 'UNIQUE')
            ? 'O psicólogo já possui um agendamento nesse dia e horário.'
            : ($exception instanceof RuntimeException
                ? $exception->getMessage() . '. Nenhuma sessão foi criada.'
                : 'Não foi possível criar o agendamento.');

        flash('danger', $message);
    }

    redirect('agendamentos.php');
}

$filterDate = trim((string) ($_GET['data'] ?? date('Y-m-d')));
$filterPsicologo = filter_input(INPUT_GET, 'psicologo_id', FILTER_VALIDATE_INT) ?: null;

$psicologos = $pdo->query(
    'SELECT id, nome FROM psicologos WHERE ativo = 1 ORDER BY nome'
)->fetchAll();

$pacientes = $pdo->query(
    'SELECT id, nome FROM pacientes WHERE ativo = 1 ORDER BY nome'
)->fetchAll();

$sql = <<<'SQL'
    SELECT
        a.*,
        ps.nome AS psicologo_nome,
        p.nome AS paciente_nome
    FROM agendamentos a
    INNER JOIN psicologos ps ON ps.id = a.psicologo_id
    INNER JOIN pacientes p ON p.id = a.paciente_id
    WHERE a.data = :data
SQL;

$params = ['data' => $filterDate];

if ($filterPsicologo) {
    $sql .= ' AND a.psicologo_id = :psicologo_id';
    $params['psicologo_id'] = $filterPsicologo;
}

$sql .= ' ORDER BY a.horario, ps.nome';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$agendamentos = $stmt->fetchAll();
$previousDate = (new DateTimeImmutable($filterDate))->modify('-1 day')->format('Y-m-d');
$nextDate = (new DateTimeImmutable($filterDate))->modify('+1 day')->format('Y-m-d');
$monthStart = (new DateTimeImmutable($filterDate))->modify('first day of this month')->format('Y-m-d');
$monthEnd = (new DateTimeImmutable($filterDate))->modify('last day of this month')->format('Y-m-d');
$stmt = $pdo->prepare(
    "SELECT COUNT(*) AS sessoes,
            COUNT(DISTINCT contrato_id) AS contratos
     FROM agendamentos
     WHERE data BETWEEN ? AND ? AND status != 'Cancelada'"
);
$stmt->execute([$monthStart, $monthEnd]);
$monthlySummary = $stmt->fetch();
$stmt = $pdo->prepare(
    'SELECT COALESCE(SUM(valor_mensal), 0) FROM contratos_sessoes
     WHERE ativo = 1 AND data_inicio <= ? AND data_fim >= ?'
);
$stmt->execute([$monthEnd, $monthStart]);
$monthlyRevenue = (float) $stmt->fetchColumn();

renderHeader('Agenda', 'agenda');
?>

<section class="grid grid-2">
    <article class="card form-card">
        <div class="section-heading">
            <div>
                <h2>Novo agendamento</h2>
                <p>O sistema bloqueia horários duplicados para o mesmo psicólogo.</p>
            </div>
        </div>

        <form method="post">
            <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">

            <div class="form-grid">
                <div class="form-group">
                    <label for="psicologo_id">Psicólogo *</label>
                    <select id="psicologo_id" name="psicologo_id" required>
                        <option value="">Selecione</option>
                        <?php foreach ($psicologos as $psicologo): ?>
                            <option value="<?= (int) $psicologo['id'] ?>">
                                <?= e($psicologo['nome']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="paciente_id">Paciente *</label>
                    <select id="paciente_id" name="paciente_id" required>
                        <option value="">Selecione</option>
                        <?php foreach ($pacientes as $paciente): ?>
                            <option value="<?= (int) $paciente['id'] ?>">
                                <?= e($paciente['nome']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="data">Data *</label>
                    <input id="data" name="data" type="date" required value="<?= e(date('Y-m-d')) ?>">
                </div>

                <div class="form-group">
                    <label for="horario">Horário *</label>
                    <input id="horario" name="horario" type="time" required>
                </div>

                <div class="form-group full">
                    <label for="modalidade">Modalidade</label>
                    <select id="modalidade" name="modalidade">
                        <option>Presencial</option>
                        <option>Online</option>
                    </select>
                </div>

                <label class="check-control full">
                    <input id="recorrente" name="recorrente" type="checkbox" value="1" checked>
                    <span>
                        <strong>Horário fixo semanal</strong>
                        <small>Cria automaticamente as sessões do período contratado.</small>
                    </span>
                </label>

                <div class="recurrence-fields full" id="recurrenceFields">
                    <div class="form-group">
                        <label for="duracao_meses">Período contratado</label>
                        <select id="duracao_meses" name="duracao_meses">
                            <option value="1">1 mês</option>
                            <option value="2">2 meses</option>
                            <option value="3">3 meses</option>
                            <option value="6">6 meses</option>
                            <option value="12">12 meses</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="valor_mensal">Valor mensal (R$)</label>
                        <input id="valor_mensal" name="valor_mensal" inputmode="decimal" placeholder="Ex.: 600,00">
                    </div>
                </div>

                <div class="form-group full">
                    <label for="observacao_administrativa">Observação administrativa</label>
                    <textarea
                        id="observacao_administrativa"
                        name="observacao_administrativa"
                        maxlength="500"
                        placeholder="Ex.: Atendimento confirmado por telefone."
                    ></textarea>
                </div>
            </div>

            <div class="form-actions">
                <button class="btn btn-primary" type="submit">Salvar agendamento</button>
            </div>
        </form>
    </article>

    <article class="card form-card">
        <div class="section-heading">
            <div>
                <h2>Filtrar agenda</h2>
                <p>Consulte os atendimentos por data e profissional.</p>
            </div>
        </div>

        <form class="filters" method="get">
            <div class="form-group">
                <label for="filter_data">Data</label>
                <input id="filter_data" name="data" type="date" value="<?= e($filterDate) ?>">
            </div>

            <div class="form-group">
                <label for="filter_psicologo">Psicólogo</label>
                <select id="filter_psicologo" name="psicologo_id">
                    <option value="">Todos</option>
                    <?php foreach ($psicologos as $psicologo): ?>
                        <option
                            value="<?= (int) $psicologo['id'] ?>"
                            <?= $filterPsicologo === (int) $psicologo['id'] ? 'selected' : '' ?>
                        >
                            <?= e($psicologo['nome']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <button class="btn btn-secondary" type="submit">Aplicar filtro</button>
        </form>
    </article>
</section>

<section class="section">
    <div class="grid grid-3 monthly-summary">
        <article class="card summary-item">
            <span>Sessões no mês</span>
            <strong><?= (int) $monthlySummary['sessoes'] ?></strong>
        </article>
        <article class="card summary-item">
            <span>Contratos recorrentes</span>
            <strong><?= (int) $monthlySummary['contratos'] ?></strong>
        </article>
        <article class="card summary-item">
            <span>Receita mensal prevista</span>
            <strong>R$ <?= e(number_format($monthlyRevenue, 2, ',', '.')) ?></strong>
        </article>
    </div>
    <div class="section-heading">
        <div>
            <h2>Atendimentos de <?= e(formatDateBr($filterDate)) ?></h2>
            <p><?= count($agendamentos) ?> agendamento(s) encontrado(s).</p>
        </div>
        <div class="date-navigation">
            <a class="btn btn-secondary btn-small" href="?data=<?= e($previousDate) ?>">Anterior</a>
            <a class="btn btn-secondary btn-small" href="?data=<?= e(date('Y-m-d')) ?>">Hoje</a>
            <a class="btn btn-secondary btn-small" href="?data=<?= e($nextDate) ?>">Próximo</a>
        </div>
    </div>

    <div class="card card-body">
        <?php if (!$agendamentos): ?>
            <div class="empty-state">Nenhum agendamento encontrado para o filtro informado.</div>
        <?php else: ?>
            <div class="appointment-list">
                <?php foreach ($agendamentos as $agendamento): ?>
                    <div class="appointment-item">
                        <div class="appointment-time"><?= e(substr($agendamento['horario'], 0, 5)) ?></div>

                        <div class="appointment-info">
                            <strong><?= e($agendamento['paciente_nome']) ?></strong>
                            <span>
                                <?= e($agendamento['psicologo_nome']) ?>
                                · <?= e($agendamento['modalidade']) ?>
                            </span>
                            <?php if ($agendamento['contrato_id']): ?>
                                <span class="recurring-label">Sessão semanal · contrato #<?= (int) $agendamento['contrato_id'] ?></span>
                            <?php endif; ?>
                            <?php if ($agendamento['observacao_administrativa']): ?>
                                <span><?= e($agendamento['observacao_administrativa']) ?></span>
                            <?php endif; ?>
                        </div>

                        <span class="badge <?= e(statusClass($agendamento['status'])) ?>">
                            <?= e($agendamento['status']) ?>
                        </span>

                        <form method="post">
                            <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                            <input type="hidden" name="action" value="status">
                            <input type="hidden" name="id" value="<?= (int) $agendamento['id'] ?>">
                            <select name="status" onchange="this.form.submit()">
                                <?php foreach ($allowedStatuses as $status): ?>
                                    <option <?= $agendamento['status'] === $status ? 'selected' : '' ?>>
                                        <?= e($status) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </form>

                        <form method="post">
                            <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= (int) $agendamento['id'] ?>">
                            <button
                                class="btn btn-danger btn-small"
                                type="submit"
                                data-confirm="Deseja realmente excluir este agendamento?"
                            >
                                Excluir
                            </button>
                        </form>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php renderFooter(); ?>
