<section class="card">
    <h1>Find people</h1>
    <?php if (!$people): ?><p>No other members have joined yet.</p><?php endif ?>
    <ul>
        <?php foreach ($people as $person): ?>
            <li><a href="<?= e(url('profile',['id'=>$person['id']])) ?>"><?= e($person['display']) ?> · @<?= e($person['username']) ?></a></li>
        <?php endforeach ?>
    </ul>
</section>
