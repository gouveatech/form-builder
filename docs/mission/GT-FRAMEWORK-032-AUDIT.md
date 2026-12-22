# GT-FRAMEWORK-032-AUDIT — Form Builder 0.1.1

- **Data:** 22/12/2026
- **Agente:** Capivara (Codex)
- **Repositório:** `gouveatech/form-builder`
- **Base funcional auditada:** `bc998bb`
- **SHA funcional corrigido:** `090c70afddde9c98d8b911c44f88fd79f2bd969e`

> **Retomada**
> - **Feito e provado:** contrato público de `rules()` preservado; L2 funciona pela API aditiva `validatorRules()`; testes, consumidores, matriz CI e navegador aprovados.
> - **Decisões fechadas:** nenhum ajuste no Validator; regra opaca é validada somente pela API pública `Schema::make()`.
> - **Ponto externo:** o teste L2 atual da I1 ainda chama `rules()` com objetos e precisa migrar para `validatorRules()` quando usar Form Builder ≥0.1.1.
> - **Próximo passo:** atualizar esse helper na I1 sob sua reserva própria antes de declarar a integração I1 definitivamente homologada.

## 1. Veredito

**APROVADO PARA RELEASE como biblioteca Form Builder 0.1.1.** A correção L2 não exige alargar o parâmetro de `AbstractField::rules()` e, portanto, preserva subclasses válidas da versão 0.1.0. `Rules::regex()`, `in()`, `notIn()` e `dateFormat()` passam a entrar pelo método aditivo `validatorRules()`. `Form::rule()` continua aceitando ambas as formas.

A regressão de consumidor da I1 foi examinada e requer uma atualização própria: `integration/i1/tests/Unit/LibraryFindingsTest.php` ainda invoca `rules()` reflexivamente com valores opacos. Essa chamada é incompatível com o contrato preservado e precisa usar `validatorRules()` no ramo Form Builder ≥0.1.1. Não alterei a I1 nesta missão, pois ela tem reserva e responsável próprios. As provas equivalentes ponta a ponta do Form Builder passaram no pacote e no consumidor isolado; não declaro a homologação final da I1 com o helper atual.

## 2. Achado de retrocompatibilidade e reprodução

A candidata anterior à auditoria havia ampliado o tipo nativo de `AbstractField::rules()` de `string|Rule` para `string|object`. Isso impede carregar uma subclasse externa que sobrescreva o método com a assinatura pública da 0.1.0: o PHP encerra com erro fatal de incompatibilidade de declaração. A falha foi reproduzida num consumidor isolado instalado com o ZIP estável `gouveatech/form-builder:0.1.0`; a mesma classe carrega com a API 0.1.0 e falhava contra a assinatura candidata ampliada.

Esse é um defeito corrigível da candidata e não foi aceito como ressalva de changelog. A solução que preserva simultaneamente L2 e extensões existentes é:

- restaurar exatamente `rules(string|Rule ...$rules): static`;
- adicionar `validatorRules(object ...$rules): static` para valores opacos devolvidos por `Rules::regex/in/notIn/dateFormat`;
- manter strings, `Rule` e `Rules::callback()` em `rules()`;
- reconhecer os objetos opacos por `Schema::make()` do Validator, sem referências a classes internas;
- recusar outros objetos na declaração, incluindo um objeto `Stringable` hostil sem chamar `__toString()`;
- encaminhar `Form::rule()` para o método correspondente, preservando uma única chamada agrupada de regras comuns a overrides legados.

O Validator não foi modificado. O contrato nativo da versão 0.1.0 ficou preservado e o método novo é aditivo; essa é a forma compatível para a correção patch ainda não publicada da 0.1.1.

## 3. Cobertura L2 e regressões

`tests/Unit/ValidatorRulesTest.php` agora contém 13 testes e 40 asserções. A cobertura inclui regex com `|` e vírgula, `in()` com valor contendo vírgula, `notIn()`, `dateFormat()`, `callback()`, `Rule` personalizada, mistura e ordem das regras, mensagens/tradução, `Form::rule()`, limite de 64 itens, campos opcionais e objetos inválidos. A regressão adicional declara uma subclasse com a assinatura exata da 0.1.0 e confirma que `Form::rule()` preserva o agrupamento das regras comuns.

As submissões foram exercitadas por `FormProcessor`: regras válidas aprovam e valores inválidos geram os códigos `regex`, `in`, `not_in` e `date_format`. O consumidor verifica a instalação em `vendor/`, a API L2 nova e a carga da subclasse legada.

## 4. Homologação e qualidade

| Verificação | Resultado |
|---|---|
| PHPUnit local, PHP 8.5.13 | 146 testes, 658 asserções, sem skips |
| PHPStan máximo | sem erros |
| PHP lint | 126 arquivos PHP e 3 módulos ES válidos |
| `composer validate --strict` | válido |
| `composer audit --locked` | sem advisories |
| Code Audit local (`scan --changed`) | 10 arquivos, 0 achados |
| git-meta antes do push funcional | 1 commit, 0 achados |
| `git diff --check` | sem erros |
| Consumidor por `git archive` | passou com dependências estáveis Packagist; arquivo distribuído instalado em `vendor/` |
| Autoload padrão e classmap autoritativo | passaram; override legado carregado em ambos |
| Catálogo e exemplos em `vendor/` | passaram; CSP, tenants, submits válidos/inválidos e sem JavaScript aprovados |
| Instalação mínima | passou com dependências obrigatórias; quick start executou |
| CI `51188406325` | 17 jobs aplicáveis verdes; 1 job de publicação de release pulado por não haver tag |
| Navegador real na CI | Ubuntu e Windows passaram; matriz Chrome executada nos oito tamanhos declarados pelo workflow |

`composer browser` local não iniciou o Chrome: o processo não expôs a porta DevTools. Isso é limitação deste ambiente local, não um defeito observado no pacote; os dois jobs de homologação real do navegador passaram na CI. A instalação de consumidor local usou o ZIP criado por `git archive` do SHA candidato e dependências estáveis do Packagist; não é uma alegação de instalação pública do próprio pacote pelo Packagist.

## 5. Arquivos alterados

- `src/Field/AbstractField.php` — assinatura compatível e novo método.
- `src/Definition/FormDefinition.php` — despacho por tipo de regra, mantendo agrupamento.
- `src/Field/HiddenField.php` — comentário corrigido.
- `tests/Unit/ValidatorRulesTest.php` — regressões L2 e de compatibilidade.
- `scripts/consumer-check.php` — smoke do pacote instalado e override legado.
- `README.md`, `CHANGELOG.md`, `docs/ARCHITECTURE.md`, `docs/ai/README.md` e `examples/ExampleForms.php` — documentação e uso atualizados.

## 6. Integração I1

O helper atual da I1 usa reflexão para chamar `rules()` com os objetos opacos. Com o contrato agora corretamente preservado, esse helper deve escolher `validatorRules()` no Form Builder 0.1.1; mantendo o ramo 0.1.0, a expectativa de `TypeError` permanece válida. Essa mudança é de código de teste/consumidor da I1, fora do repositório e da reserva desta auditoria. A integração I1 deve executar sua regressão novamente após essa migração; esta auditoria não atribui ao pacote um defeito na preservação da assinatura.

## 7. Referências e publicação

- SHA funcional aprovado: `090c70afddde9c98d8b911c44f88fd79f2bd969e`.
- CI: [run 51188406325](https://github.com/gouveatech/form-builder/actions/runs/51188406325).
- Commit funcional: `090c70afddde9c98d8b911c44f88fd79f2bd969e` (`fix(form-builder): preserve field rule override compatibility`).
- Não foi criada tag, release nem publicação Packagist nesta missão.
