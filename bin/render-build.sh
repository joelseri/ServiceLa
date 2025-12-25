#!/usr/bin/env bash
# Script de build pour Render.com

set -o errexit

echo "🔧 Installation des dépendances Composer..."
composer install --no-dev --optimize-autoloader --no-interaction

echo "📦 Installation des dépendances NPM..."
npm install --production=false

echo "🎨 Compilation des assets..."
npm run build

echo "🗄️ Exécution des migrations..."
php bin/console doctrine:migrations:migrate --no-interaction --allow-no-migration

echo "🧹 Nettoyage du cache..."
php bin/console cache:clear --env=prod --no-warmup
php bin/console cache:warmup --env=prod

echo "✅ Build terminé avec succès!"
