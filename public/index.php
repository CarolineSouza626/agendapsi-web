<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';
require_once dirname(__DIR__) . '/src/layout.php';
requireAuth();

$today = date('Y-m-d');
$totalPsicologos = (int) $pdo->query('SELECT COUNT(*) FROM psicologos WHERE ativo = 1')->fetchColumn();
$totalPacientes = (int) $pdo->query('SELECT COUNT(*) FROM pacientes WHERE ativo = 1')->fetchColumn();

$stmt = $pdo->prepare('SELECT COUNT(*) FROM agendamentos WHERE data = ?');
$stmt->execute([$today]);
$totalHoje = (int) $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM agendamentos WHERE data = ? AND status = 'Confirmada'");
$stmt->execute([$today]);
$totalConfirmadas = (int) $stmt->fetchColumn();

$stmt = $pdo->prepare(
    <<<'SQL'
    SELECT a.id, a.horario, a.modalidade, a.status,
           p.nome AS paciente_nome, ps.nome AS psicologo_nome
    FROM agendamentos a
    INNER JOIN pacientes p ON p.id = a.paciente_id
    INNER JOIN psicologos ps ON ps.id = a.psicologo_id
    WHERE a.data = ?
    ORDER BY a.horario
    LIMIT 8
    SQL
);
$stmt->execute([$today]);
$agendamentosHoje = $stmt->fetchAll();

$hour = (int) date('H');
$greeting = $hour < 12 ? 'Bom dia' : ($hour < 18 ? 'Boa tarde' : 'Boa noite');

renderHeader('Visão geral', 'dashboard');
?>

<section class="welcome-band">
    <div>
        <p class="welcome-date"><?= e(formatDateBr($today)) ?></p>
        <h2><?= e($greeting) ?>, equipe.</h2>
        <p>Confira os atendimentos e mantenha a rotina da clínica organizada.</p>
    </div>
    <a class="btn btn-primary" href="agendamentos.php">+ Novo agendamento</a>
</section>

<section class="grid grid-4 stats-grid" aria-label="Resumo da clínica">
    <article class="card stat-card stat-mint">
        <span class="stat-icon">HO</span>
        <div>
            <span class="stat-label">Sessões hoje</span>
            <strong class="stat-value"><?= $totalHoje ?></strong>
        </div>
    </article>
    <article class="card stat-card stat-rose">
        <span class="stat-icon">CF</span>
        <div>
            <span class="stat-label">Confirmadas</span>
            <strong class="stat-value"><?= $totalConfirmadas ?></strong>
        </div>
    </article>
    <article class="card stat-card stat-blue">
        <span class="stat-icon">PR</span>
        <div>
            <span class="stat-label">Profissionais</span>
            <strong class="stat-value"><?= $totalPsicologos ?></strong>
        </div>
    </article>
    <article class="card stat-card stat-yellow">
        <span class="stat-icon">PA</span>
        <div>
            <span class="stat-label">Pacientes ativos</span>
            <strong class="stat-value"><?= $totalPacientes ?></strong>
        </div>
    </article>
</section>

<section class="section">
    <div class="section-heading">
        <div>
            <span class="section-kicker">Rotina de hoje</span>
            <h2>Próximos atendimentos</h2>
            <p><?= $totalHoje ?> sessão(ões) prevista(s) para hoje.</p>
        </div>
        <a class="text-link" href="agendamentos.php">Ver agenda completa</a>
    </div>

    <div class="card card-body">
        <?php if (!$agendamentosHoje): ?>
            <div class="empty-state">
                <strong>Agenda livre por enquanto</strong>
                <span>Nenhum atendimento foi cadastrado para hoje.</span>
            </div>
        <?php else: ?>
            <div class="appointment-list">
                <?php foreach ($agendamentosHoje as $agendamento): ?>
                    <div class="appointment-item">
                        <div class="appointment-time"><?= e(substr($agendamento['horario'], 0, 5)) ?></div>
                        <div class="appointment-info">
                            <strong><?= e($agendamento['paciente_nome']) ?></strong>
                            <span><?= e($agendamento['psicologo_nome']) ?> · <?= e($agendamento['modalidade']) ?></span>
                        </div>
                        <span class="badge <?= e(statusClass($agendamento['status'])) ?>">
                            <?= e($agendamento['status']) ?>
                        </span>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php renderFooter(); ?>
