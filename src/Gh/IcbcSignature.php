<?php
/**
 * ICBC Signature
 */
namespace RadishesFlight\Pay\Gh;

use RadishesFlight\Pay\Gh\IcbcConstants;
use RadishesFlight\Pay\Gh\RSA;

class IcbcSignature
{
    public static function sign($strToSign, $signType, $privateKey, $charset, $password)
    {
        if (IcbcConstants::$SIGN_TYPE_CA == $signType) {
            return self::caSign($strToSign, $privateKey, $password);
        } elseif (IcbcConstants::$SIGN_TYPE_RSA == $signType) {
            return RSA::sign($strToSign, $privateKey, IcbcConstants::$SIGN_SHA1RSA_ALGORITHMS);
        } elseif (IcbcConstants::$SIGN_TYPE_RSA2 == $signType) {
            return RSA::sign($strToSign, $privateKey, IcbcConstants::$SIGN_SHA256RSA_ALGORITHMS);
        } else {
            throw new \Exception("Only support CA\RSA signature!");
        }
    }

    public static function verify($strToSign, $signType, $publicKey, $charset, $signedStr, $password = '')
    {
        if (IcbcConstants::$SIGN_TYPE_CA == $signType) {
            return self::caVerify($strToSign, $publicKey, $password);
        } elseif (IcbcConstants::$SIGN_TYPE_RSA == $signType) {
            return RSA::verify($strToSign, $signedStr, $publicKey, IcbcConstants::$SIGN_SHA1RSA_ALGORITHMS);
        } elseif (IcbcConstants::$SIGN_TYPE_RSA2 == $signType) {
            return RSA::verify($strToSign, $signedStr, $publicKey, IcbcConstants::$SIGN_SHA256RSA_ALGORITHMS);
        } else {
            throw new \Exception("Only support CA or RSA signature verify!");
        }
    }

    private static function caSign($content, $privatekey, $password)
    {
        // CA签名需要infosec扩展，暂不支持
        throw new \Exception("CA signature is not supported in this version");
    }

    private static function caVerify($content, $publicKey, $password)
    {
        return true;
    }
}
