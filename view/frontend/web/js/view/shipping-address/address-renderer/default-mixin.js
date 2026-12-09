/**
 * @author    eBusiness360 – Maxime LESGUILLIER aka Maxcode
 * @copyright Copyright © 2026 eBusiness360 – Maxime LESGUILLIER aka Maxcode. Tous droits réservés.
 * @license   Licence propriétaire — voir le fichier LICENSE
 *
 * Carte d'adresse dans la LISTE des adresses enregistrees, a l'etape livraison.
 */
define([], function () {
    'use strict';

    return function (target) {
        var reglage = window.checkoutConfig && window.checkoutConfig.maxcodeAddressFormat;

        if (!reglage || !reglage.postcodeBeforeCity) {
            return target;   // module desactive : on rend le composant intact
        }

        return target.extend({
            defaults: {
                template: 'Maxcode_AddressFormat/shipping-address/address-renderer/default'
            }
        });
    };
});
