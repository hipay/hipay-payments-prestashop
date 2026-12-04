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

namespace HiPay\PrestaShop\Settings\Entity\APM;

use HiPay\PrestaShop\Settings\Entity\AbstractAdvancedPaymentMethod;

if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * Class GooglePay
 *
 */
class GooglePay extends AbstractAdvancedPaymentMethod
{
    const CODE = 'googlepay';
    const DEFAULT_DISPLAY_NAME = 'Google Pay';

    const SUPPORTED_NETWORKS = ['visa', 'mastercard', 'maestro', 'cb'];

    /**
     *
     * @var string[]
     */
    public $displayName = [];

    /**
     *
     * @var string
     */
    public $merchantDisplayName = '';

    /**
     * @param int $idLang
     * @return string
     */
    public function resolveCheckoutLabel(int $idLang): string
    {
        return $this->displayName[$idLang] ?? (string) ($this->name ?: self::DEFAULT_DISPLAY_NAME);
    }

    /**
     * @param int|null $idShop
     * @param int|null $idShopGroup
     * @return string
     */
    public function resolveMerchantDisplayName(?int $idShop = null, ?int $idShopGroup = null): string
    {
        $merchantDisplayName = trim((string) $this->merchantDisplayName);

        return '' !== $merchantDisplayName
            ? $merchantDisplayName
            : (string) \Configuration::get('PS_SHOP_NAME', null, $idShopGroup, $idShop);
    }
}
