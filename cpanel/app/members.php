<?php
declare(strict_types=1);
$me=require_login(); $uid=(int)$me['id'];
if($s0==='profiel') {
    $id=$s1!==''?(int)$s1:$uid;
    $profile=q("SELECT u.id,u.name,u.avatar,u.bio,u.created_at,u.mail_replies,u.mail_pm,u.newsletter,(SELECT GROUP_CONCAT(role) FROM user_roles r WHERE r.user_id=u.id) roles,(SELECT GROUP_CONCAT(gkey) FROM user_groups g WHERE g.user_id=u.id) member_groups,(SELECT COUNT(*) FROM forum_posts p JOIN forum_topics t ON t.id=p.topic_id WHERE p.user_id=u.id AND p.hidden=0 AND t.hidden=0) post_count FROM users u WHERE u.id=? AND u.blocked=0 AND u.verified=1",[$id])->fetch()?:not_found();
    if(is_post()) {
        csrf_check(); if($id!==$uid) { http_response_code(403); exit('Geen toegang.'); }
        try {
            $name=input('name',100); if(mb_strlen($name)<2) throw new RuntimeException('Vul je naam in.');
            $file=null;
            foreach(uploads('avatar') as $f) $file=save_forum_image($f,400);
            $newAvatar=isset($_POST['remove_avatar'])?null:($file??$profile['avatar']);
            q('UPDATE users SET name=?,bio=?,avatar=?,mail_replies=?,mail_pm=?,newsletter=? WHERE id=?',[$name,input('bio',500),$newAvatar,isset($_POST['mail_replies'])?1:0,isset($_POST['mail_pm'])?1:0,isset($_POST['newsletter'])?1:0,$uid]);
            if($profile['avatar'] && $newAvatar!==$profile['avatar']) @unlink(PUBLIC_DIR.'/uploads/'.$profile['avatar']);
            flash('Profiel opgeslagen.'); redirect('profiel');
        } catch(RuntimeException $e) { flash($e->getMessage(),'err'); }
    }
    view('members/profile',compact('profile','uid'),$profile['name']); return;
}
if($s0==='meldingen') {
    if(is_post()) { csrf_check(); q('UPDATE notifications SET seen=1 WHERE user_id=?',[$uid]); redirect('meldingen'); }
    $notifications=q('SELECT n.*,t.title FROM notifications n JOIN forum_topics t ON t.id=n.topic_id WHERE n.user_id=? AND t.hidden=0 AND t.category_id'.forum_in('read').' ORDER BY n.id DESC LIMIT 100',[$uid])->fetchAll();
    view('members/notifications',compact('notifications'),'Meldingen'); return;
}
if($s0==='berichten') {
    $other=null; $messages=[];
    if($s1!=='') {
        $other=q('SELECT id,name,avatar FROM users WHERE id=? AND id<>? AND verified=1 AND blocked=0',[(int)$s1,$uid])->fetch()?:not_found();
        if(is_post()) {
            csrf_check(); $body=input('body',10000);
            if(mb_strlen($body)<2) flash('Je bericht is leeg.','err');
            elseif(rate_limited('pm',20,10)) flash('Je verstuurt te snel. Probeer later opnieuw.','err');
            else {
                q('INSERT INTO private_messages(sender_id,recipient_id,body) VALUES(?,?,?)',[$uid,$other['id'],$body]); rate_hit('pm');
                $to=q('SELECT id,email,name,mail_pm FROM users WHERE id=?',[$other['id']])->fetch();
                if($to && $to['mail_pm']) queue_mail((int)$to['id'],$to['email'],'Nieuw privébericht van '.$me['name'],"Hallo {$to['name']},\n\n{$me['name']} stuurde je een privébericht op De Bende van Wange.\nLezen en antwoorden: ".cfg('app.url').'/berichten/'.$uid,'pm');
                redirect('berichten/'.$other['id'].'#antwoord');
            }
        }
        // Scope every private-message read and update to the logged-in user.
        $messages=q('SELECT m.*,u.name,u.avatar FROM private_messages m JOIN users u ON u.id=m.sender_id WHERE (m.sender_id=? AND m.recipient_id=?) OR (m.sender_id=? AND m.recipient_id=?) ORDER BY m.id',[$uid,$other['id'],$other['id'],$uid])->fetchAll();
        q('UPDATE private_messages SET seen=1 WHERE sender_id=? AND recipient_id=?',[$other['id'],$uid]);
    }
    $conversations=q('SELECT u.id,u.name,u.avatar,MAX(m.id) latest,SUM(m.recipient_id=? AND m.seen=0) unread FROM private_messages m JOIN users u ON u.id=CASE WHEN m.sender_id=? THEN m.recipient_id ELSE m.sender_id END WHERE (m.sender_id=? OR m.recipient_id=?) AND u.blocked=0 GROUP BY u.id,u.name,u.avatar ORDER BY latest DESC',[$uid,$uid,$uid,$uid])->fetchAll();
    $members=q('SELECT id,name FROM users WHERE id<>? AND blocked=0 AND verified=1 ORDER BY name LIMIT 500',[$uid])->fetchAll();
    view('members/messages',compact('other','messages','conversations','members','uid'),'Privéberichten'); return;
}
not_found();
