<?php
/**
 * @author    eBusiness360 – Maxime LESGUILLIER aka Maxcode
 * @copyright Copyright © 2026 eBusiness360 – Maxime LESGUILLIER aka Maxcode. Tous droits réservés.
 * @license   Licence propriétaire — voir le fichier LICENSE
 * @package   Maxcode_AddressFormat
 */
declare(strict_types=1);

namespace Maxcode\AddressFormat\Model;

use Magento\Checkout\Model\ConfigProviderInterface;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Expose le reglage au JavaScript du tunnel, via window.checkoutConfig.
 *
 * Les mixins en ont besoin pour decider s'ils remplacent le gabarit. Sans ce
 * pont, le reglage d'administration serait invisible cote navigateur et le
 * module s'appliquerait toujours -- ce qui reviendrait a ne pas etre reglable.
 */
class ConfigProvider implements ConfigProviderInterface
{
    public function __construct(
        private readonly Config $config,
        private readonly StoreManagerInterface $storeManager
    ) {
    }

    /**
     * @return array
     */
    public function getConfig(): array
    {
        try {
            $storeId = (int) $this->storeManager->getStore()->getId();
        } catch (\Exception $e) {
            $storeId = null;
        }

        return [
            'maxcodeAddressFormat' => [
                'postcodeBeforeCity' => $this->config->isPostcodeBeforeCity($storeId),
            ],
        ];
    }
}
