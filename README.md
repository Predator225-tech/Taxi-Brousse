# Taxi-Brousse

Application web développée en binôme (ETU `3994` & ETU `4140`) dans le cadre du projet **Taxi-Brousse**.

## Stack technique

- **Backend :** PHP (`^7.4 || ^8.0`) avec le micro-framework **Flight PHP** (`flightphp/core`)
- **Vues :** Templates PHP natifs (`.php`) dans `taxi-brousse/app/views/`
- **Base de données :** **SQLite** (`database.sqlite`, avec `SimplePdo`, `ActiveRecord` et migrations `runway`)
- **Gestion de version :** Git & GitHub

---

## Installation après un `git clone`

Placez-vous dans le dossier de l'application puis installez les dépendances et la configuration locale :

```bash
cd taxi-brousse
composer install
cp app/config/config_sample.php app/config/config.php
cp .env.example .env
php runway migrate
```

Démarrer le serveur de développement :

```bash
composer start
```

L'application est ensuite accessible sur `http://localhost:8000`.

---

## Règles de travail du binôme (branches & messages de commit)

### 1. Gestion des branches
- **`main`** : branche principale, toujours fonctionnelle (ne jamais y pousser du code cassé).
- **Une branche par tâche** : créer une branche dédiée avant de coder :
  - `feat/<nom-tache>` pour une nouvelle fonctionnalité (ex. `feat/reservation`)
  - `fix/<nom-bug>` pour une correction de bug (ex. `fix/sqlite-path`)
  - `docs/<sujet>` pour la documentation
- **Synchronisation :** toujours exécuter `git pull origin main` avant de commencer à coder et tester l'application avant de fusionner dans `main`.

### 2. Format des messages de commit
Nous suivons la convention **Conventional Commits** :

```text
type(portée): description courte à l'impératif
```

- **`feat`** : nouvelle fonctionnalité
- **`fix`** : correction d'un bug
- **`refactor`** : changement technique sans modifier le comportement visible
- **`docs`** : documentation (`README.md`, suivi d'avancement, notes)
- **`chore`** : configuration, dépendances, maintenance

Exemples :
- `feat(clients): add client registration route and view`
- `fix(db): fix SQLite migration query`
- `docs: update README with project setup and Git rules`

### 3. Fichiers exclus du dépôt (`.gitignore`)
Les fichiers locaux ou sensibles ne doivent jamais être commités : `vendor/`, `.env`, `database.sqlite` et `app/config/config.php`.

---

## Comptes de démonstration & e-mails simulés

- **Comptes de démonstration (`seed.sql`) :** voir [taxi-brousse/sql/comptes-demo.md](taxi-brousse/sql/comptes-demo.md) (mot de passe : `Demo1234!` pour `admin@demo.mg`, `gestionnaire@demo.mg` et `agent@demo.mg`).
- **Envoi d'e-mails (mot de passe oublié et vérification d'adresse) :** en environnement local, les e-mails sont simulés par `App\Utils\MailSimulator` et enregistrés dans `taxi-brousse/app/log/mail.log` (avec un lien affiché en mode démonstration).
- **État des fonctionnalités :** les niveaux 1, 2 et 3 (parties 1 et 2) sont implémentés. Restent volontairement hors périmètre local : l'envoi d'e-mails via un serveur SMTP externe de production et la purge automatique planifiée de la corbeille (gérée manuellement par l'administrateur).


