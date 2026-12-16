# Bounded context `Gestion` (clean architecture)

```
Domain/          modèles, value objects, services de calcul, ports de dépôt — aucune dépendance framework
Application/     cas d'usage (Gerer*, Calculer*), ports (catalogues, stockage, documents), requêtes de lecture
Infrastructure/  mappings Doctrine XML, dépôts, adaptateurs DBAL (panneaux/clients legacy), documents Office, stockage fichiers
UI/              contrôleurs HTTP (/api/gestion/*) rangés par usage, présentateurs, commande CLI
```
Règles vérifiées par `tests/Gestion/ArchitectureTest.php`. Les entités legacy (Panneau, Client, User) ne sont lues que via les ports.

- Rôles : ROLE_ADMIN > ROLE_DIRECTION > ROLE_COMMERCIAL / ROLE_OPERATION > ROLE_STAFF.
- Montants en entiers F CFA ; TVA 18 %, TSP 3 % (location).
- Migration : `php bin/console doctrine:migrations:migrate` (Version20261215GestionVentes).
- Tests : `DATABASE_URL="sqlite:///%kernel.project_dir%/var/gestion_it.db" vendor/bin/phpunit tests/Gestion --no-coverage`.

## Contrôleurs (`UI/Http/Controller/`)
```
Commercial/      ContratController · PropositionController · ProformaController
Operations/      ImpressionController · RapportPoseController
Parc/            PanneauController (état à date, fiche de coûts, import Excel)
Pilotage/        PilotageController (tableau de bord, alertes, ventes, rentabilité…) · ExportController (Excel/PPT)
Administration/  EquipeController
```
Les contrôleurs ne contiennent aucune règle métier : ils valident l'entrée (`Payload`), appellent un cas d'usage ou une lecture, puis présentent (`Presenter`).

## Écriture / lecture (CQRS léger)
- **Écriture** : un cas d'usage par intention (`GererContrats`, `GererImpressions`…), qui manipule les modèles du domaine via des ports de dépôt.
- **Lecture** : trois ports étroits — `ConsultationParc`, `ConsultationFinance`, `ConsultationSuivi` — implémentés en DBAL, et `TableauDeBord`, service d'application qui les compose.

## Paramétrage (direction)

L'administrateur configure l'application sans toucher au code :

| Écran | API (`/api/gestion/…`) | Données |
| --- | --- | --- |
| Réseaux | `parametrage/reseaux` (GET staff ; POST/PUT/DELETE direction) | `gestion_reseau` : code, libellé, pays, ordre, actif. Un réseau utilisé par des panneaux n'est pas supprimable. |
| Pays & villes | `parametrage/pays`, `parametrage/villes` | `gestion_pays`, `gestion_ville` |
| Panneaux | `POST/PUT/DELETE panneaux` | crée/modifie le panneau du catalogue + sa fiche (réseau, tarif, coûts) ; `DELETE` = archivage |
| Clients | `POST/PUT clients` | annuaire clients |
| Référentiels | `/api/{taille,illumination,zone,taxe,…}/create|update|delete` | listes historiques (écriture réservée à la direction) |

La migration `Version20261215GestionVentes` crée ces tables et seme Côte d'Ivoire + 3 réseaux par défaut. `bin/db-reset.sh` charge un jeu de démonstration complet (36 panneaux sur 4 réseaux, 12 clients, ~30 contrats, impressions/poses avec photos, rapports, propositions, relances).

## Documents clients (PDF / Excel / Word) et signature

- **Proformas enregistrées** (table `gestion_proforma`, numéro `PF-AAAA-NNNN`) : `GET/POST /api/gestion/proformas`, `GET/PUT/DELETE /{id}`, `GET /{id}/pdf|excel[?signature=0|1]`. La saisie complète est conservée (JSON) et le total recalculé à chaque enregistrement.
- **Proformas — aperçu sans enregistrer** (`POST /api/gestion/proformas/{calculer|pdf|excel}`) : 4 modèles fidèles aux documents d'origine, choisis via `type` — `LOCATION_IMPRESSION`, `LOCATION` (12 mois), `IMPRESSION` (avec `ajustements`), `TAXES` (`taxes.villes` + `campagnes`). `signer: true` appose la signature.
- **Contrat de publicité** (`GET /api/gestion/contrats/{id}/document?format=word|pdf|excel&signature=1`) : page 1 formulaire, puis conditions générales en deux colonnes.
- **Société & signature** (`/api/gestion/parametrage/societe`, DIRECTION pour modifier) : identité, signataire, signature (image importée ou dessinée) stockée dans `var/gestion/signatures` ; sinon signature par défaut embarquée (`Infrastructure/Document/assets`).
- Table `gestion_parametre` : appliquer `doctrine:migrations:migrate` (ou `bin/db-reset.sh` en local).
