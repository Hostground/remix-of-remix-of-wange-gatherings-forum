<?php forum_nav(); ?>
<div class="forum-compose"><a href="/forum/c/<?= (int)$cat['id'] ?>">← <?= e($cat['name']) ?></a><h1>Nieuw onderwerp</h1>
<form method="post" enctype="multipart/form-data" class="form"><?= csrf_field() ?>
<label>Titel<input name="title" required maxlength="200" value="<?= e($_POST['title']??'') ?>"></label>
<label>Label<select name="tag"><option value="">Geen label</option><?php foreach(FORUM_TAGS as $v=>$l): ?><option value="<?= $v ?>" <?= ($_POST['tag']??'')===$v?'selected':'' ?>><?= $l ?></option><?php endforeach; ?></select></label>
<div class="editor"><?php require __DIR__.'/editor.php'; ?><label>Bericht<textarea name="body" rows="8" required><?= e($_POST['body']??'') ?></textarea></label></div>
<?php if($canUpload): ?><label>Foto’s<input type="file" name="photos[]" accept="image/jpeg,image/png,image/webp,image/gif" multiple></label><?php endif; ?>
<details <?= !empty($_POST['question'])?'open':'' ?>><summary>Peiling toevoegen</summary><div class="form">
<label>Vraag<input name="question" maxlength="200" value="<?= e($_POST['question']??'') ?>"></label>
<label>Antwoorden (één per regel)<textarea name="options" rows="4"><?= e($_POST['options']??'') ?></textarea></label></div></details>
<label class="check"><input type="checkbox" name="rsvp" <?= isset($_POST['rsvp'])?'checked':'' ?>>Aanwezigheidslijst toevoegen</label>
<button class="btn">Plaatsen</button></form></div>
