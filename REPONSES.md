# Réponses TP6 – Projet Doctrine (PW)

Ce fichier rassemble les réponses aux questions posées au fur et à mesure du sujet du projet. J'ai utilisé l'IA pour le rendre lisible, mais les réponses ont été rédigées par moi-même.

## Partie 1

### 1.2 – Question 5
On ne peut pas stocker directement l'objet `Profil` en session : dans le cas où celui-ci est supprimé ou modifié, la session conserverait les anciennes données (obsolètes). De plus, on relit toujours le profil en base à chaque requête (via son `id`) pour être sûr d'avoir son état actuel et de vérifier qu'il existe toujours.

### 1.2 – Question 6
Une attaque CSRF exploite la session active de l'utilisateur. L'utilisation de la méthode `POST` combinée à un jeton CSRF permet de garantir que les données proviennent bien d'un formulaire légitime de notre application.

---

## Partie 2

### 2.1 – Question 2
Il s'agit d'un **objet** (instance de `Profil`) :
```php
private ?Profil $emetteur = null;
```

### 2.1 – Question 6
* `emetteur` et `destinataire` sont devenues deux colonnes dans la base de données : `emetteur_id` et `destinataire_id`.
* Les **clés étrangères** portent donc sur les colonnes `emetteur_id` et `destinataire_id`.
* L'**index unique** porte sur l'association de ces deux clés étrangères (`emetteur_id`, `destinataire_id`), afin d'empêcher les doublons dans un même sens (on peut envoyer un cœur dans un sens comme dans l'autre).
* Enfin, si un profil est définitivement supprimé, tous les cœurs qui lui sont associés (envoyés ou reçus) sont aussi automatiquement supprimés grâce à la contrainte `onDelete: 'CASCADE'`.

### 2.2 – Question 10
Doctrine prend la **clé primaire** de l'objet `Profil` (son `id`) et la compare avec les clés étrangères correspondantes en base (`emetteur_id` ou `destinataire_id`).

### 2.2 – Question 11
Si l'action passait en lien `GET`, on pourrait envoyer des cœurs directement depuis l'URL (y compris via une faille CSRF), à n'importe qui tant qu'on connaît le bon identifiant de la personne.

---

## Partie 3

### 3.1 – Question 3
* Le `c` représente le cœur que j'ai envoyé (`c.emetteur = :moi`), et le `r` le cœur réciproque, pour vérifier qu'il y ait bien un match entre les deux personnes.
* La condition est inversée sur `r` (`r.emetteur = c.destinataire AND r.destinataire = c.emetteur`) afin de vérifier que je suis bien le destinataire dans le cas du cœur inverse.

### 3.1 – Question 4
Il y a une requête SQL exécutée pour récupérer le profil courant, une pour chacune des trois rubriques (matchs, cœurs envoyés et cœurs reçus), puis des requêtes supplémentaires pour charger les objets `Profil` correspondants affichés dans les cartes.

### 3.2 – Question 8
Si on ne vérifie pas aussi l'émetteur côté serveur, un utilisateur malveillant pourrait modifier l'`id` dans l'URL de la requête `POST`, et ainsi supprimer ou manipuler des cœurs qui ne lui appartiennent pas à l'insu des autres utilisateurs.

---

## Partie 4

### 4 – Question 4
La liste des profils exclus n'est jamais vide car il y a toujours au moins l'identifiant du profil avec lequel je suis connecté dedans. C'est indispensable lorsqu'on utilise une clause SQL `NOT IN (:exclus)`, pour pouvoir chercher les profils qui ne sont pas dans la liste des exclus sans provoquer d'erreur SQL.

### 4 – Question 5
Il n'existe pas de colonne `age` en base de données : on doit utiliser une requête sur une colonne réelle de la table `profil`, en l'occurrence la colonne `date_naissance`. En revanche, dans Twig, quand on écrit `profil.age`, on appelle la méthode `getAge()` sur l'objet `Profil`, qui calcule l'âge dynamiquement.

### 4 – Question 7
Dans le menu **Découvrir**, quand on envoie un cœur à un autre profil, celui-ci est ajouté à la liste des exclus et disparaît donc du menu **Découvrir**.

---

## Partie 5

### 5.2 – Question 8
On peut utiliser `ligne.ville` même lorsque Twig reçoit des tableaux associatifs (via `getArrayResult()`) et non des objets Doctrine, car la notation à point est un raccourci unifié : Twig vérifie d'abord si `ligne` est un tableau possédant la clé `'ville'` (`$ligne['ville']`), avant de chercher une propriété publique ou un getter (`getVille()`) s'il s'agissait d'un objet.