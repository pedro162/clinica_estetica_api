<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

/**
 * Define o idioma das mensagens a partir do cabeçalho Accept-Language.
 *
 * Sem o cabeçalho, ou com um idioma não suportado, mantém o locale padrão (config app.locale).
 */
class SetLocaleFromRequest
{
    public function handle(Request $request, Closure $next): Response
    {
        $supported = config('app.supported_locales', [config('app.locale')]);

        if ($request->headers->has('Accept-Language')) {
            $preferred = $request->getPreferredLanguage($supported);

            if ($preferred !== null && in_array($preferred, $supported, true) && $this->accepts($request, $preferred)) {
                App::setLocale($preferred);
            }
        }

        return $next($request);
    }

    /**
     * getPreferredLanguage devolve o primeiro suportado quando nenhum casa;
     * confirma que o cliente realmente pediu esse idioma (ex.: "en-US" casa com "en").
     */
    private function accepts(Request $request, string $locale): bool
    {
        $language = strtolower(strtok($locale, '_'));

        foreach ($request->getLanguages() as $requested) {
            if (strtolower(strtok($requested, '_')) === $language) {
                return true;
            }
        }

        return false;
    }
}
