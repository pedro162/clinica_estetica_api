<?php

namespace App\Http\Controllers\Admin;

use App\Classes\ApiResponseClass;
use App\DocumentoEmitido;
use App\Http\Controllers\Controller;
use App\Mail\DocumentoEmitidoMail;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Compartilhamento de documentos (recibos, fichas, atestados) por link, e-mail e WhatsApp.
 *
 *  - compartilhar (autenticado): guarda o HTML do documento, gera um link com validade
 *    e, no canal "email", envia o e-mail pelo SMTP configurado no .env. No WhatsApp o
 *    front abre a conversa (wa.me) com a mensagem e o link.
 *  - publico (sem login): exibe o documento a partir do token do link, enquanto válido.
 *    O token só existe no link; no banco fica apenas o hash.
 */
class DocumentoEmitidoController extends Controller
{
    protected const DIAS_VALIDADE_PADRAO = 7;
    protected const DIAS_VALIDADE_MAXIMO = 30;
    protected const HTML_MAX_BYTES = 2 * 1024 * 1024;

    public function compartilhar(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'tipo' => ['required', Rule::in(DocumentoEmitido::TIPOS)],
            'referencia' => 'nullable|string|max:100',
            'referencia_id' => 'nullable|integer|min:1',
            'pessoa_id' => 'nullable|integer|exists:App\Pessoa,id',
            'titulo' => 'required|string|max:255',
            'html' => 'required|string|max:' . self::HTML_MAX_BYTES,
            'dias_validade' => 'nullable|integer|min:1|max:' . self::DIAS_VALIDADE_MAXIMO,
            'canal' => ['required', Rule::in(DocumentoEmitido::CANAIS)],
            'destino' => 'nullable|string|max:255|required_if:canal,email|required_if:canal,whatsapp',
            'assunto' => 'nullable|string|max:255',
            'mensagem' => 'nullable|string|max:5000',
        ], [
            'tipo.*' => __('documento.type_invalid'),
            'titulo.*' => __('documento.title_required'),
            'html.max' => __('documento.too_large'),
            'html.*' => __('documento.content_required'),
            'dias_validade.*' => __('documento.validity_invalid', ['max' => self::DIAS_VALIDADE_MAXIMO]),
            'canal.*' => __('documento.channel_invalid'),
            'destino.*' => __('documento.destination_required'),
        ]);

        if ($validator->fails()) {
            return $this->error(implode("\n", array_unique($validator->errors()->all())), JsonResponse::HTTP_UNPROCESSABLE_ENTITY);
        }

        $dados = $validator->validated();
        $canal = $dados['canal'];
        $destino = trim((string) ($dados['destino'] ?? ''));

        if ($canal === 'email' && !filter_var($destino, FILTER_VALIDATE_EMAIL)) {
            return $this->error(__('documento.email_invalid'), JsonResponse::HTTP_UNPROCESSABLE_ENTITY);
        }
        if ($canal === 'whatsapp') {
            $destino = preg_replace('/\D/', '', $destino);
            if (strlen($destino) < 10) {
                return $this->error(__('documento.phone_invalid'), JsonResponse::HTTP_UNPROCESSABLE_ENTITY);
            }
        }

        $user = Auth::user();
        $token = Str::random(64);
        $dias = (int) ($dados['dias_validade'] ?? self::DIAS_VALIDADE_PADRAO);
        $html = self::sanitizeHtml($dados['html']);

        try {
            $documento = DB::transaction(function () use ($dados, $user, $token, $dias, $html, $canal, $destino) {
                $documento = DocumentoEmitido::create([
                    'tipo' => $dados['tipo'],
                    'referencia' => $dados['referencia'] ?? null,
                    'referencia_id' => $dados['referencia_id'] ?? null,
                    'pessoa_id' => $dados['pessoa_id'] ?? null,
                    'titulo' => $dados['titulo'],
                    'html' => $html,
                    'token_hash' => DocumentoEmitido::hashToken($token),
                    'expires_at' => now()->addDays($dias),
                    'canal' => $canal,
                    'destino' => $destino !== '' ? $destino : null,
                    'user_id' => $user->id,
                    'tenant_id' => $user->tenant_id,
                    'active' => 'yes',
                ]);

                // O e-mail sai dentro da transação: se o envio falhar, nada fica registrado.
                if ($canal === 'email') {
                    Mail::to($destino)->send(new DocumentoEmitidoMail(
                        $documento,
                        $this->publicUrl($token),
                        $dados['assunto'] ?? $dados['titulo'],
                        $dados['mensagem'] ?? ''
                    ));
                }

                return $documento;
            });
        } catch (\Throwable $e) {
            Log::error('Falha ao compartilhar documento', ['canal' => $canal, 'erro' => $e->getMessage()]);
            $mensagem = $canal === 'email' ? __('documento.email_failed') : __('messages.operation_error');
            return $this->error($mensagem, JsonResponse::HTTP_BAD_GATEWAY);
        }

        return ApiResponseClass::sendRequest([
            'id' => $documento->id,
            'url' => $this->publicUrl($token),
            'expires_at' => $documento->expires_at->toIso8601String(),
            'canal' => $canal,
            'destino' => $documento->destino,
        ], $canal === 'email' ? __('documento.email_sent') : __('documento.link_created'), JsonResponse::HTTP_CREATED);
    }

    /** Página pública do documento (sem login), acessada pelo link enviado. */
    public function publico(string $token): Response
    {
        $documento = strlen($token) === 64
            ? DocumentoEmitido::where('token_hash', DocumentoEmitido::hashToken($token))->where('active', 'yes')->first()
            : null;

        if (!$documento) {
            return $this->publicPage(__('documento.public_not_found'), 404);
        }
        if ($documento->isExpired()) {
            return $this->publicPage(__('documento.public_expired'), 410);
        }

        $documento->increment('acessos', 1, ['ultimo_acesso_at' => now()]);

        return $this->secureHtmlResponse($documento->html, 200);
    }

    protected function publicUrl(string $token): string
    {
        return route('documentos.publico', ['token' => $token]);
    }

    protected function error(string $message, int $code): JsonResponse
    {
        return response()->json(['message' => $message, 'errors' => [$message]], $code);
    }

    protected function publicPage(string $mensagem, int $status): Response
    {
        $html = '<!DOCTYPE html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
            . '<title>' . e(config('app.name')) . '</title>'
            . '<style>body{font-family:Arial,sans-serif;background:#F8F5F4;color:#2A2130;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0}'
            . 'div{background:#fff;padding:32px 40px;border-radius:10px;box-shadow:0 1px 4px rgba(0,0,0,.1);max-width:420px;text-align:center}</style>'
            . '</head><body><div><p>' . e($mensagem) . '</p></div></body></html>';

        return $this->secureHtmlResponse($html, $status);
    }

    /**
     * O documento é exibido sem scripts: a CSP bloqueia qualquer JS (a impressão é feita
     * pelo próprio navegador), o conteúdo não é indexado nem fica em cache compartilhado.
     */
    protected function secureHtmlResponse(string $html, int $status): Response
    {
        return response($html, $status)
            ->header('Content-Type', 'text/html; charset=UTF-8')
            ->header('Content-Security-Policy', "default-src 'none'; style-src 'unsafe-inline'; img-src data:; base-uri 'none'; form-action 'none'; frame-ancestors 'none'")
            ->header('X-Content-Type-Options', 'nosniff')
            ->header('X-Robots-Tag', 'noindex, nofollow')
            ->header('Referrer-Policy', 'no-referrer')
            ->header('Cache-Control', 'private, no-store, max-age=0');
    }

    /** Remove scripts, handlers inline e URLs javascript: do HTML recebido (defesa extra à CSP). */
    public static function sanitizeHtml(string $html): string
    {
        $html = preg_replace('#<(script|iframe|object|embed)\b[^>]*>.*?</\1\s*>#is', '', $html);
        $html = preg_replace('#<(script|iframe|object|embed|meta|link|base)\b[^>]*/?>#is', '', $html);
        $html = preg_replace('#\son[a-z]+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)#i', '', $html);
        $html = preg_replace('#(href|src)\s*=\s*(["\']?)\s*javascript:[^"\'\s>]*\2#i', '$1="#"', $html);

        // Mantém o charset (removido junto com as metas acima).
        return preg_replace('#<head>#i', '<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">', $html, 1);
    }
}
