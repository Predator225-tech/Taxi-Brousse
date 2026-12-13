# Charte graphique — Taxi-Brousse

## 1. Identité & Logo
- **Nom :** Taxi-Brousse
- **Badge / Logo :** carré arrondi bleu accent (`#1457c5`) portant les initiales blanches **`TB`**, accompagné du titre blanc gras dans l'en-tête bleu nuit.

## 2. Palette de couleurs & Contrastes (WCAG 2.1 AA/AAA)
| Rôle | Couleur | Contraste mesuré | Usage |
|---|---|---|---|
| Bleu nuit (primaire) | `#10233f` | `15.6:1` avec `#ffffff` | En-tête, titres, bannière hero |
| Bleu accent | `#1457c5` | `6.7:1` avec `#ffffff` | Bouton principal, liens, sélection |
| Fond de page | `#f3f6fa` | — | Arrière-plan général |
| Panneau / Carte | `#ffffff` | `16.2:1` avec `#172033` | Cartes, formulaires, tableaux |
| Texte secondaire | `#52627a` | `6.1:1` avec `#ffffff` | Métadonnées, légendes |
| Succès | `#067647` sur `#dcfae6` | `5.3:1` | Confirmations (`✓`), statuts actifs |
| Erreur / Danger | `#b42318` sur `#fee4e2` | `5.6:1` | Erreurs (`⚠`), suppressions |

## 3. Typographie & Espacements
- **Police :** `system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif` (16px de base, interligne `1.5`).
- **Grille d'espacement :** grille **8 points** (`8px`, `16px`, `24px`, `32px`, `40px`, `48px`).

## 4. Composants (3 niveaux de boutons)
1. **Primaire (`.button`) :** action principale (Confirmer, Enregistrer, Réserver).
2. **Secondaire (`.button.secondary`) :** action neutre (Annuler, Retour, Réinitialiser).
3. **Danger (`.button.danger`) :** action destructive (Supprimer définitivement).
- **Accessibilité tactile :** hauteur minimale `44px` (`48px` pour les sièges de la cabine) et mise en page responsive (`900px` et `640px`).

## 5. Ton des messages
Direct, poli et sans jargon technique (aucune trace SQL/PHP affichée à l'utilisateur ; chaque message combine icône `✓`/`⚠`, couleur et texte explicite).