/**
 * @author    eBusiness360 – Maxime LESGUILLIER aka Maxcode
 * @copyright Copyright © 2026 eBusiness360 – Maxime LESGUILLIER aka Maxcode. Tous droits réservés.
 * @license   Licence propriétaire — voir le fichier LICENSE
 *
 * Recapitulatif de l'adresse de livraison, affiche a l'etape paiement.
 */
define([], function () {
    'use strict';

    return function (target) {
        var reglage = window.checkoutConfig && window.checkoutConfig.maxcodeAddressFormat;

        if (!reglage || !reglage.postcodeBeforeCity) {
            return target;
        }

        return target.extend({
            defaults: {
                template: 'Maxcode_AddressFormat/shipping-information/address-renderer/default'
            }
        });
    };
});
