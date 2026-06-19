-- Utilisateurs
CREATE TABLE users (
    user_id BIGINT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    age INT UNSIGNED,
    prenom VARCHAR(50) NULL,
    nom VARCHAR(50) NULL,
    date_created DATETIME DEFAULT CURRENT_TIMESTAMP,
    role ENUM(
        'user',
        'artist',
        'creator',
        'admin'
    ) DEFAULT 'user',
    is_admin TINYINT(1) DEFAULT 0,
    email_verified BOOLEAN DEFAULT FALSE,
    verification_token VARCHAR(64),
    token_expiry DATETIME,
    reset_token VARCHAR(64),
    reset_token_expiry DATETIME,
    photo VARCHAR(255)
);

-- Artistes musicaux
CREATE TABLE music_artists (
    artist_id BIGINT AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT NULL,
    name VARCHAR(100) NOT NULL,
    bio TEXT,
    profile_picture VARCHAR(255),
    FOREIGN KEY (user_id) REFERENCES users (user_id) ON DELETE SET NULL
);

-- Albums
CREATE TABLE albums (
    album_id BIGINT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    release_date DATE,
    cover_url VARCHAR(255),
    artist_id BIGINT NOT NULL,
    FOREIGN KEY (artist_id) REFERENCES music_artists (artist_id) ON DELETE CASCADE
);

-- Pistes
CREATE TABLE tracks (
    track_id BIGINT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    duration INT UNSIGNED,
    release_date DATE,
    file_url VARCHAR(255) NOT NULL,
    genre VARCHAR(100),
    album_id BIGINT NULL,
    user_id BIGINT NULL,
    FOREIGN KEY (album_id) REFERENCES albums (album_id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users (user_id) ON DELETE SET NULL
);

-- Relation artiste ↔ piste
CREATE TABLE music_artist_performs_track (
    artist_id BIGINT,
    track_id BIGINT,
    role VARCHAR(50) DEFAULT 'Performer',
    PRIMARY KEY (artist_id, track_id),
    FOREIGN KEY (artist_id) REFERENCES music_artists (artist_id) ON DELETE CASCADE,
    FOREIGN KEY (track_id) REFERENCES tracks (track_id) ON DELETE CASCADE
);

-- Playlists
CREATE TABLE playlists (
    playlist_id BIGINT AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT NOT NULL,
    title VARCHAR(100) NOT NULL,
    is_public BOOLEAN DEFAULT TRUE,
    cover_url VARCHAR(255),
    date_created DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users (user_id) ON DELETE CASCADE
);

-- Items de playlist
CREATE TABLE playlist_items (
    playlist_item_id BIGINT AUTO_INCREMENT PRIMARY KEY,
    playlist_id BIGINT NOT NULL,
    track_id BIGINT NOT NULL,
    position INT UNSIGNED NOT NULL,
    FOREIGN KEY (playlist_id) REFERENCES playlists (playlist_id) ON DELETE CASCADE,
    FOREIGN KEY (track_id) REFERENCES tracks (track_id) ON DELETE CASCADE,
    UNIQUE (playlist_id, track_id)
);

-- Créateurs de podcasts
CREATE TABLE podcast_creators (
    creator_id BIGINT AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT NULL,
    name VARCHAR(100) NOT NULL,
    bio TEXT,
    profile_picture VARCHAR(255),
    FOREIGN KEY (user_id) REFERENCES users (user_id) ON DELETE SET NULL
);

-- Podcasts
CREATE TABLE podcasts (
    podcast_id BIGINT AUTO_INCREMENT PRIMARY KEY,
    creator_id BIGINT NOT NULL,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    cover_url VARCHAR(255),
    created_date DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (creator_id) REFERENCES podcast_creators (creator_id) ON DELETE CASCADE
);

-- Episodes
CREATE TABLE episodes (
    episode_id BIGINT AUTO_INCREMENT PRIMARY KEY,
    podcast_id BIGINT NOT NULL,
    title VARCHAR(255) NOT NULL,
    duration INT UNSIGNED,
    description TEXT,
    episode_number INT UNSIGNED,
    file_url VARCHAR(255),
    release_date DATE,
    FOREIGN KEY (podcast_id) REFERENCES podcasts (podcast_id) ON DELETE CASCADE
);

-- Relation créateur ↔ épisode (multi‑créateurs possibles)
CREATE TABLE podcast_creator_creates_episode (
    creator_id BIGINT,
    episode_id BIGINT,
    role VARCHAR(50) DEFAULT 'Host',
    PRIMARY KEY (creator_id, episode_id),
    FOREIGN KEY (creator_id) REFERENCES podcast_creators (creator_id) ON DELETE CASCADE,
    FOREIGN KEY (episode_id) REFERENCES episodes (episode_id) ON DELETE CASCADE
);

-- Favoris utilisateur
CREATE TABLE user_favorites_track (
    user_id BIGINT,
    track_id BIGINT,
    fav_date DATETIME DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, track_id),
    FOREIGN KEY (user_id) REFERENCES users (user_id) ON DELETE CASCADE,
    FOREIGN KEY (track_id) REFERENCES tracks (track_id) ON DELETE CASCADE
);

CREATE TABLE user_favorites_episode (
    user_id BIGINT,
    episode_id BIGINT,
    fav_date DATETIME DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, episode_id),
    FOREIGN KEY (user_id) REFERENCES users (user_id) ON DELETE CASCADE,
    FOREIGN KEY (episode_id) REFERENCES episodes (episode_id) ON DELETE CASCADE
);

-- Suivis
CREATE TABLE user_follows_music_artist (
    user_id BIGINT,
    artist_id BIGINT,
    follow_date DATETIME DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, artist_id),
    FOREIGN KEY (user_id) REFERENCES users (user_id) ON DELETE CASCADE,
    FOREIGN KEY (artist_id) REFERENCES music_artists (artist_id) ON DELETE CASCADE
);

CREATE TABLE user_follows_podcast_creator (
    user_id BIGINT,
    creator_id BIGINT,
    follow_date DATETIME DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, creator_id),
    FOREIGN KEY (user_id) REFERENCES users (user_id) ON DELETE CASCADE,
    FOREIGN KEY (creator_id) REFERENCES podcast_creators (creator_id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS track_plays (
    play_id BIGINT AUTO_INCREMENT PRIMARY KEY,
    track_id BIGINT NOT NULL,
    user_id BIGINT NULL,
    played_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (track_id) REFERENCES tracks (track_id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users (user_id) ON DELETE SET NULL,
    INDEX (track_id),
    INDEX (user_id),
    INDEX (played_at)
);