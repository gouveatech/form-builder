<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Text;

/**
 * Built-in texts of the form builder in English and Brazilian Portuguese.
 *
 * Error messages never contain the submitted value (only labels and limits), so documents, passwords and
 * tokens do not leak into pages or logs. Keys are "fb.error.<code>" and "fb.ui.<name>".
 */
final class Messages
{
    public const EN = [
        'fb.error.invalid_type' => 'The value sent for :attribute has an invalid format.',
        'fb.error.invalid_text' => ':attribute contains invalid characters.',
        'fb.error.too_long' => ':attribute must have at most :max characters.',
        'fb.error.too_short' => ':attribute must have at least :min characters.',
        'fb.error.invalid_option' => 'Choose a valid option for :attribute.',
        'fb.error.duplicate_value' => ':attribute has a repeated option.',
        'fb.error.too_many_selected' => 'Choose at most :max options for :attribute.',
        'fb.error.too_few_selected' => 'Choose at least :min options for :attribute.',
        'fb.error.accepted' => 'Check “:attribute” to continue.',
        'fb.error.invalid_integer' => ':attribute must be a whole number.',
        'fb.error.invalid_number' => ':attribute must be a number.',
        'fb.error.too_many_decimals' => ':attribute accepts at most :scale decimal places.',
        'fb.error.number_too_small' => ':attribute must be at least :min.',
        'fb.error.number_too_large' => ':attribute must be at most :max.',
        'fb.error.number_step' => ':attribute must be a multiple of :step.',
        'fb.error.negative_not_allowed' => ':attribute cannot be negative.',
        'fb.error.invalid_date' => ':attribute must be a valid date.',
        'fb.error.invalid_time' => ':attribute must be a valid time.',
        'fb.error.invalid_datetime' => ':attribute must be a valid date and time.',
        'fb.error.date_too_early' => ':attribute must be on or after :min.',
        'fb.error.date_too_late' => ':attribute must be on or before :max.',
        'fb.error.invalid_email' => ':attribute must be a valid e-mail address.',
        'fb.error.invalid_url' => ':attribute must be a valid http or https address.',
        'fb.error.invalid_phone' => ':attribute must be a valid telephone number.',
        'fb.error.invalid_color' => ':attribute must be a colour in the #rrggbb format.',
        'fb.error.invalid_cpf' => ':attribute is not a valid CPF.',
        'fb.error.invalid_cnpj' => ':attribute is not a valid CNPJ.',
        'fb.error.invalid_cep' => ':attribute is not a valid CEP.',
        'fb.error.required' => ':attribute is required.',
        'fb.error.too_many_items' => ':attribute accepts at most :max items.',
        'fb.error.too_few_items' => ':attribute needs at least :min items.',
        'fb.error.file_upload_error' => 'The file for :attribute could not be received. Send it again.',
        'fb.error.file_too_large' => 'The file for :attribute must be at most :max.',
        'fb.error.file_empty' => 'The file for :attribute is empty.',
        'fb.error.file_type_not_allowed' => 'The file for :attribute must be of type :types.',
        'fb.error.too_many_files' => 'Send at most :max files for :attribute.',
        'fb.error.invalid' => ':attribute is invalid.',
        'fb.ui.error_prefix' => 'Error:',
        'fb.ui.summary_title' => 'Fix the following problems:',
        'fb.ui.summary_title_one' => 'Fix the following problem:',
        'fb.ui.required_legend' => 'indicates a required field.',
        'fb.ui.add_item' => 'Add :item',
        'fb.ui.remove_item' => 'Remove :item',
        'fb.ui.item_label' => 'Item :number',
        'fb.ui.no_items' => 'No items added.',
        'fb.ui.file_resend' => 'For your security, files are never kept: select them again.',
        'fb.ui.selected_value' => 'Selected value:',
        'fb.ui.rejected_csrf' => 'The form expired. Review the data and send it again.',
        'fb.ui.rejected_method' => 'The form was sent in an unexpected way. Send it again.',
        'fb.ui.rejected_too_large' => 'The form sent too much data. Reduce the content and send it again.',
        'fb.ui.rejected_malformed' => 'The form data could not be read. Send it again.',
        'fb.ui.rejected_action' => 'The requested action is not available. Send the form again.',
        'fb.ui.characters_left' => ':count characters left.',
        'fb.ui.items_left' => 'At most :max items.',
        'fb.ui.switch_on' => 'On',
        'fb.ui.switch_off' => 'Off',
        'fb.ui.submit' => 'Send',
        'fb.ui.close' => 'Close',
        'fb.ui.files_selected' => 'Accepted: :types. Up to :max each.',
    ];

    public const PT_BR = [
        'fb.error.invalid_type' => 'O valor enviado para :attribute tem formato inválido.',
        'fb.error.invalid_text' => ':attribute contém caracteres inválidos.',
        'fb.error.too_long' => ':attribute deve ter no máximo :max caracteres.',
        'fb.error.too_short' => ':attribute deve ter no mínimo :min caracteres.',
        'fb.error.invalid_option' => 'Escolha uma opção válida para :attribute.',
        'fb.error.duplicate_value' => ':attribute tem uma opção repetida.',
        'fb.error.too_many_selected' => 'Escolha no máximo :max opções para :attribute.',
        'fb.error.too_few_selected' => 'Escolha no mínimo :min opções para :attribute.',
        'fb.error.accepted' => 'Marque “:attribute” para continuar.',
        'fb.error.invalid_integer' => ':attribute deve ser um número inteiro.',
        'fb.error.invalid_number' => ':attribute deve ser um número.',
        'fb.error.too_many_decimals' => ':attribute aceita no máximo :scale casas decimais.',
        'fb.error.number_too_small' => ':attribute deve ser no mínimo :min.',
        'fb.error.number_too_large' => ':attribute deve ser no máximo :max.',
        'fb.error.number_step' => ':attribute deve ser múltiplo de :step.',
        'fb.error.negative_not_allowed' => ':attribute não pode ser negativo.',
        'fb.error.invalid_date' => ':attribute deve ser uma data válida.',
        'fb.error.invalid_time' => ':attribute deve ser um horário válido.',
        'fb.error.invalid_datetime' => ':attribute deve ser uma data e hora válidas.',
        'fb.error.date_too_early' => ':attribute deve ser igual ou posterior a :min.',
        'fb.error.date_too_late' => ':attribute deve ser igual ou anterior a :max.',
        'fb.error.invalid_email' => ':attribute deve ser um endereço de e-mail válido.',
        'fb.error.invalid_url' => ':attribute deve ser um endereço http ou https válido.',
        'fb.error.invalid_phone' => ':attribute deve ser um telefone válido.',
        'fb.error.invalid_color' => ':attribute deve ser uma cor no formato #rrggbb.',
        'fb.error.invalid_cpf' => ':attribute não é um CPF válido.',
        'fb.error.invalid_cnpj' => ':attribute não é um CNPJ válido.',
        'fb.error.invalid_cep' => ':attribute não é um CEP válido.',
        'fb.error.required' => 'Preencha :attribute.',
        'fb.error.too_many_items' => ':attribute aceita no máximo :max itens.',
        'fb.error.too_few_items' => ':attribute precisa de no mínimo :min itens.',
        'fb.error.file_upload_error' => 'O arquivo de :attribute não pôde ser recebido. Envie-o novamente.',
        'fb.error.file_too_large' => 'O arquivo de :attribute deve ter no máximo :max.',
        'fb.error.file_empty' => 'O arquivo de :attribute está vazio.',
        'fb.error.file_type_not_allowed' => 'O arquivo de :attribute deve ser do tipo :types.',
        'fb.error.too_many_files' => 'Envie no máximo :max arquivos em :attribute.',
        'fb.error.invalid' => ':attribute é inválido.',
        'fb.ui.error_prefix' => 'Erro:',
        'fb.ui.summary_title' => 'Corrija os problemas abaixo:',
        'fb.ui.summary_title_one' => 'Corrija o problema abaixo:',
        'fb.ui.required_legend' => 'indica campo obrigatório.',
        'fb.ui.add_item' => 'Adicionar :item',
        'fb.ui.remove_item' => 'Remover :item',
        'fb.ui.item_label' => 'Item :number',
        'fb.ui.no_items' => 'Nenhum item adicionado.',
        'fb.ui.file_resend' => 'Por segurança, arquivos nunca são guardados: selecione-os novamente.',
        'fb.ui.selected_value' => 'Valor selecionado:',
        'fb.ui.rejected_csrf' => 'O formulário expirou. Revise os dados e envie novamente.',
        'fb.ui.rejected_method' => 'O formulário foi enviado de forma inesperada. Envie novamente.',
        'fb.ui.rejected_too_large' => 'O formulário enviou dados demais. Reduza o conteúdo e envie novamente.',
        'fb.ui.rejected_malformed' => 'Os dados do formulário não puderam ser lidos. Envie novamente.',
        'fb.ui.rejected_action' => 'A ação solicitada não está disponível. Envie o formulário novamente.',
        'fb.ui.characters_left' => 'Restam :count caracteres.',
        'fb.ui.items_left' => 'No máximo :max itens.',
        'fb.ui.switch_on' => 'Ligado',
        'fb.ui.switch_off' => 'Desligado',
        'fb.ui.submit' => 'Enviar',
        'fb.ui.close' => 'Fechar',
        'fb.ui.files_selected' => 'Aceitos: :types. Até :max cada.',
    ];

    private function __construct()
    {
    }

    /** @return array<string, string> */
    public static function for(string $locale): array
    {
        return self::isPortuguese($locale) ? self::PT_BR : self::EN;
    }

    public static function isPortuguese(string $locale): bool
    {
        return preg_match('/\Apt(?:[_-]|\z)/i', $locale) === 1;
    }

    /** Validator locale ("en" or "pt_BR") for a form locale. */
    public static function validatorLocale(string $locale): string
    {
        return self::isPortuguese($locale) ? 'pt_BR' : 'en';
    }
}
