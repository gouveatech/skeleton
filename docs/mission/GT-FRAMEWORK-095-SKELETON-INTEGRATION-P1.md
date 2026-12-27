# GT-FRAMEWORK-095 — integração Skeleton + Framework P1

## Retomada

- Feito e provado: Framework 0.1.0 do Packagist instalado; contrato P2 e consumidor limpo com HTTP real passaram.
- Decisões fechadas: um container por aplicação; dependência estável `gouveatech/framework ^0.1.0`; sem composição paralela.
- Bloqueio atual: nenhum bloqueio de dependência; CI pública e integração final em `main` ainda pendentes.
- Próximo passo: revisar e commitar esta evidência, enviar a branch, validar CI e integrar em `main`.

## Estado

**P1 EM HOMOLOGAÇÃO.** Framework 0.1.0 público está resolvido no lock; o consumidor limpo do candidato e os checks locais passaram. Falta CI pública, integração em `main` e evidência final do HEAD remoto.

## Base e referências

| Item | Evidência |
|---|---|
| Repositório | `gouveatech/skeleton` |
| Branch | `mission/GT-FRAMEWORK-095-skeleton-framework-p2` |
| Base local e `origin/main` após `git fetch` | `52f73cbb749d06c65f8cb9b301088045107a681e` |
| Contrato Framework P2 | `38cca45ccf216cbbd1ac3bf5e209ae51305fff93` |
| Tag Framework publicada | `v0.1.0`; objeto anotado `959acc984c8fb77d4aa37eca7ff4fd5a148d1f3d`; commit `213df5ffc1c59cc8cd22a1539f2e3f8b3325800d` |
| GitHub Release | [Framework v0.1.0](https://github.com/gouveatech/framework/releases/tag/v0.1.0) |
| Packagist | [gouveatech/framework](https://packagist.org/packages/gouveatech/framework), `v0.1.0` |
| `source.reference` | `213df5ffc1c59cc8cd22a1539f2e3f8b3325800d` |
| `dist.reference` | `213df5ffc1c59cc8cd22a1539f2e3f8b3325800d` |
| CI do pacote Framework publicado | 16/16 jobs aprovados, conforme registro da missão 094 |
| SHA funcional/final do Skeleton | Pendente do commit final desta missão |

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
| Consumidor limpo do Skeleton | **PASSOU** | `tools/consumer-check.php`, archive do commit `e9d2618`; Framework e demais dependências resolvidos pelo Packagist |
| Instalação de produção e classmap autoritativo | **PASSOU** | Consumidor descartável; sem `require-dev`, `composer.lock` mantido |
| Requisições HTTP do consumidor | **PASSOU** | GET `/`, `/health`, arquivo público, 404, traversal 400 e arquivos internos bloqueados |
| PHP 8.1–8.5, Ubuntu e Windows | **PENDENTE** | Matriz CI do candidato não executada |
| Apache e Nginx/PHP-FPM | **PENDENTE** | Checks configurados na CI; nenhum run desta branch ainda |
| Code Audit atualizado | **PENDENTE** | Executar em todos os arquivos alterados, incluindo os novos |
| `git-meta` | **PENDENTE** | Executar após commit e antes do push |
| GitHub Actions | **PENDENTE** | Run 17 apontou a exclusão obsoleta; configuração corrigida localmente, run corretiva pendente |

### Execuções iniciais da CI

A run `52170846310` executou o PR `#1`. O job `Code Audit and Git metadata` falhou porque `git-meta --range HEAD` recebeu o merge sintético `0ed2758fc2a5b1b820d3cc148a3ce3daa51b3625` que o GitHub cria para testar um PR. O autor e committer desse objeto são atribuídos pelo GitHub; não são os commits da branch. A auditoria local dos dois commits da branch passou sem achados. O workflow foi corrigido para auditar `pull_request.base.sha..pull_request.head.sha`; a nova execução após o commit corretivo ainda está pendente.

A run `52171140631` passou no job de Code Audit/git-meta, nos jobs de dependências mais recentes, no Composer/lint/PHPUnit/PHPStan da aplicação dos jobs concluídos, no Apache, Nginx/PHP-FPM e na integração com Framework P2. Os jobs da matriz que chegaram ao PHPStan das ferramentas falharam porque `tools/phpstan.neon` excluía `tools/framework`, diretório que só existia vazio no checkout local após a remoção de `Composition.php` e não existe em um archive Git. A exclusão foi removida; o PHPStan das ferramentas passou localmente. A CI integral corretiva ainda está pendente.

## Rede

O ambiente tinha `HTTP_PROXY`, `HTTPS_PROXY` e `ALL_PROXY` apontando para `127.0.0.1:9`, que não respondia; WinHTTP estava direto. Para as operações Composer e Git autorizadas, os três valores foram removidos somente no processo do comando. Nenhuma configuração persistente foi alterada e nenhuma verificação TLS foi desativada. O Packagist avisou que Composer 2.9.5 está desatualizado e contém correções de segurança ausentes; os comandos terminaram sem falha e a CI usa `composer:v2`.

## Limitações e estado Git

- Skeleton não tem tag, GitHub Release nem pacote Packagist; esta missão não autoriza publicá-los.
- Os commits `e9d2618`, `61f32a4` e `1f86527` estão na branch remota; a correção de PHPStan e esta atualização do relatório ainda precisam de commit e push.
- Após `git fetch`, a branch base e `origin/main` estão em `52f73cbb749d06c65f8cb9b301088045107a681e`. As mudanças listadas no status são da missão; a árvore também contém o relatório e o novo teste ainda não rastreados.
- Alterações de campanha no repositório pai não foram tocadas.

## Continuação

1. Rodar Code Audit após esta atualização, commitar somente arquivos reservados e confirmar autoria com `git-meta`.
2. Enviar a branch normalmente, abrir PR para executar a matriz CI completa e corrigir defeitos encontrados.
3. Integrar em `main` por fast-forward seguro, confirmar CI/HEAD remoto e registrar o SHA final. Sem tag, Release ou publicação Packagist do Skeleton.
