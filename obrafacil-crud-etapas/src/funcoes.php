<?php
declare(strict_types=1);

// Erros técnicos vão para o log, nunca para a tela do usuário.
ini_set('display_errors', '0');
error_reporting(E_ALL);

set_exception_handler(function (Throwable $e): void {
    error_log('Erro não tratado: ' . $e->getMessage());
    if (!headers_sent()) {
        http_response_code(500);
    }
    echo 'Algo deu errado. Tente novamente em instantes.';
});

const STATUS_ETAPA = [
    'nao_iniciada'           => 'Não iniciada',
    'em_andamento'           => 'Em andamento',
    'aguardando_material'    => 'Aguardando material',
    'aguardando_confirmacao' => 'Aguardando confirmação',
    'concluida'              => 'Concluída',
];

// ---------------------------------------------------------------- sessão, escape, CSRF, flash

function iniciar_sessao(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'secure'   => !empty($_SERVER['HTTPS']),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }
}

// Escapa qualquer valor antes de imprimir em HTML (impede XSS).
function e(mixed $valor): string
{
    return htmlspecialchars((string) $valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrf_token(): string
{
    iniciar_sessao();
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_campo(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_valido(): bool
{
    iniciar_sessao();
    $enviado  = $_POST['csrf'] ?? '';
    $esperado = $_SESSION['csrf'] ?? '';

    return is_string($enviado)
        && is_string($esperado)
        && $esperado !== ''
        && hash_equals($esperado, $enviado);
}

function flash(string $tipo, string $mensagem): void
{
    iniciar_sessao();
    $_SESSION['flash'][] = ['tipo' => $tipo, 'mensagem' => $mensagem];
}

function flash_obter(): array
{
    iniciar_sessao();
    $mensagens = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $mensagens;
}

// ---------------------------------------------------------------- acesso a dados

function inteiro_positivo(mixed $valor): ?int
{
    $inteiro = filter_var($valor, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    return $inteiro === false ? null : $inteiro;
}

function buscar_obra(PDO $pdo, int $id): ?array
{
    $cmd = $pdo->prepare(
        'SELECT o.id, o.nome, o.endereco, o.prazo_previsto, g.nome AS gestor, d.nome AS dono
         FROM obras o
         JOIN usuarios g ON g.id = o.gestor_id
         JOIN usuarios d ON d.id = o.dono_id
         WHERE o.id = :id'
    );
    $cmd->execute(['id' => $id]);
    $obra = $cmd->fetch();
    return $obra === false ? null : $obra;
}

function buscar_etapa(PDO $pdo, int $id): ?array
{
    $cmd = $pdo->prepare(
        'SELECT id, obra_id, nome, area, prazo, status, percentual
         FROM etapas WHERE id = :id'
    );
    $cmd->execute(['id' => $id]);
    $etapa = $cmd->fetch();
    return $etapa === false ? null : $etapa;
}

// ---------------------------------------------------------------- regras de negócio

// RN09: status e percentual precisam ser coerentes.
function percentual_coerente(string $status, int $percentual): bool
{
    return match ($status) {
        'nao_iniciada'                          => $percentual === 0,
        'concluida'                             => $percentual === 100,
        'em_andamento', 'aguardando_material'   => $percentual >= 1 && $percentual <= 99,
        'aguardando_confirmacao'                => $percentual <= 99,
        default                                 => false,
    };
}

function mensagem_coerencia(string $status): string
{
    return match ($status) {
        'nao_iniciada'                        => 'Etapa não iniciada deve ter 0%.',
        'concluida'                           => 'Etapa concluída deve ter 100%.',
        'em_andamento', 'aguardando_material' => 'Neste status o percentual deve ficar entre 1% e 99%.',
        default                               => 'Etapa aguardando confirmação deve ter no máximo 99%.',
    };
}

function texto_limpo(mixed $valor): string
{
    return is_string($valor) ? trim($valor) : '';
}

// Valida os campos no servidor. Devolve [valores digitados, erros por campo].
// $etapaAtual só é informada na edição (serve para a regra RN18).
function validar_etapa(array $entrada, ?array $etapaAtual = null): array
{
    $valores = [
        'nome'       => texto_limpo($entrada['nome'] ?? null),
        'area'       => texto_limpo($entrada['area'] ?? null),
        'prazo'      => texto_limpo($entrada['prazo'] ?? null),
        'status'     => texto_limpo($entrada['status'] ?? null),
        'percentual' => texto_limpo($entrada['percentual'] ?? null),
    ];
    $erros = [];

    if ($valores['nome'] === '' || mb_strlen($valores['nome']) > 120) {
        $erros['nome'] = 'Informe o nome da etapa com até 120 caracteres.';
    }

    if ($valores['area'] === '' || mb_strlen($valores['area']) > 60) {
        $erros['area'] = 'Informe a área profissional com até 60 caracteres.';
    }

    $data = DateTimeImmutable::createFromFormat('!Y-m-d', $valores['prazo']);
    if ($data === false || $data->format('Y-m-d') !== $valores['prazo']) {
        $erros['prazo'] = 'Informe um prazo válido.';
    }

    if (!array_key_exists($valores['status'], STATUS_ETAPA)) {
        $erros['status'] = 'Escolha um status da lista.';
    }

    $percentual = filter_var(
        $valores['percentual'],
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 0, 'max_range' => 100]]
    );

    if ($percentual === false) {
        $erros['percentual'] = 'Informe um percentual inteiro de 0 a 100.';
    } elseif (!isset($erros['status'])) {
        if (!percentual_coerente($valores['status'], $percentual)) {
            $erros['percentual'] = mensagem_coerencia($valores['status']);
        } elseif (
            // RN18: marcar "aguardando material" mantém o percentual atual.
            $etapaAtual !== null
            && $valores['status'] === 'aguardando_material'
            && $etapaAtual['status'] !== 'aguardando_material'
            && $percentual !== (int) $etapaAtual['percentual']
        ) {
            $erros['percentual'] = 'Ao marcar "aguardando material" o percentual não muda (atual: '
                . (int) $etapaAtual['percentual'] . '%).';
        }
    }

    return [$valores, $erros];
}

// ---------------------------------------------------------------- apresentação

function formatar_data(string $iso): string
{
    $data = DateTimeImmutable::createFromFormat('!Y-m-d', $iso);
    return $data === false ? $iso : $data->format('d/m/Y');
}

function classe_status(string $status): string
{
    return match ($status) {
        'concluida'              => 'text-bg-success',
        'em_andamento'           => 'text-bg-primary',
        'aguardando_material'    => 'text-bg-warning',
        'aguardando_confirmacao' => 'text-bg-info',
        default                  => 'text-bg-secondary',
    };
}

function classe_invalido(array $erros, string $campo): string
{
    return isset($erros[$campo]) ? ' is-invalid' : '';
}

function cabecalho(string $titulo): void
{
    $mensagens = flash_obter();
    $classes   = ['sucesso' => 'alert-success', 'erro' => 'alert-danger'];
    ?>
<!doctype html>
<html lang="pt-BR">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($titulo) ?> · ObraFácil</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="assets/app.css" rel="stylesheet">
</head>
<body>
<header class="barra">
  <div class="container d-flex align-items-center justify-content-between py-3">
    <a class="marca" href="etapas.php">ObraFácil</a>
    <span class="barra-nota">Protótipo sem login</span>
  </div>
</header>
<main class="container py-4">
<?php foreach ($mensagens as $mensagem): ?>
  <div class="alert <?= e($classes[$mensagem['tipo']] ?? 'alert-info') ?>" role="<?= $mensagem['tipo'] === 'erro' ? 'alert' : 'status' ?>">
    <?= e($mensagem['mensagem']) ?>
  </div>
<?php endforeach; ?>
<?php
}

function rodape(): void
{
    ?>
</main>
<footer class="container pb-4 small text-muted">
  Aula 12 · CRUD de etapas · dados fictícios
</footer>
</body>
</html>
<?php
}

// Mostra uma página de erro com o status HTTP certo e encerra a requisição.
function falhar(int $codigo, string $titulo, string $mensagem, ?string $linkUrl = null, string $linkTexto = 'Voltar'): void
{
    http_response_code($codigo);
    cabecalho($titulo);
    ?>
  <div class="painel p-4" role="alert">
    <h1 class="h4"><?= e($titulo) ?></h1>
    <p><?= e($mensagem) ?></p>
    <?php if ($linkUrl !== null): ?>
      <a class="btn btn-outline-secondary" href="<?= e($linkUrl) ?>"><?= e($linkTexto) ?></a>
    <?php endif; ?>
  </div>
<?php
    rodape();
    exit;
}
