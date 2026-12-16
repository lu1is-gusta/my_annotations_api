# Plan: alterações pendentes de 14/12/2026

> Como implementar o que está em [spec.md](spec.md). O passo a passo está em [tasks.md](tasks.md).

## 1. Contexto técnico

Laravel 11, PHP 8.2, Sanctum 4. Banco: MySQL 8.0 no Docker e SQLite em memória nos testes. **Toda migration precisa rodar nos dois.**

Arquivos afetados:

| Arquivo | Mudanças |
|---|---|
| `database/migrations/` (novas) | M1, M4 |
| `app/Http/Requests/NoteRequest.php` → `StoreNoteRequest` + `UpdateNoteRequest` | M2 |
| `app/Http/Controllers/NoteController.php` | M2 |
| `app/Http/Requests/user/StoreUserRequest.php` | M4 |
| `app/Http/Requests/user/UpdateUserRequest.php` | M4, M5 |
| `app/Http/Controllers/UserController.php` | M3, M5, M6 |
| `tests/Feature/{AuthTest,NoteTest,UserTest}.php` | todas |

## 2. Decisões de implementação

### M1: `notes.title` nullable (RN-10)

Criar uma **migration nova** (não editar a `create_notes_table` original, que já rodou em outros ambientes):

```php
Schema::table('notes', fn (Blueprint $t) => $t->text('title')->nullable()->change());
// down(): ->nullable(false)->change()  (falha se houver títulos nulos; documentar)
```

O Laravel 11 faz `change()` nativamente, sem `doctrine/dbal`. No SQLite, a tabela é recriada por baixo dos panos.

### M2: edição parcial (RN-11)

**Decisão:** separar o `NoteRequest` em dois FormRequests, seguindo o padrão que já existe em `Requests/user/`:

| Request | `title` | `annotation` |
|---|---|---|
| `StoreNoteRequest` | `nullable|string` | `required|string` |
| `UpdateNoteRequest` | `sometimes|nullable|string` | `sometimes|required|string` |

`NoteController::store` passa a receber `StoreNoteRequest` e `update` passa a receber `UpdateNoteRequest`. Como `$note->update($request->validated())` só recebe as chaves validadas, os campos omitidos não são tocados.

> A outra opção, deixar um único request com regras condicionais por `isMethod('POST')`, foi descartada porque mistura dois contratos num arquivo só.

### M3: excluir as anotações junto com a conta (RN-07)

No `UserController::destroy`, dentro de uma transação:

```php
DB::transaction(function () use ($user) {
    $user->note()->delete(); // Note usa SoftDeletes → vira UPDATE deleted_at
    $user->delete();
});
```

O `delete()` do builder de um model com `SoftDeletes` faz soft delete, e não exclusão física. O `ON DELETE CASCADE` da FK continua valendo só para a exclusão física.

> A outra opção é o evento `deleting` no `User` (por exemplo, `static::deleting(...)` em `booted()`). Ele cobre qualquer ponto que exclua o usuário, mas esconde o efeito colateral. Como hoje só existe um ponto de exclusão, ficamos com a versão explícita no controller.

### M4: e-mail reutilizável depois da exclusão (RN-07, RN-01)

**Banco.** Um índice único composto `(email, deleted_at)` **não serve**: no MySQL e no SQLite, `NULL` não conflita com `NULL` num índice único, então duas contas **ativas** com o mesmo e-mail passariam (o que quebra o CA-4.5).

**Decisão:** usar uma coluna gerada que só tem valor enquanto a conta está ativa, e pôr o índice único nela:

```php
Schema::table('users', function (Blueprint $t) {
    $t->dropUnique('users_email_unique');
    $t->string('active_email')
      ->nullable()
      ->virtualAs('case when deleted_at is null then email end');
    $t->unique('active_email');
});
```

- Contas excluídas ficam com `active_email = NULL`, e vários `NULL` são permitidos.
- Contas ativas ficam com `active_email = email`, então o índice continua garantindo a unicidade.
- `CASE WHEN` funciona em MySQL 8 e em SQLite (≥ 3.31). **Validar** na task correspondente que o SQLite aceita índice sobre coluna virtual pela migration do Laravel. Se não aceitar, usar `storedAs` no lugar de `virtualAs`.
- O `down()` remove o índice e a coluna e recria `unique('email')`. Ele falha se já houver e-mails repetidos entre contas excluídas; documentar isso.
- `active_email` não entra em `$fillable`. Ela também deve ir para `$hidden`, para não aparecer nas respostas.

**Validação**, em `StoreUserRequest` e em `UpdateUserRequest`:

```php
Rule::unique('users', 'email')->withoutTrashed()                 // Store
Rule::unique('users', 'email')->ignore($userId)->withoutTrashed() // Update
```

`withoutTrashed()` equivale a `->whereNull('deleted_at')`.

### M5: senha atual na troca de senha (RN-06)

Em `UpdateUserRequest`:

```php
'current_password' => 'required_with:password|current_password:sanctum',
```

- O guard `sanctum` vai explícito para não depender do guard padrão.
- No controller, gravar sem esse campo: `$user->update($request->safe()->except('current_password'))`. O `$fillable` já impediria a gravação, mas assim a intenção fica explícita.

### M6: logout só da sessão atual (RN-04)

```php
$request->user()->currentAccessToken()->delete();
```

**Atenção nos testes:** com `Sanctum::actingAs()`, o `currentAccessToken()` é um mock e não prova nada. O teste do CA-6 precisa de **tokens reais**, criados com `$user->createToken(...)->plainTextToken` e enviados no header `Authorization: Bearer`. Entre as requisições do mesmo teste, chame `$this->app['auth']->forgetGuards()`, porque o guard guarda o usuário em cache e a segunda requisição passaria mesmo com o token revogado.

## 3. Ordem e dependências

```
M1 (migration notes) ─┐
M4 (migration users) ─┼─► M4 validação ─┐
                      │                 ├─► testes ─► documentação
M2, M3, M5, M6 ───────┘ (independentes) ┘
```

As migrations vêm primeiro. As outras mudanças não dependem umas das outras e podem virar commits separados, um por regra (RN), para facilitar a revisão.

## 4. Riscos

| Risco | Mitigação |
|---|---|
| Clientes que trocam a senha sem `current_password` passam a receber 422 | Avisar os consumidores da API antes do deploy (spec, seção 4). |
| Clientes que contavam com o logout global | Idem. |
| Migration de `users` em produção com e-mails duplicados entre contas excluídas | Não acontece hoje, porque o índice atual impede. O risco só aparece no rollback (`down()`). |
| Coluna virtual mal suportada no SQLite dos testes | Validar cedo (task T2). O plano B é `storedAs`. |

## 5. Ambiente para os testes

O PHP do host não tem `pdo_sqlite` (documentação técnica, seção 9). Rode `docker compose exec app php artisan test` ou instale `php8.2-sqlite3`.
