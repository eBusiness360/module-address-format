<div align="center">

[English](README.md) · **Français**

# Maxcode Address Format pour Magento 2

**L'ordre des champs d'adresse réglé depuis l'administration, dans le tunnel de commande et dans le carnet d'adresses. Gratuit, sans surcharge de thème.**

![Licence : CLUF gratuit](https://img.shields.io/badge/licence-CLUF%20gratuit-1E4FA3)
![Magento 2.4](https://img.shields.io/badge/Magento-2.4.x-F26322)
![PHP 8.2+](https://img.shields.io/badge/PHP-8.2%2B-777BB4)

</div>

## Le problème

Magento range les champs d'adresse selon la convention nord-américaine : la ville avant le code
postal, la région avant les deux. Les blocs d'adresse en lecture seule du tunnel écrivent
« ville, région code_postal ». Le formulaire « Modifier l'adresse » de l'espace client a un ordre
figé dans son gabarit, et n'affiche aucun champ d'adresse ajouté par un autre module.

## Installation

```bash
bin/magento maintenance:enable
composer require "maxcode/module-address-format:*"
bin/magento setup:upgrade
bin/magento setup:di:compile
bin/magento setup:static-content:deploy fr_FR en_US
bin/magento cache:flush
bin/magento maintenance:disable
```

- **Mise à jour** : les mêmes commandes, avec `composer update "maxcode/*"` à la place de la ligne `composer require`.
- Remplacez `fr_FR en_US` par les langues de votre boutique et de son administration.
- Mode développeur : sautez `setup:di:compile` et `setup:static-content:deploy`.

En mode production, lancez aussi `bin/magento setup:static-content:deploy`.

Le module s'installe **désactivé** : il ne change rien à la boutique tant que le réglage
**Magasins › Configuration › Maxcode by eBusiness360.fr › Format des adresses › Activer** n'est pas à Oui.

Prérequis : Magento Open Source ou Adobe Commerce 2.4.x, PHP 8.2 ou plus récent, `maxcode/module-core`.
Développé sur Magento Open Source 2.4.8-p5 avec PHP 8.3.

Réglages : **Magasins › Configuration › Général › Format des adresses**, à la portée de la vue magasin.

## Ordre du tunnel de commande

- **Ordre des champs** : un code par ligne (`company`, `street`, `postcode`, `city`, `region_id`,
  `country_id`, `telephone`, `fax`, `vat_id`…). Par défaut : société, rue, code postal, ville,
  région, pays, téléphone.
- S'applique au formulaire de livraison **et** au formulaire de facturation de chaque moyen de paiement.
  Les formulaires d'adresse sont repérés par leurs champs, pas par un chemin de `jsLayout` codé en dur.
- Les champs non listés gardent leur place. Le bloc réordonné reste où il était : les positions
  existantes sont redistribuées, jamais renumérotées depuis zéro.
- **Code postal avant la ville dans les récapitulatifs** : les trois blocs en lecture seule (liste des
  adresses de livraison, récapitulatif de livraison, détail de facturation) affichent « code_postal ville »,
  la région seulement si elle est renseignée. Le module passe par des mixins RequireJS, sans surcharge
  de thème.

## Carnet d'adresses

Espace client › Carnet d'adresses › **Modifier l'adresse** (`customer/address/edit`, bloc
`customer_address_edit`).

Quand le module est activé pour la vue magasin, il remplace le gabarit du cœur par le sien, en deux
colonnes réglées par deux champs, un code par ligne :

| Réglage | Par défaut |
|---|---|
| Carnet d'adresses, formulaire : colonne de gauche (`address_book_left`) | `firstname`, `lastname`, `telephone`, `vat_id` |
| Carnet d'adresses, formulaire : colonne de droite (`address_book_right`) | `company`, `street`, `postcode`, `city`, `region`, `country_id` |

- Codes acceptés : `firstname` ou `lastname` (tout le bloc du nom, avec civilité, deuxième prénom et
  suffixe), `company`, `telephone`, `fax`, `street`, `vat_id`, `country_id`, `region` (ou `region_id`),
  `city`, `postcode`, et le code de tout champ ajouté par un autre module (voir plus bas).
- Les champs cités dans aucune des deux colonnes vont en fin de colonne de droite, dans l'ordre du cœur.
  Un code inconnu est ignoré ; un champ cité deux fois n'apparaît qu'à sa première place.
- Le balisage de chaque champ est celui du cœur : identifiants, classes de validation, nombre de lignes
  de rue, visibilité du n° de TVA, cases « adresse par défaut » et leurs messages, clé de formulaire,
  URL de succès et d'échec. Les deux colonnes sont les deux `fieldset` du cœur : le CSS des thèmes
  qui les mettent côte à côte s'applique tel quel.
- Le JavaScript est déclaré comme dans le cœur (`directoryRegionUpdater` pour pays → région et code
  postal facultatif, `addressValidation` pour l'avertissement de code postal). Breeze reconnaît ces
  deux noms et les remplace par ses propres composants : rien à ajouter pour un thème Breeze.
- Désactivé (réglage **Activer** à Non), le formulaire du cœur revient à l'identique.

## Ajouter un champ depuis un autre module

Un module ajoute un champ en déclarant un bloc enfant de `customer_address_edit` dans son propre
`view/frontend/layout/customer_address_form.xml`, avec deux arguments :

| Argument | Type | Rôle |
|---|---|---|
| `address_field_code` | string, obligatoire | code du champ ajouté |
| `after_field` | string, facultatif | code du champ après lequel l'afficher |

Les noms sont exposés en constantes :
`Maxcode\AddressFormat\ViewModel\AddressBookLayout::ARG_FIELD_CODE` et `::ARG_AFTER_FIELD`.

```xml
<page xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
      xsi:noNamespaceSchemaLocation="urn:magento:framework:View/Layout/etc/page_configuration.xsd">
    <body>
        <referenceBlock name="customer_address_edit">
            <block class="Magento\Framework\View\Element\Template"
                   name="vendor_module.address.reference"
                   template="Vendor_Module::address/reference.phtml">
                <arguments>
                    <argument name="address_field_code" xsi:type="string">buyer_reference</argument>
                    <argument name="after_field" xsi:type="string">vat_id</argument>
                </arguments>
            </block>
        </referenceBlock>
    </body>
</page>
```

- Le bloc est rendu juste après `after_field`, dans la colonne de ce champ. Plusieurs blocs après le
  même champ s'affichent dans l'ordre de déclaration ; `after_field` peut aussi désigner un autre champ
  ajouté.
- Sans `after_field`, ou si ce champ n'est rendu nulle part, le bloc va en fin de colonne de droite.
- Le marchand peut aussi citer `address_field_code` dans l'une des deux listes : le bloc prend alors
  cette place.
- Le bloc rend son propre balisage (`<div class="field …">`, `name` du champ à enregistrer). L'adresse
  en cours est accessible par `$block->getParentBlock()->getAddress()`. L'enregistrement de la valeur
  reste à la charge du module qui ajoute le champ.
- Les enfants sans `address_field_code` ne sont pas rendus, comme dans le gabarit du cœur.

## Limites

- Le formulaire du carnet d'adresses n'est remplacé que s'il utilise encore le bloc `customer_address_edit`
  du cœur. Un thème ou un module qui pose un autre gabarit sur ce bloc après celui-ci l'emporte.
- Le bloc du nom (civilité, prénom, deuxième prénom, nom, suffixe) est un widget du cœur rendu d'un seul
  tenant : ses parties ne peuvent pas être séparées.
- Les légendes des deux colonnes restent celles du cœur (« Informations de contact », « Adresse »),
  quel que soit le contenu choisi.
- Le formulaire d'adresse de l'administration, celui de la création de compte et le multi-adresses du
  tunnel ne sont pas concernés.
- Un module tiers qui remplace entièrement le tunnel de commande (tunnel en une page, par exemple) peut
  ne pas exposer ses formulaires au `LayoutProcessor` du cœur.

## Pour les développeurs

| Pièce | Rôle |
|---|---|
| `Plugin/Checkout/LayoutProcessorPlugin` | `afterProcess` sur `Magento\Checkout\Block\Checkout\LayoutProcessor` : ordre du tunnel |
| `Model/ConfigProvider` + mixins `view/frontend/web/js/view/…` | gabarits « code postal avant la ville » du tunnel |
| `view/frontend/layout/customer_address_form.xml` | gabarit du carnet d'adresses, posé avec `ifconfig` sur le réglage Activer |
| `ViewModel/AddressBookLayout` | colonnes ordonnées et placement des blocs enfants |

Tests unitaires : `vendor/bin/phpunit -c app/code/Maxcode/AddressFormat/dev/phpunit.xml` depuis la
racine de Magento (module dans `app/code`).

## Journal des modifications

Voir [CHANGELOG.md](CHANGELOG.md).

## Licence et support

Gratuit pour toutes les installations Magento que vous possédez ou exploitez. Vous recevez le code
source complet et pouvez l'adapter à vos besoins ; la redistribution n'est pas autorisée. Voir
[LICENSE](LICENSE) (CLUF des modules gratuits).

Fourni en l'état, **sans engagement de support ni de mise à jour**. Questions et prestations :
[ebusiness360.fr](https://www.ebusiness360.fr/contact/).
