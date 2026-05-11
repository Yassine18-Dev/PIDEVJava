package services;

import entities.User;
import org.junit.jupiter.api.BeforeEach;
import org.junit.jupiter.api.Test;

import java.sql.Timestamp;

import static org.junit.jupiter.api.Assertions.*;

class SecurityServiceTest {

    private final UserService userService = new UserService();
    private final SecurityService securityService = new SecurityService();

    private final String email = "security.junit@gmail.com";

    @BeforeEach
    void setup() throws Exception {
        if (userService.emailExiste(email)) {
            User old = userService.getUserByEmail(email);
            if (old != null) {
                userService.supprimer(old.getId());
            }
        }

        User user = new User(
                email,
                "1234",
                "security_junit",
                "PLAYER",
                "ACTIVE",
                "security test",
                "Valorant",
                new Timestamp(System.currentTimeMillis())
        );

        userService.ajouter(user);
        securityService.reset(email);
    }

    @Test
    void fail_shouldIncreaseAttempts() throws Exception {
        int attempt1 = securityService.fail(email);
        int attempt2 = securityService.fail(email);

        assertEquals(1, attempt1);
        assertEquals(2, attempt2);
    }

    @Test
    void fail_shouldLockAccountAfterThreeAttempts() throws Exception {
        securityService.fail(email);
        securityService.fail(email);

        int result = securityService.fail(email);

        assertEquals(5, result);
        assertTrue(securityService.isLocked(email));
    }

    @Test
    void reset_shouldClearFailedAttempts() throws Exception {
        securityService.fail(email);
        securityService.fail(email);

        securityService.reset(email);

        assertFalse(securityService.isLocked(email));
    }
}