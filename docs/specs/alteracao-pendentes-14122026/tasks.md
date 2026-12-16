# Tasks: alterações pendentes de 14/12/2026

> Passo a passo do [plan.md](plan.md). Os critérios de aceite (CA) estão em [spec.md](spec.md).
> Para cada regra, a ordem é: escrever o teste (que deve falhar), implementar e rodar a suíte.
> Para rodar: `docker compose exec app php artisan test`

## Fase 1: banco de dados

- [x] **T1** Criar a migration `make_notes_title_nullable`: `title` → `nullable()->change()`, com o `down()` revertendo. *(M1, RN-10)*
- [x] **T2** Criar a migration `unique_active_email_on_users`: remover `users_email_unique`, adicionar a coluna virtual `active_email` (`case when deleted_at is null then email end`) e criar o índice único nela. *(M4, RN-07)*
  - [x] Confirmar que roda em SQLite (`php artisan test`) e em MySQL (`docker compose exec app php artisan migrate`). Se o SQLite recusar, trocar para `storedAs`.
- [x] **T3** Pôr `active_email` em `$hidden` no model `User`. *(M4)*

## Fase 2: anotações

- [x] **T4** Teste: criar nota sem `title` → 201 com `title: null`. *(CA-1.1)*
- [x] **T5** Testes: PATCH só com `title` (CA-2.1), só com `annotation` (CA-2.2) e com `annotation` vazio → 422 (CA-2.3).
- [x] **T6** Criar `StoreNoteRequest` e `UpdateNoteRequest` (regras no plan, seção M2) e remover `NoteRequest`. *(M2, RN-11)*
- [x] **T7** Fazer o `NoteController::store` e o `NoteController::update` usarem os novos requests.

## Fase 3: conta de usuário

- [x] **T8** Testes de exclusão da conta: as notas do usuário recebem soft delete (CA-3.1) e as notas de outro usuário continuam intactas (CA-3.2).
- [x] **T9** Em `UserController::destroy`, chamar `$user->note()->delete()` e `$user->delete()` dentro de `DB::transaction`. *(M3, RN-07)*
- [x] **T10** Testes: recadastro com o e-mail de uma conta excluída → 201 com um novo `id` (CA-4.1); update para o e-mail de uma conta excluída → 200 (CA-4.3); os casos com conta ativa continuam dando 422 (CA-4.2, CA-4.4).
- [x] **T11** Usar `Rule::unique('users','email')->withoutTrashed()` no `StoreUserRequest` e `->ignore($userId)->withoutTrashed()` no `UpdateUserRequest`. *(M4, RN-01)*
- [x] **T12** Teste: inserir no banco duas contas ativas com o mesmo e-mail, passando por fora da validação, gera `QueryException`. *(CA-4.5)*
- [x] **T13** Testes de troca de senha: sem `current_password` (CA-5.1), com senha atual errada (CA-5.2), com senha atual correta e login com a nova senha (CA-5.3), e edição só de `name` sem `current_password` (CA-5.4).
- [x] **T14** Adicionar `'current_password' => 'required_with:password|current_password:sanctum'` ao `UpdateUserRequest`. *(M5, RN-06)*
- [x] **T15** Em `UserController::update`, gravar com `$request->safe()->except('current_password')`. *(CA-5.5)*

## Fase 4: autenticação

- [x] **T16** Teste de logout com **tokens reais** (A e B, enviados via `Authorization: Bearer` e com `forgetGuards()` entre as requisições): A → 401 e B → 200. Ajustar o teste de logout que já existe, se ele verificar a revogação de todos os tokens. *(CA-6)*
- [x] **T17** Em `UserController::logout`, usar `$request->user()->currentAccessToken()->delete()`. *(M6, RN-04)*

## Fase 5: fechamento

- [x] **T18** Rodar a suíte completa e corrigir regressões.
- [x] **T19** *(os arquivos citados não existem; [prd.md](../../prd.md) e [principios.md](../../principios.md) já descrevem o comportamento novo e não precisaram de mudança)* Atualizar [documentacao-tecnica.md](../../documentacao-tecnica.md):
  - seção 2: `NoteRequest` → `StoreNoteRequest` / `UpdateNoteRequest`;
  - seção 4: o logout passa a revogar só o token atual; tabela de validações (notas e `current_password`);
  - seção 6: `notes.title` nullable; unicidade de `users.email` via `active_email`;
  - seção 7: logout e exclusão de conta;
  - seção 9: quantidade e descrição dos testes;
  - seção 11: remover os itens 1, 4 e 5 (o item 6 continua);
  - seção 12: remover a referência a esta spec ou marcá-la como concluída.
- [x] **T20** *(idem: não há marcas 🔧 em prd.md nem em principios.md)* Em [regras-de-negocio.md](../../regras-de-negocio.md), remover as marcas 🔧 de RN-04, RN-06, RN-07, RN-10 e RN-11.
- [x] **T21** Marcar o status como **implementado** no [spec.md](spec.md).
