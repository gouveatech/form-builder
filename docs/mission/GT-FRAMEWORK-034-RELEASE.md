# GT-FRAMEWORK-034-RELEASE — publicação definitiva do Form Builder 0.1.1

> **Retomada:** `v0.1.1` foi publicada e instalada por consumidor limpo, exclusivamente pelo Packagist; source e dist correspondem ao alvo imutável da tag.
> **Decisões fechadas:** `rules(string|Rule ...$rules): static` e subclasses legadas permanecem compatíveis; `validatorRules(object ...$rules): static` é aditiva; Validator não foi alterado.
> **Bloqueios:** nenhum. O primeiro preflight de release no CI foi corrigido sem mover a tag; o workflow oficial publicou a release.
> **Próximo passo:** encerramento após CI do commit deste relatório; nenhuma Onda 2 iniciada.

## Escopo e resultado

A missão preparou, publicou e homologou `gouveatech/form-builder` v0.1.1, reaproveitando a auditoria `GT-FRAMEWORK-032-AUDIT` em [`GT-FRAMEWORK-032-AUDIT.md`](GT-FRAMEWORK-032-AUDIT.md). O SHA funcional aprovado é `090c70afddde9c98d8b911c44f88fd79f2bd969e`. Não houve alteração funcional posterior a esse SHA, conforme verificação do workflow; os commits de preparação e publicação acrescentaram documentação e automação da release.

O contrato público foi preservado: `rules(string|Rule ...$rules): static`, incluindo subclasses válidas de v0.1.0. `validatorRules(object ...$rules): static` é aditiva. O Validator não foi modificado. README, CHANGELOG, notas de release, documentação de arquitetura, guia de agentes de IA e exemplos registram a API e o uso das regras.

## Tag e publicação

- Tag anotada: `v0.1.1`.
- Objeto da tag: `6956c59781a941f77508da3c0509f7f16b685d26`.
- SHA alvo da tag e da release: `6cc6d39eaaf43b71720a9ae1d4b8044a6e931364`.
- A tag publicada `v0.1.0` foi preservada.
- GitHub Release: [gouveatech/form-builder v0.1.1](https://github.com/gouveatech/form-builder/releases/tag/v0.1.1), criada pelo workflow oficial usando `GITHUB_TOKEN`; nenhum segredo foi incluído no repositório ou nos logs.
- Packagist: [gouveatech/form-builder](https://packagist.org/packages/gouveatech/form-builder) disponibiliza `v0.1.1`.
- Packagist `source.reference`: `6cc6d39eaaf43b71720a9ae1d4b8044a6e931364`.
- Packagist `dist.reference`: `6cc6d39eaaf43b71720a9ae1d4b8044a6e931364`.

## Artefatos e consumidor público

Um projeto temporário limpo, sem `repositories`, aliases, VCS ou versões de desenvolvimento, executou `composer require gouveatech/form-builder:0.1.1 --no-interaction --prefer-dist`. Composer resolveu `v0.1.1` pelo Packagist e instalou cinco pacotes runtime/transitivos estáveis, sem dependências de desenvolvimento.

- ZIP dist baixado pelo Composer do Packagist: 169.539 bytes; SHA-256 `949942335372f2865cac134fb3d145b1f84a42859afac1fbefd5ea3ea40ec6fe`.
- Source e dist no lock coincidem com o alvo da tag. Os 122 caminhos do dist público foram comparados por SHA-256 com `git archive v0.1.1`: 0 divergências.
- ZIP anexado à GitHub Release: 169.249 bytes; SHA-256 `b9ad331ed18fb1bd5bd16a7c87f681ec0320d9013b8c1125cde59872e05f1af3`. O arquivo `.sha256` publicado confirma esse digest.
- `composer validate --strict`: aprovado. `composer audit --locked` consultou o serviço online e não encontrou advisories.
- Autoload Composer padrão e `--classmap-authoritative`: aprovados.
- Smoke do pacote instalado: 12/12 verificações aprovadas em cada modo de autoload, incluindo subclasse com assinatura legada de v0.1.0; submissões válidas e inválidas; regras tradicionais; `validatorRules()` com Regex, In, NotIn e DateFormat; callback; e `Form::rule()`.
- O pacote manteve PHP `>=8.1 <8.6`, dependências runtime estáveis e licença MIT.

O Composer local exibiu uma mensagem de versão instalada desatualizada; isso não impediu a resolução pública, a validação estrita ou a auditoria online. A matriz completa do CI cobre PHP 8.1–8.5.

## CI e correção do fluxo de publicação

- CI funcional final: [run 51358602453](https://github.com/gouveatech/form-builder/actions/runs/51358602453), 17 jobs verdes; a etapa de release foi pulada nesse evento de `main`, conforme esperado.
- Workflow oficial da release: [run 51358959165](https://github.com/gouveatech/form-builder/actions/runs/51358959165), verificação da tag e do conteúdo, criação do ZIP/checksum e publicação aprovadas.
- No primeiro evento da tag, o run [51355569158](https://github.com/gouveatech/form-builder/actions/runs/51355569158) aprovou os 17 jobs de código, mas o preflight de release falhou porque o checkout do GitHub Actions representou localmente a tag anotada como ref de commit. A tag não foi alterada. O workflow passou a buscar o objeto anotado em ref de verificação dedicada e a publicação foi transferida ao workflow oficial pós-CI. O release run 51358959165 confirmou o procedimento corrigido.
- O workflow agora deixa uma release existente intacta em execuções posteriores, mantendo o fluxo repetível sem sobrescrever nem recriar `v0.1.1`.

## Arquivos alterados nesta missão

No pacote: `README.md`, `CHANGELOG.md`, `.github/workflows/ci.yml`, `.github/workflows/release.yml`, `docs/RELEASE-NOTES-v0.1.1.md` e este relatório. Nenhum arquivo de `src/`, Validator ou `integration/i1` foi alterado nesta missão. No repositório ADM, apenas o inventário oficial foi atualizado.

## Limitações

A homologação representa a versão pública e a distribuição testada em 23/12/2026, em consumidor Composer isolado. A mensagem do Composer local sobre atualização da própria ferramenta foi registrada acima; a auditoria de advisories consultou o serviço online e passou. Nenhuma alteração de produção foi feita e a Onda 2 não foi iniciada.

**Veredito:** Form Builder v0.1.1 **PUBLICADO E HOMOLOGADO PELO PACKAGIST**.
