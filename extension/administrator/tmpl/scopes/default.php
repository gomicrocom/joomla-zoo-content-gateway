<?php
// SPDX-License-Identifier: GPL-3.0-or-later
defined('_JEXEC') or die;

use Gomicrocom\Component\Zoocontentgateway\Administrator\Profile\ProfilePage;
use Gomicrocom\Component\Zoocontentgateway\Administrator\Profile\ScopePage;
use Gomicrocom\Component\Zoocontentgateway\Administrator\Simulation\SimulationPage;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;

$escape = static fn ($v): string => htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$t = static fn (string $key): string => $escape(Text::_('COM_ZOOCONTENTGATEWAY_' . $key));
$url = ScopePage::profileUrl($profile->id);
$selectedCategories = $selected?->categories ?? [];
$selectedFields = $selected?->fields ?? [];
$selectedRelations = $selected?->relations ?? [];
$selectedMedia = $selected === null ? [] : array_column($selected->media, 'relative_path', 'field_id');
?>
<div class="container-fluid">
    <h1><?= $t('SCOPES') ?>: <?= $escape($profile->name) ?></h1>
    <nav aria-label="<?= $t('NAVIGATION') ?>" class="mb-3 d-flex flex-wrap gap-2">
        <a class="btn btn-secondary" href="<?= $escape(ProfilePage::URL) ?>"><?= $t('PROFILES') ?></a>
        <a class="btn btn-secondary" href="<?= $escape(ProfilePage::URL . '&profile_id=' . $profile->id) ?>"><?= $t('PROFILE_EDIT') ?></a>
        <a class="btn btn-primary" href="<?= $escape(SimulationPage::profileUrl($profile->id)) ?>"><?= $t('SIMULATION') ?></a>
    </nav>
    <div class="alert alert-info"><?= $t('SCOPE_PREVIEW') ?></div>
    <?php if ($error !== null): ?>
        <div class="alert alert-warning" role="alert"><?= $escape(Text::_($error)) ?></div>
    <?php endif; ?>
    <h2 class="h4"><?= $t('SCOPE_LIST') ?></h2>
    <?php if ($profile->scopes === []): ?>
        <p><?= $t('SCOPE_EMPTY') ?></p>
    <?php else: ?>
        <div class="table-responsive mb-3">
            <table class="table">
                <thead><tr>
                    <th scope="col"><?= $t('SCOPE_TARGET') ?></th>
                    <th scope="col"><?= $t('CATEGORIES') ?></th>
                    <th scope="col"><?= $t('SCOPE_FIELDS') ?></th>
                    <th scope="col"><?= $t('SCOPE_RELATIONS') ?></th>
                    <th scope="col"><?= $t('SCOPE_MEDIA') ?></th>
                    <th scope="col"><?= $t('PROFILE_STATE') ?></th>
                    <th scope="col"><?= $t('SCOPE_ACTIONS') ?></th>
                </tr></thead>
                <tbody>
                <?php foreach ($profile->scopes as $scope): ?>
                    <?php $key = $scope->key(); ?>
                    <tr>
                        <td>
                            <?php if (isset($targets[$key])): ?>
                                <a href="<?= $escape($url . '&target=' . rawurlencode($key)) ?>"><?= $escape($targets[$key]) ?></a>
                            <?php else: ?>
                                <?= $escape($key) ?>
                            <?php endif; ?>
                        </td>
                        <td><?= count($scope->categories) ?></td>
                        <td><?= count($scope->fields) ?></td>
                        <td><?= count($scope->relations) ?></td>
                        <td><?= count($scope->media) ?></td>
                        <td><?= $t($scopeStatus[$key] ? 'SCOPE_CURRENT' : 'SCOPE_STALE') ?></td>
                        <td>
                            <form method="post" action="<?= $escape($url) ?>">
                                <input type="hidden" name="scope[action]" value="remove">
                                <input type="hidden" name="scope[revision]" value="<?= $profile->revision ?>">
                                <input type="hidden" name="scope[target]" value="<?= $escape($key) ?>">
                                <input type="hidden" name="scope[complete]" value="1">
                                <?= HTMLHelper::_('form.token') ?>
                                <button type="submit" class="btn btn-sm btn-secondary"><?= $t('SCOPE_REMOVE') ?></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
    <?php if ($targets !== []): ?>
        <form method="get" action="index.php" class="border rounded p-3 mb-3">
            <input type="hidden" name="option" value="com_zoocontentgateway">
            <input type="hidden" name="view" value="scopes">
            <input type="hidden" name="profile_id" value="<?= $profile->id ?>">
            <label class="form-label" for="scope-target"><?= $t('SCOPE_TARGET') ?></label>
            <select class="form-select mb-2" required id="scope-target" name="target">
                <option value=""><?= $t('SCOPE_CHOOSE_TARGET') ?></option>
                <?php foreach ($targets as $key => $label): ?>
                    <option value="<?= $escape($key) ?>" <?= $target === $key ? 'selected' : '' ?>><?= $escape($label) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-primary"><?= $t('SCOPE_CONFIGURE') ?></button>
        </form>
    <?php endif; ?>
    <?php if ($choices !== null): ?>
        <?php if ($stale): ?>
            <div class="alert alert-warning" role="alert"><?= $t('SCOPE_STALE_HELP') ?></div>
        <?php endif; ?>
        <form method="post" action="<?= $escape($url) ?>" class="border rounded p-3 mb-3">
            <h2 class="h4"><?= $escape($targets[$target]) ?></h2>
            <input type="hidden" name="scope[action]" value="save">
            <input type="hidden" name="scope[target]" value="<?= $escape($target) ?>">
            <input type="hidden" name="scope[revision]" value="<?= $profile->revision ?>">
            <input type="hidden" name="scope[catalog]" value="<?= $escape($choices['catalog_fingerprint']) ?>">
            <fieldset class="mb-3">
                <legend class="h5"><?= $t('CATEGORIES') ?></legend>
                <p><?= $t('SCOPE_CATEGORY_HELP') ?></p>
                <?php $categories = $choices['categories']; uasort($categories, static fn ($a,$b) => strnatcasecmp($a['label'], $b['label'])); ?>
                <div style="max-height:24rem;overflow:auto" class="border rounded p-3">
                    <?php if ($categories === []): ?><p><?= $t('SCOPE_NO_CHOICES') ?></p><?php endif; ?>
                    <?php foreach ($categories as $id => $choice): ?>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="cat-<?= $id ?>" name="scope[categories][]" value="<?= $id ?>" <?= in_array($id, $selectedCategories, true) ? 'checked' : '' ?>>
                            <label class="form-check-label" for="cat-<?= $id ?>"><?= $escape($choice['label']) ?></label>
                        </div>
                    <?php endforeach; ?>
                </div>
            </fieldset>
            <fieldset class="mb-3">
                <legend class="h5"><?= $t('SCOPE_FIELDS') ?></legend>
                <p><?= $t('SCOPE_FIELDS_HELP') ?></p>
                <?php $fields = $choices['fields']; uasort($fields, static fn ($a,$b) => strnatcasecmp($a['label'], $b['label'])); ?>
                <?php if ($fields === []): ?><p><?= $t('SCOPE_NO_CHOICES') ?></p><?php endif; ?>
                <?php foreach ($fields as $id => $field): ?>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="field-<?= $escape($id) ?>" name="scope[fields][]" value="<?= $escape($id) ?>" <?= in_array((string) $id, $selectedFields, true) ? 'checked' : '' ?>>
                        <label class="form-check-label" for="field-<?= $escape($id) ?>"><?= $escape($field['label']) ?> <small>(<?= $escape($field['kind']) ?>)</small></label>
                    </div>
                <?php endforeach; ?>
            </fieldset>
            <fieldset class="mb-3">
                <legend class="h5"><?= $t('SCOPE_RELATIONS') ?></legend>
                <p><?= $t('SCOPE_RELATION_HELP') ?></p>
                <?php if ($choices['relation_fields'] === []): ?><p><?= $t('SCOPE_NO_CHOICES') ?></p><?php endif; ?>
                <?php $relationIndex = 0; ?>
                <?php foreach ($choices['relation_fields'] as $fieldId => $label): ?>
                    <details class="border rounded p-2 mb-2">
                        <summary><?= $escape($label) ?></summary>
                        <div class="p-2" style="max-height:24rem;overflow:auto">
                            <?php foreach ($choices['relations'] as $token => $relation): ?>
                                <?php if ($relation['field'] !== (string) $fieldId) continue; ?>
                                <?php $relationIndex++; ?>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="scope[relations][]" id="relation-<?= $relationIndex ?>" value="<?= $escape($token) ?>" <?= in_array($token, $selectedRelations, true) ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="relation-<?= $relationIndex ?>"><?= $escape($relation['label']) ?></label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </details>
                <?php endforeach; ?>
            </fieldset>
            <fieldset class="mb-3">
                <legend class="h5"><?= $t('SCOPE_MEDIA') ?></legend>
                <p><?= $t('SCOPE_MEDIA_HELP') ?></p>
                <?php if ($choices['media'] === []): ?><p><?= $t('SCOPE_NO_CHOICES') ?></p><?php endif; ?>
                <?php foreach ($choices['media'] as $id => $field): ?>
                    <div class="mb-2">
                        <label class="form-label" for="media-<?= $escape($id) ?>"><?= $escape($field['label']) ?></label>
                        <input class="form-control" type="text" maxlength="240" id="media-<?= $escape($id) ?>" name="scope[media][<?= $escape($id) ?>]" value="<?= $escape($selectedMedia[$id] ?? '') ?>" placeholder="images/example">
                    </div>
                <?php endforeach; ?>
            </fieldset>
            <?php if ($choices['blocked'] !== []): ?>
                <details class="border rounded p-3 mb-3">
                    <summary><?= $t('SCOPE_BLOCKED') ?> (<?= count($choices['blocked']) ?>)</summary>
                    <p><?= $t('SCOPE_BLOCKED_HELP') ?></p>
                    <ul><?php foreach ($choices['blocked'] as $field): ?>
                        <li><?= $escape($field['label']) ?> (<?= $escape($field['kind']) ?>)</li>
                    <?php endforeach; ?></ul>
                </details>
            <?php endif; ?>
            <?= HTMLHelper::_('form.token') ?>
            <input type="hidden" name="scope[complete]" value="1">
            <button type="submit" class="btn btn-primary"><?= $t('SCOPE_SAVE') ?></button>
            <a class="btn btn-secondary" href="<?= $escape($url) ?>"><?= $t('PROFILE_CANCEL') ?></a>
        </form>
    <?php endif; ?>
</div>
