<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title>Verifica tu correo | CJCOMP</title>
</head>
<body style="margin:0;background:#eef3f8;color:#172033;font-family:Arial,Helvetica,sans-serif;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background:#eef3f8;padding:32px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:600px;background:#ffffff;border-radius:16px;overflow:hidden;">
                    <tr>
                        <td align="center" style="background:#082f49;padding:28px 24px;color:#ffffff;">
                            <img src="{{ $message->embed($logoPath) }}" alt="Logo de CJCOMP — Cristian y Johan Computers" width="124" height="124" style="display:block;width:124px;height:124px;border:0;border-radius:16px;background:#ffffff;object-fit:contain;">
                            <div style="margin-top:14px;font-size:23px;font-weight:700;letter-spacing:1px;">{{ $appName }}</div>
                            <div style="margin-top:5px;color:#bae6fd;font-size:13px;letter-spacing:1px;">CRISTIAN Y JOHAN COMPUTERS</div>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:34px 32px;line-height:1.65;">
                            <div style="margin-bottom:12px;color:#0e7490;font-size:12px;font-weight:700;letter-spacing:1.4px;">VERIFICACIÓN DE CUENTA</div>
                            <h1 style="margin:0 0 16px;color:#0f172a;font-size:24px;line-height:1.3;">Confirma tu correo electrónico</h1>
                            <p style="margin:0 0 16px;">Hola {{ $name }},</p>
                            <p style="margin:0 0 22px;">Gracias por crear tu cuenta en CJCOMP. Confirma que esta dirección de correo te pertenece:</p>
                            <p style="margin:28px 0;text-align:center;">
                                <a href="{{ $url }}" style="display:inline-block;background:#0891b2;border-radius:8px;color:#ffffff;font-weight:700;padding:14px 26px;text-decoration:none;">Verificar mi correo</a>
                            </p>
                            <p style="margin:0 0 16px;color:#475569;font-size:14px;">Este enlace firmado vence en {{ $expiration }} minutos y solo sirve para verificar la cuenta asociada.</p>
                            <p style="margin:22px 0 8px;color:#475569;font-size:14px;">Si el botón no funciona, copia este enlace en tu navegador:</p>
                            <p style="margin:0 0 22px;overflow-wrap:anywhere;font-size:13px;"><a href="{{ $url }}" style="color:#0e7490;">{{ $url }}</a></p>
                            <p style="margin:0;color:#475569;font-size:14px;">Si no creaste esta cuenta, puedes ignorar este mensaje.</p>
                            <p style="margin:24px 0 0;">Saludos,<br><strong>Equipo CJCOMP</strong></p>
                        </td>
                    </tr>
                    <tr>
                        <td align="center" style="background:#f8fafc;border-top:1px solid #e2e8f0;padding:18px 24px;color:#64748b;font-size:12px;line-height:1.5;">
                            Mensaje automático de CJCOMP. No compartas este enlace con otras personas.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
