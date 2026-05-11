package utils;

import org.junit.jupiter.api.Test;

import static org.junit.jupiter.api.Assertions.*;

class PasswordUtilsTest {

    @Test
    void hashPassword_shouldReturnSha256Hash() {
        String password = "1234";

        String hashed = PasswordUtils.hashPassword(password);

        assertNotNull(hashed);
        assertEquals(64, hashed.length());
        assertEquals(
                "03ac674216f3e15c761ee1a5e255f067953623c8b388b4459e13f978d7c846f4",
                hashed
        );
    }

    @Test
    void hashPassword_samePassword_shouldReturnSameHash() {
        String hash1 = PasswordUtils.hashPassword("admin123");
        String hash2 = PasswordUtils.hashPassword("admin123");

        assertEquals(hash1, hash2);
    }

    @Test
    void hashPassword_differentPasswords_shouldReturnDifferentHashes() {
        String hash1 = PasswordUtils.hashPassword("1234");
        String hash2 = PasswordUtils.hashPassword("abcd");

        assertNotEquals(hash1, hash2);
    }
}