# Princípios técnicos: My Annotations API

> Versão 1.0, 16/12/2026. Regras que valem para **todas** as features do [PRD](prd.md). Uma mudança que viola uma regra daqui só entra se este documento for alterado antes.

## 1. Stack

| Item | Decisão |
|---|---|
| Linguagem / framework | PHP 8.2, Laravel 11, Laravel Sanctum 4 (tokens Bearer) |
| Banco de dados | MySQL 8.0, charset `utf8mb4` |
| Fila, cache e rate limit | Redis |
| Empacotamento | Docker (imagem da aplicação + `docker-compose.yml`) |
| Hospedagem | **A definir.** Teto de R$ 50/mês para todo o ambiente de produção |
| Push | Expo Push (app em React Native/Expo) |
| E-mail | SMTP. O e-mail de recuperação de senha precisa chegar à caixa de entrada; se cair no spam, troca-se o fornecedor só pela configuração |

## 2. Arquitetura

- **ARQ-01** Organização por camadas: `Http/Controllers`, `Http/Requests`, `Http/Resources`, `Services`, `Repositories`, `DTO`, `Models`, `Policies`, `Jobs`, `Console/Commands`.
- **ARQ-02** O fluxo é de mão única: `Controller → Service → Repository → Model`. Nenhuma camada chama uma camada anterior.
- **ARQ-03** **Controller:** recebe o FormRequest, converte a entrada em DTO, chama um Service e devolve um API Resource. Não contém regra de negócio nem importa Model, `DB` ou Repository.
- **ARQ-04** **FormRequest:** valida só o formato, o tipo, a obrigatoriedade e o tamanho dos campos. Não consulta o banco: não usa `unique` nem `exists`.
- **ARQ-05** **Service:** contém a regra de negócio e a autorização (`Gate`/Policy). Lê e grava só por meio de Repositories. Validações que dependem do banco (e-mail único, nome de categoria único) ficam aqui e lançam `ValidationException` (422).
- **ARQ-06** **Repository:** é a única camada que usa Eloquent, Query Builder, `DB::` e transações. Recebe e devolve DTOs, nunca Models.
- **ARQ-07** **DTO:** `final readonly class` em `app/DTO`, sem lógica, com sufixo `DTO` (ex.: `CreateTaskDTO` para entrada, `TaskDTO` para saída).
- **ARQ-08** Services e Repositories têm interface (ex.: `TaskServiceInterface`), ligada à implementação num ServiceProvider. Controllers, FormRequests, Models, Policies, Resources, Jobs e classes puras de cálculo não têm interface.
- **ARQ-09** Policies recebem DTOs e são registradas com `Gate::policy()` no `AppServiceProvider`.
- **ARQ-10** Regras de cálculo, como a próxima ocorrência e o status das tarefas, ficam em classes puras, sem acesso a banco nem a HTTP.
- **ARQ-11** Jobs e Commands chamam Services, nunca Repositories.
- **ARQ-12** Toda resposta sai por um API Resource dentro do envelope `ApiResponse` (`status`, `message`, `data`). Só saem os campos declarados no Resource.
- **ARQ-13** Todas as rotas ficam sob `/api/v1`.

## 3. Padrões de código

- **COD-01** Código (classes, métodos, variáveis, tabelas, colunas e rotas) em inglês. Mensagens devolvidas pela API em pt-BR.
- **COD-02** O estilo PSR-12 é verificado pelo Laravel Pint, e o CI falha se `pint --test` acusar diferença.
- **COD-03** Nomes seguem as convenções do Laravel:
  - tabelas no plural e em snake_case;
  - Models no singular;
  - relações `hasMany` no plural;
  - Controllers com sufixo `Controller`, Services com `Service`, Repositories com `Repository`.
- **COD-04** Toda exceção é convertida em JSON pelo `ApiExceptionRenderer`: 401, 403, 404, 422, 429 e 500. Uma resposta 500 em produção traz só uma mensagem genérica.
- **COD-05** Toda mensagem de erro de validação é uma frase em pt-BR que identifica o campo.
- **COD-06** Os logs vão para um arquivo diário em JSON (canal `daily`), guardado por 14 dias. Registram IDs (de usuário, de recurso e de job), nunca dados pessoais nem conteúdo.

## 4. Testes

- **TST-01** **Unit** (`tests/Unit`): toda classe pura e todo Service, com os Repositories simulados pelas interfaces.
- **TST-02** **Feature** (`tests/Feature`): todo endpoint, passando por HTTP e banco, em **MySQL 8**, num banco de teste no Docker.
- **TST-03** Cada critério de aceite do PRD tem pelo menos um teste Feature correspondente.
- **TST-04** A cobertura mínima de linhas é **80%** no geral (`php artisan test --coverage --min=80`) e **100%** nas classes de recorrência e status das tarefas.
- **TST-05** O GitHub Actions roda os testes, o Pint e a cobertura em todo PR para a `master`. Se qualquer um falhar, o merge fica bloqueado.

## 5. Requisitos transversais

**Segurança**
- **SEG-01** Toda rota exige `auth:sanctum`, exceto cadastro, login, pedido e confirmação de recuperação de senha e `/up`.
- **SEG-02** As rotas públicas têm limite de 6 requisições por minuto por IP; a 7ª recebe 429.
- **SEG-03** Senhas com hash bcrypt.
- **SEG-04** O token de sessão expira em 24h, e o logout revoga só o token usado na requisição.
- **SEG-05** O token de recuperação de senha expira em 60 minutos e é de uso único.
- **SEG-06** Em produção, só HTTPS. HTTP é redirecionado ou recusado.
- **SEG-07** Todo ID exposto na API é um ULID.
- **SEG-08** O dono de todo recurso criado é o usuário autenticado. Um `user_id` enviado pelo cliente é ignorado.
- **SEG-09** Tentar acessar um recurso de outro usuário devolve 403; um recurso inexistente devolve 404.

**LGPD**
- **LGPD-01** O cadastro guarda `terms_accepted_at` e `terms_version`.
- **LGPD-02** Um comando agendado roda todo dia e apaga fisicamente os itens e as contas excluídos há mais de 30 dias.
- **LGPD-03** Backups são guardados por no máximo 30 dias.

**Performance**
- **PERF-01** O p95 das rotas de CRUD é de no máximo 300 ms, medido em teste de carga.
- **PERF-02** 99% dos lembretes são enviados em até 1 minuto, inclusive com 1.000 lembretes no mesmo minuto (teste de carga obrigatório antes de produção).
- **PERF-03** `Model::preventLazyLoading()` fica ativo fora de produção.
- **PERF-04** E-mail e push são enviados só por Jobs na fila (Redis), nunca dentro da requisição.

**Acessibilidade:** as telas estão fora do escopo deste produto. Vale apenas a regra COD-05.

## 6. Regras de dados

- **DAD-01** `app.timezone` é `UTC`, e toda data e hora é gravada em UTC.
- **DAD-02** O fuso do usuário é guardado no formato IANA (ex.: `America/Sao_Paulo`). O padrão é `America/Sao_Paulo`.
- **DAD-03** A API recebe e devolve datas em ISO 8601 com o offset do fuso do usuário (`2026-12-16T09:00:00-03:00`). Na entrada, o offset é obrigatório. Toda conversão de fuso acontece na API; o app não converte.
- **DAD-04** A recorrência é calculada no fuso do usuário e o resultado é convertido para UTC antes de ser gravado.
- **DAD-05** O status da tarefa é gravado como `open`, `completed` ou `canceled`. `overdue` é calculado na leitura (`open` com horário já passado) e nunca é gravado.
- **DAD-06** Enums são guardados como `string` no banco e representados por backed enums do PHP.
- **DAD-07** Toda tabela de dados do usuário tem `user_id` obrigatório, com índice e chave estrangeira.
- **DAD-08** A lixeira usa soft delete (`deleted_at`). Restaurar é limpar `deleted_at`.
- **DAD-09** O e-mail é gravado em minúsculas e sem espaços nas pontas. A unicidade entre contas ativas é garantida no Service e por um índice único no banco, sobre uma coluna gerada que fica nula quando a conta é excluída.
- **DAD-10** Os limites de tamanho de texto são contados em caracteres (`mb_strlen`), não em bytes.

## 7. Proibições

**Camadas e dados**
- **PRO-01** Model, `DB::` ou Repository dentro de Controller.
- **PRO-02** Consulta ou persistência Eloquent (`where`, `find`, `save`, `create`, `delete`...) fora de Repositories.
- **PRO-03** Route model binding.
- **PRO-04** Devolver Model ou DTO sem passar por um API Resource.
- **PRO-05** Exclusão física fora do comando de exclusão definitiva (LGPD-02) e da ação "apagar de vez" da lixeira.

**SQL puro**
- **PRO-06** SQL puro (`DB::raw`, `whereRaw`, `selectRaw`, `DB::statement`) como padrão. Ele só é permitido dentro de Repositories ou migrations, quando o Eloquent e o Query Builder não resolvem, e com um comentário justificando o uso.
- **PRO-07** Valor dinâmico concatenado ou interpolado no texto SQL. Valores do cliente são validados antes e passados só como parâmetros (bindings).

**Configuração, segredos e logs**
- **PRO-08** Segredos ou credenciais no código ou em commits. Arquivo `.env` versionado.
- **PRO-09** `env()` chamado fora da pasta `config/`.
- **PRO-10** Senha, token, e-mail, nome, ou conteúdo de anotação ou tarefa em log.

**Fluxo de trabalho**
- **PRO-11** `dd()`, `dump()`, `var_dump()` ou `ray()` em código commitado.
- **PRO-12** Push direto na `master`. Toda mudança entra por PR.
- **PRO-13** Desativar, pular ou apagar um teste para o CI passar.
- **PRO-14** Editar uma migration já aplicada em qualquer ambiente compartilhado. Toda mudança vira uma migration nova.
- **PRO-15** Adicionar uma dependência ao Composer sem justificativa na descrição do PR: o motivo, a última versão publicada há menos de 12 meses e custo zero.
