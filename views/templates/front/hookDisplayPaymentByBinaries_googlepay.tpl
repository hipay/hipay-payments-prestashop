{**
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
 *
 *}

<div class="js-payment-binary js-payment-hipay-payments-apm-googlepay hipay-payments-apm-googlepay" style="position: relative;">
    <div class="js-hipay-payments-hosted-fields-overlay-googlepay hipay-payments-hosted-fields-overlay" style="display: none">
        <img src="{$smarty.const.BASE_URL|escape:'htmlall':'UTF-8'}/modules/hipaypayments/views/img/icons/loader.svg" alt="Loading..." />
    </div>
    <div id="js-hipay-payments-googlepay-error-message" class="alert alert-danger" style="display: none"></div>
    <div id="js-hipay-payments-hosted-fields-form-googlepay" class="hipay-payments-googlepay-container" style="height: 48px; min-width: 240px; max-width: 400px;"></div>
</div>
