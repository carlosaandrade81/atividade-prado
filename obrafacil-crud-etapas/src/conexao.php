<?php
declare(strict_types=1);

// Conexão única com o MySQL via PDO, usada pelas três páginas com require.
// As credenciais ficam em config/config.php: fora de public/ e fora do repositório.

$arquivoConfig = __DIR__ . '/../config/config.php';

if (!is_file($arquivoConfig)) {
    http_response_code(500);
    exit('Configuração ausente: copie config/config.example.php para config/config.php e ajuste os dados do banco.');
}

$config = require $arquivoConfig;

try {
    $pdo = new PDO(
        sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
            $config['host'],
            (int) ($config['porta'] ?? 3306),
            $config['banco']
        ),
        $config['usuario'],
        $config['senha'],
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    // O detalhe técnico vai para o log; a tela mostra só uma mensagem genérica.
    error_log('Falha na conexão com o banco: ' . $e->getMessage());
    http_response_code(500);
    exit('Não foi possível conectar ao banco de dados. Confira config/config.php e se o MySQL está ligado.');
}
