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

use HiPay\PrestaShop\Settings\Entity\CardPaymentSettings;

if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * Class HiPayPaymentsPaymentModuleFrontController
 */
class HiPayPaymentsPaymentModuleFrontController extends ModuleFrontController
{
    /** @var HiPayPayments */
    public $module;

    /**
     * HiPayPaymentsPaymentModuleFrontController Constructor.
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * @return void
     * @throws Exception
     */
    public function postProcess(): void
    {
        switch (Tools::getValue('action')) {
            case 'sendHFPayment':
                $this->sendHostedFieldsPayment();
                break;
            case 'checkBancomatPayStatus':
                $this->checkBancomatPayStatus();
                break;
            case 'checkBizumStatus':
                $this->checkBizumStatus();
                break;
            default:
                break;
        }

        parent::postProcess();
    }

    /**
     * @return void
     * @throws Exception
     */
    private function sendHostedFieldsPayment()
    {
        /** @var \HiPay\PrestaShop\Api\PrestaShopSDK $sdk */
        $sdk = $this->module->getService('hp.sdk.gateway');
        /** @var \HiPay\PrestaShop\Logger\LoggerFactory $loggerFactory */
        $loggerFactory = $this->module->getService('hp.logger.factory');
        $logger = $loggerFactory->withChannel('HostedFieldsPayment');

        if (!Tools::getIsset('hipayData')) {
            $logger->error('Hosted Fields form submitted without hipayData (native form POST, HiPay SDK handler not attached)', [
                'contentType' => $_SERVER['CONTENT_TYPE'] ?? '',
                'ioBBPresent' => Tools::getIsset('ioBB'),
            ]);
            $this->errors[] = $this->module->l('The payment form was not ready when your order was submitted. Please try again.', 'payment');
            $this->redirectWithNotifications($this->context->link->getPageLink('order'));
        }

        $rawHiPayData = (string) Tools::getValue('hipayData');
        $data = json_decode($rawHiPayData, true);
        $logger->debug('Received Hosted Fields payment', null === $data ? [] : $data);

        try {
            if (null === $data) {
                $logger->error('Received hipayData that could not be decoded', ['length' => strlen($rawHiPayData)]);
                throw new Exception('Received null data');
            }
            $isGooglePay = \HiPay\PrestaShop\Settings\Entity\APM\GooglePay::CODE === ($data['wallet'] ?? '');
            if ($isGooglePay) {
                $data['card_brand'] = (string) ($data['payment_product'] ?? '');
                $data['payment_product'] = \HiPay\PrestaShop\Settings\Entity\APM\GooglePay::CODE;
                unset($data['one_click'], $data['multi_use'], $data['forceHostedPage'], $data['moto']);
            }
            $paymentMethodCode = $data['payment_product'] ?? '';
            $isCardPayment = isset(CardPaymentSettings::CARDS_PAYMENT_CODES[$paymentMethodCode]);
            /** @var \HiPay\PrestaShop\Builder\PaymentRequestBuilderFactory $requestBuilderFactory */
            $requestBuilderFactory = $this->module->getService('hp.payment_request.builder');
            /** @var \HiPay\PrestaShop\Builder\AbstractPaymentRequestBuilder $builder */
            $builder = $requestBuilderFactory->create($data, $this->context->cart, $isCardPayment);
            /** @var \HiPay\Fullservice\Gateway\Request\Order\OrderRequest $orderRequest */
            $orderRequest = $builder->buildRequest();

            if ($isGooglePay) {
                $paymentMethodCode = $orderRequest->payment_product;
            } else {
                $orderRequest->payment_product = $data['payment_product'] ?? '';
            }
            // $paymentMethod = new \HiPay\Fullservice\Gateway\Request\PaymentMethod\CardTokenPaymentMethod();
            if (isset($data['one_click']) && $data['one_click']) {
                $cardToken = (string) ($data['token'] ?? '');
                $isMultiUse = isset($data['multi_use']) && $data['multi_use'];
                if ((!$isMultiUse || HiPayPaymentsCustomerCard::isTokenSaved($cardToken))
                    && false === HiPayPaymentsCustomerCard::checkCustomerToken((int) $this->context->customer->id, $cardToken)
                ) {
                    throw new Exception('Customer card token not found');
                }
            }
            if (isset($data['one_click']) && $data['one_click']) {
                $orderRequest->one_click = 1;
            }

            $credentialsType = ('applepay' === $paymentMethodCode || 'APPLE-PAY' === ($data['source'] ?? ''))
                ? \HiPay\PrestaShop\Api\Credentials::CREDENTIALS_TYPE_APPLE_PAY
                : \HiPay\PrestaShop\Api\Credentials::CREDENTIALS_TYPE_MAIN;

            $transaction = $sdk
                ->init((int) $this->context->cart->id_shop, (int) $this->context->cart->id_shop_group, $credentialsType)
                ->server()
                ->requestNewOrder($orderRequest);
            if ($transaction->getState() === 'forwarding') {
                // Cas challenge 3DS
                $returnedData = [
                    'success' => true,
                    'redirectUrl' => $transaction->getForwardUrl()
                ];
            } else {
                $redirectParams = [
                    'orderid' => $transaction->getOrder()->getId(),
                    'reference' => $transaction->getTransactionReference(),
                    'action' => 'redirectFromPayment',
                    'returnType' => $transaction->getState(),
                    'paymentProduct' => $paymentMethodCode,
                ];
                $returnedData = [
                    'success' => true,
                    'redirectUrl' => $this->context->link->getModuleLink((string) $this->module->name, 'redirect', $redirectParams)
                ];
            }
        } catch (Exception $e) {
            $logger->error($e->getMessage(), ['file' => $e->getFile(), 'line' => $e->getLine()]);
            $returnedData = [
                'success' => false,
                'errorUrl' => $this->context->link->getModuleLink((string) $this->module->name, 'redirect', ['action' => 'paymentError']),
                'message' => $this->module->l('An error occurred while processing your payment. Please try again or contact our customer support', 'payment'),
            ];
        }

        die(json_encode($returnedData));
    }

    /**
     * @return void
     */
    private function checkBancomatPayStatus(): void
    {
        $this->checkPendingAppPaymentStatus();
    }

    /**
     * @return void
     */
    private function checkBizumStatus(): void
    {
        $this->checkPendingAppPaymentStatus();
    }

    /**
     * Generic status poll for payments that require mobile app confirmation (Bancomat Pay, Bizum, …).
     * @return void
     */
    private function checkPendingAppPaymentStatus(): void
    {
        $idCart = (int) Tools::getValue('idCart');
        $token = (string) Tools::getValue('token');

        if (!Validate::isUnsignedId($idCart) || !hash_equals((string) Tools::getToken(), $token)) {
            die(json_encode(['success' => false]));
        }

        $cart = new Cart($idCart);
        if (!\HiPay\PrestaShop\Utils\Tools::isCartOwnedByCurrentCustomer($cart, $this->context)) {
            die(json_encode(['success' => false]));
        }

        $order = \HiPay\PrestaShop\Utils\Tools::getOwnedOrderByCart($cart, $this->context, (string) $this->module->name);
        if (null === $order) {
            die(json_encode(['success' => true, 'status' => 'pending']));
        }

        $currentState = (int) $order->current_state;

        $failedStates = [
            (int) \Configuration::getGlobalValue('PS_OS_CANCELED'),
            (int) \Configuration::getGlobalValue('PS_OS_ERROR'),
        ];
        $successStates = [
            (int) \Configuration::getGlobalValue('PS_OS_PAYMENT'),
            (int) \Configuration::getGlobalValue('HIPAYPAYMENTS_OS_PENDING_CAPTURE'),
        ];

        if (in_array($currentState, $failedStates)) {
            die(json_encode(['success' => true, 'status' => 'failed']));
        }

        if (!in_array($currentState, $successStates)) {
            die(json_encode(['success' => true, 'status' => 'pending']));
        }

        $redirectUrl = $this->context->link->getPageLink(
            'order-confirmation',
            null,
            null,
            [
                'id_cart' => $idCart,
                'id_module' => (int) $this->module->id,
                'key' => $order->secure_key,
            ]
        );

        die(json_encode(['success' => true, 'status' => 'success', 'redirectUrl' => $redirectUrl]));
    }
}
