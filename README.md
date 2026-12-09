<div align="center">

# 💈 Navalha Clássica

### Sistema de Gestão para Barbearia e Estética Masculina

![PHP](https://img.shields.io/badge/PHP-777BB4?style=for-the-badge&logo=php&logoColor=white)
![Laravel](https://img.shields.io/badge/Laravel-FF2D20?style=for-the-badge&logo=laravel&logoColor=white)
![PostgreSQL](https://img.shields.io/badge/PostgreSQL-4169E1?style=for-the-badge&logo=postgresql&logoColor=white)
![Git](https://img.shields.io/badge/Git-F05032?style=for-the-badge&logo=git&logoColor=white)

![Status](https://img.shields.io/badge/Status-Em%20Desenvolvimento-yellow)
![Tests](https://img.shields.io/badge/Testes-70%20aprovados-success)
![Assertions](https://img.shields.io/badge/Assertions-295-success)

Projeto Integrador Final — SENAI-SP

</div>

---

## 📖 Sobre o projeto

O Navalha Clássica é um sistema de gestão desenvolvido
para atender às necessidades de uma barbearia,
centralizando o gerenciamento de clientes, produtos,
serviços e agendamentos.

O projeto busca solucionar problemas relacionados à
organização de atendimentos, conflitos de horários,
controle de produtos e identificação das preferências
dos clientes.

A aplicação está sendo desenvolvida com Laravel,
PostgreSQL e uma API RESTful autenticada, priorizando
segurança, organização, manutenção e integridade
dos dados.

## 🎓 Contexto acadêmico

| Informação | Descrição |
|---|---|
| Instituição | SENAI-SP |
| Curso | Técnico em Desenvolvimento de Sistemas |
| Unidade curricular | Programação Back-End |
| Professor | Diogo Barbosa |
| Grupo | G11 |
| Tema | 04 — Barbearia e Estética Masculina |

### Equipe

| Integrante | Responsabilidade |
|---|---|
| Caio | Desenvolvimento Back-End |
| Beatriz | Desenvolvimento Front-End |

---

## 🎯 Objetivos

- Centralizar o cadastro e gerenciamento de clientes.
- Organizar o catálogo de produtos e serviços.
- Controlar a disponibilidade dos barbeiros.
- Impedir conflitos de agendamento.
- Calcular automaticamente os valores dos atendimentos.
- Controlar as permissões dos usuários.
- Disponibilizar uma API RESTful segura.
- Integrar o Back-End à interface web em Blade.

---

## 🚀 Tecnologias

| Tecnologia | Finalidade |
|---|---|
| PHP | Linguagem de programação |
| Laravel | Framework Back-End |
| Laravel Sanctum | Autenticação da API |
| PostgreSQL | Banco de dados principal |
| SQLite | Banco isolado para testes |
| Eloquent ORM | Manipulação de dados |
| PHPUnit | Testes automatizados |
| Composer | Gerenciamento de dependências |
| Blade | Interface web planejada |
| Git e GitHub | Versionamento e colaboração |

### Ambiente validado

- PHP 8.5.9
- PostgreSQL 18.4
- PHPUnit 12.5.45

A versão instalada do Laravel pode ser consultada com:

```bash
php artisan --version
```

---

## 🏗️ Arquitetura

O projeto utiliza o padrão MVC e os recursos nativos
do Laravel para separar responsabilidades.

```text
Interface Web / Cliente HTTP
             |
             v
       Rotas da aplicação
             |
             v
         Middlewares
    Autenticação e autorização
             |
             v
       Controllers
             |
             v
      Form Requests
      Validação de dados
             |
             v
       Models / Eloquent
             |
             v
         PostgreSQL
```

### Organização do projeto

```text
navalha-classica/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── AuthController.php
│   │   │   └── ClienteController.php
│   │   ├── Middleware/
│   │   │   └── RoleMiddleware.php
│   │   └── Requests/
│   │       ├── LoginRequest.php
│   │       ├── StoreClienteRequest.php
│   │       └── UpdateClienteRequest.php
│   ├── Models/
│   │   ├── Cliente.php
│   │   └── User.php
│   └── Providers/
│       └── AppServiceProvider.php
├── bootstrap/
├── config/
├── database/
│   ├── factories/
│   ├── migrations/
│   └── seeders/
├── resources/
├── routes/
│   ├── api.php
│   └── web.php
├── tests/
│   ├── Feature/
│   ├── Unit/
│   └── TestCase.php
├── .env.example
├── .gitignore
├── composer.json
├── phpunit.xml
└── README.md
```

---

## 📦 Funcionalidades

### Gerenciamento de clientes

- [x] Cadastro de clientes.
- [x] Listagem de clientes.
- [x] Consulta individual.
- [x] Atualização de informações.
- [x] Exclusão de clientes.
- [x] Validação de campos obrigatórios.
- [x] Validação de e-mails.
- [x] Unicidade de telefone e e-mail.
- [x] Registro de observações e preferências.
- [ ] Paginação.
- [ ] Busca e filtros.
- [ ] Interface web em Blade.

### Catálogo de produtos e serviços

- [ ] Cadastro de produtos.
- [ ] Cadastro de serviços.
- [ ] Gerenciamento de categorias.
- [ ] Controle de preços.
- [ ] Controle de estoque.
- [ ] Duração estimada dos serviços.
- [ ] Status ativo e inativo.
- [ ] Filtros e ordenação por preço.

### Gerenciamento de agendamentos

- [ ] Cadastro de agendamentos.
- [ ] Vinculação com clientes.
- [ ] Vinculação com barbeiros.
- [ ] Seleção de produtos e serviços.
- [ ] Controle de disponibilidade.
- [ ] Bloqueio de conflitos de horários.
- [ ] Bloqueio de datas retroativas.
- [ ] Cálculo automático do valor total.
- [ ] Controle de status.
- [ ] Cancelamento de agendamentos.

---

## 🗄️ Banco de dados

O PostgreSQL é utilizado como banco principal,
com estrutura versionada por migrations do Laravel.

### Entidades implementadas

| Entidade | Responsabilidade |
|---|---|
| users | Usuários e perfis de acesso |
| clientes | Cadastro e informações dos clientes |
| personal_access_tokens | Tokens de autenticação |
| sessions | Armazenamento de sessões |
| cache | Armazenamento de cache |
| jobs | Processamento de filas |

### Entidades de negócio planejadas

- Produtos e serviços.
- Categorias.
- Agendamentos.
- Itens dos agendamentos.

A modelagem dos novos módulos será desenvolvida
utilizando relacionamentos Eloquent e integridade
referencial.

---

## 🔐 Segurança

A segurança é tratada como parte do desenvolvimento,
utilizando os mecanismos nativos do Laravel e testes
automatizados.

### Autenticação

- Autenticação via Laravel Sanctum.
- Emissão de Bearer Tokens.
- Armazenamento de tokens por hash SHA-256.
- Expiração individual de tokens em oito horas.
- Revogação do token utilizado durante o logout.
- Preservação dos tokens de outros dispositivos.
- Senhas armazenadas por hash BCrypt.
- Respostas genéricas para credenciais inválidas.
- Cabeçalho Cache-Control: no-store no login.

### Proteção contra tentativas excessivas de login

O Rate Limiter utiliza dois critérios:

| Critério | Limite |
|---|---|
| Endereço IP | 5 requisições por minuto |
| Conta de usuário | 10 requisições por minuto |

Ao atingir o limite, a API retorna HTTP 429.

Os limites contabilizam requisições de login,
não apenas tentativas com senhas incorretas.

### Proteção contra enumeração de usuários

O processo de autenticação utiliza um hash fictício
quando o e-mail informado não existe no banco.

Isso permite realizar uma verificação de hash nos
dois cenários, reduzindo diferenças no tempo de
processamento das credenciais inválidas.

A técnica reduz o risco de enumeração, mas não
garante tempos de resposta rigorosamente idênticos.

### Proteção contra atribuição em massa

Os campos preenchíveis do Model User são definidos
explicitamente.

Atributos administrativos, como role, id e
email_verified_at, não podem ser preenchidos
livremente por atribuição em massa.

### Controle de acesso — RBAC

O sistema utiliza Role-Based Access Control para
restringir operações conforme o perfil do usuário.

| Operação | Admin | Recepcionista | Barbeiro |
|---|:---:|:---:|:---:|
| Listar clientes | ✅ | ✅ | ❌ |
| Cadastrar clientes | ✅ | ✅ | ❌ |
| Consultar clientes | ✅ | ✅ | ❌ |
| Atualizar clientes | ✅ | ✅ | ❌ |
| Excluir clientes | ✅ | ❌ | ❌ |

O middleware RoleMiddleware verifica as permissões
antes da execução das operações protegidas.

As permissões serão ampliadas conforme os novos
módulos forem implementados.

### Outras proteções

- Validação utilizando Form Requests.
- Configurações sensíveis isoladas no .env.
- Tratamento personalizado de recursos inexistentes.
- Consultas utilizando Eloquent ORM.
- Testes de integridade das operações bloqueadas.
- Isolamento do banco de dados de testes.

### Segurança em desenvolvimento

- [x] Auditoria inicial da autenticação.
- [x] Limitação de login por IP e conta.
- [x] Proteção contra enumeração de usuários.
- [x] Proteção de campos administrativos.
- [ ] Testes de tratamento seguro de erros internos.
- [ ] Usuário exclusivo no PostgreSQL.
- [ ] Auditoria de dependências.
- [ ] Revisão das configurações de publicação.
- [ ] Proteção CSRF e XSS na interface Blade.
- [ ] Revisão final de segurança.

---

## 🌐 API RESTful

### URL base de desenvolvimento

```text
http://127.0.0.1:8000/api
```

### Autenticação

| Método | Endpoint | Autenticação |
|---|---|---|
| POST | /api/login | Pública |
| POST | /api/logout | Bearer Token |
| GET | /api/user | Bearer Token |

### Clientes

| Método | Endpoint | Permissão |
|---|---|---|
| GET | /api/clientes | Admin e recepcionista |
| POST | /api/clientes | Admin e recepcionista |
| GET | /api/clientes/{id} | Admin e recepcionista |
| PUT | /api/clientes/{id} | Admin e recepcionista |
| PATCH | /api/clientes/{id} | Admin e recepcionista |
| DELETE | /api/clientes/{id} | Admin |

### Cabeçalhos das requisições autenticadas

```http
Accept: application/json
Content-Type: application/json
Authorization: Bearer SEU_TOKEN
```

### Exemplo de cadastro de cliente

```json
{
  "nome": "Pedro Silva",
  "telefone": "19900000001",
  "email": "pedro@example.com",
  "data_nascimento": "2000-05-15",
  "observacoes": "Cliente fictício."
}
```

### Códigos HTTP

| Código | Significado |
|---|---|
| 200 | Operação realizada com sucesso |
| 201 | Recurso criado |
| 401 | Não autenticado |
| 403 | Acesso proibido |
| 404 | Recurso não encontrado |
| 405 | Método HTTP não permitido |
| 422 | Erro de validação |
| 429 | Limite de requisições atingido |
| 500 | Erro interno do servidor |

A padronização das respostas com API Resources
será implementada nas próximas etapas.

---

## 🧪 Testes automatizados

O projeto utiliza PHPUnit para validar
funcionalidades, regras de segurança e regressões.

### Resultados

| Suíte | Testes | Assertions |
|---|---:|---:|
| DatabaseIsolationTest | 1 | 7 |
| AuthenticationTest | 7 | 33 |
| TokenSecurityTest | 8 | 24 |
| ClienteCrudTest | 7 | 29 |
| ClienteValidationTest | 8 | 33 |
| RoleAuthorizationTest | 18 | 68 |
| ApiErrorHandlingTest | 12 | 42 |
| LoginRateLimitTest | 5 | 47 |
| PrivilegeEscalationTest | 2 | 10 |
| Testes padrões do Laravel | 2 | 2 |
| **Total** | **70** | **295** |

### Última regressão aprovada

```text
PHPUnit 12.5.45

Runtime: PHP 8.5.9

70 / 70 (100%)

Time: 00:05.192
Memory: 60.00 MB

OK (70 tests, 295 assertions)
```

Data da validação: 09/12/2026.

### Indicadores de qualidade

| Indicador | Resultado |
|---|---:|
| Testes automatizados | 70 |
| Assertions | 295 |
| Falhas | 0 |
| Erros | 0 |
| Aprovação da suíte | 100% |
| Cenários manuais de RBAC aprovados | 15/15 |
| Cenários automatizados de RBAC aprovados | 18/18 |

A aprovação dos testes representa os cenários
verificados, não uma garantia de ausência de
vulnerabilidades ou cobertura integral do código.

### Isolamento do banco de testes

Os testes utilizam SQLite em memória, evitando
a utilização do PostgreSQL de desenvolvimento
nas operações da conexão padrão.

O ambiente possui verificações preventivas
no TestCase para bloquear configurações
incompatíveis com o banco isolado.

### Executar os testes

```bash
php artisan config:clear
php vendor/bin/phpunit --filter DatabaseIsolationTest
php vendor/bin/phpunit
```

### Executar em ordem aleatória

```bash
php vendor/bin/phpunit --order-by=random
```

A execução aleatória também foi validada na
suíte inicial de 66 testes e 268 assertions.

---

## ⚙️ Instalação

### 1. Pré-requisitos

- PHP compatível com as dependências do projeto.
- Composer.
- PostgreSQL.
- Git.
- Extensão pdo_pgsql.
- Extensões pdo_sqlite e sqlite3 para testes.

### 2. Clonar o repositório

```bash
git clone https://github.com/caiomarcellino11/navalha-classica.git
cd navalha-classica
git switch backend
```

O repositório é colaborativo e pode exigir
permissão de acesso.

### 3. Instalar as dependências

```bash
composer install
```

### 4. Configurar o ambiente

Em uma instalação nova, utilizando PowerShell:

```powershell
Copy-Item .env.example .env
```

Configure o PostgreSQL no arquivo .env:

```dotenv
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=navalha_classica
DB_USERNAME=seu_usuario
DB_PASSWORD=sua_senha
```

Os valores devem corresponder ao ambiente
de desenvolvimento utilizado.

Nunca publique credenciais reais no GitHub.

### 5. Gerar a chave da aplicação

Somente em uma instalação nova:

```bash
php artisan key:generate
```

### 6. Executar as migrations

```bash
php artisan migrate
```

A criação de uma massa completa de dados
com Seeders será finalizada posteriormente.

Para acessar rotas autenticadas, será necessário
possuir um usuário previamente provisionado
de maneira autorizada.

### 7. Iniciar o servidor

```bash
php artisan serve
```

Endereço padrão:

```text
http://127.0.0.1:8000
```

---

## 🌳 Versionamento

O desenvolvimento utiliza branches separadas
para organizar o trabalho colaborativo.

| Branch | Finalidade |
|---|---|
| main | Versão principal do projeto |
| backend | Desenvolvimento do Back-End |

### Convenção de commits

| Prefixo | Finalidade |
|---|---|
| feat | Nova funcionalidade |
| fix | Correção de problemas |
| test | Testes automatizados |
| docs | Documentação |
| refactor | Refatoração |
| chore | Configurações e manutenção |

As alterações serão integradas à branch principal
após revisão e validação.

---

## 📋 Requisitos acadêmicos

O desenvolvimento segue os três pilares
obrigatórios do Projeto Integrador Final:

1. Cadastro da entidade principal.
2. Catálogo de produtos e serviços.
3. Módulo de agendamentos.

Além dos pilares, estão previstos:

- Migrations, Seeders e Factories.
- Relacionamentos Eloquent.
- Eager Loading.
- Resource Controllers.
- Form Requests.
- API Resources.
- Layout mestre Blade.
- Segurança OWASP.
- Autenticação com Sanctum.
- Coleção de requisições Postman ou Insomnia.
- Documentação e defesa técnica.

O projeto encontra-se em desenvolvimento
e ainda não atende integralmente ao escopo final.

---

## 📈 Roadmap

### Fase 1 — Estrutura inicial

- [x] Configuração do Laravel.
- [x] Configuração do PostgreSQL.
- [x] Versionamento Git.
- [x] CRUD básico de clientes.
- [x] Autenticação com Sanctum.
- [x] Controle de permissões.

### Fase 2 — Testes e segurança

- [x] Isolamento dos testes.
- [x] Testes de autenticação.
- [x] Testes de tokens.
- [x] Testes de CRUD.
- [x] Testes de validação.
- [x] Testes de autorização.
- [x] Testes de tratamento de erros HTTP.
- [x] Testes de Rate Limiting.
- [x] Proteção contra enumeração de usuários.
- [x] Testes de elevação de privilégios.
- [ ] Tratamento seguro de erros internos.
- [ ] Segurança do PostgreSQL.
- [ ] Auditoria de dependências.
- [ ] Revisão final desta fase.

### Fase 3 — Funcionalidades obrigatórias

- [ ] Paginação e busca de clientes.
- [ ] API Resources.
- [ ] Catálogo de produtos e serviços.
- [ ] Controle de estoque.
- [ ] Gerenciamento de barbeiros.
- [ ] Agendamentos.
- [ ] Cálculo automático de valores.
- [ ] Prevenção de conflitos de horários.
- [ ] Relacionamentos e Eager Loading.
- [ ] Seeders e Factories dos módulos.

### Fase 4 — Integração e entrega

- [ ] Integração com Blade.
- [ ] Coleção Postman ou Insomnia.
- [ ] Validação dos critérios do professor.
- [ ] Testes finais de regressão.
- [ ] Documentação definitiva.
- [ ] Defesa técnica.
- [ ] Integração com a branch main.

---

<div align="center">

### Navalha Clássica 💈

Desenvolvido como Projeto Integrador Final do SENAI-SP.

Segurança • Qualidade • Aprendizado • Organização

**Em desenvolvimento — Dezembro de 2026**

</div>