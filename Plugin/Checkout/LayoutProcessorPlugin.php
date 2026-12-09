<?php
/**
 * @author    eBusiness360 – Maxime LESGUILLIER aka Maxcode
 * @copyright Copyright © 2026 eBusiness360 – Maxime LESGUILLIER aka Maxcode. Tous droits réservés.
 * @license   Licence propriétaire — voir le fichier LICENSE
 * @package   Maxcode_AddressFormat
 */
declare(strict_types=1);

namespace Maxcode\AddressFormat\Plugin\Checkout;

use Magento\Checkout\Block\Checkout\LayoutProcessor;
use Magento\Store\Model\StoreManagerInterface;
use Maxcode\AddressFormat\Model\Config;

/**
 * Reordonne les champs d'adresse du tunnel de commande.
 *
 * POURQUOI UNE RECHERCHE RECURSIVE ET NON DES CHEMINS EN DUR.
 *
 * Les implantations courantes ecrivent le chemin complet du fieldset de
 * livraison, par exemple :
 *     ['components']['checkout']['children']['steps']['children']['shipping-step']
 *     ['children']['shippingAddress']['children']['shipping-address-fieldset']
 *
 * Trois defauts en decoulent :
 *   1. l'adresse de FACTURATION n'est pas traitee -- et il y en a une par moyen
 *      de paiement, a un chemin different pour chacun ;
 *   2. tout module tiers qui deplace ou renomme un noeud rend le greffon inerte,
 *      sans la moindre erreur ;
 *   3. une montee de Magento qui reorganise le jsLayout fait de meme.
 *
 * On identifie donc un fieldset d'adresse par ce qu'il CONTIENT -- des champs
 * nommes comme des composants d'adresse -- et non par l'endroit ou il se trouve.
 */
class LayoutProcessorPlugin
{
    /**
     * Un noeud est un fieldset d'adresse s'il porte au moins deux de ces
     * enfants. Deux suffisent a ecarter les faux positifs tout en tolerant les
     * formulaires alleges (retrait en magasin, adresse sans region...).
     */
    private const MARQUEURS = ['postcode', 'city', 'street', 'country_id', 'telephone'];

    public function __construct(
        private readonly Config $config,
        private readonly StoreManagerInterface $storeManager
    ) {
    }

    /**
     * @param LayoutProcessor $subject
     * @param array $jsLayout
     * @return array
     */
    public function afterProcess(LayoutProcessor $subject, array $jsLayout): array
    {
        try {
            $storeId = (int) $this->storeManager->getStore()->getId();
        } catch (\Exception $e) {
            $storeId = null;
        }

        $ordre = $this->config->getFieldOrder($storeId);
        if ($ordre === []) {
            return $jsLayout;
        }

        $this->parcourir($jsLayout, $ordre);

        return $jsLayout;
    }

    /**
     * Descend dans le jsLayout et reordonne chaque fieldset d'adresse rencontre.
     *
     * @param array $noeud
     * @param string[] $ordre
     */
    private function parcourir(array &$noeud, array $ordre): void
    {
        if (isset($noeud['children']) && is_array($noeud['children'])) {
            if ($this->estFieldsetAdresse($noeud['children'])) {
                $this->reordonner($noeud['children'], $ordre);
            }
            foreach ($noeud['children'] as &$enfant) {
                if (is_array($enfant)) {
                    $this->parcourir($enfant, $ordre);
                }
            }
            unset($enfant);
            return;
        }

        // Racine du jsLayout : ['components'][...] sans cle 'children'.
        foreach ($noeud as &$enfant) {
            if (is_array($enfant)) {
                $this->parcourir($enfant, $ordre);
            }
        }
        unset($enfant);
    }

    /**
     * @param array $enfants
     * @return bool
     */
    private function estFieldsetAdresse(array $enfants): bool
    {
        return count(array_intersect(self::MARQUEURS, array_keys($enfants))) >= 2;
    }

    /**
     * Applique l'ordre voulu sans deplacer le bloc dans le formulaire.
     *
     * On ne numerote pas 10, 20, 30... : ce serait projeter les champs
     * concernes tout en haut, devant des champs non listes -- prenom, nom,
     * attributs client personnalises -- qui portent des valeurs plus basses.
     *
     * On reutilise donc les positions DEJA occupees par ces memes champs, et
     * on se contente de les redistribuer. Le bloc garde sa place, seul l'ordre
     * interne change.
     *
     * @param array $enfants
     * @param string[] $ordre
     */
    private function reordonner(array &$enfants, array $ordre): void
    {
        $presents = array_values(array_filter($ordre, static fn($c) => isset($enfants[$c])));
        if (count($presents) < 2) {
            return;
        }

        $positions = [];
        foreach ($presents as $code) {
            $positions[] = isset($enfants[$code]['sortOrder'])
                ? (int) $enfants[$code]['sortOrder']
                : 0;
        }
        sort($positions);

        // Positions occupees par les champs QUE L'ON NE TOUCHE PAS. On ne doit
        // jamais tomber dessus en dedoublonnant, sous peine de croiser un champ
        // etranger au bloc.
        $interdites = [];
        foreach ($enfants as $code => $def) {
            if (!in_array($code, $presents, true) && isset($def['sortOrder'])) {
                $interdites[(int) $def['sortOrder']] = true;
            }
        }

        // Les positions d'origine comportent parfois des EX AEQUO -- le coeur en
        // produit, par exemple entre `company` et `street`. Les recopier telles
        // quelles laisserait l'ordre final dependre de l'ordre du tableau, donc
        // du hasard. On impose une suite strictement croissante.
        $precedente = null;
        foreach ($presents as $i => $code) {
            $p = $positions[$i];
            if ($precedente !== null && $p <= $precedente) {
                $p = $precedente + 1;
            }
            while (isset($interdites[$p])) {
                $p++;
            }
            $enfants[$code]['sortOrder'] = $p;
            $precedente = $p;
        }
    }
}
