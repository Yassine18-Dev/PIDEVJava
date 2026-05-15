# 🎮 ArenaMind - Plateforme de Gestion Esport

> Application JavaFX pour la gestion d’équipes, tournois, matchs, produits, posts, système de fidélité, paiement Stripe, prédictions et bien plus.

---

## 📚 Table des matières

1. [Architecture du projet](#architecture-du-projet)
2. [Structure du projet](#structure-du-projet)
3. [Fonctionnalités](#fonctionnalités)
4. [Utilisation](#utilisation)
5. [Architecture technique](#architecture-technique)
6. [Architecture MVC correspondante](#architecture-mvc-correspondante)

---

## 🏗 Architecture du projet

Le projet suit une architecture en couches (multi-layers) respectant le pattern **MVC** (Modèle - Vue - Contrôleur) :

- **Entities** : Modèles de données (POJOs)
- **Interfaces** : Contrats des services (couche métier)
- **Services** : Implémentation de la logique métier + accès données
- **Controllers** : Gestion des événements UI et interaction services/vues
- **Vues (FXML)** : Interface utilisateur déclarative
- **Utils** : Classes utilitaires (BDD, session, validation, etc.)
- **Tests** : Tests unitaires (services & utils)

---

## 📁 Structure du projet
pidevj/
├── .idea/ # Configuration IDE
├── avatars/ # Images avatars utilisateurs
├── entities/ # Anciens .class (compilés)
├── interfaces/ # Anciennes interfaces compilées
├── services/ # Anciens services compilés
├── src/
│ ├── main/
│ │ ├── java/
│ │ │ ├── app/ # Point d'entrée principal
│ │ │ ├── components/ # Composants graphiques personnalisés
│ │ │ ├── controllers/ # Contrôleurs JavaFX (logique UI)
│ │ │ ├── entities/ # Classes métier (Modèle)
│ │ │ ├── interfaces/ # Interfaces services
│ │ │ ├── services/ # Services métier + DAO
│ │ │ ├── tests/ # Tests de validation
│ │ │ └── utils/ # Utilitaires (DB, session, etc.)
│ │ └── resources/ # FXML, CSS, HTML, config
│ └── test/ # Tests unitaires
├── target/ # Compilation
├── uploads/ # Images uploadées
├── validation/ # Classes de validation
├── pom.xml # Maven
├── .gitignore
└── README.md



---

## ⚙️ Fonctionnalités

### 👤 Utilisateurs
- Inscription / Connexion (avec confirmation email)
- Mot de passe oublié
- Gestion de profil et avatar
- Session utilisateur

### 🏆 Tournois
- CRUD complet des tournois
- Consultation et filtrage

### ⚽ Matchs
- CRUD matchs
- Prédiction de résultats (IA / stats)

### 🛍 Produits & Merch
- CRUD produits (skins, merch)
- Upload images vers Cloudinary
- Analyse automatique par IA (Gemini / ImageAnalysis)
- Conversion devises

### 💳 Paiement
- Paiement Stripe intégré
- Système de codes promo

### 💎 Fidélité
- Compte fidélité
- Transactions et niveaux (tiers)

### 📝 Posts & Commentaires
- Ajouter / afficher posts
- Commentaires et likes

### 👥 Équipes & Invitations
- Gestion équipes
- Envoi / acceptation invitations
- Demandes d’intégration

### 🧠 IA & Services externes
- Prédiction matchs
- Analyse produits par IA
- Notification Discord
- Captcha Google
- Email (SMTP)
- Radar chart / spider chart

### 🗺 Autres
- Carte interactive (CarteView)
- Support (tickets + catégories)

---

## 🚀 Utilisation

### Prérequis
- JDK 17+
- Maven
- MySQL
- Compte Stripe (test)
- Clés API (Cloudinary, Gemini, Discord, etc.)

### Installation

```bash
git clone https://github.com/votre-repo/pidevj.git
cd pidevj
mvn clean install
mvn javafx:run

┌─────────────────────────────────────────────────────────┐
│                         VIEW                             │
│  (FXML : login.fxml, dashboard.fxml, produits, etc.)     │
└─────────────────────────────────────────────────────────┘
                            ▲
                            │ événements
┌─────────────────────────────────────────────────────────┐
│                      CONTROLLER                          │
│  (LoginController, DashboardController, ProductController)│
│      - Gère les actions UI                               │
│      - Appelle les services                              │
│      - Met à jour les vues                               │
└─────────────────────────────────────────────────────────┘
                            ▼
┌─────────────────────────────────────────────────────────┐
│                      SERVICE (METIER)                    │
│  (UserService, ProductService, MatchService, ...)        │
│      - Logique métier                                    │
│      - Transactions                                      │
│      - Appels DAO                                        │
└─────────────────────────────────────────────────────────┘
                            ▼
┌─────────────────────────────────────────────────────────┐
│                       MODÈLE (DAO)                       │
│  (Implémente interfaces IxxxService)                     │
│      - Accès BDD direct                                  │
│      - Requêtes SQL                                      │
└─────────────────────────────────────────────────────────┘
