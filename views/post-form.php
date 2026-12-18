<section class="card form-card">
    <h1><?= e($title) ?></h1>
    <?php if (!$section): ?>
        <form class="fields" method="get" action="index.php">
            <input type="hidden" name="page" value="create">
            <label>Community
                <select name="section" required>
                    <option value="">Choose a community</option>
                    <?php foreach ($sections as $community): ?>
                        <option value="<?= e($community['id']) ?>"><?= e($community['name']) ?></option>
                    <?php endforeach ?>
                </select>
            </label>
            <button class="button">Continue</button>
        </form>
    <?php else: ?>
        <p class="form-community"><span class="tag"><?= e($sections[$section]['name']) ?></span>
            <?php if (!$id): ?><a href="<?= e(url('create')) ?>">Change community</a><?php endif ?></p>
        <form class="fields" method="post" enctype="multipart/form-data"
              <?= !$id ? 'data-post-draft="' . e($viewer . '-' . $section) . '"' : '' ?>
              action="<?= e($id ? url('edit',['id'=>$id]) : url('create',['section'=>$section])) ?>">
            <?php formToken() ?>
            <label>Title <input name="title" value="<?= e($post['title'] ?? '') ?>" required maxlength="<?= Input::TITLE_LIMIT ?>"></label>
            <label>Text <textarea name="content" rows="4" maxlength="<?= Input::BODY_LIMIT ?>"><?= e($post['content'] ?? '') ?></textarea></label>
            <label>Link <input name="link" type="url" maxlength="<?= Input::LINK_LIMIT ?>" value="<?= e($post['link'] ?? '') ?>"></label>
            <label>Photo or video <input type="file" name="media" accept="image/jpeg,image/png,image/webp,video/mp4,video/webm"></label>
            <?php if (!empty($post['media'])): ?><label class="check"><input type="checkbox" name="remove_media"> Remove current media</label><?php endif ?>
            <label>Post audience
                <select name="visibility">
                    <?php foreach (['members'=>'Signed-in members','public'=>'Public','mutual'=>'Mutual followers','private'=>'Only me'] as $key=>$label): ?>
                        <option value="<?= e($key) ?>" <?= ($post['visibility'] ?? 'members') === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach ?>
                </select>
            </label>
            <fieldset>
                <legend>Community details <span class="hint">(optional)</span></legend>
                <?php foreach ($fields as $field): ?>
                    <label><?= e($field['name']) ?>
                        <input name="values[<?= e($field['id']) ?>]" value="<?= e($values[$field['id']] ?? '') ?>"
                               maxlength="<?= Input::VALUE_LIMIT ?>">
                    </label>
                <?php endforeach ?>
            </fieldset>
            <?php if (!$id): ?><p class="hint">Publishing joins the selected community if you are not already a member.</p><?php endif ?>
            <?php if ($canAnnounce): ?><label class="check"><input type="checkbox" name="announcement"> Notify members of this announcement</label><?php endif ?>
            <?php if (!$id): ?>
                <div class="actions"><button class="quiet" type="button" id="clear-draft" hidden>Clear draft</button>
                    <span class="hint" id="draft-status" role="status"></span></div>
            <?php endif ?>
            <button class="button"><?= $id ? 'Save changes' : 'Publish post' ?></button>
        </form>
    <?php endif ?>
</section>
