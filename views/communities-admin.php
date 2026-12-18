<?php
$editing = $selected !== null;
$form = $draft + ($selected ?? []);
?>
<div class="admin-dashboard">
    <header class="admin-hero">
        <div>
            <p class="admin-eyebrow">Vexa Admin</p>
            <h1>Manage communities</h1>
            <p>Publish new communities, update their details, and remove communities with no posts.</p>
        </div>
        <div class="admin-actions">
            <a class="button" href="<?= e(url('communities-admin')) ?>">New community</a>
            <a class="quiet" href="<?= e(url('admin')) ?>">Back to administration</a>
        </div>
    </header>

    <div class="community-admin-grid">
        <section class="admin-card">
            <h2>Communities</h2>
            <?php if (!$communities): ?><p class="hint">No communities have been published yet.</p><?php endif; ?>
            <?php foreach ($communities as $community): ?>
                <article class="comment community-admin-row">
                    <div>
                        <strong><?= e($community['name']) ?></strong>
                        <?php if ($community['category']): ?><p class="hint"><?= e($community['category']) ?></p><?php endif; ?>
                        <p class="hint"><?= e($community['post_count']) ?> posts</p>
                    </div>

                    <div class="admin-actions">
                        <a class="quiet" href="<?= e(url('feed', ['section'=>$community['id']])) ?>">View public page</a>
                        <a class="quiet" href="<?= e(url('communities-admin', ['id'=>$community['id']])) ?>">Edit</a>
                        <?php if ((int)$community['post_count'] === 0): ?>
                            <?php actionButton('community-delete', 'Delete community', (int)$community['id'], true); ?>
                        <?php else: ?>
                            <span class="hint">Deletion unavailable while posts exist</span>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </section>

        <section class="admin-card">
            <h2><?= $editing ? 'Edit community' : 'Publish a community' ?></h2>
            <?php if ($editing && $selected['image']): ?>
                <img class="community-cover" src="<?= e(url('community-image', ['id'=>$selected['id']])) ?>"
                     alt="Current image for <?= e($selected['name']) ?>">
            <?php endif; ?>

            <form class="fields" method="post" enctype="multipart/form-data"
                  action="<?= e(url($editing ? 'community-edit' : 'community-create')) ?>">
                <?php formToken(); ?>
                <?php if ($editing): ?>
                    <input type="hidden" name="id" value="<?= e($selected['id']) ?>">
                <?php endif; ?>

                <label>Community name
                    <input name="name" required maxlength="40" value="<?= e($form['name'] ?? '') ?>">
                </label>
                <label>Description
                    <textarea name="description" required maxlength="240" rows="4"><?= e($form['description'] ?? '') ?></textarea>
                </label>
                <label>Category (optional)
                    <input name="category" maxlength="60" value="<?= e($form['category'] ?? '') ?>">
                </label>
                <label>Cover image (optional)
                    <input type="file" name="image" accept="image/jpeg,image/png,image/webp">
                </label>
                <label>Community icon <input type="file" name="icon" accept="image/jpeg,image/png,image/webp"></label>
                <?php if ($editing && $selected['icon_image']): ?><label class="check"><input type="checkbox" name="remove_icon"> Remove icon</label><?php endif ?>
                <label>Directory visibility
                    <select name="listing">
                        <option value="listed">Listed</option>
                        <option value="unlisted" <?= ($form['listing'] ?? ((int)($form['listed'] ?? 1) ? 'listed' : 'unlisted')) === 'unlisted' ? 'selected' : '' ?>>Unlisted</option>
                    </select>
                </label>
                <p class="hint">Unlisted communities are hidden from the directory. People with the link can still open them.</p>
                <label>Rules<textarea name="rules" rows="4" maxlength="1500"><?= e($form['rules'] ?? '') ?></textarea></label>
                <?php if ($editing): ?><a href="<?= e(url('community-manage',['id'=>$selected['id']])) ?>">Manage members and posts</a><?php endif ?>
                <p class="hint">Use a JPG, PNG or WebP image up to 5 MB.</p>
                <?php if ($editing && $selected['image']): ?>
                    <label class="check">
                        <input type="checkbox" name="remove_image" <?= isset($draft['remove_image']) ? 'checked' : '' ?>>
                        Remove the current image
                    </label>
                <?php endif; ?>
                <button class="button" type="submit"><?= $editing ? 'Save changes' : 'Publish community' ?></button>
            </form>
        </section>
    </div>
</div>
