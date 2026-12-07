-- Existing databases only: apply deliberately if thumbnail table is missing.
CREATE TABLE IF NOT EXISTS Game_Thumbnail (
    GameID INT UNSIGNED NOT NULL,
    Thumbnail BLOB NOT NULL,
    PRIMARY KEY (GameID),
    FOREIGN KEY (GameID) REFERENCES Game(GameID)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
