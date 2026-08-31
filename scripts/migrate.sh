#!/bin/bash
# Run all migrations: global + module-specific

set -e

echo "Running global migrations..."
php artisan migrate --path=database/migrations "$@"

echo "Running PermissionsManagement module migrations..."
php artisan migrate --path=app/Modules/PermissionsManagement/Infrastructure/Persistence/Migrations "$@"

echo "Running PatientManagement module migrations..."
php artisan migrate --path=app/Modules/PatientManagement/Infrastructure/Persistence/Migrations "$@"

echo "Running DentistManagement module migrations..."
php artisan migrate --path=app/Modules/DentistManagement/Infrastructure/Persistence/Migrations "$@"

echo "Running ProductionManagement module migrations..."
php artisan migrate --path=app/Modules/ProductionManagement/Infrastructure/Persistence/Migrations "$@"

echo "Running CaseManagement module migrations..."
php artisan migrate --path=app/Modules/CaseManagement/Infrastructure/Persistence/Migrations "$@"

# echo "Running CaseManagement module migrations..."
# php artisan migrate --path=app/Modules/CaseManagement/Infrastructure/Persistence/Migrations "$@"

echo "All migrations completed."
