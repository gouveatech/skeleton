# GT-FRAMEWORK-098-SKELETON-P3-P4

> **Retomada.** Feito e provado: `gouveatech/skeleton` v0.1.0 no GitHub e no Packagist, seis provas completas, CI
> 15/15 e regressão publicada 12/12 em `0ecb457`. Decisões: a tag não muda; a regressão fica fora dela.
> Bloqueio: nenhum. Pendências: catálogo do ADM e revisão de licenciamento (GT-LEGAL-001).

- Agente: Claudinho. Data: 27/12/2026.

## Veredito

**PUBLICAÇÃO HOMOLOGADA.**

## Identificadores

| Item | Valor |
|---|---|
| SHA funcional aprovado na P2 | `0432f82d393c5da817620a996793dac4648de634` |
| Commit da tag | `c6269acb6b8814cf645b5ea2578797b3acbfc79f` |
| Objeto da tag anotada `v0.1.0` | `6c94fc832e2f8a11bcc7093f274d70d2ea4d28d5` |
| Release | <https://github.com/gouveatech/skeleton/releases/tag/v0.1.0> (id 500070080, estável) |
| Packagist | <https://packagist.org/packages/gouveatech/skeleton> |
| `gouveatech-skeleton-v0.1.0.zip` (61.706 bytes), SHA-256 | `6f2e2f9ec132a91efc408d06e60599e883ad588c0f9ea373807719744d7462c3` |
| Zip distribuído pelo Packagist em 27/12, SHA-256 | `1e73572b447c941c8ee786a3ca5608b621af7107842a8a3c4c6883b05879b2cb` |
| Framework instalado | v0.1.0, `213df5ffc1c59cc8cd22a1539f2e3f8b3325800d` |
| `main` verificado antes deste relatório | `0ecb45704cc069adb1b3fb65c4591aff94dd62bb` |
| Licença publicada | MIT (arquivo `LICENSE` e `composer.json`) |

Os dois zips têm hashes diferentes porque usam pastas raiz diferentes; os arquivos dentro deles são idênticos.

## Preflight e preparação

- `main` igual a `origin/main`, árvore limpa, sem tag anterior, sem pacote no Packagist, CI verde no HEAD.
- `composer validate --strict` e lock consistentes; sem repositórios `path`, aliases ou caminhos pessoais.
- Entre `0432f82` e a tag mudaram só `README.md`, `CHANGELOG.md`, `SECURITY.md`, `docs/` e o workflow
  `release.yml`. O workflow recusa publicar se código, testes, configuração, `composer.*` ou `.gitattributes`
  diferirem do aprovado.
- Distribuição: 51 arquivos, com a aplicação, os testes, `LICENSE`, `README.md` e `composer.lock`. Ficam de fora
  `.github/`, `docs/`, `tools/`, `CHANGELOG.md`, `SECURITY.md` e `.gitattributes`.
- Metadados do GitHub: descrição, endereço do Packagist e tópicos atualizados.

## As seis provas

| Prova | Evidência |
|---|---|
| A. Página canônica | <https://packagist.org/packages/gouveatech/skeleton>, tipo `project`, vinculada a `github.com/gouveatech/skeleton` |
| B. Versão e referências | `v0.1.0` estável, `source` e `dist` em `c6269acb6b8814cf645b5ea2578797b3acbfc79f` |
| C. Atualização automática | A página mostra "This package is auto-updated." |
| D. Webhook | Um único (id `730724226`, `https://packagist.org/api/github`), criado pelo Packagist, "Last delivery was successful.". Depois do push de `3437be9`, o `dev-main` publicado passou a esse commit sem ação manual |
| E. Instalação pública | `composer create-project gouveatech/skeleton minha-aplicacao 0.1.0`, Composer home vazio, `--no-cache`, sem `--repository`: 42 pacotes, `.env` criado, `composer check` com 80 testes e 276 asserções |
| F. Integridade | `git archive` da tag, zip da Release, zip do Packagist e projeto instalado têm os mesmos arquivos (o instalado acrescenta `.env`, cópia de `.env.example`, e `vendor/`) |

O cadastro usou a sessão já autorizada do proprietário. Nenhum token ou credencial foi criado.

## Produção

No projeto baixado do Packagist, após `composer install --no-dev --classmap-authoritative`, com HTTP real: `/`,
`/health` e CSS 200; rota ausente 404; método errado 405; falha 500 genérica, registrada sem o token; `.env`,
`composer.json`, configuração, fontes e logs não são servidos; travessia recusada; respostas da aplicação com os
quatro cabeçalhos de segurança. Restaram `gouveatech/`, `nyholm/` e `psr/` em `vendor/`.

## CI

| Execução | Commit | Resultado |
|---|---|---|
| Skeleton CI [52180243463](https://github.com/gouveatech/skeleton/actions/runs/52180243463) | `c6269ac` (tag) | 15/15 |
| Stable release [52180632948](https://github.com/gouveatech/skeleton/actions/runs/52180632948) | `v0.1.0` | 1/1 |
| Skeleton CI [52182622953](https://github.com/gouveatech/skeleton/actions/runs/52182622953) | `0ecb457` | 15/15 |
| Published package regression [52182622927](https://github.com/gouveatech/skeleton/actions/runs/52182622927) | `0ecb457` | 12/12 |

A regressão usa só o pacote do Packagist: `create-project` em PHP 8.1 a 8.5, Ubuntu e Windows, comparação com a tag,
`composer check`, instalação de produção e HTTP (10 jobs); Apache e Nginx com PHP-FPM (2 jobs).

## Correções desta missão

As duas primeiras execuções da regressão publicada falharam em PHP 8.1 a 8.3 por erro do próprio script de
verificação. Antes do PHP 8.4, o servidor embutido resolve `..` e responde sozinho o 404 de caminhos com extensão,
sem passar pela aplicação. O script passou a esperar isso (`b7de21c`, incompleto, e `0ecb457`), conferido nas cinco
versões locais. O pacote publicado não mudou.

## Pendências e limitações

- **Licença:** o pacote sai com os termos MIT que já existiam. A política de licenciamento em análise
  (GT-LEGAL-001) não está implantada.
- **Catálogo do ADM:** falta registrar `gouveatech/skeleton` 0.1.0; a missão proibia alterar o ADM.
- **Ramo `mission/GT-FRAMEWORK-095-skeleton-framework-p2`:** continua no GitHub e aparece no Packagist como versão
  `dev-`. Não é desta missão e não foi removido.
- Permanecem as limitações registradas na 097 (servidor embutido e OOM no PHP 8.1).
- Sem divulgação comercial e sem deploy.
