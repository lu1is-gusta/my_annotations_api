# AGENTS.md

## Projeto
API REST (Laravel 11) do My Annotations: anotações privadas e tarefas com lembrete, para uso pessoal.
Este repositório entrega só o serviço; as telas do app estão fora do escopo.
Leia o problema, as features e os critérios de aceite em [docs/prd.md](docs/prd.md).

## Onde ficam as coisas
- `docs/prd.md`: o que construir. `docs/principios.md`: como construir.
- `docs/specs/<NNN-feature>/`: `spec.md`, `plan.md` e `tasks.md` de cada feature (ex.: `docs/specs/007-anotacoes/`). O `NNN` segue a numeração do PRD, seção 4.2.
- `app/`: código da aplicação, organizado nas camadas da regra ARQ-01.
- `database/migrations/`: migrations. `routes/api.php`: rotas.
- `tests/Unit/` e `tests/Feature/`: testes.

## Comandos (só via Docker)
| Ação | Comando |
|---|---|
| Instalar | `docker compose up -d --build && docker compose exec app composer install && docker compose exec app php artisan key:generate && docker compose exec app php artisan migrate` |
| Rodar | `docker compose up -d` (API em http://localhost:8080) |
| Testar | `docker compose exec app php artisan test` |
| Cobertura | `docker compose exec app php artisan test --coverage --min=80` |
| Lint | `docker compose exec app ./vendor/bin/pint --test` |
| Build | `docker compose build` |

Rode testes e lint sem perguntar. Antes de qualquer outro comando, veja a seção "Peça confirmação".

## Fluxo SDD (obrigatório)
1. Antes de implementar, leia `spec.md`, `plan.md` e `tasks.md` da feature.
2. Faça UMA tarefa do `tasks.md` por vez, na ordem.
3. Escreva primeiro os testes dos CAs que a tarefa cobre. Confirme que eles falham.
4. Implemente o mínimo para os testes passarem. Rode a suíte inteira e o lint.
5. Marque a tarefa como `[x]` no `tasks.md` e pare. Mostre o resultado e espere eu liberar a próxima. Desconsidere as tasks que já estiverem marcadas com `[x]` e as pule.
6. Se a spec estiver ambígua, contraditória ou em conflito com os princípios, PARE e pergunte. Não adivinhe.
7. Não adicione comportamento, campo, rota ou validação que não esteja na spec.
8. Cite os IDs (RN-xx, CA-x.y) no nome ou no docblock de cada teste.
9. Ao fim de cada tarefa, sugira uma mensagem de commit com os IDs, por exemplo `Make note title optional [CA-1.1, RN-10]`. Não faça o commit.
10. Se uma regra mudar, atualize primeiro a spec (e o PRD, se for o caso), peça minha aprovação e só depois altere o código.

## Princípios (resumo)
Versão completa e com os IDs: [docs/principios.md](docs/principios.md). Ela prevalece sobre este resumo.
- Siga o fluxo `Controller → Service → Repository → Model`. Eloquent e `DB::` só em Repositories.
- O Controller recebe um FormRequest, monta um DTO, chama o Service e devolve um API Resource dentro de `ApiResponse`.
- O FormRequest valida só o formato. Validações que consultam o banco ficam no Service.
- Services e Repositories têm interface. Cálculos de recorrência e status ficam em classes puras.
- Escreva o código em inglês e as mensagens da API em pt-BR.
- Grave datas em UTC e converta para o fuso do usuário na API. Use ULID nos IDs expostos.
- Garanta que todo recurso pertence ao usuário autenticado: alheio → 403, inexistente → 404.
- Cubra cada CA com um teste Feature. Mantenha a cobertura mínima de 80% (100% em recorrência e status).
- Nunca registre dados pessoais ou conteúdo em log. Use `env()` só em `config/`.

## Proibido
- Violar qualquer item da seção 7 (PRO-xx) dos princípios.
- Desativar, pular ou apagar um teste para a suíte passar.
- Deixar `dd()`, `dump()`, `var_dump()` ou `ray()` no código.
- Fazer commit, criar branch, fazer push ou abrir PR.
- Ler, exibir ou alterar `.env` e segredos.

## Peça confirmação antes de
- Apagar, mover ou renomear arquivos e pastas.
- Mudar dependências: `composer.json`, `composer.lock`, `package.json`, `Dockerfile`, `docker-compose.yml`.
- Criar ou alterar migrations, ou rodar `migrate`, `migrate:fresh`, `rollback`, seeders ou qualquer comando que mude dados.
- Editar uma migration já aplicada. A regra é criar uma migration nova (PRO-14).
- Rodar qualquer comando que altere o sistema ou acione um serviço externo (e-mail, push, rede, instalação, Docker), exceto testar e lint.

## Glossário
| Sigla | Significado |
|---|---|
| HU | História de Usuário: a necessidade, na forma "como X, quero Y para Z". |
| RN | Regra de Negócio: regra que o sistema precisa cumprir (ex.: RN-07). |
| CB | Cenário BDD: exemplo concreto no formato Dado / Quando / Então. |
| CA | Critério de Aceite: condição verificável que precisa ter um teste (ex.: CA-1.1). |
