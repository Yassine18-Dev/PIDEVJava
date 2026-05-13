-- Schema complet de la base de données ArenaMind
-- Compatible MySQL et SQLite

-- Création de la base de données
CREATE DATABASE IF NOT EXISTS pidevj;
USE pidevj;

-- ==========================================
-- TABLE UTILISATEURS
-- ==========================================

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(255) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    username VARCHAR(100) NOT NULL,
    roles VARCHAR(255) DEFAULT '[\"ROLE_USER\"]',
    role_type VARCHAR(50) DEFAULT 'USER',
    status VARCHAR(50) DEFAULT 'ACTIVE',
    bio TEXT,
    favorite_game VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    -- Security fields
    blocked BOOLEAN DEFAULT FALSE,
    failed_attempts INT DEFAULT 0,
    lock_level INT DEFAULT 0,
    locked_until TIMESTAMP NULL,
    
    -- Password reset fields
    reset_code VARCHAR(255),
    reset_code_expire TIMESTAMP NULL,
    
    INDEX idx_email (email),
    INDEX idx_username (username)
);

-- ==========================================
-- TABLE JOUEURS (Extension de User)
-- ==========================================

CREATE TABLE IF NOT EXISTS players (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    username VARCHAR(100) NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    game VARCHAR(100),
    rank VARCHAR(50),
    league_points INT DEFAULT 0,
    team_id INT DEFAULT 0,
    registered_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    avatar VARCHAR(500),
    vision INT DEFAULT 50,
    shooting INT DEFAULT 50,
    reflex INT DEFAULT 50,
    teamplay INT DEFAULT 50,
    communication INT DEFAULT 50,
    winrate DOUBLE DEFAULT 50.0,
    kda DOUBLE DEFAULT 1.0,
    mvp_count INT DEFAULT 0,
    
    -- Email verification
    pending_email VARCHAR(255),
    email_confirmation_token VARCHAR(255),
    email_token_expires TIMESTAMP,
    email_verified BOOLEAN DEFAULT TRUE,
    
    -- Discord integration
    discord_username VARCHAR(100),
    discord_tag VARCHAR(50),
    discord_avatar_url VARCHAR(500),
    discord_status VARCHAR(50) DEFAULT 'OFFLINE',
    discord_server_invite VARCHAR(500),
    
    -- Preferences
    favorite_champions TEXT,
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (team_id) REFERENCES teams(id) ON DELETE SET NULL,
    INDEX idx_email (email),
    INDEX idx_username (username),
    INDEX idx_team (team_id)
);

-- ==========================================
-- TABLE JEUX
-- ==========================================

CREATE TABLE IF NOT EXISTS games (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    description TEXT,
    image_url VARCHAR(500),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ==========================================
-- TABLE ÉQUIPES
-- ==========================================

CREATE TABLE IF NOT EXISTS teams (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    game VARCHAR(100) NOT NULL,
    max_players INT DEFAULT 5,
    current_players INT DEFAULT 0,
    power_score INT DEFAULT 0,
    logo VARCHAR(500),
    banner VARCHAR(500),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    captain_id INT,
    discord_webhook_url VARCHAR(500),
    
    FOREIGN KEY (captain_id) REFERENCES players(id) ON DELETE SET NULL,
    INDEX idx_name (name),
    INDEX idx_game (game)
);

-- ==========================================
-- TABLE DEMANDES D'ÉQUIPE
-- ==========================================

CREATE TABLE IF NOT EXISTS team_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    player_id INT NOT NULL,
    team_id INT NOT NULL,
    status VARCHAR(50) DEFAULT 'PENDING',
    message TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (player_id) REFERENCES players(id) ON DELETE CASCADE,
    FOREIGN KEY (team_id) REFERENCES teams(id) ON DELETE CASCADE,
    INDEX idx_player (player_id),
    INDEX idx_team (team_id),
    INDEX idx_status (status)
);

-- ==========================================
-- TABLE TOURNOIS
-- ==========================================

CREATE TABLE IF NOT EXISTS tournois (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(200) NOT NULL,
    lieu VARCHAR(200),
    date_debut DATE,
    date_fin DATE,
    prix_inscription DECIMAL(10, 2) DEFAULT 0.00,
    max_participants INT DEFAULT 10,
    current_participants INT DEFAULT 0,
    discount_price DECIMAL(10, 2),
    game_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (game_id) REFERENCES games(id) ON DELETE SET NULL,
    INDEX idx_dates (date_debut, date_fin)
);

-- ==========================================
-- TABLE MATCHS
-- ==========================================

CREATE TABLE IF NOT EXISTS matches (
    id INT AUTO_INCREMENT PRIMARY KEY,
    equipe1 VARCHAR(100),
    equipe2 VARCHAR(100),
    date_match DATE,
    heure_match TIME,
    score VARCHAR(50),
    tournoi_id INT,
    team1_id INT,
    team2_id INT,
    etat VARCHAR(50) DEFAULT 'A_VENIR',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (tournoi_id) REFERENCES tournois(id) ON DELETE CASCADE,
    FOREIGN KEY (team1_id) REFERENCES teams(id) ON DELETE SET NULL,
    FOREIGN KEY (team2_id) REFERENCES teams(id) ON DELETE SET NULL,
    INDEX idx_tournoi (tournoi_id),
    INDEX idx_date (date_match)
);

-- ==========================================
-- TABLE PRODUITS
-- ==========================================

CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(200) NOT NULL,
    price DECIMAL(10, 2) NOT NULL,
    description TEXT,
    image VARCHAR(500),
    stock INT DEFAULT 0,
    type VARCHAR(50) NOT NULL,
    category_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL,
    INDEX idx_type (type),
    INDEX idx_category (category_id)
);

-- ==========================================
-- TABLE SKINS (Extension de Product)
-- ==========================================

CREATE TABLE IF NOT EXISTS skins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    rarity VARCHAR(50),
    collection VARCHAR(100),
    weapon_type VARCHAR(50),
    
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    INDEX idx_rarity (rarity),
    INDEX idx_collection (collection)
);

-- ==========================================
-- TABLE MERCH (Extension de Product)
-- ==========================================

CREATE TABLE IF NOT EXISTS merch (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    sizes VARCHAR(100),
    material VARCHAR(100),
    color VARCHAR(50),
    
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    INDEX idx_sizes (sizes)
);

-- ==========================================
-- TABLE CATÉGORIES
-- ==========================================

CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    description TEXT,
    parent_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (parent_id) REFERENCES categories(id) ON DELETE SET NULL,
    INDEX idx_parent (parent_id)
);

-- ==========================================
-- TABLE PANIER (CarteItem)
-- ==========================================

CREATE TABLE IF NOT EXISTS cart_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT DEFAULT 1,
    total_price DECIMAL(10, 2),
    size VARCHAR(20),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    INDEX idx_user (user_id),
    INDEX idx_product (product_id)
);

-- ==========================================
-- TABLE CODES PROMO
-- ==========================================

CREATE TABLE IF NOT EXISTS promo_codes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    type VARCHAR(20) NOT NULL,
    value DECIMAL(10, 2) NOT NULL,
    expiration_date DATE,
    max_usage INT DEFAULT 0,
    current_usage INT DEFAULT 0,
    active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    INDEX idx_code (code),
    INDEX idx_active (active)
);

-- ==========================================
-- TABLE COMPTE FIDÉLITÉ
-- ==========================================

CREATE TABLE IF NOT EXISTS loyalty_accounts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL UNIQUE,
    points INT DEFAULT 0,
    tier VARCHAR(50) DEFAULT 'BRONZE',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user (user_id)
);

-- ==========================================
-- TABLE TRANSACTIONS FIDÉLITÉ
-- ==========================================

CREATE TABLE IF NOT EXISTS loyalty_transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    loyalty_account_id INT NOT NULL,
    points_change INT NOT NULL,
    transaction_type VARCHAR(50),
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (loyalty_account_id) REFERENCES loyalty_accounts(id) ON DELETE CASCADE,
    INDEX idx_account (loyalty_account_id),
    INDEX idx_date (created_at)
);

-- ==========================================
-- TABLE POSTS
-- ==========================================

CREATE TABLE IF NOT EXISTS posts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    content TEXT NOT NULL,
    image_url VARCHAR(500),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user (user_id),
    INDEX idx_date (created_at)
);

-- ==========================================
-- TABLE COMMENTAIRES
-- ==========================================

CREATE TABLE IF NOT EXISTS comments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    post_id INT,
    product_id INT,
    content TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    INDEX idx_post (post_id),
    INDEX idx_product (product_id)
);

-- ==========================================
-- TABLE LIKES
-- ==========================================

CREATE TABLE IF NOT EXISTS likes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    post_id INT,
    product_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    UNIQUE KEY unique_like (user_id, post_id, product_id),
    INDEX idx_post (post_id),
    INDEX idx_product (product_id)
);

-- ==========================================
-- TABLE INVITATIONS
-- ==========================================

CREATE TABLE IF NOT EXISTS invitations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sender_id INT NOT NULL,
    receiver_id INT,
    team_id INT,
    tournoi_id INT,
    status VARCHAR(50) DEFAULT 'PENDING',
    message TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (receiver_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (team_id) REFERENCES teams(id) ON DELETE CASCADE,
    FOREIGN KEY (tournoi_id) REFERENCES tournois(id) ON DELETE CASCADE,
    INDEX idx_sender (sender_id),
    INDEX idx_receiver (receiver_id),
    INDEX idx_status (status)
);

-- ==========================================
-- TABLE TICKETS SUPPORT
-- ==========================================

CREATE TABLE IF NOT EXISTS support_tickets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    category_id INT,
    subject VARCHAR(200) NOT NULL,
    status VARCHAR(50) DEFAULT 'OPEN',
    priority VARCHAR(50) DEFAULT 'NORMAL',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES support_categories(id) ON DELETE SET NULL,
    INDEX idx_user (user_id),
    INDEX idx_status (status),
    INDEX idx_priority (priority)
);

-- ==========================================
-- TABLE CATÉGORIES SUPPORT
-- ==========================================

CREATE TABLE IF NOT EXISTS support_categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ==========================================
-- TABLE MESSAGES SUPPORT
-- ==========================================

CREATE TABLE IF NOT EXISTS support_messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ticket_id INT NOT NULL,
    user_id INT NOT NULL,
    message TEXT NOT NULL,
    is_admin BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (ticket_id) REFERENCES support_tickets(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_ticket (ticket_id),
    INDEX idx_date (created_at)
);

-- ==========================================
-- DONNÉES INITIALES
-- ==========================================

-- Insertion des catégories de support
INSERT INTO support_categories (name, description) VALUES
('Technical', 'Problèmes techniques'),
('Billing', 'Questions de facturation'),
('Account', 'Problèmes de compte'),
('General', 'Questions générales');

-- Insertion des jeux
INSERT INTO games (name, description) VALUES
('Valorant', 'Tactical shooter game'),
('League of Legends', 'MOBA game'),
('CS:GO', 'First-person shooter'),
('Fortnite', 'Battle royale game');

-- Insertion des catégories de produits
INSERT INTO categories (name, description) VALUES
('Skins', 'Skins de jeux'),
('Merchandise', 'Produits dérivés'),
('Accessoires', 'Accessoires gaming'),
('Collectibles', 'Objets de collection');

-- Insertion d'un utilisateur admin par défaut
INSERT INTO users (email, password, username, role_type, status) VALUES
('admin@arenamind.com', 'admin123', 'Admin', 'ADMIN', 'ACTIVE');
