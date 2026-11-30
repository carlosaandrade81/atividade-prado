# ObraFácil · CRUD de etapas (aula 12)

Primeira versão funcional do ObraFácil: o gestor cadastra, lista, edita e exclui as **etapas** de uma obra. A obra, o gestor e o dono vêm de dados iniciais no `schema.sql`.

Stack: PHP 8, PDO, MySQL e Bootstrap 5 (por CDN). Dados fictícios.

## Requisitos

- PHP 8.0 ou mais novo, com as extensões `pdo_mysql` e `mbstring`.
- MySQL 8.0.16+ ou MariaDB 10.2+. Em versões anteriores o `CHECK` da regra RN09 é ignorado e só o PHP protege essa regra.
- Acesso à internet no navegador, para carregar o Bootstrap.

## Passo a passo (computador local)

1. **Criar o banco e as tabelas.** No terminal, na pasta do projeto:

   ```
   mysql -u root -p < database/schema.sql
   ```

   Ou, no MySQL Workbench, abra `database/schema.sql` e execute o script inteiro. Isso cria o banco `obrafacil` e carrega 2 obras (uma com 4 etapas, outra vazia).

2. **Configurar a conexão.** Copie `config/config.example.php` para `config/config.php` e ajuste usuário e senha do seu MySQL. Esse arquivo não vai para o repositório.

3. **Abrir no navegador.** Com o servidor embutido do PHP:

   ```
   php -S localhost:8000 -t public
   ```

   Depois acesse <http://localhost:8000/etapas.php?obra=1>.

   Com XAMPP: coloque a pasta do projeto em `htdocs` e acesse `http://localhost/obrafacil-crud-etapas/public/etapas.php?obra=1`.

## Hospedagem compartilhada

- Importe `database/schema.sql` pelo painel da hospedagem, **sem** as linhas `CREATE DATABASE` e `USE` (o banco já existe).
- A raiz pública do site deve ser a pasta `public/`. As pastas `src/` e `config/` ficam fora dela.
- Crie `config/config.php` no servidor com os dados do banco da hospedagem.

## O que testar

O roteiro completo, com passos e resultado esperado, está em `docs/entrega.md`, seção 4.

## Limitações desta versão

- **Sem login.** Qualquer pessoa que abra o endereço age como gestor. O login vem na tarefa T04 do plano.
- **Sem camadas.** As três páginas usam funções de `src/funcoes.php`. A separação em Controller, Service e Repository do plano fica para a refatoração.
- Erros técnicos vão para o log do PHP, não para a tela. Se algo falhar sem explicação, olhe o log de erros do servidor.
