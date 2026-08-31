#!/bin/bash
# Run all seeders: global + module-specific

set -e

echo "Running global seeders..."
php artisan db:seed --class=Database\\Seeders\\DatabaseSeeder "$@"

echo "Running PermissionsManagement module seeders..."
php artisan db:seed --class=App\\Modules\\PermissionsManagement\\Infrastructure\\Persistence\\Seeders\\PermissionsManagementSeeder "$@"

# PatientManagement module seeders (uncomment when seeder is created)
php artisan db:seed --class=App\\Modules\\PatientManagement\\Infrastructure\\Persistence\\Seeders\\PatientManagementSeeder "$@"

# CaseManagement module seeders (uncomment when seeder is created)
# php artisan db:seed --class=App\\Modules\\CaseManagement\\Infrastructure\\Persistence\\Seeders\\CaseManagementSeeder "$@"

echo "All seeders completed."
