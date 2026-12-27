# GT-FRAMEWORK-093-SKELETON-P2 — Auditoria independente

> **Retomada**
> Base auditada: código P1 `c5cdbaf`; auditoria final sobre `d9fd3ce25887fca2c6a5474033b3c734e59fa364`.
> Defeitos corrigidos; integração aprovada com Framework público no SHA `4ca8657f6bb9ecad5a6985f5b1bbc3b25969f973`; limitação OOM PHP 8.1 documentada.
> CI do código `52160727726` e CI deste relatório `52161391190`: 16/16 jobs aprovados.
> Próximo passo: liberar a reserva da missão; sem tag, Release, Packagist ou deploy.

## Veredito

**APROVADO PARA PRÓXIMA FASE.** A auditoria P2 independente encontrou defeitos corrigíveis no Skeleton e nos testes de integração. Eles foram corrigidos, receberam regressões e passaram na matriz do GitHub. A limitação de OOM do servidor embutido no PHP 8.1 está delimitada e registrada abaixo.

Não houve publicação, criação de tag ou alteração de produção.

## Base e método

- Repositório: `gouveatech/skeleton`, branch `main`.
- SHA funcional entregue pela P1: `c5cdbaf14a55394693147961b6452a3f77e95482`.
- HEAD que encerrou a documentação P1: `1646ce87ce167e1c4a585230b6140e317e857a43`.
- Auditoria independente e correções P2 testadas: `d9fd3ce25887fca2c6a5474033b3c734e59fa364`.
- Framework P1 usado na integração: SHA público `4ca8657f6bb9ecad5a6985f5b1bbc3b25969f973`.
- Reaproveitada a CI P1 `52135174700` e a documentação de `GT-FRAMEWORK-092-SKELETON-P1.md`. A P2 não repetiu a auditoria do Framework nem instalou ou publicou o Skeleton pelo Packagist.

A análise focou nos limites de filesystem e symlinks, criação do `.env`, exposição de exceções, execução dos verificadores Apache/Nginx, compatibilidade real com o Framework P1 e comportamento de falhas fatais. As alterações ficaram no repositório Skeleton.

## Achados, correções e regressões

| Achado confirmado | Correção | Evidência de regressão |
|---|---|---|
| O limpador de projeto temporário podia seguir caminhos e symlinks sem confirmar a raiz temporária. | `TemporaryProject` agora valida a raiz marcada, confere contenção, remove links sem percorrer seus destinos e falha explicitamente quando não consegue limpar. | `TemporaryProjectSafetyTest` cobre links, caminhos adversos e limpeza; teste de integração executado pela matriz. |
| `create-env.php` podia tratar um symlink quebrado como ausência de `.env` e escrever no destino do link. A criação também tinha uma janela de corrida. | Recusa qualquer symlink, cria com modo exclusivo e confere arquivo regular em colisões. A remoção de arquivo parcial é restrita ao arquivo que o processo acabou de criar. | `CreateEnvTest` e verificação adversarial no consumidor Linux, incluindo link quebrado cujo alvo permanece ausente. |
| Falhas de bootstrap podiam levar mensagens de exceção, que podem conter segredos, ao `error_log`; depreciações registravam caminho completo. | O front controller registra a classe da exceção e depreciação com severidade, basename e linha. O corpo HTTP continua genérico. | `FrontControllerLogTest` verifica segredo sintético ausente dos logs e resposta genérica. |
| A ferramenta de integração aceitava uma árvore Framework sem confirmar SHA, estado limpo ou remoto canônico. | `framework-check.php` exige SHA de 40 hexadecimais, confere HEAD, nome da árvore, árvore limpa e URL `origin`; a CI fixa o SHA público da P1. | Job `Public Framework P1 integration` instala dependências públicas estáveis e aprova a integração no SHA indicado. |
| O check Apache usava `chown`; os checks de servidor copiavam a árvore de trabalho inteira e podiam transportar `.env` local. | Removida a alteração de ownership. Os checks agora montam estágios originados de `git archive HEAD`, instalam runtime com lockfile em estágio descartável e transferem somente o conteúdo, sem copiar o ambiente local. | Apache real e Nginx/PHP-FPM reais passam; os cenários verificam rotas, arquivos privados e traversal. |
| O diretório temporário criado por `mktemp` tem modo privado; transferir o item `.` do tar propagava esse modo para `/srv/app`, bloqueando o servidor. | Os scripts tar transferem as entradas do estágio, sem substituir as permissões do diretório `/srv/app` no container. | CI confirmou `/`, `/health` e CSS funcionais no Apache e no Nginx/PHP-FPM. |
| Nginx enviava `CONTENT_LENGTH` vazio para requisições GET sem corpo; `gouveatech/http` 0.1.0 rejeita o campo vazio. | Configuração de exemplo e check convertem somente o comprimento vazio em `0` e mantêm o valor recebido nos demais casos. Nenhuma dependência publicada foi alterada. | Nginx/PHP-FPM responde às rotas esperadas; `.env` é 403 e traversal codificado é 400. |
| O teste de OOM exigia resposta 500 uniforme do servidor embutido PHP 8.1. A execução real não envia cabeçalhos nesse caso. | O teste agora verifica a resposta vazia e o fatal nativo sem declarar um 500 inexistente. Se o processo continua vivo, uma rota `/health` sintética comprova que ele aceita outra requisição. Threat Model e docblock limitam a promessa do front controller. | Matriz PHP 8.1 Ubuntu/Windows e dependências recentes aprovada. O processo pode permanecer ativo ou encerrar, conforme o consumo carregado; os dois resultados observados são registrados como limitação da SAPI. |

## Consumidor e integração

O consumidor descartável foi criado a partir do candidato e recebeu as dependências externas de versões estáveis públicas. O candidato Framework foi obtido do repositório público no SHA `4ca8657f6bb9ecad5a6985f5b1bbc3b25969f973` para o job de integração; não houve alias, `dev-main` ou substituição por um checkout móvel.

Resultados registrados na P2:

- Framework, Core, HTTP e módulos opcionais foram carregados e compostos no consumidor isolado.
- `composer validate --strict`, lint, testes e PHPStan foram executados no candidato.
- O consumidor de produção foi instalado sem `require-dev`, com autoload classmap autoritativo; os testes de consumidor servem `/`, `/health` e CSS e recusam fontes, configuração, logs e `.env.example`.
- O repositório do Framework não foi alterado. A homologação comprova a compatibilidade com o SHA acima, não com uma versão Packagist do próprio Framework.

## Verificações locais

Ambiente local: Windows, PHP 8.5.13.

| Verificação | Resultado |
|---|---|
| `composer validate --strict` | PASSOU |
| Lint PHP | PASSOU — 42 arquivos |
| PHPUnit | PASSOU — 71 testes, 208 assertions |
| PHPStan máximo, sem baseline | PASSOU — sem erros |
| `composer audit --locked --no-interaction` online | PASSOU — nenhum advisory |
| Code Audit `scan --changed` | PASSOU — 0 achados |
| `git-meta` antes dos pushes | PASSOU — 0 achados de autoria |

O ambiente local não tem Bash nem Docker. Portanto, os checks de shell e os servidores Apache/Nginx foram validados pela CI Linux, não alegados como executados localmente.

## CI integral

Workflow `Skeleton P2 CI`, execução [52160727726](https://github.com/gouveatech/skeleton/actions/runs/52160727726), SHA `d9fd3ce25887fca2c6a5474033b3c734e59fa364`: **16/16 jobs aprovados**.

O relatório e a branch final também passaram integralmente na execução [52161391190](https://github.com/gouveatech/skeleton/actions/runs/52161391190): **16/16 jobs aprovados**.

- PHP 8.1–8.5 em Ubuntu e Windows: 10 jobs.
- Dependências mais recentes em PHP 8.1 e 8.5: 2 jobs.
- Apache: 1 job.
- Nginx com PHP-FPM: 1 job.
- Integração com Framework P1 no SHA público fixado: 1 job.
- Code Audit e Git metadata: 1 job.

A CI também executou o consumidor limpo em cada combinação da matriz principal. Os jobs Code Audit/Git metadata e o consumidor com Framework público passaram no mesmo SHA testado.

## Limitações e pendências

- **PHP 8.1, servidor embutido, fatal por OOM:** a SAPI pode fechar a requisição antes de enviar cabeçalhos, ainda com `display_errors=0` e reserva de emergência. A matriz reproduziu resposta sem bytes HTTP em Windows e Ubuntu. Dependendo da memória já consumida, o processo permaneceu disponível ou encerrou; quando permaneceu, a rota de saúde sintética respondeu. O front controller não promete resposta HTTP após esse fatal nativo nessa SAPI. Comportamento de OOM sob PHP-FPM/Apache não foi testado nem afirmado.
- PHP registra detalhes de fatal nativo no `error_log`; o processo de aplicação não consegue redigir uma mensagem emitida diretamente pelo engine. O arquivo deve permanecer protegido.
- Não há versão publicamente instalável de `gouveatech/framework` nesta P2; a integração foi feita no SHA de código público indicado.
- Nenhum teste físico, serviço de banco de produção ou dado real foi usado.

## Commits P2

- `4d02eb917669f24d6703294e5855792a46e5b087` — limpeza segura, `.env`, logs e framework-check.
- `63a32e238e5f959f67538dd632466d6553548a8a` — integração Nginx e cobertura PHP 8.1.
- `f4097ffe914fe7e082dcecf60a9e2c1b7767c0e0` — reserva e smoke checks.
- `ccf5bcef454076d7cba05914f5c931a92cee4a9d` — ambiente de teste e permissões de containers.
- `28907b8d111e044169b11591143d78f5076dfffa` — documentação e observação de OOM PHP 8.1.
- `d9fd3ce25887fca2c6a5474033b3c734e59fa364` — regressão de recuperação OOM PHP 8.1.
