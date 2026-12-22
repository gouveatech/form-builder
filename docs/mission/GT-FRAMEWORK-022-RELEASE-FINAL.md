# GT-FRAMEWORK-022-RELEASE-FINAL — Form Builder v0.1.0

**Retomada**
- Feito e provado: tag anotada e GitHub Release `v0.1.0`; o ZIP público coincide com `git archive` em 121 arquivos e foi instalado em consumidores isolados.
- Decisões fechadas: o código funcional continua idêntico ao SHA auditado `e40cb0703f21a8ace927e252f82bda3680b189e5`; publicação feita pelo workflow com `GITHUB_TOKEN`.
- Bloqueio atual: cadastro do pacote no Packagist depende do proprietário; o endpoint público retorna 404.
- Próximo passo: o proprietário submete `https://github.com/gouveatech/form-builder` em `https://packagist.org/packages/submit/`; depois, homologação Packagist em missão própria.

## Veredito

**APROVADO, PUBLICADO NO GITHUB E ZIP HOMOLOGADO.** O pacote está pronto para cadastro no Packagist. Ele ainda não está indexado, e este relatório não afirma instalação por Packagist.

## Referências imutáveis

- SHA funcional aprovado na auditoria: `e40cb0703f21a8ace927e252f82bda3680b189e5`.
- Commit de preparo e alvo da tag: `c9b90a7c702f19136037cbb941fca31944bd1074`.
- Tag anotada `v0.1.0`, objeto `8d20a4768c755ce2d2dac7569f3710e72e7ca038` → commit `c9b90a7c702f19136037cbb941fca31944bd1074`.
- Correção posterior do workflow, sem mudança no alvo da tag: `e0deeaad7ecd715005330762aa906a9cb768e7eb`.
- [GitHub Release v0.1.0](https://github.com/gouveatech/form-builder/releases/tag/v0.1.0).
- O diff entre o SHA aprovado e o alvo da tag em `composer.json`, `src/`, `resources/` e `examples/` é vazio. Requisitos e contratos funcionais permanecem os auditados.

## Distribuição pública

- ZIP baixado diretamente de [GitHub v0.1.0](https://github.com/gouveatech/form-builder/archive/refs/tags/v0.1.0.zip).
- SHA-256: `903361ce6ea6b77da18da50203bb59155863ce81c66a4e4a5073fd7201459deb` (162.667 bytes).
- Os 121 arquivos extraídos têm os mesmos caminhos e hashes que `git archive v0.1.0`. O `export-ignore` exclui testes, scripts internos, workflows e documentação de missão/IA; código, CSS, módulos JS, documentação, licença e exemplos permanecem.
- Composer espelhou os arquivos extraídos do ZIP, sem symlinks, em `vendor/gouveatech/form-builder`; todos os 121 arquivos instalados conferem byte a byte com o ZIP.

## Homologação e qualidade

- Em PHP 8.5.13: `composer validate --strict`, `composer audit --locked` online, lint de 125 arquivos PHP, PHPUnit (133 testes, 618 asserções) e PHPStan máximo passaram. A auditoria online não encontrou advisories.
- Consumidor completo isolado: Form Builder foi instalado a partir dos arquivos extraídos do ZIP por um path repository temporário com `symlink: false`; as dependências vieram de versões estáveis do Packagist. `validate --strict` e `audit --locked` passaram. Autoload padrão e classmap autoritativo carregaram o pacote; o quickstart distribuído passou nos dois modos.
- O consumidor da missão e a CI executaram o catálogo do pacote instalado em `vendor`, CSP, renderização/validação, CSRF, entradas duplicadas, submissões sem JavaScript, isolamento de dois tenants e falhas 422/403. Os jobs de consumidor da matriz usaram PHP 8.1 e 8.5 em Ubuntu e Windows.
- Consumidor mínimo com somente as dependências obrigatórias estáveis: strict, audit, autoload autoritativo e quickstart passaram.
- `gtaudit scan --changed`: zero achados nos commits de release; `git-meta origin/main..HEAD`: zero achados antes dos pushes. Autoria Git oficial.

## CI e workflow de release

- CI da candidata funcional: [51087366755](https://github.com/gouveatech/form-builder/actions/runs/51087366755), 17/17 jobs verdes.
- CI de preparo: [51104259153](https://github.com/gouveatech/form-builder/actions/runs/51104259153), sucesso.
- No primeiro push da tag, [51105336236](https://github.com/gouveatech/form-builder/actions/runs/51105336236) aprovou os 17 jobs de código; o job de publicação falhou na comparação do SHA do evento com o commit desreferenciado da tag. O Release não foi criado por essa execução e a tag não foi movida.
- A guarda foi corrigida para comparar o checkout com o alvo da tag anotada. A CI final em `main`, [51107575572](https://github.com/gouveatech/form-builder/actions/runs/51107575572), concluiu com sucesso: 17 jobs de código verdes e o job antigo de publicação intencionalmente ignorado em `main`.
- O workflow separado `Release` validou a tag imutável e o conteúdo aprovado, e publicou a release usando o `GITHUB_TOKEN`: [51107961396](https://github.com/gouveatech/form-builder/actions/runs/51107961396), sucesso.

## Limitações e pendência

- A missão não cadastrou o pacote no Packagist. A consulta pública ao índice P2 retornou HTTP 404. A ação pendente é o cadastro pelo proprietário; não foram usadas credenciais.
- Parsers multipart ou PSR-7 que já descartaram chaves repetidas impedem a biblioteca de reconstruir a duplicidade. Essa fronteira e a necessidade de validar no parser upstream estão documentadas. Tokens CSRF não fornecem idempotência.
- A falha histórica do job de publicação no primeiro evento da tag foi corrigida no fluxo de release e comprovada pelo CI final e pela execução `Release`; nenhum defeito funcional conhecido permanece.
