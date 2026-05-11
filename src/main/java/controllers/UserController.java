package controllers;

import entities.User;
import javafx.collections.FXCollections;
import javafx.collections.ObservableList;
import javafx.fxml.FXML;
import javafx.fxml.FXMLLoader;
import javafx.scene.Parent;
import javafx.scene.Scene;
import javafx.scene.control.*;
import javafx.scene.input.MouseButton;
import javafx.scene.layout.HBox;
import javafx.scene.layout.VBox;
import javafx.stage.Modality;
import javafx.stage.Stage;
import services.UserService;
import utils.SessionManager;

public class UserController {

    @FXML
    private TextField tfRecherche;

    @FXML
    private ListView<User> listUsers;

    @FXML
    private Label lblUsername;

    @FXML
    private Label lblEmail;

    @FXML
    private Label lblRoleStatus;

    @FXML
    private Label lblFavoriteGame;

    private final UserService userService = new UserService();
    private final ObservableList<User> userList = FXCollections.observableArrayList();

    @FXML
    public void initialize() {
        configListView();
        actualiser();

        listUsers.getSelectionModel().selectedItemProperty().addListener((obs, oldUser, newUser) -> {
            if (newUser != null) {
                afficherDetails(newUser);
            } else {
                clearDetails();
            }
        });

        // Double clic sur un utilisateur => fenêtre consultation
        listUsers.setOnMouseClicked(event -> {
            if (event.getButton() == MouseButton.PRIMARY && event.getClickCount() == 2) {
                User selected = listUsers.getSelectionModel().getSelectedItem();

                if (selected != null) {
                    ouvrirFenetreConsultation(selected);
                }
            }
        });
    }

    private void configListView() {
        listUsers.setCellFactory(param -> new ListCell<>() {
            @Override
            protected void updateItem(User user, boolean empty) {
                super.updateItem(user, empty);

                if (empty || user == null) {
                    setText(null);
                    setGraphic(null);
                    return;
                }

                Label username = new Label("👤 " + safe(user.getUsername()));
                username.setStyle("-fx-text-fill: white; -fx-font-size: 16px; -fx-font-weight: bold;");

                Label email = new Label("📧 " + safe(user.getEmail()));
                email.setStyle("-fx-text-fill: #cbd5e1; -fx-font-size: 13px;");

                Label info = new Label(
                        "🎮 " + safe(user.getRoleType()) +
                                " | " + getStatusIcon(user.getStatus()) + " " + safe(user.getStatus()) +
                                " | " + safe(user.getFavoriteGame())
                );
                info.setStyle("-fx-text-fill: #94a3b8; -fx-font-size: 12px;");

                VBox box = new VBox(5, username, email, info);
                box.setStyle(
                        "-fx-background-color: #111827;" +
                                "-fx-padding: 12;" +
                                "-fx-background-radius: 10;" +
                                "-fx-border-color: #1f2937;" +
                                "-fx-border-radius: 10;"
                );

                setText(null);
                setGraphic(box);
            }
        });
    }

    private void afficherDetails(User user) {
        lblUsername.setText(safe(user.getUsername()));
        lblEmail.setText(safe(user.getEmail()));
        lblRoleStatus.setText(safe(user.getRoleType()) + " / " + safe(user.getStatus()));
        lblFavoriteGame.setText(user.getFavoriteGame() == null || user.getFavoriteGame().isEmpty()
                ? "-"
                : user.getFavoriteGame());
    }

    private void clearDetails() {
        lblUsername.setText("Aucun utilisateur sélectionné");
        lblEmail.setText("-");
        lblRoleStatus.setText("-");
        lblFavoriteGame.setText("-");
    }

    @FXML
    public void actualiser() {
        try {
            userList.setAll(userService.afficher());
            listUsers.setItems(userList);
            clearDetails();
            listUsers.getSelectionModel().clearSelection();

        } catch (Exception e) {
            showAlert("Erreur", e.getMessage(), Alert.AlertType.ERROR);
        }
    }

    @FXML
    public void rechercherUser() {
        try {
            String keyword = tfRecherche.getText() == null ? "" : tfRecherche.getText().trim();

            if (keyword.isEmpty()) {
                actualiser();
                return;
            }

            userList.setAll(userService.rechercherParUsername(keyword));
            listUsers.setItems(userList);
            clearDetails();
            listUsers.getSelectionModel().clearSelection();

        } catch (Exception e) {
            showAlert("Erreur", e.getMessage(), Alert.AlertType.ERROR);
        }
    }

    @FXML
    public void ouvrirAjout() {
        ouvrirFormulaire("ADD", null);
    }

    @FXML
    public void ouvrirModification() {
        User selected = listUsers.getSelectionModel().getSelectedItem();

        if (selected == null) {
            showAlert("Erreur", "Sélectionnez un utilisateur", Alert.AlertType.ERROR);
            return;
        }

        ouvrirFormulaire("EDIT", selected);
    }

    @FXML
    public void ouvrirConsultation() {
        User selected = listUsers.getSelectionModel().getSelectedItem();

        if (selected == null) {
            showAlert("Erreur", "Sélectionnez un utilisateur", Alert.AlertType.ERROR);
            return;
        }

        ouvrirFenetreConsultation(selected);
    }

    @FXML
    public void supprimerUser() {
        try {
            User selected = listUsers.getSelectionModel().getSelectedItem();

            if (selected == null) {
                showAlert("Erreur", "Sélectionnez un utilisateur", Alert.AlertType.ERROR);
                return;
            }

            supprimerUtilisateur(selected, null);

        } catch (Exception e) {
            showAlert("Erreur", e.getMessage(), Alert.AlertType.ERROR);
        }
    }

    private void ouvrirFenetreConsultation(User user) {
        try {
            Stage stage = new Stage();
            stage.setTitle("Détails utilisateur");

            Label title = new Label("👤 User Details");
            title.setStyle("-fx-text-fill: white; -fx-font-size: 24px; -fx-font-weight: bold;");

            Label username = createDetailLabel("Username : " + safe(user.getUsername()), true);
            Label email = createDetailLabel("Email : " + safe(user.getEmail()), false);
            Label role = createDetailLabel("Role : " + safe(user.getRoleType()), false);
            Label status = createDetailLabel("Status : " + getStatusIcon(user.getStatus()) + " " + safe(user.getStatus()), false);
            Label favoriteGame = createDetailLabel("Favorite Game : " + safe(user.getFavoriteGame()), false);
            Label bio = createDetailLabel("Bio : " + safe(user.getBio()), false);

            Button btnModifier = new Button("Modifier");
            btnModifier.setStyle(
                    "-fx-background-color: #3b82f6;" +
                            "-fx-text-fill: white;" +
                            "-fx-font-weight: bold;" +
                            "-fx-background-radius: 12;" +
                            "-fx-padding: 10 22;"
            );

            Button btnSupprimer = new Button("Supprimer");
            btnSupprimer.setStyle(
                    "-fx-background-color: #ef4444;" +
                            "-fx-text-fill: white;" +
                            "-fx-font-weight: bold;" +
                            "-fx-background-radius: 12;" +
                            "-fx-padding: 10 22;"
            );

            Button btnClose = new Button("Fermer");
            btnClose.setStyle(
                    "-fx-background-color: #475569;" +
                            "-fx-text-fill: white;" +
                            "-fx-font-weight: bold;" +
                            "-fx-background-radius: 12;" +
                            "-fx-padding: 10 22;"
            );

            btnModifier.setOnAction(e -> {
                stage.close();
                ouvrirFormulaire("EDIT", user);
            });

            btnSupprimer.setOnAction(e -> supprimerUtilisateur(user, stage));

            btnClose.setOnAction(e -> stage.close());

            HBox buttons = new HBox(12, btnModifier, btnSupprimer, btnClose);
            buttons.setStyle("-fx-alignment: center;");

            VBox root = new VBox(14);
            root.getChildren().addAll(
                    title,
                    new Separator(),
                    username,
                    email,
                    role,
                    status,
                    favoriteGame,
                    bio,
                    new Separator(),
                    buttons
            );

            root.setStyle(
                    "-fx-background-color: #0f172a;" +
                            "-fx-padding: 26;" +
                            "-fx-background-radius: 18;" +
                            "-fx-border-color: #334155;" +
                            "-fx-border-radius: 18;"
            );

            Scene scene = new Scene(root, 480, 440);
            stage.setScene(scene);
            stage.initModality(Modality.APPLICATION_MODAL);
            stage.showAndWait();

        } catch (Exception e) {
            showAlert("Erreur", e.getMessage(), Alert.AlertType.ERROR);
            e.printStackTrace();
        }
    }

    private Label createDetailLabel(String text, boolean strong) {
        Label label = new Label(text);
        label.setWrapText(true);

        if (strong) {
            label.setStyle("-fx-text-fill: white; -fx-font-size: 16px; -fx-font-weight: bold;");
        } else {
            label.setStyle("-fx-text-fill: #cbd5e1; -fx-font-size: 15px;");
        }

        return label;
    }

    private void supprimerUtilisateur(User user, Stage stageToClose) {
        try {
            Alert confirm = new Alert(Alert.AlertType.CONFIRMATION);
            confirm.setTitle("Confirmation");
            confirm.setHeaderText(null);
            confirm.setContentText("Voulez-vous supprimer " + user.getUsername() + " ?");

            if (confirm.showAndWait().orElse(ButtonType.CANCEL) == ButtonType.OK) {
                userService.supprimer(user.getId());

                if (stageToClose != null) {
                    stageToClose.close();
                }

                actualiser();

                showAlert(
                        "Succès",
                        "Utilisateur supprimé avec succès.",
                        Alert.AlertType.INFORMATION
                );
            }

        } catch (Exception e) {
            showAlert("Erreur", e.getMessage(), Alert.AlertType.ERROR);
            e.printStackTrace();
        }
    }

    private void ouvrirFormulaire(String mode, User user) {
        try {
            FXMLLoader loader = new FXMLLoader(getClass().getResource("/user_form.fxml"));
            Parent root = loader.load();

            UserFormController controller = loader.getController();
            controller.initData(mode, user, this);

            Stage stage = new Stage();
            stage.setTitle("User Form");
            stage.setScene(new Scene(root));
            stage.initModality(Modality.APPLICATION_MODAL);
            stage.showAndWait();

        } catch (Exception e) {
            showAlert("Erreur", e.getMessage(), Alert.AlertType.ERROR);
            e.printStackTrace();
        }
    }

    public void refreshAfterForm() {
        actualiser();
    }

    @FXML
    public void logout() {
        try {
            SessionManager.logout();

            Parent root = FXMLLoader.load(getClass().getResource("/login.fxml"));

            Stage stage = (Stage) listUsers.getScene().getWindow();
            stage.setScene(new Scene(root));
            stage.setTitle("Login");
            stage.show();

        } catch (Exception e) {
            showAlert("Erreur", e.getMessage(), Alert.AlertType.ERROR);
            e.printStackTrace();
        }
    }

    private String getStatusIcon(String status) {
        if (status == null) {
            return "⚪";
        }

        return switch (status.toUpperCase()) {
            case "ACTIVE" -> "🟢";
            case "SUSPENDED" -> "🟠";
            case "BANNED" -> "🔴";
            default -> "⚪";
        };
    }

    private String safe(String value) {
        return value == null || value.isBlank() ? "-" : value;
    }

    private void showAlert(String title, String message, Alert.AlertType type) {
        Alert alert = new Alert(type);
        alert.setTitle(title);
        alert.setHeaderText(null);
        alert.setContentText(message);
        alert.showAndWait();
    }
}