<section class="card form-card">
    <h1>Edit profile</h1>
    <form class="fields" method="post" enctype="multipart/form-data" action="<?= e(url('profile-settings')) ?>">
        <?php formToken() ?>
        <label>Display name <input name="display" value="<?= e($draft['display'] ?? $account['display']) ?>" required maxlength="<?= Input::DISPLAY_LIMIT ?>"></label>
        <label>Bio <textarea name="bio" rows="3" maxlength="<?= Input::BIO_LIMIT ?>"><?= e($draft['bio'] ?? $account['bio']) ?></textarea></label>
        <label>Who can see your display name and bio?
            <select name="privacy">
                <?php foreach (['members'=>'Signed-in members','mutual'=>'Mutual followers','private'=>'Only me'] as $key=>$label): ?>
                    <option value="<?= e($key) ?>" <?= ($draft['privacy'] ?? $account['profile_visibility']) === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach ?>
            </select>
        </label>
        <label>Favorite community
            <select name="favorite">
                <option value="">No preference</option>
                <?php foreach ($sections as $item): ?>
                    <option value="<?= e($item['id']) ?>" <?= (int)($draft['favorite'] ?? $account['favorite_section']) === (int)$item['id'] ? 'selected' : '' ?>><?= e($item['name']) ?></option>
                <?php endforeach ?>
            </select>
        </label>
        <label>Profile picture <input type="file" name="avatar" accept="image/jpeg,image/png,image/webp"></label>
        <?php if ($account['avatar_image']): ?><label class="check"><input type="checkbox" name="remove_avatar"> Remove profile picture</label><?php endif ?>
        <label>Cover image <input type="file" name="cover" accept="image/jpeg,image/png,image/webp"></label>
        <?php if ($account['cover_image']): ?><label class="check"><input type="checkbox" name="remove_cover"> Remove cover image</label><?php endif ?>
        <button class="button">Save profile</button>
    </form>
</section>

<section class="card form-card">
    <h2>Notification preferences</h2>
    <p class="hint">Choose which activity to mute in the notification center.</p>
    <form class="fields" method="post" action="<?= e(url('notice-preferences')) ?>">
        <?php formToken() ?>
        <?php $muted = explode(',',$account['muted_notices']); ?>
        <?php foreach (['follow'=>'Follows','like'=>'Likes','comment'=>'Comments','reply'=>'Replies','mention'=>'Mentions',
            'message'=>'Messages','join'=>'Community joins','announcement'=>'Community announcements'] as $key=>$label): ?>
            <label class="check"><input type="checkbox" name="mute[]" value="<?= e($key) ?>" <?= in_array($key,$muted,true) ? 'checked' : '' ?>><?= e($label) ?></label>
        <?php endforeach ?>
        <button class="button">Save preferences</button>
    </form>
</section>
