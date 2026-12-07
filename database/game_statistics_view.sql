-- Community statistics view and supporting index.
-- Apply deliberately to install or update the view; existing Artemis database already has these objects.
CREATE OR REPLACE VIEW vw_game_statistics AS
SELECT
    g.GameID,
    g.Name AS GameName,
    ge.Genres,
    COALESCE(s.TotalOwners, 0) AS TotalOwners,
    s.NeverPlayedPercent,
    s.AvgPlayTimeHours,
    COALESCE(s.ActivePlayers30Days, 0) AS ActivePlayers30Days,
    s.AvgDaysSinceLastPlayed
FROM Game g
LEFT JOIN (
    SELECT
        GameID,
        COUNT(*) AS TotalOwners,
        ROUND(100.0 * AVG(TotalPlayTime = 0), 2)
            AS NeverPlayedPercent,
        ROUND(AVG(CASE WHEN TotalPlayTime > 0
            THEN TotalPlayTime END) / 60, 2)
            AS AvgPlayTimeHours,
        COUNT(CASE WHEN TotalPlayTime > 0
            AND LastPlayed >= NOW() - INTERVAL 30 DAY
            THEN 1 END)
            AS ActivePlayers30Days,
        ROUND(AVG(CASE WHEN TotalPlayTime > 0
            THEN DATEDIFF(NOW(), LastPlayed) END), 2)
            AS AvgDaysSinceLastPlayed
    FROM (
        SELECT
            GameID,
            UserID,
            SUM(PlayTime) AS TotalPlayTime,
            MAX(LastTimePlayed) AS LastPlayed
        FROM Library
        GROUP BY GameID, UserID
    ) l
    GROUP BY GameID
) s ON g.GameID = s.GameID
LEFT JOIN (
    SELECT
        GameID,
        GROUP_CONCAT(DISTINCT GenreType
            ORDER BY GenreType SEPARATOR ', ') AS Genres
    FROM Genre
    GROUP BY GameID
) ge ON g.GameID = ge.GameID;

-- Supporting game-centric library index
CREATE INDEX IF NOT EXISTS idx_Library_GameUser
ON Library (GameID, UserID);
