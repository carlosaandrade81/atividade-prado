<?php
declare(strict_types=1);

require __DIR__ . '/../src/conexao.php';
require __DIR__ . '/../src/funcoes.php';

// Modo edição: chega com id da etapa (GET ao abrir, POST ao salvar).
// Modo cadastro: chega com o id da obra.
$etapa = null;
$id    = null;

if (isset($_GET['id']) || isset($_POST['id'])) {
    $id    = inteiro_positivo($_POST['id'] ?? $_GET['id'] ?? null);
    $etapa = $id === null ? null : buscar_etapa($pdo, $id);

    if ($etapa === null) {
        falhar(404, 'Registro não encontrado', 'A etapa que você tentou abrir não existe ou já foi excluída.', 'etapas.php', 'Ver obras');
    }
    $obraId = (int) $etapa['obra_id'];
} else {
    $obraId = inteiro_positivo($_GET['obra'] ?? $_POST['obra'] ?? null);
}

$obra = $obraId === null ? null : buscar_obra($pdo, $obraId);
if ($obra === null) {
    falhar(404, 'Obra não encontrada', 'A obra da etapa não existe.', 'etapas.php', 'Ver obras');
}

$editando = $etapa !== null;

$valores = $editando
    ? [
        'nome'       => (string) $etapa['nome'],
        'area'       => (string) $etapa['area'],
        'prazo'      => (string) $etapa['prazo'],
        'status'     => (string) $etapa['status'],
        'percentual' => (string) $etapa['percentual'],
    ]
    : ['nome' => '', 'area' => '', 'prazo' => '', 'status' => 'nao_iniciada', 'percentual' => '0'];

$erros = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valido()) {
        falhar(403, 'Pedido recusado', 'Não foi possível confirmar a origem do formulário. Abra a página de novo e tente outra vez.', 'etapas.php?obra=' . $obraId, 'Voltar às etapas');
    }

    [$valores, $erros] = validar_etapa($_POST, $etapa);

    if ($erros === []) {
        try {
            if ($editando) {
                $cmd = $pdo->prepare(
                    'UPDATE etapas
                     SET nome = :nome, area = :area, prazo = :prazo, status = :status, percentual = :percentual
                     WHERE id = :id'
                );
                $cmd->execute([
                    'nome'       => $valores['nome'],
                    'area'       => $valores['area'],
                    'prazo'      => $valores['prazo'],
                    'status'     => $valores['status'],
                    'percentual' => (int) $valores['percentual'],
                    'id'         => $id,
                ]);
                flash('sucesso', 'Etapa atualizada.');
            } else {
                $cmd = $pdo->prepare(
                    'INSERT INTO etapas (obra_id, nome, area, prazo, status, percentual)
                     VALUES (:obra, :nome, :area, :prazo, :status, :percentual)'
                );
                $cmd->execute([
                    'obra'       => $obraId,
                    'nome'       => $valores['nome'],
                    'area'       => $valores['area'],
                    'prazo'      => $valores['prazo'],
                    'status'     => $valores['status'],
                    'percentual' => (int) $valores['percentual'],
                ]);
                flash('sucesso', 'Etapa cadastrada.');
            }

            // 303 evita reenviar o formulário ao apertar F5.
            header('Location: etapas.php?obra=' . $obraId, true, 303);
            exit;
        } catch (PDOException $e) {
            // 1062 = violação do UNIQUE (obra_id, nome).
            if (($e->errorInfo[1] ?? null) !== 1062) {
                throw $e;
            }
            $erros['nome'] = 'Já existe uma etapa com esse nome nesta obra.';
        }
    }
}

$titulo = $editando ? 'Editar etapa' : 'Nova etapa';
cabecalho($titulo . ' · ' . $obra['nome']);
?>
  <nav aria-label="Navegação" class="mb-2">
    <a href="etapas.php">Obras</a> /
    <a href="etapas.php?obra=<?= e($obraId) ?>"><?= e($obra['nome']) ?></a>
  </nav>

  <h1 class="h3 mb-3"><?= e($titulo) ?></h1>

  <?php if ($erros !== []): ?>
    <div class="alert alert-danger" role="alert">
      Corrija os campos destacados e envie de novo. Nada foi salvo.
    </div>
  <?php endif; ?>

  <?php /* novalidate: a validação que vale é a do servidor; o navegador não bloqueia o envio. */ ?>
  <form method="post" action="etapa-form.php" novalidate class="painel p-4">
    <?= csrf_campo() ?>
    <?php if ($editando): ?>
      <input type="hidden" name="id" value="<?= e($id) ?>">
    <?php else: ?>
      <input type="hidden" name="obra" value="<?= e($obraId) ?>">
    <?php endif; ?>

    <div class="row g-3">
      <div class="col-12">
        <label class="form-label" for="nome">Nome da etapa</label>
        <input class="form-control<?= classe_invalido($erros, 'nome') ?>" type="text" id="nome" name="nome"
               maxlength="120" value="<?= e($valores['nome']) ?>"
               <?= isset($erros['nome']) ? 'aria-describedby="erro-nome"' : '' ?>>
        <?php if (isset($erros['nome'])): ?>
          <div class="invalid-feedback" id="erro-nome"><?= e($erros['nome']) ?></div>
        <?php endif; ?>
      </div>

      <div class="col-md-6">
        <label class="form-label" for="area">Área profissional</label>
        <input class="form-control<?= classe_invalido($erros, 'area') ?>" type="text" id="area" name="area"
               maxlength="60" value="<?= e($valores['area']) ?>"
               <?= isset($erros['area']) ? 'aria-describedby="erro-area"' : '' ?>>
        <?php if (isset($erros['area'])): ?>
          <div class="invalid-feedback" id="erro-area"><?= e($erros['area']) ?></div>
        <?php endif; ?>
      </div>

      <div class="col-md-6">
        <label class="form-label" for="prazo">Prazo</label>
        <input class="form-control<?= classe_invalido($erros, 'prazo') ?>" type="date" id="prazo" name="prazo"
               value="<?= e($valores['prazo']) ?>"
               <?= isset($erros['prazo']) ? 'aria-describedby="erro-prazo"' : '' ?>>
        <?php if (isset($erros['prazo'])): ?>
          <div class="invalid-feedback" id="erro-prazo"><?= e($erros['prazo']) ?></div>
        <?php endif; ?>
      </div>

      <div class="col-md-6">
        <label class="form-label" for="status">Status</label>
        <select class="form-select<?= classe_invalido($erros, 'status') ?>" id="status" name="status"
                <?= isset($erros['status']) ? 'aria-describedby="erro-status"' : '' ?>>
          <?php foreach (STATUS_ETAPA as $chave => $rotulo): ?>
            <option value="<?= e($chave) ?>"<?= $valores['status'] === $chave ? ' selected' : '' ?>><?= e($rotulo) ?></option>
          <?php endforeach; ?>
        </select>
        <?php if (isset($erros['status'])): ?>
          <div class="invalid-feedback" id="erro-status"><?= e($erros['status']) ?></div>
        <?php endif; ?>
      </div>

      <div class="col-md-6">
        <label class="form-label" for="percentual">Percentual concluído</label>
        <input class="form-control<?= classe_invalido($erros, 'percentual') ?>" type="number" id="percentual"
               name="percentual" min="0" max="100" step="1" inputmode="numeric"
               value="<?= e($valores['percentual']) ?>"
               aria-describedby="ajuda-percentual<?= isset($erros['percentual']) ? ' erro-percentual' : '' ?>">
        <?php if (isset($erros['percentual'])): ?>
          <div class="invalid-feedback" id="erro-percentual"><?= e($erros['percentual']) ?></div>
        <?php endif; ?>
        <div class="form-text" id="ajuda-percentual">
          Não iniciada: 0%. Em andamento ou aguardando material: 1% a 99%. Concluída: 100%.
        </div>
      </div>
    </div>

    <div class="d-flex gap-2 mt-4">
      <button class="btn btn-primary" type="submit">Salvar etapa</button>
      <a class="btn btn-outline-secondary" href="etapas.php?obra=<?= e($obraId) ?>">Cancelar</a>
    </div>
  </form>
<?php
rodape();
