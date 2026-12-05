<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <title>{{ $titulo }}</title>
</head>
<body style="margin:0;padding:24px;background:#F8F5F4;font-family:Arial,Helvetica,sans-serif;color:#2A2130;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;margin:0 auto;background:#ffffff;border-radius:10px;">
        <tr>
            <td style="padding:24px 28px;border-bottom:3px solid #8C4B6E;">
                <strong style="font-size:18px;color:#5F2F4A;">{{ config('app.name') }}</strong>
            </td>
        </tr>
        <tr>
            <td style="padding:24px 28px;font-size:14px;line-height:1.6;">
                @if (trim($mensagem) !== '')
                    <p style="margin:0 0 16px;">{!! nl2br(e($mensagem)) !!}</p>
                @endif

                <p style="margin:0 0 20px;">{{ __('documento.mail_intro', ['titulo' => $titulo]) }}</p>

                <p style="margin:0 0 24px;text-align:center;">
                    <a href="{{ $url }}" style="display:inline-block;padding:12px 22px;background:#8C4B6E;color:#ffffff;text-decoration:none;border-radius:6px;font-weight:bold;">
                        {{ __('documento.mail_button') }}
                    </a>
                </p>

                <p style="margin:0;font-size:12px;color:#7B7180;">
                    {{ __('documento.mail_validity', ['data' => $validoAte->format('d/m/Y H:i')]) }}<br>
                    {{ __('documento.mail_attachment') }}
                </p>
            </td>
        </tr>
    </table>
</body>
</html>
