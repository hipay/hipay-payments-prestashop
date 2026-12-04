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

<div class="form-group">
    <label class="control-label col-lg-3">
        {l s='Display name' mod='hipaypayments'}
    </label>
    <div class="col-lg-9">
        {foreach $data.extra.languages as $lang}
            <div class="input-group hipay-lang-input fixed-width-xxl" data-lang="{$lang.id_lang|intval}" {if !$lang@first}style="display:none"{/if}>
                <span class="input-group-addon">{$lang.iso_code|escape:'html':'UTF-8'}</span>
                <input type="text"
                       name="hpAdvancedPaymentSettings[paymentMethods][{$k|intval}][displayName][{$lang.id_lang|intval}]"
                       value="{if isset($data.otherPMSettings.paymentMethods[$k|intval]['displayName'][$lang.id_lang])}{$data.otherPMSettings.paymentMethods[$k|intval]['displayName'][$lang.id_lang]|escape:'html':'UTF-8'}{else}Google Pay{/if}"
                       placeholder="Google Pay"
                       class="form-control">
            </div>
        {/foreach}
        {if count($data.extra.languages) > 1}
            <div class="btn-group hipay-lang-switch" style="margin-top: 5px;">
                {foreach $data.extra.languages as $lang}
                    <button type="button" class="btn btn-default js-hipay-lang-btn {if $lang@first}active{/if}"
                            data-lang="{$lang.id_lang|intval}">{$lang.iso_code|escape:'html':'UTF-8'}</button>
                {/foreach}
            </div>
        {/if}
        <div class="help-block">
            {l s='Name of the payment method displayed at checkout.' mod='hipaypayments'}
        </div>
    </div>
</div>

<div class="form-group">
    <label class="control-label col-lg-3">
        {l s='Merchant display name' mod='hipaypayments'}
    </label>
    <div class="col-lg-9">
        <input type="text"
               class="fixed-width-xxl"
               maxlength="128"
               name="hpAdvancedPaymentSettings[paymentMethods][{$k|intval}][merchantDisplayName]"
               value="{$data.otherPMSettings.paymentMethods[$k|intval]['merchantDisplayName']|escape:'html':'UTF-8'}"/>
        <div class="help-block">
            {l s='Name displayed in the Google Pay window. If empty, the shop name is used.' mod='hipaypayments'}
        </div>
    </div>
</div>