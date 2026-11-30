<?php
declare(strict_types=1);

require __DIR__ . '/../src/conexao.php';
require __DIR__ . '/../src/funcoes.php';

// Sem ?obra=: lista as obras (dados iniciais) para escolher onde trabalhar.
if (!isset($_GET['obra'])) {
    $obras = $pdo->query(
        'SELECT o.id, o.nome, o.endereco, o.prazo_previsto,
                (SELECT COUNT(*) FROM etapas e WHERE e.obra_id = o.id) AS total_etapas
         FROM obras o
         ORDER BY o.nome'
    )->fetchAll();

    cabecalho('Obras');
    ?>
  <h1 class="h3 mb-3">Obras</h1>
  <?php if ($obras === []): ?>
    <div class="painel p-4">
      <p class="mb-0">Nenhuma obra cadastrada. Importe <code>database/schema.sql</code> para criar as obras iniciais.</p>
    </div>
  <?php else: ?>
    <div class="list-group painel">
      <?php foreach ($obras as $obra): ?>
        <a class="list-group-item list-group-item-action d-flex justify-content-between align-items-center"
           href="etapas.php?obra=<?= e($obra['id']) ?>">
          <span>
            <strong><?= e($obra['nome']) ?></strong><br>
            <small class="text-muted"><?= e($obra['endereco']) ?> · prazo <?= e(formatar_data($obra['prazo_previsto'])) ?></small>
          </span>
          <span class="text-muted">
            <?= e($obra['total_etapas']) ?> <?= (int) $obra['total_etapas'] === 1 ? 'etapa' : 'etapas' ?>
          </span>
        </a>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
<?php
    rodape();
    exit;
}

$obraId = inteiro_positivo($_GET['obra']);
$obra   = $obraId === null ? null : buscar_obra($pdo, $obraId);

if ($obra === null) {
    falhar(404, 'Obra não encontrada', 'A obra que você tentou abrir não existe.', 'etapas.php', 'Ver obras');
}

$cmd = $pdo->prepare(
    'SELECT id, nome, area, prazo, status, percentual
     FROM etapas
     WHERE obra_id = :obra
     ORDER BY prazo ASC, id ASC'
);
$cmd->execute(['obra' => $obraId]);
$etapas = $cmd->fetchAll();

// RN07: progresso geral = média simples dos percentuais das etapas.
$progresso = null;
if ($etapas !== []) {
    $soma = 0;
    foreach ($etapas as $etapa) {
        $soma += (int) $etapa['percentual'];
    }
    $progresso = (int) round($soma / count($etapas));
}

cabecalho('Etapas · ' . $obra['nome']);
?>
  <nav aria-label="Navegação" class="mb-2">
    <a href="etapas.php">Obras</a>
  </nav>

  <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
    <div>
      <h1 class="h3 mb-1"><?= e($obra['nome']) ?></h1>
      <p class="text-muted mb-0">
        <?= e($obra['endereco']) ?> · prazo <?= e(formatar_data($obra['prazo_previsto'])) ?><br>
        Gestor: <?= e($obra['gestor']) ?> · Dono: <?= e($obra['dono']) ?>
      </p>
    </div>
    <a class="btn btn-primary" href="etapa-form.php?obra=<?= e($obraId) ?>">Nova etapa</a>
  </div>

  <?php if ($progresso === null): ?>
    <div class="painel p-4">
      <h2 class="h5">Esta obra ainda não tem etapas</h2>
      <p>Cadastre a primeira etapa para acompanhar o andamento da obra em um só lugar.</p>
      <a class="btn btn-primary" href="etapa-form.php?obra=<?= e($obraId) ?>">Cadastrar a primeira etapa</a>
    </div>
  <?php else: ?>
    <div class="painel p-3 mb-3">
      <div class="d-flex justify-content-between mb-1">
        <span>Progresso geral</span>
        <strong><?= e($progresso) ?>%</strong>
      </div>
      <div class="progress" role="progressbar" aria-label="Progresso geral da obra"
           aria-valuenow="<?= e($progresso) ?>" aria-valuemin="0" aria-valuemax="100">
        <div class="progress-bar" style="width: <?= e($progresso) ?>%"></div>
      </div>
    </div>

    <div class="painel table-responsive">
      <table class="table align-middle mb-0">
        <caption class="visually-hidden">Etapas da obra <?= e($obra['nome']) ?></caption>
        <thead>
          <tr>
            <th scope="col">Etapa</th>
            <th scope="col">Área</th>
            <th scope="col">Prazo</th>
            <th scope="col">Status</th>
            <th scope="col">Andamento</th>
            <th scope="col" class="text-end">Ações</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($etapas as $etapa): ?>
            <tr>
              <th scope="row" class="fw-semibold"><?= e($etapa['nome']) ?></th>
              <td><?= e($etapa['area']) ?></td>
              <td><?= e(formatar_data($etapa['prazo'])) ?></td>
              <td>
                <span class="badge <?= e(classe_status($etapa['status'])) ?>">
                  <?= e(STATUS_ETAPA[$etapa['status']] ?? $etapa['status']) ?>
                </span>
              </td>
              <td class="coluna-andamento">
                <div class="d-flex align-items-center gap-2">
                  <div class="progress flex-grow-1" role="progressbar"
                       aria-label="Percentual da etapa <?= e($etapa['nome']) ?>"
                       aria-valuenow="<?= e((int) $etapa['percentual']) ?>" aria-valuemin="0" aria-valuemax="100">
                    <div class="progress-bar" style="width: <?= e((int) $etapa['percentual']) ?>%"></div>
                  </div>
                  <span><?= e((int) $etapa['percentual']) ?>%</span>
                </div>
              </td>
              <td class="text-end text-nowrap">
                <a class="btn btn-sm btn-outline-secondary" href="etapa-form.php?id=<?= e($etapa['id']) ?>">Editar</a>
                <a class="btn btn-sm btn-outline-danger" href="etapa-excluir.php?id=<?= e($etapa['id']) ?>">Excluir</a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
<?php
rodape();
