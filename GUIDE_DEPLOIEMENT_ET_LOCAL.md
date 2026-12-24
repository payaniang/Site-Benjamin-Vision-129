# Guide rapide — Benjamin Vision 129

## Publier les dernières modifications en ligne

Le projet est relié à Vercel : envoyer les changements sur la branche `main` déclenche normalement un nouveau déploiement.

1. Si des changements ont été envoyés depuis un autre ordinateur, ouvrez un terminal à la racine du projet et récupérez-les **avant** de modifier vos fichiers :

   ```powershell
   git pull origin main
   ```

   Faites cette étape seulement si votre dossier de travail n’a pas de modifications locales non enregistrées.
2. Ouvrez le dossier du projet dans VS Code et enregistrez vos modifications.
3. Dans le terminal à la racine du projet, vérifiez les changements :

   ```powershell
   git status
   ```

4. Lancez les tests Laravel depuis le dossier `backend` :

   ```powershell
   cd backend
   php artisan test
   cd ..
   ```

5. Ajoutez les fichiers voulus, puis vérifiez une nouvelle fois la liste avant de valider :

   ```powershell
   git add -A
   git status
   ```

   N’envoyez jamais de fichier `.env`, de mot de passe ou de jeton secret sur GitHub.

6. Créez un commit et envoyez-le sur GitHub :

   ```powershell
   git commit -m "Décrire les modifications"
   git push origin main
   ```

7. Dans le tableau de bord Vercel, ouvrez **Deployments** et attendez que le dernier déploiement soit marqué **Ready**. En cas d’échec, ouvrez ses journaux (**Build Logs**) pour voir l’erreur.
8. Vérifiez le site : [https://benjamin-vision-129.vercel.app](https://benjamin-vision-129.vercel.app).

### Si les modifications ajoutent une migration de base de données

Une migration est un nouveau fichier dans `backend/database/migrations`. Elle doit être appliquée à la base de production avec les paramètres de production, avant de déployer le code qui en dépend. Si `backend/.env.production` est déjà configuré de façon sécurisée, lancez depuis `backend` :

```powershell
php artisan migrate --force --env=production
```

La modification du suivi des événements ajoute `2026_12_24_000001_add_reports_to_event_phases.php`, qui ajoute les champs « compte rendu » et « constats ». Pour mettre à jour la base locale, placez-vous dans `backend` et lancez `php artisan migrate` avec le fichier `.env` local configuré. Cette migration est additive et ne supprime aucune donnée.

Si ce fichier n’existe pas, appliquez la migration depuis un environnement de production autorisé et configuré. Ne publiez jamais les identifiants de la base sur GitHub et n’exécutez jamais `migrate:fresh` en production : cette commande peut effacer les données.

Pour une modification qui ne change pas la base de données (texte, image, CSS ou JavaScript), il n’y a normalement pas de migration à lancer.

Les photos et vidéos de publication sont envoyées directement vers Vercel Blob en production. Le projet Vercel doit donc conserver son jeton secret du stockage public (`BLOB_PUBLIC_READ_WRITE_TOKEN`) dans ses variables d’environnement. Ne mettez jamais ce jeton dans GitHub.

## Lancer le site en local avec Laragon

### Première installation uniquement

1. Démarrez Laragon et son service MySQL.
2. Créez la base locale `benjamin_vision_129` dans phpMyAdmin si elle n’existe pas.
3. Ouvrez un terminal à la racine du projet.
4. Lancez l’installateur :

   ```powershell
   .\installateur.bat
   ```

   Il installe les dépendances, prépare `backend/.env` et initialise la base locale. Ne relancez pas cet installateur sur une installation existante : il régénère notamment la clé de l’application.

### À chaque démarrage habituel

1. Démarrez Laragon et vérifiez que MySQL fonctionne.
2. Depuis la racine du projet, lancez :

   ```powershell
   .\demarrer.bat
   ```

3. Ouvrez [http://127.0.0.1:8000](http://127.0.0.1:8000) dans votre navigateur.
4. Pour arrêter le serveur, revenez à la fenêtre du terminal et faites `Ctrl+C`.

Les réglages locaux sont dans `backend/.env`. Les fichiers `.env` contiennent des paramètres privés : gardez-les sur votre ordinateur et ne les ajoutez pas à Git.
