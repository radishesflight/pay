<?php
/**
 * AES-128 / CBC / PKCS5Padding
 */
namespace RadishesFlight\Pay\Gh;

class AES
{
    /**
     * AES 加密
     * @param string $plaintext 明文
     * @param string $key Base64 编码的 AES 密钥（16字节 = 128位）
     * @return string Base64 编码的密文
     */
    public static function AesEncrypt($plaintext, $key = null)
    {
        $plaintext = trim($plaintext);
        if ($plaintext == '') return '';

        $key = base64_decode($key);
        $key = substr($key, 0, 16);

        $blockSize = 16;
        $padding = $blockSize - strlen($plaintext) % $blockSize;
        $plaintext .= str_repeat(chr($padding), $padding);

        $encrypted = openssl_encrypt($plaintext, 'AES-128-CBC', $key, OPENSSL_RAW_DATA | OPENSSL_NO_PADDING, str_repeat("\0", 16));

        return base64_encode($encrypted);
    }

    /**
     * AES 解密
     * @param string $encrypted Base64 编码的密文
     * @param string $key Base64 编码的 AES 密钥
     * @return string 解密后的明文
     */
    public static function AesDecrypt($encrypted, $key = null)
    {
        if ($encrypted == '') return '';

        $key = base64_decode($key);
        $key = substr($key, 0, 16);

        $decrypted = openssl_decrypt(base64_decode($encrypted), 'AES-128-CBC', $key, OPENSSL_RAW_DATA | OPENSSL_NO_PADDING, str_repeat("\0", 16));

        $padding = ord($decrypted[strlen($decrypted) - 1]);
        $decrypted = substr($decrypted, 0, -$padding);

        return $decrypted;
    }
}
