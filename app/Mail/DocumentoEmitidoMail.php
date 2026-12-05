<?php

namespace App\Mail;

use App\DocumentoEmitido;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Str;

/**
 * E-mail com um documento emitido (recibo, ficha, atestado): mensagem, link de acesso
 * com validade e o documento anexado em HTML (abre no navegador para imprimir/salvar PDF).
 */
class DocumentoEmitidoMail extends Mailable
{
    use Queueable;
    use SerializesModels;

    public DocumentoEmitido $documento;
    public string $url;
    public string $assunto;
    public string $mensagem;

    public function __construct(DocumentoEmitido $documento, string $url, string $assunto, string $mensagem = '')
    {
        $this->documento = $documento;
        $this->url = $url;
        $this->assunto = $assunto;
        $this->mensagem = $mensagem;
    }

    public function build()
    {
        return $this->subject($this->assunto)
            ->view('mails.documento')
            ->with([
                'titulo' => $this->documento->titulo,
                'url' => $this->url,
                'mensagem' => $this->mensagem,
                'validoAte' => $this->documento->expires_at,
            ])
            ->attachData($this->documento->html, Str::slug($this->documento->titulo) . '.html', ['mime' => 'text/html']);
    }
}
