# Spec: alterações pendentes decididas em 14/12/2026

**Status:** implementado (16/12/2026).



## 1. Objetivo

Alinhar o comportamento da API às regras de negócio decididas em 14/12/2026. Hoje o código ainda segue o comportamento antigo. As mudanças resolvem os itens 1, 4 e 5 da seção 11 da documentação técnica, que são, respectivamente, título nulo, PATCH exigindo `annotation` e soft delete com e-mail único.

## 2. Escopo

| # | Mudança | Regra | Comportamento atual | Comportamento esperado |
|---|---|---|---|---|
| M1 | Título da anotação opcional | RN-10 | Criar nota sem `title` gera erro de SQL (500). | A nota é criada com `title = null` (201). |
| M2 | Edição parcial de anotação | RN-11 | PUT/PATCH exige `annotation`. | Só os campos enviados são alterados. Se `annotation` for enviado, não pode ser vazio. |
| M3 | Excluir anotações junto com a conta | RN-07, RN-12 | As notas do usuário excluído continuam ativas no banco. | As notas do usuário recebem soft delete junto com a conta, de forma atômica. |
| M4 | E-mail de conta excluída pode ser reutilizado | RN-07, RN-01 | O e-mail de conta excluída não pode ser cadastrado de novo (422 na validação e violação de índice no banco). | A unicidade considera só contas ativas, tanto na validação quanto no banco. |
| M5 | Troca de senha exige a senha atual | RN-06 | Basta enviar `password` e `password_confirmation`. | Se `password` for enviado, `current_password` passa a ser obrigatório e precisa estar correto. Caso contrário, a resposta é 422. |
| M6 | Logout só da sessão atual | RN-04 | Revoga **todos** os tokens do usuário. | Revoga apenas o token usado na requisição. Os outros continuam válidos. |

### Fora do escopo

- Revogar os tokens quando a conta é excluída (item 6 da seção 11 da documentação técnica). O assunto continua em aberto.
- Restaurar contas ou anotações excluídas.
- Logout de todos os dispositivos (RN, seção 6: fora do escopo atual).
- Os demais itens da seção 11 da documentação técnica.

## 3. Critérios de aceite

### M1: título opcional (RN-10)
- **CA-1.1** `POST /notes` só com `annotation` → 201, e a nota retornada tem `title: null`.
- **CA-1.2** `POST /notes` com `title` e `annotation` continua funcionando como hoje.
- **CA-1.3** `POST /notes` sem `annotation` → 422 (o conteúdo continua obrigatório).

### M2: edição parcial (RN-11)
- **CA-2.1** `PATCH /notes/{id}` só com `title` → 200. O título muda e `annotation` continua igual.
- **CA-2.2** `PATCH /notes/{id}` só com `annotation` → 200. O título continua igual.
- **CA-2.3** `PATCH /notes/{id}` com `annotation` vazio (`""` ou `null`) → 422.
- **CA-2.4** As regras de propriedade continuam valendo: editar nota alheia → 403; nota inexistente → 404.

### M3: exclusão de conta leva as anotações (RN-07)
- **CA-3.1** `DELETE /users/{id}` → 200. O usuário e **todas** as notas dele ficam com `deleted_at` preenchido.
- **CA-3.2** As notas de outros usuários não são afetadas.
- **CA-3.3** Se a exclusão falhar no meio, nada é excluído (operação atômica).

### M4: reaproveitar e-mail de conta excluída (RN-07, RN-01)
- **CA-4.1** Depois de excluir a conta, `POST /users/register` com o mesmo e-mail → 201. É criada uma conta **nova**, com outro `id` e sem as notas da anterior.
- **CA-4.2** Cadastrar com o e-mail de uma conta **ativa** → 422, como hoje.
- **CA-4.3** `PUT /users/{id}` trocando para o e-mail de uma conta excluída → 200.
- **CA-4.4** `PUT /users/{id}` trocando para o e-mail de outra conta ativa → 422.
- **CA-4.5** O banco impede duas contas **ativas** com o mesmo e-mail, mesmo se a validação for contornada.

### M5: troca de senha exige a senha atual (RN-06)
- **CA-5.1** `PUT /users/{id}` com `password` e `password_confirmation`, **sem** `current_password` → 422, com erro no campo `current_password`.
- **CA-5.2** O mesmo, com `current_password` **incorreto** → 422.
- **CA-5.3** O mesmo, com `current_password` correto → 200. Depois disso, o login funciona com a senha nova e falha com a antiga.
- **CA-5.4** Editar só `name` ou `email`, sem `password`, **não** exige `current_password`.
- **CA-5.5** `current_password` nunca é gravado nem devolvido na resposta.

### M6: logout só da sessão atual (RN-04)
- **CA-6.1** Com dois tokens (A e B), `DELETE /users/logout` usando A → 200.
- **CA-6.2** Depois disso, uma requisição com A → 401.
- **CA-6.3** Uma requisição com B continua → 200.

## 4. Impacto na API (contrato)

| Endpoint | Mudança visível para o cliente |
|---|---|
| `POST /notes` | `title` pode ser omitido. |
| `PUT/PATCH /notes/{id}` | Todos os campos passam a ser opcionais. `annotation`, se enviado, não pode ser vazio. |
| `PUT/PATCH /users/{id}` | Novo campo `current_password`, obrigatório quando `password` é enviado. **Quebra compatibilidade** para clientes que trocam a senha. |
| `DELETE /users/{id}` | Também exclui as anotações do usuário. |
| `POST /users/register` | Aceita o e-mail de uma conta excluída. |
| `DELETE /users/logout` | Revoga só o token atual. **Muda o comportamento** para clientes que contavam com o logout global. |

## 5. Definição de pronto

- Todos os critérios de aceite cobertos por testes de feature, com a suíte inteira passando.
- Migrations rodando em MySQL 8 (Docker) e em SQLite (testes).
- [documentacao-tecnica.md](../../documentacao-tecnica.md) e [regras-de-negocio.md](../../regras-de-negocio.md) atualizados, sem as marcas 🔧 das regras entregues.
