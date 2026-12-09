<?php
/**
 * @author    eBusiness360 – Maxime LESGUILLIER aka Maxcode
 * @copyright Copyright © 2026 eBusiness360 – Maxime LESGUILLIER aka Maxcode. Tous droits réservés.
 * @license   Licence propriétaire — voir le fichier LICENSE
 * @package   Maxcode_AddressFormat
 */
declare(strict_types=1);

namespace Maxcode\AddressFormat\ViewModel;

use Magento\Framework\View\Element\AbstractBlock;
use Magento\Framework\View\Element\Block\ArgumentInterface;
use Magento\Store\Model\StoreManagerInterface;
use Maxcode\AddressFormat\Model\Config;

/**
 * Mise en page du formulaire « Modifier l'adresse » du carnet d'adresses
 * (customer/address/edit, bloc `customer_address_edit`).
 *
 * Produit deux colonnes ordonnees a partir des reglages, et y place les champs
 * que d'autres modules declarent comme blocs enfants de `customer_address_edit`.
 *
 * CONTRAT DU POINT D'EXTENSION. Un module ajoute un champ en declarant, dans son
 * propre `customer_address_form.xml`, un bloc enfant de `customer_address_edit`
 * avec deux arguments :
 *   - `address_field_code` (string, obligatoire) : code du champ ajoute ;
 *   - `after_field` (string, facultatif) : code du champ apres lequel l'afficher.
 * Les enfants sans `address_field_code` ne sont pas rendus, comme dans le coeur.
 */
class AddressBookLayout implements ArgumentInterface
{
    /** Argument de layout : code du champ apporte par le bloc enfant. */
    public const ARG_FIELD_CODE = 'address_field_code';

    /** Argument de layout : code du champ apres lequel placer le bloc enfant. */
    public const ARG_AFTER_FIELD = 'after_field';

    public const COLUMN_LEFT  = 'left';
    public const COLUMN_RIGHT = 'right';

    public const TYPE_FIELD = 'field';
    public const TYPE_CHILD = 'child';

    /**
     * Champs que rend le gabarit, dans l'ordre du coeur 2.4.8. `name` regroupe le
     * widget de nom (prefixe, prenom, deuxieme prenom, nom, suffixe), que le coeur
     * rend d'un seul tenant ; `region` regroupe la liste et la saisie libre.
     */
    public const CORE_FIELDS = [
        'name',
        'company',
        'telephone',
        'fax',
        'street',
        'vat_id',
        'country_id',
        'region',
        'city',
        'postcode',
    ];

    /** Codes acceptes dans les reglages, ramenes a un champ du gabarit. */
    private const ALIASES = [
        'firstname'  => 'name',
        'lastname'   => 'name',
        'prefix'     => 'name',
        'middlename' => 'name',
        'suffix'     => 'name',
        'region_id'  => 'region',
        'country'    => 'country_id',
        'zip'        => 'postcode',
    ];

    public function __construct(
        private readonly Config $config,
        private readonly StoreManagerInterface $storeManager
    ) {
    }

    /**
     * Colonnes du formulaire pour le bloc `customer_address_edit` donne.
     *
     * @return array{left: array<int, array{type: string, code: string, name?: string}>,
     *               right: array<int, array{type: string, code: string, name?: string}>}
     */
    public function getColumns(AbstractBlock $block): array
    {
        try {
            $storeId = (int) $this->storeManager->getStore()->getId();
        } catch (\Exception $e) {
            $storeId = null;
        }

        return $this->build(
            $this->config->getAddressBookLeft($storeId),
            $this->config->getAddressBookRight($storeId),
            $this->collectExtraFields($block)
        );
    }

    /**
     * Blocs enfants de `customer_address_edit` qui declarent un champ.
     *
     * @return array<int, array{code: string, after: ?string, name: string}>
     */
    public function collectExtraFields(AbstractBlock $block): array
    {
        $layout = $block->getLayout();
        $parent = $block->getNameInLayout();
        if (!$layout || !$parent) {
            return [];
        }

        $extras = [];
        foreach ($layout->getChildNames($parent) as $childName) {
            $child = $layout->getBlock($childName);
            if (!$child instanceof AbstractBlock) {
                continue;
            }
            $code = trim((string) $child->getData(self::ARG_FIELD_CODE));
            if ($code === '' || !preg_match('/^[a-z0-9_]+$/i', $code)) {
                continue;
            }
            $after = trim((string) $child->getData(self::ARG_AFTER_FIELD));
            $extras[] = [
                'code'  => $code,
                'after' => $after !== '' ? $after : null,
                'name'  => (string) $childName,
            ];
        }

        return $extras;
    }

    /**
     * Construit les deux colonnes.
     *
     * Regles :
     *  - chaque colonne suit l'ordre de son reglage ; un champ cite deux fois
     *    n'est rendu qu'a sa premiere place (gauche d'abord) ;
     *  - un code inconnu est ignore, sauf s'il designe un champ apporte par un
     *    autre module, qui prend alors cette place ;
     *  - les champs du gabarit absents des deux listes vont en fin de colonne de
     *    droite, dans l'ordre du coeur ;
     *  - un champ apporte par un autre module se place juste apres son
     *    `after_field` (dans l'ordre de declaration s'ils sont plusieurs) ; sans
     *    `after_field`, ou si celui-ci n'est rendu nulle part, il va en fin de
     *    colonne de droite.
     *
     * @param string[] $left
     * @param string[] $right
     * @param array<int, array{code: string, after?: ?string, name: string}> $extras
     * @return array{left: array<int, array<string, string>>, right: array<int, array<string, string>>}
     */
    public function build(array $left, array $right, array $extras): array
    {
        $placed  = [];
        $emitted = [];
        $columns = [self::COLUMN_LEFT => [], self::COLUMN_RIGHT => []];

        foreach ([self::COLUMN_LEFT => $left, self::COLUMN_RIGHT => $right] as $column => $codes) {
            foreach ($codes as $code) {
                $canonical = $this->canonical((string) $code);
                if (in_array($canonical, self::CORE_FIELDS, true)) {
                    if (!isset($placed[$canonical])) {
                        $placed[$canonical] = true;
                        $columns[$column][] = ['type' => self::TYPE_FIELD, 'code' => $canonical];
                    }
                    continue;
                }
                foreach ($extras as $i => $extra) {
                    if (!isset($emitted[$i]) && $extra['code'] === $code) {
                        $emitted[$i] = true;
                        $placed[$code] = true;
                        $columns[$column][] = $this->childEntry($extra);
                        break;
                    }
                }
            }
        }

        foreach (self::CORE_FIELDS as $code) {
            if (!isset($placed[$code])) {
                $placed[$code] = true;
                $columns[self::COLUMN_RIGHT][] = ['type' => self::TYPE_FIELD, 'code' => $code];
            }
        }

        // Champs ancres : rattaches au code qu'ils suivent.
        $anchored = [];
        foreach ($extras as $i => $extra) {
            if (isset($emitted[$i]) || empty($extra['after'])) {
                continue;
            }
            $anchored[$this->canonical((string) $extra['after'])][] = $i;
        }

        foreach ($columns as $column => $entries) {
            $columns[$column] = $this->weave($entries, $extras, $anchored, $emitted);
        }

        // Orphelins : sans ancre, ou ancres sur un champ rendu nulle part. Ceux
        // qui suivent un autre orphelin viennent avec lui ; un dernier passage
        // recueille les ancres circulaires, pour ne jamais perdre un champ.
        foreach ([true, false] as $firstPass) {
            foreach ($extras as $i => $extra) {
                if (isset($emitted[$i])) {
                    continue;
                }
                if ($firstPass && $this->followsPendingExtra($extra, $extras, $emitted)) {
                    continue;
                }
                $emitted[$i] = true;
                $columns[self::COLUMN_RIGHT] = array_merge(
                    $columns[self::COLUMN_RIGHT],
                    $this->weave([$this->childEntry($extra)], $extras, $anchored, $emitted)
                );
            }
        }

        return $columns;
    }

    /**
     * Vrai si le champ est ancre sur un autre champ ajoute, pas encore rendu.
     *
     * @param array<string, mixed> $extra
     * @param array<int, array<string, mixed>> $extras
     * @param array<int, bool> $emitted
     */
    private function followsPendingExtra(array $extra, array $extras, array $emitted): bool
    {
        if (empty($extra['after'])) {
            return false;
        }
        $after = $this->canonical((string) $extra['after']);
        foreach ($extras as $i => $other) {
            if (!isset($emitted[$i]) && $other !== $extra && $this->canonical((string) $other['code']) === $after) {
                return true;
            }
        }

        return false;
    }

    /**
     * Insere apres chaque entree les champs qui lui sont ancres, recursivement.
     *
     * @param array<int, array<string, string>> $entries
     * @param array<int, array<string, mixed>> $extras
     * @param array<string, int[]> $anchored
     * @param array<int, bool> $emitted
     * @return array<int, array<string, string>>
     */
    private function weave(array $entries, array $extras, array $anchored, array &$emitted): array
    {
        $out = [];
        foreach ($entries as $entry) {
            $out[] = $entry;
            $followers = [];
            foreach ($anchored[$this->canonical($entry['code'])] ?? [] as $i) {
                if (!isset($emitted[$i])) {
                    $emitted[$i] = true;
                    $followers[] = $this->childEntry($extras[$i]);
                }
            }
            if ($followers !== []) {
                $out = array_merge($out, $this->weave($followers, $extras, $anchored, $emitted));
            }
        }

        return $out;
    }

    /**
     * @param array<string, mixed> $extra
     * @return array<string, string>
     */
    private function childEntry(array $extra): array
    {
        return ['type' => self::TYPE_CHILD, 'code' => (string) $extra['code'], 'name' => (string) $extra['name']];
    }

    private function canonical(string $code): string
    {
        $code = strtolower(trim($code));

        return self::ALIASES[$code] ?? $code;
    }
}
