/**
 * @author    eBusiness360 – Maxime LESGUILLIER aka Maxcode
 * @copyright Copyright © 2026 eBusiness360 – Maxime LESGUILLIER aka Maxcode. Tous droits réservés.
 * @license   Licence propriétaire — voir le fichier LICENSE
 *
 * Recapitulatif de l'adresse de FACTURATION, sous chaque moyen de paiement.
 *
 * Ce composant expose son gabarit sous `detailsTemplate` et non `template` :
 * `template` rend le formulaire, `detailsTemplate` rend la carte en lecture
 * seule. C'est la seconde qui porte l'ordre ville / code postal.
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
                detailsTemplate: 'Maxcode_AddressFormat/billing-address/details'
            }
        });
    };
});
