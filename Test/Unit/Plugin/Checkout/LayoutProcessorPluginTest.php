<?php
/**
 * @author    eBusiness360 – Maxime LESGUILLIER aka Maxcode
 * @copyright Copyright © 2026 eBusiness360 – Maxime LESGUILLIER aka Maxcode. Tous droits réservés.
 * @license   Licence propriétaire — voir le fichier LICENSE
 * @package   Maxcode_AddressFormat
 */
declare(strict_types=1);

namespace Maxcode\AddressFormat\Test\Unit\Plugin\Checkout;

use Magento\Checkout\Block\Checkout\LayoutProcessor;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\StoreManagerInterface;
use Maxcode\AddressFormat\Model\Config;
use Maxcode\AddressFormat\Plugin\Checkout\LayoutProcessorPlugin;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class LayoutProcessorPluginTest extends TestCase
{
    private Config|MockObject $config;
    private LayoutProcessor|MockObject $sujet;
    private LayoutProcessorPlugin $greffon;

    protected function setUp(): void
    {
        $this->config = $this->createMock(Config::class);
        $this->sujet  = $this->createMock(LayoutProcessor::class);

        $boutique = $this->createMock(StoreInterface::class);
        $boutique->method('getId')->willReturn(1);
        $gestionnaire = $this->createMock(StoreManagerInterface::class);
        $gestionnaire->method('getStore')->willReturn($boutique);

        $this->greffon = new LayoutProcessorPlugin($this->config, $gestionnaire);
    }

    /** Un fieldset d'adresse, avec les positions d'origine du coeur. */
    private function fieldset(): array
    {
        return [
            'children' => [
                'firstname'  => ['sortOrder' => 20],
                'lastname'   => ['sortOrder' => 30],
                'street'     => ['sortOrder' => 60],
                'city'       => ['sortOrder' => 70],
                'region_id'  => ['sortOrder' => 80],
                'postcode'   => ['sortOrder' => 90],
                'country_id' => ['sortOrder' => 100],
                'telephone'  => ['sortOrder' => 110],
            ],
        ];
    }

    /** Rend les codes de champs tries par position. */
    private function ordreAffiche(array $enfants): array
    {
        uasort($enfants, static fn($a, $b) => ($a['sortOrder'] ?? 0) <=> ($b['sortOrder'] ?? 0));
        return array_keys($enfants);
    }

    public function testReordonneLeFieldsetDeLivraison(): void
    {
        $this->config->method('getFieldOrder')
            ->willReturn(['street', 'postcode', 'city', 'region_id', 'country_id', 'telephone']);

        $jsLayout = ['components' => ['checkout' => ['children' => [
            'steps' => ['children' => ['shipping-step' => ['children' => [
                'shippingAddress' => ['children' => [
                    'shipping-address-fieldset' => $this->fieldset(),
                ]],
            ]]]],
        ]]]];

        $r = $this->greffon->afterProcess($this->sujet, $jsLayout);
        $enfants = $r['components']['checkout']['children']['steps']['children']['shipping-step']
            ['children']['shippingAddress']['children']['shipping-address-fieldset']['children'];

        $this->assertSame(
            ['firstname', 'lastname', 'street', 'postcode', 'city', 'region_id', 'country_id', 'telephone'],
            $this->ordreAffiche($enfants),
            'le code postal doit passer avant la ville'
        );
    }

    /**
     * Le bloc reordonne ne doit pas remonter devant les champs NON listes.
     *
     * C'est le defaut d'une numerotation naive en 10, 20, 30... : prenom et nom
     * se retrouveraient apres l'adresse.
     */
    public function testNeDeplacePasLeBlocDansLeFormulaire(): void
    {
        $this->config->method('getFieldOrder')->willReturn(['postcode', 'city']);

        $jsLayout = ['components' => ['f' => $this->fieldset()]];
        $r = $this->greffon->afterProcess($this->sujet, $jsLayout);
        $enfants = $r['components']['f']['children'];

        $ordre = $this->ordreAffiche($enfants);
        $this->assertSame(['firstname', 'lastname'], array_slice($ordre, 0, 2));
        $this->assertLessThan(
            array_search('postcode', $ordre, true),
            array_search('street', $ordre, true),
            'la rue doit rester avant le code postal'
        );
    }

    /**
     * Le cas le plus souvent oublie : les adresses de FACTURATION, une par
     * moyen de paiement, chacune a un chemin different.
     */
    public function testTraiteAussiLesAdressesDeFacturation(): void
    {
        $this->config->method('getFieldOrder')->willReturn(['postcode', 'city']);

        $jsLayout = ['components' => ['checkout' => ['children' => [
            'steps' => ['children' => ['billing-step' => ['children' => [
                'payment' => ['children' => ['payments-list' => ['children' => [
                    'checkmo-form'    => ['children' => ['form-fields' => $this->fieldset()]],
                    'banktransfer-form' => ['children' => ['form-fields' => $this->fieldset()]],
                ]]]],
            ]]]],
        ]]]];

        $r = $this->greffon->afterProcess($this->sujet, $jsLayout);
        $liste = $r['components']['checkout']['children']['steps']['children']['billing-step']
            ['children']['payment']['children']['payments-list']['children'];

        foreach (['checkmo-form', 'banktransfer-form'] as $methode) {
            $ordre = $this->ordreAffiche($liste[$methode]['children']['form-fields']['children']);
            $this->assertLessThan(
                array_search('city', $ordre, true),
                array_search('postcode', $ordre, true),
                "adresse de facturation non traitee pour $methode"
            );
        }
    }

    /**
     * Les positions produites doivent etre STRICTEMENT croissantes.
     *
     * Le coeur produit des ex aequo -- ici `street` et `company` a 60. Les
     * recopier tels quels laisserait l'ordre final dependre de l'ordre du
     * tableau, donc du hasard.
     */
    public function testProduitDesPositionsStrictementCroissantes(): void
    {
        $this->config->method('getFieldOrder')
            ->willReturn(['company', 'street', 'postcode', 'city']);

        $jsLayout = ['components' => ['f' => ['children' => [
            'firstname' => ['sortOrder' => 20],
            'company'   => ['sortOrder' => 60],
            'street'    => ['sortOrder' => 60],   // ex aequo volontaire
            'city'      => ['sortOrder' => 70],
            'postcode'  => ['sortOrder' => 90],
        ]]]];

        $enfants = $this->greffon->afterProcess($this->sujet, $jsLayout)['components']['f']['children'];

        $positions = [];
        foreach (['company', 'street', 'postcode', 'city'] as $code) {
            $positions[] = (int) $enfants[$code]['sortOrder'];
        }

        $this->assertSame(
            $positions,
            array_values(array_unique($positions)),
            'deux champs ne doivent jamais partager une position'
        );
        $triees = $positions;
        sort($triees);
        $this->assertSame($triees, $positions, 'les positions doivent suivre l ordre demande');
    }

    /** Une position libre ne doit jamais empieter sur un champ non liste. */
    public function testNEmpieteJamaisSurUnChampNonListe(): void
    {
        $this->config->method('getFieldOrder')->willReturn(['street', 'postcode']);

        $jsLayout = ['components' => ['f' => ['children' => [
            'street'   => ['sortOrder' => 60],
            'postcode' => ['sortOrder' => 60],   // forcera un decalage
            'city'     => ['sortOrder' => 61],   // non liste : position a ne pas prendre
            'country_id' => ['sortOrder' => 70],
        ]]]];

        $enfants = $this->greffon->afterProcess($this->sujet, $jsLayout)['components']['f']['children'];

        $this->assertNotSame(
            61,
            (int) $enfants['postcode']['sortOrder'],
            'le decalage a ecrase la position d un champ non liste'
        );
    }

    /** Un noeud qui n'est pas une adresse ne doit pas etre touche. */
    public function testIgnoreLesNoeudsQuiNeSontPasDesAdresses(): void
    {
        $this->config->method('getFieldOrder')->willReturn(['postcode', 'city']);

        $jsLayout = ['components' => ['divers' => ['children' => [
            'city'    => ['sortOrder' => 10],   // un seul marqueur : insuffisant
            'couleur' => ['sortOrder' => 20],
        ]]]];

        $r = $this->greffon->afterProcess($this->sujet, $jsLayout);
        $this->assertSame($jsLayout, $r, 'un noeud a un seul marqueur ne doit pas etre reordonne');
    }

    /** Module desactive : le jsLayout ressort intact. */
    public function testNeFaitRienSiDesactive(): void
    {
        $this->config->method('getFieldOrder')->willReturn([]);

        $jsLayout = ['components' => ['f' => $this->fieldset()]];
        $this->assertSame($jsLayout, $this->greffon->afterProcess($this->sujet, $jsLayout));
    }
}
