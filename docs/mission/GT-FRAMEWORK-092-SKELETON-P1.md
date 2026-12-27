# GT-FRAMEWORK-092-SKELETON-P1: primeira versão funcional do Skeleton

> **Retomada**
> Skeleton funcional em `main`, SHA de código `c5cdbaf`, CI 14/14; integração provada sobre o código local do Framework P1 da Capivara (`FrameworkPreset`).
> Decisões fechadas: bibliotecas publicadas como dependências diretas; `composer.lock` distribuído; `Composition` é o ponto de troca pelo Framework.
> Bloqueio: `gouveatech/framework` não tem versão instalável, por isso o `composer.json` ainda não o exige.
> Próximo passo: auditoria independente P2 do Skeleton; adotar `FrameworkPreset` quando o Framework for publicado.

## Resultado

**CANDIDATO P1.** A aprovação depende da auditoria independente P2. Não houve tag, Release, Packagist nem deploy.

## Arquitetura

`public/index.php` → `FrontController` → `bootstrap/app.php` → `WebApplication` (configuração, logs, views, erros e
cabeçalhos) → `Composition` (Core + HTTP) → `HttpKernel` publicado. Não há kernel, router, container nem renderizador
próprios. Detalhes em [ARCHITECTURE.md](../ARCHITECTURE.md) e [THREAT-MODEL.md](../THREAT-MODEL.md).

## Arquivos criados

| Área | Conteúdo |
|---|---|
| `app/Bootstrap/` | `FrontController`, `WebApplication`, `Composition`, `Settings`, `EnvironmentLoader`, `EnvironmentMap`, `LogFactory`, `BootstrapException` |
| `app/Http/`, `app/Services/`, `app/Providers/` | `HomeController`, `HealthController`, `SecurityHeadersMiddleware`, `HealthCheck`, `AppServiceProvider` |
| `bootstrap/`, `config/`, `routes/`, `resources/views/` | Montagem, variáveis aceitas, provedores, três arquivos de configuração, rotas, layout e páginas |
| `public/`, `.htaccess`, `.env.example` | Entrada única, CSS, regras do Apache e exemplo de ambiente |
| `storage/logs/`, `database/migrations/` | Logs; destino usado por Persistence e Generators, ambos opcionais |
| `tests/` | 66 testes (65 no PHP 8.1) |
| `scripts/` | Lint e criação do `.env`, distribuídos com o projeto |
| `tools/`, `.github/`, `docs/` | Manutenção deste repositório; não vão para o projeto criado |

## APIs e dependências

- Execução: Core 0.1.0, HTTP 0.1.0, Logging 0.1.0, MVC 0.1.0, Security 0.1.1, `nyholm/psr7` 1.8.3 e interfaces PSR.
- Desenvolvimento: Testing 0.1.0, PHPUnit 10.5.67, PHPStan 2.4.1. Nenhuma dependência comercial.

## Testes

| Verificação | Ambiente | Resultado |
|---|---|---|
| `composer validate --strict`, lint, PHPStan máximo sem baseline, `composer audit` | Local 8.5 e CI | Aprovado |
| PHPUnit | Local 8.5.13 | 66 testes, 192 asserções |
| PHPUnit | Local 8.1.25 | 65 testes, 189 asserções |
| PHPUnit | Local 8.2.30, 8.3.30 e 8.4.20 | Aprovado na versão inicial (65 testes); a versão final foi coberta pela CI |
| `.htaccess` com a raiz correta e com a raiz errada | Apache 2.4.58 local (temporário) e Apache da imagem `php:8.5-apache` na CI | Aprovado |
| Consumidor limpo | Local e nos 10 jobs da matriz | Aprovado |
| Tutorial do README | Projeto criado do GitHub público | Página nova servida; `composer check` aprovado |

Não testado: o exemplo de nginx do README, PHP-FPM e o canal `stderr` sob FPM.

## CI

Execução 6, [52134749683](https://github.com/gouveatech/skeleton/actions/runs/52134749683), SHA
`c5cdbaf14a55394693147961b6452a3f77e95482`: **14 de 14 jobs aprovados**. São PHP 8.1 a 8.5 em Ubuntu e Windows (10),
dependências mais novas em 8.1 e 8.5 (2), regras do Apache (1) e Code Audit com metadados Git (1).

As execuções 1 a 4 falharam só no PHP 8.1, por duas causas: o PHPStan estourava o limite padrão de 128 MB (corrigido) e a
limitação do PHP 8.1.34 descrita abaixo.

## Consumidor limpo

`tools/consumer-check.php` empacota o commit, executa o `composer create-project` real com `COMPOSER_HOME` vazio e confere:
`.env` criado, arquivos internos ausentes, `composer.lock` idêntico ao versionado, nenhum caminho pessoal, validação,
lint, testes e PHPStan no projeto criado. Depois instala em modo de produção, sem `.env`, e faz requisições reais: `/`,
`/health` e CSS respondem; configuração, fontes, `.env.example` e logs não são servidos.

## Integração com o Framework

- O código da missão 090 da Capivara surgiu durante esta missão e ainda não tinha commit (HEAD `0874ff1` com alterações locais).
- `tools/framework-check.php --framework=../framework` criou uma cópia descartável do Skeleton, trocou `Composition` pela
  versão com `FrameworkPreset::create()` e aprovou lint, 66 testes e PHPStan. O repositório dela ficou idêntico antes e depois.
- Estado testado (SHA-256): `composer.json` `567ac5d6…`, `FrameworkApplication.php` `7a1534a6…`, `FrameworkPreset.php` `73e1d7aa…`.
- Isto prova a compatibilidade com aquele estado, não com uma versão publicada. Repetir quando ele for commitado e publicado.

## Defeitos encontrados e corrigidos

1. Os controllers recebiam uma configuração vazia: o Core não registra o `ConfigRepository` e o autowiring criava outro.
2. Depois de um erro fatal, a resposta 500 saía sem corpo, porque `http_response_code()` já não tinha efeito.
3. `/health` exigia escrita em `storage/`, e não só em `storage/logs/`.
4. O PHPStan estourava 128 MB no PHP 8.1, o que atingiria também os projetos criados.
5. A primeira `framework-check` supunha que o Framework traria MVC, Logging e Security; ele os deixa opcionais.

## Limitações

- **`gouveatech/framework` sem versão instalável:** o `composer.json` não o exige.
- **PHP 8.1.34, servidor embutido:** o processo termina quando qualquer script esgota a memória, inclusive um de uma linha com
  `php -n` (comprovado na execução 4). O caso de memória do teste é declarado a partir do PHP 8.2; o de erro fatal de
  compilação roda em todas as versões.
- A aplicação precisa ficar na raiz do host; subdiretório não é suportado.

## Commits

`d0adb68`, `c84a03a`, `ae73d2f`, `542cc4a`, `3a9e345`, `b282cdf`, `f436775`, `e805e49` (diagnóstico temporário, removido no
seguinte), `b3538b4` e `c5cdbaf` (SHA final de código). Depois dele há só este relatório.

## Auditoria

GouveaTech Code Audit 1.1.0: 0 achados em `scan` e em `git-meta`, localmente e na CI. Autoria única, sem coautoria.
