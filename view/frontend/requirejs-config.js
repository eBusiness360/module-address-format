/**
 * @author    eBusiness360 – Maxime LESGUILLIER aka Maxcode
 * @copyright Copyright © 2026 eBusiness360 – Maxime LESGUILLIER aka Maxcode. Tous droits réservés.
 * @license   Licence propriétaire — voir le fichier LICENSE
 */

/**
 * POURQUOI DES MIXINS ET NON UNE SURCHARGE DE THEME.
 *
 * Le gabarit d'affichage d'une adresse est fige dans le composant JavaScript
 * (`defaults.template`), pas dans le layout. On peut le corriger de trois
 * facons :
 *
 *   - surcharger le .html dans le THEME : le correctif
 *     est alors lie au theme et doit etre reporte a chaque theme, chaque site,
 *     et verifie a chaque montee de version du theme ;
 *   - remplacer le composant par `map` : cree une dependance circulaire des
 *     lors que le remplacant etend l'original ;
 *   - un MIXIN : le composant d'origine est passe au mixin, qui l'etend. Pas
 *     de circularite, pas de theme implique, et le correctif suit le module.
 */
var config = {
    config: {
        mixins: {
            'Magento_Checkout/js/view/shipping-address/address-renderer/default': {
                'Maxcode_AddressFormat/js/view/shipping-address/address-renderer/default-mixin': true
            },
            'Magento_Checkout/js/view/shipping-information/address-renderer/default': {
                'Maxcode_AddressFormat/js/view/shipping-information/address-renderer/default-mixin': true
            },
            'Magento_Checkout/js/view/billing-address': {
                'Maxcode_AddressFormat/js/view/billing-address-mixin': true
            }
        }
    }
};
