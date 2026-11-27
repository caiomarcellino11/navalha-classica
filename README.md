# 💈 Navalha Clássica — Sistema de Gestão para Barbearias

![PHP](https://img.shields.io/badge/PHP-777BB4?style=for-the-badge&logo=php&logoColor=white)
![Laravel](https://img.shields.io/badge/Laravel-FF2D20?style=for-the-badge&logo=laravel&logoColor=white)
![PostgreSQL](https://img.shields.io/badge/PostgreSQL-4169E1?style=for-the-badge&logo=postgresql&logoColor=white)
![Git](https://img.shields.io/badge/Git-F05032?style=for-the-badge&logo=git&logoColor=white)
![Status](https://img.shields.io/badge/Status-Em%20Desenvolvimento-yellow?style=for-the-badge)

## 📌 Sobre o projeto

O Navalha Clássica é um sistema web de gestão para barbearias,
desenvolvido com o objetivo de centralizar, organizar e automatizar
os processos administrativos e operacionais de um estabelecimento.

O projeto busca oferecer uma solução segura, organizada, escalável
e de fácil manutenção, utilizando boas práticas de desenvolvimento
de software e uma arquitetura baseada em APIs REST.

O sistema está sendo desenvolvido de forma colaborativa, utilizando
Git e GitHub para controle de versionamento e organização das
etapas de desenvolvimento.

---

## 🎯 Objetivos

- Centralizar o gerenciamento de clientes.
- Automatizar o gerenciamento de agendamentos.
- Organizar os serviços oferecidos pela barbearia.
- Gerenciar funcionários e suas permissões.
- Proteger informações pessoais e administrativas.
- Facilitar o acompanhamento financeiro.
- Desenvolver uma API REST segura e organizada.
- Aplicar boas práticas de engenharia de software.
- Permitir futuras expansões e integrações.

---

## 🚧 Status do projeto

**Em desenvolvimento.**

Atualmente, o projeto está concentrado na construção do Back-End,
na implementação das regras de negócio, na segurança da aplicação
e na validação das permissões de acesso.

O módulo de clientes já possui operações CRUD implementadas.

O sistema de autenticação está implementado e os testes manuais
de autorização por perfil estão em andamento.

---

## 🛠️ Tecnologias utilizadas

| Tecnologia | Finalidade |
|---|---|
| PHP | Linguagem de programação Back-End |
| Laravel | Framework de desenvolvimento |
| Laravel Sanctum | Autenticação por tokens |
| PostgreSQL | Banco de dados relacional |
| Composer | Gerenciamento de dependências |
| Eloquent ORM | Comunicação com o banco de dados |
| Laravel Artisan | Ferramenta de linha de comando |
| Laravel Tinker | Testes e manipulação de dados |
| PowerShell | Execução de comandos e testes |
| cURL | Testes de requisições HTTP |
| Git | Controle de versionamento |
| GitHub | Hospedagem e colaboração |

### Ambiente utilizado no desenvolvimento

- PHP 8.5.9
- PostgreSQL 18.4
- Windows
- Servidor PostgreSQL em ambiente Linux

As versões mínimas das dependências devem ser verificadas
no arquivo `composer.json`.

---

## 🏗️ Arquitetura do projeto

O Back-End utiliza o padrão arquitetural MVC
(Model-View-Controller), com foco na construção de uma API REST.

A aplicação utiliza separação de responsabilidades entre Models,
Controllers, Form Requests, Middlewares, Routes e Migrations.

### Models

Responsáveis pela representação das entidades da aplicação
e pela comunicação com o banco de dados por meio do Eloquent ORM.

### Controllers

Responsáveis pelo processamento das requisições HTTP,
execução das operações e retorno das respostas da API.

### Form Requests

Responsáveis pela validação dos dados recebidos,
mantendo as regras de validação separadas dos Controllers.

### Middlewares

Responsáveis pela interceptação das requisições,
verificação da autenticação e controle das permissões.

### Migrations

Responsáveis pelo versionamento da estrutura do banco de dados.

### Routes

Responsáveis pelo mapeamento dos endpoints da aplicação.

---

## 📂 Estrutura dos principais arquivos

```text
navalha-classica/
│
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── AuthController.php
│   │   │   └── ClienteController.php
│   │   │
│   │   ├── Middleware/
│   │   │   └── RoleMiddleware.php
│   │   │
│   │   └── Requests/
│   │       ├── LoginRequest.php
│   │       ├── StoreClienteRequest.php
│   │       └── UpdateClienteRequest.php
│   │
│   └── Models/
│       ├── Cliente.php
│       └── User.php
│
├── bootstrap/
│   └── app.php
│
├── config/
│
├── database/
│   └── migrations/
│
├── public/
│
├── routes/
│   ├── api.php
│   ├── web.php
│   └── console.php
│
├── tests/
│
├── .env.example
├── .gitignore
├── artisan
├── composer.json
├── composer.lock
└── README.md
```

---

## 🗄️ Banco de dados

O sistema utiliza PostgreSQL como banco de dados principal.

A estrutura das tabelas é gerenciada por meio das migrations
do Laravel, permitindo o versionamento e a evolução do banco.

### Tabela `clientes`

Responsável pelo armazenamento das informações dos clientes.

| Campo | Tipo | Descrição |
|---|---|---|
| id | BIGINT | Identificador único |
| nome | VARCHAR | Nome completo |
| telefone | VARCHAR | Telefone único |
| email | VARCHAR | E-mail único |
| data_nascimento | DATE | Data de nascimento |
| observacoes | TEXT | Informações adicionais |
| created_at | TIMESTAMP | Data de cadastro |
| updated_at | TIMESTAMP | Última atualização |

O banco possui restrições de unicidade para telefone e e-mail,
evitando registros duplicados.

### Tabela `users`

Responsável pelo armazenamento dos usuários da aplicação.

| Campo | Descrição |
|---|---|
| id | Identificador único |
| name | Nome do usuário |
| email | E-mail de autenticação |
| password | Hash da senha |
| role | Perfil de acesso |
| email_verified_at | Data de verificação do e-mail |
| remember_token | Token de sessão |
| created_at | Data de criação |
| updated_at | Data de atualização |

### Tabela `personal_access_tokens`

Responsável pelo armazenamento dos tokens de autenticação
gerenciados pelo Laravel Sanctum.

Os tokens são armazenados de forma protegida e possuem
controle de expiração e revogação.

---

## 👥 Gerenciamento de clientes

O módulo de clientes possui as seguintes funcionalidades:

- Cadastro de clientes.
- Listagem de clientes.
- Consulta individual.
- Atualização de informações.
- Exclusão de registros.
- Validação dos dados recebidos.
- Verificação de e-mails duplicados.
- Verificação de telefones duplicados.
- Tratamento de registros inexistentes.
- Controle de acesso por perfil de usuário.

---

## 🔐 Autenticação e segurança

A autenticação da API utiliza Laravel Sanctum com Bearer Tokens.

Após realizar o login com credenciais válidas, o usuário
recebe um token de autenticação temporário.

O token deve ser enviado no cabeçalho das requisições
aos endpoints protegidos.

```http
Authorization: Bearer SEU_TOKEN
Accept: application/json
```

### Medidas de segurança implementadas

- Autenticação baseada em tokens.
- Armazenamento de senhas utilizando hash.
- Verificação de credenciais.
- Tokens com expiração de 8 horas.
- Revogação de tokens durante o logout.
- Bloqueio de tokens inválidos.
- Bloqueio de tokens expirados.
- Limitação de requisições na rota de login.
- Limite de 5 tentativas por minuto na rota de login.
- Controle de acesso por perfil.
- Validação de dados utilizando Form Requests.
- Restrições de unicidade no banco de dados.
- Tratamento personalizado de erros 404.
- Utilização do arquivo `.env` para configurações sensíveis.
- Utilização do Eloquent ORM para consultas ao banco.

Essas medidas representam a base de segurança implementada
até o momento. Uma revisão complementar será realizada antes
da disponibilização do sistema em produção.

---

## 🛡️ Controle de acesso — RBAC

O sistema utiliza controle de acesso baseado em funções,
conhecido como Role-Based Access Control (RBAC).

A implementação é realizada por meio do `RoleMiddleware`,
responsável por verificar se o usuário autenticado possui
permissão para acessar determinado recurso.

### Perfis disponíveis

#### Administrador — `admin`

Possui acesso completo ao módulo de clientes.

#### Recepcionista — `recepcionista`

Possui acesso às operações de atendimento e gerenciamento
de clientes, sem permissão para excluir registros.

#### Barbeiro — `barbeiro`

Não possui acesso direto ao CRUD de clientes.

Futuramente, terá acesso aos recursos necessários
para consultar e gerenciar sua própria agenda.

### Matriz de permissões implementada

| Funcionalidade | Admin | Recepcionista | Barbeiro |
|---|:---:|:---:|:---:|
| Login | ✅ | ✅ | ✅ |
| Logout | ✅ | ✅ | ✅ |
| Consultar próprio usuário | ✅ | ✅ | ✅ |
| Listar clientes | ✅ | ✅ | ❌ |
| Cadastrar clientes | ✅ | ✅ | ❌ |
| Consultar clientes | ✅ | ✅ | ❌ |
| Atualizar clientes | ✅ | ✅ | ❌ |
| Excluir clientes | ✅ | ❌ | ❌ |

O perfil padrão dos novos usuários é `barbeiro`,
evitando a atribuição automática de privilégios administrativos.

O campo `role` não faz parte dos campos permitidos
para atribuição em massa no Model User.

As permissões estão implementadas nas rotas da API,
com testes funcionais ainda em andamento.

---

## 🌐 Documentação da API REST

### URL base em desenvolvimento

```text
http://127.0.0.1:8000/api
```

### Endpoints de autenticação

| Método | Endpoint | Descrição | Autenticação |
|---|---|---|---|
| POST | /api/login | Realizar login | Não |
| POST | /api/logout | Revogar token atual | Sim |
| GET | /api/user | Consultar usuário autenticado | Sim |

### Endpoints de clientes

| Método | Endpoint | Descrição | Perfis autorizados |
|---|---|---|---|
| GET | /api/clientes | Listar clientes | Admin e Recepcionista |
| POST | /api/clientes | Cadastrar cliente | Admin e Recepcionista |
| GET | /api/clientes/{cliente} | Consultar cliente | Admin e Recepcionista |
| PUT | /api/clientes/{cliente} | Atualizar cliente | Admin e Recepcionista |
| PATCH | /api/clientes/{cliente} | Atualizar cliente | Admin e Recepcionista |
| DELETE | /api/clientes/{cliente} | Excluir cliente | Admin |

---

## 📤 Exemplos de requisições

### Login

**POST `/api/login`**

```json
{
    "email": "usuario@example.com",
    "password": "SUA_SENHA"
}
```

### Cadastro de cliente

**POST `/api/clientes`**

```json
{
    "nome": "Cliente Exemplo",
    "telefone": "19900000001",
    "email": "cliente@example.com",
    "data_nascimento": "2000-05-15",
    "observacoes": "Informações adicionais."
}
```

Os dados apresentados são exclusivamente demonstrativos.

---

## 📡 Códigos de resposta HTTP

| Código | Significado |
|---|---|
| 200 | Operação realizada com sucesso |
| 201 | Recurso criado com sucesso |
| 401 | Credenciais inválidas ou usuário não autenticado |
| 403 | Usuário autenticado sem permissão |
| 404 | Recurso não encontrado |
| 422 | Erro de validação |
| 429 | Limite de requisições excedido |
| 500 | Erro interno do servidor |

### Exemplo de acesso negado

```json
{
    "message": "Você não possui permissão para realizar esta operação."
}
```

### Exemplo de recurso inexistente

```json
{
    "message": "Recurso não encontrado."
}
```

---

## ⚙️ Instalação e configuração

### Pré-requisitos

- PHP compatível com as dependências do projeto.
- Composer.
- PostgreSQL.
- Git.
- Extensões PHP exigidas pelo Laravel e PostgreSQL.

### 1. Clonar o repositório

```bash
git clone URL_DO_REPOSITORIO
```

### 2. Acessar o projeto

```bash
cd navalha-classica
```

### 3. Instalar as dependências

```bash
composer install
```

### 4. Criar o arquivo de ambiente

No Windows PowerShell:

```powershell
Copy-Item .env.example .env
```

No Linux:

```bash
cp .env.example .env
```

### 5. Gerar a chave da aplicação

```bash
php artisan key:generate
```

### 6. Configurar o PostgreSQL

Crie um banco de dados de desenvolvimento e configure
as informações de conexão no arquivo `.env`.

```env
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=navalha_classica
DB_USERNAME=SEU_USUARIO
DB_PASSWORD=SUA_SENHA
```

Os valores devem ser ajustados de acordo com o ambiente utilizado.

Nunca publique credenciais reais no GitHub.

### 7. Executar as migrations

```bash
php artisan migrate
```

### 8. Iniciar o servidor

```bash
php artisan serve
```

A aplicação estará disponível em:

```text
http://127.0.0.1:8000
```

Para acessar os endpoints protegidos, será necessário possuir
um usuário cadastrado e autorizado no ambiente local.

Não existem credenciais administrativas públicas na documentação.

---

## 🧪 Testes realizados

### Infraestrutura e segurança

- [x] Conexão com PostgreSQL.
- [x] Execução das migrations.
- [x] Verificação da estrutura das tabelas.
- [x] Login com credenciais válidas.
- [x] Bloqueio de credenciais inválidas.
- [x] Autenticação utilizando Bearer Token.
- [x] Logout e revogação do token.
- [x] Bloqueio de tokens revogados.
- [x] Bloqueio de tokens expirados.
- [x] Limitação de requisições de login.
- [x] Tratamento personalizado do erro 404.
- [x] Cadastro dos três perfis de teste.

### Testes manuais de autorização

| Operação | Administrador | Recepcionista | Barbeiro |
|---|:---:|:---:|:---:|
| Listar clientes | ✅ | ✅ | ⏳ |
| Cadastrar clientes | ✅ | ✅ | ⏳ |
| Consultar clientes | ✅ | ✅ | ⏳ |
| Atualizar clientes | ✅ | ✅ | ⏳ |
| Excluir clientes | ⏳ | 🛡️ | ⏳ |

**Legenda:**

- ✅ Acesso permitido corretamente.
- 🛡️ Acesso bloqueado corretamente.
- ⏳ Teste pendente.

**Progresso atual: 9 de 15 cenários de autorização confirmados.**

Os três usuários de teste já conseguiram realizar login.

---

## 📍 Ponto atual de desenvolvimento

Última atualização: 27/11/2026.

O desenvolvimento foi interrompido após a autenticação
bem-sucedida do usuário com perfil `barbeiro`.

### Próximas ações imediatas

- [ ] Testar o bloqueio da listagem de clientes pelo barbeiro.
- [ ] Testar o bloqueio do cadastro pelo barbeiro.
- [ ] Testar o bloqueio da consulta individual pelo barbeiro.
- [ ] Testar o bloqueio da atualização pelo barbeiro.
- [ ] Testar o bloqueio da exclusão pelo barbeiro.
- [ ] Testar a exclusão pelo administrador.
- [ ] Confirmar a integridade dos registros após os bloqueios.
- [ ] Configurar um banco isolado para testes automatizados.
- [ ] Implementar testes automatizados com PHPUnit.
- [ ] Revisar a segurança da aplicação.

---

## 🗺️ Roadmap do projeto

### Fase 1 — Infraestrutura

- [x] Inicialização do projeto Laravel.
- [x] Configuração do Git e GitHub.
- [x] Organização das branches.
- [x] Configuração do PostgreSQL.
- [x] Implementação das migrations iniciais.

### Fase 2 — Gerenciamento de clientes

- [x] Criação do Model Cliente.
- [x] Criação da tabela de clientes.
- [x] Implementação do Controller.
- [x] Implementação dos Form Requests.
- [x] Implementação do CRUD.
- [ ] Finalização dos testes manuais.
- [ ] Testes automatizados.

### Fase 3 — Autenticação e autorização

- [x] Configuração do Laravel Sanctum.
- [x] Implementação do login.
- [x] Implementação do logout.
- [x] Expiração de tokens.
- [x] Limitação das requisições de login.
- [x] Implementação dos perfis.
- [x] Implementação do RoleMiddleware.
- [x] Proteção das rotas.
- [ ] Finalização dos testes de permissões.
- [ ] Criação de usuário exclusivo para o banco de dados.
- [ ] Revisão complementar de segurança.

### Fase 4 — Gerenciamento de serviços

- [ ] Cadastro de serviços.
- [ ] Definição de preços.
- [ ] Definição da duração dos serviços.
- [ ] Atualização e desativação de serviços.

### Fase 5 — Gerenciamento de funcionários

- [ ] Cadastro de funcionários.
- [ ] Gerenciamento de barbeiros.
- [ ] Definição de horários de trabalho.
- [ ] Controle de disponibilidade.
- [ ] Gerenciamento administrativo de usuários.

### Fase 6 — Agendamentos

- [ ] Cadastro de agendamentos.
- [ ] Associação entre cliente, barbeiro e serviço.
- [ ] Controle de horários disponíveis.
- [ ] Prevenção de conflitos de horário.
- [ ] Cancelamento de agendamentos.
- [ ] Reagendamento.
- [ ] Histórico de atendimentos.

### Fase 7 — Gestão financeira

- [ ] Registro de pagamentos.
- [ ] Controle de receitas.
- [ ] Relatórios financeiros.
- [ ] Indicadores de desempenho.
- [ ] Dashboard administrativo.

### Fase 8 — Integração e disponibilização

- [ ] Integração entre Front-End e Back-End.
- [ ] Testes de integração.
- [ ] Revisão geral do código.
- [ ] Documentação final da API.
- [ ] Configuração do ambiente de produção.
- [ ] Deploy da aplicação.

---

## 🌿 Controle de versionamento

O projeto utiliza Git e GitHub para organizar o
desenvolvimento colaborativo.

### Branches principais

| Branch | Finalidade |
|---|---|
| main | Versão principal e integrada do projeto |
| backend | Desenvolvimento das funcionalidades Back-End |

Novas branches poderão ser criadas conforme a necessidade
de organização das funcionalidades.

As alterações devem ser testadas antes de serem integradas
à branch principal por meio de Pull Requests.

### Padrão de commits

O projeto adota como proposta o padrão Conventional Commits.

| Prefixo | Finalidade |
|---|---|
| feat | Nova funcionalidade |
| fix | Correção de erro |
| docs | Alteração de documentação |
| refactor | Refatoração de código |
| test | Implementação de testes |
| chore | Configurações e manutenção |
| security | Melhorias de segurança |

Exemplos:

```bash
git commit -m "feat: implementa cadastro de clientes"
git commit -m "fix: corrige validacao de telefone"
git commit -m "docs: atualiza documentacao do projeto"
git commit -m "test: adiciona testes de autenticacao"
```

---

## 🔒 Cuidados com informações sensíveis

Os seguintes arquivos e informações não devem ser
publicados no repositório:

- Arquivo `.env`.
- Senhas do banco de dados.
- Chaves privadas.
- Tokens de autenticação.
- Credenciais administrativas.
- Dados pessoais de clientes reais.
- Logs contendo informações sensíveis.
- Dependências instaladas na pasta `vendor`.
- Arquivos gerados na pasta `node_modules`.

Contas, clientes e tokens criados para testes devem ser
removidos ou revogados antes da utilização em produção.

O arquivo `.env.example` deve conter somente configurações
demonstrativas, sem credenciais reais.

---

## 👨‍💻 Desenvolvimento

Projeto desenvolvido colaborativamente por:

- Caio Martins
- Beatriz

O desenvolvimento busca aplicar conhecimentos de:

- Desenvolvimento Back-End.
- Programação orientada a objetos.
- Arquitetura MVC.
- Desenvolvimento de APIs REST.
- Modelagem de banco de dados.
- Segurança de aplicações.
- Controle de versionamento.
- Engenharia de software.
- Trabalho colaborativo.

---

<div align="center">

**Navalha Clássica — Sistema de Gestão para Barbearias**

💈 Tecnologia, organização e eficiência.

🚧 Projeto em desenvolvimento 🚧

</div>