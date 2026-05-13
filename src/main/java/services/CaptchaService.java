package services;

import java.io.BufferedReader;
import java.io.InputStream;
import java.io.InputStreamReader;
import java.io.OutputStream;
import java.net.HttpURLConnection;
import java.net.URL;
import java.net.URLEncoder;
import java.nio.charset.StandardCharsets;

public class CaptchaService {

    // Clé par défaut pour le développement (à remplacer en production)
    private static final String DEFAULT_SECRET_KEY = "6LeIxAcTAAAAAGC-vfVQnNA8BB9zqK2e4o5h9J2";
    private static final String SECRET_KEY = System.getenv("RECAPTCHA_SECRET_KEY") != null 
            ? System.getenv("RECAPTCHA_SECRET_KEY") 
            : DEFAULT_SECRET_KEY;

    public boolean verifyCaptcha(String token) {
        try {
            if (token == null || token.isEmpty()) {
                return false;
            }

            // En mode développement, accepter toujours le captcha si la clé par défaut est utilisée
            if (SECRET_KEY.equals(DEFAULT_SECRET_KEY)) {
                System.out.println("⚠️ Mode développement : captcha toujours validé");
                return true;
            }

            URL url = new URL("https://www.google.com/recaptcha/api/siteverify");
            HttpURLConnection con = (HttpURLConnection) url.openConnection();

            con.setRequestMethod("POST");
            con.setDoOutput(true);
            con.setRequestProperty("Content-Type", "application/x-www-form-urlencoded");

            String body =
                    "secret=" + URLEncoder.encode(SECRET_KEY, StandardCharsets.UTF_8) +
                            "&response=" + URLEncoder.encode(token, StandardCharsets.UTF_8);

            try (OutputStream os = con.getOutputStream()) {
                os.write(body.getBytes(StandardCharsets.UTF_8));
            }

            String response = readResponse(con);
            System.out.println("reCAPTCHA response = " + response);

            return response.contains("\"success\": true");

        } catch (Exception e) {
            e.printStackTrace();
            return false;
        }
    }

    private String readResponse(HttpURLConnection con) throws Exception {
        InputStream is = con.getResponseCode() >= 400
                ? con.getErrorStream()
                : con.getInputStream();

        StringBuilder response = new StringBuilder();

        try (BufferedReader br = new BufferedReader(new InputStreamReader(is, StandardCharsets.UTF_8))) {
            String line;

            while ((line = br.readLine()) != null) {
                response.append(line);
            }
        }

        return response.toString();
    }
}