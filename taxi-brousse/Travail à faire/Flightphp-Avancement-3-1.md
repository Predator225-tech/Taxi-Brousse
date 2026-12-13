# Suivi d'avancement du binôme : niveau 3, partie 1 (sécurité du compte et traçabilité)

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (user git) | Predator225-tech |
| ETU 1 (numéro étudiant du membre 1) | ETU003994 |
| Membre 2 (user git) | HaryMiarina |
| ETU 2 (numéro étudiant du membre 2) | ETU004140 |
| Contexte choisi (gargote, papeterie, autre) | Taxi-brousse |
| Nom du projet | Taxi-Brousse |
| Adresse du dépôt Git | git@github.com:Predator225-tech/Taxi-Brousse.git |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 2 validé

- [x] Produits, commandes et lignes de commande fonctionnent, avec le total recalculé
- [x] Tri, recherche et filtres fonctionnent côté serveur
- [x] La suppression logique (`deleted_at`) fonctionne
- [x] Le tableau de bord, le profil et les retours à l'utilisateur sont en place
- [x] Le `README` et les scripts `schema.sql` et `seed.sql` sont à jour

**Points du niveau 2 encore fragiles à corriger avant de continuer :** Les points fragiles identifiés (affichage des mots de passe, case « Se souvenir de moi », mot de passe oublié, plan interactif avec couloir central, gestion des créneaux par rôle, ajout de gestionnaire par l'administrateur et affichage du rôle dans l'onglet Utilisateurs) ont tous été corrigés.

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Mot de passe oublié | Terminé | 13/12/2026 |
| 2 | Vérification de l'adresse e-mail | Terminé | 13/12/2026 |
| 3 | Journal des actions sensibles | Terminé | 13/12/2026 |
| 4 | Historique des changements de statut des commandes | Terminé | 13/12/2026 |
| 5 | Tests de sécurité de la partie 1 | Terminé | 13/12/2026 |
| 6 | Jalon de la partie 1 | Terminé | 13/12/2026 |

---

## Étape 1 : Mot de passe oublié

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Page de demande de réinitialisation | [x] | 13/12/2026 | ETU004140 |
| Jeton aléatoire stocké avec une date d'expiration | [x] | 13/12/2026 | ETU004140 |
| Lien de réinitialisation envoyé (envoi réel ou simulé) | [x] | 13/12/2026 | ETU004140 |
| Page de saisie du nouveau mot de passe | [x] | 13/12/2026 | ETU004140 |
| Jeton à usage unique, invalidé après emploi | [x] | 13/12/2026 | ETU004140 |
| Message identique que le compte existe ou non | [x] | 13/12/2026 | ETU004140 |
| Limite du nombre de demandes par adresse ou par période | [x] | 13/12/2026 | ETU004140 |

**Choix à justifier :**

- Durée de validité du jeton et raison de ce choix : **15 minutes** (`expires_at = +900 s`), suffisamment long pour ouvrir le lien et choisir un nouveau mot de passe, tout en limitant fortement la fenêtre d'exposition si le lien est intercepté.
- Jeton stocké en clair ou haché, avec la raison : **haché en SHA-256** (`hash('sha256', $rawToken)`) dans `password_resets.token_hash`, afin qu'une fuite en lecture de la base SQLite ne permette pas de réutiliser les jetons en cours.
- Envoi réel d'e-mail ou envoi simulé (fichier de log, outil de test) : **envoi simulé** via `App\Utils\MailSimulator` qui écrit chaque message (destinataire, objet, lien) dans `app/log/mail.log`, plus un lien affiché en mode démonstration.

**Explication en 3 lignes : pourquoi le jeton doit expirer et ne servir qu'une fois :**

Un jeton de réinitialisation agit comme un mot de passe temporaire : s'il n'expire jamais, un ancien lien oublié dans une boîte e-mail ou un historique de navigateur permettrait de prendre le contrôle du compte des mois plus tard. L'invalider immédiatement après usage (`used_at`) empêche toute réutilisation (attaque par rejeu) après que l'utilisateur a changé son mot de passe. Combiné au stockage haché et à une limite de 3 demandes par 15 minutes, cela réduit fortement les risques d'abus.

---

## Étape 2 : Vérification de l'adresse e-mail

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Champ de suivi de la vérification (par exemple `email_verified_at`) | [x] | 13/12/2026 | ETU004140 |
| Lien de vérification envoyé à l'inscription | [x] | 13/12/2026 | ETU004140 |
| Renvoi possible du lien | [x] | 13/12/2026 | ETU004140 |
| Accès limité tant que l'adresse n'est pas vérifiée | [x] | 13/12/2026 | ETU004140 |
| Changement d'adresse : nouvelle adresse vérifiée avant remplacement | [x] | 13/12/2026 | ETU004140 |
| Ancienne adresse conservée jusqu'à la confirmation | [x] | 13/12/2026 | ETU004140 |

**Règle retenue pour l'accès avant vérification (fonctions bloquées ou non) et justification :**

Un utilisateur fraîchement inscrit peut se connecter, consulter les trajets publics (`/trajets`) et accéder à son profil (`/profile`) pour renvoyer ou confirmer son lien de vérification, mais **la création de réservations (`/reservations/create`, `/reservations/select-seats`, `POST /reservations`) est bloquée** par `ReservationsController::requireVerifiedEmail()` tant que `email_verified_at` est vide. Cela évite les réservations fictives par des comptes non vérifiés tout en laissant l'utilisateur autonome pour confirmer son adresse.

---

## Étape 3 : Journal des actions sensibles

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table `AuditLog` ajoutée au schéma | [x] | 13/12/2026 | Les deux |
| Connexions échouées enregistrées | [x] | 13/12/2026 | ETU004140 |
| Suppressions (logiques et définitives) enregistrées | [x] | 13/12/2026 | ETU004140 |
| Changements de rôle enregistrés | [x] | 13/12/2026 | ETU004140 |
| Écran `/admin/journal` réservé à l'administrateur | [x] | 13/12/2026 | ETU004140 |
| Liste paginée avec filtre par action, utilisateur et date | [x] | 13/12/2026 | ETU004140 |
| Aucune donnée sensible écrite dans le journal (mots de passe, jetons) | [x] | 13/12/2026 | ETU004140 |

**Liste des actions journalisées et justification de chacune :**

| Action | Raison de la journaliser |
|---|---|
| `login_failed` | Détecter les tentatives répétées d'intrusion ou de force brute sur un compte (sans jamais enregistrer le mot de passe saisi). |
| `password_reset` | Tracer toute réinitialisation de mot de passe afin de repérer une prise de contrôle non autorisée. |
| `user_create` | Garder la trace des comptes gestionnaires/administrateurs créés depuis l'espace d'administration. |
| `role_change` | Auditer toute élévation ou réduction de privilèges (`utilisateur` ↔ `gestionnaire` ↔ `administrateur`). |
| `order_status_change` | Assurer la traçabilité commerciale des validations, embarquements et annulations de réservations. |
| `order_soft_delete` / `order_force_delete` | Savoir qui a supprimé logiquement ou définitivement une réservation (impact direct sur le chiffre d'affaires et les places). |

---

## Étape 4 : Historique des changements de statut des commandes

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table d'historique (commande, ancien statut, nouveau statut, utilisateur, date) | [x] | 13/12/2026 | ETU004140 |
| Enregistrement automatique à chaque changement de statut | [x] | 13/12/2026 | ETU004140 |
| Affichage chronologique dans le détail d'une commande | [x] | 13/12/2026 | ETU004140 |
| Transitions de statut autorisées définies et contrôlées côté serveur | [x] | 13/12/2026 | ETU004140 |

**Transitions autorisées (à compléter) :**

| Statut de départ | Statuts possibles ensuite | Rôle autorisé |
|---|---|---|
| `en_attente` | `confirmee`, `annulee` | Gestionnaire, Administrateur |
| `confirmee` | `embarquee`, `annulee` | Gestionnaire, Administrateur |
| `embarquee` | *(aucun — statut final)* | — |
| `annulee` | *(aucun — statut final)* | — |

---

## Étape 5 : Tests de sécurité de la partie 1

| Test | Résultat attendu | Résultat constaté |
|---|---|---|
| Jeton de réinitialisation expiré | Refusé avec un message clair | Refusé (`expired_valid=0`) avec message « Ce lien de réinitialisation est invalide, déjà utilisé ou a expiré. » |
| Jeton de réinitialisation déjà utilisé | Refusé | Refusé (`used_valid=0`), car `used_at` est renseigné dès le premier emploi |
| Demande de réinitialisation pour une adresse inconnue | Même message que pour une adresse connue | Message strictement identique affiché dans `AuthController::forgotPassword()` |
| Plusieurs demandes rapprochées | Limite appliquée | Bloqué à la 4ᵉ demande sur 15 minutes (`recent_requests=3`, statut HTTP `429`) |
| Accès au journal avec un compte non administrateur | Refus (403) | Bloqué par `AdminMiddleware` sur `/admin/journal` avec réponse HTTP `403` |
| Changement de statut non autorisé par un utilisateur | Refus | Bloqué par `ManagerMiddleware` (`403`), et transition invalide (ex. `annulee` → `confirmee`) refusée avec HTTP `400` |

**Autres tests réalisés :** Exécution complète de `schéma.sql` sur une base SQLite vierge en mémoire (`0` erreur), `php -l` sur les 12 fichiers créés/modifiés (`0` erreur de syntaxe), et exécution de `vendor/bin/phpunit tests/Unit/AuthControllerTest.php` (`OK, 1 test, 2 assertions`).

---

## Étape 6 : Jalon de la partie 1

- [x] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` à jour (installation, lancement, comptes de démonstration, méthode d'envoi des e-mails)
- [x] `schema.sql` et `seed.sql` à jour
- [x] Les trois fonctions (mot de passe oublié, vérification de l'e-mail, journal) présentables en démonstration

**Adresse du dernier commit :** `e5ffd33bbc70157a8ad775bc16a5a539c4d9c724`

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| Étapes 1–2 | Assistant IA (Antigravity) | Implémentation de `password_resets` (SHA-256, expiration, limite 3/15 min), `email_verifications`, `pending_email` et `MailSimulator` | `php -l`, tests unitaires `AuthControllerTest` et script de vérification des jetons expirés/utilisés | Conservation de la compatibilité avec `AuthControllerTest` et les comptes démo pré-vérifiés |
| Étape 3 | Assistant IA (Antigravity) | Création de `AuditLogger`, `AuditController` (`/admin/journal`) et intégration sur `login_failed`, `role_change`, `softDelete` et `forceDelete` | `php -l`, test d'insertion `AuditLogger` et contrôle `AdminMiddleware` (`403`) | Filtrage combiné par action, utilisateur et date avec pagination |
| Étape 4 | Assistant IA (Antigravity) | Ajout de `order_status_history`, matrice de transitions autorisées côté serveur et affichage chronologique sur `reservations/show.php` | `php -l`, exécution de `schéma.sql` sur base vierge | Limitation du `<select>` aux seules transitions valides |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

Lors de la première version de « Mot de passe oublié », le jeton temporaire avait été stocké uniquement dans la session PHP, ce qui ne permettait ni de compter les demandes par adresse e-mail entre plusieurs sessions (limite de demandes), ni de persister l'invalidation en base. En relisant les critères de l'Étape 1 de `Flightphp-Avancement-3-1.md`, nous avons remplacé ce stockage par la table SQLite `password_resets` avec hachage SHA-256, `expires_at` et `used_at`.

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 13/12/2026 | ≈ 2 h | Mise à jour du schéma (`password_resets`, `email_verifications`, `order_status_history`), `MailSimulator`, `AuditLogger`, vérification d'e-mail avec blocage de réservation, `/admin/journal` paginé/filtrable, historique et contrôle des transitions de statut, tests de sécurité. | Démonstration finale de la partie 1 du niveau 3. | Compatibilité entre `users` existants et nouvelle colonne `email_verified_at` (résolu en marquant les comptes démo vérifiés). |

---

## Répartition du travail pour la partie 1

| Membre | Principales contributions |
|---|---|
| Membre 1 (`ETU003994`) | Base SQLite initiale (`audit_logs`, `orders`, `users`), validation et tests unitaires d'authentification. |
| Membre 2 (`ETU004140`) | `password_resets` (jetons hachés + limite de demandes), vérification d'e-mail (`email_verifications`, `pending_email`, `MailSimulator`), `AuditLogger`, écran `/admin/journal`, `order_status_history` et contrôle des transitions de statut. |

---

## Bilan de la partie 1

**Points réussis :** Sécurisation complète du cycle de vie des comptes (réinitialisation de mot de passe par jeton haché à usage unique avec limite de demandes, vérification d'e-mail obligatoire avant réservation et conservation de l'ancienne adresse lors d'un changement), traçabilité centralisée dans `/admin/journal` et historique strict des statuts de commande.

**Difficultés principales :** Garantir qu'aucune donnée sensible (mot de passe ou jeton en clair) ne soit jamais écrite dans `audit_logs`, et conserver la rétrocompatibilité avec les comptes de démonstration et les tests unitaires existants.

**Notion de sécurité mieux comprise après cette partie, expliquée avec les mots du binôme :** Le principe de défense en profondeur sur les jetons et la traçabilité : hacher les jetons en base (comme les mots de passe), leur imposer une durée de vie courte et un usage unique, limiter le nombre de demandes et afficher le même message pour une adresse inconnue empêche à la fois l'énumération des comptes et la réutilisation d'anciens liens. Le journal d'audit permet ensuite de détecter et prouver toute action sensible.

**Points à reprendre avec l'enseignant :** Passage éventuel du simulateur d'e-mail (`app/log/mail.log`) vers un serveur d'envoi réel en production, et retours sur la granularité des actions journalisées.
