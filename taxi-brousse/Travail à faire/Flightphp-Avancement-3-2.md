# Suivi d'avancement du binôme : niveau 3, partie 2 (confort et robustesse)

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (nom, prénom) | HERIMAMY Fitia Mandresy |
| ETU 1 (numéro étudiant du membre 1) | 3994 |
| Membre 2 (nom, prénom) | RATSIHOARANA Voahary Miarina |
| ETU 2 (numéro étudiant du membre 2) | 4140 |
| Contexte choisi (gargote, papeterie, autre) | Taxi-Brousse |
| Nom du projet | Taxi-Brousse |
| Adresse du dépôt Git | git@github.com:Predator225-tech/Taxi-Brousse.git |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 3, partie 1 validée

- [x] Mot de passe oublié fonctionnel (jeton expirant et à usage unique)
- [x] Vérification de l'adresse e-mail fonctionnelle
- [x] Journal des actions sensibles consultable par l'administrateur
- [x] Historique des changements de statut visible dans le détail d'une commande
- [x] Les tests de sécurité de la partie 1 sont réussis

**Points de la partie 1 encore fragiles à corriger avant de continuer :** Aucun blocage majeur ; les comptes de démonstration sont pré-vérifiés et l'envoi d'e-mails simulé est journalisé dans `app/log/mail.log`.

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Corbeille et restauration | Terminé | 13/12/2026 |
| 2 | Alertes du tableau de bord | Terminé | 13/12/2026 |
| 3 | Préférences de l'utilisateur | Terminé | 13/12/2026 |
| 4 | Gestion de la perte de connexion | Terminé | 13/12/2026 |
| 5 | Contrôle qualité final | Terminé | 13/12/2026 |
| 6 | Jalon final du niveau 3 et démonstration | Terminé | 13/12/2026 |

---

## Étape 1 : Corbeille et restauration

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Écran de la corbeille (éléments dont `deleted_at` est rempli) | [x] | 13/12/2026 | ETU004140 |
| Restauration d'un élément | [x] | 13/12/2026 | ETU004140 |
| Suppression définitive depuis la corbeille, réservée à l'administrateur | [x] | 13/12/2026 | ETU004140 |
| Restauration et suppression définitive écrites dans le journal | [x] | 13/12/2026 | ETU004140 |
| Règle appliquée aux données liées lors d'une restauration | [x] | 13/12/2026 | ETU004140 |

**Règle retenue pour les données liées (exemple : restaurer un client restaure-t-il ses commandes ?) et justification :**

Restaurer un client (`is_deleted = 0`) ne restaure **pas** automatiquement ses commandes supprimées (`deleted_at IS NOT NULL`), car une commande peut avoir été annulée ou supprimée volontairement indépendamment du client. Inversement, restaurer une réservation (`deleted_at = NULL`) réaffecte ses places (`available_seats - quantity`) uniquement si son statut n'est pas `annulee`. Chaque restauration et suppression définitive est tracée dans `audit_logs`.

**Question à trancher et réponse du binôme : faut-il vider la corbeille automatiquement après un certain délai ? Pourquoi ?**

Oui en production (par exemple après **30 jours**), afin de limiter l'accumulation de données personnelles inutiles (principe de minimisation des données) et de garder une base légère ; en revanche, pour ce projet local de gestion de coopérative, la purge reste **manuelle et réservée à l'administrateur** afin d'éviter toute perte accidentelle de justificatif comptable.

---

## Étape 2 : Alertes du tableau de bord

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Alerte de stock bas, avec un seuil défini | [x] | 13/12/2026 | ETU004140 |
| Alerte de commandes en retard | [x] | 13/12/2026 | ETU004140 |
| Alertes affichées avec un texte et une icône, pas la couleur seule | [x] | 13/12/2026 | ETU004140 |
| Lien de chaque alerte vers la liste filtrée correspondante | [x] | 13/12/2026 | ETU004140 |
| Calcul des alertes réalisé côté base de données | [x] | 13/12/2026 | ETU004140 |

**Définitions retenues :**

- Seuil de stock bas (valeur fixe ou propre à chaque produit) : valeur fixe de **`5` places disponibles ou moins** (`available_seats <= 5`) sur les trajets actifs (`is_active = 1`).
- Critère d'une commande en retard : réservation active (`deleted_at IS NULL`) encore au statut `en_attente` depuis **plus de 24 heures** (`order_date <= datetime('now', '-24 hours')`).

**Requête SQL de l'alerte de stock bas (à coller) :**

```sql
SELECT id, name, available_seats
FROM products
WHERE is_active = 1
  AND available_seats <= 5
ORDER BY available_seats ASC, name ASC;
```

---

## Étape 3 : Préférences de l'utilisateur

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table des préférences (par exemple `UserPreference`) ajoutée au schéma | [x] | 13/12/2026 | ETU004140 |
| Choix de la langue (au moins deux langues pour les libellés principaux) | [x] | 13/12/2026 | ETU004140 |
| Activation et désactivation des notifications | [x] | 13/12/2026 | ETU004140 |
| Préférences enregistrées côté serveur | [x] | 13/12/2026 | ETU004140 |
| Préférences retrouvées après déconnexion puis connexion depuis un autre navigateur | [x] | 13/12/2026 | ETU004140 |

**Organisation retenue pour les textes traduits (fichiers de langue, tableau, autre) et justification :**

Nous avons choisi un **dictionnaire PHP centralisé** dans `app/Utils/Translator.php` contenant les deux langues (`fr` et `en`) pour les libellés principaux de navigation. Cette approche ne nécessite aucune dépendance externe, reste très simple à maintenir pour un binôme, et la fonction `$t($key)` est injectée globalement dans toutes les vues depuis `services.php` en lisant `user_preferences` en base SQLite (persistance garantie entre navigateurs).

---

## Étape 4 : Gestion de la perte de connexion

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Message clair lorsqu'une requête échoue faute de réseau | [x] | 13/12/2026 | ETU004140 |
| Saisie du formulaire conservée après l'échec | [x] | 13/12/2026 | ETU004140 |
| Bouton pour réessayer | [x] | 13/12/2026 | ETU004140 |
| Détection de l'état en ligne ou hors ligne | [x] | 13/12/2026 | ETU004140 |
| Aucun doublon créé lorsque l'utilisateur réessaie | [x] | 13/12/2026 | ETU004140 |

**Méthode du test (par exemple coupure du réseau dans les outils du navigateur) et résultat :**

En activant le mode « Hors ligne / Offline » dans l'onglet Réseau des outils développeur du navigateur avant de soumettre un formulaire `POST`, le script de `footer.php` intercepte la soumission (`!navigator.onLine`), conserve toutes les valeurs saisies dans le formulaire et affiche la bannière `#offline-banner` avec le bouton **Réessayer**. Au retour en ligne, le clic sur **Réessayer** soumet le formulaire ; côté serveur, la colonne unique `orders.idempotency_key` empêche toute création de doublon si une première requête avait déjà abouti.

**Explication en 3 lignes : pourquoi un nouvel essai peut créer un doublon et comment l'éviter :**

Si le réseau coupe juste après que le serveur a enregistré la réservation mais avant que la réponse ne parvienne au navigateur, l'utilisateur pense que l'envoi a échoué et clique à nouveau sur **Réessayer**, ce qui envoie une seconde requête `POST` identique. Pour éviter le doublon, chaque formulaire de confirmation génère une **clé d'idempotence unique** (`idempotency_key`, colonne `UNIQUE` dans `orders`). Si le serveur reçoit deux fois la même clé, il renvoie simplement vers la réservation déjà créée au lieu d'insérer une deuxième ligne.

---

## Étape 5 : Contrôle qualité final

- [x] Aucun secret (mot de passe, clé, identifiant de messagerie) dans le dépôt Git
- [x] Droits vérifiés sur chaque route, y compris les nouvelles (corbeille, journal, préférences)
- [x] Base SQLite recréée de zéro à partir des scripts, sans erreur
- [x] Parcours principaux relus par le binôme sur téléphone et sur ordinateur
- [x] Liste des fonctions non terminées, avec leur état, rédigée dans le `README`
- [x] (Optionnel) Tests automatisés sur les parcours critiques

**Faiblesses connues du projet, expliquées honnêtement :** L'envoi d'e-mails reste simulé dans `app/log/mail.log` (pas de serveur SMTP externe configuré), la traduction anglaise couvre les libellés principaux de navigation sans traduire encore l'intégralité des textes secondaires, et la purge automatique planifiée de la corbeille reste manuelle.

---

## Étape 6 : Jalon final du niveau 3 et démonstration

- [x] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` à jour (installation, lancement, comptes de démonstration)
- [x] `schema.sql` et `seed.sql` à jour
- [x] Note de recherche complète, sources incluses

**Scénario de démonstration du niveau 3 réalisé sans erreur :**

- [x] Demander la réinitialisation d'un mot de passe et suivre le lien reçu
- [x] Vérifier une adresse e-mail à l'inscription
- [x] Changer le statut d'une commande et consulter son historique
- [x] Supprimer un élément, le retrouver dans la corbeille, puis le restaurer
- [x] Montrer une alerte de stock bas et suivre son lien vers la liste filtrée
- [x] Changer la langue et vérifier qu'elle est conservée après reconnexion
- [x] Consulter le journal en tant qu'administrateur et y retrouver les actions précédentes
- [x] Simuler une perte de connexion pendant un envoi de formulaire

**Adresse du dernier commit :** `e655da5515f32ef533f4e290c291ab1b3fd80e98`

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| Étape 1 | Assistant IA (Antigravity) | Création de `TrashController` et `views/trash/index.php` avec restauration et journalisation | `php -l`, test de suppression logique puis restauration et vérification dans `/admin/journal` | Séparation claire des droits gestionnaire (`restore`) vs administrateur (`force-delete`) |
| Étape 2 | Assistant IA (Antigravity) | Ajout des requêtes SQL d'alertes (stock bas ≤ 5 et commandes `en_attente` > 24 h) dans `DashboardController` | `php -l`, vérification des liens filtrés `/trajets` et `/reservations?status=en_attente` | Ajout du support du filtre `?status=` dans `ReservationsController::index()` |
| Étape 3 | Assistant IA (Antigravity) | Mise en place de `user_preferences`, `Translator` (`fr`/`en`) et formulaire dans `/profile` | `php -l`, test de déconnexion/reconnexion et vérification de la persistance SQLite | Injection globale de `$t` dans `services.php` avec fallback français |
| Étape 4 | Assistant IA (Antigravity) | Détection hors ligne dans `footer.php` et clé d'idempotence `orders.idempotency_key` | `php -l`, test de reconstruction complète `schéma.sql` + `seed.sql` (`0` erreur clé étrangère) | Conservation de `status = 'en_attente'` à la création pour le suivi des retards |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

Lors de l'ajout de la bannière d'erreur `#seat-limit-notice` (et `#offline-banner`) avec l'attribut HTML `hidden`, la règle CSS `.error { display: block; }` dans `header.php` annulait l'attribut `hidden` et affichait une boîte rouge vide à l'écran. En inspectant le rendu visuel dans le navigateur, nous avons repéré le conflit de priorité CSS et ajouté `[hidden] { display: none !important; }`.

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 13/12/2026 | ≈ 2 h | Corbeille `/corbeille` + restauration journalisée, alertes SQL sur `/dashboard`, préférences utilisateur (`user_preferences` + `Translator` FR/EN), gestion hors ligne + clé d'idempotence, test complet `schéma.sql` + `seed.sql` et contrôle qualité final. | Soutenance et démonstration devant l'enseignant. | Priorité CSS de `.error` sur l'attribut `hidden` (corrigée). |

---

## Répartition du travail pour la partie 2

| Membre | Principales contributions |
|---|---|
| Membre 1 (`ETU003994`) | Base SQLite initiale, structure des modèles, validation des formulaires et tests unitaires. |
| Membre 2 (`ETU004140`) | Corbeille & restauration (`TrashController`), alertes SQL du tableau de bord, préférences utilisateur (`user_preferences`, `Translator` FR/EN), détection hors ligne + clé d'idempotence et contrôle qualité final. |

---

## Bilan final du projet

**Points réussis :** Le projet **Taxi-Brousse** couvre intégralement les niveaux 1, 2 et 3 sous Flight PHP et SQLite : authentification sécurisée (mot de passe haché, réinitialisation par jeton SHA-256 limité, vérification d'e-mail), rôles stricts côté serveur, gestion des clients, trajets, voitures et créneaux, réservation en 2 étapes avec plan interactif de la cabine, historique des statuts, corbeille/restauration, tableau de bord SVG avec alertes SQL, préférences multilingues persistantes, journal d'audit et protection hors ligne / anti-doublon.

**Difficultés principales du projet :** La transition initiale de Twig vers des vues PHP natives, la résolution des conflits Git en binôme, le respect de la politique de sécurité du contenu stricte (`nonce` partout, zéro style en ligne) et la cohérence des données liées (`ON DELETE RESTRICT`, `ON DELETE CASCADE`, libération/réaffectation des places).

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** Maîtrise du cycle complet requête/réponse HTTP avec Flight PHP, middlewares de sécurité, requêtes préparées PDO et transactions SQLite, jetons CSRF, hachage cryptographique, idempotence réseau et ergonomie responsive accessible.

**Évolution de la façon de travailler avec l'IA entre le niveau 1 et le niveau 3 :** Au niveau 1, nous utilisions l'IA surtout pour comprendre l'architecture de Flight PHP et convertir Twig en PHP natif. Aux niveaux 2 et 3, nous avons adopté une démarche beaucoup plus structurée : demander des explications ciblées, vérifier systématiquement chaque fichier avec `php -l`, PHPUnit et SQLite, tester les cas limites de sécurité (403, 429, jetons expirés, hors ligne) et corriger nous-mêmes les écarts repérés.

**Points à reprendre avec l'enseignant :** Déploiement en production (passage de SQLite et `MailSimulator` vers un serveur de base de données et un serveur SMTP réels) et retours sur l'ergonomie et la soutenance finale.
