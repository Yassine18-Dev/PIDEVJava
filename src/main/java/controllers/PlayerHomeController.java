package controllers;

import entities.Player;
import entities.User;
import javafx.fxml.FXML;
import javafx.fxml.FXMLLoader;
import javafx.scene.Parent;
import javafx.scene.Scene;
import javafx.scene.control.Alert;
import javafx.scene.control.Label;
import javafx.stage.Stage;
import services.PlayerService;
import utils.SessionManager;

public class PlayerHomeController {

    @FXML
    private Label lblCurrentUser;

    private final PlayerService playerService = new PlayerService();

    @FXML
    public void initialize() {
        User user = SessionManager.getUser();

        if (user != null) {
            lblCurrentUser.setText(
                    "Welcome " + user.getUsername()
                            + "\nEmail: " + user.getEmail()
                            + "\nRole: " + user.getRoleType()
            );
        }
    }

    @FXML
    public void openTeams() {
        try {
            User user = SessionManager.getUser();

            if (user == null) {
                System.out.println("Aucun utilisateur connecté");
                return;
            }

            Player player = playerService.getOrCreateByUser(user);

            if (player == null) {
                System.out.println("Aucun player trouvé avec email: " + user.getEmail());
                return;
            }

            FXMLLoader loader = new FXMLLoader(getClass().getResource("/available_teams.fxml"));
            Parent root = loader.load();

            AvailableTeamsController controller = loader.getController();
            controller.initWithPlayer(player);

            Stage stage = (Stage) lblCurrentUser.getScene().getWindow();
            stage.setScene(new Scene(root, 1280, 800));
            stage.setTitle("Teams");
            stage.show();

        } catch (Exception e) {
            e.printStackTrace();
        }
    }


    @FXML
    public void goToPlayerProfile() {
        try {
            User user = SessionManager.getUser();

            if (user == null) {
                showError("Aucun utilisateur connecté");
                return;
            }

            Player player = playerService.getOrCreateByUser(user);

            if (player == null) {
                showError("Impossible de trouver ou créer le profil player.");
                return;
            }

            FXMLLoader loader = new FXMLLoader(getClass().getResource("/player_profile.fxml"));
            Parent root = loader.load();

            PlayerProfileController controller = loader.getController();
            controller.initWithPlayer(player);

            Stage stage = (Stage) lblCurrentUser.getScene().getWindow();
            stage.setScene(new Scene(root, 1280, 800));
            stage.setTitle("ArenaMind - Player Profile");
            stage.show();

        } catch (Exception e) {
            e.printStackTrace();
            showError(e.getMessage());
        }
    }


    // ✅ NOUVELLE MÉTHODE : Redirection vers Tournois
    @FXML
    public void goToTournaments() {
        try {
            // Charger la vue des tournois
            FXMLLoader loader = new FXMLLoader(getClass().getResource("/Tournoi.fxml"));
            Parent root = loader.load();

            // Obtenir la scène actuelle
            Stage stage = (Stage) lblCurrentUser.getScene().getWindow();

            // Changer la scène
            stage.setScene(new Scene(root, 1280, 800));
            stage.setTitle("Tournois - ArenaMind");
            stage.show();

            System.out.println("Navigation vers Tournois réussie");

        } catch (Exception e) {
            e.printStackTrace();
            showError("Erreur lors du chargement de la page des tournois : " + e.getMessage());
        }
    }

    private void showError(String msg) {
        Alert alert = new Alert(Alert.AlertType.ERROR);
        alert.setTitle("Erreur");
        alert.setHeaderText(null);
        alert.setContentText(msg);
        alert.showAndWait();
    }
    @FXML
    public void goToShop() {
        try {
            System.out.println("🔍 goToShop appelé - Nouvelle fenêtre");
            
            // Vérifier si l'utilisateur est connecté
            User user = SessionManager.getUser();
            System.out.println("🔍 User session: " + (user != null ? user.getUsername() : "null"));

            if (user == null) {
                showError("Veuillez vous connecter pour accéder à la boutique");
                return;
            }

            // Charger la vraie vue de la boutique (MainLayout.fxml)
            System.out.println("🔍 Chargement de MainLayout.fxml (vrai shop)...");
            FXMLLoader loader = new FXMLLoader(getClass().getResource("/MainLayout.fxml"));
            System.out.println("🔍 Loader créé, resource: " + loader.getLocation());
            
            Parent root = loader.load();
            System.out.println("🔍 FXML chargé avec succès");

            // Créer une NOUVELLE fenêtre pour le shop
            Stage shopStage = new Stage();
            shopStage.setTitle("� Boutique - ArenaMind");
            shopStage.setScene(new Scene(root, 1280, 800));
            
            // Configurer la fenêtre
            shopStage.setResizable(true);
            shopStage.centerOnScreen();
            shopStage.show();

            System.out.println("🔍 NOUVELLE fenêtre de boutique ouverte avec succès");

        } catch (Exception e) {
            System.err.println("🔍 ERREUR dans goToShop: " + e.getMessage());
            e.printStackTrace();
            showError("Erreur lors du chargement de la boutique : " + e.getMessage());
        }
    }

    @FXML
    public void goToGames() {
        try {
            User user = SessionManager.getUser();
            if (user == null) {
                showError("Veuillez vous connecter pour accéder aux jeux");
                return;
            }

            FXMLLoader loader = new FXMLLoader(getClass().getResource("/jeux.fxml"));
            Parent root = loader.load();

            Stage stage = (Stage) lblCurrentUser.getScene().getWindow();
            stage.setScene(new Scene(root, 1280, 800));
            stage.setTitle("Jeux - ArenaMind");
            stage.show();

        } catch (Exception e) {
            e.printStackTrace();
            showError("Erreur lors du chargement des jeux : " + e.getMessage());
        }
    }

    @FXML
    public void goToNews() {
        try {
            User user = SessionManager.getUser();
            if (user == null) {
                showError("Veuillez vous connecter pour accéder aux actualités");
                return;
            }

            FXMLLoader loader = new FXMLLoader(getClass().getResource("/news.fxml"));
            Parent root = loader.load();

            Stage stage = (Stage) lblCurrentUser.getScene().getWindow();
            stage.setScene(new Scene(root, 1280, 800));
            stage.setTitle("Actualités - ArenaMind");
            stage.show();

        } catch (Exception e) {
            e.printStackTrace();
            showError("Erreur lors du chargement des actualités : " + e.getMessage());
        }
    }

    @FXML
    public void goToSupport() {
        try {
            User user = SessionManager.getUser();
            if (user == null) {
                showError("Veuillez vous connecter pour accéder au support");
                return;
            }

            FXMLLoader loader = new FXMLLoader(getClass().getResource("/support.fxml"));
            Parent root = loader.load();

            Stage stage = (Stage) lblCurrentUser.getScene().getWindow();
            stage.setScene(new Scene(root, 1280, 800));
            stage.setTitle("Support - ArenaMind");
            stage.show();

        } catch (Exception e) {
            e.printStackTrace();
            showError("Erreur lors du chargement du support : " + e.getMessage());
        }
    }

    @FXML
    public void goToPosts() {
        try {
            User user = SessionManager.getUser();
            if (user == null) {
                showError("Veuillez vous connecter pour accéder au blog");
                return;
            }

            FXMLLoader loader = new FXMLLoader(getClass().getResource("/AfficherPosts.fxml"));
            Parent root = loader.load();

            Stage stage = (Stage) lblCurrentUser.getScene().getWindow();
            stage.setScene(new Scene(root, 1280, 800));
            stage.setTitle("Blog - ArenaMind");
            stage.show();

        } catch (Exception e) {
            e.printStackTrace();
            showError("Erreur lors du chargement du blog : " + e.getMessage());
        }
    }

    @FXML
    public void logout() {
        try {
            SessionManager.logout();

            Parent root = FXMLLoader.load(getClass().getResource("/login.fxml"));

            Stage stage = (Stage) lblCurrentUser.getScene().getWindow();
            stage.setScene(new Scene(root));
            stage.setTitle("Login");
            stage.show();

        } catch (Exception e) {
            e.printStackTrace();
        }
    }
}