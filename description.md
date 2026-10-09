# NsDTools — Outils pour Dolibarr

Fiche de présentation du module pour **Dolistore.com** (version française puis version anglaise).

---

# 🇫🇷 Version française

## Nom du module

**NsDTools – Saisie rapide des lignes de vos devis, commandes et factures**

## Description courte

Masquez les descriptions des lignes d'un document pour n'afficher qu'une liste compacte, puis modifiez directement
dans cette liste les quantités, prix, remises, TVA ou libellés et enregistrez tout d'un seul clic.
Supprimez plusieurs lignes à la fois. Pour vos documents clients et fournisseurs.

## Description longue

### Vos documents longs deviennent enfin lisibles

Sur un devis de cinquante lignes, les descriptions des produits occupent tout l'écran : retrouver une ligne,
vérifier une quantité ou corriger un prix devient fastidieux. Dans Dolibarr, l'affichage des descriptions est un
réglage général, valable pour tous les documents.

**NsDTools** ajoute sur la fiche du document un bouton **« Masquer les descriptions des lignes »**, pour **ce document
seulement** : la liste devient compacte, les descriptions restent consultables dans l'info-bulle du produit. Un clic sur
**« Affichage normal »** les fait réapparaître.

### Modifiez toutes les lignes d'un coup

Quand les descriptions sont masquées sur un document brouillon, les colonnes de votre choix deviennent des
**champs de saisie directement dans la liste des lignes** :

- libellé de la ligne ;
- taux de TVA ;
- prix unitaire HT et TTC ;
- quantité et unité ;
- remise ;
- prix d'achat (documents clients, avec le module Marges).

Un seul bouton **« Enregistrer les lignes »** (ou la touche Entrée) enregistre toutes les lignes modifiées, recalcule les
totaux et régénère le PDF. Plus besoin d'ouvrir chaque ligne l'une après l'autre.

### Supprimez plusieurs lignes à la fois

Une case à cocher devant chaque ligne, une case « tout cocher » et une corbeille : les lignes cochées sont supprimées
après confirmation, puis le document est recalculé.

### Sûr et maîtrisé

- Les enregistrements se font **tout ou rien** : si une valeur est invalide, aucune ligne n'est modifiée et les lignes
  en erreur sont indiquées.
- Contrôles : valeurs numériques, remise entre 0 et 100 %, **prix minimum de vente** des produits (documents clients).
- Tant que les descriptions sont masquées, l'ajout de lignes et les boutons **Valider**, **Cloner** et **Supprimer**
  sont désactivés : on revient à l'affichage normal avant de finaliser le document.
- Les modifications respectent les **droits Dolibarr** de l'utilisateur et ne sont possibles que sur les documents
  **en brouillon**.
- Les **documents PDF ne sont pas modifiés** par le masquage des descriptions.
- **Aucune modification du Core** de Dolibarr.

### Un confort de lecture sur toutes les pages

Des options générales, valables dans tout Dolibarr :

- **barre des boutons d'action** toujours visible en bas de l'écran ;
- **onglets des fiches** toujours visibles en haut de l'écran ;
- **titres des colonnes** des lignes toujours visibles pendant le défilement ;
- dans les **listes**, titres des colonnes toujours visibles, la zone de recherche disparaissant avec le défilement.

### Paramétrable document par document

- Un onglet de réglages **Clients** et un onglet **Fournisseurs**, présentés en **tableau** : une ligne par option, une
  colonne par document, et une colonne **« Tous »** pour modifier une option sur tous les documents en un clic.
- Pour chaque document : activation du bouton, choix des champs modifiables, retour automatique à l'affichage normal
  après l'enregistrement.
- **Libellés** et **couleurs** des boutons personnalisables, avec icônes (œil barré, œil ouvert, disquette).

## Documents pris en charge

| Clients | Fournisseurs |
|---|---|
| Propositions commerciales | Demandes de prix |
| Commandes | Commandes |
| Expéditions | Réceptions |
| Factures | Factures |
| Modèles de factures | Modèles de factures |

## Points forts

- ✅ Liste des lignes compacte, document par document
- ✅ Saisie directe des quantités, prix, remises, TVA et libellés dans la liste
- ✅ Un seul clic pour enregistrer toutes les lignes, PDF régénéré
- ✅ Suppression de plusieurs lignes à la fois
- ✅ Enregistrement tout ou rien, prix minimum respecté
- ✅ Dix types de documents clients et fournisseurs
- ✅ Boutons, onglets et titres de colonnes toujours visibles
- ✅ Sans modification du Core

## Compatibilité

- Dolibarr **19.0 et supérieur** (testé sur Dolibarr 22.0)
- PHP **7.1 et supérieur** (testé en PHP 7.4)
- **Prérequis : framework NSINFO (module « NS INFO ») version 23.4.0 ou supérieure**, installé et activé
- Langues : français, anglais

## Mots-clés

saisie rapide, modification groupée, lignes, quantités, prix, remise, TVA, libellé, masquer les descriptions,
suppression de lignes, devis, proposition commerciale, commande, facture, fournisseur, demande de prix, NS INFO

---

# 🇬🇧 English version

## Module name

**NsDTools – Quick entry of your quote, order and invoice lines**

## Short description

Hide the descriptions of a document's lines to show a compact list, then edit quantities, prices, discounts, VAT or labels directly in that list and save everything with one click.
Delete several lines at once. For your customer and supplier documents.

## Long description

### Your long documents finally become readable

On a fifty-line quote, product descriptions fill the entire screen: finding a line, checking a quantity or correcting a price quickly becomes tedious. In Dolibarr, the display of descriptions is a global setting, valid for all documents.

**NsDTools** adds a **"Hide the descriptions of the lines"** button to the document page, for **this document only**: the list becomes compact, and the descriptions remain viewable in the product tooltip. A click on **"Normal display"** brings them back.

### Edit all lines at once

When descriptions are hidden on a draft document, the columns of your choice become **input fields directly in the list of lines**:

- line label;
- VAT rate;
- unit price excl. and incl. tax;
- quantity and unit;
- discount;
- purchase price (customer documents, with the Margins module).

A single **"Save the lines"** button (or the Enter key) saves all modified lines, recalculates the totals and regenerates the PDF. No need to open each line one after another.

### Delete several lines at once

A checkbox in front of each line, a "select all" checkbox and a trash icon: the checked lines are deleted after confirmation, then the document is recalculated.

### Safe and controlled

- Saves are **all or nothing**: if one value is invalid, no line is modified; the lines in error are indicated.
- Checks: numeric values, discount between 0 and 100%, products' **minimum selling price** (customer documents).
- While descriptions are hidden, adding lines and the **Validate**, **Clone** and **Delete** buttons are disabled: return to normal display before finalizing the document.
- Changes respect the user's **Dolibarr permissions** and are only possible on **draft** documents.
- **PDF documents are not modified** by hiding the descriptions.
- **No modification of the Dolibarr Core.**

### Reading comfort on every page

General options, valid throughout Dolibarr:

- **action buttons bar** always visible at the bottom of the screen;
- **tabs of the pages** always visible at the top of the screen;
- **column titles** of the lines always visible while scrolling;
- in **lists**, column titles always visible, the search area disappearing with scrolling.

### Configurable document by document

- A **Customers** settings tab and a **Suppliers** settings tab, shown as a **table**: one row per option, one column
  per document, and an **"All"** column to change an option on all the documents in one click.
- For each document: activation of the button, choice of editable fields, automatic return to normal display after saving.
- Button **labels** and **colors** can be customized, with icons (crossed-out eye, open eye, floppy disk).

## Supported documents

| Customers | Suppliers |
|---|---|
| Commercial proposals | Price requests |
| Orders | Orders |
| Shipments | Receptions |
| Invoices | Invoices |
| Invoice templates | Invoice templates |

## Highlights

- ✅ Compact list of lines, document by document
- ✅ Direct editing of quantities, prices, discounts, VAT and labels in the list
- ✅ One click to save all lines, PDF regenerated
- ✅ Deletion of several lines at once
- ✅ All-or-nothing saving, minimum price respected
- ✅ Ten customer and supplier document types
- ✅ Buttons, tabs and column titles always visible
- ✅ No modification of the Core

## Compatibility

- Dolibarr **19.0 and higher** (tested on Dolibarr 22.0)
- PHP **7.1 and higher** (tested on PHP 7.4)
- **Prerequisite: NSINFO framework (module "NS INFO") version 23.4.0 or higher**, installed and enabled
- Languages: French, English

## Keywords

quick entry, bulk editing, lines, quantities, prices, discount, VAT, label, hide descriptions,
line deletion, quote, commercial proposal, order, invoice, supplier, price request, NS INFO
