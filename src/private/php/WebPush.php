<?php

namespace Wruczek\TSWebsite;

/**
 * Sends Web Push messages: encryption after RFC 8291 and 8188, signature after RFC 8292 (VAPID).
 */
class WebPush {

    /** Push services of the browsers. Other addresses are never contacted. */
    private const HOSTS = ['fcm.googleapis.com', 'updates.push.services.mozilla.com', 'web.push.apple.com'];
    private const HOST_SUFFIXES = ['.push.services.mozilla.com', '.notify.windows.com', '.push.apple.com'];

    private const P256_OID = "\x06\x08\x2a\x86\x48\xce\x3d\x03\x01\x07";

    private const KEY_FILE = __PRIVATE_DIR . '/push-vapid.pem';

    public static function isAllowedEndpoint(string $url): bool {
        $parts = parse_url($url);

        if (strlen($url) > 1000 || !preg_match('#^https://[\x21-\x7e]+$#', $url) || !$parts
            || isset($parts['user']) || isset($parts['pass']) || isset($parts['port'])) {
            return false;
        }

        $host = strtolower($parts['host'] ?? '');
        if (!preg_match('/^[a-z0-9.-]+$/', $host)) return false;

        foreach (self::HOST_SUFFIXES as $suffix) {
            if (str_ends_with($host, $suffix)) return true;
        }

        return in_array($host, self::HOSTS, true);
    }

    public static function encode(string $binary): string {
        return rtrim(strtr(base64_encode($binary), '+/', '-_'), '=');
    }

    public static function decode(string $text): string {
        return (string) base64_decode(strtr($text, '-_', '+/'));
    }

    /** The key pair of this website, created on first use */
    private static function privateKey(): \OpenSSLAsymmetricKey {
        if (!is_file(self::KEY_FILE)) {
            openssl_pkey_export(self::newKey(), $pem);
            $old = umask(0077);
            // "x": whoever comes second keeps the file of the first
            if ($file = @fopen(self::KEY_FILE, 'x')) {
                fwrite($file, $pem);
                fclose($file);
            }
            umask($old);
        }

        return openssl_pkey_get_private(file_get_contents(self::KEY_FILE))
            ?: throw new \RuntimeException('The VAPID key cannot be read');
    }

    private static function newKey(): \OpenSSLAsymmetricKey {
        return openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]);
    }

    /** Uncompressed point, 65 bytes */
    private static function publicPoint(\OpenSSLAsymmetricKey $key): string {
        $ec = openssl_pkey_get_details($key)['ec'];
        return "\x04" . str_pad($ec['x'], 32, "\0", STR_PAD_LEFT) . str_pad($ec['y'], 32, "\0", STR_PAD_LEFT);
    }

    private static function publicFromPoint(string $point): \OpenSSLAsymmetricKey {
        $der = hex2bin('3059301306072a8648ce3d020106082a8648ce3d030107034200') . $point;
        $pem = "-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode($der), 64, "\n") . "-----END PUBLIC KEY-----\n";

        return openssl_pkey_get_public($pem) ?: throw new \InvalidArgumentException('Not a P-256 public key');
    }

    /** What the browser needs to subscribe */
    public static function publicKey(): string {
        return self::encode(self::publicPoint(self::privateKey()));
    }

    /**
     * Body of a push request. $salt and $senderKey are random, they are only
     * given to check the result against the example of RFC 8291.
     */
    public static function encrypt(string $text, string $p256dh, string $auth, ?string $salt = null, ?\OpenSSLAsymmetricKey $senderKey = null): string {
        $receiver = self::decode($p256dh);
        $auth = self::decode($auth);

        if (strlen($receiver) !== 65 || $receiver[0] !== "\x04" || strlen($auth) !== 16) {
            throw new \InvalidArgumentException('Invalid subscription keys');
        }

        $salt ??= random_bytes(16);
        $senderKey ??= self::newKey();
        $sender = self::publicPoint($senderKey);

        $secret = openssl_pkey_derive(self::publicFromPoint($receiver), $senderKey, 32);
        $secret = str_pad($secret, 32, "\0", STR_PAD_LEFT);
        $ikm = hash_hkdf('sha256', $secret, 32, "WebPush: info\0" . $receiver . $sender, $auth);
        $key = hash_hkdf('sha256', $ikm, 16, "Content-Encoding: aes128gcm\0", $salt);
        $nonce = hash_hkdf('sha256', $ikm, 12, "Content-Encoding: nonce\0", $salt);

        // one record, 0x02 marks it as the last one
        $cipher = openssl_encrypt($text . "\x02", 'aes-128-gcm', $key, OPENSSL_RAW_DATA, $nonce, $tag);

        return $salt . pack('N', 4096) . chr(strlen($sender)) . $sender . $cipher . $tag;
    }

    /** Authorization header which proves that the message comes from this website */
    private static function authorization(string $endpoint, string $subject): string {
        $parts = parse_url($endpoint);
        $token = self::encode(json_encode(['typ' => 'JWT', 'alg' => 'ES256'])) . '.' . self::encode(json_encode([
            'aud' => $parts['scheme'] . '://' . $parts['host'],
            'exp' => time() + 12 * 3600,
            'sub' => $subject,
        ], JSON_UNESCAPED_SLASHES));

        openssl_sign($token, $der, self::privateKey(), OPENSSL_ALGO_SHA256);

        return 'vapid t=' . $token . '.' . self::encode(self::rawSignature($der)) . ', k=' . self::publicKey();
    }

    /** OpenSSL returns two DER integers, the token wants them as 32 bytes each */
    private static function rawSignature(string $der): string {
        $offset = 2;
        $raw = '';
        for ($i = 0; $i < 2; $i++) {
            $length = ord($der[$offset + 1]);
            $raw .= str_pad(ltrim(substr($der, $offset + 2, $length), "\0"), 32, "\0", STR_PAD_LEFT);
            $offset += 2 + $length;
        }
        return $raw;
    }

    /** @return int HTTP status of the push service, 0 when it was not reached */
    public static function send(string $endpoint, string $p256dh, string $auth, array $message, string $subject): int {
        if (!self::isAllowedEndpoint($endpoint)) return 410;

        $curl = curl_init($endpoint);
        curl_setopt_array($curl, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => self::encrypt(json_encode($message, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), $p256dh, $auth),
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/octet-stream',
                'Content-Encoding: aes128gcm',
                'TTL: 7200', // old news are no news
                'Urgency: normal',
                'Authorization: ' . self::authorization($endpoint, $subject),
            ],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
            CURLOPT_TIMEOUT => 5,
        ]);
        curl_exec($curl);

        return (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
    }
}
