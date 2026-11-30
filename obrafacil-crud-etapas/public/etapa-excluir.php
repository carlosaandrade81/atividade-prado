<?php
declare(strict_types=1);

require __DIR__ . '/../src/conexao.php';
require __DIR__ . '/../src/funcoes.php';

$id    = inteiro_positivo($_POST['id'] ?? $_GET['id'] ?? null);
$etapa = $id === null ? null : buscar_etapa($pdo, $id);

if ($etapa === null) {
    falhar(404, 'Registro não encontrado', 'A etapa que você tentou excluir não existe ou já foi excluída.', 'etapas.php', 'Ver obras');
}

$obraId = (int) $etapa['obra_id'];

// Regra proposta (P19): só etapa que ainda não começou pode ser excluída.
$podeExcluir = $etapa['status'] === 'nao_iniciada';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valido()) {
        falhar(403, 'Pedido recusado', 'Não foi possível confirmar a origem do formulário. Abra a página de novo e tente outra vez.', 'etapas.php?obra=' . $obraId, 'Voltar às etapas');
    }

    if (!$podeExcluir) {
        flash('erro', 'Só etapas não iniciadas podem ser excluídas.');
    } else {
        // O AND status = ... repete a regra no SQL: se a etapa mudou de status
        // entre abrir a página e confirmar, nada é apagado.
        $cmd = $pdo->prepare("DELETE FROM etapas WHERE id = :id AND status = 'nao_iniciada'");
        $cmd->execute(['id' => $id]);

        if ($cmd->rowCount() === 0) {
            flash('erro', 'A etapa mudou e não foi excluída. Confira a listagem.');
        } else {
            flash('sucesso', 'Etapa excluída.');
        }
    }

    // 303 evita reenviar o formulário ao apertar F5.
    header('Location: etapas.php?obra=' . $obraId, true, 303);
    exit;
}

cabecalho('Excluir etapa · ' . $etapa['nome']);
?>
  <nav aria-label="Navegação" class="mb-2">
    <a href="etapas.php?obra=<?= e($obraId) ?>">Voltar às etapas</a>
  </nav>

  <?php if (!$podeExcluir): ?>
    <div class="painel p-4">
      <h1 class="h4">Esta etapa não pode ser excluída</h1>
      <p>
        A etapa <strong><?= e($etapa['nome']) ?></strong> está
        <strong><?= e(mb_strtolower(STATUS_ETAPA[$etapa['status']] ?? $etapa['status'])) ?></strong>.
        Só etapas não iniciadas podem ser excluídas, para não perder o histórico do andamento.
      </p>
      <a class="btn btn-outline-secondary" href="etapas.php?obra=<?= e($obraId) ?>">Voltar às etapas</a>
    </div>
  <?php else: ?>
    <form method="post" action="etapa-excluir.php" class="painel p-4">
      <?= csrf_campo() ?>
      <input type="hidden" name="id" value="<?= e($id) ?>">
      <h1 class="h4">Excluir a etapa “<?= e($etapa['nome']) ?>”?</h1>
      <p>Esta ação não pode ser desfeita.</p>
      <div class="d-flex gap-2">
        <button class="btn btn-danger" type="submit">Excluir etapa</button>
        <a class="btn btn-outline-secondary" href="etapas.php?obra=<?= e($obraId) ?>">Cancelar</a>
      </div>
    </form>
  <?php endif; ?>
<?php
rodape();
