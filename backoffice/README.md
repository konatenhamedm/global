# Backoffice — Global Outdoor Systems CI

Projet voisin de l'API `../global` (même niveau, comme `front_InstaPoint` / `back_InstaPoint`).

Interface de gestion (React 19 + Vite + TanStack Router/Query + Tailwind 4), même design system qu'InstaPoint.

## Démarrage
```bash
cp .env.example .env      # VITE_API_URL=http://127.0.0.1:8000/api
npm install
npm run dev               # http://localhost:5174
npm run build             # typecheck + build de production
```
Connexion : comptes de test créés par `bin/db-reset.sh` côté API (`direction@global-outdoor.ci`, `commercial@…`, `operation@…`, `superadmin@…` — mot de passe `Global@2026`).

## Modules
| Page | Rôle minimum | Contenu |
|---|---|---|
| Tableau de bord | tous | occupation par réseau, CA, alertes |
| Relances & alertes | tous | contrats/propositions/rapports en retard, retraits |
| Contrats | commercial | création, Word, signature, paiements, relances |
| Propositions | commercial | prévisions de ventes, acceptation/refus, relances |
| Proformas | commercial | calcul live (TVA 18 %, TSP 3 %), export Excel/PDF |
| Ventes | commercial | CA par client × mois, export Excel |
| Impressions / Planning | opération (lecture : tous) | commandes, pose/retrait, 3 photos |
| Rapports de pose | opération | PPT 3 photos/panneau, envoi, validation client |
| Panneaux | tous (fiche : direction) | état à date, PPT disponibles par réseau, import Excel |
| Rentabilité, Équipe | direction | marges par panneau, comptes et rôles |

Les montants affichés pour les calculs officiels viennent toujours du serveur ; l'estimation du formulaire contrat est indicative.

## Structure
```
src/
  routes/                 TanStack Router (fichiers) : __root, login, _app (layout protégé) + une route par page
  lib/                    api (JWT, erreurs {detail,code}), auth/rôles, guards, format, types, queries, tests (__tests__)
  presentation/
    layout/               AppShell, navigation par rôle, logo
    components/           Breadcrumb, Selects (client/panneau), RelanceModal, Kpi, ProtectedImg
      shared/ui, ui/      design system (repris d'InstaPoint : SubHeader, DataTable, Pagination, Modal…)
    modules/              un dossier par fonctionnalité : auth, dashboard, alertes, contrats, propositions,
                          proformas, ventes, impressions, planning, rapports, panneaux, rentabilite, equipe
```
Tests : `npm test` · Typecheck : `npm run typecheck`.

## Paramétrage (direction)

Menu **Paramétrage** : *Réseaux* (CRUD), *Pays & villes*, *Référentiels* (formats, éclairages, zones, taxes…), *Équipe*. Les écrans denses (contrat, commande d'impression, rapport, panneau) s'ouvrent dans de grandes modales organisées en onglets (`components/ui/Tabs.tsx`, tailles de modale jusqu'à `full`).
