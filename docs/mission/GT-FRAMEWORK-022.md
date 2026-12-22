# GT-FRAMEWORK-022: Form Builder

**Retomada**
- Feito e provado: candidata v0.1.0 em `main`. SHA funcional final `7c050d0`, com CI 17/17 verde (run 51050017113).
- Decisões fechadas: dependências obrigatórias são ui, validator e security. As integrações opcionais são brazilian-data, money, i18n, assets e psr/http-message. A grade da UI não foi alterada: o espaçamento entre colunas é limitado na camada `gt-fb`.
- Bloqueio atual: nenhum.
- Próximo passo: auditoria independente. Tag, GitHub Release e Packagist ficam para uma missão separada.

| Item | Valor |
|---|---|
| Agente | Claudinho (Claude Code) |
| Repositório | https://github.com/gouveatech/form-builder |
| Versão candidata | 0.1.0, sem tag, sem GitHub Release e sem Packagist |
| Commits | `c48706a`, `dc50a91`, `d969342`, `7c050d0` (último commit funcional) e o commit deste relatório |
| Identidade | Angelo Gouvea `<256850759+angelogouvea-lab@users.noreply.github.com>`, sem coautoria |

## 1. Funcionalidades

- **Definição declarativa.**
  - Construtor fluente `Form` gera uma `FormDefinition` imutável, validada no `build()`.
  - O `build()` recusa: nomes duplicados, limites estourados, upload em GET, repetidores profundos demais, condições cíclicas ou fora do nível, confirmação de senha sem campo, regras para campos inexistentes, ações duplicadas e URLs perigosas.
- **Configuração estruturada.**
  - `FormConfig::fromArray()` aceita só dados inertes. Chaves desconhecidas, objetos, closures, floats e nomes de classe são recusados.
  - Os tipos vêm de um `FieldTypeRegistry` controlado em código.
- **24 campos:** texto, e-mail, senha, telefone, URL, número, inteiro, decimal, dinheiro, data, hora, data e hora, textarea, select, multisseleção, checkbox, grupo de checkboxes, grupo de rádio, switch, oculto, arquivo, múltiplos arquivos, faixa (range) e cor.
- **Campos brasileiros** (via gouveatech/brazilian-data, opcional):
  - CPF, CNPJ (inclusive alfanumérico), CEP e telefone brasileiro em E.164.
  - Dinheiro sempre como decimal em string; `Money` quando gouveatech/money está instalado.
  - Nenhuma consulta externa.
- **Layout:**
  - seções, fieldsets, grupos e repetidores sobre a grade de 12 colunas da UI, com span de 1 a 12 e container queries;
  - wrappers de card e de diálogo;
  - temas claro, escuro e automático, e temas por tenant, herdados do `RenderScope` da UI.
- **Processamento:**
  - CSRF oficial, limites estruturais, rejeição de poluição de parâmetros e override de método controlado;
  - condições reavaliadas no servidor e acesso por campo;
  - normalização, regras do Validator e validadores entre campos;
  - repetidores sem JavaScript e resultado tipado (`ValidatedData`).
- **Uploads:** tamanho, quantidade, assinatura e extensão são conferidos. O MIME do navegador é ignorado, e nada é gravado.
- **Acessibilidade:** label/for, fieldset/legend, `aria-describedby`, `aria-invalid` e resumo de erros navegável. Também foco visível, indicação de obrigatoriedade, movimento reduzido e cores forçadas.
- **JavaScript progressivo:** `form.mjs`, `mask.mjs` e `repeater.mjs`, módulos ES sem eval, sem HTML em string e sem código inline.
- **i18n:** mensagens em inglês e português do Brasil sem ext-intl, mais o `I18nTextResolver` opcional.
- **Catálogo executável** com todos os campos e estados, dois tenants, card e diálogo, e 10 exemplos com dados fictícios. Funciona a partir de `vendor/`.

## 2. Contratos públicos

- **Definição:** `Definition\Form`, `FormDefinition`, `HttpMethod`, `Action`, `Limits`.
- **Campos:** `Field` (fábrica), `Field\FieldInterface`, `AbstractField` e subclasses, `Condition`, `FieldOptions`, `Normalized`, `NormalizationContext`, `InputShape`.
- **Layout:** `Layout\Section`, `Fieldset`, `Group`, `Repeater`, `ElementInterface`.
- **Renderização:** `Render\FormRenderer`, `RenderOptions`, `FieldRendererInterface`, `FieldRendererRegistry`, `FieldView`, `RenderContext`.
- **Entrada:** `Http\Input` (`fromGlobals`, `fromUrlEncoded`, `fromArrays`, `fromServerRequest`), `Http\UploadedFile`.
- **Submissão:** `Submission\FormProcessor`, `ProcessOptions`, `SubmissionResult`, `SubmissionStatus`, `Rejection`, `FormState`, `ErrorBag`, `FieldError`, `ValidatedData`, `RepeaterAction`.
- **Acesso:** `Security\FieldAccessInterface`, `FieldAccess`.
- **Upload:** `Upload\UploadRules`, `FileType` (inclusive `custom()`).
- **Configuração:** `Config\FormConfig`, `FieldTypeRegistry`, `ConfigReader`.
- **Textos:** `Text\Text`, `TextResolverInterface`, `DefaultTextResolver`.
- **Recursos e integrações:** `FormBuilderResources`, `Integration\I18n\I18nTextResolver`, `Integration\Assets\FormBuilderAssets`.
- **Exceções:** todas implementam `Exception\FormBuilderException`.
- **Internos** (`@internal`, fora do contrato): `Submission\Run`, `Render\RenderRun`, `Render\BuiltinFieldRenderer`, `Render\Markup`, `Support\*`.

## 3. Dependências

| Pacote | Restrição | Versão no lock | Tipo |
|---|---|---|---|
| php | `>=8.1 <8.6` | | obrigatória |
| gouveatech/ui | `^0.1.1` | v0.1.1 (traz design-system v0.1.0) | obrigatória |
| gouveatech/validator | `^0.1.0` | v0.1.0 | obrigatória |
| gouveatech/security | `^0.1.0` | v0.1.0 | obrigatória |
| gouveatech/brazilian-data | `^0.2.0` | v0.2.0 | opcional (dev e suggest) |
| gouveatech/money | `^0.1.0` | v0.1.0 | opcional |
| gouveatech/i18n | `^0.1.0` | v0.1.0 | opcional |
| gouveatech/assets | `^0.1.0` | v0.1.0 | opcional |
| psr/http-message, nyholm/psr7 | `^2.0`, `^1.8` | | opcional, testes |

- Todas as versões são estáveis e vêm do Packagist.
- Examinei também HTTP, MVC, Core, Session, Multitenant e Money. Não criei dependência de HTTP, MVC, Core, Session nem Multitenant: o pacote recebe PSR-7 ou superglobais, o isolamento por tenant vem do `RenderScope` da UI e do `FieldAccessInterface`, e a sessão é consumida pelo store de CSRF do Security.
- Nenhum outro pacote foi modificado.

## 4. Testes e regressões

- **PHPUnit:** 132 testes e 616 asserções, com `--fail-on-skipped`, em PHP 8.1 a 8.5, no Ubuntu e no Windows.
  - `FieldsTest`: normalização de todos os campos.
  - `DefinitionTest`: 21 definições inválidas e 12 configurações inválidas ou com tentativa de injeção.
  - `ProcessorTest`:
    - CSRF ausente, forjado ou em array;
    - override de método;
    - poluição de parâmetros e confusão entre escalar e array;
    - limites estruturais;
    - mass assignment;
    - campos readonly, disabled e ocultos por acesso;
    - adulteração de campo oculto;
    - condições reavaliadas no servidor;
    - repetidores (adicionar, remover, limites, chaves inválidas);
    - ações e validadores entre campos.
  - `RendererTest`:
    - acessibilidade estrutural: labels, ids únicos, `aria-describedby` sem referência quebrada;
    - ausência de script, style e handlers inline;
    - escape contra XSS;
    - 10 atributos proibidos;
    - resumo de erros e repetidores;
    - id duplicado no escopo e CSRF obrigatório para renderizar;
    - card e diálogo, e renderizador personalizado.
  - `IntegrationTest`:
    - i18n com fallback;
    - catálogo do Assets;
    - PSR-7 com upload disfarçado e extensão errada;
    - limites de upload;
    - campos brasileiros e dinheiro.
  - `CatalogAppTest`: todas as rotas, o cabeçalho CSP, envios válidos e inválidos dos exemplos, multitenant, upload e token forjado (403).
- **PHPStan** no nível máximo, sem baseline: 0 erros (src, tests, scripts, examples).
- **Lint:** 125 arquivos PHP, e os 3 módulos ES sem construções proibidas.
- **Composer:** `validate --strict` válido; `audit --locked` online sem alertas.
- **Code Audit:** 0 achados em cada commit. git-meta: 0 achados (identidade oficial, sem coautoria). O job de Code Audit da CI está verde.
- **Consumidor isolado** (`scripts/consumer-check.php`, PHP 8.1 e 8.5, Ubuntu e Windows):
  - instala o `git archive` do HEAD com dependências estáveis do Packagist;
  - confere o conjunto de arquivos distribuídos;
  - roda o smoke test e o quickstart a partir de `vendor/`;
  - serve o catálogo a partir de `vendor/gouveatech/form-builder` com requisições HTTP reais: CSP, assets, dois tenants, 422 com resumo, cookie HttpOnly e SameSite=Strict, envio válido sem JS, envio inválido, 403 sem sessão e array em campo escalar.
- **Instalação mínima** (`scripts/minimal-check.php`): só as dependências obrigatórias, rodando com `php -n` (sem ext-intl). O núcleo funciona, e cada recurso opcional lança `MissingIntegrationException` com o pacote a instalar.

### Defeitos encontrados e corrigidos nesta missão

1. Regras do consumidor como `max:40` num campo de texto derrubavam o Validator (`InvalidSchemaException`), porque faltava a regra de tipo. Cada família de campos agora entrega o tipo: string, integer, numeric ou boolean. Regressão: `ProcessorTest`.
2. O resumo de erros apontava para o fieldset dos grupos de rádio e checkbox, e não para a primeira opção: o código comparava o nome de tipo errado. Regressão: `RendererTest::testErrorsAreAnnouncedAndLinked`.
3. Campos de repetidores aninhados transbordavam a 320 px. Os 11 espaços fixos de 24 px da grade da UI eram mais largos que a grade aninhada. Corrigido com `column-gap: min(..., 100% / 12)` na camada `gt-fb`. Regressão: matriz do navegador.
4. Campos de data e hora perdiam o anel de foco nos segmentos internos e no botão de calendário. Corrigido com `:focus-within`. Regressão: navegação por teclado no navegador.
5. O catálogo sem brazilian-data e money terminava em erro fatal. Agora responde 500 com a instrução de instalação.
6. No Windows da CI, o `session.save_path` passado sem aspas era truncado no `~` do caminho curto (`RUNNER~1`). Agora vai entre aspas, e o router explica quando a sessão não abre.
7. A verificação no Edge falhava na limpeza do perfil temporário, porque o Edge mantém arquivos abertos por alguns instantes depois de fechar. Agora a remoção tenta de novo por alguns segundos.
8. A mensagem de aceite ficava estranha ("É preciso aceitar Li e aceito…"). Reescrevi para "Marque “…” para continuar."

## 5. Evidências de navegador

| Ambiente | Navegador | Resultado |
|---|---|---|
| Local, Windows 11 | Chrome 159.0.8154.110 (headless, CDP) | aprovado, 272 navegações na matriz |
| Local, Windows 11 | Microsoft Edge 159.0.4402.55 (headless, CDP) | aprovado, 272 navegações na matriz |
| CI ubuntu-latest | Chrome do runner | aprovado (run 51050017113) |
| CI windows-latest | Chrome do runner | aprovado (run 51050017113) |

Cenários executados por `scripts/browser-check.php`:

- **Matriz:** 17 páginas (catálogo, catálogo claro, escuro, Aurora e Boreal escuro, tenants, card e diálogo, e os 10 exemplos) × esquemas claro e escuro × 8 larguras (1920, 1440, 1366, 1280, 1024, 768, 390, 320).
  - Sem scroll horizontal.
  - Cores de página, texto e ação iguais às do Design System ou do tenant.
  - `color-scheme` correto: o tema automático segue o sistema.
  - Contraste de texto e de bordas de controle medido no render.
  - Zero violação de CSP, erro de console ou exceção. Na página de erros, só o 422 intencional é tolerado.
- **Dois tenants na mesma página:** cores de ação distintas e iguais às esperadas, sem ids duplicados.
- **Controle positivo de CSP:** as violações deliberadas são detectadas.
- **Estado de erro** (390 px, claro e escuro): resumo focado, links que levam o foco ao campo, `aria-invalid`, texto em todos os erros e contraste.
- **Valores e labels longos a 320 px:** sem transbordo.
- **Teclado:** 14 paradas de Tab, todas com anel de foco visível e contraste ≥ 3:1. Setas escolhem uma opção de rádio, e o campo condicional reage.
- **Máscaras** com digitação real: CNPJ e celular.
- **Repetidor com JS** sem ida ao servidor e sem ids duplicados. **Diálogo:** foco interno, modal, Escape fecha.
- **Sem JavaScript:** envio inválido, envio válido, repetidor pelo servidor e campos condicionais visíveis.
- **Movimento reduzido e cores forçadas.**

Capturas e relatório JSON ficam em `build/browser/`, e na CI como artefato `browser-report-*`.

## 6. Limitações técnicas reais

- Um `<input type="date">` não consegue reapresentar uma data impossível, como 2015-02-30: o navegador descarta o valor. O erro aparece no campo e no resumo, mas o valor digitado não volta. É limitação da plataforma HTML.
- A acessibilidade foi verificada por automação no Chromium (Chrome e Edge). Leitores de tela, Firefox, Safari e dispositivos móveis reais não foram testados. O `docs/ACCESSIBILITY.md` não declara conformidade WCAG integral.
- A detecção de tipo identifica o formato pela assinatura e pela extensão, mas não é antivírus. A varredura e a gravação dos arquivos são do consumidor, como documentado no THREAT-MODEL.
- O `CsrfProtector` do gouveatech/security valida sem consumir o token, que vale até expirar. É comportamento do pacote Security, não alterado aqui.
- A grade da UI v0.1.1 tem espaçamento fixo. O Form Builder compensa isso na própria camada. Fica como sugestão para uma futura versão da UI, não como defeito deste pacote.

## 7. Diretórios alterados

- Somente `C:\xampp\htdocs\gouveatech\form-builder`, que era um repositório novo. Nenhum outro pacote foi tocado.
- Os temporários foram removidos: os consumidores em `%TEMP%`, os perfis de navegador em `.gt-browser/` e os scripts de depuração no scratchpad.
- Não verifiquei o proprietário NTFS dos arquivos criados e não vi anomalia de permissão.

## 8. CI final

- Run 51050017113 no commit `7c050d0`: 17/17 jobs verdes.
  - Qualidade em PHP 8.1 a 8.5 × Ubuntu e Windows.
  - Navegador real em Ubuntu e Windows.
  - Consumidor e instalação mínima em PHP 8.1 e 8.5 × Ubuntu e Windows.
  - Code Audit e git-meta.
- O commit deste relatório altera só `docs/mission/`, que fica fora do pacote distribuído. A CI dele é conferida depois do push.
