#!/usr/bin/env bash
# Recrée la base locale PostgreSQL (schéma + fixtures) — environnement de développement uniquement.
# Prérequis : base et rôle `global_outdoor` (voir README.md, section « Base de données »).
set -euo pipefail
cd "$(dirname "$0")/.."
php bin/console doctrine:schema:drop --force --full-database --no-interaction
php bin/console doctrine:schema:create --no-interaction
php bin/console doctrine:migrations:sync-metadata-storage --no-interaction
php bin/console doctrine:migrations:version --add --all --no-interaction   # le schéma est déjà à jour : migrations marquées comme jouées
php bin/console doctrine:fixtures:load --no-interaction
echo
echo "Comptes de test (mot de passe : Global@2026)"
echo "  superadmin@global-outdoor.ci   ROLE_ADMIN"
echo "  direction@global-outdoor.ci    ROLE_DIRECTION"
echo "  commercial@global-outdoor.ci   ROLE_COMMERCIAL"
echo "  operation@global-outdoor.ci    ROLE_OPERATION"
