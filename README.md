# App Tuteur / Rencontres (TP Symfony & Doctrine)

Projet affinités.

## Lancement du projet

1. Démarrer le conteneur Docker
Dans le terminal, lancer la commande :

```bash
docker compose up -d.
```

3. Entrer dans le conteneur
Executer ensuite les commandes :

```bash
docker exec -it symfony_app bash
cd apptuteur
```

5. Configurer le fichier .env, lancer les migrations et charger les profils
Executer les commandes :
```bash
php bin/console doctrine:migrations:migrate
php bin/console app:charger-profils
```

Voici l'ensemble des routes disponibles pour ce projet : 
En executant la commande : 
```bash
php bin/console debug:router
```

```text
---------------------- ---------- -------- ------ ----------------------------
Name                   Method     Scheme   Host   Path
---------------------- ---------- -------- ------ ----------------------------
_preview_error         ANY        ANY      ANY    /_error/{code}.{_format}
coeur_envoyer          POST       ANY      ANY    /profils/{id}/coeur
coeur_mes_coeurs       GET        ANY      ANY    /mes-coeurs
coeur_retirer          POST       ANY      ANY    /coeurs/{id}/retirer
app_form_nouveau       GET        ANY      ANY    /tuteur/nouveau
app_form_enregistrer   POST       ANY      ANY    /tuteur/enregistrer
app_main_index         ANY        ANY      ANY    /index
bonjour                ANY        ANY      ANY    /bonjour/{nom}
profil_index           GET        ANY      ANY    /profils
profil_show            GET        ANY      ANY    /profils/{id}
profil_nouveau         GET|POST   ANY      ANY    /profils/nouveau
profil_modifier        GET|POST   ANY      ANY    /profils/{id}/modifier
profil_decouvrir       GET        ANY      ANY    /decouvrir
demo_connexion         GET        ANY      ANY    /demo/connexion
demo_choisir           POST       ANY      ANY    /demo/connexion/{id}
demo_deconnexion       POST       ANY      ANY    /demo/deconnexion
stats_index            GET        ANY      ANY    /statistiques
sujet_index            GET        ANY      ANY    /sujets
tuteur_index           GET        ANY      ANY    /tuteurs
tuteur_show            GET        ANY      ANY    /tuteurs/{id}
indexter               ANY        ANY      ANY    /calcul/{nombre}
---------------------- ---------- -------- ------ ----------------------------
```
