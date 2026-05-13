package controllers;

import javafx.fxml.FXML;
import javafx.fxml.FXMLLoader;
import javafx.scene.Parent;
import javafx.scene.Scene;
import javafx.scene.control.Alert;
import javafx.scene.control.Label;
import javafx.scene.layout.FlowPane;
import javafx.scene.layout.VBox;
import javafx.stage.Stage;
import entities.*;
import services.PlayerService;
import services.ProductService;
import utils.SessionManager;
import java.io.IOException;
import java.util.List;

/**
 * Contrôleur pour le tableau de bord
 */
public class DashboardController {

    // ==================== SERVICES ====================
    private final ProductService productService = new ProductService();
    private final PlayerService playerService = new PlayerService();

    // ==================== COMPOSANTS FXML ====================
    @FXML
    private Label totalProductsLabel;

    @FXML
    private Label totalSkinsLabel;

    @FXML
    private Label totalMerchLabel;

    @FXML
    private FlowPane recentProductsPane;

    // ==================== MÉTHODES D'INITIALISATION ====================

    /**
     * Initialise le contrôleur après le chargement du FXML
     */
    @FXML
    public void initialize() {
        updateDashboard();
        loadRecentProducts();
    }

    // ==================== ACTIONS ====================

    /**
     * Affiche la vue de tous les produits
     */
    @FXML
    public void showAllProducts() {
        NavigationController.showAllProducts();
    }

    /**
     * Affiche la vue des skins
     */
    @FXML
    public void showSkins() {
        NavigationController.showSkins();
    }

    /**
     * Affiche la vue des merch
     */
    @FXML
    public void showMerch() {
        NavigationController.showMerch();
    }

    /**
     * Affiche le formulaire d'ajout de produit
     */
    @FXML
    public void showAddProduct() {
        NavigationController.showAddProduct();
    }

    @FXML
    public void showCarte() {
        NavigationController.showCarte();
    }

    @FXML
    public void openPlayerProfileModule() {
        try {
            User user = SessionManager.getUser();
            if (user == null) {
                showError("Veuillez vous connecter pour accéder au profil joueur.");
                return;
            }
            Player player = playerService.getOrCreateByUser(user);
            if (player == null) {
                showError("Impossible de trouver ou créer le profil joueur.");
                return;
            }
            FXMLLoader loader = new FXMLLoader(getClass().getResource("/player_profile.fxml"));
            Parent root = loader.load();
            PlayerProfileController controller = loader.getController();
            controller.initWithPlayer(player);
            Stage stage = new Stage();
            stage.setTitle("ArenaMind - Profil joueur");
            stage.setScene(new Scene(root, 1280, 800));
            stage.initOwner(getOwnerStage());
            stage.setResizable(true);
            stage.centerOnScreen();
            stage.show();
        } catch (Exception e) {
            e.printStackTrace();
            showError("Erreur lors de l’ouverture du profil : " + e.getMessage());
        }
    }

    /** Ouvre le module tournois dans une nouvelle fenêtre. */
    @FXML
    public void openTournamentsModule() {
        try {
            User user = SessionManager.getUser();
            if (user == null) {
                showError("Veuillez vous connecter pour accéder aux tournois.");
                return;
            }
            FXMLLoader loader = new FXMLLoader(getClass().getResource("/Tournoi.fxml"));
            Parent root = loader.load();
            Stage stage = new Stage();
            stage.setTitle("Tournois - ArenaMind");
            stage.setScene(new Scene(root, 1280, 800));
            stage.initOwner(getOwnerStage());
            stage.setResizable(true);
            stage.centerOnScreen();
            stage.show();
        } catch (Exception e) {
            e.printStackTrace();
            showError("Erreur lors de l’ouverture des tournois : " + e.getMessage());
        }
    }

    /** Ouvre le module matchs (vue principale des matchs). */
    @FXML
    public void openGamesModule() {
        try {
            User user = SessionManager.getUser();
            if (user == null) {
                showError("Veuillez vous connecter pour accéder aux matchs.");
                return;
            }
            FXMLLoader loader = new FXMLLoader(getClass().getResource("/Match.fxml"));
            Parent root = loader.load();
            Stage stage = new Stage();
            stage.setTitle("Matchs - ArenaMind");
            stage.setScene(new Scene(root, 1280, 800));
            stage.initOwner(getOwnerStage());
            stage.setResizable(true);
            stage.centerOnScreen();
            stage.show();
        } catch (Exception e) {
            e.printStackTrace();
            showError("Erreur lors de l’ouverture des matchs : " + e.getMessage());
        }
    }

    /** Ouvre le module équipes (rejoindre une équipe). */
    @FXML
    public void openTeamsModule() {
        try {
            User user = SessionManager.getUser();
            if (user == null) {
                showError("Veuillez vous connecter pour accéder aux équipes.");
                return;
            }
            Player player = playerService.getOrCreateByUser(user);
            if (player == null) {
                showError("Impossible de trouver ou créer le profil joueur.");
                return;
            }
            FXMLLoader loader = new FXMLLoader(getClass().getResource("/available_teams.fxml"));
            Parent root = loader.load();
            AvailableTeamsController controller = loader.getController();
            controller.initWithPlayer(player);
            Stage stage = new Stage();
            stage.setTitle("Équipes - ArenaMind");
            stage.setScene(new Scene(root, 1280, 800));
            stage.initOwner(getOwnerStage());
            stage.setResizable(true);
            stage.centerOnScreen();
            stage.show();
        } catch (Exception e) {
            e.printStackTrace();
            showError("Erreur lors de l’ouverture des équipes : " + e.getMessage());
        }
    }

    private Stage getOwnerStage() {
        if (totalProductsLabel != null && totalProductsLabel.getScene() != null) {
            return (Stage) totalProductsLabel.getScene().getWindow();
        }
        if (totalSkinsLabel != null && totalSkinsLabel.getScene() != null) {
            return (Stage) totalSkinsLabel.getScene().getWindow();
        }
        if (totalMerchLabel != null && totalMerchLabel.getScene() != null) {
            return (Stage) totalMerchLabel.getScene().getWindow();
        }
        return null;
    }

    private void showError(String message) {
        Alert alert = new Alert(Alert.AlertType.ERROR);
        alert.setTitle("Erreur");
        alert.setHeaderText(null);
        alert.setContentText(message);
        alert.showAndWait();
    }

    /**
     * Rafraîchit le dashboard
     */
    @FXML
    public void refreshDashboard() {
        updateDashboard();
        loadRecentProducts();
    }

    // ==================== MÉTHODES UTILITAIRES ====================

    /**
     * Met à jour les statistiques du dashboard
     */
    private void updateDashboard() {
        try {
            List<Product> allProducts = productService.getAll();
            List<Product> skins = productService.getByType("skin");
            List<Product> merch = productService.getByType("merch");

            if (totalProductsLabel != null) {
                totalProductsLabel.setText(String.valueOf(allProducts.size()));
            }
            if (totalSkinsLabel != null) {
                totalSkinsLabel.setText(String.valueOf(skins.size()));
            }
            if (totalMerchLabel != null) {
                totalMerchLabel.setText(String.valueOf(merch.size()));
            }

        } catch (Exception e) {
            System.err.println("Error updating dashboard: " + e.getMessage());
            if (totalProductsLabel != null) totalProductsLabel.setText("Error");
            if (totalSkinsLabel != null) totalSkinsLabel.setText("Error");
            if (totalMerchLabel != null) totalMerchLabel.setText("Error");
        }
    }

    /**
     * Charge les produits récents
     */
    private void loadRecentProducts() {
        if (recentProductsPane == null) return;

        try {
            recentProductsPane.getChildren().clear();

            List<Product> allProducts = productService.getAll();
            int recentCount = Math.min(allProducts.size(), 6); // Afficher max 6 produits récents

            for (int i = allProducts.size() - recentCount; i < allProducts.size(); i++) {
                Product product = allProducts.get(i);
                VBox productCard = createProductCard(product);
                recentProductsPane.getChildren().add(productCard);
            }

        } catch (Exception e) {
            System.err.println("Error loading recent products: " + e.getMessage());
        }
    }

    /**
     * Crée une carte produit pour l'affichage
     */
    private VBox createProductCard(Product product) {
        VBox card = new VBox(10);
        card.getStyleClass().add("product-card");
        card.setPrefWidth(200);

        // Nom du produit
        Label nameLabel = new Label(product.getName());
        nameLabel.getStyleClass().add("product-title");

        // Prix
        Label priceLabel = new Label(product.getPrice() + " TND");
        priceLabel.getStyleClass().add("product-price");

        // Statut du stock
        Label stockLabel = new Label(product.getStockStatus());
        stockLabel.getStyleClass().add("product-stock");

        // Appliquer le style de couleur selon le statut
        if (product.getStock() == 0) {
            stockLabel.getStyleClass().add("stock-out");
        } else if (product.getStock() < 5) {
            stockLabel.getStyleClass().add("stock-low");
        } else {
            stockLabel.getStyleClass().add("stock-available");
        }

        // Type
        Label typeLabel = new Label(product.getType().toUpperCase());
        typeLabel.setStyle("-fx-font-size: 10px; -fx-text-fill: #7F8C8D;");

        card.getChildren().addAll(nameLabel, priceLabel, stockLabel, typeLabel);
        return card;
    }

    /**
     * Navigue vers une vue spécifique
     */
    private void navigateToView(String fxmlPath) {
        try {
            // Obtenir le contrôleur principal
            FXMLLoader mainLoader = new FXMLLoader(getClass().getResource("/MainLayout.fxml"));
            mainLoader.load();
            MainController mainController = mainLoader.getController();

            // Utiliser la méthode de navigation du contrôleur principal
            if (mainController != null) {
                if (fxmlPath.contains("SkinsView")) {
                    mainController.showSkins();
                } else if (fxmlPath.contains("MerchView")) {
                    mainController.showMerch();
                } else if (fxmlPath.contains("ProductForm")) {
                    mainController.showAddProduct();
                } else if (fxmlPath.contains("AllProductsView")) {
                    mainController.showAllProducts();
                }
            }

        } catch (IOException e) {
            System.err.println("Error navigating to view: " + e.getMessage());
        }
    }

    @FXML
    public void goBackHome() {
        try {
            // Charger le player_home.fxml
            FXMLLoader loader = new FXMLLoader(getClass().getResource("/player_home.fxml"));
            Parent root = loader.load();

            Stage stage = getOwnerStage();
            if (stage == null) {
                showError("Impossible de déterminer la fenêtre courante.");
                return;
            }

            stage.setScene(new Scene(root, 1280, 800));
            stage.setTitle("ArenaMind - Player Home");
            stage.show();

            System.out.println("Navigation vers Player Home réussie");

        } catch (Exception e) {
            e.printStackTrace();
            System.err.println("Erreur lors du retour au Player Home : " + e.getMessage());
            showError("Erreur lors du retour à l’accueil : " + e.getMessage());
        }
    }
}