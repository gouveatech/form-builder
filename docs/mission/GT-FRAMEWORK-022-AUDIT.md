# GT-FRAMEWORK-022-AUDIT: Form Builder

**Retomada**
- Feito e provado: revisão independente e correções no SHA funcional `e40cb0703f21a8ace927e252f82bda3680b189e5`; CI 17/17 verde.
- Decisões fechadas: falhas de parsing só podem ser detectadas antes de parsers que colapsam chaves; CSRF não fornece idempotência; streams PSR-7 não seekable são recusados sem consumo.
- Bloqueio atual: nenhum para a auditoria; Packagist e release não fazem parte desta missão.
- Próximo passo: concluir o relatório e, depois, iniciar a auditoria separada de Introspection.

## Veredito

**APROVADO para a missão de release**, no SHA funcional `e40cb0703f21a8ace927e252f82bda3680b189e5`. A revisão encontrou dois defeitos corrigíveis, ambos corrigidos com regressões. A candidata continua sem tag, GitHub Release e publicação Packagist.

## Escopo e evidências

- Candidata implementada: `7c050d0` (relatório de implementação em `GT-FRAMEWORK-022.md`).
- Código final auditado: [`e40cb0703f21a8ace927e252f82bda3680b189e5`](https://github.com/gouveatech/form-builder/commit/e40cb0703f21a8ace927e252f82bda3680b189e5), autoria oficial Angelo Gouvea.
- Revisei os contratos e implementação de configuração, renderização e escaping, condições e acesso a campos, submissões, CSRF, repetidores, uploads, integrações opcionais, isolamento por escopo/tenant e instalação de consumidor.
- Reaproveitei as evidências de implementação e CI já existentes. Os novos testes cobrem especificamente os caminhos que a inspeção encontrou frágeis.

## Achados e correções

| Achado | Evidência e causa | Correção e regressão |
|---|---|---|
| Upload PSR-7 com stream não seekable podia ter bytes consumidos durante a inspeção do tipo. | PSR-7 permite streams não seekable; ler o cabeçalho não pode ser desfeito nesses streams. | `UploadedFile::fromPsr()` agora falha fechado com erro de upload antes de qualquer leitura; `head()` também não tenta ler streams não seekable. Regressão confirma o erro e que `read()` não é chamado. |
| `fromGlobals()` recebia `$_GET`/`$_POST` já normalizados pelo PHP e podia perder duplicatas escalares URL-encoded antes da detecção de poluição. | A forma de arrays do PHP não conserva a sequência original das chaves. | Query string e body `application/x-www-form-urlencoded` são analisados estritamente a partir dos dados brutos. O body acima de `post_max_size` é recusado. O consumidor HTTP isolado inclui POST com chave escalar duplicada e exige 400. |

### Observações de contrato

- O comportamento anterior não promete bloquear replay. O `CsrfProtector` usado pela integração valida o token até expirar, sem consumi-lo; CSRF e idempotência resolvem problemas diferentes. Operações não idempotentes continuam exigindo controle de duplicidade do consumidor quando necessário.
- PHP não expõe `php://input` para formulários multipart quando seu parser normal de uploads está habilitado. Assim, `fromGlobals()` não recupera duplicatas multipart já colapsadas em `$_POST`; um consumidor que exija essa garantia precisa rejeitá-las no parser anterior. `fromServerRequest()` também recebe um body já interpretado e não pode reconstruir informação descartada pelo parser PSR-7.
- A limitação dos dois caminhos de parsing está documentada. Isso não substitui escaping contextual nem validação do domínio.
- Streams PSR-7 não seekable são válidos pelo padrão, mas esta biblioteca os recusa no contrato de upload porque precisa inspecionar conteúdo sem corromper o stream original entregue ao consumidor. A regressão comprova que a recusa não consome bytes.

## Verificações

- PHPUnit integral local: **133 testes, 618 asserções**, sem falhas.
- PHPStan no nível máximo: passou.
- Composer `validate --strict`: passou.
- PHP lint: **125 arquivos PHP**; três módulos ES passaram suas verificações.
- `git diff --check`: passou.
- Code Audit: zero achados no conjunto alterado.
- `git-meta origin/main..HEAD`: zero achados; autoria oficial.
- Composer audit online na máquina local não conseguiu conectar ao Packagist pelo proxy local (`127.0.0.1:443`, conexão recusada). A auditoria online e Composer audit passaram nos jobs de CI.
- Consumidor Composer executado localmente não concluiu a instalação pela mesma limitação de rede. O job de CI do consumidor isolado passou com o archive do commit, dependências públicas estáveis e smoke HTTP; instalação mínima também passou.

## CI final

Push do SHA funcional `e40cb0703f21a8ace927e252f82bda3680b189e5`: [CI 51087366755](https://github.com/gouveatech/form-builder/actions/runs/51087366755), **17/17 jobs verdes**. Inclui PHP 8.1–8.5 em Ubuntu e Windows, consumidores Composer e instalação mínima em PHP 8.1/8.5 nos dois sistemas, homologação em navegador real em Ubuntu/Windows e Code Audit/git-meta.

## Limitações e escopo

- O resultado não afirma conformidade WCAG integral, nem cobertura de leitores de tela, Firefox, Safari ou dispositivos móveis reais; esses limites já constam na documentação da candidata.
- Não alterei UI nem qualquer outro pacote. Não acessei produção, não usei dados reais e não criei tag, release ou cadastro Packagist.
- A auditoria não identifica defeito corrigível conhecido em aberto no Form Builder.

