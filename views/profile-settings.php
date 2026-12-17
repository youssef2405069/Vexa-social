<section class="card form-card">
    <h1>Edit profile</h1>
    <form class="fields" method="post" action="<?= e(url('profile-settings')) ?>">
        <?php formToken() ?>
        <label>Display name <input name="display" value="<?= e($draft['display'] ?? $account['display']) ?>" required maxlength="60"></label>
        <label>Bio <textarea name="bio" rows="3" maxlength="240"><?= e($draft['bio'] ?? $account['bio']) ?></textarea></label>
        <label>Who can see your bio?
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
