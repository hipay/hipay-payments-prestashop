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

namespace HiPay\PrestaShop\Settings\Validation;

use AG\PSModuleUtils\Settings\Validation\AbstractValidationData;
use HiPay\PrestaShop\Settings\Entity\PaymentMethod;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * Class OtherPMSettingsValidation
 */
class OtherPMSettingsValidation extends AbstractValidationData
{
    /**
     * @param mixed[] $array
     * @return mixed[]
     */
    public function getValidationData($array): array
    {
        $constraints = [
            'paymentMethods' => new Assert\All([
                'constraints' => [
                    new Assert\Type('array'),
                    new Assert\Callback(function ($item, ExecutionContextInterface $context) {
                        if (!is_array($item)) {
                            return; // Don't crash if bad input
                        }

                        $amountLabels = [
                            'minAmount' => $this->module->l('minimum amount', 'OtherPMSettingsValidation'),
                            'maxAmount' => $this->module->l('maximum amount', 'OtherPMSettingsValidation'),
                        ];
                        foreach ($amountLabels as $field => $label) {
                            if (!array_key_exists($field, $item)) {
                                continue;
                            }
                            if (!is_numeric($item[$field]) || $item[$field] < 0) {
                                $context->buildViolation(sprintf($this->module->l('The %s for payment method %s must be a positive number', 'OtherPMSettingsValidation'), $label, $item['name'] ?? ''))
                                    ->atPath(sprintf('[%s]', $field))
                                    ->addViolation();
                            }
                        }

                        if (
                            'bizum' === ($item['code'] ?? null) &&
                            array_key_exists('minAmount', $item) &&
                            is_numeric($item['minAmount']) &&
                            $item['minAmount'] < PaymentMethod::BIZUM_MIN_AMOUNT
                        ) {
                            $context->buildViolation(sprintf($this->module->l('The minimum amount for payment method %s cannot be lower than %s', 'OtherPMSettingsValidation'), $item['name'], PaymentMethod::BIZUM_MIN_AMOUNT))
                                ->atPath('[minAmount]')
                                ->addViolation();
                        }

                        if (
                            array_key_exists('minAmount', $item) &&
                            array_key_exists('maxAmount', $item) &&
                            is_numeric($item['minAmount']) &&
                            is_numeric($item['maxAmount']) &&
                            $item['maxAmount'] <= $item['minAmount'] &&
                            $item['maxAmount']
                        ) {
                            $context->buildViolation(sprintf($this->module->l('The maximum amount must be greater than minimum amount for payment method %s', 'OtherPMSettingsValidation'), $item['name']))
                                ->atPath('[minAmount]')
                                ->addViolation();
                        }
                    }),
                ]
            ]),
        ];

        $arrayToValidate = array_intersect_key($array, $constraints);
        $validationConstraints = array_intersect_key($constraints, $array);

        return ['array' => $arrayToValidate, 'constraints' => $validationConstraints];
    }
}
