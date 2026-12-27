# GT-FRAMEWORK-097-SKELETON-INTEGRATION-P2

> **Retomada.** Feito: auditoria P2 da integração, 6 achados corrigidos, CI 15/15 em `0432f82`, sem tag nem Release.
> Decisões: o Framework é verificado só como pacote publicado; o job do SHA `38cca45` foi removido.
> Bloqueio: nenhum. Próximo passo: P3/P4 do Skeleton, quando o proprietário autorizar.

- Agente: Claudinho. Data: 27/12/2026. Auditoria independente da missão 095 (Capivara).
- **Veredito: APROVADO.**

## SHAs e versões

| Item | SHA |
|---|---|
| Base anterior à integração | `52f73cbb749d06c65f8cb9b301088045107a681e` |
| Integração auditada (095) | `79c7a9a018d867884c57ab529afcffe8773cf7ba` |
| HEAD recebido | `90de15d8ecde6657261d02c5e97db46cfed7ef19` |
| SHA funcional desta missão | `0432f82d393c5da817620a996793dac4648de634` |
| `gouveatech/framework` v0.1.0 | `213df5ffc1c59cc8cd22a1539f2e3f8b3325800d` |

O HEAD remoto final é o commit que adiciona este relatório.

## Contratos examinados

`FrameworkPreset::create()`, `FrameworkApplication`, `Core\Application`, `HttpServiceProvider` e `HttpKernel` (código
instalado em `vendor/`), contra `WebApplication`, `FrontController`, `bootstrap/`, providers, middleware,
configuração, rotas e scripts. A integração segue o contrato público: um container por aplicação, `boot()` explícito,
kernel só em `RUNNING`, sem composição paralela e sem estado global.

## Sondas de ciclo de vida e isolamento

- Falha em `boot` de um provider: os providers cujo boot começou são encerrados em ordem reversa; a outra aplicação
  do mesmo processo continua respondendo.
- Falha em `register`, provider com id duplicado e provider que tenta trocar o `ConfigRepository`: a inicialização é
  recusada.
- Falha em `shutdown`: `ShutdownException`; o kernel fica indisponível e repetir o `shutdown()` não faz nada.
- Depois do `shutdown`: `handle()` é recusado. `handleGlobals()` falhava com outra exceção (achado 3).

## Achados e correções

| # | Achado | Gravidade | Correção | Regressão |
|---|---|---|---|---|
| 1 | O README prometia que o log do PHP diz qual nome está errado; o log trazia só a classe da exceção. `LOG_LEVEL` inválido nem gerava mensagem com o nome. | Média | O log inclui a mensagem das exceções feitas só de nomes; nome não declarado no `.env` continua fora do log; `logging.level` inválido vira `BootstrapException`. | `testErrorLogNamesTheWrongSettingWithoutItsValue` (3 casos) e linha do `.env` |
| 2 | As respostas 500 de último recurso saíam sem CSP, `Referrer-Policy` e `Permissions-Policy`, contra o que o README afirma. | Baixa | Cabeçalhos no `FrontController` e no caminho sem `vendor/` do `public/index.php`. | `assertGenericError` |
| 3 | `handleGlobals()` após `shutdown` lançava `ContainerException`, diferente de `handle()`. | Baixa | Pede o kernel antes de usar o container. | `testGlobalRequestsAreRefusedAfterShutdownLikeAnyOtherRequest` |
| 4 | O job e o `tools/framework-check.php` testavam o SHA P2 `38cca45` por repositório `path` com versão sintética, e não o pacote publicado. | Média | Removidos. O `consumer-check.php` agora exige releases estáveis públicas, autoload autoritativo com o Framework e 500 genérico sem token em produção. | `consumer-check.php` na matriz |
| 5 | O teste de OOM exigia resposta vazia no PHP 8.1; no 8.1.25 o servidor responde o 500 genérico. Já falhava antes desta missão. | Baixa | O teste aceita os dois resultados seguros. | Local 8.1.25 e CI |
| 6 | README, CHANGELOG e ARCHITECTURE descreviam um "candidato P1" e um Framework ainda por publicar. | Baixa | Textos atualizados. | Instalação pelo comando do README |

Também há um teste novo para a liberação dos providers após falha de boot.

## Composer

- `gouveatech/framework: ^0.1.0` resolvido do Packagist; `source` e `dist` em `213df5f`; sem `repositories`, aliases
  ou `dev-main` nas dependências.
- Dependências diretas mantidas: são usadas pelo código (`psr/log` passou a ser importado em `LogFactory`).
- `composer.json` e `composer.lock` não mudaram.

## Testes

- `composer check`: validate estrito, lint (40 arquivos), PHPUnit **80 testes, 276 asserções** (recebidos 75/227),
  PHPStan máximo sem baseline e `composer audit` sem alertas. PHPStan das ferramentas sem erros.
- Local, Windows: PHP 8.1.25, 8.2.30, 8.3.30, 8.4.20 e 8.5.13.
- Consumidor limpo do commit (`consumer-check.php`): aprovado, com dependências do Packagist.
- Comando público do README (`composer create-project` por VCS, Composer home vazio), em `0432f82`: instalado, `.env`
  criado, Framework v0.1.0.
- HTTP real: `/`, `/health`, HEAD, OPTIONS, 404, 405 com `Allow`, 501, 400 para travessia de diretório e JSON
  inválido, 500 para configuração quebrada, `.env` e fontes inacessíveis.
- Code Audit e git-meta: 0 achados.
- CI em `0432f82`: **15/15** (<https://github.com/gouveatech/skeleton/actions/runs/52176481955>): PHP 8.1 a 8.5 em
  Ubuntu e Windows, dependências recentes, Apache, Nginx com PHP-FPM, Code Audit. Eram 16; saiu o job do achado 4.

## Limitações

- OOM no servidor embutido do PHP 8.1: a resposta pode vir vazia ou como 500 genérico, conforme o build. Nada é
  afirmado para OOM em Apache ou PHP-FPM.
- O servidor embutido (só desenvolvimento) entrega `public/.htaccess` como arquivo e responde métodos desconhecidos e
  alguns 404 com páginas próprias, sem os cabeçalhos da aplicação. Apache e Nginx foram verificados na CI.
- Apache e Nginx não foram exercitados localmente.

## Fora do escopo

Sem tag, Release, Packagist ou deploy. Nenhum outro repositório foi alterado.
