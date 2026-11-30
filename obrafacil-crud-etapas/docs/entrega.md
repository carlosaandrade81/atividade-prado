# Entrega · aula 12 · CRUD de etapas do ObraFácil

**Projeto:** ObraFácil (PRD v1, plano v0.2) · **Entidade do CRUD:** Etapa de uma obra · 

---

## Parte A · Planejamento

### As cinco perguntas

1. **Quem usa?** O gestor da obra (PRD, Seção 4: cria e edita obra e etapas, e atualiza todas as suas).
2. **O que cria?** Etapas de uma obra, que ele cadastra, consulta, edita e, em um caso, exclui.
3. **Campos essenciais?** Nome, área profissional, prazo, status e percentual (PRD, Seção 10). A obra a que a etapa pertence é obrigatória.
4. **Dados inválidos?** Mensagem junto ao campo, formulário preservado e nada gravado.
5. **Como provar?** Pelo roteiro da seção 4, no navegador e no MySQL.

### História de usuário

Parte da **H7 (RF03)**: *Como gestor, quero cadastrar uma obra com etapas, para ver o progresso em um único lugar.* O critério usado é o de que, com etapas cadastradas, o gestor vê status, percentual e o progresso geral. A parte da H7 sobre cadastrar a obra e vincular o dono é a tarefa T05 e fica fora desta aula: a obra vem de dados iniciais.

### Critérios de aceitação

| Ação | Critério |
|---|---|
| Cadastrar | Com nome, área, prazo, status e percentual coerentes, a etapa é gravada e aparece na listagem da obra. |
| Validar | Campo em branco, prazo inválido ou percentual fora de 0 a 100 ou incoerente com o status gera mensagem, preserva o que foi digitado e não grava. |
| Duplicidade | Nome já usado na mesma obra gera mensagem e a quantidade de registros permanece igual (P18). |
| Editar | Ao salvar novo status e percentual coerentes, a listagem mostra os valores atualizados. Salvar sem alterar nada também funciona. |
| Excluir | Etapa não iniciada, após confirmação, é removida e continua ausente ao recarregar. Etapa já iniciada não pode ser excluída e a tela explica o motivo (P19). |
| ID inválido | Abrir a edição ou a exclusão de etapa inexistente mostra “Registro não encontrado” com status HTTP 404. |
| Progresso | A listagem mostra a média simples dos percentuais (RN07). Obra sem etapas mostra um estado vazio com convite para cadastrar. |
| Segurança | Formulário sem token CSRF válido é recusado. Texto com `<script>` aparece como texto, sem executar. |

---

## Parte B · Itens da entrega

### 01 · Link do projeto

`[colar aqui o link do repositório]`

Para publicar, na pasta do projeto:

```
git init
git add .
git commit -m "CRUD de etapas do ObraFácil"
git branch -M main
git remote add origin <url-do-seu-repositorio>
git push -u origin main
```

Confira antes do `git add` que `config/config.php` não existe ou está no `.gitignore`.

### 02 · schema.sql

`database/schema.sql`: cria o banco `obrafacil`, as tabelas `usuarios`, `obras` e `etapas`, e carrega dados fictícios (1 gestor, 1 dono, 2 obras e 4 etapas). Os dados da obra 1 seguem o exemplo da tela da obra no PRD. A obra 2 fica sem etapas de propósito, para o estado vazio.

### 03 · Instruções de execução

Estão no `README.md`, na raiz do projeto.

### 04 · Resultado dos testes

Rode cada cenário a partir de um banco recém-importado (`schema.sql`). Marque **OK** ou **Falhou** e, se falhou, anote o que viu e os passos para reproduzir.

| # | Cenário | Passos | Esperado | Autor | Colega |
|---|---|---|---|---|---|
| 1 | Cadastrar etapa válida | Obra 1 → Nova etapa → nome “Pintura externa”, área “Pintura”, prazo 10/03/2027, status Não iniciada, 0% → Salvar | Volta à listagem com “Etapa cadastrada” e a nova linha. `SELECT COUNT(*) FROM etapas WHERE obra_id = 1;` passa de 4 para 5 | | |
| 2 | Nome em branco | Nova etapa com nome vazio e os demais campos preenchidos | Mensagem no campo nome; os outros campos continuam preenchidos; contagem inalterada | | |
| 3 | Percentual incoerente | Nova etapa com status Concluída e 50% | Mensagem “Etapa concluída deve ter 100%”; nada gravado | | |
| 4 | Percentual fora da faixa | Nova etapa com 150% | Mensagem pedindo percentual de 0 a 100; nada gravado | | |
| 5 | Prazo em branco | Nova etapa sem prazo | Mensagem “Informe um prazo válido”; campos preservados | | |
| 6 | Nome repetido na mesma obra | Obra 1 → Nova etapa com nome “Elétrica” | Mensagem “Já existe uma etapa com esse nome nesta obra”; contagem inalterada | | |
| 7 | Mesmo nome em outra obra | Obra 2 → Nova etapa com nome “Elétrica” | Gravada normalmente | | |
| 8 | Editar | Elétrica: mudar o percentual de 80 para 85 → Salvar | Listagem mostra 85% | | |
| 9 | Salvar sem alterar | Abrir a edição de qualquer etapa e salvar sem mexer | “Etapa atualizada”, sem erro | | |
| 10 | Duplicidade na edição | Renomear “Hidráulica” para “Demolição” | Mensagem de nome repetido; registro original intacto | | |
| 11 | Regra de “aguardando material” (RN18) | Elétrica (em andamento, 80%) → status Aguardando material com 60% | Recusado, com mensagem dizendo que o percentual atual é 80%. Com 80%, é aceito | | |
| 12 | Excluir etapa não iniciada | Hidráulica → Excluir → Excluir etapa | Some da listagem. Recarregar a página (F5) não a traz de volta. `SELECT * FROM etapas WHERE nome = 'Hidráulica';` não retorna nada | | |
| 13 | Excluir etapa já iniciada | Elétrica → Excluir | A tela explica que só etapas não iniciadas podem ser excluídas e não mostra o botão de excluir | | |
| 14 | Etapa inexistente | Abrir `etapa-form.php?id=9999` e `etapa-excluir.php?id=9999` | Mensagem “Registro não encontrado”; no DevTools (aba Rede) o status é 404 | | |
| 15 | Obra inexistente | Abrir `etapas.php?obra=999` | Mensagem “Obra não encontrada”, status 404 | | |
| 16 | Obra sem etapas | Abrir a obra 2 | Estado vazio com o botão “Cadastrar a primeira etapa” | | |
| 17 | Progresso geral | Abrir a obra 1 com os dados iniciais | Progresso geral de 53% (média de 100, 80, 0 e 30 é 52,5, arredondada). Atenção: o exemplo do PRD mostra 62% para esse caso, o que não bate com a RN07 (ver P16) | | |
| 18 | Texto com HTML | Criar etapa com nome `<script>alert(1)</script>` | O texto aparece literalmente na listagem e nenhum alerta é exibido | | |
| 19 | CSRF | No DevTools, apague o campo oculto `csrf` do formulário e envie | Página “Pedido recusado” (403); nada gravado | | |
| 20 | Banco sozinho: RN09 | No MySQL: `INSERT INTO etapas (obra_id, nome, area, prazo, status, percentual) VALUES (1, 'X', 'Y', '2027-01-01', 'concluida', 50);` | O MySQL recusa por violar `ck_etapas_rn09` | | |
| 21 | Banco sozinho: duplicidade | No MySQL, repita o INSERT do cenário 6 com nome “Elétrica” na obra 1 | Erro 1062 (chave duplicada) | | |

**Resumo do teste cruzado** (preencher): o que passou, o que falhou, o que o colega estranhou na tela.

### 05 · Duas decisões técnicas

**Decisão 1 · Status como `ENUM` e a regra RN09 também no banco (`CHECK`).**
- *Regra do PRD:* RN09, status e percentual devem ser coerentes (não iniciada = 0%, concluída = 100%, em andamento e aguardando material = 1% a 99%, aguardando confirmação no máximo 99%).
- *Motivo:* o progresso geral da obra (RN07) é a média dos percentuais. Uma etapa “concluída com 50%” gravada por um script, uma importação ou um erro futuro de PHP distorceria esse número sem ninguém perceber. O banco é a última linha de defesa; o PHP dá a mensagem amigável antes.
- *Alternativa descartada:* `status VARCHAR` livre com validação só no PHP. Aceitaria qualquer texto vindo de fora do formulário.
- *Consequência:* a regra existe em dois lugares (`schema.sql` e `percentual_coerente()` em `src/funcoes.php`) e precisa mudar nos dois. O `CHECK` só funciona em MySQL 8.0.16+ ou MariaDB 10.2+.

**Decisão 2 · Excluir só etapa não iniciada, com a guarda repetida no `DELETE`.**
- *Regra do PRD:* o RF03 prevê criar e editar etapas, mas não excluir. A exclusão é uma hipótese minha (P19). Ela se apoia na RN07 (o progresso depende das etapas existentes) e na RN12, segundo a qual as fotos do andamento não podem ser excluídas. Uma etapa iniciada pode ter profissional, custos e fotos ligados a ela nas próximas tarefas.
- *Motivo:* uma etapa que ainda não começou é a única que se pode apagar sem perder histórico (por exemplo, cadastrada por engano).
- *Alternativas descartadas:* excluir qualquer etapa, que quebraria o histórico quando houver tabelas ligadas; ou inativar com uma coluna `ativo`, que acrescenta um estado que o PRD não pede.
- *Consequência:* uma etapa iniciada cadastrada errada não tem saída no MVP. Isso precisa de uma regra futura (cancelar ou inativar). O SQL é `DELETE ... WHERE id = :id AND status = 'nao_iniciada'`, então, se o status mudou entre abrir a página e confirmar, nada é apagado.

### 06 · Evidência de uso de IA

**História implementada:** H7 (RF03), parte das etapas, como descrito na Parte A.

**Ferramenta:** Claude (chat). O código dos arquivos `src/` e `public/` e o `schema.sql` foram gerados pela IA a partir do PRD, do plano e do roteiro da aula.

**Exemplo de sugestão da IA para testar** (trecho de `etapa-excluir.php`):

```php
$cmd = $pdo->prepare("DELETE FROM etapas WHERE id = :id AND status = 'nao_iniciada'");
$cmd->execute(['id' => $id]);

if ($cmd->rowCount() === 0) {
    flash('erro', 'A etapa mudou e não foi excluída. Confira a listagem.');
}
```

- **O que testar:** cenários 12 e 13 da seção 4. Para o caso de corrida, abra a confirmação de exclusão de “Hidráulica” em uma aba, mude o status dela para “Em andamento” em outra aba e confirme a exclusão na primeira.
- **Resultado observado:** `[preencher depois de testar]`
- **Ajustei, aceitei ou descartei, e por quê:** `[preencher]`

**Pontos que merecem sua revisão crítica** (a IA pode ter errado ou inventado):
- A regra de nome único por obra (P18) e a de excluir só etapa não iniciada (P19) não vêm do PRD.
- Código nunca executado: pode haver erro de sintaxe ou de lógica que só o teste revela.
- `novalidate` no formulário foi escolha minha, para que as mensagens do servidor sejam sempre as exibidas.

---

## Parte C · As três perguntas finais

**O banco garante o quê?** Chave primária e chaves estrangeiras (a etapa sempre pertence a uma obra existente), `NOT NULL` em todos os campos da etapa, tipos (`DATE`, `ENUM`, `TINYINT UNSIGNED`), `UNIQUE (obra_id, nome)` e os `CHECK` do percentual e da RN09. Eles precisam estar no banco porque protegem os dados mesmo quando algo contorna o PHP.

**O PHP garante o quê?** Textos sem espaços nas pontas e dentro dos tamanhos, prazo em data real, status dentro da lista, percentual inteiro de 0 a 100, coerência com o status (RN09), a regra de “aguardando material” (RN18), token CSRF em todo formulário de escrita, existência da etapa e da obra antes de qualquer operação (404) e a regra de exclusão. O que o banco aceitaria, como texto vazio em coluna `NOT NULL`, o PHP barra antes.

**Como verifiquei?** `[preencher com a evidência: capturas da tela, resultado dos SELECT no MySQL Workbench e a tabela de testes da seção 4]`

---

## Pendências novas desta aula

| ID | Questão | Hipótese adotada |
|---|---|---|
| P18 | O nome de uma etapa pode se repetir dentro da mesma obra? O PRD não diz. | Não pode (`UNIQUE (obra_id, nome)`). Se você discordar, remova a restrição do `schema.sql` e o tratamento do erro 1062 em `etapa-form.php` |
| P19 | O gestor pode excluir etapas? O RF03 só prevê criar e editar. | Só etapa não iniciada, com confirmação |
| P20 | Esta aula não tem login, mas a RNF04 exige autenticação no servidor para operações restritas. | Aceito só nesta versão. A autenticação entra com as tarefas T03 e T04 |
| P21 | Quais são as áreas profissionais possíveis? O PRD não traz a lista. | Texto livre de até 60 caracteres |

**Divergências com o plano v0.2:** o plano propõe front controller único e camadas Controller, Service e Repository (D02 e D03). Para seguir a estrutura de três páginas pedida na aula, esta versão usa páginas diretas e funções em `src/funcoes.php`. A migração para as camadas fica para a refatoração (T02).

**Inconsistência no PRD:** o exemplo da tela da obra mostra progresso geral de 62% para etapas de 100%, 80%, 0% e 30%, mas a média simples da RN07 dá 52,5%. A RN07 está marcada “a validar”; vale decidir qual vale (P16).
