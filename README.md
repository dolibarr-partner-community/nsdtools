# NSDTOOLS FOR [DOLIBARR ERP CRM](https://www.dolibarr.org)

## Informations

- Numéro du module : 136510
- Dernière mise à jour : 20/12/2026
- Éditeur : [NSINFO](https://www.ns-info.fr)
- Thème : Eldy Menu
- Licence : GPLv3
- Disponible sur : Windows - MacOS - Linux

### Version

- Version : 24.1.0
- Durée de garantie : 180 jours
- PHP : 7.4 - 8.3
- Compatibilité : Dolibarr 20.0.0 - 24.0.x
- NSINFO Framework : 24.1.2 (intégré au module)

## Liens

- Support & Assistance : [Forum dolibarr.fr](https://dolibarr.fr) / Par mail à contact@ns-info.fr
- Support déclaration : [Ticket](https://support.ns-info.fr/)
- Documentation : [Wiki](https://www.ns-info.fr/)
- D'autres modules développés par NSINFO disponibles sur [Dolistore.com](https://www.dolistore.com/index.php?controller=search&orderby=position&orderway=desc&tag=&website=marketplace&search_query=NSINFO)

## Fonctionnalités

Nsdtools : Outils pour Dolibarr, sans aucune modification du Core.

Objets gérés : propositions commerciales, commandes clients, expéditions, factures clients, modèles de factures clients, demandes de prix fournisseurs, commandes fournisseurs, réceptions, factures fournisseurs et modèles de factures fournisseurs. Les réglages des objets sont regroupés sous un onglet « Clients » et un onglet « Fournisseurs », présentés en tableau : une ligne par option, une colonne par document (affichée seulement si le module Dolibarr du document est activé), et une colonne « Tous » pour modifier une option sur tous les documents à la fois ; les libellés et couleurs des boutons sont communs à tous les objets (onglet « Réglages »).

### Dépôt de fichiers par glisser-déposer

Juste sous le tableau des informations (nombre et taille totale des fichiers liés) de chaque fiche de Dolibarr et des modules complémentaires, une zone permet de déposer des fichiers (ou de cliquer pour les choisir) : ils sont envoyés avec le formulaire standard de la page (mêmes droits et contrôles), avec une barre de progression. L'onglet « Dépôt de fichiers » des réglages propose un sous-onglet Natif (une ligne par page Documents de Dolibarr) et un sous-onglet Externe (un interrupteur par module complémentaire) ; la zone est activée par défaut.

### Masquer les descriptions des lignes

- Bouton « Activer la modification en masse » (icône crayon), qui masque les descriptions des lignes, sur la fiche d'un document au statut **brouillon** (ou repassé en modification) ; bouton « Affichage normal » (icône œil ouvert) pour revenir à l'affichage habituel, affiché tant que les descriptions sont masquées (quel que soit le statut du document).
- Le choix ne concerne **que le document en cours** : les descriptions des lignes de produits / services ne sont plus affichées sous le produit mais dans son info-bulle, comme lorsque l'option « Afficher les descriptions de produits dans les lignes d'articles » des réglages des produits est désactivée.
- Le bouton est affiché quel que soit le réglage de cette option des produits (il donne aussi accès à la modification des lignes) ; il demande le droit de créer / modifier le document.
- Tant que les descriptions sont masquées, le formulaire d'ajout de lignes n'est pas affiché et les boutons « Valider », « Cloner » et « Supprimer » sont désactivés (actions également refusées par le serveur).
- Les documents PDF ne sont pas modifiés.
- Activable par objet dans l'onglet de l'objet (activé par défaut pour les propositions commerciales, avec la quantité modifiable, à l'activation du module).

### Modification groupée des lignes

- Quand les descriptions sont masquées sur un document au statut brouillon, les champs des lignes choisis dans l'onglet de l'objet deviennent des champs de saisie : libellé de la ligne (sous le produit ; tous les documents sauf expéditions et réceptions), réf. produit fournisseur (documents fournisseurs), taux de TVA, prix unitaire HT, prix unitaire TTC, quantité, unité (si les unités sont utilisées), remise (%), prix d'achat (documents clients, module Marges, droit de modifier les marges).
- Un seul bouton « Enregistrer les lignes » (icône disquette ; ou la touche Entrée dans un champ) enregistre en une fois toutes les lignes modifiées ; les autres valeurs des lignes sont conservées et le document PDF est régénéré comme lors de la modification d'une ligne.
- Option par objet : après l'enregistrement, retour automatique à l'« Affichage normal ».
- Contrôles : valeurs numériques, remise entre 0 et 100, prix minimum de vente du produit (documents clients). Tout ou rien : en cas d'erreur, rien n'est enregistré et les lignes en erreur sont indiquées.
- Si le prix HT et le prix TTC d'une même ligne sont modifiés, le prix HT est pris en compte. Une quantité à 0 passe la ligne en option sur les propositions et demandes de prix (comme dans Dolibarr) ; elle est refusée sur les commandes fournisseurs (Dolibarr l'enregistrerait à 1).
- Lignes non concernées : remises, lignes en option, titres / sous-totaux et autres lignes spéciales ; factures de situation non concernées.
- Non disponible sur les expéditions et réceptions (quantités par entrepôt et par lot).
- Interrupteur « Activer la modification des lignes » par document (onglets Clients / Fournisseurs), activé par défaut : désactivé, aucun champ n'est modifiable sur ce document.
- Ligne « Toutes les options du document », en tête du tableau : active ou désactive en un clic toutes les options d'un document (colonne « Tous » : tous les documents).
- Documents fournisseurs : liste des TVA d'achat, taxes locales calculées avec le fournisseur comme vendeur ; pas de prix d'achat ni de contrôle du prix minimum.
- Commandes et factures fournisseurs : Dolibarr ne gère pas le libellé de la ligne ; il est enregistré par le module et affiché sur la fiche et dans le PDF à la place du libellé du produit (module à désactiver / réactiver après la mise à jour pour l'impression PDF).

### Calendrier de plage dans les listes

- Option générale (onglet « Réglages »), activée par défaut à l'activation du module : dans les listes de Dolibarr (propositions, commandes, factures, etc.), les deux filtres de date « du » et « au » sont remplacés par un calendrier de plage du module NS INFO (23.8.2 ou plus) : sélection à la souris ou au doigt par glisser d'un jour à l'autre (la plage donne les bornes), ou un clic sur le premier jour puis un clic sur le dernier ; le filtre est appliqué aussitôt.

### Suppression groupée des lignes

- Option générale (onglet « Réglages »), valable pour tous les objets.
- Sur un document au statut brouillon (ou repassé en modification), que les descriptions soient masquées ou non : première colonne des lignes avec le numéro de ligne et une case à cocher ; dans l'en-tête de cette colonne, un bouton de suppression (icône corbeille, affichée dès qu'une ligne est cochée) et une case pour tout cocher.
- Le bouton supprime les lignes cochées après confirmation, puis recalcule le document (totaux, sauf expéditions et réceptions) et régénère le PDF. Tout ou rien : en cas d'erreur, aucune ligne n'est supprimée.
- Option générale « Suppression groupée des lignes sans confirmation » : la corbeille supprime directement les lignes cochées.
- Droit nécessaire : créer / modifier le document.

### Duplication de ligne

- Option générale (onglet « Réglages »), activée par défaut : sur les propositions, commandes et factures, clients et fournisseurs, au statut brouillon, un picto « Dupliquer la ligne » (vert) au-dessus du crayon de chaque ligne.
- Un clic copie la ligne juste en dessous de l'originale (produit, libellé, description, prix, quantité, TVA, remise, dates, attributs supplémentaires), recalcule les totaux et régénère le PDF.
- Option générale « Fiches brouillon : dupliquer les lignes cochées », activée par défaut : picto dans l'en-tête de la colonne des cases à cocher, à côté de la corbeille ; toutes les lignes cochées sont copiées, chacune juste sous sa ligne, puis le document est recalculé une seule fois (tout ou rien). La colonne des cases s'affiche aussi quand la suppression groupée est désactivée.
- Option générale « Documents : copier les lignes cochées vers un autre document », activée par défaut : picto sous la corbeille, dans l'en-tête de la colonne des cases à cocher, sur un document de n'importe quel statut. Une fenêtre permet de choisir un autre document brouillon du même type (recherche sur la référence, la référence du tiers et le tiers) et de garder les prix des lignes ou de les recalculer selon le tiers du document choisi ; les lignes sont ajoutées à la fin de ce document.
- Pas sur les lignes de remise ou d'acompte, ni sur les factures de situation.
- Droit nécessaire : créer / modifier le document.

### Listes : titres des colonnes toujours visibles

- Option (Réglages, sous-onglet « Listes ») : dans toutes les listes de Dolibarr, la ligne de titres des colonnes reste visible en haut de l'écran pendant le défilement ; la zone de recherche, au-dessus des titres, disparaît avec le défilement (la liste ne défile plus horizontalement sur les petits écrans).

### Fiches : recherche dans les tableaux « Lier à… »

- Option (Réglages, activée par défaut) : sur les fiches, les tableaux du menu « Lier à… » reçoivent une ligne de recherche sous les titres, un champ par colonne (réf., réf. client, montant, société), combinables, sans tenir compte des majuscules ni des accents ; dans la colonne des montants, > ou < suivi d'un nombre compare. Nombre de lignes affichées et bouton pour vider les filtres ; les lignes cochées restent visibles. Les boutons « Lier » et « Annuler » restent en bas de l'écran pendant le défilement.

### Carte de l'utilisateur : accès direct aux modules

- Option (Réglages, désactivée par défaut) : les administrateurs ont dans la carte de l'utilisateur (clic sur la photo en haut à droite) un picto engrenage, à gauche du nom, qui ouvre directement la page Configuration > Modules/Application.

### Listes : colonnes déplaçables, redimensionnables et fixables

- Options de l'onglet « Listes » : dans les listes activées, chaque utilisateur déplace les colonnes avec la poignée du titre, change leur largeur en faisant glisser le bord droit (un **double clic sur ce bord ajuste toutes les colonnes à leur contenu**, titres exclus), et **fixe une colonne à gauche** avec le petit picto d'épingle placé sous la poignée (droit et coloré quand la colonne est fixée). Les colonnes fixées forment un bloc à gauche de la liste, restent visibles quand la liste défile horizontalement ; une colonne fixée se place à droite de la dernière colonne fixée ; en la libérant, elle reprend sa place d'origine. Tout est enregistré pour chaque utilisateur ; le bouton de remise à zéro rétablit l'ordre d'origine.
- **Cadenas au bout du titre de chaque liste** : fermé, la liste reste dans la disposition choisie (ordre, largeurs, colonnes fixées) ; les poignées, l'œil, l'épingle et les boutons de remise à zéro et d'ajustement disparaissent. Ouvert, la liste redevient modifiable. Choix propre à chaque utilisateur et à chaque liste.
- Option « Listes : défilement dans leur cadre » (Réglages, sous-onglet « Listes ») (désactivée par défaut) : le bloc autour de la liste défile par lui-même, sa barre de défilement horizontale est celle de la page centrale et ne passe plus sous le menu de gauche ; les titres et les colonnes fixées restent visibles aux bords du cadre.

### Onglets des fiches toujours visibles

- Option générale (onglet « Réglages ») : sur toutes les fiches de Dolibarr, la barre des onglets (Fiche, Contacts, Documents…) reste visible en haut de l'écran, sous le menu, pendant le défilement ; avec l'option des titres de colonnes, les titres restent affichés sous les onglets.

### Fil d'Ariane toujours visible

- Option générale (onglet « Réglages »), proposée quand le module Breadcrumb (fil d'Ariane) est actif : sur toutes les pages de Dolibarr, le fil d'Ariane reste visible en haut de l'écran, sous le menu, pendant le défilement ; les onglets et les titres des colonnes toujours visibles se placent dessous.

### Titres des colonnes des lignes toujours visibles

- Option générale (onglet « Réglages ») : sur toutes les fiches de Dolibarr qui affichent un tableau de lignes, la ligne de titres des colonnes reste visible en haut de l'écran pendant le défilement des lignes (le tableau ne défile plus horizontalement sur les petits écrans).

### Boutons d'action toujours visibles

- Option générale (onglet « Réglages ») : sur toutes les fiches de Dolibarr (tiers, produits, documents, projets…), quel que soit leur statut, la barre des boutons d'action reste visible en bas de l'écran pendant le défilement de la page.

### Boutons

- Libellé et couleur des boutons « Activer la modification en masse », « Affichage normal » et « Enregistrer les lignes » réglables dans l'onglet « Réglages », communs à tous les objets ; libellé vide = libellé standard traduit (le bouton « Valeur par défaut » vide le libellé), couleur par défaut = couleur des boutons du thème (texte en noir ou blanc selon la couleur choisie).

## Traduction

- Français
- Anglais

## Installation

Le framework NSINFO est intégré au module (dossier `framework/`) : le module « NS INFO » n'est pas nécessaire. Il peut rester installé à côté, sans conflit.

### Méthode :

- Depuis le menu "Déployer/Installer un module externe" de Dolibarr :
- Glisser l'archive ZIP 'module_nsdtools-X.Y.Z' et cliquer sur "ENVOYER FICHIER"
- Activer le module dans la liste des Modules/Applications installés
