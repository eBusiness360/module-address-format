# Changelog — Maxcode_AddressFormat

Toutes les évolutions notables du module sont consignées ici.
Format [Keep a Changelog](https://keepachangelog.com/fr/1.1.0/), versions [SemVer](https://semver.org/lang/fr/).

## [1.2.1] - 2026-12-10 — Validation du formulaire sous Breeze

### Corrigé
- Thèmes Breeze : le formulaire « Ajouter / Modifier l'adresse » partait sans aucune validation côté
  navigateur (le composant `addressValidation` de Breeze, contrairement à celui de Luma, ne lance pas la
  validation). Les champs vides n'étaient refusés que par le serveur, en bloc. Le gabarit ajoute la
  validation au formulaire quand Breeze est actif (handle `breeze_default`) : erreurs sous chaque champ,
  sans envoi. Luma inchangé.

## [1.2.0] - 2026-12-10 — Désactivé à l'installation

### Modifié
- « Activer le module » vaut désormais **Non** par défaut, comme tous les modules Maxcode : une
  nouvelle installation ne change rien à la boutique tant que l'administrateur ne l'active pas.
- **Mise à jour depuis 1.1.x** : si le réglage « Activer » n'a jamais été enregistré, le module se
  coupe à la mise à jour. Avant de mettre à jour, enregistrez-le à Oui
  (`bin/magento config:set maxcode_addressformat/general/enabled 1`) ou passez-le à Oui en BO
  après coup. Pas de data patch automatique : le module n'a ni table ni patch antérieur qui
  permettrait de reconnaître une installation existante.

## [1.1.1] - 2026-12-09 — Onglet Maxcode

### Modifié
- La configuration passe de l'onglet « Général » à l'onglet **« Maxcode by eBusiness360.fr »**
  (Magasins › Configuration), comme les autres modules Maxcode. L'onglet est déclaré par le module
  lui-même : il s'affiche même sans `maxcode/module-core`. Chemins de configuration et droits ACL
  inchangés : aucun réglage à refaire.

## [1.1.0] - 2026-12-09 — Carnet d'adresses

### Ajouté
- **Formulaire « Modifier l'adresse » du carnet d'adresses** (`customer/address/edit`, bloc
  `customer_address_edit`) en deux colonnes ordonnées, posé par
  `view/frontend/layout/customer_address_form.xml` seulement quand le module est activé pour la vue
  magasin. Deux nouveaux réglages par vue magasin, un code par ligne :
  `address_book_left` (par défaut `firstname`, `lastname`, `telephone`, `vat_id`) et
  `address_book_right` (par défaut `company`, `street`, `postcode`, `city`, `region`, `country_id`).
  Les champs cités nulle part finissent la colonne de droite, dans l'ordre du cœur.
- Balisage du cœur 2.4.8 conservé champ par champ : identifiants, classes de validation, lignes de rue,
  visibilité du n° de TVA, cases et messages « adresse par défaut », clé de formulaire, URL de succès
  et d'échec, initialisation `directoryRegionUpdater` et `addressValidation` (reprises par Breeze).
- **Point d'extension** : tout module ajoute un champ par un bloc enfant de `customer_address_edit` avec
  les arguments `address_field_code` et `after_field` (constantes
  `AddressBookLayout::ARG_FIELD_CODE` et `::ARG_AFTER_FIELD`). Sans `after_field` rendu, le bloc finit
  la colonne de droite.
- `ViewModel/AddressBookLayout` et 13 tests unitaires (ordre par défaut, codes inconnus, champs
  manquants, champ ajouté après `vat_id`, `after_field` inconnu, ancres circulaires…).
- README en anglais et en français (`README.md`, `README.fr.md`).

### Modifié
- `maxcode/module-core` (^1.0.11) est requis par composer et `Maxcode_Core` figure dans la `sequence`
  du module, avec `Magento_Customer`.
- Tunnel de commande : aucun changement de comportement ni de valeur par défaut.

## [1.0.0] - 2026-09-17 — Première version

### Ajouté
- **Ordre des champs d'adresse** dans le tunnel de commande, réglable en
  administration (`Général → Address Format`). Un code de champ par ligne.
- **Prise en charge des adresses de facturation**, une par moyen de paiement.
- **Rendu des adresses en lecture seule** selon la convention locale — code
  postal avant la ville — sur les trois emplacements concernés : liste des
  adresses de livraison, récapitulatif de livraison, détail de facturation.
- Région rendue **conditionnelle** : les pays qui n'en renseignent pas ne
  produisent plus de virgule orpheline.
- Réglages par **portée boutique**, pour les installations multi-pays.
- 7 tests unitaires sur la logique de réordonnancement.

### Parti pris

Les modules de tri des champs d'adresse butent en général sur quatre limites.
Voici comment celui-ci les traite :

| Limite courante | Ici |
|---|---|
| Chemins de `jsLayout` codés en dur | Les fieldsets sont **reconnus par leur contenu** : un module tiers qui déplace un nœud ne rend pas le correctif inerte |
| Adresse de **livraison seulement** | Livraison **et** facturation, pour chaque moyen de paiement |
| Ordre figé dans le code | Réglable en administration |
| Ne touche pas l'affichage des adresses | Fournit les trois gabarits, **via des mixins** — donc sans surcharge de thème |

### Notes techniques
- Le rendu passe par des **mixins RequireJS**, pas par une surcharge de thème :
  le correctif suit le module et survit à un changement de thème.
- Les positions produites sont **strictement croissantes** et n'empiètent jamais
  sur celles des champs non listés. Le cœur produit des ex æquo — entre
  `company` et `street` par exemple — qui feraient dépendre l'ordre final de
  l'ordre du tableau.
- Le bloc réordonné **garde sa place** dans le formulaire : les positions
  existantes sont redistribuées, jamais renumérotées depuis zéro. Une
  numérotation naïve en 10, 20, 30 projetterait l'adresse devant les nom et
  prénom.
