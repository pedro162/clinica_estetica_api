<?php

namespace Tests\Unit\Documento;

use App\Http\Controllers\Admin\DocumentoEmitidoController;
use PHPUnit\Framework\TestCase;

class SanitizeDocumentoHtmlTest extends TestCase
{
    private function sanitize(string $html): string
    {
        return DocumentoEmitidoController::sanitizeHtml($html);
    }

    public function testKeepsDocumentMarkupAndStyles(): void
    {
        $html = '<!DOCTYPE html><html lang="pt-BR"><head><meta charset="utf-8"><title>Recibo</title><style>.doc{color:#000}</style></head>'
            . '<body><div class="doc"><h1 class="doc-title">Recibo</h1><p>R$ 100,00</p></div></body></html>';

        $result = $this->sanitize($html);

        $this->assertStringContainsString('<style>.doc{color:#000}</style>', $result);
        $this->assertStringContainsString('<h1 class="doc-title">Recibo</h1>', $result);
        $this->assertStringContainsString('<meta charset="utf-8">', $result);
        $this->assertSame(1, substr_count($result, '<meta charset="utf-8">'));
    }

    public function testRemovesScriptsAndEmbeddedContent(): void
    {
        $result = $this->sanitize('<head></head><body><p>ok</p><script>alert(1)</script><SCRIPT src="x.js"></SCRIPT>'
            . '<iframe src="https://evil"></iframe><object data="x"></object><embed src="y"></body>');

        $this->assertStringContainsString('<p>ok</p>', $result);
        $this->assertStringNotContainsStringIgnoringCase('script', $result);
        $this->assertStringNotContainsStringIgnoringCase('iframe', $result);
        $this->assertStringNotContainsStringIgnoringCase('<object', $result);
        $this->assertStringNotContainsStringIgnoringCase('<embed', $result);
    }

    public function testRemovesInlineHandlersAndJavascriptUrls(): void
    {
        $result = $this->sanitize('<head></head><body><img src="data:image/png;base64,AA" onerror="alert(1)">'
            . '<a href="javascript:alert(1)" onclick=\'x()\'>link</a><div onmouseover=go()>d</div></body>');

        $this->assertStringNotContainsStringIgnoringCase('onerror', $result);
        $this->assertStringNotContainsStringIgnoringCase('onclick', $result);
        $this->assertStringNotContainsStringIgnoringCase('onmouseover', $result);
        $this->assertStringNotContainsStringIgnoringCase('javascript:', $result);
        $this->assertStringContainsString('src="data:image/png;base64,AA"', $result);
    }

    public function testRemovesRefreshAndBaseTags(): void
    {
        $result = $this->sanitize('<head><meta http-equiv="refresh" content="0;url=https://evil"><base href="https://evil/"><link rel="stylesheet" href="https://evil/x.css"></head><body></body>');

        $this->assertStringNotContainsStringIgnoringCase('refresh', $result);
        $this->assertStringNotContainsStringIgnoringCase('<base', $result);
        $this->assertStringNotContainsStringIgnoringCase('<link', $result);
    }
}
