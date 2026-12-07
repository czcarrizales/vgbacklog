<?php
require __DIR__.'/includes/auth.php';
$pdo=require __DIR__.'/includes/database.php';
$user=currentUser($pdo);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
if (!isAdmin($user)) { http_response_code(403); echo '{}'; exit; }
session_write_close();
$q=trim(is_string($_GET['q'] ?? null)?$_GET['q']:'');
if (strlen($q)<3 || strlen($q)>800) { echo '[]'; exit; }
$stmt=$pdo->prepare('SELECT GameID,Name FROM Game WHERE Name LIKE ? ORDER BY (Name = ?) DESC,Name,GameID LIMIT 8');
$stmt->execute(['%'.$q.'%',$q]);
$games=$stmt->fetchAll(PDO::FETCH_ASSOC);
$stmt=$pdo->prepare('SELECT p.Name FROM Played_On r JOIN Platform p ON p.PlatformID=r.PlatformID WHERE r.GameID=? ORDER BY p.Name');
foreach ($games as &$g) { $stmt->execute([$g['GameID']]); $g['platforms']=$stmt->fetchAll(PDO::FETCH_COLUMN); } unset($g);
echo json_encode($games,JSON_INVALID_UTF8_SUBSTITUTE);
