# ArenaMind Symfony 6.4

Conversion du projet Java Desktop ArenaMind vers Symfony 6.4 avec Twig et Doctrine.

## Modules convertis

- Tournois (`tournoi`)
- Matchs (`matchs`)
- Teams (`team`)
- Players (`player`)
- Inscriptions teams-tournois (`inscription_team_tournoi`)
- Inscriptions tournoi / paiement Stripe (`inscription_tournoi`)
- Prédiction locale d'un match via `power_score`
- États automatiques tournoi/match
- Templates Twig pour CRUD et consultation

## Base de données

Le dump SQL Java fourni est inclus ici :

```bash
database/pijava.sql
```

Importer la base :

```bash
mysql -u root -p < database/pijava.sql
```

Configurer `.env` :

```env
DATABASE_URL="mysql://root:@127.0.0.1:3306/pijava?serverVersion=mariadb-10.4.32&charset=utf8mb4"
```

## Installation

```bash
composer install
php bin/console doctrine:mapping:info
symfony server:start
```

Ouvrir ensuite : `http://127.0.0.1:8000`

## Remarque

Les colonnes `dateDebut`, `dateFin` et `dateMatch` existent en SQL comme `varchar`, comme dans le projet Java. Les entités Symfony les manipulent comme dates Doctrine car les valeurs du dump sont au format `YYYY-MM-DD`.

## Couverture métier Java -> Symfony ajoutée
Cette version reprend aussi les métiers avancés trouvés dans le projet Java desktop :

- CRUD Tournoi, Match, Team, Player via Twig/Doctrine.
- Calcul statut tournoi (`A_VENIR`, `EN_COURS`, `TERMINE`) et prix final avec discount.
- Inscription team tournoi avec contrôle tournoi complet, doublon et incrément participants.
- Inscription utilisateur tournoi avec colonnes Java/SQL (`user_id`, `idUtilisateur`, Stripe session, statut paiement).
- Paiement Stripe Checkout équivalent à `StripeService` Java (`STRIPE_SECRET_KEY` requis).
- Prédiction locale basée sur `power_score` des deux teams.
- Rappels email matchs dans moins d'une heure via `php bin/console app:match:send-reminders`.
- Métiers Player/Team: joueurs libres par jeu, teams en recrutement, changement de team avec compteur, avatar, webhook Discord.
- API JSON ajoutée pour réutiliser les métiers côté front/API:
  - `GET /api/tournois`
  - `GET /api/matchs`
  - `GET /api/matchs/{id}/prediction`
  - `GET /api/players/free/{game}`
  - `GET /api/teams/recruiting/{game}/{excludePlayer}`
  - `POST /api/tournois/{tournoi}/inscrire-team/{team}`

Note: l'ancienne interface JavaFX/FXML est transformée en pages Twig. Les utilitaires purement desktop (`BrowserUtils`, `SessionUtilisateur` statique) sont remplacés par routes web, contrôleurs Symfony et services injectés.
