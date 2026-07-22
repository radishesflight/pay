<?php
/**
 * ICBC Payment Client
 *
 * 工行融e聚页面聚合支付接口V2
 */
namespace RadishesFlight\Pay\Gh;

use RadishesFlight\Pay\Gh\IcbcConstants;
use RadishesFlight\Pay\Gh\IcbcSignature;
use RadishesFlight\Pay\Gh\WebUtils;
use RadishesFlight\Pay\Gh\IcbcEncrypt;

class IcbcPay
{
    public $appId;
    public $privateKey;
    public $signType;
    public $charset;
    public $format;
    public $icbcPublicKey;
    public $encryptKey;
    public $encryptType;
    public $ca;
    public $password;

    /**
     * @param string $appId 应用ID
     * @param string $privateKey 商户私钥（RSA签名密钥）
     * @param string $signType 签名方式 RSA/RSA2
     * @param string $charset 字符编码 UTF-8/GBK
     * @param string $format 返回格式 json/xml
     * @param string $icbcPublicKey 工行公钥（用于验签）
     * @param string $encryptKey AES加密密钥
     * @param string $encryptType 加密类型 AES
     * @param string $ca CA证书内容
     * @param string $password 证书密码
     */
    public function __construct(
        $appId,
        $privateKey,
        $signType,
        $charset,
        $format,
        $icbcPublicKey,
        $encryptKey,
        $encryptType,
        $ca = '',
        $password = ''
    ) {
        $this->appId = $appId;
        $this->privateKey = $privateKey;

        if ($signType == null || $signType == "") {
            $this->signType = IcbcConstants::$SIGN_TYPE_RSA;
        } else {
            $this->signType = $signType;
        }

        if ($charset == null || $charset == "") {
            $this->charset = IcbcConstants::$CHARSET_UTF8;
        } else {
            $this->charset = $charset;
        }

        if ($format == null || $format == "") {
            $this->format = IcbcConstants::$FORMAT_JSON;
        } else {
            $this->format = $format;
        }

        $this->icbcPublicKey = $icbcPublicKey;
        $this->encryptKey = $encryptKey;
        $this->encryptType = $encryptType;
        $this->password = $password;

        if ($ca != null && $ca != "") {
            $ca = preg_replace("/\s*|\t/", "", $ca);
        }
        $this->ca = $ca;
    }

    /**
     * 执行请求（GET/POST）
     *
     * @param array $request 请求参数
     * @param string $msgId 消息ID
     * @param string $appAuthToken 应用授权令牌
     * @return string 响应内容
     */
    public function execute($request, $msgId, $appAuthToken = '')
    {
        $params = $this->prepareParams($request, $msgId, $appAuthToken);

        if ($request["method"] == "GET") {
            $respStr = WebUtils::doGet($request["serviceUrl"], $params, $this->charset);
        } elseif ($request["method"] == "POST") {
            $respStr = WebUtils::doPost($request["serviceUrl"], $params, $this->charset);
        } else {
            throw new \Exception("Only support GET or POST http method!");
        }

        $respBizContentStr = json_encode(json_decode($respStr, true)[IcbcConstants::$RESPONSE_BIZ_CONTENT], 320);
        $sign = json_decode($respStr, true)[IcbcConstants::$SIGN];

        $passed = IcbcSignature::verify($respBizContentStr, IcbcConstants::$SIGN_TYPE_RSA, $this->icbcPublicKey, $this->charset, $sign, '');

        if (!$passed) {
            throw new \Exception("icbc sign verify not passed!");
        }

        if ($request["isNeedEncrypt"]) {
            $respBizContentStr = IcbcEncrypt::decryptContent(substr($respBizContentStr, 1, strlen($respBizContentStr) - 2), $this->encryptType, $this->encryptKey, $this->charset);
        }

        return $respBizContentStr;
    }

    /**
     * 构建POST表单（用于页面支付跳转）
     *
     * @param array $request 请求参数
     * @param string $msgId 消息ID
     * @param string $appAuthToken 应用授权令牌
     * @return string HTML表单
     */
    public function buildPostForm($request, $msgId, $appAuthToken = '')
    {
        $params = $this->prepareParams($request, $msgId, null);

        $urlQueryParams = $this->buildUrlQueryParams($params);

        $url = WebUtils::buildGetUrl($request["serviceUrl"], $urlQueryParams, $this->charset);

        return WebUtils::buildForm($url, $this->buildBodyParams($params));
    }

    /**
     * 构建URL查询参数
     */
    public function buildUrlQueryParams($params)
    {
        $apiParamNames = array(
            IcbcConstants::$SIGN,
            IcbcConstants::$APP_ID,
            IcbcConstants::$SIGN_TYPE,
            IcbcConstants::$CHARSET,
            IcbcConstants::$FORMAT,
            IcbcConstants::$ENCRYPT_TYPE,
            IcbcConstants::$TIMESTAMP,
            IcbcConstants::$MSG_ID
        );

        $urlQueryParams = array();
        foreach ($params as $key => $value) {
            if (in_array($key, $apiParamNames)) {
                $urlQueryParams[$key] = $value;
            }
        }
        return $urlQueryParams;
    }

    /**
     * 构建POST body参数
     */
    public function buildBodyParams($params)
    {
        $apiParamNames = array(
            IcbcConstants::$SIGN,
            IcbcConstants::$APP_ID,
            IcbcConstants::$SIGN_TYPE,
            IcbcConstants::$CHARSET,
            IcbcConstants::$FORMAT,
            IcbcConstants::$ENCRYPT_TYPE,
            IcbcConstants::$TIMESTAMP,
            IcbcConstants::$MSG_ID
        );

        $bodyParams = array();
        foreach ($params as $key => $value) {
            if (in_array($key, $apiParamNames)) {
                continue;
            }
            $bodyParams[$key] = $value;
        }

        return $bodyParams;
    }

    /**
     * 准备请求参数
     */
    protected function prepareParams($request, $msgId, $appAuthToken)
    {
        $bizContentStr = json_encode($request["biz_content"]);

        $path = parse_url($request["serviceUrl"], PHP_URL_PATH);

        $params = array();

        if (isset($request["extraParams"]) && $request["extraParams"] != null) {
            $params = array_merge($params, $request["extraParams"]);
        }

        $params[IcbcConstants::$APP_ID] = $this->appId;
        $params[IcbcConstants::$SIGN_TYPE] = $this->signType;
        $params[IcbcConstants::$CHARSET] = $this->charset;
        $params[IcbcConstants::$FORMAT] = $this->format;
        $params[IcbcConstants::$CA] = $this->ca;
        $params[IcbcConstants::$APP_AUTH_TOKEN] = $appAuthToken;
        $params[IcbcConstants::$MSG_ID] = $msgId;

        date_default_timezone_set(IcbcConstants::$DATE_TIMEZONE);
        $params[IcbcConstants::$TIMESTAMP] = date(IcbcConstants::$DATE_TIME_FORMAT);

        if ($request["isNeedEncrypt"]) {
            if ($bizContentStr != null) {
                $params[IcbcConstants::$ENCRYPT_TYPE] = $this->encryptType;
                $params[IcbcConstants::$BIZ_CONTENT_KEY] = IcbcEncrypt::encryptContent($bizContentStr, $this->encryptType, $this->encryptKey, $this->charset);
            }
        } else {
            $params[IcbcConstants::$BIZ_CONTENT_KEY] = $bizContentStr;
        }

        $strToSign = WebUtils::buildOrderedSignStr($path, $params);

        $signedStr = IcbcSignature::sign($strToSign, $this->signType, $this->privateKey, $this->charset, $this->password);

        $params[IcbcConstants::$SIGN] = $signedStr;
        return $params;
    }

    /**
     * 发送请求并获取原始响应（不处理解密）
     */
    public function sendRequest($request, $msgId, $appAuthToken = '')
    {
        $params = $this->prepareParams($request, $msgId, $appAuthToken);

        if ($request["method"] == "GET") {
            return WebUtils::doGet($request["serviceUrl"], $params, $this->charset);
        } elseif ($request["method"] == "POST") {
            return WebUtils::doPost($request["serviceUrl"], $params, $this->charset);
        } else {
            throw new \Exception("Only support GET or POST http method!");
        }
    }
}
