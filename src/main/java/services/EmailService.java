package services;

import jakarta.mail.*;
import jakarta.mail.internet.InternetAddress;
import jakarta.mail.internet.MimeMessage;

import java.util.Properties;

public class EmailService {

    private final String username = "04c56976900bf5";
    private final String password = "8dab195bc5ea96";

    public boolean envoyerEmail(String to, String subject, String content) {

        Properties props = new Properties();

        props.put("mail.smtp.host", "sandbox.smtp.mailtrap.io");
        props.put("mail.smtp.port", "587");
        props.put("mail.smtp.auth", "true");
        props.put("mail.smtp.starttls.enable", "true");

        Session session = Session.getInstance(props,
                new Authenticator() {
                    @Override
                    protected PasswordAuthentication getPasswordAuthentication() {
                        return new PasswordAuthentication(username, password);
                    }
                });

        try {
            Message message = new MimeMessage(session);

            message.setFrom(new InternetAddress("arenamind@test.com"));
            message.setRecipients(
                    Message.RecipientType.TO,
                    InternetAddress.parse(to)
            );

            message.setSubject(subject);
            message.setText(content);

            Transport.send(message);

            System.out.println("Mail capturé par Mailtrap pour : " + to);
            return true;

        } catch (Exception e) {
            System.out.println("Erreur SMTP Mailtrap pour : " + to);
            e.printStackTrace();
            return false;
        }
    }
}