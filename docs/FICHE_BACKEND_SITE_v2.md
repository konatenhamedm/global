# Fiche backend — Site public GLOBAL OUTDOOR — **version 2 (réponse du backend)**

**Destinataire :** équipe front (Next.js) — go.globaloutdoor.ci
**Émetteur :** backend (API Symfony)
**Date :** 16/12/2026
**Base de l'API :** `https://back.globaloutdoor.ci/api` (production, déjà déployée)
**Statut :** tous les endpoints de la fiche du 10/12 sont **livrés et testés** (tests automatiques sur chaque point ci-dessous). Vous pouvez intégrer dès maintenant. Aucune création d'endpoint n'était nécessaire : ils existaient ; j'ai corrigé la sécurité et quelques écarts de format (section 2).

---

## 1. Ce qu'il faut retenir (changements importants)

1. **L'API est maintenant protégée par défaut.** Avant, toutes les routes étaient ouvertes sans connexion (y compris la suppression de données). Seules les routes listées en §3 sont publiques. **Toute autre route demande un jeton** : `401` sans jeton, `403` avec un rôle insuffisant.
2. **Le client crée son compte depuis le site et a son espace.** Il s'inscrit (`POST /compte/inscription`), se connecte, puis ne peut voir et modifier **que sa propre fiche, ses propres commandes et ses propres demandes**. Accéder à la ressource d'un autre client renvoie `403`. Ce n'est pas un compte « équipe » : il n'a aucun accès au backoffice.
3. **Le corps JSON est accepté partout** (`Content-Type: application/json`), y compris sur les anciennes routes (`commande/create`, `validation/*`) qui n'acceptaient que des formulaires.
4. **Les refus (`403`) sont en JSON**, comme les autres erreurs.

---

## 2. Écarts entre la fiche du 10/12 et la réalité de l'API (à connaître)

| Sujet | Fiche | Réalité (vérifiée) | Conséquence côté front |
|---|---|---|---|
| Enveloppe d'erreur | `{ "message" }` ou `{ "errors": { "message" } }` | **`{ "code": 422, "message": "…" }`** (toujours) | lire `message` ; le code HTTP est aussi dans `code` |
| `GET /panneau…` enveloppe | `{ data }` | `{ "code": 200, "message": "Operation effectuée avec succes", "data": …, "errors": [] }` (ancien format conservé) | lire `data` |
| `commune` | `{id, libelle}` ou string | **string** (ex. `"Bouaké"`) | rien à faire |
| `faces[].prix` | nombre | **string** (`"1960000"`) | convertir en nombre |
| `faces[].numFace` | A/B | `"1"`, `"2"`… (converti en A/B côté front, comme prévu) | inchangé |
| `vignette` | `{path, alt}` | `{path, alt}` ou **`null`** si le panneau n'a pas d'image | prévoir le repli |
| `login_check` | `data.client` | `token` **à la racine ET dans `data.token`** ; `data.client` = **id** de la fiche client ; `data.typeUser = "CLIENT"` | inchangé |
| Délai de limitation | 5 / 10 min / IP | identique, **429** avec `{code, message}` lisible | afficher `message` |

---

## 3. Qui peut appeler quoi

| Accès | Routes |
|---|---|
| **Public (sans jeton)** | `POST /auth/login_check` · `POST /compte/inscription` · `POST /compte/user/creation` (secours) · `POST /compte/mot-de-passe/demande` · `POST /compte/mot-de-passe/reinitialiser` · `POST /demande-devis/create` · `POST /contact/create` · `GET /doc` (documentation Swagger) |
| **Public, lecture seule (GET)** | `/panneau`, `/panneau/get/one/{id}`, `/panneau/get/one/by/code/{code}`, `/panneau/get/one/by/slug/{slug}`, `/face`, `/partenaire`, et les référentiels (`/taille`, `/type`, `/soustype`, `/zone`, `/localite`, `/taxe`, `/illumination`, `/orientation`, `/substrat`, `/superficie`, `/specification`, `/civilite`, `/fonction`, `/genre`, `/typeclient`) |
| **Client connecté** (son espace) | `GET /demande-devis/mine` · `GET/POST /client/get/one/{id}` et `/client/update/{id}` **(sa fiche uniquement)** · `POST /client/create` (une seule fiche par compte) · `POST /commande/create` · `GET /commande/get/one/{id}` **(ses commandes)** · `GET /customer/liste/commande/{idClient}` **(le sien)** · `GET /customer/parametres` · `GET /customer/liste/panneaux` · `POST /validation/*` **(ses commandes)** · `POST /generate-proforma`, `/generate-contrat2` |
| **Équipe commerciale** (`ROLE_COMMERCIAL`) | `GET /demande-devis`, `get/one/{id}`, `update/{id}`, `convertir/{id}` · `GET /contact` · `GET /client` · `GET /commande/` · suppressions client/commande |
| **Direction** (`ROLE_DIRECTION`) | toute écriture sur panneaux, faces, partenaires, référentiels ; `/admin/*` |

Codes : `401` `{"code":401,"message":"JWT Token not found"}` (ou jeton expiré) · `403` `{"code":403,"message":"Accès refusé : …"}`.
Le jeton se passe en `Authorization: Bearer <token>`. Un jeton fourni sur une route publique est pris en compte (ex. `demande-devis/create` rattache la demande au client connecté).

---

## 4. Détail par point de la fiche

### A. `POST /demande-devis/create` — public ✅
Corps exactement comme dans la fiche. Si un jeton client est fourni, la demande est **rattachée à ce client**, quel que soit le champ `client` envoyé (ignoré) et l'e-mail saisi.

Réponse `201` :
```json
{ "data": { "id": 1, "numero": "GO-2026-00001", "etat": "RECUE", "dateCreation": "2026-12-16T13:32:57+00:00" } }
```
Erreurs `422` `{ "code": 422, "message": "…" }` : consentement absent (`"Vous devez accepter le traitement de vos données personnelles."`), e-mail invalide, `dureeMois` hors {1, 2, 3, 6, 12} (ou `null` = « à définir »), date de début passée, code panneau inconnu, plus de 50 panneaux. `429` au-delà de 5 demandes / 10 min / IP. `panneaux` peut être vide. Le consentement est horodaté. E-mail interne à `sales@globaloutdoor.ci` et accusé de réception au demandeur.

### B. `GET /demande-devis/mine` — client connecté ✅
Retourne les demandes **du client ou faites sans compte avec son e-mail** (elles apparaissent dès l'inscription). Tri : plus récentes d'abord.
```json
{ "data": [ { "id": 1, "numero": "GO-2026-00001", "dateCreation": "2026-12-16T13:32:57+00:00",
  "panneaux": [ { "code": "IVC A 003" } ], "etat": "RECUE", "etatLibelle": "Reçue" } ] }
```
États : `RECUE` · `EN_COURS` · `DEVIS_ENVOYE` · `ACCEPTEE` · `REFUSEE` · `ANNULEE`.

### C. Gestion des demandes (équipe) ✅
`GET /demande-devis` (filtres `etat`, `q`, `du`, `au`) · `GET /demande-devis/get/one/{id}` · `POST /demande-devis/update/{id}` `{ "etat": "DEVIS_ENVOYE", "commentaire": "…" }` (historisé : qui, quand) · `POST /demande-devis/convertir/{id}` `{ "dateDebut", "dateFin", "impressionVisuelle": "avec"|"sans" }`. Réservé à l'équipe (`403` pour un client).

### D. `POST /contact/create` — public ✅
Corps comme la fiche. Réponse `201` `{ "data": { "id": 1 } }`. Même limite de débit (5 / 10 min / IP). Stocké en base (`message_contact`) + e-mail selon l'objet (`COMMERCIAL` → sales@, `ASSISTANCE` → ops@, `AUTRE` → info@).

### E. Panneaux — champs ajoutés ✅
Présents sur `GET /panneau` **et** `GET /panneau/get/one/by/code/{code}` (publics) : `slug` (ex. `ivc-a-003`), `commune`, `gamme`, `trafic`, `gpsConfirme`, `disponible`, `vedette`, `actif`, `tarifMensuel`, `surface`, `vignette`, `faces[].legende`. Exemple réel (extrait) :
```json
{ "code": 200, "message": "Operation effectuée avec succes", "data": {
  "id": 1, "code": "IVC A 003", "slug": "ivc-a-003", "commune": "Bouaké", "gamme": null, "trafic": null,
  "gpsLat": null, "gpsLong": null, "gpsConfirme": false, "disponible": true, "vedette": false, "actif": true,
  "tarifMensuel": 1960000, "surface": 60, "vignette": null,
  "faces": [ { "id": 1, "code": "IVCA003-A", "numFace": "1", "prix": "1960000", "etat": "Libre",
               "legende": "Face A : arrivée du pont FHB", "imagePrincipale": null } ] } }
```
`disponible` et `gpsConfirme` sont calculés/gérés côté backoffice. `actif = false` masque le panneau du site.

### F. `POST /compte/inscription` — public ✅
Corps comme la fiche (mot de passe ≥ 8 caractères, consentement obligatoire). Crée le compte **et** la fiche client en une transaction.
- `201` `{ "data": { "userId": 1, "clientId": 1 } }`
- `409` `{ "code": 409, "message": "Un compte existe déjà avec cette adresse e-mail." }`
- `422` mot de passe trop court, e-mail invalide, consentement absent…

Ensuite : `POST /auth/login_check` `{ "username": "<email>", "password": "…" }` →
```json
{ "token": "<jwt>", "data": { "id": 1, "email": "awa@exemple.ci", "username": "Koné Awa", "fonction": null,
  "client": 1, "typeUser": "CLIENT", "token": "<jwt>" } }
```
Le compte créé est un **client** (`ROLE_USER`) : espace personnel uniquement.

### G. Champ `entreprise` ✅
Écrit via `client/create` et `client/update/{id}`, lu via `client/get/one/{id}` (et renseigné automatiquement par l'inscription). Pour une société, `entreprise` peut reprendre `denomination`.

### H. Mot de passe oublié ✅ (livré, plus un bouchon)
- `POST /compte/mot-de-passe/demande` `{ "email" }` → **toujours `200`** (ne révèle pas si l'e-mail existe) ; envoie un lien à usage unique valable **1 h**.
- `POST /compte/mot-de-passe/reinitialiser` `{ "token", "password" }` → `200`, ou `4xx` si le jeton est faux/expiré.
La route `/auth/forgot-password` côté Next peut maintenant appeler ces deux endpoints.

---

## 5. Espace client : règles de propriété (nouveau)

- `GET/POST /client/get/one/{id}`, `/client/update/{id}` : seulement si `id` = **la fiche du compte connecté** ; sinon `403`.
- `POST /client/create` : crée **la** fiche du compte connecté (le rattachement est automatique). Si le compte a déjà une fiche → `409 { "message": "Votre compte possède déjà une fiche client." }`. Les champs `userId` / `userUpdate` du corps sont **ignorés** pour un client.
- `POST /commande/create` : la commande est **toujours** créée pour le client connecté (le champ `client` du corps est ignoré). Sans fiche client → `422` « Complétez d'abord votre fiche client avant de commander. » Face inconnue → `422`.
- `GET /commande/get/one/{id}`, `POST /validation/*`, `GET /customer/liste/commande/{idClient}` : uniquement pour ses propres commandes / son propre `idClient`, sinon `403`.
- L'équipe (`ROLE_COMMERCIAL` et plus) accède à tout.

Parcours conseillé après connexion : `data.client` (id de fiche) fait foi ; s'il vaut `null`, appeler `POST /client/create` une fois.

---

## 6. Points d'attention / à venir

- **E-mails :** l'accusé de réception, la notification interne et le lien de réinitialisation du mot de passe **partent dès que le SMTP de production est configuré** (côté serveur) ; tant que ce n'est pas fait, ces appels répondent normalement mais aucun e-mail n'est envoyé. Je vous préviens dès que c'est actif.
- **Environnement de recette :** la production est utilisée pour l'instant ; elle contient un jeu de **données de démonstration** (36 panneaux, faux clients). Il sera supprimé avant la mise en ligne.
- **Documentation interactive :** `https://back.globaloutdoor.ci/api/doc` (Swagger).
- **Photos :** les images restent servies par `https://back.globaloutdoor.ci/uploads/…` à partir des `path` renvoyés.
- **Mentions légales / politique de confidentialité :** textes à fournir par GLOBAL OUTDOOR (inchangé).
- **À signaler au backend** dès qu'un champ manque ou qu'un format gêne : la matrice d'accès est dans `docs/acces-api.md` et vérifiée par des tests.
