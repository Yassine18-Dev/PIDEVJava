package services;

import entities.Player;
import utils.Mydatabase;

import java.sql.*;
import java.util.ArrayList;
import java.util.List;
import entities.User;

public class PlayerService {

    private final Connection cnx;

    public PlayerService() {
        cnx = Mydatabase.getInstance().getCnx();
        try (Statement st = cnx.createStatement()) {
            st.executeQuery("SELECT user_id FROM player LIMIT 1");
        } catch (SQLException e) {
            try (Statement st = cnx.createStatement()) {
                st.executeUpdate("ALTER TABLE player ADD COLUMN user_id INT UNIQUE NULL");
                System.out.println("Colonne user_id ajoutée.");
            } catch (SQLException ex) {
                System.err.println("Erreur ajout colonne: " + ex.getMessage());
            }
        }
    }

    private void ajouterColonneSiManquante(String table, String colonne, String definition) throws SQLException {
        if (!colonneExiste(table, colonne)) {
            String sql = "ALTER TABLE " + table + " ADD COLUMN " + colonne + " " + definition;
            try (Statement st = cnx.createStatement()) {
                st.executeUpdate(sql);
            }
        }
    }

    private boolean colonneExiste(String table, String colonne) throws SQLException {
        DatabaseMetaData metaData = cnx.getMetaData();
        try (ResultSet rs = metaData.getColumns(null, null, table, colonne)) {
            if (rs.next()) return true;
        }
        try (ResultSet rs = metaData.getColumns(null, null, table.toLowerCase(), colonne)) {
            if (rs.next()) return true;
        }
        try (ResultSet rs = metaData.getColumns(null, null, table.toUpperCase(), colonne)) {
            return rs.next();
        }
    }

    public Player getById(int id) throws SQLException {
        try (PreparedStatement ps = cnx.prepareStatement("SELECT * FROM player WHERE id=?")) {
            ps.setInt(1, id);
            ResultSet rs = ps.executeQuery();
            if (rs.next()) return mapFull(rs);
        }
        return null;
    }

    public Player findFirst() throws SQLException {
        try (Statement st = cnx.createStatement();
             ResultSet rs = st.executeQuery("SELECT * FROM player ORDER BY id ASC LIMIT 1")) {
            if (rs.next()) return mapFull(rs);
        }
        return null;
    }

    public List<Player> findAll() throws SQLException {
        List<Player> list = new ArrayList<>();
        try (Statement st = cnx.createStatement();
             ResultSet rs = st.executeQuery("SELECT * FROM player ORDER BY username")) {
            while (rs.next()) list.add(mapFull(rs));
        }
        return list;
    }

    public List<Player> findByTeam(int teamId) throws SQLException {
        List<Player> list = new ArrayList<>();
        try (PreparedStatement ps = cnx.prepareStatement("SELECT * FROM player WHERE team_id=?")) {
            ps.setInt(1, teamId);
            ResultSet rs = ps.executeQuery();
            while (rs.next()) list.add(mapFull(rs));
        }
        return list;
    }

    public List<Player> findFreePlayers(String game) throws SQLException {
        List<Player> list = new ArrayList<>();
        try (PreparedStatement ps = cnx.prepareStatement(
                "SELECT * FROM player WHERE team_id IS NULL AND game=?")) {
            ps.setString(1, game);
            ResultSet rs = ps.executeQuery();
            while (rs.next()) list.add(mapFull(rs));
        }
        return list;
    }

    public void updateProfile(Player p) throws SQLException {
        String sql = "UPDATE player SET username=?, email=?, avatar=?, " +
                "vision=?, shooting=?, reflex=?, teamplay=?, communication=? WHERE id=?";
        try (PreparedStatement ps = cnx.prepareStatement(sql)) {
            ps.setString(1, p.getUsername());
            ps.setString(2, p.getEmail());
            ps.setString(3, p.getAvatar());
            ps.setInt(4,    p.getVision());
            ps.setInt(5,    p.getShooting());
            ps.setInt(6,    p.getReflex());
            ps.setInt(7,    p.getTeamplay());
            ps.setInt(8,    p.getCommunication());
            ps.setInt(9,    p.getId());
            ps.executeUpdate();
        }
    }

    public void updateProfileSafe(Player p) throws SQLException {
        String sql = "UPDATE player SET username=?, avatar=?, " +
                "vision=?, shooting=?, reflex=?, teamplay=?, communication=? WHERE id=?";
        try (PreparedStatement ps = cnx.prepareStatement(sql)) {
            ps.setString(1, p.getUsername());
            ps.setString(2, p.getAvatar());
            ps.setInt(3,    p.getVision());
            ps.setInt(4,    p.getShooting());
            ps.setInt(5,    p.getReflex());
            ps.setInt(6,    p.getTeamplay());
            ps.setInt(7,    p.getCommunication());
            ps.setInt(8,    p.getId());
            ps.executeUpdate();
        }
    }

    public boolean isUsernameTaken(String username, int excludeId) throws SQLException {
        try (PreparedStatement ps = cnx.prepareStatement(
                "SELECT COUNT(*) FROM player WHERE username = ? AND id <> ?")) {
            ps.setString(1, username);
            ps.setInt(2,    excludeId);
            ResultSet rs = ps.executeQuery();
            return rs.next() && rs.getInt(1) > 0;
        }
    }

    public void setTeam(int playerId, Integer teamId) throws SQLException {
        try (PreparedStatement ps = cnx.prepareStatement("UPDATE player SET team_id=? WHERE id=?")) {
            if (teamId == null || teamId <= 0) ps.setNull(1, Types.INTEGER);
            else                                ps.setInt(1, teamId);
            ps.setInt(2, playerId);
            ps.executeUpdate();
        }
    }

    public void updateAvatar(int playerId, String avatarPath) throws SQLException {
        try (PreparedStatement ps = cnx.prepareStatement("UPDATE player SET avatar=? WHERE id=?")) {
            ps.setString(1, avatarPath);
            ps.setInt(2, playerId);
            ps.executeUpdate();
        }
    }

    /** Met à jour le profil Discord du joueur. */
    public void updateDiscordProfile(int playerId, String username, String tag,
                                     String avatarUrl, String status, String serverInvite) throws SQLException {
        String sql = "UPDATE player SET discord_username=?, discord_tag=?, " +
                "discord_avatar_url=?, discord_status=?, discord_server_invite=? WHERE id=?";
        try (PreparedStatement ps = cnx.prepareStatement(sql)) {
            ps.setString(1, username);
            ps.setString(2, tag);
            ps.setString(3, avatarUrl);
            ps.setString(4, status);
            ps.setString(5, serverInvite);
            ps.setInt(6,    playerId);
            ps.executeUpdate();
        }
    }

    /** Met à jour la liste des champions favoris (CSV). */
    public void updateFavoriteChampions(int playerId, String championsList) throws SQLException {
        try (PreparedStatement ps = cnx.prepareStatement(
                "UPDATE player SET favorite_champions=? WHERE id=?")) {
            ps.setString(1, championsList);
            ps.setInt(2,    playerId);
            ps.executeUpdate();
        }
    }
    public Player getByEmail(String email) throws SQLException {
        String sql = "SELECT * FROM player WHERE email = ?";

        try (PreparedStatement ps = cnx.prepareStatement(sql)) {
            ps.setString(1, email);

            ResultSet rs = ps.executeQuery();

            if (rs.next()) {
                return mapFull(rs);
            }
        }

        return null;
    }
    public Player getByUserId(int userId) throws SQLException {
        String sql = "SELECT * FROM player WHERE user_id = ?";

        try (PreparedStatement ps = cnx.prepareStatement(sql)) {
            ps.setInt(1, userId);

            try (ResultSet rs = ps.executeQuery()) {
                if (rs.next()) {
                    return mapFull(rs);
                }
            }
        }

        return null;
    }

    public Player getOrCreateByUser(User user) throws SQLException {
        Player player = getByUserId(user.getId());

        if (player != null) {
            return player;
        }

        player = getByEmail(user.getEmail());

        if (player != null) {
            linkPlayerToUser(player.getId(), user.getId());
            return getByUserId(user.getId());
        }

        return createFromUser(user);
    }

    public void linkPlayerToUser(int playerId, int userId) throws SQLException {
        String sql = "UPDATE player SET user_id=? WHERE id=?";

        try (PreparedStatement ps = cnx.prepareStatement(sql)) {
            ps.setInt(1, userId);
            ps.setInt(2, playerId);
            ps.executeUpdate();
        }
    }

    public Player createFromUser(User user) throws SQLException {
        String sql = """
            INSERT INTO player(
                user_id, username, email, password, game, rank,
                league_points, team_id, registered_at, avatar,
                vision, shooting, reflex, teamplay, communication,
                winrate, kda, mvp_count, email_verified, discord_status
            )
            VALUES (?, ?, ?, ?, ?, ?, ?, NULL, NOW(), ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            """;

        try (PreparedStatement ps = cnx.prepareStatement(sql, Statement.RETURN_GENERATED_KEYS)) {
            ps.setInt(1, user.getId());
            ps.setString(2, user.getUsername());
            ps.setString(3, user.getEmail());
            ps.setString(4, user.getPassword());
            ps.setString(5, user.getFavoriteGame() == null || user.getFavoriteGame().isBlank() ? "Valorant" : user.getFavoriteGame());
            ps.setString(6, "Bronze");
            ps.setInt(7, 0);
            ps.setString(8, null);
            ps.setInt(9, 50);
            ps.setInt(10, 50);
            ps.setInt(11, 50);
            ps.setInt(12, 50);
            ps.setInt(13, 50);
            ps.setDouble(14, 0.0);
            ps.setDouble(15, 0.0);
            ps.setInt(16, 0);
            ps.setBoolean(17, true);
            ps.setString(18, "OFFLINE");

            ps.executeUpdate();

            try (ResultSet keys = ps.getGeneratedKeys()) {
                if (keys.next()) {
                    return getById(keys.getInt(1));
                }
            }
        }

        return getByUserId(user.getId());
    }

    private Player mapFull(ResultSet rs) throws SQLException {
        Player p = new Player();
        p.setId(rs.getInt("id"));
        p.setUsername(rs.getString("username"));
        p.setEmail(rs.getString("email"));
        p.setPassword(rs.getString("password"));
        p.setGame(rs.getString("game"));
        p.setRank(rs.getString("rank"));
        p.setLeaguePoints(rs.getInt("league_points"));
        int teamId = rs.getInt("team_id");
        p.setTeamId(rs.wasNull() ? 0 : teamId);
        p.setRegisteredAt(rs.getTimestamp("registered_at"));
        p.setAvatar(rs.getString("avatar"));
        p.setVision(rs.getInt("vision"));
        p.setShooting(rs.getInt("shooting"));
        p.setReflex(rs.getInt("reflex"));
        p.setTeamplay(rs.getInt("teamplay"));
        p.setCommunication(rs.getInt("communication"));
        p.setWinrate(rs.getDouble("winrate"));
        p.setKda(rs.getDouble("kda"));
        p.setMvpCount(rs.getInt("mvp_count"));

        p.setPendingEmail(rs.getString("pending_email"));
        p.setEmailConfirmationToken(rs.getString("email_confirmation_token"));
        p.setEmailTokenExpires(rs.getTimestamp("email_token_expires"));
        p.setEmailVerified(rs.getBoolean("email_verified"));

        // Discord
        p.setDiscordUsername(rs.getString("discord_username"));
        p.setDiscordTag(rs.getString("discord_tag"));
        p.setDiscordAvatarUrl(rs.getString("discord_avatar_url"));
        String status = rs.getString("discord_status");
        p.setDiscordStatus(status != null ? status : "OFFLINE");
        p.setDiscordServerInvite(rs.getString("discord_server_invite"));

        // Favoris
        p.setFavoriteChampions(rs.getString("favorite_champions"));

        return p;
    }
}