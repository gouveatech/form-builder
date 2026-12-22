# GT-FRAMEWORK-030-FIX: correções identificadas na I1

**Data:** 22/12/2026
**Agente:** Claudinho (Claude Code)
**Repositórios:** `gouveatech/form-builder` (este), `gouveatech/cache` (README), `gouveatech-adm` (`integration/i1`)
**Status:** candidata 0.1.1 do Form Builder pronta para auditoria. L2 está corrigido e L3 está corrigido nos repositórios. Não criei tag, release nem cadastro no Packagist.

> **Retomada**
> - **Feito e provado:**
>   - Form Builder `bc998bb` (correção em `f3314c9`), CI 51174686165: 17 jobs com sucesso e a publicação pulada.
>   - Cache `bb33958`, CI 51174719009: 11 de 11.
>   - I1 `de0fbaa`, CI 51174789674: 22 de 22, com o lock inalterado.
> - **Decisões fechadas:**
>   - A correção do L2 fica no Form Builder, e o Validator não muda.
>   - O objeto opaco é reconhecido por `Schema::make()` público.
>   - O README do Cache vai para `main` sem nova versão.
>   - A I1 continua na 0.1.0 até a publicação.
> - **Bloqueio atual:** nenhum técnico. Faltam a auditoria independente da 0.1.1 e a decisão de release, que cabem ao proprietário.
> - **Próximo passo:** depois da publicação da 0.1.1, rodar `php scripts/upgrade-packages.php --packages=gouveatech/form-builder` na I1, commitar o lock, confirmar a CI e registrar a homologação.

## 1. Achado L2: regras do Validator no Form Builder

### Causa raiz
- O contrato público do Validator 0.1.0 aceita, em uma lista de regras, três formas (`Schema::make`, `@param array<string, string|list<string|Rule|object>>`):
  - strings de regra;
  - objetos `Rule`;
  - os valores opacos de `Rules::in()`, `notIn()`, `regex()` e `dateFormat()`, declarados como `object`. Internamente são `Internal\Builtin`, marcado como `@internal`.
- `Rules::callback()` devolve um `Rule`.
- O Form Builder 0.1.0 declarava `string|Rule` em três pontos: `AbstractField::rules()`, `Form::rule()` e na checagem de `FieldOptions::withRules()`.
- Por isso, `Field::text('x')->rules(Rules::regex('/a/'))` lançava `TypeError` antes mesmo de chegar ao Validator.
- O próprio Form Builder documentava `Rules::in()` no docblock do `HiddenField`, que não funcionava.

### Pacotes afetados
- **Form Builder 0.1.0:** era onde estava o defeito.
- **Validator 0.1.0:** está correto e não foi alterado. O tipo `object` e a natureza opaca dos valores fazem parte do contrato documentado.

### Inventário das regras produzidas pelo Validator

| Forma | Origem | 0.1.0 | 0.1.1 |
|---|---|---|---|
| String (`'max:40'`, `'regex:/x/'`, `'in:a,b'`) | regras internas | aceita | aceita, sem mudança |
| `Rule` (classe própria) | contrato `Rule` | aceita | aceita, sem mudança |
| `Rules::callback()` | devolve `Rule` | aceita | aceita, sem mudança |
| `Rules::regex()` | objeto opaco | `TypeError` | aceita |
| `Rules::in()` | objeto opaco | `TypeError` | aceita |
| `Rules::notIn()` | objeto opaco | `TypeError` | aceita |
| `Rules::dateFormat()` | objeto opaco | `TypeError` | aceita |
| qualquer outro objeto | não é regra | `TypeError` | `InvalidDefinitionException` na declaração |

### Correção
- `AbstractField::rules()` e `Form::rule()` agora aceitam `string|object` na assinatura nativa. O docblock lista `string|Rule|object`; o PHP não aceita `Rule|object` porque um tipo é redundante com o outro.
- `FieldOptions::withRules()` aceita `Rule` e também os valores que o Validator reconhece. O reconhecimento é feito pela API pública: um `Schema::make(['value' => [$valor]])` na declaração. Nenhuma classe interna do Validator é referenciada, e qualquer outro objeto é recusado com uma mensagem clara.
- Continuam valendo:
  - o limite de 64 regras;
  - a recusa de regras de presença em string;
  - a regra de tipo do campo;
  - o `optional` do processador.
- Os docblocks de `validationRules()` e das listas internas passaram a `list<string|Rule|object>`.

### Retrocompatibilidade
- Strings, `Rule`, `Rules::callback()`, mensagens personalizadas (`message(código, texto)` e `withValidatorMessages`) e traduções (en e pt_BR) funcionam como antes. Isso é comprovado pelos 133 testes anteriores, que continuam verdes, e pelos testes novos de mensagem e tradução.
- O parâmetro foi ampliado, o que não afeta quem chama.
- Única ressalva, registrada no CHANGELOG: um campo próprio que sobrescreva `rules()` com a assinatura antiga, mais estreita, precisa ampliá-la. `Form` e `FieldOptions` são `final`.

### Testes de regressão
`tests/Unit/ValidatorRulesTest.php` tem 12 testes e 37 asserções. Eles cobrem:
- a reprodução exata do achado;
- `regex`, inclusive um padrão com `|` e `,`, que a forma em texto não consegue expressar;
- `in` com um valor que contém vírgula, `notIn` e `dateFormat`;
- `callback` e uma classe `Rule` própria, com mensagens em pt_BR;
- a mistura de strings com valores de `Rules` na mesma chamada;
- mensagens personalizadas e traduzidas para os códigos `regex` e `in`;
- `Form::rule()` com valores de `Rules`;
- a recusa de `stdClass`, `ArrayObject` e `DateTimeImmutable`;
- que nenhum valor de `Rules` torna o campo obrigatório, e o limite de 64 regras.

`scripts/consumer-check.php` agora:
- confere `Rules::regex` e `Rules::notIn` com o pacote instalado em `vendor/`;
- repete o smoke test e o quick start com `--classmap-authoritative`.

## 2. Achado L3: documentação
- **Form Builder:**
  - o README troca o aviso "Packagist registration is pending" pelo estado publicado, com link para o Packagist;
  - foram conferidos os links para UI, Validator e Security e a página do Packagist (todos responderam 200), além das versões e dos comandos de instalação.
- **Cache:**
  - o README declara que a v0.1.0 está publicada, com link para o Packagist (HTTP 200) e para a release;
  - o exemplo de tags importava pouco e chamava `tag()` sobre o tipo PSR que `getItem()` declara. Agora ele importa `CacheNamespace` e restringe o item a `TaggableCacheItemInterface`;
  - os exemplos "Basic use" e de tags rodaram contra o pacote e passaram no PHPStan máximo, com um harness temporário;
  - não criei versão do Cache. O CHANGELOG ganhou uma entrada "Unreleased", e a correção sai na próxima release.
- Os READMEs que vêm dentro dos pacotes 0.1.0 já publicados continuam com o texto antigo até a próxima release. Isso é uma limitação da distribuição, não um defeito pendente.

## 3. Documentação e exemplos da 0.1.1
- **README:**
  - lista todas as formas de regra aceitas, com exemplo de `Rules::regex()` e `Rules::in()`;
  - ganhou a seção "The grid inside flex rows": `gt-ui-form-grid` é um *size container* sem largura intrínseca e, dentro de uma linha flex, precisa de `inline-size` explícito. A I1 comprovou o padrão: 384 páginas medidas de 320 a 1920 px, sem overflow.
- **Arquitetura e guia de IA:** foram atualizados com as mesmas regras.
- **Exemplo de produto:** o SKU usa `Rules::regex()`.
- **Rótulos de versão:** o rodapé do catálogo e o consumidor de teste foram para 0.1.1.
- **DesignSystem e UI:** não foram alterados, porque não havia defeito nesses pacotes.

## 4. Integração I1 (`gouveatech-adm`, commit `de0fbaa`)
- `LibraryFindingsTest::testL2ValidatorRulesValuesInFormBuilderRules` deixou de ficar `incomplete`. O comportamento depende da versão instalada:
  - com o Form Builder abaixo de 0.1.1, ele fixa o `TypeError` como defeito conhecido;
  - a partir da 0.1.1, ele é a regressão definitiva: `regex`, `notIn`, `in` com vírgula e `dateFormat` validam de ponta a ponta no `FormProcessor`.
- Prova antecipada, numa cópia temporária da I1 com a candidata instalada por um repositório *path*, que não foi commitado:
  - L2 no ramo definitivo, com 9 asserções;
  - suíte com 68 testes e 562 asserções;
  - PHPStan máximo sem erros.
- O `composer.lock` da I1 não mudou: a integração estável segue com o Form Builder 0.1.0 até a publicação.
- A nova rotina `scripts/upgrade-packages.php --packages=...` atualiza qualquer pacote corrigido. `upgrade-session-security.php` virou um atalho para ela.
  - `--packages=gouveatech/form-builder --check-only` sai com 2, porque a 0.1.1 não está no Packagist.
  - O mesmo teste para Session e Security sai com 0, porque as duas já estão publicadas.

## 5. Qualidade

| Verificação | Resultado |
|---|---|
| PHPUnit Form Builder | 145 testes e 656 asserções, em PHP 8.5 e 8.1 locais e na CI (PHP 8.1 a 8.5, Ubuntu e Windows) |
| PHPStan máximo (Form Builder e I1) | sem erros |
| Lint | Form Builder: 126 arquivos PHP e 3 módulos ES; I1: 96 arquivos |
| `composer validate --strict` | válido |
| Consumidor isolado e instalação mínima | `consumer-check` e `minimal-check` aprovados, local e na CI, com autoload padrão e autoritativo |
| Navegador | `browser-check` do Form Builder aprovado, com 272 navegações (Chrome 159), local e na CI (Ubuntu e Windows) |
| Code Audit, `git diff --check` e git-meta | 0 achados em todos os commits |
| CI | Form Builder 51174686165 (17 jobs com sucesso, publicação pulada); Cache 51174719009 (11/11); I1 51174789674 (22/22) |

O workflow `Release` do Form Builder roda depois da CI do `main`. Ele confere a tag v0.1.0 já existente e a deixa intacta; nenhuma tag nem release nova foi criada.

## 6. Estado dos achados

| ID | Estado |
|---|---|
| L1 | Fora desta missão. Session e Security 0.1.1 já estão no Packagist; a I1 continua na 0.1.0, e a atualização cabe à homologação definitiva da I1. |
| L2 | Corrigido na candidata 0.1.1 do Form Builder (`f3314c9`), com testes de regressão. A I1 já tem a regressão definitiva pronta e comprovada com a candidata. |
| L3 | Corrigido nos repositórios (Form Builder `f3314c9`, Cache `bb33958`). Entra na próxima release de cada pacote. |

## 7. SHAs
- Form Builder: correção `f3314c9`; consumidor `bc998bb` (SHA funcional final).
- Cache: `bb33958` (documentação).
- ADM: `de0fbaa` (I1).

Não criei tag nem release, não alterei produção e não iniciei a Onda 2.
