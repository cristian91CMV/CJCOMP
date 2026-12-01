<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title>Restablecer contraseña</title>
</head>
<body style="margin:0;background:#f1f5f9;color:#1e293b;font-family:Arial,Helvetica,sans-serif;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background:#f1f5f9;padding:32px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:600px;background:#ffffff;border-radius:12px;overflow:hidden;">
                    <tr>
                        <td style="background:#082f49;padding:24px 32px;color:#ffffff;">
                            <table role="presentation" cellspacing="0" cellpadding="0" align="center">
                                <tr>
                                    <td style="padding-right:16px;vertical-align:middle;">
                                        <img src="{{ $message->embed($logoPath) }}" alt="Logo de CJCOMP" width="88" height="88" style="display:block;width:88px;height:88px;border:0;border-radius:12px;background:#ffffff;object-fit:contain;">
                                    </td>
                                    <td style="vertical-align:middle;text-align:left;">
                                        <div style="font-size:24px;font-weight:700;letter-spacing:1px;">{{ $appName }}</div>
                                        <div style="margin-top:5px;color:#bae6fd;font-size:13px;">Cristian y Johan Computers</div>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:32px;line-height:1.6;">
                            <h1 style="margin:0 0 16px;color:#0f172a;font-size:22px;">Restablece tu contraseña</h1>
                            <p>Hola {{ $name }},</p>
                            <p>Recibimos una solicitud para cambiar la contraseña de tu cuenta de CJCOMP. Usa el botón para elegir una nueva:</p>
                            <p style="margin:28px 0;text-align:center;">
                                <a href="{{ $url }}" style="display:inline-block;background:#0891b2;border-radius:6px;color:#ffffff;font-weight:700;padding:13px 24px;text-decoration:none;">Restablecer contraseña</a>
                            </p>
                            <p>El enlace vence en {{ $expiration }} minutos y solo se puede utilizar una vez.</p>
                            <p>Si el botón no funciona, copia y pega este enlace en tu navegador:</p>
                            <p style="overflow-wrap:anywhere;font-size:13px;"><a href="{{ $url }}" style="color:#0e7490;">{{ $url }}</a></p>
                            <p>Si no solicitaste este cambio, ignora este mensaje. Tu contraseña actual seguirá vigente.</p>
                            <p style="margin-bottom:0;">Atentamente,<br><strong>Equipo CJCOMP</strong></p>
                        </td>
                    </tr>
                    <tr>
                        <td style="background:#f8fafc;border-top:1px solid #e2e8f0;padding:18px 32px;color:#64748b;font-size:12px;line-height:1.5;">
                            Mensaje automático de seguridad de CJCOMP. Por tu protección, no compartas este enlace con otras personas.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
