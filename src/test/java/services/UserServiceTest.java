package services;

import entities.User;
import org.junit.jupiter.api.Test;

import java.sql.Timestamp;

import static org.junit.jupiter.api.Assertions.*;

class UserServiceTest {

    private final UserService userService = new UserService();

    @Test
    void emailExiste_shouldReturnTrue_forExistingEmail() throws Exception {
        boolean exists = userService.emailExiste("admin@gmail.com");

        assertTrue(exists);
    }

    @Test
    void emailExiste_shouldReturnFalse_forUnknownEmail() throws Exception {
        boolean exists = userService.emailExiste("unknown_test_user@gmail.com");

        assertFalse(exists);
    }

    @Test
    void loginUser_shouldReturnUser_whenCredentialsAreCorrect() throws Exception {
        User user = userService.loginUser("admin@gmail.com", "1234");

        assertNotNull(user);
        assertEquals("admin@gmail.com", user.getEmail());
        assertEquals("ADMIN", user.getRoleType());
    }

    @Test
    void loginUser_shouldReturnNull_whenPasswordIsWrong() throws Exception {
        User user = userService.loginUser("admin@gmail.com", "wrongpassword");

        assertNull(user);
    }

    @Test
    void ajouter_shouldCreateUser_thenDeleteIt() throws Exception {
        String email = "test.junit@gmail.com";
        String username = "junit_user_" + System.currentTimeMillis();

        if (userService.emailExiste(email)) {
            User oldUser = userService.getUserByEmail(email);
            if (oldUser != null) {
                userService.supprimer(oldUser.getId());
            }
        }

        User user = new User(
                email,
                "1234",
                username,
                "PLAYER",
                "ACTIVE",
                "Test bio",
                "Valorant",
                new Timestamp(System.currentTimeMillis())
        );

        userService.ajouter(user);

        assertTrue(userService.emailExiste(email));

        User created = userService.getUserByEmail(email);

        assertNotNull(created);
        assertEquals(email, created.getEmail());
        assertEquals(username, created.getUsername());
        assertEquals("PLAYER", created.getRoleType());
        assertEquals("ACTIVE", created.getStatus());

        userService.supprimer(created.getId());

        assertFalse(userService.emailExiste(email));
    }
}