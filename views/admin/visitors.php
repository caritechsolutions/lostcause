<?php
$table = function (string $heading, array $rows, string $empty) {
    $max = $rows ? max($rows) : 0; ?>
    <section class="card stack">
        <h2><?= e($heading) ?></h2>
        <?php if (!$rows): ?>
            <p class="muted"><?= e($empty) ?></p>
        <?php else: ?>
            <table class="stats">
                <?php foreach ($rows as $label => $total): ?>
                    <tr><th scope="row"><?= e((string) $label) ?></th><td><meter min="0" max="<?= max(1, (int) $max) ?>" value="<?= (int) $total ?>"></meter></td><td class="right"><?= (int) $total ?></td></tr>
                <?php endforeach; ?>
            </table>
        <?php endif; ?>
    </section>
<?php }; ?>
<div class="page-head"><h1>Visitors</h1></div>
<p class="muted">Visitors are anonymous. The profile answers are optional and are stored without names or contact details.</p>

<div class="stat-tiles">
    <?php foreach ($totals as $label => $value): ?>
        <div class="card stat-tile"><span class="muted"><?= e($label) ?></span><strong><?= (int) $value ?></strong></div>
    <?php endforeach; ?>
</div>

<?php
$table('Where visitors are from', $countries, 'No visitor has given a country yet.');
$table('Age groups', $ages, 'No visitor has given an age group yet.');
$table('Gender', $genders, 'No visitor has given a gender yet.');
$table('Exhibit visits', array_map('intval', $exhibits), 'No exhibits yet.');
?>

<section class="card stack">
    <h2>Recent questions to the guide</h2>
    <?php if (!$questions): ?>
        <p class="muted">No questions yet.</p>
    <?php else: ?>
        <ul class="question-log">
            <?php foreach ($questions as $row): ?>
                <li>
                    <strong><?= e($row['question']) ?></strong>
                    <span><?= e($row['answer']) ?></span>
                    <span class="muted"><?= e($row['title'] ?? 'Whole museum') ?> · <?= e($row['created_at']) ?></span>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>
