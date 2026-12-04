-- Phase 4.3.1 - Add Library Entry

DELIMITER //

CREATE PROCEDURE sp_add_library_entry(
    IN p_UserID INT UNSIGNED,
    IN p_GameID INT UNSIGNED,
    IN p_PlatformID INT UNSIGNED,
    IN p_PlayTime INT UNSIGNED,
    IN p_LastTimePlayed DATETIME
)
BEGIN
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;

    INSERT INTO Library (
        UserID, GameID, PlatformID,
        PlayTime, LastTimePlayed
    )
    VALUES (
        p_UserID, p_GameID, p_PlatformID,
        p_PlayTime, p_LastTimePlayed
    );

    COMMIT;
END //

DELIMITER ;

-- Phase 4.3.2 - Update Library Entry

DELIMITER //

CREATE PROCEDURE sp_update_library_entry(
    IN p_UserID INT UNSIGNED,
    IN p_GameID INT UNSIGNED,
    IN p_PlatformID INT UNSIGNED,
    IN p_PlayTime INT UNSIGNED,
    IN p_LastTimePlayed DATETIME
)
BEGIN
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;

    UPDATE Library
    SET PlayTime = p_PlayTime,
        LastTimePlayed = p_LastTimePlayed
    WHERE UserID = p_UserID
      AND GameID = p_GameID
      AND PlatformID = p_PlatformID;

    COMMIT;
END //

DELIMITER ;

-- Phase 4.3.3 - Delete Library Entry

DELIMITER //

CREATE PROCEDURE sp_delete_library_entry(
    IN p_UserID INT UNSIGNED,
    IN p_GameID INT UNSIGNED,
    IN p_PlatformID INT UNSIGNED
)
BEGIN
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;

    DELETE FROM Library
    WHERE UserID = p_UserID
      AND GameID = p_GameID
      AND PlatformID = p_PlatformID;

    COMMIT;
END //

DELIMITER ;

-- Phase 4.3.4 - Genre Activity Statistics

DELIMITER //

CREATE PROCEDURE sp_genre_activity_statistics(
    IN p_UserID INT UNSIGNED,
    IN p_StartDate DATE,
    IN p_EndDate DATE
)
BEGIN
    SELECT
        g.GenreType,
        COUNT(DISTINCT l.GameID) AS TotalGames
    FROM Library l
    JOIN Genre g ON l.GameID = g.GameID
    WHERE l.UserID = p_UserID
      AND l.LastTimePlayed >= p_StartDate
      AND l.LastTimePlayed < DATE_ADD(p_EndDate, INTERVAL 1 DAY)
    GROUP BY g.GenreType
    ORDER BY TotalGames DESC, g.GenreType;
END //

DELIMITER ;