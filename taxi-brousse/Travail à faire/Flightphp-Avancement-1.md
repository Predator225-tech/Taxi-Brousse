# Suivi d'avancement du binôme

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (usergit) | Predator225-tech |
| ETU 1 (numéro étudiant du membre 1) | 3994 |
| Membre 2 (usergit) | HaryMiarina |
| ETU 2 (numéro étudiant du membre 2) | 4140 |
| Contexte choisi (gargote, papeterie, autre) | Taxi-Brousse |
| Nom du projet | Taxi-Brousse |
| Adresse du dépôt Git | git@github.com:Predator225-tech/Taxi-Brousse.git |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Organisation du binôme | Terminé | 07/12/2026 |
| 2 | Environnement installé | Terminé | 07/12/2026 |
| 3 | Premier « Hello » avec Flight | Terminé | 07/12/2026 |
| 4 | Cahier des charges lu et note de recherche commencée | Terminé | 07/12/2026 |
| 5 | Modèle de données et base SQLite | Terminé | 07/12/2026 |
| 6 | Première entité de bout en bout (clients) | Terminé  | 07/12/2026 |
| 7 | Authentification et rôles | Terminé  | 07/12/2026 |
| 8 | Maquettes et retours visuels | Terminé  | 10/12/2026 |
| 9 | Jalon de fin de séance | Terminé  | 10/12/2026 |

---

## Étape 1 : Organisation du binôme

- [x] Contexte et nom du projet choisis
- [x] Dépôt Git partagé créé, les deux membres y ont accès
- [x] `.gitignore` en place (au minimum `vendor/`)
- [x] Règles de travail écrites (branches, messages de commit)

**Répartition du travail pour cette étape :** …

**Difficultés rencontrées :** …

---

## Étape 2 : Environnement

- [x] PHP installé (version : …)
- [x] Composer installé (version : …)
- [x] Extension `pdo_sqlite` présente (vérifiée avec `php -m`)
- [x] Environnement identique ou comparable chez les deux membres

**Difficultés rencontrées et solutions trouvées :** …

---

## Étape 3 : Premier « Hello » avec Flight

- [x] FlightPHP installé
- [x] Une première route répond dans le navigateur
- [x] Choix de départ : minimal / squelette (barrer la mention inutile)
- [x] Le rôle de chaque dossier ou fichier principal est compris

**Explication, en 3 lignes, du chemin parcouru par une requête (navigateur, route, réponse) :**

… Interaction sur l'affichage du navigateur qui appel par defaut le root'/''. la requete va dans le route qui appel le controller et utilise le model. Le modele cree la vue selon les donnees qu'il a.

---

## Étape 4 : Cahier des charges et note de recherche

- [x] Cahier des charges lu par les deux membres
- [x] Rôles et droits de chaque rôle définis (tableau ci-dessous)
- [x] Réponses aux pistes de recherche commencées

**Droits par rôle :**

| Action | Visiteur | Utilisateur | Gestionnaire | Administrateur |
|---|---|---|---|---|
| Inscription, connexion, déconnexion | Oui | Oui | Oui | Oui |
| Consulter la page d'accueil et les tarifs publics | Oui | Oui | Oui | Oui |
| Modifier son propre profil et mot de passe | Non | Oui | Oui | Oui |
| Lister, consulter et créer un voyageur (client) | Non | Oui | Oui | Oui |
| Modifier ou supprimer un voyageur (client) | Non | Non | Oui | Oui |
| Saisir et consulter une réservation | Non | Oui | Oui | Oui |
| Annuler ou supprimer une réservation | Non | Non | Oui | Oui |
| Gérer les lignes, trajets et tarifs | Non | Non | Oui | Oui |
| Consulter le tableau de bord (indicateurs clés) | Non | Non | Oui | Oui |
| Gérer les comptes utilisateurs et attribuer les rôles | Non | Non | Non | Oui |

**Pistes de recherche traitées :**

| Piste | Réponse en 3 à 5 lignes | Source consultée |
|---|---|---|
| Comment stocker un mot de passe en sécurité ? Session ou jeton : quelle différence ? | Un mot de passe ne doit jamais être stocké en clair : on utilise `password_hash()` (bcrypt ou Argon2id) à l'inscription et `password_verify()` à la connexion. Une session conserve l'identité côté serveur avec un cookie `HttpOnly`, tandis qu'un jeton (ex. JWT) est stocké côté client, surtout utile pour des API sans état. | PHP Manual (`password_hash`) & OWASP Password Storage Cheat Sheet |
| Authentification et autorisation : quelle différence ? Où vérifier les droits ? | L'authentification vérifie l'identité de l'utilisateur (« qui est-il ? »), alors que l'autorisation vérifie ses permissions (« que peut-il faire ? » selon son rôle). Les droits doivent toujours être vérifiés côté serveur (dans un middleware ou un contrôleur), car les masquages côté client (HTML/JS) sont faciles à contourner. | OWASP Authorization Cheat Sheet |
| Que désigne une route ? Comment traiter une adresse inexistante ? | Une route associe une méthode HTTP (`GET`, `POST`) et un chemin URL (ex. `/reservations`) à un contrôleur. Lorsqu'aucune route ne correspond à l'URL demandée, l'application doit retourner un statut HTTP `404 Not Found` avec une page claire proposant de revenir à l'accueil. | Documentation officielle Flight PHP (Routing) & MDN HTTP 404 |
| Pagination côté client ou côté serveur ? Comment trier et filtrer sans tout charger ? | La pagination côté serveur est préférable dès que le volume de données augmente, car elle évite de charger toute la base en mémoire. On combine les clauses SQL `WHERE` (recherche/filtres), `ORDER BY` (tri) et `LIMIT / OFFSET` (pagination) via des requêtes préparées PDO pour ne récupérer que les lignes utiles. | Documentation SQLite (`SELECT`) & PHP PDO |
| Contraste minimal et taille de zone tactile (accessibilité) | Pour garantir la lisibilité du texte normal, le ratio de contraste minimal recommandé est de `4.5:1` (`3:1` pour les grands textes). Pour les boutons et liens sur écran tactile, une taille minimale de `44×44 px` (WCAG) à `48×48 dp` (Material Design) réduit les erreurs de saisie. | W3C WCAG 2.1 (1.4.3 Contrast & 2.5.5 Target Size) |

---

## Étape 5 : Modèle de données et base SQLite

- [x] Attributs, types, clés et contraintes définis pour chaque entité
- [x] Schéma du modèle dessiné (image ou fichier ajouté au dépôt)
- [x] Fichier `schema.sql` écrit
- [x] Fichier `seed.sql` avec des données de démonstration
- [x] Base SQLite créée à partir des scripts
- [x] Connexion PDO fonctionnelle

**Entités retenues et choix importants (clés, contraintes, suppression logique ou non) :**

- `users` : comptes et rôles (`utilisateur`, `gestionnaire`, `administrateur`), avec email unique et désactivation via `is_active`.
- `customers` : clients, avec suppression logique via `is_deleted`.
- `categories` et `products` : catégories et trajets. Les catégories et codes de trajet sont uniques; les prix et places disponibles sont contrôlés par des contraintes `CHECK`. Un trajet peut être désactivé avec `is_active`.
- `orders` et `order_lines` : commandes et lignes de réservation. Les statuts, quantités et montants sont contraints; une commande peut être marquée supprimée via `deleted_at`.
- `audit_logs` : journal des actions, lié à un utilisateur lorsque celui-ci existe.
- Chaque entité possède une clé primaire entière auto-incrémentée. Les clés étrangères protègent les relations : suppression restreinte pour les clients, utilisateurs, catégories et trajets liés; suppression en cascade des lignes d’une commande; utilisateur du journal mis à `NULL` s’il est supprimé.

**Difficultés rencontrées :** Au premier lancement, l’absence de `vendor/autoload.php` empêchait l’application d’atteindre la connexion à la base. Après installation des dépendances, la connexion PDO SQLite au fichier configuré a été vérifiée avec une requête `SELECT 1`.

---

## Étape 6 : Première entité de bout en bout (clients)

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Liste | [x] | 08/12/2026 | … |
| Pagination | [x] | 08/12/2026 | … |
| Détail | [x] | 08/12/2026 | … |
| Page 404 pour un identifiant inexistant | [x] | 08/12/2026 | … |
| Formulaire de création avec validation côté serveur | [x] | 08/12/2026 | … |
| Modification | [x] | 08/12/2026 | … |
| Suppression avec confirmation | [x] | 08/12/2026 | … |

**Choix techniques justifiés (organisation du code, gestion des erreurs, validation) :**

Les routes `/clients` délèguent les actions à `ClientsController`, tandis que les requêtes SQL préparées sont regroupées dans le modèle `Customers`. La liste permet la recherche et la pagination; la validation côté serveur impose un nom complet non vide et renvoie le formulaire avec un statut 422 en cas d’erreur. La suppression est logique (`is_deleted`) pour conserver les réservations liées. Les vues PHP échappent chaque valeur dynamique avec `htmlspecialchars`, et les formulaires de création, modification et suppression vérifient un jeton CSRF; la suppression passe par une page de confirmation dédiée.

---

## Étape 7 : Authentification et rôles

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Inscription | [x] | 08/12/2026 | ETU 4140 |
| Connexion avec mot de passe haché | [x] | 08/12/2026 | ETU 4140 |
| Déconnexion | [x] | 08/12/2026 | ETU 2 |
| Protection des pages selon le rôle | [x] | 08/12/2026 | ETU 4140 |
| Contrôle des droits sur chaque route | [x] | 08/12/2026 | ETU 4140 |

**Test de sécurité réalisé (exemple : changer l'identifiant dans l'adresse) et résultat :**

1. **Visiteur vers une route protégée (`/posts` ou `/clients`) :** sans session active, `AuthMiddleware` bloque l'accès et redirige automatiquement vers `/login`.
2. **Utilisateur standard (`utilisateur`) vers une route administrateur (`/admin`) :** en tapant directement `/admin` dans la barre d'adresse, `AdminMiddleware` bloque la requête et renvoie une erreur HTTP `403 Accès interdit : rôle administrateur requis.`.

---

## Étape 8 : Maquettes et retours visuels

- [x] Messages de succès et d'erreur présents
- [x] État « liste vide » présent
- [x] Indicateur de chargement ou retour après une action (retour visuel après action via message flash)

**Décisions de design prises (couleurs, polices, composants) :** Palette bleu nuit (`#10233f`) et bleu accent (`#1457c5`), fond gris clair (`#f3f6fa`), panneaux blancs, typographie système sans-serif, cartes et boutons réutilisables avec une mise en page responsive. Les retours de succès et d'erreur utilisent des messages flash; aucun indicateur de chargement dédié n'est implémenté. Aucun croquis ou maquette des écrans n'a encore été ajouté au dépôt.
Les espacements suivront les 8 points grids, les composants seront bien centrer verticalement et horonzitalement. L aspect en generale suivra le style moderne et interactif pour suivre l'ambiance Taxi-brousse durant l utilisation. L'aspect responsive pour mobile et ordinateur seront prises en comptes

---

## Étape 9 : Jalon de fin de séance

- [x] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` expliquant comment installer et lancer le projet
- [x] Base SQLite créée par script
- [x] Liste des clients affichée depuis la base

**Adresse du dernier commit : …**
0900b1b5f3b639038732dd7c171c6b55b4c32cc2
---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 08/12/2026 | ≈ 3 h 34 (08:53–12:27) | Initialisation de Taxi-Brousse, configuration PHP/Flight et SQLite, définition du schéma et des données de démonstration; début du suivi du projet. | Terminer les fonctionnalités métier et l'interface. | Dépendances PHP manquantes au premier lancement; corrigées après installation. |
| 08/12/2026 | ≈ 2 h 58 (14:21–17:19) | CRUD clients et trajets, vues PHP natives, améliorations UI/UX, authentification et rôles, puis premières fonctionnalités de réservation. | Ajouter les maquettes/croquis et poursuivre les fonctionnalités non encore couvertes, notamment le tableau de bord et la gestion des comptes. | Adaptation de Twig vers PHP native et corrections d'erreurs; ajustements effectués. |
| 10/12/2026 | Durée indéterminée (fusion enregistrée à 08:50) | Fusion des branches `main`; mise à jour du journal et du jalon de fin de séance. | Vérifier le projet après fusion et compléter les éléments de suivi restants. | Conflit de fusion Git signalé; fusion enregistrée. |

---

## Répartition globale du travail

| Membre | Principales contributions |
|---|---|
| ETU003994 | Etape 1 , Etape 2 , Etape 5, Etape 6 |
| ETU004140 | Etape 3 , Etape 4 , Etape 7 , Etape 8 , Etape 9 |

---

## Bilan du binôme
**Entités retenues et choix importants (clés, contraintes, suppression logique ou non) :**

…

**Difficultés rencontrées :** …
- Conflit merge github 
- Transformation de l environnement flight twig en php native


**Points réussis :** Une application FlightPHP reliée à SQLite a été mise en place avec des vues PHP natives. Le projet comprend la gestion des clients et des trajets, l'inscription et la connexion, la protection des routes par rôle ainsi que les premières fonctionnalités de réservation.

**Difficultés principales du projet :** L'adaptation de l'environnement initial Twig vers des vues PHP natives, la configuration des dépendances et de SQLite, ainsi que la résolution d'un conflit de fusion Git. Ces difficultés ont nécessité des ajustements de configuration, des corrections de la base et la fusion des branches.

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** Une route associe une URL et une méthode HTTP (`GET` ou `POST`) à une action de contrôleur. Les formulaires transmettent des données qui doivent être validées côté serveur; les contrôleurs s'appuient sur les modèles et PDO pour accéder à SQLite. Le projet met aussi en pratique les sessions, les mots de passe hachés, les middlewares de rôles, l'échappement des valeurs affichées et les jetons CSRF.

**Points à reprendre avec l'enseignant :**
- Apprendre à prévenir et résoudre les conflits Git (branches, fusion et résolution des fichiers concernés).
- Revoir les tests d'accès selon les rôles et les fonctionnalités restant à préciser ou compléter, notamment les maquettes, le tableau de bord et la gestion des comptes.