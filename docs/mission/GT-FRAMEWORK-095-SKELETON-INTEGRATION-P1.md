# GT-FRAMEWORK-095 — integração Skeleton + Framework P1

## Retomada

- Feito e provado: Framework 0.1.0 do Packagist instalado; consumidor limpo passou e a CI final da `main` ficou 16/16.
- Decisões fechadas: um container por aplicação; dependência estável `gouveatech/framework ^0.1.0`; sem composição paralela.
- Bloqueio atual: nenhum bloqueio técnico ou de publicação P1.
- Próximo passo: encerrar a reserva da P1; auditoria independente P2 permanece na missão seguinte.

## Estado

**P1 CONCLUÍDA E HOMOLOGADA NO GITHUB.** Framework 0.1.0 público, consumidor limpo, CI completa e integração fast-forward em `main` foram confirmados. Nenhuma tag, Release ou publicação Packagist do Skeleton foi criada.

## Base e referências

| Item | Evidência |
|---|---|
| Repositório | `gouveatech/skeleton` |
| Branch | `mission/GT-FRAMEWORK-095-skeleton-framework-p2` |
| Base anterior à integração | `52f73cbb749d06c65f8cb9b301088045107a681e` |
| SHA funcional integrado localmente em `main` | `79c7a9a018d867884c57ab529afcffe8773cf7ba` |
| HEAD de `main` e `origin/main` após integração, antes desta atualização final do relatório | `2e43692a1855159993e46a13c7f00ee68c341967` |
| PR de integração | [#1, merged](https://github.com/gouveatech/skeleton/pull/1), fast-forward em `79c7a9a` |
| Contrato Framework P2 | `38cca45ccf216cbbd1ac3bf5e209ae51305fff93` |
| Tag Framework publicada | `v0.1.0`; objeto anotado `959acc984c8fb77d4aa37eca7ff4fd5a148d1f3d`; commit `213df5ffc1c59cc8cd22a1539f2e3f8b3325800d` |
| GitHub Release | [Framework v0.1.0](https://github.com/gouveatech/framework/releases/tag/v0.1.0) |
| Packagist | [gouveatech/framework](https://packagist.org/packages/gouveatech/framework), `v0.1.0` |
| `source.reference` | `213df5ffc1c59cc8cd22a1539f2e3f8b3325800d` |
| `dist.reference` | `213df5ffc1c59cc8cd22a1539f2e3f8b3325800d` |
| CI do pacote Framework publicado | 16/16 jobs aprovados, conforme registro da missão 094 |
| SHA funcional final do Skeleton | `79c7a9a018d867884c57ab529afcffe8773cf7ba` |
| CI do Skeleton | Run `52171661184`, 16/16 jobs aprovados no SHA funcional acima |
| CI final da `main` | Run `52172853598`, 16/16 jobs aprovados no HEAD `2e43692` |

O repositório Framework foi usado somente em leitura. Nenhum arquivo dele foi alterado.

## Integração feita

- `composer.json` declara `gouveatech/framework ^0.1.0`. Core e HTTP permanecem diretos porque o código importa seus tipos; Logging, MVC e Security permanecem diretos porque a aplicação os configura.
- `composer.lock` foi atualizado via Composer com dependências estáveis públicas. `composer show --locked gouveatech/framework` e `composer show gouveatech/framework` mostram `v0.1.0`, origem e distribuição apontando para `213df5ffc1c59cc8cd22a1539f2e3f8b3325800d`.
- `WebApplication::create()` chama `FrameworkPreset::create()` com configuração, container novo por aplicação, ambiente, providers, callback de rotas, middleware, debug, reporter e factory PSR-17.
- `FrameworkApplication::boot()` é explícito. Kernel, configuração, container e shutdown vêm da aplicação retornada pelo Framework. Falha de `boot()` não dispara um segundo shutdown; o Core já libera a aplicação nesse caminho.
- O callback de rotas usa a assinatura do contrato P2: Router, Container e ConfigRepository.
- Foram removidos `app/Bootstrap/Composition.php` e `tools/framework/Composition.php`. Não há implementação paralela de Core, Container, Router ou Kernel.
- README, changelog, arquitetura e notas de agentes descrevem o contrato P2 e a dependência pública estável.

## Regressões

`tests/Feature/FrameworkIntegrationTest.php` cobre:

- Instâncias coerentes de Core `Application`, `ConfigRepository`, `Container` e PSR `ContainerInterface`.
- Isolamento de configuração, container e Core Application entre duas aplicações.
- Estados `RUNNING`/`STOPPED`, shutdown repetido e recusa do kernel após encerramento.
- Falha de boot de provider, contexto sanitizado e encerramento sem composição paralela.

`ErrorHandlingTest` também confirma que o segredo sintético `synthetic-secret` não chega ao arquivo de log. O consumidor P2 exercita respostas HTTP por servidor PHP real.

## Consumidor para o contrato P2

`tools/framework-check.php` valida o checkout canônico do Framework e o SHA informado. Exporta exatamente esse snapshot, cria um consumidor temporário e usa o repositório path apenas dentro desse diretório descartável para testar o código P2 antes da publicação. O metadata do Skeleton não inclui path, alias, versão dev nem dependência local.

Executado com `--framework-sha=38cca45ccf216cbbd1ac3bf5e209ae51305fff93`: checks do consumidor, instalação de produção sem `require-dev`, autoload classmap autoritativo, GET `/`, `/health`, 404 e 500, ocultação de detalhes e token sintético no log, e bloqueio de arquivos internos passaram. A dependência Framework desse check é o snapshot P2 local; a instalação pública v0.1.0 é uma evidência separada.

## Verificações locais

Ambiente: Windows, PHP 8.5.13, Composer 2.9.5. A validação de instalação pública e os comandos Composer mantiveram TLS e validação de certificados padrão.

| Verificação | Resultado | Limite |
|---|---|---|
| `composer validate --strict` | **PASSOU** | Metadata e lock válidos |
| `composer check` | **PASSOU** | Lint 41 arquivos; PHPUnit 75 testes/227 asserções; PHPStan máximo; audit sem advisories |
| PHPStan das ferramentas | **PASSOU** | `vendor/bin/phpstan analyse -c tools/phpstan.neon --no-progress --memory-limit=1G` |
| Composer público Framework | **PASSOU** | `v0.1.0` instalado e locked; source e dist iguais ao SHA da tag |
| Consumidor do Framework P2 | **PASSOU** | SHA P2 exato via snapshot temporário; produção `--no-dev`, classmap e HTTP real |
| Consumidor limpo do Skeleton | **PASSOU** | `tools/consumer-check.php`, archive no SHA `79c7a9a`; Framework e demais dependências resolvidos pelo Packagist |
| Instalação de produção e classmap autoritativo | **PASSOU** | Consumidor descartável; sem `require-dev`, `composer.lock` mantido |
| Requisições HTTP do consumidor | **PASSOU** | GET `/`, `/health`, arquivo público, 404, traversal 400 e arquivos internos bloqueados |
| PHP 8.1–8.5, Ubuntu e Windows | **PASSOU** | CI run `52171661184`, dez combinações da matriz |
| Apache e Nginx/PHP-FPM | **PASSOU** | CI run `52171661184`, jobs reais de servidor |
| Code Audit | **PASSOU** | CI escaneou 68 arquivos, 0 achados; scans locais também limpos |
| `git-meta` | **PASSOU** | Cinco commits da missão antes desta atualização final, sem achados; job CI passou no run `52172853598` |
| GitHub Actions da branch de missão | **PASSOU** | Run `52171661184`, 16/16 jobs, SHA funcional `79c7a9a018d867884c57ab529afcffe8773cf7ba` |
| GitHub Actions da `main` | **PASSOU** | Run `52172853598`, 16/16 jobs, HEAD `2e43692a1855159993e46a13c7f00ee68c341967` |

### Execuções iniciais da CI

A run `52170846310` executou o PR `#1`. O job `Code Audit and Git metadata` falhou porque `git-meta --range HEAD` recebeu o merge sintético `0ed2758fc2a5b1b820d3cc148a3ce3daa51b3625` que o GitHub cria para testar um PR. O autor e committer desse objeto são atribuídos pelo GitHub; não são os commits da branch. A auditoria local da branch não encontrou achados. O workflow foi corrigido para auditar `pull_request.base.sha..pull_request.head.sha`.

A run `52171140631` passou nos jobs de Code Audit/git-meta, dependências recentes, Composer, PHPUnit, PHPStan da aplicação, Apache, Nginx/PHP-FPM e Framework P2. Os jobs da matriz falharam depois porque `tools/phpstan.neon` excluía `tools/framework`, diretório que só existia vazio no checkout local e não existe em um archive Git. A exclusão foi removida. Na run `52171661184`, todos os 16 jobs passaram, incluindo o PHPStan das ferramentas em todas as combinações aplicáveis.

Depois do fast-forward do SHA funcional para `main`, a run `52172853598` confirmou 16/16 jobs no HEAD documental `2e43692`, incluindo Code Audit/git-meta e as matrizes Linux/Windows. O PR #1 está encerrado como merged.

## Rede

O ambiente tinha `HTTP_PROXY`, `HTTPS_PROXY` e `ALL_PROXY` apontando para `127.0.0.1:9`, que não respondia; WinHTTP estava direto. Para as operações Composer e Git autorizadas, os três valores foram removidos somente no processo do comando. Nenhuma configuração persistente foi alterada e nenhuma verificação TLS foi desativada. O Packagist avisou que Composer 2.9.5 está desatualizado e contém correções de segurança ausentes; os comandos terminaram sem falha e a CI usa `composer:v2`.

## Limitações e estado Git

- Skeleton não tem tag, GitHub Release nem pacote Packagist; esta missão não autoriza publicá-los.
- O SHA funcional `79c7a9a` foi integrado por fast-forward. `main` e `origin/main` foram confirmados sincronizados em `2e43692` antes desta atualização final, que altera somente documentação.
- O consumidor foi executado novamente no archive do SHA funcional `79c7a9a`; o HEAD `2e43692` validado na CI contém documentação anterior e o código já aprovado.
- Alterações de campanha no repositório pai não foram tocadas.

## Continuação

1. Liberar a reserva desta missão e remover apenas temporários próprios.
2. Entregar a P1 ao agente da auditoria independente P2.
3. Não criar tag, Release nem publicação Packagist do Skeleton nesta missão.
