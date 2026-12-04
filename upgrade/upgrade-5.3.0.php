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

if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 *
 * @param HiPayPayments $module
 * @return bool
 */
function upgrade_module_5_3_0(HiPayPayments $module): bool
{
    /** @var HiPay\PrestaShop\Install\Installer $installer */
    $installer = $module->getService('hp.installer');
    $installer->getLogger()->info('Start of Upgrade module to 5.3.0');

    try {
        $apmConfiguration = (new Symfony\Component\Yaml\Parser())->parse(
            (string) file_get_contents($module->getLocalPath().'install/apm_subfiles/googlepay.yml')
        );
        $googlePayDefaults = $apmConfiguration['defaults'];

        $rows = Db::getInstance()->executeS(
            (new DbQuery())
                ->select('id_configuration, value')
                ->from('configuration')
                ->where(sprintf('name = "%s"', HiPay\PrestaShop\Settings\Settings::PS_CONFIG_KEY_OTHER_PM))
        );

        foreach ($rows ?: [] as $row) {
            $otherPMSettings = json_decode((string) $row['value'], true);
            if (!is_array($otherPMSettings) || empty($otherPMSettings['paymentMethods'])) {
                continue;
            }

            $codes = array_column($otherPMSettings['paymentMethods'], 'code');
            if (in_array(HiPay\PrestaShop\Settings\Entity\APM\GooglePay::CODE, $codes, true)) {
                continue;
            }

            $positions = array_map('intval', array_column($otherPMSettings['paymentMethods'], 'position'));
            $googlePay = $googlePayDefaults;
            $googlePay['position'] = ($positions ? max($positions) : 0) + 1;
            $otherPMSettings['paymentMethods'][] = $googlePay;

            Db::getInstance()->update(
                'configuration',
                ['value' => pSQL(json_encode($otherPMSettings), true)],
                sprintf('id_configuration = %d', (int) $row['id_configuration'])
            );
        }
    } catch (Exception $e) {
        $installer->getLogger()->error($e->getMessage());
    }

    $installer->getLogger()->info('End of Upgrade module to 5.3.0');

    return true;
}
