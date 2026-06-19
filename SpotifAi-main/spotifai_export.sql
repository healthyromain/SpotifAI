-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Hôte : db
-- Généré le : mar. 20 jan. 2026 à 21:50
-- Version du serveur : 8.0.44
-- Version de PHP : 8.3.26

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";

START TRANSACTION;

SET time_zone = "+00:00";

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */
;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */
;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */
;
/*!40101 SET NAMES utf8mb4 */
;

--
-- Base de données : `spotifai`
--

-- --------------------------------------------------------

--
-- Structure de la table `albums`
--

CREATE TABLE `albums` (
    `album_id` bigint NOT NULL,
    `title` varchar(255) NOT NULL,
    `release_date` date DEFAULT NULL,
    `cover_url` varchar(255) DEFAULT NULL,
    `artist_id` bigint NOT NULL
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `albums`
--

INSERT INTO
    `albums` (
        `album_id`,
        `title`,
        `release_date`,
        `cover_url`,
        `artist_id`
    )
VALUES (
        1,
        'Trône du B Single',
        NULL,
        'uploads/covers/cover_696f35aacda329.69576140.png',
        1
    ),
    (
        2,
        '10 12 14 café Single',
        NULL,
        'uploads/covers/cover_696f35e15dc3f7.12675814.png',
        1
    ),
    (
        3,
        'Ame en fury Single',
        NULL,
        'uploads/covers/cover_696f37eb7500d3.85558435.png',
        1
    ),
    (
        4,
        'Reine sans courronne Single',
        NULL,
        'uploads/covers/cover_696f386767d734.22362313.png',
        1
    ),
    (
        5,
        'Lumière noire Single',
        NULL,
        'uploads/covers/cover_696f39bd606954.01097341.png',
        1
    );

-- --------------------------------------------------------

--
-- Structure de la table `episodes`
--

CREATE TABLE `episodes` (
    `episode_id` bigint NOT NULL,
    `podcast_id` bigint NOT NULL,
    `title` varchar(255) NOT NULL,
    `duration` int UNSIGNED DEFAULT NULL,
    `description` text,
    `episode_number` int UNSIGNED DEFAULT NULL,
    `file_url` varchar(255) DEFAULT NULL,
    `release_date` date DEFAULT NULL
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `episodes`
--

INSERT INTO
    `episodes` (
        `episode_id`,
        `podcast_id`,
        `title`,
        `duration`,
        `description`,
        `episode_number`,
        `file_url`,
        `release_date`
    )
VALUES (
        1,
        1,
        'Fleur de grand mères',
        NULL,
        '',
        1,
        'uploads/music/audio_696f3b81bf50b9.90586105.mp3',
        NULL
    ),
    (
        2,
        2,
        'Rond points et jardin',
        NULL,
        'Aujourd\'hui nous parlerons de fleur que l\'on retrouve partout',
        1,
        'uploads/music/audio_696f3c3e47f1d9.18777564.mp3',
        NULL
    ),
    (
        3,
        3,
        'Fleurs inconnus',
        NULL,
        'Dans cet épisode de Le langage des fleurs, je vous invite à quitter les sentiers les plus fréquentés du monde floral pour partir à la découverte de deux plantes aussi fascinantes que méconnues : la digitale pourpre et le lis martagon. Loin des fleurs classiques que l’on retrouve dans les bouquets du quotidien, ces deux espèces racontent une autre histoire, plus sauvage, plus mystérieuse, où la beauté se mêle au respect et à la prudence.\r\n\r\nLa digitale pourpre, haute et majestueuse, se dresse souvent dans les clairières et les lisières de forêt. Ses longues hampes florales, couvertes de clochettes violettes délicatement tachetées, attirent immédiatement le regard. Mais derrière cette apparence presque féerique se cache une plante redoutable : toutes ses parties sont toxiques. Depuis des siècles, la digitale incarne cette dualité troublante entre le poison et le remède, car c’est aussi grâce à elle que la médecine moderne a développé des traitements essentiels pour le cœur. Elle symbolise la séduction, le danger et l’équilibre fragile entre fascination et prudence.\r\n\r\nÀ l’opposé de cette présence imposante, le lis martagon se fait plus discret. Fleur sauvage des prairies de montagne et des forêts claires, il ne se dévoile qu’à ceux qui prennent le temps d’observer. Ses fleurs pendantes, aux pétales recourbés vers l’arrière et teintées de rose violacé, dégagent une élégance rare et un parfum subtil. Longtemps associé au raffinement et à la noblesse cachée, le lis martagon est aujourd’hui une espèce protégée dans plusieurs régions, rappelant l’importance de préserver les trésors fragiles de notre patrimoine naturel.\r\n\r\nTout au long de cet épisode, je vous propose une immersion sensible dans l’univers de ces deux fleurs singulières. Ensemble, elles racontent la force de la nature sauvage, son équilibre délicat et la richesse symbolique qu’elle offre à qui sait l’écouter. La digitale pourpre nous apprend le respect face à ce qui est puissant et dangereux, tandis que le lis martagon nous invite à ralentir et à apprécier la beauté discrète et éphémère.\r\n\r\nUn épisode contemplatif et passionné, destiné à celles et ceux qui souhaitent découvrir les fleurs autrement, non pas seulement comme des éléments décoratifs, mais comme de véritables témoins de notre lien profond avec la nature.',
        1,
        'uploads/music/audio_696f3ce2d3ca07.30503562.mp3',
        NULL
    );

-- --------------------------------------------------------

--
-- Structure de la table `music_artists`
--

CREATE TABLE `music_artists` (
    `artist_id` bigint NOT NULL,
    `user_id` bigint DEFAULT NULL,
    `name` varchar(100) NOT NULL,
    `bio` text,
    `profile_picture` varchar(255) DEFAULT NULL
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `music_artists`
--

INSERT INTO
    `music_artists` (
        `artist_id`,
        `user_id`,
        `name`,
        `bio`,
        `profile_picture`
    )
VALUES (1, 1, 'Michel', NULL, NULL);

-- --------------------------------------------------------

--
-- Structure de la table `music_artist_performs_track`
--

CREATE TABLE `music_artist_performs_track` (
    `artist_id` bigint NOT NULL,
    `track_id` bigint NOT NULL,
    `role` varchar(50) DEFAULT 'Performer'
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `music_artist_performs_track`
--

INSERT INTO
    `music_artist_performs_track` (
        `artist_id`,
        `track_id`,
        `role`
    )
VALUES (1, 1, 'Performer'),
    (1, 2, 'Performer'),
    (1, 3, 'Performer'),
    (1, 4, 'Performer'),
    (1, 5, 'Performer');

-- --------------------------------------------------------

--
-- Structure de la table `playlists`
--

CREATE TABLE `playlists` (
    `playlist_id` bigint NOT NULL,
    `user_id` bigint NOT NULL,
    `title` varchar(100) NOT NULL,
    `is_public` tinyint(1) DEFAULT '1',
    `cover_url` varchar(255) DEFAULT NULL,
    `date_created` datetime DEFAULT CURRENT_TIMESTAMP
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `playlists`
--

INSERT INTO
    `playlists` (
        `playlist_id`,
        `user_id`,
        `title`,
        `is_public`,
        `cover_url`,
        `date_created`
    )
VALUES (
        1,
        1,
        'Titres likés',
        0,
        NULL,
        '2026-01-20 07:51:06'
    ),
    (
        4,
        1,
        'Test',
        0,
        '/uploads/coverPlaylist/playlist_4_1768916432.png',
        '2026-01-20 13:40:32'
    );

-- --------------------------------------------------------

--
-- Structure de la table `playlist_items`
--

CREATE TABLE `playlist_items` (
    `playlist_item_id` bigint NOT NULL,
    `playlist_id` bigint NOT NULL,
    `track_id` bigint NOT NULL,
    `position` int UNSIGNED NOT NULL
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `playlist_items`
--

INSERT INTO
    `playlist_items` (
        `playlist_item_id`,
        `playlist_id`,
        `track_id`,
        `position`
    )
VALUES (5, 1, 5, 1);

-- --------------------------------------------------------

--
-- Structure de la table `podcasts`
--

CREATE TABLE `podcasts` (
    `podcast_id` bigint NOT NULL,
    `creator_id` bigint NOT NULL,
    `title` varchar(255) NOT NULL,
    `description` text,
    `cover_url` varchar(255) DEFAULT NULL,
    `created_date` datetime DEFAULT CURRENT_TIMESTAMP
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `podcasts`
--

INSERT INTO
    `podcasts` (
        `podcast_id`,
        `creator_id`,
        `title`,
        `description`,
        `cover_url`,
        `created_date`
    )
VALUES (
        1,
        1,
        'Fleur de grand mères',
        '',
        'uploads/covers/cover_696f3b81b9aa54.06372133.png',
        '2026-01-20 08:23:29'
    ),
    (
        2,
        1,
        'Rond points et jardin',
        'Aujourd\'hui nous parlerons de fleur que l\'on retrouve partout',
        'uploads/covers/cover_696f3c3e432193.50906267.png',
        '2026-01-20 08:26:38'
    ),
    (
        3,
        1,
        'Fleurs inconnus',
        'Dans cet épisode de Le langage des fleurs, je vous invite à quitter les sentiers les plus fréquentés du monde floral pour partir à la découverte de deux plantes aussi fascinantes que méconnues : la digitale pourpre et le lis martagon. Loin des fleurs classiques que l’on retrouve dans les bouquets du quotidien, ces deux espèces racontent une autre histoire, plus sauvage, plus mystérieuse, où la beauté se mêle au respect et à la prudence.\r\n\r\nLa digitale pourpre, haute et majestueuse, se dresse souvent dans les clairières et les lisières de forêt. Ses longues hampes florales, couvertes de clochettes violettes délicatement tachetées, attirent immédiatement le regard. Mais derrière cette apparence presque féerique se cache une plante redoutable : toutes ses parties sont toxiques. Depuis des siècles, la digitale incarne cette dualité troublante entre le poison et le remède, car c’est aussi grâce à elle que la médecine moderne a développé des traitements essentiels pour le cœur. Elle symbolise la séduction, le danger et l’équilibre fragile entre fascination et prudence.\r\n\r\nÀ l’opposé de cette présence imposante, le lis martagon se fait plus discret. Fleur sauvage des prairies de montagne et des forêts claires, il ne se dévoile qu’à ceux qui prennent le temps d’observer. Ses fleurs pendantes, aux pétales recourbés vers l’arrière et teintées de rose violacé, dégagent une élégance rare et un parfum subtil. Longtemps associé au raffinement et à la noblesse cachée, le lis martagon est aujourd’hui une espèce protégée dans plusieurs régions, rappelant l’importance de préserver les trésors fragiles de notre patrimoine naturel.\r\n\r\nTout au long de cet épisode, je vous propose une immersion sensible dans l’univers de ces deux fleurs singulières. Ensemble, elles racontent la force de la nature sauvage, son équilibre délicat et la richesse symbolique qu’elle offre à qui sait l’écouter. La digitale pourpre nous apprend le respect face à ce qui est puissant et dangereux, tandis que le lis martagon nous invite à ralentir et à apprécier la beauté discrète et éphémère.\r\n\r\nUn épisode contemplatif et passionné, destiné à celles et ceux qui souhaitent découvrir les fleurs autrement, non pas seulement comme des éléments décoratifs, mais comme de véritables témoins de notre lien profond avec la nature.',
        'uploads/covers/cover_696f3ce2ce0de5.89280483.png',
        '2026-01-20 08:29:22'
    );

-- --------------------------------------------------------

--
-- Structure de la table `podcast_creators`
--

CREATE TABLE `podcast_creators` (
    `creator_id` bigint NOT NULL,
    `user_id` bigint DEFAULT NULL,
    `name` varchar(100) NOT NULL,
    `bio` text,
    `profile_picture` varchar(255) DEFAULT NULL
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `podcast_creators`
--

INSERT INTO
    `podcast_creators` (
        `creator_id`,
        `user_id`,
        `name`,
        `bio`,
        `profile_picture`
    )
VALUES (1, 1, 'Michel', NULL, NULL);

-- --------------------------------------------------------

--
-- Structure de la table `podcast_creator_creates_episode`
--

CREATE TABLE `podcast_creator_creates_episode` (
    `creator_id` bigint NOT NULL,
    `episode_id` bigint NOT NULL,
    `role` varchar(50) DEFAULT 'Host'
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `podcast_creator_creates_episode`
--

INSERT INTO
    `podcast_creator_creates_episode` (
        `creator_id`,
        `episode_id`,
        `role`
    )
VALUES (1, 1, 'Host'),
    (1, 2, 'Host'),
    (1, 3, 'Host');

-- --------------------------------------------------------

--
-- Structure de la table `tracks`
--

CREATE TABLE `tracks` (
    `track_id` bigint NOT NULL,
    `title` varchar(255) NOT NULL,
    `duration` int UNSIGNED DEFAULT NULL,
    `release_date` date DEFAULT NULL,
    `file_url` varchar(255) NOT NULL,
    `genre` varchar(100) DEFAULT NULL,
    `album_id` bigint DEFAULT NULL,
    `user_id` bigint DEFAULT NULL
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `tracks`
--

INSERT INTO
    `tracks` (
        `track_id`,
        `title`,
        `duration`,
        `release_date`,
        `file_url`,
        `genre`,
        `album_id`,
        `user_id`
    )
VALUES (
        1,
        'Trône du B',
        NULL,
        NULL,
        'uploads/music/audio_696f35aad249c2.04541164.mp3',
        'Rap',
        1,
        1
    ),
    (
        2,
        '10 12 14 café',
        NULL,
        NULL,
        'uploads/music/audio_696f35e160f6c6.05176163.mp3',
        'Rap',
        2,
        1
    ),
    (
        3,
        'Ame en fury',
        NULL,
        NULL,
        'uploads/music/audio_696f37eb7a6c31.54365640.mp3',
        'Un genre quelconque',
        3,
        1
    ),
    (
        4,
        'Reine sans courronne',
        NULL,
        NULL,
        'uploads/music/audio_696f38676bf0f8.19884313.mp3',
        'Pop',
        4,
        1
    ),
    (
        5,
        'Lumière noire',
        NULL,
        NULL,
        'uploads/music/audio_696f39bd64a651.29216837.mp3',
        'Chill',
        5,
        1
    );

-- --------------------------------------------------------

--
-- Structure de la table `track_plays`
--

CREATE TABLE `track_plays` (
    `play_id` bigint NOT NULL,
    `track_id` bigint NOT NULL,
    `user_id` bigint DEFAULT NULL,
    `played_at` datetime DEFAULT CURRENT_TIMESTAMP
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Structure de la table `users`
--

CREATE TABLE `users` (
    `user_id` bigint NOT NULL,
    `email` varchar(100) NOT NULL,
    `password` varchar(255) NOT NULL,
    `username` varchar(50) NOT NULL,
    `age` int UNSIGNED DEFAULT NULL,
    `prenom` varchar(50) DEFAULT NULL,
    `nom` varchar(50) DEFAULT NULL,
    `date_created` datetime DEFAULT CURRENT_TIMESTAMP,
    `role` enum(
        'user',
        'artist',
        'creator',
        'admin'
    ) DEFAULT 'user',
    `is_admin` tinyint(1) DEFAULT '0',
    `email_verified` tinyint(1) DEFAULT '0',
    `verification_token` varchar(64) DEFAULT NULL,
    `token_expiry` datetime DEFAULT NULL,
    `reset_token` varchar(64) DEFAULT NULL,
    `reset_token_expiry` datetime DEFAULT NULL,
    `photo` varchar(255) DEFAULT NULL
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `users`
--

INSERT INTO
    `users` (
        `user_id`,
        `email`,
        `password`,
        `username`,
        `age`,
        `prenom`,
        `nom`,
        `date_created`,
        `role`,
        `is_admin`,
        `email_verified`,
        `verification_token`,
        `token_expiry`,
        `reset_token`,
        `reset_token_expiry`,
        `photo`
    )
VALUES (
        1,
        '6j0ltqem4z@xkxkud.com',
        '$2y$10$zQjFlOkYEKspxQPs9W9QbueDCJkvCTGYsQC57FMQVE34uLDkfelt6',
        'Michel',
        28,
        NULL,
        NULL,
        '2026-01-20 07:51:06',
        'user',
        0,
        1,
        NULL,
        NULL,
        NULL,
        NULL,
        NULL
    );

-- --------------------------------------------------------

--
-- Structure de la table `user_favorites_episode`
--

CREATE TABLE `user_favorites_episode` (
    `user_id` bigint NOT NULL,
    `episode_id` bigint NOT NULL,
    `fav_date` datetime DEFAULT CURRENT_TIMESTAMP
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Structure de la table `user_favorites_track`
--

CREATE TABLE `user_favorites_track` (
    `user_id` bigint NOT NULL,
    `track_id` bigint NOT NULL,
    `fav_date` datetime DEFAULT CURRENT_TIMESTAMP
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Structure de la table `user_follows_music_artist`
--

CREATE TABLE `user_follows_music_artist` (
    `user_id` bigint NOT NULL,
    `artist_id` bigint NOT NULL,
    `follow_date` datetime DEFAULT CURRENT_TIMESTAMP
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Structure de la table `user_follows_podcast_creator`
--

CREATE TABLE `user_follows_podcast_creator` (
    `user_id` bigint NOT NULL,
    `creator_id` bigint NOT NULL,
    `follow_date` datetime DEFAULT CURRENT_TIMESTAMP
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_0900_ai_ci;

--
-- Index pour les tables déchargées
--

--
-- Index pour la table `albums`
--
ALTER TABLE `albums`
ADD PRIMARY KEY (`album_id`),
ADD KEY `artist_id` (`artist_id`);

--
-- Index pour la table `episodes`
--
ALTER TABLE `episodes`
ADD PRIMARY KEY (`episode_id`),
ADD KEY `podcast_id` (`podcast_id`);

--
-- Index pour la table `music_artists`
--
ALTER TABLE `music_artists`
ADD PRIMARY KEY (`artist_id`),
ADD KEY `user_id` (`user_id`);

--
-- Index pour la table `music_artist_performs_track`
--
ALTER TABLE `music_artist_performs_track`
ADD PRIMARY KEY (`artist_id`, `track_id`),
ADD KEY `track_id` (`track_id`);

--
-- Index pour la table `playlists`
--
ALTER TABLE `playlists`
ADD PRIMARY KEY (`playlist_id`),
ADD KEY `user_id` (`user_id`);

--
-- Index pour la table `playlist_items`
--
ALTER TABLE `playlist_items`
ADD PRIMARY KEY (`playlist_item_id`),
ADD UNIQUE KEY `playlist_id` (`playlist_id`, `track_id`),
ADD KEY `track_id` (`track_id`);

--
-- Index pour la table `podcasts`
--
ALTER TABLE `podcasts`
ADD PRIMARY KEY (`podcast_id`),
ADD KEY `creator_id` (`creator_id`);

--
-- Index pour la table `podcast_creators`
--
ALTER TABLE `podcast_creators`
ADD PRIMARY KEY (`creator_id`),
ADD KEY `user_id` (`user_id`);

--
-- Index pour la table `podcast_creator_creates_episode`
--
ALTER TABLE `podcast_creator_creates_episode`
ADD PRIMARY KEY (`creator_id`, `episode_id`),
ADD KEY `episode_id` (`episode_id`);

--
-- Index pour la table `tracks`
--
ALTER TABLE `tracks`
ADD PRIMARY KEY (`track_id`),
ADD KEY `album_id` (`album_id`),
ADD KEY `user_id` (`user_id`);

--
-- Index pour la table `track_plays`
--
ALTER TABLE `track_plays`
ADD PRIMARY KEY (`play_id`),
ADD KEY `track_id` (`track_id`),
ADD KEY `user_id` (`user_id`),
ADD KEY `played_at` (`played_at`);

--
-- Index pour la table `users`
--
ALTER TABLE `users`
ADD PRIMARY KEY (`user_id`),
ADD UNIQUE KEY `email` (`email`),
ADD UNIQUE KEY `username` (`username`);

--
-- Index pour la table `user_favorites_episode`
--
ALTER TABLE `user_favorites_episode`
ADD PRIMARY KEY (`user_id`, `episode_id`),
ADD KEY `episode_id` (`episode_id`);

--
-- Index pour la table `user_favorites_track`
--
ALTER TABLE `user_favorites_track`
ADD PRIMARY KEY (`user_id`, `track_id`),
ADD KEY `track_id` (`track_id`);

--
-- Index pour la table `user_follows_music_artist`
--
ALTER TABLE `user_follows_music_artist`
ADD PRIMARY KEY (`user_id`, `artist_id`),
ADD KEY `artist_id` (`artist_id`);

--
-- Index pour la table `user_follows_podcast_creator`
--
ALTER TABLE `user_follows_podcast_creator`
ADD PRIMARY KEY (`user_id`, `creator_id`),
ADD KEY `creator_id` (`creator_id`);

--
-- AUTO_INCREMENT pour les tables déchargées
--

--
-- AUTO_INCREMENT pour la table `albums`
--
ALTER TABLE `albums`
MODIFY `album_id` bigint NOT NULL AUTO_INCREMENT,
AUTO_INCREMENT = 6;

--
-- AUTO_INCREMENT pour la table `episodes`
--
ALTER TABLE `episodes`
MODIFY `episode_id` bigint NOT NULL AUTO_INCREMENT,
AUTO_INCREMENT = 4;

--
-- AUTO_INCREMENT pour la table `music_artists`
--
ALTER TABLE `music_artists`
MODIFY `artist_id` bigint NOT NULL AUTO_INCREMENT,
AUTO_INCREMENT = 2;

--
-- AUTO_INCREMENT pour la table `playlists`
--
ALTER TABLE `playlists`
MODIFY `playlist_id` bigint NOT NULL AUTO_INCREMENT,
AUTO_INCREMENT = 5;

--
-- AUTO_INCREMENT pour la table `playlist_items`
--
ALTER TABLE `playlist_items`
MODIFY `playlist_item_id` bigint NOT NULL AUTO_INCREMENT,
AUTO_INCREMENT = 8;

--
-- AUTO_INCREMENT pour la table `podcasts`
--
ALTER TABLE `podcasts`
MODIFY `podcast_id` bigint NOT NULL AUTO_INCREMENT,
AUTO_INCREMENT = 4;

--
-- AUTO_INCREMENT pour la table `podcast_creators`
--
ALTER TABLE `podcast_creators`
MODIFY `creator_id` bigint NOT NULL AUTO_INCREMENT,
AUTO_INCREMENT = 2;

--
-- AUTO_INCREMENT pour la table `tracks`
--
ALTER TABLE `tracks`
MODIFY `track_id` bigint NOT NULL AUTO_INCREMENT,
AUTO_INCREMENT = 6;

--
-- AUTO_INCREMENT pour la table `track_plays`
--
ALTER TABLE `track_plays`
MODIFY `play_id` bigint NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `users`
--
ALTER TABLE `users`
MODIFY `user_id` bigint NOT NULL AUTO_INCREMENT,
AUTO_INCREMENT = 2;

--
-- Contraintes pour les tables déchargées
--

--
-- Contraintes pour la table `albums`
--
ALTER TABLE `albums`
ADD CONSTRAINT `albums_ibfk_1` FOREIGN KEY (`artist_id`) REFERENCES `music_artists` (`artist_id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `episodes`
--
ALTER TABLE `episodes`
ADD CONSTRAINT `episodes_ibfk_1` FOREIGN KEY (`podcast_id`) REFERENCES `podcasts` (`podcast_id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `music_artists`
--
ALTER TABLE `music_artists`
ADD CONSTRAINT `music_artists_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL;

--
-- Contraintes pour la table `music_artist_performs_track`
--
ALTER TABLE `music_artist_performs_track`
ADD CONSTRAINT `music_artist_performs_track_ibfk_1` FOREIGN KEY (`artist_id`) REFERENCES `music_artists` (`artist_id`) ON DELETE CASCADE,
ADD CONSTRAINT `music_artist_performs_track_ibfk_2` FOREIGN KEY (`track_id`) REFERENCES `tracks` (`track_id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `playlists`
--
ALTER TABLE `playlists`
ADD CONSTRAINT `playlists_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `playlist_items`
--
ALTER TABLE `playlist_items`
ADD CONSTRAINT `playlist_items_ibfk_1` FOREIGN KEY (`playlist_id`) REFERENCES `playlists` (`playlist_id`) ON DELETE CASCADE,
ADD CONSTRAINT `playlist_items_ibfk_2` FOREIGN KEY (`track_id`) REFERENCES `tracks` (`track_id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `podcasts`
--
ALTER TABLE `podcasts`
ADD CONSTRAINT `podcasts_ibfk_1` FOREIGN KEY (`creator_id`) REFERENCES `podcast_creators` (`creator_id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `podcast_creators`
--
ALTER TABLE `podcast_creators`
ADD CONSTRAINT `podcast_creators_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL;

--
-- Contraintes pour la table `podcast_creator_creates_episode`
--
ALTER TABLE `podcast_creator_creates_episode`
ADD CONSTRAINT `podcast_creator_creates_episode_ibfk_1` FOREIGN KEY (`creator_id`) REFERENCES `podcast_creators` (`creator_id`) ON DELETE CASCADE,
ADD CONSTRAINT `podcast_creator_creates_episode_ibfk_2` FOREIGN KEY (`episode_id`) REFERENCES `episodes` (`episode_id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `tracks`
--
ALTER TABLE `tracks`
ADD CONSTRAINT `tracks_ibfk_1` FOREIGN KEY (`album_id`) REFERENCES `albums` (`album_id`) ON DELETE CASCADE,
ADD CONSTRAINT `tracks_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL;

--
-- Contraintes pour la table `track_plays`
--
ALTER TABLE `track_plays`
ADD CONSTRAINT `track_plays_ibfk_1` FOREIGN KEY (`track_id`) REFERENCES `tracks` (`track_id`) ON DELETE CASCADE,
ADD CONSTRAINT `track_plays_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL;

--
-- Contraintes pour la table `user_favorites_episode`
--
ALTER TABLE `user_favorites_episode`
ADD CONSTRAINT `user_favorites_episode_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
ADD CONSTRAINT `user_favorites_episode_ibfk_2` FOREIGN KEY (`episode_id`) REFERENCES `episodes` (`episode_id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `user_favorites_track`
--
ALTER TABLE `user_favorites_track`
ADD CONSTRAINT `user_favorites_track_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
ADD CONSTRAINT `user_favorites_track_ibfk_2` FOREIGN KEY (`track_id`) REFERENCES `tracks` (`track_id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `user_follows_music_artist`
--
ALTER TABLE `user_follows_music_artist`
ADD CONSTRAINT `user_follows_music_artist_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
ADD CONSTRAINT `user_follows_music_artist_ibfk_2` FOREIGN KEY (`artist_id`) REFERENCES `music_artists` (`artist_id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `user_follows_podcast_creator`
--
ALTER TABLE `user_follows_podcast_creator`
ADD CONSTRAINT `user_follows_podcast_creator_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
ADD CONSTRAINT `user_follows_podcast_creator_ibfk_2` FOREIGN KEY (`creator_id`) REFERENCES `podcast_creators` (`creator_id`) ON DELETE CASCADE;

COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */
;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */
;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */
;