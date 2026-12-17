<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Finalización de contrato - SIRECOE COE</title>
</head>
<body style="font-family: Arial, Helvetica, sans-serif; color: #26262b; background: #f6f4f4; padding: 24px;">
    <div style="max-width: 620px; margin: 0 auto; background: #ffffff; border-radius: 12px; overflow: hidden; border: 1px solid #e1dfe0;">
        <div style="background: #19191e; border-bottom: 4px solid #e30262; padding: 20px 24px; color: #ffffff;">
            <p style="margin: 0; font-size: 11px; letter-spacing: 2px; color: #fcc803; text-transform: uppercase; font-weight: bold;">
                Círculo de Oficiales del Ejército · COE
            </p>
            <h1 style="margin: 6px 0 0; font-size: 18px;">Notificación de finalización de contrato</h1>
        </div>

        <div style="padding: 24px; font-size: 14px; line-height: 1.6;">
            <p style="margin-top: 0;">Estimado/a <strong>{{ $nombreGuardia }}</strong>,</p>
            <p>
                Le informamos que su usuario de acceso al sistema <strong>SIRECOE · Módulo Guardia</strong>
                ({{ $correoGuardia }}) ha sido dado de baja en fecha {{ now()->format('d/m/Y H:i') }}.
            </p>

            <div style="background: #faf8f8; border-left: 4px solid #e30262; padding: 12px 16px; margin: 16px 0;">
                <p style="margin: 0 0 4px; font-size: 11px; text-transform: uppercase; color: #8c8c94; font-weight: bold;">
                    Motivo registrado
                </p>
                <p style="margin: 0; color: #26262b;">{{ $motivo }}</p>
            </div>

            <p style="margin-bottom: 0;">
                Se adjunta a este correo el documento de finalización de contrato correspondiente.
            </p>
        </div>

        <div style="padding: 14px 24px; background: #f6f4f4; font-size: 11px; color: #8c8c94;">
            Mensaje automático enviado por el sistema SIRECOE · Filial La Paz.
        </div>
    </div>
</body>
</html>
