package controllers;

import entities.User;
import javafx.collections.FXCollections;
import javafx.fxml.FXML;
import javafx.scene.control.*;
import javafx.stage.Stage;
import services.UserService;

import java.sql.Timestamp;

public class UserFormController {

    @FXML private Label lblTitle;
    @FXML private TextField tfEmail;
    @FXML private TextField tfUsername;
    @FXML private PasswordField pfPassword;
    @FXML private ComboBox<String> cbRoleType;
    @FXML private ComboBox<String> cbStatus;
    @FXML private TextArea taBio;
    @FXML private TextField tfFavoriteGame;
    @FXML private Label lblMessage;
    @FXML private Button btnSave;

    private final UserService userService = new UserService();

    private String mode;
    private User currentUser;
    private UserController parentController;

    @FXML
    public void initialize() {
        cbRoleType.setItems(FXCollections.observableArrayList(
                "PLAYER", "CAPTAIN", "ADMIN"
        ));

        cbStatus.setItems(FXCollections.observableArrayList(
                "ACTIVE", "SUSPENDED", "BANNED"
        ));
    }

    public void initData(String mode, User user, UserController parentController) {
        this.mode = mode;
        this.currentUser = user;
        this.parentController = parentController;

        lblMessage.setText("");

        if ("ADD".equalsIgnoreCase(mode)) {
            lblTitle.setText("➕ Ajouter un utilisateur");
            btnSave.setText("Ajouter");

            cbRoleType.setValue("PLAYER");
            cbStatus.setValue("ACTIVE");
        }

        else if ("EDIT".equalsIgnoreCase(mode)) {
            lblTitle.setText("✏ Modifier un utilisateur");
            btnSave.setText("Modifier");

            if (user != null) {
                fillFields(user);
            }
        }

        else if ("VIEW".equalsIgnoreCase(mode)) {
            lblTitle.setText("👁 Consulter un utilisateur");
            btnSave.setVisible(false);

            if (user != null) {
                fillFields(user);
            }

            disableFields();
        }
    }

    private void fillFields(User user) {
        tfEmail.setText(safe(user.getEmail()));
        tfUsername.setText(safe(user.getUsername()));

        /*
         Important :
         On ne met jamais le password hashé dans le champ.
         Si le champ reste vide en modification, on garde l'ancien password.
        */
        pfPassword.setText("");

        cbRoleType.setValue(safe(user.getRoleType()));
        cbStatus.setValue(safe(user.getStatus()));
        taBio.setText(safe(user.getBio()));
        tfFavoriteGame.setText(safe(user.getFavoriteGame()));
    }

    private void disableFields() {
        tfEmail.setDisable(true);
        tfUsername.setDisable(true);
        pfPassword.setDisable(true);
        cbRoleType.setDisable(true);
        cbStatus.setDisable(true);
        taBio.setDisable(true);
        tfFavoriteGame.setDisable(true);
    }

    @FXML
    public void saveUser() {
        try {
            lblMessage.setText("");

            String email = tfEmail.getText() == null ? "" : tfEmail.getText().trim();
            String username = tfUsername.getText() == null ? "" : tfUsername.getText().trim();
            String password = pfPassword.getText() == null ? "" : pfPassword.getText().trim();
            String role = cbRoleType.getValue();
            String status = cbStatus.getValue();
            String bio = taBio.getText() == null ? "" : taBio.getText().trim();
            String favoriteGame = tfFavoriteGame.getText() == null ? "" : tfFavoriteGame.getText().trim();

            if (!validateFields(email, username, role, status)) {
                return;
            }

            if ("ADD".equalsIgnoreCase(mode)) {
                addUser(email, username, password, role, status, bio, favoriteGame);
            }

            else if ("EDIT".equalsIgnoreCase(mode)) {
                editUser(email, username, password, role, status, bio, favoriteGame);
            }

        } catch (Exception e) {
            showAlert("Erreur", e.getMessage(), Alert.AlertType.ERROR);
            e.printStackTrace();
        }
    }

    private void addUser(
            String email,
            String username,
            String password,
            String role,
            String status,
            String bio,
            String favoriteGame
    ) throws Exception {

        if (password.isEmpty()) {
            showMessage("Mot de passe obligatoire");
            return;
        }

        if (password.length() < 4) {
            showMessage("Mot de passe minimum 4 caractères");
            return;
        }

        if (userService.emailExiste(email)) {
            showMessage("Email déjà utilisé");
            return;
        }

        if (userService.usernameExiste(username)) {
            showMessage("Username déjà utilisé");
            return;
        }

        User user = new User(
                email,
                password,
                username,
                role,
                status,
                bio,
                favoriteGame,
                new Timestamp(System.currentTimeMillis())
        );

        userService.ajouter(user);

        showAlert("Succès", "Utilisateur ajouté avec succès", Alert.AlertType.INFORMATION);
        refreshAndClose();
    }

    private void editUser(
            String email,
            String username,
            String password,
            String role,
            String status,
            String bio,
            String favoriteGame
    ) throws Exception {

        if (currentUser == null) {
            showMessage("Aucun utilisateur sélectionné");
            return;
        }

        if (!email.equalsIgnoreCase(currentUser.getEmail()) && userService.emailExiste(email)) {
            showMessage("Email déjà utilisé");
            return;
        }

        if (!username.equalsIgnoreCase(currentUser.getUsername()) && userService.usernameExiste(username)) {
            showMessage("Username déjà utilisé");
            return;
        }

        currentUser.setEmail(email);
        currentUser.setUsername(username);
        currentUser.setRoleType(role);
        currentUser.setStatus(status);
        currentUser.setBio(bio);
        currentUser.setFavoriteGame(favoriteGame);

        /*
         Si password vide : garder l'ancien password.
         Si password rempli : UserService.modifier() va hasher avec hashIfNeeded().
        */
        if (!password.isEmpty()) {
            if (password.length() < 4) {
                showMessage("Mot de passe minimum 4 caractères");
                return;
            }

            currentUser.setPassword(password);
        }

        userService.modifier(currentUser);

        showAlert("Succès", "Utilisateur modifié avec succès", Alert.AlertType.INFORMATION);
        refreshAndClose();
    }

    private boolean validateFields(String email, String username, String role, String status) {
        if (email.isEmpty()) {
            showMessage("Email obligatoire");
            return false;
        }

        if (!email.contains("@")) {
            showMessage("Format email invalide");
            return false;
        }

        if (username.isEmpty()) {
            showMessage("Username obligatoire");
            return false;
        }

        if (username.length() < 3) {
            showMessage("Username trop court");
            return false;
        }

        if (role == null || role.isBlank()) {
            showMessage("Veuillez sélectionner un rôle");
            return false;
        }

        if (status == null || status.isBlank()) {
            showMessage("Veuillez sélectionner un status");
            return false;
        }

        return true;
    }

    private void refreshAndClose() {
        if (parentController != null) {
            parentController.refreshAfterForm();
        }

        closeWindow();
    }

    @FXML
    public void closeWindow() {
        Stage stage = (Stage) tfEmail.getScene().getWindow();
        stage.close();
    }

    private void showMessage(String msg) {
        lblMessage.setText(msg);
    }

    private String safe(String value) {
        return value == null ? "" : value;
    }

    private void showAlert(String title, String message, Alert.AlertType type) {
        Alert alert = new Alert(type);
        alert.setTitle(title);
        alert.setHeaderText(null);
        alert.setContentText(message);
        alert.showAndWait();
    }
}