<?php
if (!isset($pdo,$user) || !isAdmin($user)) { http_response_code(403); exit('Access denied.'); }
$full=(int)$user['PermissionLevel']>=2;
$id=filter_var($_GET['edit'] ?? '',FILTER_VALIDATE_INT); $game=null; $releases=[]; $genres=[]; $studios=[];
if ($id) { $q=$pdo->prepare('SELECT GameID,Name,EarlyAccess FROM Game WHERE GameID=?'); $q->execute([$id]); $game=$q->fetch() ?: null; }
if ($full) {
    $platforms=$pdo->query('SELECT PlatformID,Name FROM Platform ORDER BY Name')->fetchAll();
    $publishers=$pdo->query('SELECT PublisherID,Name FROM Publisher ORDER BY Name')->fetchAll();
    $studioOptions=$pdo->query('SELECT StudioID,Name FROM Dev_Studio ORDER BY Name')->fetchAll();
    $genreOptions=$pdo->query('SELECT DISTINCT GenreType FROM Genre ORDER BY GenreType')->fetchAll(PDO::FETCH_COLUMN);
    if ($game) {
        $q=$pdo->prepare('SELECT * FROM Played_On WHERE GameID=? ORDER BY PlatformID'); $q->execute([$id]); foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $r) $releases[$r['PlatformID']]=$r;
        $q=$pdo->prepare('SELECT GenreType FROM Genre WHERE GameID=?'); $q->execute([$id]); $genres=$q->fetchAll(PDO::FETCH_COLUMN);
        $q=$pdo->prepare('SELECT StudioID,Focus FROM Creates WHERE GameID=?'); $q->execute([$id]); $studios=$q->fetchAll();
    }
}
function compactOptions($rows,$key,$selected=null) { foreach($rows as $r) { ?><option value="<?=escape($r[$key])?>" <?= (string)$selected===(string)$r[$key]?'selected':'' ?>><?=escape($r['Name'])?></option><?php } }
function compactFlags() { ?><option value="">Unknown</option><option value="0">No</option><option value="1">Yes</option><?php }
function compactStudio($i,$r,$options) { $p='studios['.$i.']'; ?><div class="ce-studio"><label>Studio<select name="<?=$p?>[studio]" data-new-select><option value="">Select studio</option><option value="new">+ New studio</option><?php compactOptions($options,'StudioID',$r['StudioID']??null); ?></select></label><div data-new-fields hidden><label>Studio name<input name="<?=$p?>[studio_name]" maxlength="150"></label><label>Address<input name="<?=$p?>[studio_address]" maxlength="255"></label></div><label>Focus<input name="<?=$p?>[focus]" maxlength="50" value="<?=escape($r['Focus']??'')?>"></label><button type="button" data-remove>Remove studio</button></div><?php }
?>
<style>
.ce{--label-width:105px;max-width:1200px}.ce-grid{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:20px}.ce-col{min-width:0;display:grid;align-content:start;gap:6px}.ce label:not(.ce-check){display:grid;grid-template-columns:var(--label-width) minmax(0,1fr);align-items:center;gap:6px;margin:0;white-space:nowrap}.ce input:not([type=checkbox]):not([type=hidden]),.ce select,.ce summary{width:100%;min-width:0;box-sizing:border-box;min-height:34px;margin:0}.ce input[type=file]{font-size:13px}.ce hr{margin:10px 0;border:0;border-top:1px solid var(--border)}.ce-status{margin:6px 0;font-size:13px}.ce-cover{display:flex;gap:8px;align-items:center}.ce-cover img{width:45px;height:64px;object-fit:contain}.ce-cover>div{flex:1;min-width:0}.ce-studio{display:grid;gap:6px}.ce-studio button{justify-self:end;padding:3px 8px}.ce [hidden]{display:none!important}.ce [data-new-fields]{display:grid;gap:6px}.ce details{position:relative;min-width:0}.ce summary{cursor:pointer;border:1px solid var(--border);border-radius:4px;padding:6px;overflow:hidden;text-overflow:ellipsis}.ce-genres{position:absolute;z-index:10;background:var(--surface);color:var(--text);border:1px solid var(--border);max-height:220px;overflow:auto;width:100%;padding:6px;box-sizing:border-box}.ce-check{display:flex;align-items:center;gap:5px;white-space:normal}.ce-matches{display:grid;gap:3px;margin:4px 0}.ce-matches a{display:block;padding:5px;border:1px solid var(--border)}.ce-footer{display:flex;align-items:center;justify-content:space-between;gap:8px}.ce-footer a{margin-right:10px}@media(max-width:700px){.ce-grid{grid-template-columns:1fr;gap:8px}}
</style>
<section class="feature-section ce" id="game-editor"><h3>Game Management</h3>
<?php foreach(['admin_error'=>'error','admin_success'=>'success'] as $key=>$class): if (!empty($_SESSION[$key])): ?><p class="<?=$class?>"><?=escape($_SESSION[$key])?></p><?php unset($_SESSION[$key]); endif; endforeach; ?>
<form method="POST" enctype="multipart/form-data" action="index.php?page=admin" id="ce-form">
<input type="hidden" name="csrf_token" value="<?=escape(csrfToken())?>"><input type="hidden" name="action" value="<?=$game?'edit_game':'add_game'?>"><input type="hidden" name="game_id" value="<?=escape($game['GameID']??'')?>"><input type="hidden" name="release_exists" id="ce-exists" value="0">
<div class="ce-grid"><label>Game<input id="ce-name" name="game_name" required maxlength="200" autocomplete="off" value="<?=escape($game['Name']??'')?>" placeholder="Search or enter game"></label>
<?php if($full): ?><label>Platform<select id="ce-platform" name="platform" required><option value="">Select platform</option><?php foreach($platforms as $p): ?><option value="<?=escape($p['PlatformID'])?>"><?=escape($p['Name'])?><?=isset($releases[$p['PlatformID']])?' (Existing)':''?></option><?php endforeach; ?><option value="new">+ New platform</option></select></label><?php endif; ?></div>
<div id="ce-matches" class="ce-matches" aria-live="polite"></div><div class="ce-status" id="ce-status" aria-live="polite"></div>
<?php if($full): ?><label id="ce-new-platform" hidden>Platform name<input name="platform_name" maxlength="100"></label><?php if(!$game): ?><label class="ce-check" id="ce-confirm" hidden><input type="checkbox" name="confirm_duplicate" value="1"> Create a distinct game even if its name matches</label><?php endif; ?><?php endif; ?>
<hr>
<div class="ce-grid"><div class="ce-col">
<?php if($full): ?><div class="ce-cover"><?php if($game): ?><img src="thumbnail.php?id=<?=escape($game['GameID'])?>" alt="Cover"><?php endif; ?><div><label>Cover<input type="file" name="thumbnail" accept="image/jpeg"></label></div></div><?php endif; ?>
<label>Early Access<select name="early_access"><option value="0">No</option><option value="1" <?=!empty($game['EarlyAccess'])?'selected':''?>>Yes</option></select></label>
<?php if($full): ?><label>Genres<details><summary id="ce-genre-summary">Select genres</summary><div class="ce-genres"><?php foreach($genreOptions as $g): ?><label class="ce-check"><input type="checkbox" data-genre value="<?=escape($g)?>" <?=in_array($g,$genres,true)?'checked':''?>><?=escape($g)?></label><?php endforeach; ?></div></details></label><input type="hidden" name="genres" id="ce-genres" value="<?=escape(implode("\n",$genres))?>">
<div id="ce-studios"><?php foreach($studios?:[[]] as $i=>$r) compactStudio($i,$r,$studioOptions); ?></div><template id="ce-studio-template"><?php compactStudio('__INDEX__',[],$studioOptions); ?></template><div><button type="button" id="ce-add-studio">+ Add studio</button></div><?php endif; ?>
</div><?php if($full): ?><div class="ce-col">
<label>Release Date<input type="date" name="date"></label><label>Publisher<select name="publisher" data-new-select><option value="">Unknown</option><option value="new">+ New publisher</option><?php compactOptions($publishers,'PublisherID'); ?></select></label><div data-new-fields hidden><label>Publisher name<input name="publisher_name" maxlength="150"></label><label>Address<input name="publisher_address" maxlength="150"></label></div>
<label>Online Play<select name="online"><?php compactFlags(); ?></select></label><label>Multiplayer<select name="multi"><?php compactFlags(); ?></select></label><label>Patch<input name="patch" maxlength="64" placeholder="Unknown"></label></div><?php endif; ?></div>
<hr><div class="ce-footer"><span id="ce-mode"></span><div><a href="index.php?page=admin">Clear</a><button type="submit" id="ce-save" <?=(!$full&&!$game)?'disabled':''?>><?=$game?'Save Changes':'Add Game'?></button></div></div></form></section>
<script>
(()=>{const form=document.getElementById('ce-form'), name=document.getElementById('ce-name'), matches=document.getElementById('ce-matches'), status=document.getElementById('ce-status'), save=document.getElementById('ce-save'), mode=document.getElementById('ce-mode');
const game=<?=json_encode($game?['id'=>$game['GameID'],'name'=>$game['Name']]:null,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT)?>, full=<?=$full?'true':'false'?>, releases=<?=json_encode((object)$releases,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_INVALID_UTF8_SUBSTITUTE)?>;
let timer, request, serial=0; const platform=document.getElementById('ce-platform');
function refreshMode(){const existing=!!(platform&&releases[platform.value]);document.getElementById('ce-exists').value=existing?'1':'0';mode.textContent=game?(full?(existing?'Existing release':'New release'):'Existing game'):'New game';save.textContent=game?(full&&!existing?'Add Release':'Save Changes'):'Add Game'; if(game)status.textContent=full?(existing?'Existing game and platform — editing release':'Existing game — select or add a platform'):'Editing existing game';}
function fields(){if(!platform)return;const r=releases[platform.value]||{};for(const [key,col] of Object.entries({date:'ReleaseDate',publisher:'PublisherID',online:'OnlinePlaySupport',multi:'Multiplayer',patch:'Patch'}))form.elements[key].value=r[col]??'';document.getElementById('ce-new-platform').hidden=platform.value!=='new';toggleNew(form.elements.publisher);refreshMode();}
function toggleNew(sel){if(!sel)return;const panel=sel.closest('label').nextElementSibling;if(panel&&panel.matches('[data-new-fields]'))panel.hidden=sel.value!=='new';}
if(platform){const chosen=<?=json_encode((string)($_GET['platform']??array_key_first($releases)??''),JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT)?>;platform.value=chosen; if(platform.selectedIndex<0)platform.value='';platform.addEventListener('change',fields);fields();}else refreshMode();
name.addEventListener('input',()=>{clearTimeout(timer);if(request)request.abort();const n=++serial,q=name.value.trim();matches.replaceChildren();const confirm=document.getElementById('ce-confirm');if(confirm){confirm.hidden=true;confirm.querySelector('input').checked=false;}if(q.length<3){status.textContent='Type at least three characters to find a game.';return;}status.textContent='Checking catalog…';timer=setTimeout(async()=>{request=new AbortController();try{const res=await fetch('admin-lookup.php?q='+encodeURIComponent(q),{signal:request.signal});if(!res.ok)throw Error();const data=await res.json();if(n!==serial)return;matches.replaceChildren();const others=data.filter(g=>!game||String(g.GameID)!==String(game.id));status.textContent=others.length?'Catalog matches — select one to edit.':game?'Editing selected game':'No catalog matches found.';if(confirm)confirm.hidden=!others.length;for(const g of others){const a=document.createElement('a');a.href='index.php?page=admin&edit='+encodeURIComponent(g.GameID);a.textContent=g.Name+' (#'+g.GameID+') — '+(g.platforms.join(', ')||'No releases');matches.append(a);}}catch(e){if(e.name!=='AbortError'&&n===serial)status.textContent='Catalog lookup unavailable; duplicate check still runs on save.';}},300);});
if(!game&&!full){status.textContent='Search and select a game to edit.';save.disabled=true;}
if(full){const genres=()=>{const list=[...form.querySelectorAll('[data-genre]:checked')].map(x=>x.value);document.getElementById('ce-genres').value=list.join('\n');document.getElementById('ce-genre-summary').textContent=list.join(', ')||'Select genres';};genres();let idx=<?=max(1,count($studios))?>;document.getElementById('ce-add-studio').addEventListener('click',()=>{const f=document.getElementById('ce-studio-template').content.cloneNode(true);f.querySelectorAll('[name]').forEach(x=>x.name=x.name.replace('__INDEX__',idx));idx++;document.getElementById('ce-studios').append(f);});form.addEventListener('change',e=>{if(e.target.matches('[data-genre]'))genres();if(e.target.matches('[data-new-select]'))toggleNew(e.target);});form.addEventListener('click',e=>{if(e.target.matches('[data-remove]'))e.target.closest('.ce-studio').remove();});}
})();
</script>

<?php
// Browse releases independently of the live lookup in the editor above.
require_once __DIR__ . '/../includes/table-sort.php';
$browseSearch = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
$browsePlatform = max(0, (int) ($_GET['browse_platform'] ?? 0));
$browseColumns = ['GameName'=>'Game', 'PlatformName'=>'Platform', 'ReleaseDate'=>'Release Date', 'PublisherName'=>'Publisher'];
[$browseSort, $browseDir] = tableSort($browseColumns);
$browseOrder = 'GameName, PlatformName, GameID, PlatformID';
if ($browseSort) {
    $missing = in_array($browseSort, ['PlatformName','PublisherName'], true)
        ? "($browseSort IS NULL OR LOWER(TRIM($browseSort)) IN ('','unknown','n/a','unavailable')) ASC, "
        : ($browseSort === 'ReleaseDate' ? '(ReleaseDate IS NULL) ASC, ' : '');
    $browseOrder = $missing . $browseSort . ' ' . strtoupper($browseDir) . ', ' . $browseOrder;
}
$browseFrom = ' FROM Game g LEFT JOIN Played_On r ON g.GameID=r.GameID LEFT JOIN Platform p ON r.PlatformID=p.PlatformID LEFT JOIN Publisher pub ON r.PublisherID=pub.PublisherID';
$browseWhere = []; $browseParams = [];
if ($browseSearch !== '') { $browseWhere[] = 'g.Name LIKE ?'; $browseParams[] = '%'.$browseSearch.'%'; }
if ($browsePlatform) { $browseWhere[] = 'r.PlatformID=?'; $browseParams[] = $browsePlatform; }
$browseWhereSql = $browseWhere ? ' WHERE '.implode(' AND ', $browseWhere) : '';
$stmt = $pdo->prepare('SELECT COUNT(*)'.$browseFrom.$browseWhereSql);
$stmt->execute($browseParams);
$browseTotal = (int)$stmt->fetchColumn();
$browsePages = max(1, (int)ceil($browseTotal/25));
$browsePage = min($browsePages,max(1,(int)($_GET['p']??1)));
$browseOffset = ($browsePage-1)*25;
$stmt = $pdo->prepare('SELECT g.GameID,g.Name AS GameName,r.PlatformID,p.Name AS PlatformName,r.ReleaseDate,pub.Name AS PublisherName'.$browseFrom.$browseWhereSql." ORDER BY $browseOrder LIMIT 25 OFFSET $browseOffset");
$stmt->execute($browseParams);
$browseRows = $stmt->fetchAll();
$browsePlatforms = $full ? $platforms : $pdo->query('SELECT PlatformID,Name FROM Platform ORDER BY Name')->fetchAll();
$browseQuery = ['page'=>'admin','q'=>$browseSearch,'browse_platform'=>$browsePlatform,'sort'=>$browseSort,'dir'=>$browseDir];
if ($game) { $browseQuery['edit']=$game['GameID']; if(isset($_GET['platform']) && is_scalar($_GET['platform'])) $browseQuery['platform']=$_GET['platform']; }
$browseUrl = static function(array $changes=[],string $anchor='game-search') use ($browseQuery) { return 'index.php?'.http_build_query(array_replace($browseQuery,$changes)).'#'.$anchor; };
?>
<section class="feature-section" id="game-search">
    <h3>Game Search</h3>
    <form method="GET" action="index.php#game-search" class="search-bar">
        <?php foreach ($browseQuery as $key=>$value): if(in_array($key,['q','browse_platform'],true)) continue; ?>
        <input type="hidden" name="<?=escape($key)?>" value="<?=escape($value)?>">
        <?php endforeach; ?>
        <input type="search" name="q" aria-label="Search games" placeholder="Search games..." value="<?=escape($browseSearch)?>">
        <select name="browse_platform" aria-label="Filter platform"><option value="0">All Platforms</option>
            <?php compactOptions($browsePlatforms,'PlatformID',$browsePlatform); ?>
        </select>
        <button type="submit">Search</button>
        <a href="<?=escape($browseUrl(['q'=>'','browse_platform'=>0,'sort'=>'','dir'=>'','p'=>1]))?>">Clear</a>
    </form>
    <p><?=number_format($browseTotal)?> matching catalog entries</p>
    <?php if (!$browseRows): ?><p class="empty-state">No matching games found.</p><?php else: ?>
    <div class="table-container"><table>
        <thead><tr>
            <?php foreach($browseColumns as $column=>$label):
                $state=$browseSort===$column?$browseDir:'';
                $next=$state==='asc'?'desc':($state==='desc'?'':'asc');
                $aria=$state==='asc'?'ascending':($state==='desc'?'descending':'none');
            ?>
            <th class="sortable-heading" scope="col" aria-sort="<?=$aria?>"><a href="<?=escape($browseUrl(['sort'=>$next?$column:'','dir'=>$next,'p'=>1]))?>"><?=escape($label)?> <span aria-hidden="true"><?=$state==='asc'?'&#9650;':($state==='desc'?'&#9660;':'&#8597;')?></span></a></th>
            <?php endforeach; ?><th>Action</th>
        </tr></thead>
        <tbody><?php foreach($browseRows as $row): ?>
            <tr>
                <td><a class="community-game" href="<?=escape($browseUrl(['edit'=>$row['GameID'],'platform'=>$row['PlatformID']??'','p'=>$browsePage],'game-editor'))?>"><img src="thumbnail.php?id=<?=escape($row['GameID'])?>" alt="" width="45" height="64" loading="lazy"><?=escape($row['GameName'])?></a></td>
                <td><?=escape($row['PlatformName']??'Unknown')?></td>
                <td><?=escape($row['ReleaseDate']??'Unknown')?></td>
                <td><?=escape($row['PublisherName']??'Unknown')?></td>
                <td><a href="<?=escape($browseUrl(['edit'=>$row['GameID'],'platform'=>$row['PlatformID']??'','p'=>$browsePage],'game-editor'))?>">Edit</a></td>
            </tr>
        <?php endforeach; ?></tbody>
    </table></div>
    <div class="pagination">
        <?php if($browsePage>1): ?><a href="<?=escape($browseUrl(['p'=>$browsePage-1]))?>">Previous</a><?php endif; ?>
        <span>Page <?=$browsePage?> of <?=$browsePages?></span>
        <?php if($browsePage<$browsePages): ?><a href="<?=escape($browseUrl(['p'=>$browsePage+1]))?>">Next</a><?php endif; ?>
    </div>
    <?php endif; ?>
</section>
