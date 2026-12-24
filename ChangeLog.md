# CHANGELOG NSDTOOLS FOR [DOLIBARR ERP CRM](https://www.dolibarr.org)

## 24.1.3 - 24/12/2026
- Performance : le CSS du module est mis en cache et ne bloque plus la session. Après la mise à jour, faire Ctrl+F5 une fois.

## 24.1.2 - 22/12/2026
- Lignes des documents : les pictos « importer », « dupliquer » et « modifier » sont côte à côte au lieu d'être empilés ; la colonne s'élargit et les lignes sont moins hautes
- Libellé et infobulle du réglage « Dupliquer la ligne » : « à côté du crayon » au lieu de « au-dessus du crayon », dans les cinq langues
- Compatibilité : Dolibarr 20 à 24 ; l'installation sur Dolibarr 19 n'est plus acceptée

## 24.1.1 - 20/12/2026
- Copie des lignes cochées vers un autre document retirée de NsDtools : elle est reprise par le module NsCopyLines (même picto dans l'en-tête de la colonne des cases à cocher), option « Documents : copier les lignes cochées vers un autre document » supprimée

## 24.1.0 - 20/12/2026
Duplication des lignes, simple et multiple, sur les fiches brouillon des propositions, commandes et factures, clients et fournisseurs :
- Duplication simple : picto « Dupliquer la ligne » (Font Awesome 7, vert) au-dessus du crayon de chaque ligne ; la copie complète (produit, libellé, description, prix, quantité, TVA et taxes locales, remise, dates, unité, prix d'achat, ligne parente, devise, attributs supplémentaires) est placée juste sous la ligne d'origine (option « Fiches brouillon : picto « Dupliquer la ligne » au-dessus du crayon », activée par défaut)
- Duplication multiple : picto « Dupliquer les lignes cochées » dans l'en-tête de la colonne des cases à cocher, à côté de la corbeille ; chaque copie est placée juste sous sa ligne, tout ou rien ; la colonne des cases s'affiche aussi sans la suppression groupée (option « Fiches brouillon : dupliquer les lignes cochées », activée par défaut)
- Copie vers un autre document : picto « Copier les lignes cochées vers un autre document » (cyan) sous la corbeille, dans l'en-tête de la colonne des cases à cocher, sur un document de n'importe quel statut ; fenêtre de choix d'un brouillon du même type (recherche sur la référence, la référence du tiers et le tiers) et des prix : gardés, ou recalculés selon le tiers du document choisi (prix de vente, niveau de prix, prix client, TVA et remise du client ; meilleur prix d'achat du fournisseur) ; lignes ajoutées à la fin du document choisi, tout ou rien (option « Documents : copier les lignes cochées vers un autre document », activée par défaut)
- Dans les deux cas : totaux recalculés et PDF régénéré, fiche rouverte à la même position de défilement ; réservé aux utilisateurs qui peuvent modifier le document ; pas sur les lignes de remise ou d'acompte ni sur les factures de situation

## 24.0.9 - 16/12/2026
- Cadenas au bout du titre de chaque liste aux colonnes déplaçables (après les autres pictos) : fermé, la liste reste dans la disposition choisie (ordre, largeurs, colonnes fixées, ajustement à la page) ; les poignées de déplacement et de largeur, l'œil, la punaise, la remise en place, le picto d'ajustement et celui du colonnage disparaissent, et aucun changement n'est enregistré. Ouvert, la liste redevient modifiable. Choix enregistré pour chaque utilisateur et chaque liste
- Correction : dans les listes aux colonnes déplaçables, le menu de la colonne Réf. (« Aperçu pdf » / « Téléchargement pdf », icône de téléchargement) s'ouvrait mais restait caché par la cellule ; il s'affiche de nouveau, au-dessus des lignes suivantes et des colonnes fixées
- Framework NSINFO 24.1.1 réintégré dans le module

## 24.0.8 - 07/12/2026
- Carte de l'utilisateur (clic sur la photo en haut à droite) : picto engrenage à gauche du nom qui ouvre directement la page Configuration > Modules/Application, réservé aux administrateurs (option « Carte de l'utilisateur : picto d'accès direct aux modules », désactivée par défaut)
- Framework NSINFO 24.0.12 réintégré dans le module

## 24.0.7 - 07/12/2026
- Fiches : recherche dans les tableaux « Lier à… » (choix des propositions, commandes, factures… à lier) : ligne de recherche sous les titres avec un champ par colonne (réf., réf. client, montant, société), plusieurs colonnes combinables, sans tenir compte des majuscules ni des accents, > ou < suivi d'un nombre dans la colonne des montants ; nombre de lignes affichées, bouton pour vider les filtres, lignes cochées toujours visibles ; curseur placé dans la recherche à l'ouverture de la liste (option « Fiches : recherche par colonne dans les tableaux « Lier à… » », activée par défaut)
- Boutons « Lier » et « Annuler » de ces tableaux flottants : ils restent en bas de l'écran pendant le défilement de la liste

## 24.0.6 - 03/12/2026
- Framework NSINFO 24.0.10 réintégré dans le module (une seule bibliothèque, seulement les éléments utilisés)

## 24.0.5 - 03/12/2026
- Fiches avec dates plus rapides : le calendrier d'une date ne charge plus la fiche à l'ouverture de la page, seulement au survol ou au clic
- Pages plus légères (21 à 69 Ko de moins) : scripts des listes, du calendrier, de la zone de dépôt et de l'horloge mis en cache par le navigateur
- Listes aux colonnes déplaçables plus fluides (colonnes épinglées, redimensionnement, glisser, ajustement automatique)
- Listes : boutons de remise en place et d'ajustement toujours dans la colonne des actions (stocks des produits, prélèvements, paiements des charges sociales…)
- Titres du tableau des lignes collants sur toutes les fiches, même avec peu de lignes
- Corrections : grande zone blanche à droite des listes (factures clients) ; liens « Date facturation » et « Date échéance » du paiement sans effet sur le calendrier ; liste aux largeurs enregistrées qui ne suivait plus la largeur de la page

## 24.0.4 - 30/11/2026
- Dernier commentaire du code resté en anglais traduit en français

## 24.0.3 - 28/11/2026
- Framework NSINFO intégré au module (dossier framework/, version 24.0.8) : bibliothèques, onglets Sauvegarde des paramètres / ChangeLog / À propos, styles, Font Awesome 7, sélecteurs de dates et d'heures, langues (nsdtoolsfw.lang). Le module nsinfo n'est plus nécessaire : dépendance et contrôle à l'activation supprimés ; fonctions du framework préfixées (nsdtoolsfw_) pour cohabiter avec un module nsinfo installé, quelle que soit sa version ; une page d'onglet ouverte sans module indiqué revient sur nsdtools. Désactiver puis réactiver le module après la mise à jour
- Commentaires des fichiers de langue et du script des listes traduits en français
- Dépôt GitHub déplacé vers dolibarr-partner-community/nsdtools

## 24.0.0 - 24/11/2026
- Numéro de module propre : 136510 (au lieu du 500000 du gabarit ModuleBuilder, partagé par plusieurs modules) ; désactiver puis réactiver le module après la mise à jour
- Administration : pictos en Font Awesome 7 colorés (charte NS INFO) aussi dans la matrice des documents (sous-onglets Clients / Fournisseurs et titres des colonnes par document) et sur le bouton de remise à zéro des colonnes des listes, au lieu des pictos gris de Dolibarr
- Commentaires du code traduits en français

## 23.3.15 - 23/11/2026
- Listes aux colonnes déplaçables et redimensionnables : les onglets des modules externes qui sont des listes standard de Dolibarr (ex. « Suivi des modules » d'un tiers, core/tab/*.php) sont aussi pris en charge (poignées, ajustement à la largeur de la page), activables / désactivables dans la configuration comme les autres listes des modules externes
- Listes aux colonnes déplaçables : listes des lignes de commandes (commande/list_det.php), des inventaires (product/inventory/list.php), des tâches d'un projet (projet/tasks.php), des paiements de charges fiscales/sociales (compta/sociales/payments.php), des articles de la base de connaissance (knowledgemanagement/knowledgerecord_list.php), des paiements de notes de frais (expensereport/payment/list.php), des bordereaux de remises de chèques (compta/paiement/cheque/list.php), des opérations diverses (compta/bank/various_payment/list.php), des déclarations de TVA (compta/tva/list.php) ; une liste dont le tableau n'a pas la classe « liste » est aussi prise en charge (tableau de la page avec une ligne de titres) et du temps consommé d'un projet ou d'une tâche (projet/tasks/time.php), activées à l'activation du module comme les autres (constantes créées ici)
- Listes aux colonnes déplaçables : picto au bout du titre de chaque liste (après le nombre de lignes) : chaque utilisateur désactive le colonnage de la liste pour lui (liste standard de Dolibarr, picto barré), puis le réactive d'un autre clic
- Commentaires du code traduits en français
- README : durée de garantie indiquée (180 jours), reprise par la fiche publiée

## 23.3.13 - 21/11/2026
- Application installable (module nspwadolibarr) : dans l'application, les fonctions du module sont coupées (boutons et lignes ajoutés aux fiches, pied de page, script et feuille de style) sans désactiver le module, qui reste actif dans le navigateur normal (`nsinfoIsPwaApp()` du framework NSINFO 24.0.2)
- Listes aux colonnes redimensionnables : nouvelle option « Ne pas ajuster les listes à la largeur de la page centrale » (NSDTOOLS_LISTCOLS_NOFIT, désactivée par défaut) : les colonnes gardent la largeur de leur contenu au lieu d'être agrandies ou réduites pour tenir sur la page, la liste peut défiler horizontalement. Chaque utilisateur peut changer ce choix pour chaque liste avec un picto Font Awesome 7 placé à côté du bouton de remise en place des colonnes (choix enregistré pour lui, largeurs remises à zéro)
- Listes : option « Mode téléphone des listes » (NSDTOOLS_LISTCOLS_PHONE, désactivée par défaut) : sur un écran de moins de 768 px de large, les listes ne sont jamais ajustées à la largeur de la page (picto d'ajustement masqué) et les colonnes ne s'épinglent pas ; rien n'est enregistré (largeurs, ajustement), la liste retrouve son état sur un ordinateur ; chaque utilisateur l'active ou la désactive pour toutes ses listes avec un picto téléphone Font Awesome 7 au bout du titre de la liste, affiché seulement sur un écran de téléphone (barré quand le mode est désactivé)
- Listes : une colonne masquée par l'œil, quand les largeurs des colonnes sont enregistrées et que la liste ne tient plus sur la largeur de la page, les colonnes sont ajustées automatiquement après le rechargement (comme par un double clic sur la poignée d'un titre) ; la page revient à la même position (défilement de la page et de la liste)
- Listes plus larges que la page : le bandeau au-dessus de la liste (filtres par catégorie, boutons) suit la largeur de la liste au lieu de s'arrêter au bord de la page, aussi avec l'option de liste dans un cadre
- Sécurité : l'enregistrement des colonnes des listes vérifie lui-même le jeton de sécurité (même quand la protection CSRF générale de Dolibarr n'est pas activée)

## 23.3.12 - 19/11/2026
- Titres de colonnes des lignes toujours visibles : ils se placent sous l'entête de fiche épinglé en haut par le module nsdashboard (variable --nsdtools-pin-h), sur tous les tableaux, même courts (moins de 8 lignes) ; une barre d'onglets en colonne verticale ne compte plus dans la hauteur à réserver en haut de la page
- Factures fournisseur en brouillon : quand UNE seule ligne est cochée (suppression groupée des lignes activée), une liste d'actions (« Changer le produit ») apparaît au-dessus des lignes ; le produit se choisit dans une fenêtre et seul le champ produit de la ligne change (nouvelle option « Changer le produit d'une ligne »). Quand le module nsaddeinvoicing est actif, nsdtools lui laisse les actions de masse sur les lignes (cases à cocher, suppression groupée, changement de produit)
- Listes aux colonnes déplaçables : cinq listes de plus (prix spécifiques par client, entrepôts, mouvements de stock, stocks des produits, charges sociales), activées à l'activation du module comme les autres (réactiver le module pour créer les constantes) ; la ligne des champs de recherche passe au-dessus des titres, comme dans les listes standard de Dolibarr, quand une page l'imprime sous les titres (prix spécifiques d'un client…)
- Listes aux colonnes redimensionnables ou de largeur fixe : la liste suit la largeur de la page quand le menu de gauche est réduit ou agrandi (ou la fenêtre redimensionnée), colonnes réduites ou agrandies en proportion quand elle remplissait la largeur ; le double clic sur la poignée ramène l'affichage dans la fenêtre sans débordement (colonnes réduites en proportion), même quand la page est plus large que la fenêtre ; le contenu d'une cellule ne déborde plus sur la colonne suivante (il se termine par « … »)
- Listes : la liste de choix d'un filtre de titre n'est plus coupée sur le bord gauche du cadre de la liste ; avec les onglets en colonne à gauche (onglets verticaux du module nsdashboard), la largeur du cadre ne retire plus cette colonne une seconde fois à droite : le tableau prend toute la largeur de la page
- Commentaires du code traduits en français

## 23.3.11 - 19/11/2026
- Documents avec lignes (propositions, commandes, factures, clients et fournisseurs) : option « Bouton pour masquer la zone des détails du document » (réglages généraux, désactivée par défaut) : un bouton « Masquer le détail » / « Afficher le détail » au-dessus de la zone (conditions, dates, tags… à gauche ; montants et marges à droite) la masque entièrement ou l'affiche de nouveau pour faire remonter les lignes ; sans l'option, pas de bouton ; choix propre à chaque utilisateur (paramètre de l'utilisateur)
- Documents avec lignes (propositions, commandes, factures, clients et fournisseurs) : trois options pour la liste de choix des produits de la ligne « Ajout nouvelle ligne » (réglages, sous-onglet vertical « Produits » placé sous « Général », désactivées par défaut) : libellé complet des produits (plus coupé après 48 caractères) ; liste élargie (seule la partie dépliée : elle commence à la verticale du bord gauche du champ et va jusqu'à la colonne du bouton « Ajouter » de la ligne ; le champ garde sa taille) ; sélection de plusieurs produits à la fois (une case à cocher devant chaque produit et un bouton « Ajouter la sélection » qui les ajoute tous au document en cours, quantité 1 et prix du produit)
- Listes aux colonnes déplaçables : la liste déroulante d'un champ de recherche (choix, tags…) s'ouvre au-dessus des titres de colonnes collants, elle n'est plus recouverte par la ligne des titres
- Listes dans leur cadre : pas de barre de défilement horizontale quand la liste tient dans le cadre (à quelques pixels près) ; les colonnes fixées gardent leur place
- Réglages : tous les pictos de l'administration (onglets, sous-onglets verticaux, listes de pages) sont ceux de Font Awesome 7 (framework NSINFO), en couleur

## 23.3.10 - 19/11/2026
- Ajustement automatique des colonnes (double clic) : quand les colonnes ajustées sont plus étroites que l'affichage en cours (cadre de la liste ou page), les colonnes non fixées se partagent la largeur restante, proportionnellement à leur largeur : la liste remplit toute la largeur
- Listes aux colonnes déplaçables : la poignée des titres est le picto « grip-vertical » de Font Awesome 7 (framework NSINFO), à la place des six petits carrés ; ces carrés restent en secours si le framework est absent
- Option « défilement dans leur cadre » : la barre de défilement verticale du cadre commence sous la ligne des titres (et sous la ligne des champs de recherche) (navigateurs de la famille Chrome ; la barre est dessinée par le module : largeur 14 px, pouce gris arrondi, flèches haut / bas / gauche / droite ; la barre commence sous la ligne des titres, avec sa flèche du haut ; la barre horizontale commence à droite des colonnes fixées)
- Listes aux colonnes déplaçables : le champ de recherche d'une colonne (liste déroulante) ne dépasse plus la largeur de sa colonne et n'élargit plus le tableau (surtout sur la dernière colonne) ; le texte des choix, lui, peut être plus large à l'ouverture de la liste
- Listes aux colonnes déplaçables : un petit œil sous la poignée de chaque titre masque la colonne, comme si on la décochait dans le sélecteur de champs de la liste (même case et même enregistrement par utilisateur de Dolibarr ; la colonne se réaffiche en la cochant). Option « Colonnes masquables par un œil dans les listes » (sous-onglet « Listes »), activée par défaut

## 23.3.9 - 18/11/2026
- Option « défilement dans leur cadre » : les blocs d'une fiche (fichiers joints et génération de documents, derniers événements, objets liés) ne reçoivent plus la largeur et la hauteur du cadre d'une liste : le tableau « Fichiers joints » ne passait plus sur la colonne des événements
- Listes : un choix dans une liste déroulante de la ligne des filtres lance la recherche aussitôt (retour à la première page). Option « Listes : lancer la recherche dès qu'un choix est fait dans un filtre », activée par défaut (sous-onglet « Listes ») ; sans effet sur les choix multiples et les morceaux de date
- Réglages : toutes les options des listes (titres toujours visibles, défilement dans leur cadre, colonne de sélection à gauche, colonnes redimensionnables, ajustement automatique, colonnes fixables, recherche dès un choix) sont regroupées dans le sous-onglet « Listes » des Réglages ; l'onglet des colonnes ne garde que les options par liste
- Firefox : la hauteur de la ligne de filtres des listes est remesurée à chaque changement de taille (sélecteur de période, champs mis en forme après le chargement) et par la distance réelle jusqu'à la ligne des titres : les titres collants ne recouvrent plus la première ligne (ex. `einvoicing/document_list.php`)

## 23.3.8 - 17/11/2026
- Colonne de sélection à gauche : la liste des champs à afficher (picto liste) s'ouvre vers la droite au lieu d'être coupée dans la colonne étroite, au-dessus des cellules grises

## 23.3.7 - 17/11/2026
- Colonnes redimensionnables : un **double clic sur le bord droit d'un titre ajuste toutes les colonnes** à la largeur de leur contenu, titres exclus (40 px au minimum, 420 px au maximum, texte coupé par « … » au-delà ; les lignes de titres et de filtres ne sont pas mesurées). Option « Ajustement automatique des colonnes (double clic) », activée par défaut (désactiver puis réactiver le module pour la créer)
- Nouvelle option « Listes : colonne de sélection (recherche, champs, cases à cocher) à gauche » (désactivée par défaut, sous-onglet « Listes » des Réglages) : la colonne d'actions passe à gauche du tableau, sans changer le réglage de Dolibarr qui s'applique à tout ; elle reste visible quand la liste défile
- Listes dans leur cadre : la page n'est plus élargie par la liste (le cadre reçoit la largeur que laisse la fenêtre, remesurée quand la barre verticale de la page apparaît ou disparaît) : plus de seconde barre horizontale sous le menu de gauche ; la bande au-dessus de la liste reste dans le cadre et la barre verticale est visuellement hors du tableau ; la zone de défilement ne dépasse plus la dernière colonne (champ caché d'un filtre « statut » placé très loin à droite)
- Colonnes fixées : un trait sépare chaque colonne fixée de la suivante et la première porte le bord gauche du tableau pendant le défilement ; elle ne se décale plus d'un pixel quand la liste commence à défiler ; la hauteur de la ligne des filtres est remesurée après un ajustement ou un redimensionnement (plus de ligne blanche entre filtres et titres)

## 23.3.6 - 17/11/2026
- Listes dont les colonnes sont déplaçables : colonnes fixables à gauche, avec un petit picto d'épingle sous la poignée du titre, qui change d'aspect (droit et coloré quand la colonne est fixée, penché et estompé sinon). Les colonnes fixées forment un bloc à gauche de la liste, restent visibles quand la liste défile horizontalement, et une colonne fixée se place à droite de la dernière colonne fixée ; libérer une colonne la remet à sa place d'origine. Enregistré pour chaque utilisateur ; le bouton de remise à zéro les libère. Option des réglages (Listes), activée par défaut (sur une installation existante, désactiver puis réactiver le module crée l'option)
- Nouvelle option « Listes : défilement dans leur cadre » (désactivée par défaut) : le bloc autour de la liste défile par lui-même, sa barre de défilement horizontale (et la verticale) est celle de la page centrale et ne passe plus sous le menu de gauche ; les titres des colonnes et les colonnes fixées restent visibles aux bords du cadre
- Réglages : les options qui concernent les listes (titres des colonnes toujours visibles, défilement dans leur cadre) sont regroupées dans un sous-onglet « Listes » des Réglages (entre « Général » et « Boutons »)
- Colonnes fixées : leurs titres restent au-dessus des titres des colonnes qui défilent (le z-index des cellules fixées était écrasé par la règle des titres figés, les titres qui défilaient passaient par-dessus)

## 23.3.5 - 16/11/2026
- Zone de dépôt de fichiers : une page peut la refuser avec `define('NSDTOOLS_NO_DROPZONE', 1)` avant main.inc.php (utilisé par dolistorefct pour l'import du fichier CSV)

## 23.3.4 - 10/11/2026
- Titres de colonnes figés des listes : opacité 1 imposée (le thème les rend à 80 % : les lignes qui défilent dessous transparaissaient, d'où la « surimpression ») et ligne des filtres figée aussi, juste au-dessus des titres : plus de bande vide entre les deux quand la page défile ; les lignes elles-mêmes sont transparentes (les cellules portent la couleur) : l'emplacement laissé par les cellules figées n'apparaît plus comme une bande grise ; le bloc qui défile autour du tableau (div-table-responsive, quand le tableau est dans un bloc intérieur) n'est plus un conteneur de défilement : les cellules figées étaient décalées de la hauteur du menu à l'ouverture de la page
- Liste des produits et services : filtre sur la date de création (période) avec le calendrier de période du framework NSINFO, sous la colonne « Date de création » (à afficher avec le sélecteur de colonnes) ; la période se saisit aussi au clavier, elle est conservée au tri et au changement de page ; option des réglages, activée par défaut ; le filtre ne s'ajoute qu'à la requête de la liste (pas aux requêtes de statistiques des produits : erreur « Unknown column p.datec »)

## 23.3.3 - 09/11/2026
- Calendriers de période et de jour (filtres de dates des listes, dates des fiches) : saisie des dates au clavier possible en plus du clic (champs en haut du calendrier ; calendrier du framework NSINFO 23.9.5)
- Titres de colonnes figés (listes et lignes des fiches) : fond rendu opaque (couleur de titre du thème posée sur la couleur de fond de la page), les lignes qui défilent dessous ne transparaissent plus (surimpression constatée sur la liste des tickets d'une fiche)
- Titres de colonnes figés : seulement sur un tableau d'au moins 8 lignes ; sur un tableau court (liste des tickets d'une fiche avec une seule ligne) les titres, retenus par le bas du tableau, laissaient une bande vide à leur place et recouvraient la dernière ligne
- Réglages : sections en sous-onglets verticaux, « Général » avant « Boutons » ; le dernier sous-onglet ouvert est mémorisé

## 23.3.2 - 08/11/2026
- Listes, colonnes déplaçables et redimensionnables : ajout des listes des paiements fournisseurs (fourn/paiement/list.php) et clients (compta/paiement/list.php) des comptes bancaires (compta/bank/list.php) et des ordres (compta/prelevement/orders_list.php) des lignes (compta/prelevement/list.php) des demandes (compta/prelevement/demandes.php) des rejets (compta/prelevement/rejets.php) des factures d'un bon de prélèvement (compta/prelevement/factures.php) et des partenariats (partnership/partnership_list.php), options NSDTOOLS_LISTCOLS_SUPPLIER_PAYMENT, NSDTOOLS_LISTCOLS_PAYMENT et NSDTOOLS_LISTCOLS_BANKACCOUNT et NSDTOOLS_LISTCOLS_DIRECTDEBIT_ORDER et NSDTOOLS_LISTCOLS_DIRECTDEBIT_LINE et NSDTOOLS_LISTCOLS_DIRECTDEBIT_REQUEST et NSDTOOLS_LISTCOLS_DIRECTDEBIT_REJECT et NSDTOOLS_LISTCOLS_DIRECTDEBIT_INVOICE et NSDTOOLS_LISTCOLS_PARTNERSHIP activées par défaut (Réglages > Listes ; réactiver le module pour la créer)

## 23.3.1 - 07/11/2026
- Listes, largeur des colonnes réglable : la bande au-dessus du tableau (recherche, boutons : liste_titre_bydiv) prend exactement la largeur affichée du tableau (bordures comprises) à chaque redimensionnement et au chargement des largeurs enregistrées
- Onglet « Sauvegarde des paramètres » (page générique de nsinfo 23.9.2, juste avant ChangeLog) : export des paramètres du module dans un fichier JSON et import sur un autre Dolibarr
- Fil d'Ariane du module Nsdashboard (barre #nsd-bc) : sa hauteur est prise en compte pour les onglets et les titres de colonnes fixes, qui restent sous la barre
- Listes (thème Saturne) : le bloc autour du tableau n'est plus limité en hauteur quand l'option « titres de colonnes fixes » est active ; sinon le tableau dépassait de son bloc, la page était plus courte que son contenu et le menu de gauche décrochait au défilement

## 23.3.0 - 04/11/2026
- Ajout d'un produit, position de la nouvelle ligne : le champ s'affiche aussi quand les numéros de ligne de Dolibarr ne sont pas affichés (colonne des cases à cocher de suppression des lignes)
- Lenteur au chargement des fiches avec dates en calendrier (propositions, commandes, factures) : les crayons de modification des lignes du tableau ne sont plus lus (une requête vers la fiche entière était envoyée par ligne)

## 23.2.10 - 04/11/2026
- Listes : colonnes redimensionnables (option NSDTOOLS_LISTCOLS_RESIZE, activée par défaut, Réglages > Listes ; réactiver le module pour la créer) : une poignée au bord droit de chaque titre change la largeur de la colonne à la souris ou au doigt ; les largeurs sont conservées par utilisateur et par liste, et le bouton de remise à l'ordre d'origine les efface aussi ; chaque colonne se redimensionne individuellement (les autres gardent leur largeur, la liste s'élargit et défile si besoin)
- Propositions, commandes et factures (clients et fournisseurs), ajout d'un produit : la colonne des numéros de la ligne d'ajout reçoit un champ « position » ; la nouvelle ligne prend cette place et les suivantes sont décalées d'un rang (option « Ajout d'un produit : position de la nouvelle ligne », activée par défaut, Réglages > Général ; réactiver le module pour la créer)

## 23.2.9 - 03/11/2026
- Page de connexion : séparateur « Page de connexion » dans les réglages ; option NSDTOOLS_LOGIN_WHITE (activée par défaut, Réglages > Général) : les champs identifiant et mot de passe restent blancs (ou de la couleur choisie, option NSDTOOLS_LOGIN_COLOR, blanc par défaut) même remplis par le navigateur (le thème de Dolibarr les peint en jaune pâle avec :-webkit-autofill) ; nouveau contexte de hook mainloginpage, à prendre en compte en réactivant le module
- Paiement d'une facture client (compta/paiement.php) : la date de paiement reçoit le calendrier moderne d'un seul jour, avec l'option des dates des factures clients (NSDTOOLS_INVOICE_DAYS)
- Paiement d'une facture fournisseur (fourn/facture/paiement.php) : la date de paiement reçoit le calendrier moderne d'un seul jour, avec l'option des dates des factures fournisseurs (NSDTOOLS_SUPPLIERINVOICE_DAYS)

## 23.2.8 - 03/11/2026
- Modèle de facture récurrente (compta/facture/card-rec.php) : la date de la prochaine génération reçoit le calendrier moderne (création et fiche), avec l'option des dates des factures clients

## 23.2.7 - 02/11/2026
- Fiches proposition / commande en consultation : les deux dates de la période de location (digilocplus) ne reçoivent plus chacune une pastille de calendrier ; digilocplus les regroupe sur une seule ligne « Période de location »
- Onglets collants : position, top et z-index en !important, car le module Upbuttons (option onglets collants) posait son propre top (style en ligne) et un z-index supérieur sur le même bloc, et les onglets recouvraient le fil d'Ariane
- Fil d'Ariane toujours visible : il est collant par la CSS seule (plus de dépendance à la classe posée par le JavaScript), sa hauteur est prévue par la CSS (33 px) puis mesurée, et mesurée de nouveau quand le module Breadcrumb l'ajoute après le chargement : les onglets et les titres de colonnes ne passent plus dessus
- Pages Documents (onglet « Fichiers joints » de Dolibarr et des modules complémentaires) : zone de glisser-déposer juste sous le tableau des informations (nombre et taille totale des fichiers liés), à défaut au-dessus du titre « Fichiers et documents joints » ; les fichiers déposés (ou choisis au clic) partent un par un avec le formulaire standard de la page (jeton, droits et contrôles de Dolibarr, barre de progression), puis la page se recharge
- Réglages : nouvel onglet « Dépôt de fichiers » avec les sous-onglets Natif (une ligne par page Documents de Dolibarr) et Externe (un interrupteur par module complémentaire trouvé à la volée), zone activée par défaut (constantes NSDTOOLS_DROPZONE_OFF_N_<PAGE> / NSDTOOLS_DROPZONE_OFF_C_<MODULE> quand elle est désactivée)

## 23.2.6 - 30/10/2026
- Fenêtres de confirmation de Dolibarr (clonage d'une facture, activation d'un service d'un contrat, clonage d'un salaire…) : les champs de date de la fenêtre prennent le calendrier NSINFO (option NSDTOOLS_POPUPDATES, activée par défaut ; réactiver le module pour la créer)
- Réglages : l'onglet « Dates et heures » passe au niveau de l'onglet « Colonnes » (admin/dates.php) avec ses sous-onglets Général (horloge, filtres de listes), Éléments de Dolibarr, Comptabilité et Modules complémentaires (interrupteur par module, avec un interrupteur pour tous) ; l'onglet Réglages ne garde que les sous-onglets Boutons et Général
- Fiches Dolibarr (propositions, commandes, factures…) en affichage : le crayon de chaque date est remplacé par la pastille calendrier (un clic sur la date ouvre le calendrier, enregistrement dès le choix), et l'horloge des heures s'ajoute à côté des dates qui ont une heure (option horloge générale)
- Modules complémentaires (dossier custom) : toutes les dates des pages des modules (hors listes) prennent le calendrier, l'horloge et la pastille à la place du crayon ; trouvées à la volée sur chaque installation, un interrupteur par module (activé par défaut) dans Réglages > Dates et heures (constante NSDTOOLS_DATES_OFF_<MODULE> quand il est désactivé)
- Fiche d'une proposition ou d'une commande : les dates de la période de location de digilocplus (début / fin) prennent le nouveau format de date : calendrier de période à la création, calendrier d'un jour (enregistré dès le choix) dans le formulaire du crayon ; l'enregistrement dès le choix fonctionne aussi pour les formulaires des attributs supplémentaires (update_extras)
- Langues : traductions allemande, espagnole et italienne (de_DE, es_ES, it_IT)
- Admin : les sous-onglets utilisent maintenant le style commun de nsinfo (classes nsinfo-subtabs / nsinfo-subtab, nsinfo 23.8.5 minimum)

## 23.2.5 - 30/10/2026
- Listes : le calendrier de plage remplace aussi les filtres de date « du / au » nommés search_xxx_from / search_xxx_to (ex. liste des salaires : dates de début et de fin)
- Fiche d'une facture client (compta/facture/card.php) : date de facture, date de point de taxe, date limite de règlement et date de fin de garantie choisies avec le calendrier d'un seul jour (option NSDTOOLS_INVOICE_DAYS, activée par défaut) ; en modification (formulaires « Modifier » de Dolibarr), la date est enregistrée dès le choix
- Fiche d'une facture fournisseur (fourn/facture/card.php) : date de facture et date limite de règlement choisies avec le calendrier d'un seul jour (option NSDTOOLS_SUPPLIERINVOICE_DAYS, activée par défaut) ; enregistrement aussitôt en modification, y compris pour la fiche d'une facture client
- Fiches avec calendrier d'un seul jour ou de plage (une option par fiche, activée par défaut, dans le tableau « Saisie des dates ») : proposition commerciale (NSDTOOLS_PROPAL_DAYS), commande client (NSDTOOLS_ORDER_DAYS), demande de prix fournisseur (NSDTOOLS_SUPPLIERPROPOSAL_DAYS), contrat (NSDTOOLS_CONTRACT_DAYS), note de frais (NSDTOOLS_EXPENSEREPORT_PERIOD), emprunt (NSDTOOLS_LOAN_PERIOD), projet (NSDTOOLS_PROJECT_PERIOD), charge sociale ou fiscale (NSDTOOLS_SOCIALCONTRIB_DAYS), don (NSDTOOLS_DONATION_DAYS), paiement de TVA et de taxe locale (NSDTOOLS_VAT_DAYS), déplacement (NSDTOOLS_TRIP_DAYS) ; seuls les champs d'un jour (sans heure) sont remplacés ; le calendrier est lu dans la liste getCardDatesList() de la classe d'actions
- Réglages : les onglets « Clients » et « Fournisseurs » sont regroupés dans l'onglet « Documents » (sous-onglets Clients / Fournisseurs, les pages customer.php et supplier.php affichent la même page) ; les colonnes des listes sont regroupées dans l'onglet « Colonnes » (sous-onglets « Natives (Dolibarr) » et « Modules complémentaires »)
- Listes : colonnes déplaçables (nouvel onglet « Colonnes » des réglages, une option NSDTOOLS_LISTCOLS_<LISTE> par liste, activées par défaut : propositions, commandes, expéditions, factures, demandes de prix, commandes et factures fournisseurs, réceptions, contrats, interventions, produits, tiers, contacts, projets, tâches, agenda, tickets, utilisateurs, dons, salaires, congés, notes de frais, écritures comptables, adhérents, écritures bancaires) : l'utilisateur fait glisser la poignée (six carrés) du titre d'une colonne (souris ou doigt), le clic sur le titre trie toujours, les cellules de toutes les lignes suivent ; la disposition est enregistrée par utilisateur (paramètre NSDTOOLS_COLS_<LISTE>, ajax/listcolumns.php) et réappliquée à chaque affichage ; les colonnes d'actions restent en place ; un bouton de remise en place automatique des colonnes dans chaque liste (à côté des actions du titre) et un bouton « Rétablir mon ordre des colonnes » dans les réglages ; la ligne des titres est reconnue même quand la ligne des filtres est une ligne « liste_titre » placée avant (listes de certains modules complémentaires, ex. followathena)
- Listes des modules complémentaires (dossier custom : pages list.php, xxx_list.php, xxx_listall.php, y compris dans core/<élément>/ ; ex. followathena/filerenew_list.php) : colonnes déplaçables comme les listes de Dolibarr, listes trouvées à la volée dans le dossier custom de chaque installation (rien à créer à l'activation : déplaçables sauf désactivation dans le sous-onglet « Modules complémentaires » de l'onglet « Colonnes » (le sous-onglet « Natives (Dolibarr) » regroupe les listes de Dolibarr) ; dans le sous-onglet « Modules complémentaires », les listes sont regroupées par module avec un interrupteur pour tout le module ; les modules et les listes portent leur vrai nom : nom du module lu dans son descripteur (getName()) et titre de la liste lu dans la page ($title, print_barre_liste, llxHeader) puis traduit avec les fichiers de langue du module (à défaut, nom de la page) ; seuls les noms de page de liste (list, xxx_list, xxx_listall, xxxlist…) sont retenus, constante NSDTOOLS_LISTCOLS_OFF_<MODULE>_<PAGE>) ; la clé est construite à partir du chemin de la page, sans parcourir les modules à chaque affichage
- Fiche d'un événement de l'agenda (comm/action/card.php) : date de début, date de fin et fin de répétition avec le calendrier d'un seul jour (option NSDTOOLS_EVENT_DAYS, activée par défaut) ; les heures gardent leur horloge ; la date de fin suit la date de début comme avant ; les champs d'une date seule ne masquent plus les listes d'heure et de minute de leur cellule
- Rapports de la comptabilité (compta/resultat, compta/stats, compta/tva, compta/localtax, compta/journal) : période choisie avec le calendrier de plage (option NSDTOOLS_REPORT_PERIOD, activée par défaut), rapport actualisé dès le choix
- Comptabilité : les six journaux (ventes, achats, banque, notes de frais, trésorerie, divers) et la balance (option NSDTOOLS_JOURNAL_PERIOD), la fiche d'une écriture comptable (date du document, NSDTOOLS_BOOKKEEPING_DAYS) et la fiche d'un exercice comptable (début et fin, NSDTOOLS_FISCALYEAR_PERIOD) utilisent les calendriers ; le calendrier de plage des listes s'applique à toutes les pages de /accountancy/ (listes, lignes, export)
- Journaux comptables (accountancy/journal/variousjournal.php) : période choisie avec le calendrier de plage (option NSDTOOLS_JOURNAL_PERIOD, activée par défaut), page actualisée dès le choix ; les deux dates étant dans la même cellule que le statut de journalisation, seuls les champs de date sont masqués
- Réglages : un onglet par section (Boutons, Général, Dates et heures, Comptabilité), chacun avec son picto en couleur ; l'onglet choisi est conservé, sans titre de section au-dessus des tableaux
- Heures : option générale NSDTOOLS_TIMECLOCK (activée par défaut, tableau « Options générales »), toutes les pages : les listes « heure » et « minute » de Dolibarr sont remplacées par une pastille qui ouvre l'horloge du module NS INFO (heure sur le cadran puis minutes, comme sur Android) ; les listes d'origine sont conservées (masquées) ; nécessite le module NS INFO 23.8.5
- Réglages : tableau « Comptabilité : saisie des dates (calendrier NSINFO) » (factures client et fournisseur, salaires, charges, TVA, emprunts, dons, notes de frais, déplacements)
- Réglages : nouveau tableau « Saisie des dates (calendrier NSINFO) » qui regroupe les options des calendriers (listes, période et dates de la fiche d'un salaire)
- Réglages : deux options propres à la fiche d'un salaire, activées par défaut à l'activation du module : NSDTOOLS_SALARY_PERIOD (début et fin de période) et NSDTOOLS_SALARY_DAYS (date de paiement et date de valeur) ; elles ne dépendent plus de l'option des listes (désactiver puis réactiver le module pour les créer sur une installation existante)
- Fiche d'un salaire (salaries/card.php), création et modification : dates de début et de fin de période choisies avec le même calendrier de plage, libellé « Date de début/fin »
- Fiche d'un salaire, création : « Date de paiement » et « Date de valeur » choisies avec le calendrier d'un seul jour (option single du calendrier NS INFO, nécessite le module NS INFO 23.8.5 ou plus)

## 23.2.4 - 29/10/2026
- Onglets fixés en haut de l'écran : désactivé sur les pages de ModuleBuilder (modulebuilder/index.php), dont les blocs d'onglets ne doivent pas être bloqués

## 23.2.3 - 27/10/2026
- Réglages, option générale (activée par défaut à l'activation) « Listes : sélection des dates de début et de fin avec le calendrier NSINFO » : dans les listes de Dolibarr, les deux filtres de date « du » et « au » sont remplacés par un calendrier de plage (module NS INFO 23.8.2 ou plus) : sélection à la souris ou au doigt par glisser d'un jour à l'autre, ou un clic sur le premier jour puis un clic sur le dernier ; le filtre est appliqué aussitôt
- Listes : les filtres de date nommés « _dtstart / _dtend » (listes générées par ModuleBuilder, comme celles de digilocplus) sont aussi remplacés par le calendrier de plage ; les filtres dont le préfixe se termine par « _ » (liste des commandes : search_dateorder_start_) sont aussi pris en compte

## 23.2.2 - 20/10/2026
- Enregistrement des lignes : seuls les champs modifiés sont envoyés et le jeton de sécurité est aussi passé dans l'adresse ; sur un document avec beaucoup de lignes, la limite de champs de PHP (max_input_vars) faisait perdre le jeton (erreur « CSRF protection … Token not provided ») et les dernières lignes
- Enregistrement des lignes : au-delà de la limite de champs du serveur, rien n'est envoyé et un message demande d'enregistrer en plusieurs fois (au lieu d'un enregistrement partiel sans avertissement)
- Bouton « Masquer les descriptions des lignes » renommé « Activer la modification en masse » (libellé par défaut), avec une icône crayon au lieu de l'œil barré ; un libellé personnalisé saisi dans les réglages reste prioritaire
- Bouton « Masquer les descriptions des lignes » affiché sur les documents brouillons quel que soit le réglage « Visualiser les descriptions des produits dans les formulaires » des produits (il n'apparaissait pas quand cette option était désactivée, ce qui empêchait aussi la modification des lignes)

## 23.2.1 - 19/10/2026
- Option générale « Fil d'Ariane toujours visible en haut de page », proposée quand le module Breadcrumb (fil d'Ariane) est actif : le fil d'Ariane reste visible en haut de l'écran, sous le menu ; les onglets et les titres des colonnes toujours visibles se placent dessous ; recharger les pages avec Ctrl + F5
- Réglages : après « Valeur par défaut », les libellés et couleurs des boutons affichent la valeur réellement utilisée (libellé standard traduit, couleur des boutons du thème) au lieu d'un champ vide et d'une couleur noire

## 23.2.0 - 16/10/2026
- Onglets Clients / Fournisseurs : interrupteur « Activer la modification des lignes » par document, en tête des champs modifiables (activé par défaut, les champs cochés sont conservés quand il est désactivé)
- Onglets Clients / Fournisseurs : ligne « Toutes les options du document » en tête du tableau, pour activer ou désactiver en un clic toutes les options d'un document (ou de tous les documents avec la colonne « Tous »)
- Commandes et factures fournisseurs : libellé de la ligne modifiable ; Dolibarr ne gérant pas ce libellé, il est enregistré par le module et affiché sur la fiche et dans le PDF à la place du libellé du produit
- Documents fournisseurs (demandes de prix, commandes, factures et modèles de factures) : champ « Réf. produit fournisseur » modifiable
- Après la mise à jour, désactiver puis réactiver le module (impression du libellé dans les PDF)

## 23.1.1 - 16/10/2026
- Compatibilité : Dolibarr 19 à 24, PHP 7.4 à 8.3
- Option générale « Suppression groupée des lignes sans confirmation » : la corbeille supprime directement les lignes cochées
- Suppression groupée sur les expéditions et réceptions : le message de confirmation n'annonce plus de recalcul du document
- Réglages : le bouton « Valeur par défaut » des libellés de boutons vide le libellé, qui reste ainsi traduit dans la langue de chaque utilisateur

## 23.1.0 - 09/10/2026
- Réglages : onglets « Clients » et « Fournisseurs » présentés en tableau (une ligne par option, une colonne par document), avec une colonne « Tous » pour modifier une option sur tous les documents à la fois
- Nouveaux documents : expéditions et réceptions (masquage des descriptions, suppression groupée des lignes, blocage de Valider / Supprimer), modèles de factures clients et fournisseurs (toutes les fonctions)
- Option générale « Boutons d'action toujours visibles en bas de page » : sur toutes les fiches de Dolibarr, la barre des boutons d'action reste visible pendant le défilement
- Option générale « Titres des colonnes des lignes toujours visibles en haut de page » : sur les fiches avec un tableau de lignes
- Option générale « Onglets des fiches toujours visibles en haut de page » : barre des onglets bloquée sous le menu ; les titres des colonnes se placent sous les onglets
- Option générale « Listes : titres des colonnes toujours visibles en haut de page » : la zone de recherche disparaît avec le défilement

## 23.0.0 - 09/10/2026
- Version initiale (module NS INFO, framework NSINFO obligatoire)
- Documents gérés : propositions commerciales, commandes et factures clients, demandes de prix, commandes et factures fournisseurs ; réglages regroupés sous les onglets « Clients » et « Fournisseurs », un sous-onglet par document dont le module est activé
- Bouton « Masquer les descriptions des lignes » sur un document brouillon, pour ce document seulement (descriptions affichées dans l'info-bulle du produit) ; bouton « Affichage normal » pour revenir à l'affichage habituel
- Descriptions masquées : formulaire d'ajout de lignes retiré, boutons Valider, Cloner et Supprimer désactivés
- Descriptions masquées sur un brouillon : saisie directe dans la liste des lignes des champs choisis (libellé, TVA, prix unitaire HT / TTC, quantité, unité, remise, prix d'achat), enregistrés ensemble par le bouton « Enregistrer les lignes » ; option de retour automatique à l'affichage normal
- Suppression groupée des lignes (option générale) : case à cocher et numéro de ligne en première colonne, suppression des lignes cochées puis recalcul du document
- Libellés et couleurs des boutons personnalisables, communs à tous les documents ; icônes œil barré, œil ouvert et disquette
- Contrôles à l'enregistrement : valeurs numériques, remise entre 0 et 100, prix minimum de vente (documents clients) ; tout ou rien en cas d'erreur ; PDF régénéré
