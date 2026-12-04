-- Phase 4.2.1 - Game Catalog View
-- One row per game-platform combination.

CREATE VIEW vw_game_catalog AS
SELECT
    g.GameID,
    g.Name AS GameName,
    g.EarlyAccess,
    p.PlatformID,
    p.Name AS PlatformName,
    p.Generation,
    po.ReleaseDate,
    po.OnlinePlaySupport,
    po.Multiplayer,
    po.Patch,
    pub.PublisherID,
    pub.Name AS PublisherName
FROM Game g
JOIN Played_On po ON g.GameID = po.GameID
JOIN Platform p ON po.PlatformID = p.PlatformID
LEFT JOIN Publisher pub
    ON po.PublisherID = pub.PublisherID;

-- Phase 4.2.2 - Personal Library View

CREATE VIEW vw_user_library AS
SELECT
    l.UserID,
    l.GameID,
    g.Name AS GameName,
    l.PlatformID,
    p.Name AS PlatformName,
    l.PlayTime,
    l.LastTimePlayed
FROM Library l
JOIN Game g ON l.GameID = g.GameID
JOIN Platform p ON l.PlatformID = p.PlatformID;

-- Phase 4.2.3 - Library Statistics View
CREATE VIEW vw_library_statistics AS
SELECT
    u.UserID,
    COUNT(l.GameID) AS TotalEntries,
    COUNT(DISTINCT l.GameID) AS UniqueGames,
    COUNT(DISTINCT l.PlatformID) AS TotalPlatforms,
    COALESCE(SUM(l.PlayTime), 0) AS TotalPlayTime,
    MAX(l.LastTimePlayed) AS LastPlayed
FROM User u
LEFT JOIN Library l ON u.UserID = l.UserID
GROUP BY u.UserID;