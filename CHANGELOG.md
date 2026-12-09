# Changelog — Maxcode_AddressFormat

Toutes les évolutions notables du module sont consignées ici.
Format [Keep a Changelog](https://keepachangelog.com/fr/1.1.0/), versions [SemVer](https://semver.org/lang/fr/).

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
