<?php forum_nav(); ?>
<div class="author profile-heading"><?= avatar($profile) ?><div><h1><?= e($profile['name']) ?></h1><span class="badge"><?= role_badge($profile) ?></span><?= group_badges($profile['member_groups']) ?> · <?= (int)$profile['post_count'] ?> berichten<br><span class="muted">Lid sinds <?= e(fmt_date($profile['created_at'],false)) ?></span></div></div>
<?php if($uid===(int)$profile['id']): ?><form class="form wide" method="post" enctype="multipart/form-data"><?= csrf_field() ?>
<label>Naam<input name="name" value="<?= e($profile['name']) ?>" required maxlength="100"></label>
<label>Over mij<textarea name="bio" rows="3" maxlength="500"><?= e($profile['bio']) ?></textarea></label>
<label>Profielfoto<input type="file" name="avatar" accept="image/jpeg,image/png,image/webp,image/gif"></label>
<?php if($profile['avatar']): ?><label class="check"><input type="checkbox" name="remove_avatar">Profielfoto verwijderen</label><?php endif; ?>
<fieldset class="panel"><legend>Mails die ik wil krijgen</legend>
<label class="check"><input type="checkbox" name="mail_replies" <?= $profile['mail_replies']?'checked':'' ?>>Nieuwe reacties op onderwerpen die ik volg</label>
<label class="check"><input type="checkbox" name="mail_pm" <?= $profile['mail_pm']?'checked':'' ?>>Nieuwe privéberichten</label>
<label class="check"><input type="checkbox" name="newsletter" <?= $profile['newsletter']?'checked':'' ?>>De nieuwsbrief van De Bende van Wange</label>
</fieldset><button class="btn">Opslaan</button></form>
<?php else: ?><p><?= nl2p($profile['bio']) ?></p><a class="btn" href="/berichten/<?= (int)$profile['id'] ?>">Privébericht sturen</a><?php endif; ?>
