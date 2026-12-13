# Suivi d'avancement du binôme : niveau 2 

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (user git) | Predator225-tech |
| ETU 1 (numéro étudiant du membre 1) | ETU003994 |
| Membre 2 (user git) | HaryMiarina |
| ETU 2 (numéro étudiant du membre 2) |ETU004140  |
| Contexte choisi (gargote, papeterie, autre) | Taxi-brousse|
| Nom du projet | Taxi-Brousse |
| Adresse du dépôt Git | git@github.com:Predator225-tech/Taxi-Brousse.git |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 1 validé

- [x] Inscription, connexion et déconnexion fonctionnent (mot de passe haché)
- [x] Les rôles et la protection des routes fonctionnent
- [x] Les clients : liste, détail, création, modification et suppression avec confirmation
- [x] La base SQLite se recrée à partir de `schema.sql` et `seed.sql`
- [x] Le `README` permet de lancer le projet

**Points du niveau 1 encore fragiles à corriger avant de continuer :** …
faire l'icone cliquable pour l'affichage du mot de passe quand on remplit les formulaires de mot de passe existantes
la case a cocher se souvenir du mot de passe.
le mot de passe oublier.
visuelle de choix de place reelle comme dans un plan de voiture pour l interaction utilisateur
ajouter le droit de role de valider le creneau disponible  pour l administrateur et d'envoyer la remettre a disponible la voiture apres le voyage pour le gestionnaire.
dans le cote admin:
changer les roles des utilisateurs et assurer quel les logiques suivent la logique deja faite
afficher la categorie des utilisateurs dans le tableau utilisateur dans l onglet clients et  changer son par utilisateurs
---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Produits et catégories | Terminé | 11/12/2026 |
| 2 | Commandes et lignes de commande | Terminé | 13/12/2026 |
| 3 | Tri, recherche et filtres | Terminé | 13/12/2026 |
| 4 | Formulaires complets | Terminé | 13/12/2026 |
| 5 | Suppression logique et suppression définitive | Terminé | 13/12/2026 |
| 6 | Tableau de bord | Terminé | 13/12/2026 |
| 7 | Profil et paramètres | Terminé | 13/12/2026 |
| 8 | Navigation et retours à l'utilisateur | En cours | … |
| 9 | Design finalisé | En cours | … |
| 10 | Jalon final et démonstration | À faire | … |

---

## Étape 1 : Produits et catégories

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tables `Category` et `Product` ajoutées au schéma | [x] | 11/12/2026 | ETU003994 |
| Liste des produits avec leur catégorie | [x] | 11/12/2026 | ETU003994 |
| Détail d'un produit | [x] | 11/12/2026 | ETU003994 |
| Création et modification d'un produit (prix, stock, catégorie) | [x] | 11/12/2026 | ETU003994 |
| Droits : lecture pour l'utilisateur, écriture pour le gestionnaire | [x] | 11/12/2026 | Les deux |

**Choix de modélisation justifiés (clés étrangères, contraintes sur le prix et le stock) :**

Dans le contexte Taxi-Brousse, un `Product` correspond à un trajet programmé : départ, arrivée, date et heure. Le stock correspond aux places disponibles (`available_seats`) et la catégorie du trajet (`categories`) est distincte de la catégorie du véhicule (`status_voiture`). Le tarif réellement facturé dépend du trajet et de la catégorie du véhicule (`tarifs_trajet`); le prix et la catégorie choisis sont conservés dans la ligne de réservation. La consultation des trajets et de leur détail est publique, tandis que la création et la modification sont réservées au gestionnaire et à l'administrateur.

---

## Étape 2 : Commandes et lignes de commande

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tables `Order` et `OrderLine` ajoutées au schéma | [x] | 11/12/2026 | ETU003994 |
| Création d'une commande avec plusieurs lignes | [x] | 13/12/2026 | ETU004140 |
| Prix unitaire copié dans la ligne (`unit_price`) | [x] | 11/12/2026 | Les deux |
| Total de la commande recalculé à chaque modification des lignes | [x] | 13/12/2026 | ETU004140 |
| Statuts (draft, validated, delivered, cancelled) et changements de statut | [x] | 13/12/2026 | ETU004140 |
| Liste et détail d'une commande avec le client et les lignes | [x] | 13/12/2026 | ETU004140 |
| Un utilisateur ne modifie que ses propres commandes | [x] | 13/12/2026 | ETU004140 |
| Annulation d'une commande par le gestionnaire | [x] | 13/12/2026 | ETU004140 |

**Explication en 3 lignes : comment le total d'une commande est calculé et pourquoi le prix unitaire est copié :**

Le montant de chaque ligne (`line_total`) est calculé côté serveur en multipliant `unit_price` par `quantity`, puis le `total_amount` de la commande (`orders`) correspond à la somme de ses lignes (`order_lines`). Copier le prix unitaire (`unit_price`) au moment de la réservation permet de figer l'historique comptable : si le tarif du trajet ou de la catégorie de voiture change plus tard, les anciennes réservations gardent le prix réellement payé.

**Test réalisé pour vérifier la règle des droits (exemple : un utilisateur ouvre la commande d'un autre) et résultat :**

Connecté avec un compte `utilisateur` (`agent@demo.mg`), l'accès direct à `/reservations/3` (commande créée par le gestionnaire) est bloqué côté serveur par `canAccessOrder()` avec une réponse HTTP `403 Accès interdit : vous ne pouvez consulter que vos propres réservations.`. De même, `POST /reservations/3/status` est protégé par `ManagerMiddleware` et renvoie `403`.

---

## Étape 3 : Tri, recherche et filtres

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tri par colonne sur l'ensemble des données (côté serveur) | [x] | 13/12/2026 | ETU004140 |
| Recherche textuelle avec délai de déclenchement | [x] | 13/12/2026 | ETU004140 |
| Filtres (statut, date, catégorie) | [x] | 13/12/2026 | ETU004140 |
| Paramètres de tri, de recherche et de filtre conservés dans l'adresse | [x] | 13/12/2026 | Les deux |
| Message clair quand aucun résultat ne correspond | [x] | 13/12/2026 | Les deux |

**Explication en 3 lignes : chemin d'un filtre depuis la page jusqu'à la requête SQL :**

Le formulaire `GET` (ou un lien de tri `<th>` généré par `http_build_query`) place les paramètres (`q`, `category_id`, `status`, `date`, `sort`, `dir`) dans l'URL de `/trajets`. `TrajetsController::index()` lit et nettoie ces paramètres depuis `$this->app->request()->query`, puis les transmet à `Trajets::paginate()`. Le modèle valide la colonne de tri sur une liste blanche (`$allowedSortColumns`), construit dynamiquement la clause `WHERE` et exécute une requête préparée PDO (`bindValue`) avec `ORDER BY` et `LIMIT / OFFSET` sur SQLite.

**Test avec un grand nombre de lignes (nombre utilisé, temps constaté) :** …

---

## Étape 4 : Formulaires complets

- [x] Message d'erreur affiché près du champ concerné (les erreurs générales de traitement restent affichées en haut du formulaire)
- [x] Saisie conservée après une erreur; les mots de passe ne sont jamais réaffichés
- [x] Protection contre le double envoi : les boutons des formulaires POST sont désactivés à la première soumission
- [x] Validation côté serveur au moins aussi stricte que côté client
- [x] Règles de validation des formulaires listées dans le tableau ci-dessous

---

### Sécurité et erreurs système

Les formulaires d'authentification et de réservation sont également protégés par un jeton CSRF. Lorsqu'une erreur provient de la base de données ou du traitement serveur sans être liée à un champ précis, elle est affichée comme un message général.---

## Étape 5 : Suppression logique et suppression définitive

- [x] Champ `deleted_at` présent sur les entités concernées
- [x] La suppression normale remplit `deleted_at` au lieu d'effacer la ligne
- [x] Les listes et les recherches ignorent les lignes supprimées
- [x] Suppression définitive réservée à l'administrateur
- [x] Règle appliquée aux données liées (blocage, cascade ou autre) documentée

**Règle choisie pour les données liées et justification :**

- **Clients (`customers`) et Trajets (`products`) → blocage (`ON DELETE RESTRICT`) + suppression logique (`is_deleted` / `is_active`) :** on ne supprime jamais physiquement un client ou un trajet lié à une réservation afin de préserver l'historique comptable des commandes.
- **Réservations (`orders`) → suppression logique (`deleted_at`) pour le gestionnaire et cascade (`ON DELETE CASCADE`) sur `order_lines` lors d'une suppression définitive réservée à l'administrateur (`POST /admin/reservations/@id/force-delete`) :** une ligne de réservation n'a pas de sens sans sa commande parente, et les places (`available_seats`) sont automatiquement restituées dans la transaction.

---

## Étape 6 : Tableau de bord

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Commandes du jour | [x] | 13/12/2026 | ETU004140 |
| Chiffre d'affaires | [x] | 13/12/2026 | ETU004140 |
| Commandes en attente | [x] | 13/12/2026 | ETU004140 |
| Choix de la période | [x] | 13/12/2026 | ETU004140 |
| Graphique d'évolution adapté à la donnée | [x] | 13/12/2026 | ETU004140 |
| Totaux identiques à ceux des listes | [x] | 13/12/2026 | ETU004140 |

**Type de graphique choisi et justification :** Diagramme en barres (bar chart) généré en SVG natif côté serveur. Il permet de comparer directement le chiffre d'affaires journalier sur la période choisie (7 jours, 30 jours ou tout l'historique), fonctionne hors ligne sans librairie externe et respecte strictement la politique CSP (`default-src 'self'`).

**Requête SQL principale du tableau de bord (à coller) :**

```sql
SELECT
    date(order_date) AS day,
    COUNT(*) AS nb_orders,
    COALESCE(SUM(CASE WHEN status != 'annulee' THEN total_amount ELSE 0 END), 0) AS daily_revenue
FROM orders
WHERE deleted_at IS NULL
  AND date(order_date) >= date('now', '-29 days')
GROUP BY date(order_date)
ORDER BY day ASC;
```

---

## Étape 7 : Profil et paramètres

- [x] Modification du nom et de l'e-mail
- [x] Changement de mot de passe avec saisie de l'ancien
- [x] Aucun champ « rôle » accepté dans une requête de profil
- [x] Test réalisé pour vérifier que le rôle ne peut pas être modifié depuis le profil

**Résultat du test :** En injectant un champ caché `role=administrateur` dans le formulaire `POST /profile` via l'inspecteur du navigateur, `ProfileController::updateInfo()` rejette immédiatement la requête avec une réponse HTTP `403 Action interdite : le rôle ne peut pas être modifié depuis le profil.` et la colonne `role` n'est jamais présente dans la requête SQL `UPDATE`.

---

## Étape 8 : Navigation et retours à l'utilisateur

- [ ] Fil d'Ariane sur les écrans de détail et de formulaire
- [ ] Retour arrière et rafraîchissement sans perte de contexte
- [x] Message de succès et d'erreur après chaque action
- [ ] Indicateur de chargement ou retour visuel après une action
- [x] État « liste vide » avec consigne
- [ ] Aucune trace technique affichée à l'utilisateur
- [ ] Messages accompagnés d'un texte ou d'une icône, pas seulement de la couleur

**Écrans testés avec le bouton « retour » du navigateur et le rafraîchissement :** …

---

## Étape 9 : Design finalisé

- [ ] Charte d'une page (logo, couleur principale, couleur d'accent, ton des messages)
- [x] Composants cohérents (trois niveaux de boutons au maximum, champs et tableaux homogènes)
- [ ] Contraste du texte vérifié avec un outil (valeur mesurée : …)
- [x] Affichage correct sur téléphone
- [ ] Parcours « prendre une commande » testé auprès d'au moins une personne extérieure au binôme

**Remarques de la personne qui a testé et corrections apportées :**

…

---

## Étape 10 : Jalon final et démonstration

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [ ] `README` à jour (installation, lancement, comptes de démonstration)
- [ ] `schema.sql` et `seed.sql` à jour
- [ ] Maquettes et charte ajoutées au dépôt
- [ ] Note de recherche complète, sources incluses

**Scénario de démonstration réalisé sans erreur :**

- [ ] S'inscrire, puis se connecter
- [ ] Créer un client avec une erreur volontaire dans le formulaire, puis la corriger
- [ ] Créer une commande de deux lignes pour ce client
- [ ] Filtrer et trier la liste des commandes, puis ouvrir le détail de l'une d'elles
- [ ] Tenter une action interdite avec un compte utilisateur et obtenir un refus clair
- [ ] Supprimer un élément avec confirmation et vérifier le comportement des données liées
- [ ] Consulter le tableau de bord et vérifier la cohérence des totaux avec les listes
- [ ] Changer son mot de passe en saisissant l'ancien

**Adresse du dernier commit : …**

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| … | … | … | … | … |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

…

**Une notion comprise grâce à l'IA et expliquée ici avec les mots du binôme :**

…

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| … | … | … | … | … |

---

## Répartition globale du travail

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) | … |
| Membre 2 (ETU 2) | … |

---

## Bilan du binôme

**Points réussis :** …

**Difficultés principales du projet :** …

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** …

**Points à reprendre avec l'enseignant :** …
