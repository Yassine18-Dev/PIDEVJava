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
