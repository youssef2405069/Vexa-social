<section class="card form-card">
    <h1>Edit profile</h1>
    <form class="fields" method="post" action="<?= e(url('profile-settings')) ?>">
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
        <button class="button">Save profile</button>
    </form>
</section>
