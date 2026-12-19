<?php
// SPDX-License-Identifier: GPL-3.0-or-later
defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;

$escape = static fn ($v): string => htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<div class="container-fluid">
    <h1><?= $escape(Text::_('COM_ZOOCONTENTGATEWAY')) ?></h1>
    <nav aria-label="<?= $escape(Text::_('COM_ZOOCONTENTGATEWAY_NAVIGATION')) ?>" class="mb-3 d-flex flex-wrap gap-2">
        <a class="btn btn-outline-primary" aria-current="page" href="index.php?option=com_zoocontentgateway"><?= $escape(Text::_('COM_ZOOCONTENTGATEWAY_DISCOVERY')) ?></a>
        <a class="btn btn-outline-secondary" href="index.php?option=com_zoocontentgateway&amp;view=profiles"><?= $escape(Text::_('COM_ZOOCONTENTGATEWAY_PROFILES')) ?></a>
    </nav>
    <div class="alert alert-info"><?= $escape(Text::_('COM_ZOOCONTENTGATEWAY_READ_ONLY')) ?></div>
    <?php if ($error !== null): ?>
        <div class="alert alert-warning" role="alert"><?= $escape(Text::_($error === 'missing'
            ? 'COM_ZOOCONTENTGATEWAY_ZOO_MISSING' : 'COM_ZOOCONTENTGATEWAY_DISCOVERY_ERROR')) ?></div>
    <?php else: ?>
        <form method="post" action="index.php?option=com_zoocontentgateway">
            <button class="btn btn-primary mb-3" type="submit" name="download" value="1"><?= $escape(Text::_('COM_ZOOCONTENTGATEWAY_DOWNLOAD')) ?></button>
            <?= HTMLHelper::_('form.token') ?>
        </form>
        <p><?= $escape(Text::_('COM_ZOOCONTENTGATEWAY_APPLICATIONS')) ?>: <?= count($document['applications']) ?></p>
        <?php foreach ($document['applications'] as $instance): ?>
            <details class="border rounded p-3 mb-3">
                <summary class="fw-bold"><?= $escape($instance['label']) ?> (#<?= (int) $instance['id'] ?>)</summary>
                <p><?= $escape($instance['definition_group']) ?></p>
                <h2 class="h5"><?= $escape(Text::_('COM_ZOOCONTENTGATEWAY_TYPES')) ?> (<?= count($instance['types']) ?>)</h2>
                <?php foreach ($instance['types'] as $type): ?>
                    <details class="mb-2">
                        <summary><?= $escape($type['label']) ?> (<?= count($type['fields']) ?>)</summary>
                        <table class="table table-sm">
                            <thead><tr>
                                <th><?= $escape(Text::_('COM_ZOOCONTENTGATEWAY_FIELD')) ?></th>
                                <th><?= $escape(Text::_('COM_ZOOCONTENTGATEWAY_KIND')) ?></th>
                                <th><?= $escape(Text::_('COM_ZOOCONTENTGATEWAY_STATUS')) ?></th>
                            </tr></thead>
                            <tbody>
                            <?php foreach ($type['fields'] as $field): ?>
                                <tr><td><?= $escape($field['label']) ?></td><td><?= $escape($field['kind']) ?></td>
                                    <td><?= $escape(Text::_('COM_ZOOCONTENTGATEWAY_STATUS_' . strtoupper($field['metadata_status']))) ?></td></tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </details>
                <?php endforeach; ?>
                <h2 class="h5"><?= $escape(Text::_('COM_ZOOCONTENTGATEWAY_CATEGORIES')) ?> (<?= count($instance['categories']) ?>)</h2>
                <ul>
                    <?php foreach ($instance['categories'] as $category): ?>
                        <li><?= $escape($category['label']) ?> (#<?= (int) $category['id'] ?>)
                            <?php if ($category['parent_id'] !== null): ?>
                                — <?= $escape(Text::_('COM_ZOOCONTENTGATEWAY_PARENT')) ?> #<?= (int) $category['parent_id'] ?>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </details>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
