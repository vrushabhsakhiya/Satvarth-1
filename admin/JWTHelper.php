<?php
/**
 * Simple JWT Helper Class for PHP
 */
class JWTHelper {
    private static $secret = 'satvarth_secure_key_123456'; // Should be changed in production

    /**
     * Encode data to JWT
     */
    public static function encode($payload) {
        $header = json_encode(['typ' => 'JWT', 'alg' => 'HS256']);
        $payload = json_encode($payload);

        $base64UrlHeader = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($header));
        $base64UrlPayload = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($payload));

        $signature = hash_hmac('sha256', $base64UrlHeader . "." . $base64UrlPayload, self::$secret, true);
        $base64UrlSignature = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($signature));

        return $base64UrlHeader . "." . $base64UrlPayload . "." . $base64UrlSignature;
    }

    /**
     * Decode and Validate JWT
     */
    public static function decode($token) {
        $parts = explode('.', $token);
        if (count($parts) !== 3) { return false; }

        list($header, $payload, $signature) = $parts;

        $validSignature = hash_hmac('sha256', $header . "." . $payload, self::$secret, true);
        $base64UrlValidSignature = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($validSignature));

        $signatureValid = hash_equals($base64UrlValidSignature, $signature);
        $decodedPayload = $signatureValid ? json_decode(base64_decode($payload), true) : false;

        // Check expiration if 'exp' claim is present
        if ($decodedPayload && isset($decodedPayload['exp']) && $decodedPayload['exp'] < time()) {
            $decodedPayload = false;
        }

        return $decodedPayload;
    }
}
