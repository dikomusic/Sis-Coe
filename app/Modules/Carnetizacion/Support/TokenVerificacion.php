<?php

namespace App\Modules\Carnetizacion\Support;

/**
 * Genera y verifica códigos QR firmados sin requerir columnas adicionales en credenciales.
 */
final class TokenVerificacion
{
    public static function generar(int $credencialId): string
    {
        $firma = self::firmar($credencialId);

        return "{$credencialId}-{$firma}";
    }

    public static function resolverId(string $token): ?int
    {
        if (! preg_match('/^(\d+)-([a-f0-9]{16})$/', $token, $m)) {
            return null;
        }

        $id = (int) $m[1];
        $esperado = self::firmar($id);

        return hash_equals($esperado, $m[2]) ? $id : null;
    }

    public static function codigoCorto(int $credencialId): string
    {
        return strtoupper(substr(self::firmar($credencialId), 0, 8));
    }

    private static function firmar(int $credencialId): string
    {
        $clave = (string) config('app.key');

        return substr(hash_hmac('sha256', "siscoe-credencial:{$credencialId}", $clave), 0, 16);
    }
}
