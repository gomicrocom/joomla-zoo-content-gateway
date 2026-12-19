<?php
// SPDX-License-Identifier: GPL-3.0-or-later
defined('_JEXEC') or die;

use Gomicrocom\Component\Zoocontentgateway\Administrator\Profile\ProfilePage;
use Gomicrocom\Component\Zoocontentgateway\Administrator\Simulation\SimulationPage;
use Joomla\CMS\Language\Text;

$escape = static fn ($v): string => htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$t = static fn (string $key): string => $escape(Text::_('COM_ZOOCONTENTGATEWAY_' . $key));
?>
<div class="container-fluid">
    <h1><?= $t('CLIENT_PREVIEW') ?>: <?= $escape($profile->name) ?></h1>
    <nav aria-label="<?= $t('NAVIGATION') ?>" class="mb-3 d-flex flex-wrap gap-2">
        <a class="btn btn-secondary" href="<?= $escape(ProfilePage::URL) ?>"><?= $t('PROFILES') ?></a>
        <a class="btn btn-secondary" href="<?= $escape(SimulationPage::profileUrl($profile->id)) ?>"><?= $t('SIMULATION') ?></a>
    </nav>
    <div class="alert alert-info"><?= $t('CLIENT_PREVIEW_HELP') ?></div>
    <?php if ($document === null): ?>
        <div class="alert alert-warning"><?= $t('CLIENT_PREVIEW_DENIED') ?></div>
    <?php else: ?>
        <?php foreach ($document['scopes'] as $scope): ?>
            <section class="border rounded p-3 mb-3">
                <h2 class="h4"><?= $escape($scope['application_label'] . ' — ' . $scope['type_label']) ?></h2>
                <h3 class="h5"><?= $t('SIM_CATEGORIES') ?> (<?= count($scope['categories']) ?>)</h3>
                <ul><?php foreach ($scope['categories'] as $category): ?><li><?= $escape($category['label']) ?> (#<?= $category['id'] ?>)</li><?php endforeach; ?></ul>
                <h3 class="h5"><?= $t('SCOPE_FIELDS') ?> (<?= count($scope['fields']) ?>)</h3>
                <ul><?php foreach ($scope['fields'] as $field): ?><li><?= $escape($field['label'] . ' (' . $field['kind'] . ')') ?></li><?php endforeach; ?></ul>
                <h3 class="h5"><?= $t('SCOPE_RELATIONS') ?> (<?= count($scope['relations']) ?>)</h3>
                <ul><?php foreach ($scope['relations'] as $relation): ?><li><?= $escape($relation['label'] . ' — ' . ($relation['target_type'] ?? '#' . $relation['target_category_id'])) ?></li><?php endforeach; ?></ul>
            </section>
        <?php endforeach; ?>
        <details class="border rounded p-3">
            <summary><?= $t('CLIENT_PREVIEW_JSON') ?></summary>
            <pre class="p-2 mt-2" style="overflow:auto;max-height:36rem"><?= $escape($json) ?></pre>
        </details>
    <?php endif; ?>
</div>
