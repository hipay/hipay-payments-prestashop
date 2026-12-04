<?php
/**
 * 2025 HiPay
 *
 * NOTICE OF LICENSE
 *
 * This source file is subject to the Academic Free License 3.0 (AFL-3.0).
 * It is also available through the world-wide-web at this URL: https://opensource.org/licenses/AFL-3.0
 *
 * @author    HiPay partner
 * @copyright 2025
 * @license   http://opensource.org/licenses/afl-3.0.php  Academic Free License (AFL 3.0)
 */

namespace HiPay\PrestaShop\Presenter;

use AG\PSModuleUtils\Presenter\PresenterInterface;
use AG\PSModuleUtils\Utils\AmountOfMoney;
use HiPay\Fullservice\Gateway\Model\Transaction;
use HiPay\PrestaShop\Settings\Entity\APM\GooglePay;
use HiPay\PrestaShop\Settings\Entity\MainSettings;
use HiPay\PrestaShop\Settings\Settings;
use HiPay\PrestaShop\Settings\SettingsLoader;
use HiPay\PrestaShop\Utils\Tools;
use Monolog\Logger;

if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * Class TransactionPresenter
 */
class TransactionPresenter implements PresenterInterface
{
    const STATUS_DENIED = 111;
    const STATUS_REFUSED = 113;
    const STATUS_CANCELLED = 115;
    const STATUS_AUTHORIZED = 116;
    const STATUS_AUTHORIZATION_REQUESTED = 142;
    const STATUS_AUTHORIZATION_REFUSED = 163;
    const STATUS_CAPTURE_REQUEST = 117;
    const STATUS_CAPTURED = 118;
    const STATUS_PARTIALLY_CAPTURED = 119;
    const STATUS_CAPTURE_DECLINED = 173;
    const STATUS_REFUND_REQUESTED = 124;
    const STATUS_REFUNDED = 125;
    const STATUS_PARTIALLY_REFUNDED = 126;
    const STATUS_REFUND_DECLINED = 165;
    const STATUS_CHARGED_BACK_DEPRECATED = 129;
    const STATUS_CHARGED_BACK = 181;
    const STATUS_PARTIALLY_CHARGED_BACK = 180;
    const STATUS_EXPIRED = 114;
    const STATE_FORWARDING = 'forwarding';
    const MULTIBANCO_PAYMENT_PRODUCT_CODE = 'multibanco';
    const MOONEY_PAYMENT_PRODUCT_CODE = 'sisal';

    /**
     *
     * @param Transaction $transaction
     * @return bool
     */
    public static function isGooglePayTransaction(Transaction $transaction): bool
    {
        $customData = $transaction->getCustomData();

        return is_array($customData) && GooglePay::CODE === ($customData['wallet'] ?? null);
    }

    /** @var \HiPayPayments */
    private $module;

    /** @var SettingsLoader */
    private $settingsLoader;

    /** @var Settings */
    private $settings;

    /** @var TransactionPresented */
    private $dataPresented;

    /** @var Logger */
    private $logger;

    /**
     * TransactionPresenter Constructor.
     *
     * @param \HiPayPayments $module
     * @param SettingsLoader $settingsLoader
     */
    public function __construct(\HiPayPayments $module, SettingsLoader $settingsLoader)
    {
        $this->module = $module;
        $this->settingsLoader = $settingsLoader;
    }

    /**
     * @param Transaction $object
     * @param \Cart|null  $cart
     * @param Logger|null $logger
     * @return TransactionPresented
     * @throws \PrestaShopDatabaseException
     * @throws \PrestaShopException
     */
    public function present($object, \Cart $cart = null, Logger $logger = null): TransactionPresented
    {
        $this->settings = $this->settingsLoader->withContext($cart->id_shop, $cart->id_shop_group, true);
        $this->logger = $logger;
        $this->dataPresented = new TransactionPresented();

        $order = Tools::getOrderByCartId($cart->id);
        $this->logger->debug(sprintf('Transaction %s - Tools::getOrderByCartId', $object->getTransactionReference()), ['data' => ['cartId' => $cart->id, 'orderId' => $order->id, 'module' => $order->module]]);
        $this->logger->debug(sprintf('Transaction %s - Cart::orderExists', $object->getTransactionReference()), ['result' => $cart->orderExists()]);
        $dbQuery = (new \DbQuery())
            ->select('id_order, hipay_transaction_reference')
            ->from('hipaypayments_order')
            ->where('id_cart = '.(int) $cart->id);
        $hiPayOrderRow = \Db::getInstance()->getRow($dbQuery, false);
        $creatingTransactionReference = $hiPayOrderRow ? $hiPayOrderRow['hipay_transaction_reference'] : null;
        $this->logger->debug(sprintf('Transaction %s - Raw request HiPayOrder', $object->getTransactionReference()), ['data' => ['orderId' => $hiPayOrderRow ? $hiPayOrderRow['id_order'] : null, 'creatingTransactionReference' => $creatingTransactionReference]]);

        if (\Validate::isLoadedObject($order)) {
            $this->logger->debug(sprintf('Transaction %s - Present existing order', $object->getTransactionReference()));

            return $this->presentExistingOrder($order, $object, $creatingTransactionReference);
        } else {
            $this->logger->debug(sprintf('Transaction %s - Present new order', $object->getTransactionReference()));

            return $this->presentNewOrder($cart, $object);
        }
    }

    /**
     * @param Transaction $transaction
     * @param bool        $newOrder
     * @return false|int
     */
    public function getPSStatusIdFromHiPayStatusId(Transaction $transaction, bool $newOrder = false)
    {
        $statusId = $transaction->getStatus();
        switch ($statusId) {
            case self::STATUS_AUTHORIZED:
                if (self::isGooglePayTransaction($transaction)) {
                    return $this->settings->pendingAuthStatusId;
                }

                return $this->settings->mainSettings->captureMode === MainSettings::CAPTURE_MODE_AUTO ? $this->settings->pendingAuthStatusId : $this->settings->pendingCaptureStatusId;
            case self::STATUS_CAPTURED:
                $transactionCurrencyCode = $transaction->getCurrency();
                $authorizedAmount = AmountOfMoney::fromStandardUnit($transaction->getAuthorizedAmount(), $transactionCurrencyCode);
                $capturedAmount = AmountOfMoney::fromStandardUnit($transaction->getCapturedAmount(), $transactionCurrencyCode);

                if (0 === $authorizedAmount->compare($capturedAmount)) {
                    $idOrderState = (int) \Configuration::getGlobalValue('PS_OS_PAYMENT');
                } elseif ($capturedAmount->getAmount()) {
                    $idOrderState = $this->settings->partiallyCapturedStatusId;
                } else {
                    return false;
                }

                return $idOrderState;
            case self::STATUS_CHARGED_BACK_DEPRECATED:
            case self::STATUS_CHARGED_BACK:
            case self::STATUS_PARTIALLY_CHARGED_BACK:
                return $this->settings->chargebackStatusId;
            case self::STATUS_AUTHORIZATION_REQUESTED:
                return $transaction->getState() !== self::STATE_FORWARDING || self::MULTIBANCO_PAYMENT_PRODUCT_CODE === $transaction->getPaymentProduct() || self::MOONEY_PAYMENT_PRODUCT_CODE === $transaction->getPaymentProduct() ? $this->settings->pendingAuthStatusId : false;
            case self::STATUS_PARTIALLY_REFUNDED:
                return $this->settings->partiallyRefundedStatusId;
            case self::STATUS_REFUNDED:
                return (int) \Configuration::getGlobalValue('PS_OS_REFUND');
            case self::STATUS_PARTIALLY_CAPTURED:
                return $this->settings->partiallyCapturedStatusId;
            case self::STATUS_EXPIRED:
            case self::STATUS_CANCELLED:
                return $newOrder ? false : (int) \Configuration::getGlobalValue('PS_OS_CANCELED');
            case self::STATUS_DENIED:
            case self::STATUS_REFUSED:
            case self::STATUS_AUTHORIZATION_REFUSED:
                return $newOrder ? false : (int) \Configuration::getGlobalValue('PS_OS_ERROR');
            default:
                return false;
        }
    }

    /**
     * @param \Cart       $cart
     * @param Transaction $transaction
     * @return TransactionPresented
     */
    public function presentNewOrder(\Cart $cart, Transaction $transaction): TransactionPresented
    {
        $idOrderState = $this->getPSStatusIdFromHiPayStatusId($transaction, true);
        if (false === $idOrderState) {
            return $this->dataPresented;
        }
        $paymentMethod = self::isGooglePayTransaction($transaction)
            ? $this->settings->otherPMSettings->findByCode(GooglePay::CODE)
            : $this->settings->cardPaymentSettings->findByCode($transaction->getPaymentProduct());
        $paymentMethodName = 'N/A';
        if (false === $paymentMethod) {
            $paymentMethod = $this->settings->otherPMSettings->findByCode($transaction->getPaymentProduct());
            if (false !== $paymentMethod) {
                $paymentMethodName = $paymentMethod->name;
            }
        } else {
            $paymentMethodName = $paymentMethod->name;
        }
        $customData = $transaction->getCustomData();
        $amountOfMoney = AmountOfMoney::fromStandardUnit($transaction->getOrder()->getAmount(), $transaction->getOrder()->getCurrency());
        $this->dataPresented->validateOrder = true;
        $this->dataPresented->validation['idCart'] = $cart->id;
        $this->dataPresented->validation['idOrderState'] = $idOrderState;
        $this->dataPresented->validation['idShop'] = $cart->id_shop;
        $this->dataPresented->validation['transactionReference'] = $transaction->getTransactionReference();
        $this->dataPresented->validation['amount'] = $amountOfMoney->getAmount();
        $this->dataPresented->validation['paymentMethod'] = sprintf('%s [%s]', $this->module->displayName, $paymentMethodName);
        $this->dataPresented->validation['secureKey'] = $cart->secure_key;
        $this->dataPresented->transaction['transactionReference'] = $transaction->getTransactionReference();
        $this->dataPresented->transaction['hiPayOrderId'] = $transaction->getOrder()->getId();
        $this->dataPresented->transaction['idCart'] = $cart->id;
        $transactionPaymentMethod = $transaction->getPaymentMethod();
        if ($customData && isset($customData['multiUse']) && 1 === (int) $customData['multiUse'] && $transactionPaymentMethod) {
            $this->dataPresented->token['saveToken'] = true;
            $this->dataPresented->token['idCustomer'] = $cart->id_customer;
            $this->dataPresented->token['brand'] = $transactionPaymentMethod->getBrand();
            $this->dataPresented->token['product'] = $transaction->getPaymentProduct();
            $this->dataPresented->token['token'] = $transactionPaymentMethod->getToken();
            $this->dataPresented->token['pan'] = str_replace('*', 'x', (string) $transactionPaymentMethod->getPan());
            $this->dataPresented->token['cardHolder'] = $transactionPaymentMethod->getCardHolder();
            $this->dataPresented->token['expiryMonth'] = $transactionPaymentMethod->getCardExpiryMonth();
            $this->dataPresented->token['expiryYear'] = $transactionPaymentMethod->getCardExpiryYear();
        }

        return $this->dataPresented;
    }

    /**
     * @param \Order      $order
     * @param Transaction $transaction
     * @param string|null $creatingTransactionReference
     * @return TransactionPresented
     */
    public function presentExistingOrder(\Order $order, Transaction $transaction, string $creatingTransactionReference = null): TransactionPresented
    {
        if ($order->module !== $this->module->name) {
            return $this->dataPresented;
        }
        if (null !== $creatingTransactionReference && $creatingTransactionReference !== $transaction->getTransactionReference()) {
            $this->logger->debug(sprintf(
                'Transaction %s - Notification ignored: order %d was created by transaction %s',
                $transaction->getTransactionReference(),
                $order->id,
                $creatingTransactionReference
            ));

            return $this->dataPresented;
        }
        $idOrderState = $this->getPSStatusIdFromHiPayStatusId($transaction);
        if (false === $idOrderState) {
            return $this->dataPresented;
        }
        $this->dataPresented->orderId = (int) $order->id;
        $this->dataPresented->transaction['transactionReference'] = $transaction->getTransactionReference();
        $this->dataPresented->transaction['hiPayOrderId'] = $transaction->getOrder()->getId();
        $this->dataPresented->transaction['idCart'] = $order->id_cart;
        try {
            $isMotoOrder = \Validate::isLoadedObject(\HiPayPaymentsMotoOrder::getHiPayMotoOrderByPsOrderId($order->id));
            $needTransactionSave = !\Validate::isLoadedObject(\HiPayPaymentsOrder::getHiPayOrderByPsOrderId($order->id));
            $this->dataPresented->saveMotoTransaction = $isMotoOrder && $needTransactionSave;
        } catch (\Exception $e) {
            return $this->dataPresented;
        }
        $newStatusPriority = $this->getOrderStatePriority($idOrderState);
        $bestHistoryPriority = $this->getBestHistoryPriority($order);
        if (($newStatusPriority < $bestHistoryPriority && $bestHistoryPriority) || $order->getHistory($order->id_lang, (int) $idOrderState)) {
            return $this->dataPresented;
        }
        $this->dataPresented->updateStatus = true;
        $this->dataPresented->newStatus = (int) $idOrderState;

        // PrestaShop sets the order to a "backorder" state at validation time when a product
        // is out of stock. After we apply the HiPay status normally, we must re-impose a
        // backorder state in the order history so downstream consumers (ERP sync, etc.) keep
        // seeing the order as backorder. Upgrade unpaid → paid when the HiPay notification
        // reports a successful payment.
        // Exception: refund/chargeback are final payment outcomes — once reached, do not
        // re-apply backorder, leave the order on its final HiPay status.
        $currentState = (int) $order->current_state;
        $outOfStockPaid = (int) \Configuration::getGlobalValue('PS_OS_OUTOFSTOCK_PAID');
        $outOfStockUnpaid = (int) \Configuration::getGlobalValue('PS_OS_OUTOFSTOCK_UNPAID');

        if (in_array($currentState, [$outOfStockPaid, $outOfStockUnpaid], true) && !$this->isFinalPaymentStatus($transaction)) {
            $this->dataPresented->needOOSChange = true;
            $this->dataPresented->oosStatus = $this->isNewStatusPaid($transaction)
                ? $outOfStockPaid
                : $outOfStockUnpaid;
        }

        return $this->dataPresented;
    }

    /**
     * @param Transaction $transaction
     * @return bool
     */
    private function isNewStatusPaid(Transaction $transaction): bool
    {
        $statusId = $transaction->getStatus();
        switch ($statusId) {
            case self::STATUS_CAPTURED:
            case self::STATUS_PARTIALLY_CAPTURED:
                return true;
            default:
                return false;
        }
    }

    /**
     * @param Transaction $transaction
     * @return bool
     */
    private function isFinalPaymentStatus(Transaction $transaction): bool
    {
        $statusId = $transaction->getStatus();
        switch ($statusId) {
            case self::STATUS_REFUNDED:
            case self::STATUS_PARTIALLY_REFUNDED:
            case self::STATUS_CHARGED_BACK_DEPRECATED:
            case self::STATUS_CHARGED_BACK:
            case self::STATUS_PARTIALLY_CHARGED_BACK:
                return true;
            default:
                return false;
        }
    }

    /**
     * @param int $idOrderState
     * @return int
     */
    private function getOrderStatePriority(int $idOrderState): int
    {
        switch ($idOrderState) {
            case $this->settings->pendingAuthStatusId:
                return 1;
            case (int) \Configuration::getGlobalValue('PS_OS_CANCELED'):
                return 2;
            case $this->settings->chargebackStatusId:
                return 3;
            case $this->settings->pendingCaptureStatusId:
                return 4;
            case $this->settings->partiallyCapturedStatusId:
                return 6;
            case (int) \Configuration::getGlobalValue('PS_OS_PAYMENT'):
                return 7;
            case (int) \Configuration::getGlobalValue('PS_OS_ERROR'):
                return 8;
            case $this->settings->partiallyRefundedStatusId:
                return 9;
            case (int) \Configuration::getGlobalValue('PS_OS_REFUND'):
                return 10;
            default:
                return 0;
        }
    }

    /**
     * @param \Order $order
     * @return int
     */
    private function getBestHistoryPriority(\Order $order): int
    {
        $history = $order->getHistory($order->id_lang);
        $best = 0;

        foreach ($history as $entry) {
            $priority = $this->getOrderStatePriority((int) $entry['id_order_state']);
            if ($priority > $best) {
                $best = $priority;
            }
        }

        return $best;
    }
}
