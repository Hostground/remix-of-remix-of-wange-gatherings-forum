<?php
declare(strict_types=1);
$isMod=has_role('moderator'); $vis=$isMod?'':' AND t.hidden=0'; $uid=(int)(current_user()['id']??0);
if($s1==='') {
    $all=q("SELECT c.*, s.name section_name, s.sort_order section_sort FROM forum_categories c LEFT JOIN forum_categories pc ON pc.id=c.parent_id LEFT JOIN forum_sections s ON s.id=COALESCE(pc.section_id,c.section_id) WHERE c.id".forum_in('view')." ORDER BY COALESCE(s.sort_order,999999),s.id,c.sort_order,c.name")->fetchAll();
    $readable=array_flip(forum_allowed_ids('read'));
    // Tellingen in één gegroepeerde query.
    $counts=[]; foreach(q("SELECT t.category_id, COUNT(DISTINCT t.id) topics, COUNT(p.id) posts FROM forum_topics t LEFT JOIN forum_posts p ON p.topic_id=t.id AND p.hidden=0 WHERE 1=1$vis GROUP BY t.category_id")->fetchAll() as $r) $counts[(int)$r['category_id']]=$r;
    $byId=[]; foreach($all as $c) $byId[(int)$c['id']]=$c+['children'=>[]];
    $top=[]; foreach($byId as $id=>$c) { if($c['parent_id'] && isset($byId[(int)$c['parent_id']])) $byId[(int)$c['parent_id']]['children'][]=$id; else $top[]=$id; }
    $sections=[];
    foreach($top as $id) {
        $c=$byId[$id]; $ids=array_merge([$id],$c['children']); $rids=array_values(array_filter($ids,fn($x)=>isset($readable[$x])));
        $c['topics']=0; $c['posts']=0; foreach($rids as $x) { $c['topics']+=(int)($counts[$x]['topics']??0); $c['posts']+=(int)($counts[$x]['posts']??0); }
        $c['children']=array_map(fn($x)=>$byId[$x],$c['children']);
        $c['latest']=[];
        if($rids) {
            $limit=max(1,min(10,(int)$c['show_latest']));
            $c['latest']=q("SELECT t.id,t.title,t.last_post_at, EXISTS(SELECT 1 FROM forum_posts p WHERE p.topic_id=t.id AND p.hidden=0 AND p.id>COALESCE(r.last_read_id,0)) unread, (SELECT u.name FROM forum_posts p JOIN users u ON u.id=p.user_id WHERE p.topic_id=t.id AND p.hidden=0 ORDER BY p.id DESC LIMIT 1) author, (SELECT u.avatar FROM forum_posts p JOIN users u ON u.id=p.user_id WHERE p.topic_id=t.id AND p.hidden=0 ORDER BY p.id DESC LIMIT 1) avatar FROM forum_topics t LEFT JOIN forum_reads r ON r.topic_id=t.id AND r.user_id=? WHERE t.category_id IN (".implode(',',array_map('intval',$rids)).")$vis ORDER BY t.last_post_at DESC LIMIT $limit",[$uid])->fetchAll();
        }
        $key=$c['section_name']??'Overige'; $sections[$key][]=$c;
    }
    view('forum/index',compact('sections'),'Forum'); return;
}
if($s1==='zoeken') {
    $term=mb_substr(trim((string)($_GET['q']??'')),0,100); $author=mb_substr(trim((string)($_GET['auteur']??'')),0,100); $tag=(string)($_GET['label']??'');
    if(!isset(FORUM_TAGS[$tag])) $tag='';
    $results=[];
    if($term!=='' || $author!=='' || $tag!=='') {
        $like=fn($v)=>'%'.addcslashes($v,'%_\\').'%';
        $where=['t.hidden=0','p.hidden=0','t.category_id'.forum_in('read')]; $args=[];
        if($term!=='') { $where[]='(t.title LIKE ? OR p.body LIKE ?)'; $args[]=$like($term); $args[]=$like($term); }
        if($author!=='') { $where[]='u.name LIKE ?'; $args[]=$like($author); }
        if($tag!=='') { $where[]='t.tag=?'; $args[]=$tag; }
        $results=q('SELECT t.id topic_id,t.title,t.tag,c.name cat,p.id post_id,p.body,p.created_at,u.name author FROM forum_posts p JOIN forum_topics t ON t.id=p.topic_id JOIN forum_categories c ON c.id=t.category_id JOIN users u ON u.id=p.user_id WHERE '.implode(' AND ',$where).' ORDER BY p.id DESC LIMIT 50',$args)->fetchAll();
    }
    view('forum/search',compact('term','author','tag','results'),'Zoeken in het forum'); return;
}
if($s1==='activiteit') {
    $onlyUnread=isset($_GET['ongelezen']) && $uid;
    $page=max(1,(int)($_GET['pagina']??1)); $off=($page-1)*30;
    $extra=$onlyUnread?' AND EXISTS(SELECT 1 FROM forum_posts p WHERE p.topic_id=t.id AND p.hidden=0 AND p.id>COALESCE(r.last_read_id,0))':'';
    $topics=q("SELECT t.*, c.name cat, u.name author, (SELECT COUNT(*)-1 FROM forum_posts p WHERE p.topic_id=t.id AND p.hidden=0) replies, EXISTS(SELECT 1 FROM forum_posts p WHERE p.topic_id=t.id AND p.hidden=0 AND p.id>COALESCE(r.last_read_id,0)) unread FROM forum_topics t JOIN forum_categories c ON c.id=t.category_id JOIN users u ON u.id=t.user_id LEFT JOIN forum_reads r ON r.topic_id=t.id AND r.user_id=? WHERE 1=1$vis$extra AND t.category_id".forum_in('read')." ORDER BY t.last_post_at DESC LIMIT 31 OFFSET $off",[$uid])->fetchAll();
    $more=count($topics)>30; $topics=array_slice($topics,0,30);
    view('forum/activity',compact('topics','onlyUnread','page','more'),'Nieuwe activiteit'); return;
}
if($s1==='c') {
    $cat=q('SELECT c.*, pc.name parent_name FROM forum_categories c LEFT JOIN forum_categories pc ON pc.id=c.parent_id WHERE c.id=?',[(int)$s2])->fetch()?:not_found();
    $cid=(int)$cat['id'];
    if(!forum_can($cid,'view')) not_found();
    if(!forum_can($cid,'read')) { if(!$uid) require_login(); http_response_code(403); view('forum/denied',compact('cat'),$cat['name']); return; }
    $canStart=forum_can($cid,'start'); $canUpload=forum_can($cid,'upload');
    if($s3==='nieuw') {
        $u=require_login();
        if(!$canStart) { http_response_code(403); view('forum/denied',compact('cat'),'Nieuw onderwerp'); return; }
        if(is_post()) {
            csrf_check(); $title=input('title',200); $body=input('body',20000); $question=input('question',200);
            $options=array_values(array_unique(array_filter(array_map(fn($v)=>mb_substr(trim($v),0,150),explode("\n",input('options',1600))))));
            try {
                if(rate_limited('post',10,10)) throw new RuntimeException('Even geduld voor je opnieuw post.');
                if(mb_strlen($title)<3 || mb_strlen($body)<2) throw new RuntimeException('Geef een titel en een bericht in.');
                if($question!=='' && (count($options)<2 || count($options)>10)) throw new RuntimeException('Vul twee tot tien verschillende antwoordopties in.');
                $tag=input('tag',20); if($tag!=='' && !isset(FORUM_TAGS[$tag])) throw new RuntimeException('Ongeldig label.');
                db()->beginTransaction();
                q('INSERT INTO forum_topics(category_id,user_id,title,tag,rsvp) VALUES(?,?,?,?,?)',[$cat['id'],$u['id'],$title,$tag,isset($_POST['rsvp'])?1:0]);
                $tid=(int)db()->lastInsertId(); insert_post($tid,(int)$u['id'],$body,$canUpload);
                q('INSERT IGNORE INTO forum_follows(user_id,topic_id) VALUES(?,?)',[$u['id'],$tid]);
                if($question!=='') {
                    q('INSERT INTO forum_polls(topic_id,question) VALUES(?,?)',[$tid,$question]);
                    foreach($options as $option) q('INSERT INTO forum_poll_options(topic_id,label) VALUES(?,?)',[$tid,$option]);
                }
                db()->commit(); rate_hit('post'); redirect("forum/t/$tid");
            } catch(RuntimeException $e) { if(db()->inTransaction()) db()->rollBack(); flash($e->getMessage(),'err'); }
        }
        view('forum/new',compact('cat','canUpload'),'Nieuw onderwerp'); return;
    }
    $subs=q('SELECT c.*,(SELECT COUNT(*) FROM forum_topics t WHERE t.category_id=c.id'.$vis.') topics FROM forum_categories c WHERE c.parent_id=? AND c.id'.forum_in('view').' ORDER BY c.sort_order,c.name',[$cid])->fetchAll();
    $sorts=['activiteit'=>'t.last_post_at DESC','nieuw'=>'t.created_at DESC','reacties'=>'replies DESC, t.last_post_at DESC'];
    $sort=(string)($_GET['sorteer']??'activiteit'); if(!isset($sorts[$sort])) $sort='activiteit';
    $page=max(1,(int)($_GET['pagina']??1)); $per=25; $off=($page-1)*$per;
    $total=(int)q("SELECT COUNT(*) FROM forum_topics t WHERE t.category_id=?$vis",[$cid])->fetchColumn();
    $pages=max(1,(int)ceil($total/$per));
    $topics=q("SELECT t.*,u.name author,(SELECT COUNT(*)-1 FROM forum_posts p WHERE p.topic_id=t.id AND p.hidden=0) replies, EXISTS(SELECT 1 FROM forum_posts p WHERE p.topic_id=t.id AND p.hidden=0 AND p.id>COALESCE(r.last_read_id,0)) unread, (SELECT lu.name FROM forum_posts lp JOIN users lu ON lu.id=lp.user_id WHERE lp.topic_id=t.id AND lp.hidden=0 ORDER BY lp.id DESC LIMIT 1) last_author FROM forum_topics t JOIN users u ON u.id=t.user_id LEFT JOIN forum_reads r ON r.topic_id=t.id AND r.user_id=? WHERE t.category_id=?$vis ORDER BY t.pinned DESC,{$sorts[$sort]} LIMIT $per OFFSET $off",[$uid,$cid])->fetchAll();
    view('forum/category',compact('cat','topics','subs','sort','page','pages','canStart'),$cat['name']); return;
}
if($s1==='t') {
    $topic=q("SELECT t.*,c.name cat FROM forum_topics t JOIN forum_categories c ON c.id=t.category_id WHERE t.id=?$vis",[(int)$s2])->fetch()?:not_found();
    $tid=(int)$topic['id']; $cid=(int)$topic['category_id'];
    if(!forum_can($cid,'read')) { if(!$uid && forum_can($cid,'view')) require_login(); not_found(); }
    $canReply=forum_can($cid,'reply'); $canUpload=forum_can($cid,'upload');
    if($s3==='actie') {
        csrf_check(); $u=require_login(); $a=input('a',20); $pid=(int)($_POST['post_id']??0);
        try {
            if(in_array($a,['reply','vote','rsvp'],true) && $topic['locked'] && !$isMod) throw new RuntimeException('Dit onderwerp is gesloten.');
            if($a==='reply' && !$canReply) throw new RuntimeException('Je mag in deze categorie niet reageren.');
            if($a==='reply') {
                $body=input('body',20000);
                if(mb_strlen($body)<2) throw new RuntimeException('Je bericht is leeg.');
                if(rate_limited('post',10,10)) throw new RuntimeException('Even geduld voor je opnieuw post.');
                db()->beginTransaction(); $newPid=insert_post($tid,$uid,$body,$canUpload);
                notify((int)$topic['user_id'],$tid,$u['name'].' reageerde op '.$topic['title']);
                queue_reply_mails($topic,$uid,$u['name'],$newPid);
                q('INSERT IGNORE INTO forum_follows(user_id,topic_id) VALUES(?,?)',[$uid,$tid]);
                db()->commit(); rate_hit('post');
                redirect("forum/t/$tid#p$newPid");
            } elseif($a==='react') {
                if(!q('SELECT 1 FROM forum_posts WHERE id=? AND topic_id=? AND hidden=0',[$pid,$tid])->fetchColumn()) not_found();
                $kind=input('kind',10); if(!isset(REACTIONS[$kind])) throw new RuntimeException('Ongeldige waardering.');
                $old=q('SELECT kind FROM forum_reactions WHERE post_id=? AND user_id=?',[$pid,$uid])->fetchColumn();
                if($old===$kind) q('DELETE FROM forum_reactions WHERE post_id=? AND user_id=?',[$pid,$uid]);
                else q('INSERT INTO forum_reactions(post_id,user_id,kind) VALUES(?,?,?) ON DUPLICATE KEY UPDATE kind=VALUES(kind)',[$pid,$uid,$kind]);
            } elseif($a==='vote') {
                $option=(int)($_POST['option_id']??0);
                if(!q('SELECT 1 FROM forum_poll_options WHERE id=? AND topic_id=?',[$option,$tid])->fetchColumn()) throw new RuntimeException('Kies een antwoord.');
                q('INSERT INTO forum_poll_votes(topic_id,user_id,option_id) VALUES(?,?,?) ON DUPLICATE KEY UPDATE option_id=VALUES(option_id)',[$tid,$uid,$option]);
            } elseif($a==='rsvp') {
                $status=input('status',15);
                if(!$topic['rsvp'] || !isset(RSVP[$status])) throw new RuntimeException('Ongeldige aanwezigheid.');
                q('INSERT INTO forum_rsvps(topic_id,user_id,status) VALUES(?,?,?) ON DUPLICATE KEY UPDATE status=VALUES(status)',[$tid,$uid,$status]);
            } elseif($a==='follow') {
                if(q('DELETE FROM forum_follows WHERE user_id=? AND topic_id=?',[$uid,$tid])->rowCount()) flash('Je volgt dit onderwerp niet meer.');
                else { q('INSERT INTO forum_follows(user_id,topic_id) VALUES(?,?)',[$uid,$tid]); flash('Je volgt dit onderwerp. Bij nieuwe reacties krijg je een mail (aan te passen in je profiel).'); }
            } elseif($a==='tag') {
                if(!$isMod && (int)$topic['user_id']!==$uid) { http_response_code(403); exit('Geen toegang.'); }
                $tag=input('tag',20); if($tag!=='' && !isset(FORUM_TAGS[$tag])) throw new RuntimeException('Ongeldig label.');
                q('UPDATE forum_topics SET tag=? WHERE id=?',[$tag,$tid]);
            } else {
                require_role('moderator');
                match($a) {
                    'pin'=>q('UPDATE forum_topics SET pinned=1-pinned WHERE id=?',[$tid]),
                    'lock'=>q('UPDATE forum_topics SET locked=1-locked WHERE id=?',[$tid]),
                    'hide'=>q('UPDATE forum_topics SET hidden=1-hidden WHERE id=?',[$tid]),
                    'delete'=>q('DELETE FROM forum_topics WHERE id=?',[$tid]),
                    'hidepost'=>q('UPDATE forum_posts SET hidden=1-hidden WHERE id=? AND topic_id=?',[$pid,$tid]),
                    'delpost'=>q('DELETE FROM forum_posts WHERE id=? AND topic_id=?',[$pid,$tid]),
                    default=>null,
                };
                if($a==='delete') redirect('forum/c/'.$topic['category_id']);
            }
        } catch(RuntimeException $e) { if(db()->inTransaction()) db()->rollBack(); flash($e->getMessage(),'err'); }
        redirect("forum/t/$tid".($pid?"#p$pid":""));
    }
    $posts=q("SELECT p.*,u.name author,u.avatar,(SELECT GROUP_CONCAT(role) FROM user_roles ur WHERE ur.user_id=u.id) roles,(SELECT GROUP_CONCAT(gkey) FROM user_groups ug WHERE ug.user_id=u.id) member_groups,(SELECT COUNT(*) FROM forum_posts x JOIN forum_topics xt ON xt.id=x.topic_id WHERE x.user_id=u.id AND x.hidden=0 AND xt.hidden=0) post_count FROM forum_posts p JOIN users u ON u.id=p.user_id WHERE p.topic_id=?".($isMod?'':' AND p.hidden=0').' ORDER BY p.id',[$tid])->fetchAll();
    // One query per collection, not per post.
    $attachments=q('SELECT a.* FROM forum_attachments a JOIN forum_posts p ON p.id=a.post_id WHERE p.topic_id=? AND p.hidden=0',[$tid])->fetchAll();
    $reactions=q('SELECT r.* FROM forum_reactions r JOIN forum_posts p ON p.id=r.post_id WHERE p.topic_id=? AND p.hidden=0',[$tid])->fetchAll();
    $poll=q('SELECT * FROM forum_polls WHERE topic_id=?',[$tid])->fetch();
    $options=$poll?q('SELECT o.*,(SELECT COUNT(*) FROM forum_poll_votes v WHERE v.option_id=o.id) votes FROM forum_poll_options o WHERE o.topic_id=? ORDER BY o.id',[$tid])->fetchAll():[];
    $myVote=q('SELECT option_id FROM forum_poll_votes WHERE topic_id=? AND user_id=?',[$tid,$uid])->fetchColumn();
    $rsvps=$topic['rsvp']?q('SELECT r.*,u.name FROM forum_rsvps r JOIN users u ON u.id=r.user_id WHERE r.topic_id=? ORDER BY u.name',[$tid])->fetchAll():[];
    if($uid && $posts) q('INSERT INTO forum_reads(user_id,topic_id,last_read_id) VALUES(?,?,?) ON DUPLICATE KEY UPDATE last_read_id=GREATEST(last_read_id,VALUES(last_read_id))',[$uid,$tid,max(array_column($posts,'id'))]);
    if($uid) q('UPDATE notifications SET seen=1 WHERE user_id=? AND topic_id=?',[$uid,$tid]);
    $following=$uid && q('SELECT 1 FROM forum_follows WHERE user_id=? AND topic_id=?',[$uid,$tid])->fetchColumn();
    view('forum/topic',compact('topic','posts','isMod','canReply','canUpload','attachments','reactions','poll','options','myVote','rsvps','following'),$topic['title']); return;
}
not_found();
