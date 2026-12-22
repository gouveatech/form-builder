<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Examples;

use GouveaTech\FormBuilder\Definition\Form;
use GouveaTech\FormBuilder\Definition\FormDefinition;
use GouveaTech\FormBuilder\Field;
use GouveaTech\FormBuilder\Field\Condition;
use GouveaTech\FormBuilder\Layout\Fieldset;
use GouveaTech\FormBuilder\Layout\Group;
use GouveaTech\FormBuilder\Layout\Repeater;
use GouveaTech\FormBuilder\Layout\Section;
use GouveaTech\FormBuilder\Security\FieldAccess;
use GouveaTech\FormBuilder\Submission\ValidatedData;
use GouveaTech\FormBuilder\Upload\FileType;
use GouveaTech\FormBuilder\Upload\UploadRules;
use GouveaTech\Validator\Rules;

/**
 * The example forms of the catalogue. Every value is fictitious; nothing is ever stored.
 */
final class ExampleForms
{
    /** slug => title */
    public const EXAMPLES = [
        'cliente' => 'Cadastro de cliente',
        'colaborador' => 'Cadastro de colaborador',
        'empresa' => 'Cadastro de empresa',
        'produto' => 'Cadastro de produto',
        'conta' => 'Configuração de conta',
        'financeiro' => 'Lançamento financeiro',
        'documentos' => 'Upload de documentos',
        'repetiveis' => 'Pedido com itens repetíveis',
        'erros' => 'Formulário com erros de validação',
        'multitenant' => 'Solicitação multitenant',
    ];

    private function __construct()
    {
    }

    public static function for(string $slug): FormDefinition
    {
        return match ($slug) {
            'cliente', 'erros' => self::cliente(),
            'colaborador' => self::colaborador(),
            'empresa' => self::empresa(),
            'produto' => self::produto(),
            'conta' => self::conta(),
            'financeiro' => self::financeiro(),
            'documentos' => self::documentos(),
            'repetiveis' => self::repetiveis(),
            'multitenant' => self::multitenant('solicitacao'),
            default => throw new \InvalidArgumentException('Unknown example.'),
        };
    }

    public static function cliente(): FormDefinition
    {
        return Form::post('cliente')
            ->title('Cadastro de cliente')
            ->description('Pessoa física ou jurídica. Os campos de documento aparecem conforme o tipo escolhido.')
            ->add(
                Section::titled(
                    'Identificação',
                    Field::text('nome')->label('Nome completo')->required()->autocomplete('name')->maxLength(120)->columns(8),
                    Field::radioGroup('tipo', ['pf' => 'Pessoa física', 'pj' => 'Pessoa jurídica'])->label('Tipo de cliente')->required()->inline()->initial('pf')->columns(4),
                    Field::cpf('cpf')->label('CPF')->required()->hint('Somente números ou no formato 000.000.000-00.')->visibleWhen(Condition::equals('tipo', 'pf'))->columns(6),
                    Field::cnpj('cnpj')->label('CNPJ')->required()->visibleWhen(Condition::equals('tipo', 'pj'))->columns(6),
                    Field::date('nascimento')->label('Data de nascimento')->max('2008-12-31')->visibleWhen(Condition::equals('tipo', 'pf'))->columns(6),
                ),
                Section::titled(
                    'Contato',
                    Field::email('email')->label('E-mail')->required()->autocomplete('email')->columns(6),
                    Field::brazilianPhone('celular')->label('Celular')->autocomplete('tel-national')->columns(6),
                ),
                Fieldset::legend(
                    'Endereço',
                    Field::cep('cep')->label('CEP')->autocomplete('postal-code')->hint('Nenhuma consulta externa é feita.')->columns(3),
                    Field::text('logradouro')->label('Logradouro')->autocomplete('address-line1')->columns(7),
                    Field::text('numero')->label('Número')->maxLength(10)->columns(2),
                    Field::text('cidade')->label('Cidade')->autocomplete('address-level2')->columns(8),
                    Field::select('uf', self::ufs())->label('UF')->emptyOption('Selecione')->autocomplete('address-level1')->columns(4),
                ),
                Field::switch('newsletter')->label('Receber novidades por e-mail')->stateTexts('Sim', 'Não'),
                Field::checkbox('termos')->label('Li e aceito os termos de uso (fictícios)')->required(),
            )
            ->submit('salvar', 'Salvar cliente')
            ->cancel('Voltar ao catálogo', '/')
            ->build();
    }

    public static function colaborador(): FormDefinition
    {
        return Form::post('colaborador')
            ->title('Cadastro de colaborador')
            ->add(
                Field::text('nome')->label('Nome')->required()->columns(8),
                Field::cpf('cpf')->label('CPF')->required()->sensitive()->hint('Por segurança, o CPF não é reapresentado após um erro.')->columns(4),
                Field::email('email')->label('E-mail corporativo')->required()->rules('regex:/@exemplo\\.test$/')->message('regex', 'Use um e-mail do domínio exemplo.test.')->columns(6),
                Field::select('cargo', ['analista' => 'Analista', 'coordenador' => 'Coordenação', 'diretor' => 'Diretoria'])->label('Cargo')->required()->emptyOption('Selecione')->columns(6),
                Field::date('admissao')->label('Data de admissão')->required()->min('2000-01-01')->columns(4),
                Field::time('entrada')->label('Entrada')->columns(4),
                Field::time('saida')->label('Saída')->columns(4),
                Field::money('salario')->label('Salário (R$)')->required()->max('999999.99')->columns(6),
                Field::integer('dependentes')->label('Dependentes')->min(0)->max(20)->initial(0)->columns(6),
                Field::switch('ativo')->label('Colaborador ativo')->initial(true),
            )
            ->submit('salvar', 'Salvar colaborador')
            ->build();
    }

    public static function empresa(): FormDefinition
    {
        return Form::post('empresa')
            ->title('Cadastro de empresa')
            ->add(
                Field::text('razao_social')->label('Razão social')->required()->maxLength(150)->columns(8),
                Field::cnpj('cnpj')->label('CNPJ')->required()->hint('Aceita o CNPJ alfanumérico.')->columns(4),
                Field::text('fantasia')->label('Nome fantasia')->columns(6),
                Field::url('site')->label('Site')->placeholder('https://')->columns(6),
                Field::brazilianPhone('telefone')->label('Telefone')->columns(4),
                Field::cep('cep')->label('CEP')->columns(4),
                Field::date('fundacao')->label('Data de fundação')->columns(4),
                Field::select('porte', ['mei' => 'MEI', 'me' => 'Microempresa', 'epp' => 'Empresa de pequeno porte', 'demais' => 'Demais'])->label('Porte')->required()->emptyOption('Selecione')->columns(6),
                Field::multiSelect('segmentos', ['comercio' => 'Comércio', 'servicos' => 'Serviços', 'industria' => 'Indústria', 'agro' => 'Agronegócio'])->label('Segmentos')->maxSelected(3)->hint('Até 3 segmentos.')->columns(6),
            )
            ->submit('salvar', 'Salvar empresa')
            ->build();
    }

    public static function produto(): FormDefinition
    {
        return Form::post('produto')
            ->title('Cadastro de produto')
            ->add(
                Field::text('nome')->label('Nome do produto')->required()->maxLength(80)->columns(8),
                Field::text('sku')->label('SKU')->required()->validatorRules(Rules::regex('/^[A-Z0-9-]{4,20}$/'))->message('regex', 'Use de 4 a 20 letras maiúsculas, números ou hífen.')->columns(4),
                Field::textarea('descricao')->label('Descrição')->maxLength(500)->withCounter()->rows(4),
                Group::of(
                    Field::money('preco')->label('Preço de venda (R$)')->required()->columns(4),
                    Field::money('custo')->label('Custo (R$)')->columns(4),
                    Field::integer('estoque')->label('Estoque')->min(0)->max(100000)->columns(4),
                ),
                Field::decimal('peso')->label('Peso (kg)')->scale(3)->unsigned()->columns(4),
                Field::select('categoria', ['eletronicos' => 'Eletrônicos', 'casa' => 'Casa', 'papelaria' => 'Papelaria'])->label('Categoria')->required()->emptyOption('Selecione')->columns(4),
                Field::color('cor')->label('Cor de destaque')->initial('#1f6feb')->columns(4),
                Field::checkboxGroup('canais', ['loja' => 'Loja física', 'site' => 'Site', 'marketplace' => 'Marketplace'])->label('Canais de venda')->minSelected(1)->inline(),
                Field::range('relevancia', 0, 10)->label('Relevância na vitrine')->initial('5'),
                Field::switch('ativo')->label('Disponível para venda'),
            )
            ->validateWith(static fn (ValidatedData $data): array => self::costBelowPrice($data))
            ->submit('salvar', 'Salvar produto')
            ->secondary('rascunho', 'Salvar rascunho')
            ->build();
    }

    public static function conta(): FormDefinition
    {
        return Form::patch('conta')
            ->title('Configuração de conta')
            ->description('Enviado como PATCH com sobrescrita de método controlada.')
            ->add(
                Field::text('exibicao')->label('Nome de exibição')->required()->initial('Ana Exemplo')->columns(6),
                Field::email('email')->label('E-mail de acesso')->readonly()->initial('ana@exemplo.test')->hint('Alterado somente pelo suporte (somente leitura).')->columns(6),
                Fieldset::legend(
                    'Trocar senha',
                    Field::password('senha_atual')->label('Senha atual')->columns(12),
                    Field::password('nova_senha')->label('Nova senha')->newPassword()->confirmed()->minLength(10)->columns(6),
                    Field::password('nova_senha_confirmation')->label('Confirme a nova senha')->newPassword()->columns(6),
                )->hint('Deixe em branco para manter a senha atual. Senhas nunca são reapresentadas.'),
                Field::select('idioma', ['pt_BR' => 'Português (Brasil)', 'en' => 'English'])->label('Idioma')->initial('pt_BR')->columns(6),
                Field::radioGroup('tema', ['auto' => 'Automático', 'light' => 'Claro', 'dark' => 'Escuro'])->label('Tema')->initial('auto')->inline()->columns(6),
                Field::checkboxGroup('avisos', ['email' => 'E-mail', 'sms' => 'SMS', 'push' => 'Notificação no aplicativo'])->label('Receber avisos por')->initial(['email']),
                Field::switch('dois_fatores')->label('Verificação em duas etapas'),
            )
            ->submit('salvar', 'Salvar configurações')
            ->build();
    }

    public static function financeiro(): FormDefinition
    {
        return Form::post('financeiro')
            ->title('Lançamento financeiro')
            ->add(
                Field::text('descricao')->label('Descrição')->required()->columns(8),
                Field::radioGroup('natureza', ['receita' => 'Receita', 'despesa' => 'Despesa'])->label('Natureza')->required()->inline()->columns(4),
                Field::money('valor')->label('Valor total (R$)')->required()->min('0.01')->columns(4),
                Field::money('entrada')->label('Entrada (R$)')->columns(4),
                Field::integer('parcelas')->label('Parcelas')->min(1)->max(12)->initial(1)->columns(4),
                Field::decimal('juros')->label('Juros ao mês (%)')->scale(4)->unsigned()->max('20')->columns(4),
                Field::date('vencimento')->label('Primeiro vencimento')->required()->columns(4),
                Field::select('centro', ['adm' => 'Administrativo', 'com' => 'Comercial', 'ops' => 'Operações'])->label('Centro de custo')->emptyOption('Selecione')->columns(4),
                Field::textarea('observacao')->label('Observação')->maxLength(300)->withCounter()->rows(3),
            )
            ->validateWith(static fn (ValidatedData $data): array => self::entryBelowTotal($data))
            ->submit('lancar', 'Lançar')
            ->build();
    }

    public static function documentos(): FormDefinition
    {
        $image = UploadRules::accept(FileType::pdf(), FileType::png(), FileType::jpeg())->maxBytes(2_000_000);

        return Form::post('documentos')
            ->title('Upload de documentos')
            ->description('O tipo é verificado pelo conteúdo do arquivo, não pela extensão nem pelo tipo informado pelo navegador. Nada é gravado.')
            ->add(
                Field::text('titular')->label('Titular')->required()->columns(8),
                Field::cpf('cpf')->label('CPF do titular')->required()->columns(4),
                Field::file('identidade', $image)->label('Documento de identidade')->required(),
                Field::files('comprovantes', UploadRules::accept(FileType::pdf())->maxBytes(2_000_000)->maxFiles(3))->label('Comprovantes de endereço'),
            )
            ->submit('enviar', 'Enviar documentos')
            ->build();
    }

    public static function repetiveis(): FormDefinition
    {
        return Form::post('pedido')
            ->title('Pedido com itens repetíveis')
            ->description('Itens e contatos podem ser adicionados e removidos com ou sem JavaScript, dentro de limites explícitos.')
            ->add(
                Field::text('cliente')->label('Cliente')->required(),
                Repeater::of(
                    'itens',
                    'Itens do pedido',
                    10,
                    Field::text('produto')->label('Produto')->required()->columns(6),
                    Field::integer('quantidade')->label('Quantidade')->required()->min(1)->max(999)->columns(3),
                    Field::money('preco')->label('Preço unitário (R$)')->required()->columns(3),
                )->min(1)->itemLabel('Item :number'),
                Repeater::of(
                    'contatos',
                    'Contatos de entrega',
                    3,
                    Field::text('nome')->label('Nome')->required()->columns(6),
                    Field::select('tipo', ['comercial' => 'Comercial', 'entrega' => 'Entrega'])->label('Tipo')->columns(6),
                    Repeater::of('telefones', 'Telefones', 2, Field::brazilianPhone('numero')->label('Número')->required())->itemLabel('Telefone :number'),
                )->itemLabel('Contato :number')->initialItems(0),
            )
            ->submit('enviar', 'Enviar pedido')
            ->build();
    }

    public static function multitenant(string $name): FormDefinition
    {
        return Form::post($name)
            ->title('Solicitação de crédito')
            ->description('O mesmo formulário com regras de acesso diferentes por tenant.')
            ->add(
                Field::text('solicitante')->label('Solicitante')->required()->columns(8),
                Field::money('limite')->label('Limite atual (R$)')->initial('5000.00')->columns(4),
                Field::money('valor')->label('Valor solicitado (R$)')->required()->min('100')->columns(6),
                Field::decimal('desconto')->label('Desconto negociado (%)')->scale(2)->unsigned()->max('15')->columns(6),
                Field::textarea('justificativa')->label('Justificativa')->required()->maxLength(400)->withCounter(),
            )
            ->submit('enviar', 'Enviar solicitação')
            ->build();
    }

    /** Field access per fictitious tenant: what each tenant may see and change. */
    public static function accessFor(?string $tenant): FieldAccess
    {
        return match ($tenant) {
            'aurora' => FieldAccess::allowAll()->hide('desconto')->readOnly('limite'),
            'boreal' => FieldAccess::allowAll()->readOnly('limite', 'desconto'),
            default => FieldAccess::allowAll()->readOnly('limite'),
        };
    }

    /**
     * A deliberately invalid synthetic submission of the customer form, for the error example.
     *
     * @return array<string, string>
     */
    public static function invalidCliente(): array
    {
        return [
            'nome' => 'A',
            'tipo' => 'pf',
            'cpf' => '111.111.111-11',
            'nascimento' => '2015-02-30',
            'email' => 'ana@',
            'celular' => '(00) 1234-5678',
            'cep' => '123',
            'logradouro' => str_repeat('Rua muito longa ', 4),
            'numero' => '12',
            'cidade' => 'Cidade Fictícia',
            'uf' => 'XX',
        ];
    }

    /** @return array<string, string> */
    private static function ufs(): array
    {
        $ufs = [];
        foreach (['AC', 'AL', 'AP', 'AM', 'BA', 'CE', 'DF', 'ES', 'GO', 'MA', 'MT', 'MS', 'MG', 'PA', 'PB', 'PR', 'PE', 'PI', 'RJ', 'RN', 'RS', 'RO', 'RR', 'SC', 'SP', 'SE', 'TO'] as $uf) {
            $ufs[$uf] = $uf;
        }

        return $ufs;
    }

    /** @return array<string, string> */
    private static function costBelowPrice(ValidatedData $data): array
    {
        $price = $data->decimal('preco');
        $cost = $data->decimal('custo');
        if ($price !== null && $cost !== null && \GouveaTech\FormBuilder\Support\Decimal::compare($cost, $price) > 0) {
            return ['custo' => 'O custo não pode ser maior que o preço de venda.'];
        }

        return [];
    }

    /** @return array<string, string> */
    private static function entryBelowTotal(ValidatedData $data): array
    {
        $total = $data->decimal('valor');
        $entry = $data->decimal('entrada');
        if ($total !== null && $entry !== null && \GouveaTech\FormBuilder\Support\Decimal::compare($entry, $total) >= 0) {
            return ['entrada' => 'A entrada deve ser menor que o valor total.'];
        }

        return [];
    }
}
