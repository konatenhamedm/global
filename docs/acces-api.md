# Accès à l'API (site public et backoffice)

Base : `https://back.globaloutdoor.ci/api` — authentification par JWT (`Authorization: Bearer <token>`) obtenu via `POST /api/auth/login_check`.
Réponse sans jeton sur une route protégée : `401`. Jeton valide mais rôle insuffisant : `403`.
Les règles sont dans `config/packages/security.yaml` (évaluées dans l'ordre, **tout ce qui n'est pas listé est protégé**) et vérifiées par `tests/Gestion/SecuriteApiTest.php`.

| Accès | Routes |
|---|---|
| **Public** | `POST /auth/login_check`, `POST /login_check`, `POST /compte/inscription`, `POST /compte/user/creation`, `POST /compte/mot-de-passe/demande`, `POST /compte/mot-de-passe/reinitialiser`, `POST /demande-devis/create`, `POST /contact/create`, `GET /doc` |
| **Public, lecture seule (GET)** | `/panneau…`, `/face…`, `/partenaire…`, et les référentiels `/taille /type /soustype /zone /localite /taxe /illumination /orientation /substrat /superficie /specification /civilite /fonction /genre /typeclient` |
| **Connecté** (client ou équipe) | `GET /demande-devis/mine`, `/commande/create`, `/commande/get/one/{id}`, `/client/get/one`, `/client/create`, `/client/update`, `/customer/*`, `/validation/*`, `/generate-*` |
| **Équipe commerciale** (`ROLE_COMMERCIAL`) | `/demande-devis` (liste, détail, `update`, `convertir`), `/contact` (liste), `GET /client`, `GET /commande/`, suppressions client/commande |
| **Direction** (`ROLE_DIRECTION`) | toute écriture (POST/PUT/DELETE) sur panneaux, faces, partenaires et référentiels ; `/admin/*` |
| **Admin** (`ROLE_ADMIN`) | `/auth/send_mail` (route de test) |
| **Backoffice** (`ROLE_STAFF`) | `/gestion/*` |

Points à connaître :
- Un client (`ROLE_USER`) ne peut pas lister les demandes, les clients ni modifier le catalogue.
- Propriété des données : un client connecté n'accède qu'à SA fiche (`/client/get/one`, `/client/update`), SES commandes (`/commande/get/one`, `/validation/*`, `/customer/liste/commande/{id}`) et SES demandes de devis ; sur celles d'un autre client : `403`. Détail dans `FICHE_BACKEND_SITE_v2.md` §5.
- Les refus (`401`, `403`) sont en JSON `{ "code", "message" }`.
