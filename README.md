# Global Outdoor Systems CI — API (Symfony 7.2 / PHP 8.4 / PostgreSQL)

Location de panneaux publicitaires : site public, espace client et **backoffice de gestion** (contrats, impressions/poses, rapports, rentabilité).
Le backoffice React est dans le projet voisin `../backoffice_global`.

## Organisation du code (`src/`)
Un dossier par contexte ; chaque contexte expose ses contrôleurs dans `UI/Http/Controller/`.

| Contexte | Rôle | Architecture |
|---|---|---|
| `Gestion/` | **Cœur métier du backoffice** (contrats, impressions, rapports de pose, propositions, rentabilité) | Clean Architecture complète : `Domain` · `Application` · `Infrastructure` · `UI` (voir `src/Gestion/README.md`) |
| `Referentiel/` | Données de référence (tailles, types, zones, civilités…) | Contrôleur CRUD générique + 1 classe de 15 lignes par donnée (`Parc/`, `Personne/`) |
| `Catalogue/` | Panneaux et faces du site public | Contrôleurs |
| `SitePublic/` | Demandes de devis, contact, partenaires | Contrôleurs |
| `Commande/` | Commandes, validations, espace client, génération de proforma | Contrôleurs |
| `Compte/` | Authentification, inscription, mots de passe, comptes admin/clients | Contrôleurs |
| `Shared/UI/Http/` | `ApiController` (enveloppe de réponse historique), `FileTrait` | — |
| `Entity/`, `Repository/`, `Service/` | Modèle Doctrine historique partagé du site public | — |
| `DataFixtures/` | Comptes de test et jeu de démonstration | — |

Les URL historiques (`/api/taille`, `/api/panneau`, `/api/demande-devis`…) sont inchangées ; le backoffice vit sous `/api/gestion/*`.

## Base de données PostgreSQL
```bash
# une seule fois (adapter l'accès superuser local)
psql -U postgres -c "CREATE ROLE global_outdoor LOGIN PASSWORD 'global_outdoor' CREATEDB"
psql -U postgres -c "CREATE DATABASE global_outdoor OWNER global_outdoor"
# ou : docker compose up -d database   (mêmes identifiants par défaut)
```
`DATABASE_URL` est défini dans `.env` (`postgresql://global_outdoor:global_outdoor@127.0.0.1:5432/global_outdoor`).

```bash
composer install
bin/db-reset.sh                 # schéma + fixtures (dev uniquement : efface tout)
php bin/console lexik:jwt:generate-keypair --skip-if-exists
symfony serve   # ou : php -S 127.0.0.1:8000 -t public
```

### Comptes de test (mot de passe `Global@2026`)
| E-mail | Rôle | Accès |
|---|---|---|
| superadmin@global-outdoor.ci | ROLE_ADMIN | tout |
| direction@global-outdoor.ci | ROLE_DIRECTION | tout le backoffice (rentabilité, équipe, import, fiches de coûts) |
| commercial@global-outdoor.ci | ROLE_COMMERCIAL | contrats, propositions, proformas, ventes |
| operation@global-outdoor.ci | ROLE_OPERATION | impressions, poses, photos, rapports de pose |

Connexion : `POST /api/auth/login_check` `{"username": "...", "password": "..."}` → `{token}` (JWT à envoyer en `Authorization: Bearer`).
Les fixtures fournissent aussi 12 panneaux (3 réseaux), 4 clients, des contrats, impressions, propositions et relances.

## Tests
```bash
DATABASE_URL="sqlite:///%kernel.project_dir%/var/gestion_it.db" vendor/bin/phpunit tests/Gestion --no-coverage
```
Inclut `ArchitectureTest` (le domaine ne dépend d'aucun framework, l'application d'aucune infrastructure).

## Déploiement
La migration `Version20261215GestionVentes` crée les 8 tables `gestion_*`. Le workflow `.github/workflows/main.yaml` n'exécute que l'ancienne migration : lancer `doctrine:migrations:migrate` en production.
