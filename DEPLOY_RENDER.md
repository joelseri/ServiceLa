# Guide de déploiement sur Render.com

## Étapes pour déployer ServiceLà sur Render

### 1. Préparer le dépôt Git
```bash
git add .
git commit -m "Config Render.com"
git push
```

### 2. Créer un compte Render
- Va sur https://render.com
- Connecte-toi avec GitHub/GitLab/Bitbucket

### 3. Déployer via Blueprint (Automatique)
1. Dans le dashboard Render, clique sur **"New +"** → **"Blueprint"**
2. Connecte ton dépôt Git
3. Render détectera automatiquement `render.yaml` et créera :
   - Le service web PHP
   - La base PostgreSQL gratuite
   - Les variables d'environnement

### 4. Variables d'environnement supplémentaires (optionnelles)
Dans le dashboard du service web, ajoute si nécessaire :
- `MAILER_DSN` (si tu utilises l'email)
- Clés API tierces

### 5. Attendre le déploiement
- Le build prend 5-10 minutes
- Render exécute automatiquement `bin/render-build.sh`
- Les migrations se lancent automatiquement

### 6. Accéder au site
- URL fournie : `https://servicela-web.onrender.com`
- HTTPS automatique ✅

## Plan gratuit Render
- 750h/mois (suffisant pour un site actif 24/7)
- Le service s'endort après 15 min d'inactivité
- Réveil automatique à la première requête (délai ~30s)
- PostgreSQL 90 jours gratuit, puis $7/mois

## Commandes utiles
```bash
# Voir les logs
render logs -s servicela-web

# Redémarrer le service
render restart -s servicela-web
```

## Après déploiement
1. Crée un admin : `php bin/console app:create-admin`
2. Importe des données de test si besoin
3. Teste toutes les fonctionnalités

## Limitations plan gratuit
- Pas de domaine personnalisé (ou payant)
- Service en veille après inactivité
- 100 Go bandwidth/mois
