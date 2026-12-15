
<div align="center">

# 💈 Navalha Clássica

### Sistema de Gestão para Barbearia e Estética Masculina

### 🌐 Demonstração online

[![Acessar sistema](https://img.shields.io/badge/Acessar-Sistema_Online-22C55E?style=for-the-badge&logo=render&logoColor=white)](https://navalha-classica.onrender.com/)

A aplicação está publicada no Render, utilizando Docker,
PHP 8.3, Laravel 13 e PostgreSQL hospedado no Neon.

Os dados disponíveis são fictícios e destinados à demonstração acadêmica.


![PHP](https://img.shields.io/badge/PHP-8.3+-777BB4?style=for-the-badge&logo=php&logoColor=white)
![Laravel](https://img.shields.io/badge/Laravel-13-FF2D20?style=for-the-badge&logo=laravel&logoColor=white)
![PostgreSQL](https://img.shields.io/badge/PostgreSQL-4169E1?style=for-the-badge&logo=postgresql&logoColor=white)
![TailwindCSS](https://img.shields.io/badge/Tailwind_CSS-06B6D4?style=for-the-badge&logo=tailwindcss&logoColor=white)
![Postman](https://img.shields.io/badge/Postman-FF6C37?style=for-the-badge&logo=postman&logoColor=white)

![Tests](https://img.shields.io/badge/Testes-450%20aprovados-success)
![Assertions](https://img.shields.io/badge/Assertions-2595-success)
![Postman](https://img.shields.io/badge/Postman-42%2F42-success)
![Status](https://img.shields.io/badge/Status-Implementação%20concluída-success)

**Projeto Integrador Final — SENAI-SP**

[Sobre](#sobre-o-projeto) •
[Funcionalidades](#funcionalidades) •
[Arquitetura](#arquitetura) •
[Instalação](#instalação) •
[API](#api-restful) •
[Testes](#testes-e-qualidade)

</div>

---

## Sobre o projeto

O Navalha Clássica é um sistema de gestão desenvolvido para centralizar o cadastro de clientes, o catálogo de produtos e serviços e o gerenciamento de agendamentos de uma barbearia.

A aplicação busca solucionar problemas como filas desorganizadas, conflitos de horários, falta de controle de estoque e dificuldade para identificar as preferências dos clientes.

O sistema disponibiliza uma interface Web responsiva e uma API RESTful autenticada, compartilhando regras de negócio e validações entre os dois ambientes.

## Contexto acadêmico

| Informação | Descrição |
|---|---|
| Instituição | SENAI-SP |
| Curso | Técnico em Desenvolvimento de Sistemas |
| Unidade curricular | Programação Back-End |
| Professor | Diogo Barbosa |
| Grupo | G11 |
| Cenário | 04 — Barbearia e Estética Masculina |
| Projeto | Projeto Integrador Final |

### Equipe

| Integrante | Responsabilidade principal |
|---|---|
| Caio Martins | Desenvolvimento Back-End |
| Beatriz | Desenvolvimento Front-End |

---

## Funcionalidades

### Pilar 1 — Gerenciamento de clientes

- Cadastro, consulta, atualização e exclusão.
- Busca por nome ou identificador.
- Listagem paginada.
- Validação de telefone e e-mail únicos.
- Validação de data de nascimento.
- Registro de observações e preferências.
- Proteção contra exclusão de clientes vinculados a agendamentos.

### Pilar 2 — Catálogo de produtos e serviços

- Cadastro e gerenciamento de produtos e serviços.
- Organização por categorias.
- Filtros por tipo, categoria e status.
- Busca por nome.
- Ordenação por preço.
- Controle de estoque de produtos.
- Controle de duração dos serviços.
- Identificação de disponibilidade.
- Proteção do histórico de itens utilizados em agendamentos.

### Pilar 3 — Gerenciamento de agendamentos

- Vinculação entre clientes, barbeiros, produtos e serviços.
- Seleção de múltiplos itens.
- Cálculo automático do valor total.
- Cálculo automático da duração.
- Prevenção de conflitos de horário.
- Bloqueio de datas retroativas.
- Reserva automática de estoque.
- Devolução de estoque em cancelamentos.
- Controle de status e histórico.
- Filtros e paginação.

### Painel administrativo

- Indicadores de agendamentos.
- Visualização dos próximos atendimentos.
- Indicadores de clientes e catálogo conforme o perfil.
- Navegação responsiva.
- Controle de acesso por perfil.
- Página institucional e autenticação Web.

---

## Tecnologias

| Tecnologia | Finalidade |
|---|---|
| PHP | Linguagem de programação |
| Laravel 13 | Framework da aplicação |
| Laravel Sanctum | Autenticação da API |
| PostgreSQL | Banco de dados principal |
| SQLite | Banco isolado para testes |
| Eloquent ORM | Persistência e relacionamentos |
| Blade | Templates da interface Web |
| Tailwind CSS | Estilização responsiva |
| JavaScript | Interatividade dos formulários |
| Vite | Compilação dos recursos Front-End |
| Composer | Dependências PHP |
| NPM | Dependências Front-End |
| PHPUnit | Testes automatizados |
| Postman | Validação da API RESTful |
| Git e GitHub | Versionamento e colaboração |

### Ambiente validado

| Componente | Versão |
|---|---|
| PHP utilizado nos testes | 8.5.9 |
| Plataforma-alvo do Composer | 8.3.0 |
| Laravel | 13.46.0 |
| PostgreSQL | 18.x |
| PHPUnit | 12.5.45 |
| Composer | 2.11.0 |
| Node.js | 26.13.0 |
| NPM | 11.20.0 |
| Vite | 8.4.3 |

As dependências foram ajustadas para respeitar a plataforma PHP 8.3 exigida no projeto acadêmico.

A compatibilidade das dependências foi verificada pelo Composer. A suíte de testes foi executada no PHP 8.5.9, não diretamente no PHP 8.3.

---

## Arquitetura

A aplicação utiliza o padrão MVC, separando apresentação, validação, persistência e regras de negócio.

```mermaid
flowchart TD
    A["Interface Web / Blade"] --> B["Rotas Web"]
    C["Cliente HTTP / Postman"] --> D["Rotas API"]
    B --> E["Middlewares"]
    D --> E
    E --> F["Form Requests"]
    F --> G["Controllers"]
    G --> H["Services"]
    G --> I["Models / Eloquent"]
    H --> I
    I --> J[("PostgreSQL")]
    G --> K["Views Blade"]
    G --> L["API Resources / JSON"]
```

### Organização de responsabilidades

| Camada | Responsabilidade |
|---|---|
| Routes | Definição dos endpoints |
| Middleware | Autenticação e autorização |
| Form Requests | Validação das entradas |
| Controllers | Coordenação das requisições |
| Services | Regras de negócio complexas |
| Models | Persistência e relacionamentos |
| API Resources | Padronização das respostas JSON |
| Blade | Apresentação da interface |
| Migrations | Versionamento do banco |
| Factories | Geração de registros para testes |
| Seeders | Massa inicial de demonstração |
| Tests | Validação automatizada |

### Estrutura do projeto

```text
navalha-classica/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Web/
│   │   │   ├── AgendamentoController.php
│   │   │   ├── AuthController.php
│   │   │   ├── CatalogoController.php
│   │   │   └── ClienteController.php
│   │   ├── Middleware/
│   │   ├── Requests/
│   │   │   └── Web/
│   │   └── Resources/
│   ├── Models/
│   ├── Providers/
│   └── Services/
├── bootstrap/
├── config/
├── database/
│   ├── factories/
│   ├── migrations/
│   └── seeders/
├── docs/
│   └── postman/
├── public/
├── resources/
│   ├── css/
│   ├── js/
│   └── views/
│       ├── components/
│       ├── layouts/
│       └── web/
│           ├── agendamentos/
│           ├── auth/
│           ├── catalogo/
│           ├── clientes/
│           └── publico/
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
├── composer.lock
├── package.json
├── package-lock.json
├── phpunit.xml
└── README.md
```

---

## Banco de dados

O PostgreSQL é utilizado como banco principal, com tabelas criadas por migrations e relacionamentos implementados por meio do Eloquent ORM.

### Entidades principais

| Tabela | Responsabilidade |
|---|---|
| users | Usuários e perfis |
| clientes | Cadastro de clientes |
| catalogo_itens | Produtos e serviços |
| agendamentos | Registro dos atendimentos |
| agendamento_itens | Itens vinculados aos atendimentos |
| personal_access_tokens | Tokens de autenticação |
| sessions | Sessões Web |
| cache | Armazenamento de cache |
| jobs | Processamento de filas |

### Modelo relacional simplificado

```mermaid
erDiagram
    CLIENTES ||--o{ AGENDAMENTOS : possui
    USERS ||--o{ AGENDAMENTOS : atende
    AGENDAMENTOS ||--|{ AGENDAMENTO_ITENS : contem
    CATALOGO_ITENS ||--o{ AGENDAMENTO_ITENS : referencia

    CLIENTES {
        bigint id PK
        string nome
        string telefone UK
        string email UK
        date data_nascimento
        text observacoes
    }

    USERS {
        bigint id PK
        string name
        string email UK
        string role
    }

    CATALOGO_ITENS {
        bigint id PK
        string nome
        text descricao
        string tipo
        string categoria
        decimal preco
        string status
        int estoque
        int duracao_minutos
    }

    AGENDAMENTOS {
        bigint id PK
        bigint cliente_id FK
        bigint barbeiro_id FK
        datetime inicio
        datetime fim
        decimal valor_total
        string status
        text observacoes
    }

    AGENDAMENTO_ITENS {
        bigint id PK
        bigint agendamento_id FK
        bigint item_catalogo_id FK
        int quantidade
        decimal subtotal
    }
```

O diagrama apresenta os campos essenciais. As migrations constituem a definição completa da estrutura.

### Integridade e desempenho

- Chaves estrangeiras.
- Restrições de unicidade.
- Índices para consultas e filtros.
- Restrições de integridade.
- Relacionamentos Eloquent.
- Eager Loading com `with()`.
- Paginação das listagens.
- Transações e bloqueios de registros em operações críticas.

---

## Regras de negócio

### Clientes

- Telefone com DDD e 10 ou 11 dígitos.
- Telefone e e-mail únicos.
- Data de nascimento não pode ser futura.
- Observações limitadas a 2.000 caracteres.
- Clientes vinculados a atendimentos não podem ser excluídos.

### Produtos e serviços

- Preço obrigatoriamente positivo.
- Produtos possuem estoque.
- Serviços possuem duração.
- Duração individual entre 1 e 720 minutos.
- Produtos não podem possuir duração.
- Serviços não podem possuir estoque.
- Itens inativos não podem integrar novos agendamentos.
- Alterações no catálogo não modificam os valores históricos dos atendimentos.

### Agendamentos

- Todo agendamento precisa possuir pelo menos um serviço.
- É possível adicionar produtos ao atendimento.
- Cada agendamento pode possuir até 20 itens distintos.
- A quantidade por item está limitada a 100 unidades.
- A duração total não pode ultrapassar 720 minutos.
- O valor total e o horário final são calculados pelo servidor.
- Não são permitidos horários retroativos.
- Agendamentos ativos não podem se sobrepor para o mesmo barbeiro.
- O barbeiro é considerado o recurso de atendimento, assumindo uma cadeira por profissional.
- Produtos são reservados no momento do cadastro.
- O cancelamento devolve os produtos ao estoque.
- A conclusão somente é permitida após o horário final.
- Agendamentos cancelados ou concluídos possuem status terminal.
- Os horários são persistidos em UTC e apresentados considerando o horário de São Paulo.

### Fluxo de status

```mermaid
stateDiagram-v2
    [*] --> Pendente
    Pendente --> Confirmado
    Pendente --> Cancelado
    Confirmado --> Concluido
    Confirmado --> Cancelado
    Concluido --> [*]
    Cancelado --> [*]
```

### Exemplo de cálculo

| Item | Quantidade | Valor unitário | Subtotal |
|---|---:|---:|---:|
| Corte masculino | 1 | R$ 40,00 | R$ 40,00 |
| Produto | 2 | R$ 25,00 | R$ 50,00 |
| **Total** | | | **R$ 90,00** |

O cálculo monetário utiliza valores em centavos durante o processamento, evitando imprecisões de ponto flutuante.

---

## Segurança

O sistema aplica mecanismos de segurança do Laravel e controles adicionais de acordo com as necessidades do projeto.

### Autenticação Web

- Senhas armazenadas com hash BCrypt.
- Autenticação por sessão.
- Renovação do identificador de sessão após login.
- Invalidação da sessão no logout.
- Regeneração do token CSRF.
- Proteção contra cache de páginas autenticadas.

### Autenticação API

- Laravel Sanctum.
- Bearer Tokens.
- Tokens armazenados por hash.
- Expiração individual em oito horas.
- Revogação do token utilizado no logout.
- Respostas genéricas para credenciais incorretas.

### Rate Limiting

| Critério | Limite |
|---|---|
| Endereço IP | 5 requisições de login por minuto |
| Conta | 10 requisições de login por minuto |

Os limites são compartilhados entre os logins Web e API.

### Controle de acesso — RBAC

| Operação | Admin | Recepção | Barbeiro |
|---|:---:|:---:|:---:|
| Acessar painel | ✅ | ✅ | ✅ |
| Consultar clientes | ✅ | ✅ | ❌ |
| Cadastrar clientes | ✅ | ✅ | ❌ |
| Atualizar clientes | ✅ | ✅ | ❌ |
| Excluir clientes | ✅ | ❌ | ❌ |
| Consultar catálogo | ✅ | ✅ | ✅ |
| Gerenciar catálogo | ✅ | ❌ | ❌ |
| Consultar agendamentos | Todos | Todos | Próprios |
| Criar agendamentos | ✅ | ✅ | ❌ |
| Alterar status | ✅ | ✅ | ❌ |
| Cancelar agendamentos | ✅ | ✅ | ❌ |

### Outras proteções

- Form Requests com mensagens em português.
- Proteção CSRF nos formulários.
- Escapamento de conteúdo contra XSS.
- Consultas parametrizadas pelo Eloquent e Query Builder.
- Proteção contra atribuição em massa.
- API Resources com campos explicitamente permitidos.
- Tratamento seguro de exceções.
- Configurações sensíveis isoladas no `.env`.
- Transações para preservar a consistência dos dados.
- Auditoria de dependências PHP e JavaScript.

Esses controles reduzem riscos conhecidos, mas não constituem garantia absoluta de segurança.

---

## Instalação

### Pré-requisitos

- PHP 8.3 ou superior, compatível com as dependências.
- Composer.
- PostgreSQL 16 ou superior.
- Node.js compatível com o Vite instalado.
- NPM.
- Git.
- Extensões PHP exigidas pelo Composer.
- Extensão `pdo_pgsql`.
- Extensões `pdo_sqlite` e `sqlite3` para testes.

### 1. Clonar o repositório

```bash
git clone https://github.com/caiomarcellino11/navalha-classica.git
cd navalha-classica
```

Durante a revisão da integração, a versão completa está na branch `integracao-blade`. Após a integração definitiva, utilize a branch principal.

### 2. Instalar as dependências

```bash
composer install
npm ci
```

No PowerShell, caso seja necessário:

```powershell
npm.cmd ci
```

### 3. Configurar o ambiente

Para uma instalação nova no Windows:

```powershell
Copy-Item .env.example .env
```

Linux ou macOS:

```bash
cp .env.example .env
```

Crie um banco PostgreSQL dedicado e configure as credenciais no `.env`.

```dotenv
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=navalha_classica
DB_USERNAME=seu_usuario
DB_PASSWORD=sua_senha
```

Utilize os dados correspondentes ao seu ambiente.

Nunca versione o arquivo `.env` ou credenciais reais.

### 4. Gerar a chave da aplicação

Somente em uma instalação nova:

```bash
php artisan key:generate
php artisan config:clear
```

### 5. Criar as tabelas e dados iniciais

Em um banco novo e vazio de desenvolvimento:

```bash
php artisan migrate --seed
```

Para recriar completamente um banco descartável:

```bash
php artisan migrate:fresh --seed
```

> Atenção: `migrate:fresh` exclui as tabelas existentes. Utilize somente em bancos descartáveis de desenvolvimento, nunca em produção.

Os seeders geram registros fictícios e são protegidos contra execução em produção ou em bancos de negócio já populados.

### 6. Configurar o acesso de demonstração

Os usuários gerados pelos seeders possuem senhas aleatórias.

| Usuário | Perfil |
|---|---|
| admin@navalha.example | Administrador |
| recepcao@navalha.example | Recepcionista |
| rafael@navalha.example | Barbeiro |
| lucas@navalha.example | Barbeiro |
| gabriel@navalha.example | Barbeiro |

Para definir uma senha de demonstração, utilize um terminal autorizado, exclusivamente no ambiente local.

Exemplo em PowerShell:

```powershell
$segredo = Read-Host "Senha de demonstracao" -AsSecureString

$env:DEMO_PASSWORD = [System.Net.NetworkCredential]::new(
    "",
    $segredo
).Password

try {
    php artisan tinker --execute='if (app()->environment("local")) { \App\Models\User::where("email", "admin@navalha.example")->firstOrFail()->forceFill(["password" => \Illuminate\Support\Facades\Hash::make(getenv("DEMO_PASSWORD"))])->save(); }'
} finally {
    Remove-Item Env:DEMO_PASSWORD -ErrorAction SilentlyContinue
    Remove-Variable segredo -ErrorAction SilentlyContinue
}
```

Repita para os demais usuários, alterando o e-mail conforme necessário.

Não utilize senhas pessoais ou publique credenciais de demonstração.

### 7. Compilar o Front-End

```bash
npm run build
```

### 8. Iniciar o servidor

```bash
php artisan serve
```

Acesse:

- Página inicial: http://127.0.0.1:8000
- Login: http://127.0.0.1:8000/login
- Painel: http://127.0.0.1:8000/painel

Para desenvolvimento com atualização dos recursos Front-End:

```bash
npm run dev
```

---

## API RESTful

A aplicação disponibiliza 18 definições de rotas API e 25 definições de rotas Web, totalizando 43 rotas próprias.

### URL base

```text
http://127.0.0.1:8000/api
```

### Autenticação

| Método | Endpoint | Acesso |
|---|---|---|
| POST | `/api/login` | Público |
| GET | `/api/user` | Autenticado |
| POST | `/api/logout` | Autenticado |

### Clientes

| Método | Endpoint | Permissão |
|---|---|---|
| GET | `/api/clientes` | Admin e recepção |
| POST | `/api/clientes` | Admin e recepção |
| GET | `/api/clientes/{id}` | Admin e recepção |
| PUT/PATCH | `/api/clientes/{id}` | Admin e recepção |
| DELETE | `/api/clientes/{id}` | Admin |

Parâmetros de listagem:

- `busca`
- `page`
- `per_page`

### Catálogo

| Método | Endpoint | Permissão |
|---|---|---|
| GET | `/api/catalogo` | Autenticado |
| POST | `/api/catalogo` | Admin |
| GET | `/api/catalogo/{id}` | Autenticado |
| PUT/PATCH | `/api/catalogo/{id}` | Admin |
| DELETE | `/api/catalogo/{id}` | Admin |

Parâmetros de listagem:

- `busca`
- `tipo`
- `categoria`
- `status`
- `ordenar_preco`
- `page`
- `per_page`

### Agendamentos

| Método | Endpoint | Permissão |
|---|---|---|
| GET | `/api/agendamentos` | Autenticado |
| POST | `/api/agendamentos` | Admin e recepção |
| GET | `/api/agendamentos/{id}` | Autenticado |
| PATCH | `/api/agendamentos/{id}/status` | Admin e recepção |
| DELETE | `/api/agendamentos/{id}` | Admin e recepção |

O perfil barbeiro possui acesso somente aos próprios agendamentos.

Parâmetros de listagem:

- `cliente_id`
- `barbeiro_id`
- `status`
- `data_inicio`
- `data_fim`
- `ordenar_horario`
- `page`
- `per_page`

### Cabeçalhos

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
    "observacoes": "Preferência por corte degradê."
}
```

### Exemplo de cadastro de produto

```json
{
    "nome": "Pomada modeladora",
    "descricao": "Produto para finalização.",
    "tipo": "produto",
    "categoria": "Finalizadores",
    "preco": "25.00",
    "status": "ativo",
    "estoque": 10,
    "duracao_minutos": null
}
```

### Exemplo de cadastro de agendamento

```json
{
    "cliente_id": 1,
    "barbeiro_id": 3,
    "inicio": "2027-01-20T14:00:00-03:00",
    "observacoes": "Atendimento de demonstração.",
    "itens": [
        {
            "item_catalogo_id": 6,
            "quantidade": 1
        },
        {
            "item_catalogo_id": 1,
            "quantidade": 2
        }
    ]
}
```

Utilize identificadores existentes e um horário futuro disponível.

O cliente da API não deve enviar `valor_total`, `fim` ou `status` durante a criação. Esses campos são controlados pelo servidor.

### Alteração de status

```json
{
    "status": "confirmado"
}
```

### Códigos HTTP

| Código | Significado |
|---|---|
| 200 | Operação concluída |
| 201 | Recurso criado |
| 401 | Não autenticado |
| 403 | Operação proibida |
| 404 | Recurso não encontrado |
| 405 | Método não permitido |
| 409 | Conflito de integridade |
| 419 | Falha de proteção CSRF na Web |
| 422 | Dados inválidos ou regra de negócio violada |
| 429 | Limite de requisições atingido |
| 500 | Erro interno |

Para consultar todas as rotas:

```bash
php artisan route:list --except-vendor
```

---

## Postman

A coleção oficial do projeto está disponível no diretório `docs/postman`.

### Arquivos

- [Coleção Navalha Clássica](docs/postman/Navalha-Classica.postman_collection.json)
- [Ambiente Local](docs/postman/Local.postman_environment.json)

### Como utilizar

1. Importe os dois arquivos no Postman.
2. Selecione o ambiente Navalha Clássica — Local.
3. Configure `base_url` com o endereço do servidor.
4. Preencha as senhas dos usuários de demonstração.
5. Execute as pastas na ordem apresentada.
6. Finalize executando as requisições de logout.

A coleção utiliza variáveis para armazenar tokens e identificadores necessários aos testes.

Utilize um banco separado de demonstração, pois as requisições criam, atualizam e excluem registros.

### Resultados da validação manual

| Módulo | Requisições | Resultado |
|---|---:|---|
| Autenticação | 4 | ✅ |
| Clientes | 7 | ✅ |
| Catálogo | 8 | ✅ |
| Agendamentos | 11 | ✅ |
| Validações e permissões | 8 | ✅ |
| Encerrar autenticação | 4 | ✅ |
| **Total** | **42** | **42/42** |

As requisições apresentaram os códigos HTTP esperados, incluindo respostas de erro intencionais.

As senhas e os tokens não são preenchidos nos arquivos versionados.

---

## Testes e qualidade

O projeto utiliza PHPUnit para validar funcionalidades, segurança, integridade e regressões.

### Última regressão completa

```text
Tests:    450 passed (2595 assertions)
Duration: 39.74s
```

Data: 15/12/2026.

### Indicadores

| Indicador | Resultado |
|---|---:|
| Testes automatizados aprovados | 450 |
| Assertions | 2.595 |
| Falhas na suíte | 0 |
| Requisições Postman validadas | 42/42 |
| Rotas Web | 25 |
| Rotas API | 18 |
| Total de rotas próprias | 43 |
| Vulnerabilidades conhecidas no Composer Audit | 0 |
| Vulnerabilidades reportadas pelo NPM Audit | 0 |
| Build de produção | Aprovado |

### Cenários testados

- Autenticação e autorização.
- CRUD de clientes.
- CRUD de produtos e serviços.
- Agendamentos e relacionamentos.
- Validação de entradas.
- Paginação e filtros.
- Integridade referencial.
- Cálculos financeiros.
- Controle de estoque.
- Conflitos de horário.
- Transições de status.
- Expiração e revogação de tokens.
- Limitação de requisições.
- Proteção CSRF.
- Escapamento contra XSS.
- Segurança de sessões.
- Isolamento do banco.
- Consistência de factories e seeders.
- Tratamento seguro de erros.

### Executar os testes

```bash
php artisan config:clear
php artisan test --filter=DatabaseIsolationTest
php artisan test
```

A suíte utiliza SQLite em memória e possui verificações preventivas para evitar a utilização acidental do banco principal.

Os testes aprovados representam os cenários verificados, não uma medição de cobertura integral do código.

### Auditoria de dependências

```bash
composer validate --strict
composer audit
composer check-platform-reqs
npm audit
```

---

## Requisitos acadêmicos

| Requisito | Situação |
|---|---|
| Laravel e Composer PSR-4 | ✅ Implementado |
| Versionamento Git | ✅ Implementado |
| PostgreSQL | ✅ Implementado |
| Migrations | ✅ Implementado |
| Seeders e Factories | ✅ Implementado |
| Cadastro de clientes | ✅ Implementado |
| Catálogo de produtos e serviços | ✅ Implementado |
| Agendamentos | ✅ Implementado |
| Relacionamentos Eloquent | ✅ Implementado |
| Eager Loading | ✅ Implementado |
| Resource Controllers | ✅ Implementado |
| Layout mestre Blade | ✅ Implementado |
| Componentes reutilizáveis | ✅ Implementado |
| Form Requests | ✅ Implementado |
| Segurança OWASP | ✅ Controles aplicados |
| API Resources | ✅ Implementado |
| Laravel Sanctum | ✅ Implementado |
| Camada de Services | ✅ Implementado |
| Coleção Postman | ✅ Validada |
| Testes automatizados | ✅ Aprovados |
| Documentação técnica | ✅ Concluída |

---

## Publicação

A aplicação está preparada para a etapa de publicação em ambiente de hospedagem.

Para produção, devem ser configurados:

- `APP_ENV=production`.
- `APP_DEBUG=false`.
- Chave de aplicação exclusiva.
- Conexão PostgreSQL protegida.
- HTTPS.
- Cookies de sessão seguros.
- Compilação dos recursos Front-End.
- Credenciais armazenadas em variáveis de ambiente.

A publicação e a validação do ambiente online são realizadas separadamente da validação local.

---

## Versionamento

| Branch | Finalidade |
|---|---|
| main | Versão principal |
| backend | Desenvolvimento Back-End |
| integracao-blade | Integração e validação da aplicação Web |

O projeto utiliza commits organizados pelos prefixos `feat`, `fix`, `test`, `docs`, `refactor` e `chore`.

---

<div align="center">

## 💈 Navalha Clássica

Desenvolvido como Projeto Integrador Final do SENAI-SP.

**Grupo G11 — Caio Martins e Beatriz**

Segurança • Qualidade • Organização • Aprendizado

Dezembro de 2026

</div>
