# Guide de la direction du centre / Mall management guide

Espace : **`/mall-management/`** (connexion avec votre compte personnel).
Area: **`/mall-management/`** (log in with your own account).

## Rôles / Roles

| Rôle | Peut |
|---|---|
| **Super administrateur du mall** | Tout, y compris les comptes de l'équipe, les rôles et les réglages techniques (e-mails de notification, GA4, Pixel, Search Console, consentement, modération des produits). |
| **Responsable du centre** (Mall Manager) | Boutiques, candidatures, comptes boutiques, demandes de modification, validation des promotions/événements/produits, mises en avant, demandes, newsletter, statistiques, journal d'activité, contenu du site. |
| **Responsable marketing** | Validation des promotions et événements, événements et promotions du mall, mises en avant, contenu du site, newsletter, statistiques. **Pas** de gestion des boutiques ni des utilisateurs. |
| **Propriétaire de boutique** | Son espace boutique uniquement (voir TENANT_GUIDE.md), y compris son équipe. |
| **Employé de boutique** | Comme le propriétaire, sans la gestion de l'équipe. |

Les administrateurs WordPress ont toutes les permissions du mall. Les menus
n'affichent que ce que votre rôle autorise, et chaque action est aussi vérifiée
par le serveur.

## Tableau de bord

Éléments en attente (candidatures, modifications de fiche, promotions et
événements à valider), demandes récentes et activité de la semaine.

## Candidatures (comptes boutiques)

Une demande publique (formulaire « Demandez votre accès » de `/tenant-portal/`)
ne crée **aucun compte** et ne publie rien.

- **Approuver** : choisissez la boutique existante correspondante (ou laissez
  créer une nouvelle fiche). Un compte *Propriétaire de boutique* est créé et
  reçoit par e-mail un lien pour choisir son mot de passe.
- **Refuser** : le motif est envoyé au demandeur.

Vérifiez l'identité du demandeur (appel au numéro connu de l'enseigne) avant
d'approuver.

## Boutiques

- Créer / modifier une fiche : nom FR/EN, catégorie, marques, coordonnées,
  horaires, services, moyens de paiement, logo, couverture.
- **Emplacement vérifié** : cochez uniquement après vérification sur place ;
  sinon le site indique « Demandez à l'accueil ».
- **Moyens de paiement vérifiés** : idem, sinon ils ne sont pas affichés.
- **Statut** : active, inactive (fiche masquée), suspendue (fiche masquée,
  comptes déconnectés et bloqués à la connexion). La **suppression** demande de taper `SUPPRIMER` et efface aussi les
  produits, promotions et événements de la boutique.
- **Boutiques à la une** : ordre d'affichage sur l'accueil et l'annuaire.
- **Comptes** : ajouter un utilisateur à une boutique (il reçoit un lien pour
  définir son mot de passe).

## Demandes de modification

Le changement de **nom** ou d'**emplacement** par une boutique n'est appliqué
qu'après votre accord. Comparez l'ancienne et la nouvelle valeur, puis
approuvez ou refusez avec un message.

## Promotions et événements

Les boutiques envoient leurs promotions et événements « pour validation ».

- **Approuver** : publiée immédiatement si la date de début est passée, sinon
  automatiquement à la date de début.
- **Demander des corrections** / **Refuser** : message obligatoire, envoyé à la
  boutique.
- **Mettre à la une**, **Archiver**.
- Créer des promotions/événements du mall (organisateur « STAR Mall »).

Vérifiez qu'une promotion ne contient pas de faux prix barré, de conditions
manquantes ou d'image dont la boutique n'a pas les droits.

**Expiration automatique** : à la date de fin, une promotion passe en
« expirée » et disparaît du site ; un événement passé passe dans « Passés ».
Les boutiques sont prévenues quelques jours avant (réglable).

## Produits

Selon le réglage *Les produits des boutiques doivent être validés*, les
produits sont publiés directement ou après validation. Vous pouvez masquer un
produit à tout moment.

## Mises en avant (placements)

Réservez un emplacement sur une période : accueil (mise en avant principale,
boutiques, offres, événements), en-tête d'une catégorie de l'annuaire, en-tête
de la page Offres. Les cases *sponsorisé* et *formule* servent à suivre des
accords commerciaux : **la plateforme ne facture rien**.

## Demandes des visiteurs

Les demandes adressées au mall (page Contact) et la vue d'ensemble des
demandes adressées aux boutiques. Statuts : nouvelle, en cours, traitée.

## Newsletter

Liste des abonnés avec date et texte du consentement, centres d'intérêt et
statut. **Exporter** (CSV, action enregistrée dans le journal). Chaque e-mail
envoyé doit contenir le lien de désinscription propre à l'abonné. L'envoi des
campagnes se fait dans votre outil d'e-mailing.

## Statistiques

Vues, clics WhatsApp, appels, clics site web, itinéraires, clics sur
promotions, demandes et candidatures, par jour et par boutique. Comptage
interne sans cookie.

## Utilisateurs (super administrateur)

Créer les comptes de l'équipe, changer un rôle, suspendre, envoyer un lien de
réinitialisation de mot de passe. Un utilisateur ne peut pas modifier son
propre rôle.

## Journal d'activité

Connexions, candidatures, approbations, modifications de fiches, publications,
suspensions, exports, accès refusés. Conservé 2 ans.

## Contenu et réglages

Coordonnées, horaires (affichés seulement une fois « confirmés »), accès et
stationnement, réseaux sociaux, galerie sociale (12 images max), textes et
image de l'accueil, sections visibles de l'accueil, mentions légales et
politique de confidentialité, et (super administrateur) e-mails de
notification, GA4, Meta Pixel, Search Console, bannière de consentement.

## Mode démonstration

Quand il est actif, un bandeau s'affiche sur tout le site, les exemples sont
préfixés **[DÉMO]** et le site n'est pas indexé. Il se désactive avec
`wp starmall demo clean --yes` (supprime aussi les comptes et contenus de démo).
