<?php
/**
 * @author    eBusiness360 – Maxime LESGUILLIER aka Maxcode
 * @copyright Copyright © 2026 eBusiness360 – Maxime LESGUILLIER aka Maxcode. Tous droits réservés.
 * @license   Licence propriétaire — voir le fichier LICENSE
 * @package   Maxcode_AddressFormat
 */
declare(strict_types=1);

namespace Maxcode\AddressFormat\Test\Unit\ViewModel;

use Magento\Framework\View\Element\AbstractBlock;
use Magento\Framework\View\LayoutInterface;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\StoreManagerInterface;
use Maxcode\AddressFormat\Model\Config;
use Maxcode\AddressFormat\ViewModel\AddressBookLayout;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class AddressBookLayoutTest extends TestCase
{
    /** Valeurs par defaut livrees dans etc/config.xml. */
    private const DEFAULT_LEFT  = ['firstname', 'lastname', 'telephone', 'vat_id'];
    private const DEFAULT_RIGHT = ['company', 'street', 'postcode', 'city', 'region', 'country_id'];

    private Config|MockObject $config;
    private AddressBookLayout $layout;

    protected function setUp(): void
    {
        $this->config = $this->createMock(Config::class);

        $store = $this->createMock(StoreInterface::class);
        $store->method('getId')->willReturn(1);
        $storeManager = $this->createMock(StoreManagerInterface::class);
        $storeManager->method('getStore')->willReturn($store);

        $this->layout = new AddressBookLayout($this->config, $storeManager);
    }

    /**
     * Reduit une colonne a une liste lisible : code du champ, ou « child:code ».
     *
     * @return string[]
     */
    private function codes(array $entries): array
    {
        return array_map(
            static fn(array $e) => $e['type'] === AddressBookLayout::TYPE_CHILD ? 'child:' . $e['code'] : $e['code'],
            $entries
        );
    }

    public function testOrdreParDefaut(): void
    {
        $columns = $this->layout->build(self::DEFAULT_LEFT, self::DEFAULT_RIGHT, []);

        $this->assertSame(['name', 'telephone', 'vat_id'], $this->codes($columns['left']));
        $this->assertSame(
            ['company', 'street', 'postcode', 'city', 'region', 'country_id', 'fax'],
            $this->codes($columns['right']),
            'fax, absent des deux listes, doit finir la colonne de droite'
        );
    }

    public function testLesCodesInconnusSontIgnores(): void
    {
        $columns = $this->layout->build(
            ['firstname', 'colour', 'telephone', 'not-a-code'],
            ['street', 'shoe_size', 'postcode'],
            []
        );

        $this->assertSame(['name', 'telephone'], $this->codes($columns['left']));
        $this->assertSame(
            ['street', 'postcode', 'company', 'fax', 'vat_id', 'country_id', 'region', 'city'],
            $this->codes($columns['right'])
        );
    }

    public function testLesChampsManquantsFinissentLaColonneDeDroiteDansLOrdreDuCoeur(): void
    {
        $columns = $this->layout->build(['telephone'], ['city'], []);

        $this->assertSame(['telephone'], $this->codes($columns['left']));
        $this->assertSame(
            ['city', 'name', 'company', 'fax', 'street', 'vat_id', 'country_id', 'region', 'postcode'],
            $this->codes($columns['right'])
        );
    }

    public function testListesVidesDonnentLOrdreDuCoeurADroite(): void
    {
        $columns = $this->layout->build([], [], []);

        $this->assertSame([], $columns['left']);
        $this->assertSame(AddressBookLayout::CORE_FIELDS, $this->codes($columns['right']));
    }

    /** Prenom et nom forment un seul bloc : le second code cite ne cree pas de doublon. */
    public function testLeBlocDuNomNestRenduQuUneFois(): void
    {
        $columns = $this->layout->build(['lastname', 'firstname', 'middlename'], ['firstname', 'region_id'], []);

        $this->assertSame(['name'], $this->codes($columns['left']));
        $this->assertSame('region', $columns['right'][0]['code'], 'region_id est un alias de region');
        $this->assertNotContains('name', $this->codes($columns['right']));
    }

    public function testUnChampCiteDeuxFoisGardeSaPremierePlace(): void
    {
        $columns = $this->layout->build(['telephone'], ['telephone', 'street'], []);

        $this->assertSame(['telephone'], $this->codes($columns['left']));
        $this->assertSame('street', $columns['right'][0]['code']);
    }

    public function testChampAjouteApresVatId(): void
    {
        $extras = [
            ['code' => 'buyer_reference', 'after' => 'vat_id', 'name' => 'extra.buyer_reference'],
        ];
        $columns = $this->layout->build(self::DEFAULT_LEFT, self::DEFAULT_RIGHT, $extras);

        $this->assertSame(['name', 'telephone', 'vat_id', 'child:buyer_reference'], $this->codes($columns['left']));
        $this->assertSame('extra.buyer_reference', $columns['left'][3]['name']);
        $this->assertNotContains('child:buyer_reference', $this->codes($columns['right']));
    }

    public function testPlusieursChampsApresLeMemeChampGardentLOrdreDeDeclaration(): void
    {
        $extras = [
            ['code' => 'first_extra', 'after' => 'vat_id', 'name' => 'a'],
            ['code' => 'second_extra', 'after' => 'vat_id', 'name' => 'b'],
            ['code' => 'third_extra', 'after' => 'first_extra', 'name' => 'c'],
        ];
        $columns = $this->layout->build(self::DEFAULT_LEFT, self::DEFAULT_RIGHT, $extras);

        $this->assertSame(
            ['name', 'telephone', 'vat_id', 'child:first_extra', 'child:third_extra', 'child:second_extra'],
            $this->codes($columns['left'])
        );
    }

    public function testChampAjouteAvecAfterFieldInconnuVaEnFinDeColonneDeDroite(): void
    {
        $extras = [
            ['code' => 'delivery_note', 'after' => 'does_not_exist', 'name' => 'x'],
            ['code' => 'no_anchor', 'after' => null, 'name' => 'y'],
        ];
        $columns = $this->layout->build(self::DEFAULT_LEFT, self::DEFAULT_RIGHT, $extras);

        $right = $this->codes($columns['right']);
        $this->assertSame(['child:delivery_note', 'child:no_anchor'], array_slice($right, -2));
        $this->assertSame('fax', $right[count($right) - 3], 'les champs ajoutes suivent les champs manquants');
        $this->assertNotContains('child:delivery_note', $this->codes($columns['left']));
    }

    public function testUnChampAjouteCiteDansLesReglagesPrendCettePlace(): void
    {
        $extras = [
            ['code' => 'buyer_reference', 'after' => 'vat_id', 'name' => 'extra'],
        ];
        $columns = $this->layout->build(self::DEFAULT_LEFT, ['buyer_reference', 'street'], $extras);

        $this->assertSame(['child:buyer_reference', 'street'], array_slice($this->codes($columns['right']), 0, 2));
        $this->assertNotContains('child:buyer_reference', $this->codes($columns['left']));
    }

    public function testDesAncresCirculairesNePerdentAucunChamp(): void
    {
        $extras = [
            ['code' => 'a', 'after' => 'b', 'name' => 'a'],
            ['code' => 'b', 'after' => 'a', 'name' => 'b'],
        ];
        $columns = $this->layout->build(self::DEFAULT_LEFT, self::DEFAULT_RIGHT, $extras);

        $right = $this->codes($columns['right']);
        $this->assertSame(['child:a', 'child:b'], array_slice($right, -2));
    }

    public function testGetColumnsLitLesReglagesEtLesBlocsEnfants(): void
    {
        $this->config->method('getAddressBookLeft')->willReturn(self::DEFAULT_LEFT);
        $this->config->method('getAddressBookRight')->willReturn(self::DEFAULT_RIGHT);

        $child = $this->getMockBuilder(AbstractBlock::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['getData'])
            ->getMock();
        $child->method('getData')->willReturnCallback(static fn($key = '') => [
            AddressBookLayout::ARG_FIELD_CODE  => 'buyer_reference',
            AddressBookLayout::ARG_AFTER_FIELD => 'vat_id',
        ][$key] ?? null);
        $ignored = $this->getMockBuilder(AbstractBlock::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['getData'])
            ->getMock();
        $ignored->method('getData')->willReturn(null);

        $layout = $this->createMock(LayoutInterface::class);
        $layout->method('getChildNames')->with('customer_address_edit')
            ->willReturn(['extra.buyer_reference', 'unrelated.child']);
        $layout->method('getBlock')->willReturnMap([
            ['extra.buyer_reference', $child],
            ['unrelated.child', $ignored],
        ]);

        $block = $this->getMockBuilder(AbstractBlock::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['getLayout', 'getNameInLayout'])
            ->getMock();
        $block->method('getLayout')->willReturn($layout);
        $block->method('getNameInLayout')->willReturn('customer_address_edit');

        $columns = $this->layout->getColumns($block);

        $this->assertSame(['name', 'telephone', 'vat_id', 'child:buyer_reference'], $this->codes($columns['left']));
        $this->assertSame('extra.buyer_reference', $columns['left'][3]['name']);
        $this->assertStringNotContainsString('child:', implode(',', $this->codes($columns['right'])));
    }

    public function testParseCodesToleranceDeSaisie(): void
    {
        $this->assertSame(
            ['firstname', 'lastname', 'vat_id'],
            Config::parseCodes(" firstname\r\nlastname, vat_id;;firstname\n<script>\n")
        );
    }
}
