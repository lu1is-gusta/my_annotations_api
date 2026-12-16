# PRD: My Annotations

> Versão 1.0, 15/12/2026. Produto de uso pessoal: um único lugar para anotações privadas e tarefas com lembrete.

## 1. Problema

Adultos de 18 a 45 anos com rotina corrida, entre estudantes e profissionais, registram e lembram as coisas pelo celular, mas espalham isso por 2 ou 3 apps: Google Keep, bloco de notas no PC e no celular, e o alarme do relógio com a tarefa escrita na descrição.

**Custo:** essas pessoas esquecem de **2 a 4 compromissos por mês** e perdem em média **5 minutos** cada vez que procuram uma anotação.

## 2. Usuários

| Tipo | O que precisa fazer |
|---|---|
| **Usuário** | Criar conta, entrar e sair, gerenciar a própria conta, registrar anotações e tarefas, organizá-las em categorias, receber lembretes e recuperar o que excluiu. |

- Qualquer pessoa pode se cadastrar. Só depois do cadastro ela passa a ser usuário.
- Todo conteúdo é **privado**: ninguém vê nem altera os dados de outra pessoa.
- Não existem administradores nem hierarquia entre usuários.

## 3. Objetivos e métricas de sucesso

| Objetivo | Métrica |
|---|---|
| Lembrar na hora certa | **99%** dos lembretes chegam em até **1 minuto** depois do horário marcado |
| Aguentar crescimento | **10.000** usuários cadastrados e **1.000** lembretes no mesmo minuto, sem perder a meta acima |
| Criar o hábito | **70%** dos usuários ativos criam ao menos 1 tarefa recorrente no primeiro mês |
| Reduzir esquecimentos | **60%** dizem, em pesquisa rápida, que esqueceram menos compromissos |

## 4. Funcionalidades

### 4.1 Classificação

| Essencial (MVP) | Depois | Nunca |
|---|---|---|
| As 12 features da seção 4.2 | Lembrete antecipado (ex.: 15 min antes) | Compartilhamento entre usuários |
| | Cor e ícone nas categorias | Papel de administrador |
| | Busca, filtros, ordenação e paginação | |
| | Logout de todos os dispositivos | |
| | Verificação de e-mail | |
| | Editar uma única ocorrência e histórico de ocorrências | |

### 4.2 Features do MVP (em ordem de implementação)

**Regras que valem para todas as features:**
- O usuário só acessa os próprios dados. Tentar acessar dados de outra pessoa é negado, e um item inexistente é informado como não encontrado.
- Tudo, exceto cadastro, login e recuperação de senha, exige estar logado.

#### 001-cadastro
**Caso de uso:** como pessoa interessada, quero criar uma conta para guardar minhas anotações e tarefas.
**Critérios de aceite:**
- Com nome, e-mail válido, senha de no mínimo 8 caracteres, confirmação igual à senha e aceite dos Termos de Uso e da Política de Privacidade, a conta é criada. O usuário **não** fica logado automaticamente.
- Um e-mail que já pertence a uma conta ativa é recusado. O e-mail de uma conta excluída pode ser usado de novo.
- O fuso horário pode ser informado. Se não for, o padrão é o horário de Brasília.
- A partir da 7ª tentativa no mesmo minuto, o cadastro é bloqueado.

#### 002-login
**Caso de uso:** como usuário, quero entrar com e-mail e senha para acessar meus dados em qualquer dispositivo.
**Critérios de aceite:**
- Com credenciais corretas, o usuário entra e recebe uma sessão válida por 24 horas.
- E-mail inexistente e senha errada recebem **a mesma** mensagem de erro.
- Um novo login não derruba as sessões abertas em outros dispositivos.
- A partir da 7ª tentativa no mesmo minuto, o login é bloqueado.

#### 003-logout
**Caso de uso:** como usuário, quero sair de um dispositivo sem afetar os outros.
**Critérios de aceite:**
- Depois do logout, a sessão atual deixa de funcionar.
- As sessões dos outros dispositivos continuam funcionando.

#### 004-conta
**Caso de uso:** como usuário, quero ver, corrigir e excluir minha conta.
**Critérios de aceite:**
- A edição é parcial: só os campos enviados mudam. O e-mail continua único entre as contas ativas.
- Trocar a senha exige a senha atual correta, além da nova senha com confirmação.
- Não é possível listar outros usuários.
- Excluir a conta exclui junto todas as anotações, tarefas e categorias do usuário. Depois disso não é possível fazer login, as sessões abertas param de funcionar e a conta não pode ser reativada.

#### 005-recuperacao-senha
**Caso de uso:** como usuário que esqueceu a senha, quero redefini-la pelo meu e-mail.
**Critérios de aceite:**
- A resposta ao pedido é sempre a mesma, exista o e-mail ou não.
- O link recebido por e-mail vale por 60 minutos e funciona uma única vez.
- A nova senha segue as regras do cadastro. Ao salvá-la, todas as sessões abertas são encerradas.

#### 006-categorias
**Caso de uso:** como usuário, quero criar minhas próprias categorias para organizar anotações e tarefas.
**Critérios de aceite:**
- A categoria tem só um nome, que é obrigatório e não pode se repetir para o mesmo usuário. Usuários diferentes podem ter categorias com o mesmo nome.
- A mesma lista de categorias serve para anotações e tarefas, com no máximo 50 por usuário.
- Excluir uma categoria deixa as anotações e tarefas dela sem categoria. Nenhuma delas é excluída.

#### 007-anotacoes
**Caso de uso:** como usuário, quero registrar e encontrar minhas anotações em um só lugar.
**Critérios de aceite:**
- O conteúdo é obrigatório (até 10.000 caracteres). O título é opcional (até 150 caracteres). A categoria é opcional.
- A edição é parcial: dá para mudar só o título ou só o conteúdo. Se o conteúdo for enviado, ele não pode estar vazio.
- A listagem mostra apenas as anotações do usuário.
- O dono é sempre quem está logado, mesmo que a requisição indique outra pessoa.

#### 008-tarefas
**Caso de uso:** como usuário, quero agendar tarefas, únicas ou recorrentes, para ser lembrado delas.
**Critérios de aceite:**
- O conteúdo é obrigatório (até 500 caracteres), assim como a data e a hora. As observações (até 1.000 caracteres) e a categoria são opcionais.
- A data e a hora precisam ser iguais ou posteriores ao momento atual, no fuso do usuário.
- A repetição pode ser: nenhuma, todos os dias, todas as semanas (no mesmo dia da semana), todos os meses (no mesmo dia do mês) ou todos os anos (na mesma data).
- Em mês sem o dia escolhido, a tarefa dispara no último dia do mês. Em ano não bissexto, 29/02 vira 28/02.
- Todos os campos podem ser editados. A alteração vale para a série inteira, da próxima ocorrência em diante. Se a data mudar, o dia da repetição muda junto.
- Uma tarefa cujo horário já passou não pode ser editada, mas pode ser concluída ou excluída.
- Trocar uma tarefa recorrente para "sem repetição" cancela também a próxima ocorrência.

#### 009-status-tarefas
**Caso de uso:** como usuário, quero marcar o que já fiz e ver o que ficou para trás.
**Critérios de aceite:**
- Uma tarefa nova nasce **Aberta**.
- Quando o horário passa sem conclusão, ela vira **Atrasada** sozinha.
- O usuário pode marcar a tarefa como **Concluída** e também desmarcar.
- Na tarefa recorrente, concluir vale só para a ocorrência atual. No horário da próxima ocorrência, a tarefa volta a ficar Aberta, mesmo que a anterior não tenha sido concluída.
- A tarefa fica **Cancelada** quando a repetição é parada e não sobra nenhuma ocorrência agendada.

#### 010-lembretes
**Caso de uso:** como usuário, quero ser avisado no celular quando chegar a hora de uma tarefa.
**Critérios de aceite:**
- No horário da tarefa, o sistema avisa o app, e o app mostra a notificação.
- 99% dos avisos saem em até 1 minuto, mesmo com 1.000 lembretes no mesmo minuto.
- Tarefas concluídas, canceladas ou excluídas não geram aviso.

#### 011-lixeira
**Caso de uso:** como usuário, quero recuperar algo que excluí por engano.
**Critérios de aceite:**
- Anotações, tarefas e categorias excluídas ficam na lixeira por 30 dias. Nesse período o usuário pode restaurá-las ou apagá-las de vez.
- Uma categoria restaurada volta sem os vínculos antigos: os itens que eram dela continuam sem categoria.
- Uma tarefa restaurada volta com o status que tinha. Se o horário já passou, ela continua bloqueada para edição.
- Contas excluídas não vão para a lixeira.

#### 012-exclusao-definitiva
**Caso de uso:** como titular dos dados, quero que eles sejam realmente apagados depois que eu os excluir.
**Critérios de aceite:**
- Itens que estão na lixeira há mais de 30 dias são apagados de forma definitiva.
- Contas excluídas há mais de 30 dias são apagadas de forma definitiva, junto com todos os dados delas.

## 5. Fora de escopo

- As telas do app. Este produto entrega só o serviço que o app vai usar.
- Todos os itens das colunas "Depois" e "Nunca" da seção 4.1.

## 6. Restrições

- **Prazo:** não há.
- **Orçamento:** até **R$ 50 por mês** para manter o sistema no ar.
- **LGPD:** os dados são eliminados de forma definitiva 30 dias após a exclusão, e o usuário precisa aceitar os Termos de Uso e a Política de Privacidade no cadastro.
- **Integrações obrigatórias:** o app que vai exibir as notificações e um serviço de envio de e-mail para a recuperação de senha.

## 7. Riscos e perguntas em aberto

Cada item abaixo vira uma task futura.

| Risco | Impacto | Mitigação |
|---|---|---|
| O app ainda não existe | Os lembretes são gerados, mas ninguém os vê | Planejar o app em paralelo |
| Pico de lembretes no mesmo minuto | A meta de 1 minuto não é cumprida | Testar com 1.000 lembretes simultâneos |
| Contas falsas criadas em massa | Custo maior e risco de spam | Limite de 6 tentativas por minuto; avaliar proteções extras |
| E-mail digitado errado no cadastro | O usuário não consegue recuperar a senha | Verificação de e-mail (em "Depois") |
