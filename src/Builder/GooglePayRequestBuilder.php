<?php
/**
 * 2026 HiPay
 *
 * NOTICE OF LICENSE
 *
 * This source file is subject to the Academic Free License 3.0 (AFL-3.0).
 * It is also available through the world-wide-web at this URL: https://opensource.org/licenses/AFL-3.0
 *
 * @author    HiPay partner
 * @copyright 2026
 * @license   http://opensource.org/licenses/afl-3.0.php  Academic Free License (AFL 3.0)
 */

namespace HiPay\PrestaShop\Builder;

use HiPay\Fullservice\Enum\ThreeDSTwo\DeviceChannel;
use HiPay\Fullservice\Gateway\Model\Request\ThreeDSTwo\BrowserInfo;
use HiPay\Fullservice\Gateway\Request\Order\OrderRequest;
use HiPay\PrestaShop\Settings\Entity\APM\GooglePay;
use HiPay\PrestaShop\Settings\Entity\CardPaymentSettings;
use HiPay\PrestaShop\Settings\Entity\MainSettings;

if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * Class GooglePayRequestBuilder
 *
 */
class GooglePayRequestBuilder extends AbstractPaymentRequestBuilder
{
    /**
     *
     * @param string $brand
     * @return string
     * @throws \Exception
     */
    public static function normalizeCardBrand(string $brand): string
    {
        $normalized = strtolower(trim($brand));
        if (!isset(CardPaymentSettings::CARDS_PAYMENT_CODES[$normalized])) {
            throw new \Exception(sprintf('Unsupported Google Pay card brand "%s"', $brand));
        }

        return $normalized;
    }

    /**
     * @return OrderRequest
     * @throws \Exception
     */
    public function buildRequest()
    {
        if (empty($this->data['token'])) {
            throw new \Exception('Missing Google Pay card token');
        }

        $request = new OrderRequest();
        $this->configureBaseFields($request);

        $request->operation = MainSettings::OPERATION_VALUE[MainSettings::CAPTURE_MODE_AUTO];
        $request->payment_product = self::normalizeCardBrand((string) ($this->data['card_brand'] ?? ''));
        $request->paymentMethod->cardtoken = (string) $this->data['token'];
        $request->custom_data = array_merge(
            is_array($request->custom_data) ? $request->custom_data : [],
            ['wallet' => GooglePay::CODE]
        );

        if (!empty($this->data['device_fingerprint'])) {
            $request->device_fingerprint = $this->data['device_fingerprint'];
        }
        $browserInfoData = is_array($this->data['browser_info'] ?? null) ? $this->data['browser_info'] : [];
        $browserInfo = new BrowserInfo();
        $browserInfo->java_enabled = $browserInfoData['java_enabled'] ?? null;
        $browserInfo->javascript_enabled = $browserInfoData['javascript_enabled'] ?? true;
        $browserInfo->language = $browserInfoData['language'] ?? null;
        $browserInfo->color_depth = $browserInfoData['color_depth'] ?? null;
        $browserInfo->screen_height = $browserInfoData['screen_height'] ?? null;
        $browserInfo->screen_width = $browserInfoData['screen_width'] ?? null;
        $browserInfo->timezone = $browserInfoData['timezone'] ?? null;
        $browserInfo->http_user_agent = $browserInfoData['http_user_agent'] ?? ($_SERVER['HTTP_USER_AGENT'] ?? null);
        $browserInfo->http_accept = $browserInfoData['http_accept'] ?? null;
        $browserInfo->ipaddr = \Tools::getRemoteAddr();
        $request->browser_info = $browserInfo;
        $request->device_channel = DeviceChannel::BROWSER;

        return $request;
    }
}
