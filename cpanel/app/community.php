<?php
declare(strict_types=1);
const FORUM_TAGS = ['idee'=>'Idee','vraag'=>'Vraag','verslag'=>'Verslag','opgelost'=>'Opgelost'];
const REACTIONS = ['like'=>'👍','heart'=>'❤️','thanks'=>'🙏'];
const RSVP = ['ja'=>'Ik kom','misschien'=>'Misschien','nee'=>'Niet aanwezig'];

// Escape first; generate only explicitly allowed markup.
function format_inline(string $text): string {
    $parts = preg_split('/(`[^`\n]+`|\[[^\]\n]{1,200}\]\(https?:\/\/[^\s)<>]+\))/', $text, -1, PREG_SPLIT_DELIM_CAPTURE);
    $out = '';
    foreach ($parts as $part) {
        if (preg_match('/^`([^`\n]+)`$/', $part, $m)) $out .= '<code>'.e($m[1]).'</code>';
        elseif (preg_match('/^\[([^\]\n]+)\]\((https?:\/\/[^\s)<>]+)\)$/', $part, $m)) {
            $out .= '<a href="'.e($m[2]).'" rel="nofollow ugc noopener" target="_blank">'.e($m[1]).'</a>';
        } else {
            $safe = e($part);
            $safe = preg_replace('/\*\*\*([^*\n]+)\*\*\*/', '<strong><em>$1</em></strong>', $safe);
            $safe = preg_replace('/\*\*([^\n]+?)\*\*/', '<strong>$1</strong>', $safe);
            $safe = preg_replace('/(?<!\*)\*([^*\n]+)\*(?!\*)/', '<em>$1</em>', $safe);
            $safe = preg_replace('/~~([^\n]+?)~~/', '<s>$1</s>', $safe);
            $out .= $safe;
        }
    }
    return $out;
}
function forum_video_url(string $value): ?string {
    $u = parse_url($value);
    if (!$u || ($u['scheme'] ?? '') !== 'https' || isset($u['user']) || isset($u['pass']) || isset($u['port'])) return null;
    $host = strtolower($u['host'] ?? ''); $path = $u['path'] ?? ''; $id = null;
    if (in_array($host, ['youtube.com','www.youtube.com','m.youtube.com'], true)) {
        if ($path === '/watch') { parse_str($u['query'] ?? '', $query); $id = $query['v'] ?? null; }
        elseif (preg_match('~^/(?:embed|shorts)/([\w-]+)$~', $path, $m)) $id = $m[1];
    } elseif ($host === 'youtu.be') $id = substr($path, 1);
    if (is_string($id) && preg_match('/^[A-Za-z0-9_-]{11}$/D', $id)) return 'https://www.youtube.com/watch?v='.$id;
    if (in_array($host, ['vimeo.com','www.vimeo.com','player.vimeo.com'], true) && preg_match('~^/(?:video/)?([0-9]{1,12})$~D', $path, $m)) return 'https://vimeo.com/'.$m[1];
    return null;
}
function render_post(string $text): string {
    $out=''; $quote=false; $list=''; $lines=explode("\n", str_replace("\r", '', $text));
    $close = function() use (&$out, &$quote, &$list): void {
        if ($quote) { $out.='</blockquote>'; $quote=false; }
        if ($list) { $out.='</'.$list.'>'; $list=''; }
    };
    foreach ($lines as $i=>$line) {
        if (isset($skipUntil) && $i <= $skipUntil) continue;
        if (preg_match('/^`{3,}$/D', $line)) {
            $end = array_search($line, array_slice($lines, $i+1, null, true), true);
            if ($end !== false) {
                $close(); $out.='<pre><code>'.e(implode("\n", array_slice($lines, $i+1, $end-$i-1))).'</code></pre>'; $skipUntil=$end; continue;
            }
        }
        if (preg_match('/^\[video\]\(([^\s]+)\)$/D', $line, $m) && ($url=forum_video_url($m[1]))) {
            $close(); $out.='<div class="forum-video"><button type="button" data-video-url="'.e($url).'">Video laden (YouTube/Vimeo)</button><a href="'.e($url).'" target="_blank" rel="nofollow ugc noopener noreferrer">Video openen</a></div>'; continue;
        }
        if (preg_match('/^(#{2,3}) (.*)$/', $line, $m)) {
            $close(); $tag='h'.strlen($m[1]); $out.='<'.$tag.'>'.format_inline($m[2]).'</'.$tag.'>'; continue;
        }
        $isQuote=str_starts_with($line, '> '); $isBullet=str_starts_with($line, '- ');
        $isOrdered=preg_match('/^([0-9]{1,6})\. (.*)$/', $line, $ordered)===1;
        $type=$isBullet?'ul':($isOrdered?'ol':'');
        if ($quote && !$isQuote) { $out.='</blockquote>'; $quote=false; }
        if ($list && ($list!==$type || $isQuote)) { $out.='</'.$list.'>'; $list=''; }
        if ($isQuote) {
            if (!$quote) { $out.='<blockquote>'; $quote=true; }
            $out.=format_inline(substr($line,2)).'<br>';
        } elseif ($type) {
            if (!$list) { $list=$type; $out.='<'.$type.($isOrdered?' start="'.(int)$ordered[1].'"':'').'>'; }
            $out.='<li>'.format_inline($isBullet?substr($line,2):$ordered[2]).'</li>';
        } else $out.=format_inline($line).'<br>';
    }
    $close(); return $out;
}
function avatar(array $u): string {
    if (!empty($u['avatar'])) return '<img class="avatar" src="/uploads/'.e($u['avatar']).'" alt="" width="44" height="44" loading="lazy">';
    return '<span class="avatar initials" aria-hidden="true">'.e(mb_strtoupper(mb_substr($u['name']??$u['author']??'?',0,2))).'</span>';
}
function role_badge(array $u): string {
    $r=$u['roles']??''; if (is_array($r)) $r=implode(',',$r);
    return str_contains($r,'admin')?'Bestuur':(str_contains($r,'moderator')?'Moderator':'Wange-lid');
}
function notify(int $uid, int $tid, string $text): void {
    if ((int)(current_user()['id']??0)===$uid) return;
    q('INSERT INTO notifications(user_id,topic_id,text) VALUES(?,?,?)',[$uid,$tid,mb_substr($text,0,255)]);
}
function uploads(string $field): array {
    $f=$_FILES[$field]??null; if (!$f) return [];
    $files=[];
    if (!is_array($f['name'])) return $f['error']===UPLOAD_ERR_NO_FILE?[]:[$f];
    foreach ($f['name'] as $i=>$_) if ($f['error'][$i]!==UPLOAD_ERR_NO_FILE) $files[]=['tmp_name'=>$f['tmp_name'][$i],'error'=>$f['error'][$i],'size'=>$f['size'][$i]];
    if (count($files)>4) throw new RuntimeException('Maximaal vier foto’s per bericht.');
    return $files;
}
function save_forum_image(array $f, int $max=1600): string {
    if ($f['error']!==UPLOAD_ERR_OK || $f['size']>5*1024*1024 || !is_uploaded_file($f['tmp_name'])) throw new RuntimeException('Upload mislukt of groter dan 5 MB.');
    $info=@getimagesize($f['tmp_name']);
    if (!$info || !in_array($info['mime'],['image/jpeg','image/png','image/webp','image/gif'],true)) throw new RuntimeException('Alleen JPG, PNG, WEBP of GIF toegestaan.');
    if ($info[0]*$info[1]>24000000) throw new RuntimeException('Afbeelding is te groot (maximaal 24 megapixels).');
    if (!extension_loaded('gd')) throw new RuntimeException('De GD-extensie moet ingeschakeld zijn voor foto’s.');
    $raw=file_get_contents($f['tmp_name']); $src=@imagecreatefromstring($raw);
    if (!$src) throw new RuntimeException('De afbeelding kan niet gelezen worden.');
    $ratio=min(1,$max/$info[0],$max/$info[1]); $w=max(1,(int)round($info[0]*$ratio)); $h=max(1,(int)round($info[1]*$ratio));
    $dst=imagecreatetruecolor($w,$h); imagealphablending($dst,false); imagesavealpha($dst,true);
    imagecopyresampled($dst,$src,0,0,0,0,$w,$h,$info[0],$info[1]);
    $name=bin2hex(random_bytes(16)).'.png';
    if (!imagepng($dst,PUBLIC_DIR.'/uploads/'.$name,7)) throw new RuntimeException('De afbeelding kon niet opgeslagen worden.');
    imagedestroy($src); imagedestroy($dst); return $name;
}
function insert_post(int $tid, int $uid, string $body, bool $allowUploads=true): int {
    $files=[];
    try {
        $incoming=uploads('photos');
        if($incoming && !$allowUploads) throw new RuntimeException('In deze categorie kan je geen foto’s plaatsen.');
        foreach($incoming as $f) $files[]=save_forum_image($f);
        q('INSERT INTO forum_posts(topic_id,user_id,body) VALUES(?,?,?)',[$tid,$uid,$body]); $pid=(int)db()->lastInsertId();
        foreach($files as $file) q('INSERT INTO forum_attachments(post_id,file) VALUES(?,?)',[$pid,$file]);
        q('UPDATE forum_topics SET last_post_at=NOW() WHERE id=?',[$tid]);
        return $pid;
    } catch(Throwable $e) { foreach($files as $file) @unlink(PUBLIC_DIR.'/uploads/'.$file); throw $e; }
}
function forum_nav(): void {
    echo '<nav class="forum-nav" aria-label="Forum"><a href="/forum">Categorieën</a><a href="/forum/activiteit">Nieuwe activiteit</a><a href="/forum/zoeken">Zoeken</a>';
    if(current_user()) echo '<a href="/forum/activiteit?ongelezen=1">Ongelezen</a><a href="/meldingen">Meldingen</a><a href="/berichten">Privéberichten</a>';
    echo '</nav>';
}
