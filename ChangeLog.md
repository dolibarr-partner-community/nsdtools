# CHANGELOG NSDTOOLS FOR [DOLIBARR ERP CRM](https://www.dolibarr.org)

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
