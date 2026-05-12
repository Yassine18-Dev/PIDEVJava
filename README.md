# 🎮 ArenaMind — Module Team/Player Symfony

> Application Symfony 6.4 alignée sur la BDD `javadb` du module Java.
> Module Team/Player uniquement (pas de shop, pas de tournoi).

---

## 📦 PRÉREQUIS

- **PHP 8.1+** (vérifier avec `php -v`)
- **Composer** (vérifier avec `composer -V`)
- **XAMPP** lancé (Apache + MySQL en vert)
- **BDD `javadb`** déjà existante (créée par ton Java)

---

## 🚀 INSTALLATION — 5 ÉTAPES

### 1️⃣ Décompresser le ZIP

Extrais dans le dossier de ton choix (ex: `C:\xampp\htdocs\arenamind` ou ailleurs).

### 2️⃣ Compléter la BDD `javadb`

Ouvre **phpMyAdmin** → BDD `javadb` → onglet **SQL** → colle le contenu de :
```
database/javadb_symfony_compat_SAFE.sql
```
Clique **Exécuter**.

✅ Vérifie le résultat à la fin :
- `user = 15`
- `player = 15`
- `team = 2`
- `teams_with_owner = 2`
- `teams_with_slug = 2`

### 3️⃣ Installer les dépendances Symfony

Dans un terminal CMD/PowerShell, va dans le dossier du projet :
```bash
cd C:\chemin\vers\arenamind-symfony
composer install
```

⏳ Attends que ça finisse (1-3 min selon ta connexion).

### 4️⃣ Vérifier le `.env`

Le fichier `.env` est déjà configuré pour pointer sur `javadb` :
```env
DATABASE_URL="mysql://root:@127.0.0.1:3306/javadb?serverVersion=mariadb-10.4.32&charset=utf8mb4"
```

**Vérifie** que :
- XAMPP MySQL tourne bien sur port **3306**
- Username = `root`, password = vide

### 5️⃣ Lancer Symfony

```bash
php -S 127.0.0.1:8000 -t public
```

OU avec Symfony CLI :
```bash
symfony server:start
```

Ouvre **http://127.0.0.1:8000** → tu dois être redirigé vers `/login`.

---

## 🎯 TESTER LA SYNC BIDIRECTIONNELLE

### Connexion

Comptes de démo (tous avec password `1234`) :

| Email | Role | Équipe |
|---|---|---|
| `oke@arena.tn` | **CAPTAIN** | Team Alpha (LoL) |
| `valpro@arena.tn` | **CAPTAIN** | Team Beta (Valorant) |
| `pro@arena.tn` | PLAYER | - |
| `de1@arena.tn` | PLAYER | - |
| (et 11 autres) | PLAYER | - |

### Scénario Symfony → Java

1. Login `oke@arena.tn` / `1234`
2. Va sur `/my-team` → tu vois **Team Alpha**
3. Invite `DiamondElite1`
4. Lance ton Java → Switch User → DiamondElite1
5. ✅ L'invitation apparaît dans Invitations

### Scénario Java → Symfony

1. Sur Java : Accepter l'invitation
2. 🚀 Notif Discord (si webhook configuré)
3. Refresh Symfony `/my-team`
4. ✅ `DiamondElite1` est maintenant membre

---

## 📂 STRUCTURE DU PROJET

```
arenamind-symfony/
├── bin/console
├── config/
│   ├── bundles.php
│   ├── routes.yaml
│   ├── services.yaml
│   └── packages/
│       ├── doctrine.yaml
│       ├── framework.yaml
│       ├── security.yaml
│       ├── twig.yaml
│       ├── cache.yaml
│       └── routing.yaml
├── database/
│   └── javadb_symfony_compat_SAFE.sql
├── public/
│   ├── index.php
│   ├── .htaccess
│   └── css/arena.css
├── src/
│   ├── Kernel.php
│   ├── Controller/        (4 controllers)
│   ├── Entity/            (5 entités)
│   ├── Repository/        (5 repositories)
│   └── Service/           (3 services : Discord/DataDragon/Avatar)
├── templates/
│   ├── base.html.twig
│   ├── security/          (login + register)
│   ├── profile/           (index avec Spider Chart + edit + champions)
│   ├── team/              (list, show, new, edit, my_team)
│   └── invitation/        (list)
├── .env
├── .gitignore
├── composer.json
└── symfony.lock
```

---

## ❓ TROUBLESHOOTING

### Erreur "vendor/autoload.php not found"
```bash
composer install
```

### Erreur "An exception occurred while executing SELECT ... Unknown column"
Tu n'as pas exécuté le SQL. Va à l'étape 2.

### Erreur "Connection refused"
XAMPP MySQL pas démarré.

### Erreur "Unknown database 'javadb'"
La BDD n'existe pas. Vérifie dans phpMyAdmin.

### Symfony plante au lancement
```bash
php bin/console cache:clear
```

---

## 🎓 BON COURAGE !

Pour toute erreur, copie le message complet et demande de l'aide.
