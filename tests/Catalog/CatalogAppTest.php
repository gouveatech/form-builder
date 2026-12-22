<?php

declare(strict_types=1);

namespace GouveaTech\FormBuilder\Tests\Catalog;

use GouveaTech\FormBuilder\Examples\Catalog\CatalogApp;
use GouveaTech\FormBuilder\Examples\ExampleForms;
use GouveaTech\FormBuilder\Http\Input;
use GouveaTech\FormBuilder\Http\UploadedFile;
use GouveaTech\FormBuilder\Tests\Support\InMemoryCsrfStore;
use GouveaTech\Security\Csrf\CsrfProtector;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CatalogAppTest extends TestCase
{
    private CsrfProtector $csrf;
    private CatalogApp $app;
    /** @var list<string> */
    private array $temp = [];

    protected function setUp(): void
    {
        $this->csrf = new CsrfProtector(new InMemoryCsrfStore());
        $this->app = new CatalogApp($this->csrf);
    }

    protected function tearDown(): void
    {
        foreach ($this->temp as $path) {
            if (is_file($path)) {
                unlink($path);
            }
        }
    }

    /**
     * @param array<mixed> $query
     * @return array{status: int, headers: array<string, string>, body: string}
     */
    private function get(string $path, array $query = []): array
    {
        return $this->app->handle('GET', $path, $query, Input::fromArrays('GET', $query));
    }

    /**
     * @param array<mixed> $body
     * @param array<mixed> $files
     * @param array<mixed> $query
     * @return array{status: int, headers: array<string, string>, body: string}
     */
    private function post(string $path, string $form, array $body, array $files = [], array $query = []): array
    {
        $body = ['_fb' => $form, '_token' => $this->csrf->issueToken()] + $body;

        return $this->app->handle('POST', $path, $query, Input::fromArrays('POST', $query, $body, $files));
    }

    /** @return iterable<string, array{string, array<string, string>}> */
    public static function pages(): iterable
    {
        yield 'catalogue' => ['/', []];
        yield 'catalogue dark' => ['/', ['theme' => 'dark']];
        yield 'catalogue tenant' => ['/', ['tenant' => 'boreal', 'theme' => 'light']];
        yield 'tenants' => ['/tenants', []];
        yield 'windows' => ['/janelas', []];
        foreach (array_keys(ExampleForms::EXAMPLES) as $slug) {
            if ($slug !== 'erros') {
                yield 'example ' . $slug => ['/exemplos/' . $slug, ['tenant' => 'aurora']];
            }
        }
    }

    /** @param array<string, string> $query */
    #[DataProvider('pages')]
    public function testPagesRenderWithStrictCsp(string $path, array $query): void
    {
        $response = $this->get($path, $query);
        self::assertSame(200, $response['status'], $path);
        self::assertSame(CatalogApp::CSP, $response['headers']['Content-Security-Policy'] ?? null);
        self::assertStringNotContainsString('unsafe-', CatalogApp::CSP);
        self::assertStringStartsWith('<!DOCTYPE html>', $response['body']);
        self::assertDoesNotMatchRegularExpression('/<script(?![^>]*type="module"[^>]*src=)|<style|\sstyle=|\son[a-z]+=/i', $response['body']);
        self::assertStringContainsString('<meta name="viewport"', $response['body']);
    }

    public function testErrorExampleShowsErrors(): void
    {
        $response = $this->get('/exemplos/erros');
        self::assertSame(422, $response['status']);
        self::assertStringContainsString('role="alert"', $response['body']);
        self::assertStringContainsString('aria-invalid="true"', $response['body']);
    }

    public function testAssetsAreServed(): void
    {
        foreach (['/assets/foundation.css' => 'text/css', '/assets/ui.css' => 'text/css', '/assets/form-builder.css' => 'text/css', '/assets/tenant/aurora.css' => 'text/css', '/assets/js/form.mjs' => 'text/javascript', '/assets/js/mask.mjs' => 'text/javascript', '/assets/js/repeater.mjs' => 'text/javascript', '/assets/js/ui-dialog.mjs' => 'text/javascript'] as $path => $type) {
            $response = $this->get($path);
            self::assertSame(200, $response['status'], $path);
            self::assertStringStartsWith($type, $response['headers']['Content-Type'] ?? '', $path);
            self::assertNotSame('', $response['body']);
        }
        self::assertSame(404, $this->get('/assets/../composer.json')['status']);
        self::assertSame(404, $this->get('/assets/tenant/outro.css')['status']);
        self::assertSame(404, $this->get('/nada')['status']);
    }

    public function testValidSubmissionsAreShownAndDiscarded(): void
    {
        $cliente = $this->post('/exemplos/cliente', 'cliente', ['nome' => 'Ana Exemplo', 'tipo' => 'pf', 'cpf' => '529.982.247-25', 'email' => 'ana@exemplo.test', 'termos' => '1', 'uf' => 'SP']);
        self::assertSame(200, $cliente['status'], $cliente['body']);
        self::assertStringContainsString('52998224725', $cliente['body']);

        $produto = $this->post('/exemplos/produto', 'produto', ['nome' => 'Caneta', 'sku' => 'CAN-001', 'preco' => '10,00', 'custo' => '20,00', 'categoria' => 'papelaria', 'canais' => ['site']]);
        self::assertSame(422, $produto['status']);

        $financeiro = $this->post('/exemplos/financeiro', 'financeiro', ['descricao' => 'Serviço fictício', 'natureza' => 'receita', 'valor' => '1.000,00', 'entrada' => '100,00', 'parcelas' => '3', 'vencimento' => '2027-01-10']);
        self::assertSame(200, $financeiro['status'], $financeiro['body']);

        $repetiveis = $this->post('/exemplos/repetiveis', 'pedido', ['cliente' => 'Loja Fictícia', 'itens' => [['produto' => 'Caderno', 'quantidade' => '2', 'preco' => '15,90']], 'contatos' => [['nome' => 'Bia', 'telefones' => [['numero' => '(11) 98765-4321']]]]]);
        self::assertSame(200, $repetiveis['status'], $repetiveis['body']);
        self::assertStringContainsString('+5511987654321', $repetiveis['body']);
    }

    public function testMultitenantIgnoresHiddenAndReadonlyFields(): void
    {
        $response = $this->post('/exemplos/multitenant', 'solicitacao', ['solicitante' => 'Caio', 'valor' => '500,00', 'justificativa' => 'Teste sintético', 'desconto' => '99', 'limite' => '999999,00'], [], ['tenant' => 'aurora']);
        self::assertSame(200, $response['status'], $response['body']);
        self::assertStringNotContainsString('999999', $response['body']);
        self::assertStringNotContainsString('"desconto"', $response['body']);
    }

    public function testUploadExample(): void
    {
        $png = tempnam(sys_get_temp_dir(), 'fbc');
        self::assertIsString($png);
        file_put_contents($png, "\x89PNG\r\n\x1a\n" . str_repeat("\0", 32));
        $this->temp[] = $png;
        $response = $this->post('/exemplos/documentos', 'documentos', ['titular' => 'Ana', 'cpf' => '529.982.247-25'], ['identidade' => UploadedFile::fromTrustedPath($png, 'rg.png', 'image/png')]);
        self::assertSame(200, $response['status'], $response['body']);
        self::assertStringContainsString('image/png', $response['body']);
        self::assertStringNotContainsString($png, $response['body']);
    }

    public function testForgedTokenIsRejected(): void
    {
        $response = $this->app->handle('POST', '/exemplos/cliente', [], Input::fromArrays('POST', [], ['_fb' => 'cliente', '_token' => str_repeat('b', 43), 'nome' => 'X']));
        self::assertSame(403, $response['status']);
    }
}