# SGPM-UGS · Sistema de Gestão do Posto Médico

Projecto de Engenharia de Software da Universidade Gregório Semedo (UGS).
Sistema web para gerir o posto médico: pacientes, consultas, medicamentos e relatórios.

| | |
|---|---|
| **Curso** | Licenciatura em Engenharia Informática, 3.º ano |
| **Modelo de desenvolvimento** | Cascata, de 30/11/2026 a 31/01/2027 |
| **Tech Lead** | Braga Dos Santos |
| **Scrum Master** | Edna Bamba |
| **Gestor de Projecto** | Sidney Octávio |

## Stack

- **Backend:** Laravel (PHP)
- **Frontend:** HTML5, CSS, JavaScript, Bootstrap
- **Base de dados:** MySQL

## Pré-requisitos

- PHP 8.2 ou superior, com as extensões `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`
- Composer 2
- Node.js 20 LTS e npm
- MySQL 8 (ou XAMPP / Laragon, que já incluem o MySQL)
- Git

## Instalação

```bash
# 1. Clonar o repositório
git clone git@github.com:ORGANIZACAO/sgpm-ugs.git
cd sgpm-ugs

# 2. Instalar as dependências
composer install
npm install

# 3. Criar o ficheiro de configuração
cp .env.example .env
php artisan key:generate

# 4. Criar a base de dados sgpm_ugs no MySQL e preencher o .env (DB_*)

# 5. Criar as tabelas e os dados de teste
php artisan migrate --seed

# 6. Arrancar o servidor
php artisan serve
```

Abre `http://127.0.0.1:8000` no navegador.

## Estrutura do repositório

```
sgpm-ugs/
├── app/            # Lógica da aplicação (Models, Controllers, Services)
├── database/       # Migrations, seeders e factories
├── public/         # Ficheiros públicos (CSS, JS, imagens)
├── resources/      # Vistas Blade
├── routes/         # Rotas web e API
├── tests/          # Testes automáticos
├── docs/           # Documentação do projecto (modelos, actas, diagramas)
├── .github/        # Modelo de Pull Request e regras de contribuição
├── CONTRIBUTING.md # Regras de branches, commits e Pull Requests
└── README.md
```

## Como colaborar

Antes de escrever código, lê o **[CONTRIBUTING.md](CONTRIBUTING.md)**. Resumo:

1. Nunca fazes push directo para a `main`.
2. Cria uma branch com o nome `tipo/numero-descricao`, por exemplo `feat/12-ecra-login`.
3. Faz commits no formato `tipo(escopo): descrição`.
4. Abre um Pull Request usando o modelo que aparece automaticamente.
5. Pede revisão a outro membro. O Tech Lead aprova as entregas maiores.

## Testes

```bash
php artisan test
```

## Documentação

Os documentos do projecto estão na pasta `docs/`: Regras e Metodologia, Arquitectura e Stack, Modelo de Acta e o Cronograma.

## Licença

Projecto académico. Uso restrito à equipa e à UGS.
