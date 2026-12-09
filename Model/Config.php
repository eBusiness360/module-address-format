<?php
/**
 * @author    eBusiness360 – Maxime LESGUILLIER aka Maxcode
 * @copyright Copyright © 2026 eBusiness360 – Maxime LESGUILLIER aka Maxcode. Tous droits réservés.
 * @license   Licence propriétaire — voir le fichier LICENSE
 * @package   Maxcode_AddressFormat
 */
declare(strict_types=1);

namespace Maxcode\AddressFormat\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

/**
 * Lecture des reglages, en portee boutique.
 *
 * La portee compte : une installation multi-boutiques peut servir des pays aux
 * conventions differentes depuis un meme code.
 */
class Config
{
    private const XML_ENABLED              = 'maxcode_addressformat/general/enabled';
    private const XML_FIELD_ORDER          = 'maxcode_addressformat/general/field_order';
    private const XML_POSTCODE_BEFORE_CITY = 'maxcode_addressformat/general/postcode_before_city';

    public function __construct(
        private readonly ScopeConfigInterface $scopeConfig
    ) {
    }

    public function isEnabled(?int $storeId = null): bool
    {
        return $this->scopeConfig->isSetFlag(self::XML_ENABLED, ScopeInterface::SCOPE_STORE, $storeId);
    }

    public function isPostcodeBeforeCity(?int $storeId = null): bool
    {
        return $this->isEnabled($storeId)
            && $this->scopeConfig->isSetFlag(
                self::XML_POSTCODE_BEFORE_CITY,
                ScopeInterface::SCOPE_STORE,
                $storeId
            );
    }

    /**
     * Codes de champs, dans l'ordre d'affichage voulu.
     *
     * Le reglage est saisi a la main : on tolere les separateurs usuels (retour
     * a la ligne, virgule, point-virgule) et on neutralise ce qui n'est pas un
     * code de champ plausible. Un reglage mal saisi doit rester sans effet, pas
     * corrompre la mise en page du tunnel de commande.
     *
     * @return string[]
     */
    public function getFieldOrder(?int $storeId = null): array
    {
        if (!$this->isEnabled($storeId)) {
            return [];
        }

        $brut = (string) $this->scopeConfig->getValue(
            self::XML_FIELD_ORDER,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );

        $codes = preg_split('/[\s,;]+/', trim($brut)) ?: [];
        $codes = array_filter($codes, static fn($c) => $c !== '' && preg_match('/^[a-z0-9_]+$/i', $c));

        return array_values(array_unique($codes));
    }
}
