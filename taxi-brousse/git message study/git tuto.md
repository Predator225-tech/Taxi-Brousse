# Comment structurer un bon message de commit

Format recommandé (**Conventional Commits**) :

```text
type(portée): description courte à l'impératif
```

## 1. `type` : la nature du changement

- **`feat`** : nouvelle fonctionnalité
- **`fix`** : correction d'un bug
- **`refactor`** : changement technique qui garde le même résultat (ex. remplacer un moteur de templates par PHP natif)
- **`chore`** : maintenance (ex. mise à jour de dépendances)
- **`docs`** : documentation

## 2. `(portée)` *(optionnel)*

La partie du projet touchée, par exemple `(views)` ou `(db)`.

## 3. `description`

Courte (50 à 72 caractères max), claire, sans point final. Inutile de lister les fichiers, Git le fait déjà.