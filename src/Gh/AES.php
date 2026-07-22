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

        $key = self::substr($key, 0, 16);

        $iv = str_repeat("\0", 16);

        $encrypted = openssl_encrypt($plaintext, 'AES-128-CBC', $key, OPENSSL_RAW_DATA, $iv);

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

        $ciphertext_dec = base64_decode($encrypted);
        if ($ciphertext_dec === false) return '';

        $key = self::substr($key, 0, 16);

        $iv = str_repeat("\0", 16);

        $decrypted = openssl_decrypt($ciphertext_dec, 'AES-128-CBC', $key, OPENSSL_RAW_DATA, $iv);

        return $decrypted === false ? '' : $decrypted;
    }

    /**
     * Returns the length of the given string.
     */
    private static function strlen($string)
    {
        return extension_loaded('mbstring') ? mb_strlen($string, '8bit') : strlen($string);
    }

    /**
     * Returns the portion of string specified by the start and length parameters.
     */
    private static function substr($string, $start, $length)
    {
        return extension_loaded('mbstring') ? mb_substr($string, $start, $length, '8bit') : substr($string, $start, $length);
    }
}
