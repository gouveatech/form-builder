# GT-FRAMEWORK-022-PACKAGIST-FINAL — Form Builder v0.1.0

**Retomada**
- Feito e provado: Packagist resolveu v0.1.0 por dist e source em consumidores independentes; os dois apontam para c9b90a7c702f19136037cbb941fca31944bd1074.
- Decisões fechadas: as tags existentes foram preservadas; os seis consumidores não configuram fontes alternativas, e as dependências resolvidas são estáveis.
- Bloqueio atual: nenhum defeito funcional ou de distribuição foi reproduzido.
- Próximo passo: validar autoria, publicar este relatório e confirmar a CI documental.

## Veredito

**APROVADO, PUBLICADO E HOMOLOGADO PELO PACKAGIST.**

## Referências públicas

- Pacote: [gouveatech/form-builder no Packagist](https://packagist.org/packages/gouveatech/form-builder), v0.1.0 estável.
- [GitHub Release v0.1.0](https://github.com/gouveatech/form-builder/releases/tag/v0.1.0).
- SHA funcional auditado: e40cb0703f21a8ace927e252f82bda3680b189e5.
- Commit de release e alvo da tag: c9b90a7c702f19136037cbb941fca31944bd1074.
- Tag anotada v0.1.0: objeto 8d20a4768c755ce2d2dac7569f3710e72e7ca038 → commit c9b90a7c702f19136037cbb941fca31944bd1074.
- Os locks públicos registram source https://github.com/gouveatech/form-builder.git e dist ZIP do GitHub API. Source e dist referenciam o mesmo commit integral acima.

## Instalação pública e integridade

Foram usados consumidores Composer limpos, fora dos checkouts e sem configuração repositories:

- form-minimal-dist instalou com composer require gouveatech/form-builder:0.1.0 e só dependências obrigatórias.
- form-source-full instalou por source com dependências opcionais públicas estáveis para cobrir catálogo e integrações.
- form-dist-full instalou pelo ZIP dist público, com as mesmas dependências estáveis.

Os locks confirmam versão v0.1.0, source.reference e dist.reference iguais ao alvo da tag, sem aliases, versões dev ou fontes alternativas. O clone source tem HEAD no SHA esperado e árvore limpa. Os arquivos extraídos em vendor no consumidor dist correspondem, caminho a caminho e por SHA-256, aos 121 arquivos do git archive da tag. Composer não criou symlinks para substituir o conteúdo instalado.

## Homologação funcional

A execução foi feita com PHP 8.1.33 e PHP 8.5.13, usando autoload padrão e classmap autoritativo.

- Consumidores full source e dist: 16 verificações por combinação, em renderização do catálogo distribuído, CSP estrita, CSS e módulos, campos condicionais, repetidores, uploads, validação, CSRF, submissão sem JavaScript, parameter pollution, duplicatas URL-encoded, tenant Aurora/Boreal e upload PSR-7 sintético com MIME detectado. As oito combinações passaram.
- Consumidor mínimo dist: quickstart distribuído e autoload passaram nos dois PHP e nos dois modos de autoload.

Em todas as seis instalações, composer validate --strict passou. composer audit --locked foi consultado online no Packagist e não encontrou advisories. Os manifestos não declaram repositories alternativos.

## CI e qualidade

- CI em main no commit c4ef6f1ca56563abaec5efae2ac80f523b6e079a: [run 51112255422](https://github.com/gouveatech/form-builder/actions/runs/51112255422), 17/17 jobs de código verdes.
- Workflow da release pública: [run 51107961396](https://github.com/gouveatech/form-builder/actions/runs/51107961396), sucesso.
- A missão não alterou src, exemplos, assets, dependências nem tags; limitou-se à prova de instalação pública e ao registro da homologação.

## Limitações

Não foram encontrados defeitos novos. Limites já documentados para parsers multipart que descartam parâmetros duplicados permanecem responsabilidade da camada de parsing upstream; esta homologação não altera esse contrato.

## Bloco Retomada

- Feito e provado: source e dist públicos v0.1.0, referências alinhadas, 121 arquivos íntegros, PHP 8.1/8.5 e os dois modos de autoload.
- Decisões fechadas: não houve mudança funcional nem alteração da tag.
- Bloqueio atual: nenhum; commit e CI deste relatório são os passos finais.
- Próximo passo: publicar o relatório e liberar a reserva.
