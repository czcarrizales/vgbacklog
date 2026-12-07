<?php
if (!isset($pdo, $user) || !isAdmin($user)) { http_response_code(403); exit('Access denied.'); }
$action = $_POST['action'] ?? '';
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !in_array($action, ['add_game','edit_game'], true)) return;
verifyCsrf();
$full = (int)$user['PermissionLevel'] >= 2;
$gameId = null;
function adminId($v, $optional = false) {
    if ($optional && $v === '') return null;
    $id = filter_var($v, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1,'max_range'=>4294967295]]);
    if (!$id) throw new InvalidArgumentException('Invalid selection.');
    return $id;
}
function adminText($v, $max, $required = false) {
    if (!is_string($v)) throw new InvalidArgumentException('Invalid text.');
    $v = trim($v);
    if (($required && $v === '') || !preg_match('/\A.{0,'.$max.'}\z/us', $v)) throw new InvalidArgumentException('Invalid text length.');
    return $v === '' ? null : $v;
}
function adminFlag($v, $nullable = true) {
    if ($nullable && $v === '') return null;
    if (!in_array($v, ['0','1'], true)) throw new InvalidArgumentException('Invalid Yes/No value.');
    return (int)$v;
}
function adminDate($v) {
    if ($v === '') return null;
    if (!is_string($v) || !preg_match('/\A(\d{4})-(\d{2})-(\d{2})\z/', $v, $m) || !checkdate((int)$m[2],(int)$m[3],(int)$m[1]) || (int)$m[1]<1000) throw new InvalidArgumentException('Invalid release date.');
    return $v;
}
function adminRows($v) {
    if (!is_array($v) || count($v)>200) throw new InvalidArgumentException('Invalid number of rows.');
    foreach ($v as $r) if (!is_array($r)) throw new InvalidArgumentException('Invalid row.');
    return $v;
}
function adminLookup($pdo,$kind,$value,$required,$row=null) {
    $row=$row ?? $_POST;
    if ($value !== 'new') return adminId($value,!$required);
    $map=['platform'=>['Platform','PlatformID',100],'publisher'=>['Publisher','PublisherID',150],'studio'=>['Dev_Studio','StudioID',150]];
    [$table,$key,$max]=$map[$kind];
    $name=adminText($row[$kind.'_name'] ?? '',$max,true);
    $q=$pdo->prepare("SELECT $key FROM $table WHERE Name=? LIMIT 1"); $q->execute([$name]);
    if ($q->fetchColumn()) throw new InvalidArgumentException('That '.$kind.' already exists. Select the existing entry.');
    if ($kind==='publisher') $pdo->prepare('INSERT INTO Publisher (Name,Address) VALUES (?,?)')->execute([$name,adminText($row['publisher_address'] ?? '',150)]);
    else $pdo->prepare("INSERT INTO $table (Name) VALUES (?)")->execute([$name]);
    $id=(int)$pdo->lastInsertId();
    if ($kind==='studio' && ($address=adminText($row['studio_address'] ?? '',255))!==null) $pdo->prepare('INSERT INTO Studio_Address (StudioID,Address) VALUES (?,?)')->execute([$id,$address]);
    return $id;
}
try {
    if ($action === 'add_game' && !$full) { http_response_code(403); exit('Insufficient permissions.'); }
    if ($action === 'edit_game') $gameId = adminId($_POST['game_id'] ?? '');
    $name = adminText($_POST['game_name'] ?? '',200,true);
    $early = adminFlag($_POST['early_access'] ?? '',false);
    $pdo->beginTransaction();
    if ($action === 'add_game') {
        $check=$pdo->prepare('SELECT GameID FROM Game WHERE Name=? LIMIT 1'); $check->execute([$name]);
        if ($check->fetchColumn() && empty($_POST['confirm_duplicate'])) throw new InvalidArgumentException('A game with this name exists. Select it or confirm a distinct game.');
        $pdo->prepare('INSERT INTO Game (Name, EarlyAccess, AdminID) VALUES (?, ?, ?)')->execute([$name,$early,$user['AdminID']]);
        $gameId = (int)$pdo->lastInsertId();
    } else {
        $stmt = $pdo->prepare('SELECT GameID FROM Game WHERE GameID = ? FOR UPDATE');
        $stmt->execute([$gameId]);
        if (!$stmt->fetch()) throw new InvalidArgumentException('Game not found.');
        $pdo->prepare('UPDATE Game SET Name=?, EarlyAccess=? WHERE GameID=?')->execute([$name,$early,$gameId]);
    }
    if ($full) {
        $pid = adminLookup($pdo, 'platform', $_POST['platform'] ?? '', true);
        $publisher = adminLookup($pdo, 'publisher', $_POST['publisher'] ?? '', false);
        $stmt=$pdo->prepare('SELECT 1 FROM Played_On WHERE GameID=? AND PlatformID=? FOR UPDATE');
        $stmt->execute([$gameId,$pid]); $exists=(bool)$stmt->fetchColumn();
        if ($exists !== (($_POST['release_exists'] ?? '') === '1')) throw new InvalidArgumentException('Release changed or already exists. Reload the game and select its platform again.');
        $pdo->prepare('INSERT INTO Played_On (GameID,PlatformID,ReleaseDate,PublisherID,OnlinePlaySupport,Multiplayer,Patch) VALUES (?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE ReleaseDate=VALUES(ReleaseDate),PublisherID=VALUES(PublisherID),OnlinePlaySupport=VALUES(OnlinePlaySupport),Multiplayer=VALUES(Multiplayer),Patch=VALUES(Patch)')->execute([$gameId,$pid,adminDate($_POST['date'] ?? ''),$publisher,adminFlag($_POST['online'] ?? ''),adminFlag($_POST['multi'] ?? ''),adminText($_POST['patch'] ?? '',64)]);
        $genres = $_POST['genres'] ?? '';
        if (!is_string($genres) || strlen($genres)>20000) throw new InvalidArgumentException('Invalid genres.');
        $pdo->prepare('DELETE FROM Genre WHERE GameID=?')->execute([$gameId]);
        $stmt = $pdo->prepare('INSERT INTO Genre (GameID,GenreType) VALUES (?,?)');
        foreach (array_unique(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $genres)))) as $genre) $stmt->execute([$gameId,adminText($genre,50,true)]);
        $studios = adminRows($_POST['studios'] ?? []);
        $pdo->prepare('DELETE FROM Creates WHERE GameID=?')->execute([$gameId]);
        $stmt = $pdo->prepare('INSERT INTO Creates (GameID,StudioID,Focus) VALUES (?,?,?)');
        foreach ($studios as $r) {
            $sid = adminLookup($pdo, 'studio', $r['studio'] ?? '', false, $r);
            if ($sid !== null && empty($r['remove'])) $stmt->execute([$gameId,$sid,adminText($r['focus'] ?? '',50)]);
        }
        $upload = $_FILES['thumbnail'] ?? null;
        if ($upload && $upload['error'] !== UPLOAD_ERR_NO_FILE) {
            if ($upload['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($upload['tmp_name']) || $upload['size'] > 65535) throw new InvalidArgumentException('Upload a JPEG no larger than 65,535 bytes.');
            $image = @getimagesize($upload['tmp_name']);
            if (!$image || $image[2] !== IMAGETYPE_JPEG) throw new InvalidArgumentException('Thumbnail must be a JPEG.');
            $bytes = file_get_contents($upload['tmp_name']);
            if ($bytes === false || strlen($bytes)>65535) throw new InvalidArgumentException('Invalid thumbnail.');
            $stmt = $pdo->prepare('INSERT INTO Game_Thumbnail (GameID,Thumbnail) VALUES (?,?) ON DUPLICATE KEY UPDATE Thumbnail=VALUES(Thumbnail)');
            $stmt->bindValue(1,$gameId,PDO::PARAM_INT); $stmt->bindValue(2,$bytes,PDO::PARAM_LOB); $stmt->execute();
        }
    }
    $pdo->commit();
    $_SESSION['admin_success'] = $action === 'add_game' ? 'Game added successfully.' : 'Game updated successfully.';
} catch (InvalidArgumentException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    $_SESSION['admin_error'] = $e->getMessage();
    if ($action === 'add_game') $gameId = null;
} catch (PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    $_SESSION['admin_error'] = 'Unable to save game. Check for duplicate or invalid selections.';
    if ($action === 'add_game') $gameId = null;
}
$query = ['page'=>'admin'];
if ($gameId) $query['edit'] = $gameId;
if (!empty($pid)) $query['platform'] = $pid;
header('Location: index.php?'.http_build_query($query),true,303);
exit;
