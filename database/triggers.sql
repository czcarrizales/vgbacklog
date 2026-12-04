-- Phase 4.4.2 - Library History Table

CREATE TABLE Library_History (
    HistoryID INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    UserID INT UNSIGNED NOT NULL,
    GameID INT UNSIGNED NOT NULL,
    PlatformID INT UNSIGNED NOT NULL,
    ActionType ENUM('INSERT', 'UPDATE', 'DELETE') NOT NULL,
    OldPlayTime INT UNSIGNED,
    NewPlayTime INT UNSIGNED,
    OldLastTimePlayed DATETIME,
    NewLastTimePlayed DATETIME,
    ActionTime DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX (UserID)
) ENGINE=InnoDB;

-- INSERT Trigger

DELIMITER //

CREATE TRIGGER trg_library_insert
AFTER INSERT ON Library
FOR EACH ROW
BEGIN
    INSERT INTO Library_History (
        UserID,
        GameID,
        PlatformID,
        ActionType,
        NewPlayTime,
        NewLastTimePlayed
    )
    VALUES (
        NEW.UserID,
        NEW.GameID,
        NEW.PlatformID,
        'INSERT',
        NEW.PlayTime,
        NEW.LastTimePlayed
    );
END //

DELIMITER ;

-- UPDATE Trigger

DELIMITER //

CREATE TRIGGER trg_library_update
AFTER UPDATE ON Library
FOR EACH ROW
BEGIN
    INSERT INTO Library_History (
        UserID,
        GameID,
        PlatformID,
        ActionType,
        OldPlayTime,
        NewPlayTime,
        OldLastTimePlayed,
        NewLastTimePlayed
    )
    VALUES (
        NEW.UserID,
        NEW.GameID,
        NEW.PlatformID,
        'UPDATE',
        OLD.PlayTime,
        NEW.PlayTime,
        OLD.LastTimePlayed,
        NEW.LastTimePlayed
    );
END //

DELIMITER ;

-- DELETE Trigger

DELIMITER //

CREATE TRIGGER trg_library_delete
AFTER DELETE ON Library
FOR EACH ROW
BEGIN
    INSERT INTO Library_History (
        UserID,
        GameID,
        PlatformID,
        ActionType,
        OldPlayTime,
        OldLastTimePlayed
    )
    VALUES (
        OLD.UserID,
        OLD.GameID,
        OLD.PlatformID,
        'DELETE',
        OLD.PlayTime,
        OLD.LastTimePlayed
    );
END //

DELIMITER ;