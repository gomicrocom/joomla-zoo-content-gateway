<?php
// SPDX-License-Identifier: GPL-3.0-or-later
defined('_JEXEC') or die;

use Gomicrocom\Component\Zoocontentgateway\Administrator\Profile\ProfilePage;
use Gomicrocom\Component\Zoocontentgateway\Administrator\Profile\ScopePage;
use Gomicrocom\Component\Zoocontentgateway\Administrator\Simulation\SimulationPage;
use Gomicrocom\Component\Zoocontentgateway\Administrator\Simulation\SimulationRequest;
use Joomla\CMS\HTML\HTMLHelper;
use Gomicrocom\Component\Zoocontentgateway\Administrator\Connection\ClientPreviewPage;
use Joomla\CMS\Language\Text;

$escape = static fn ($v): string => htmlspecialchars((string)$v,ENT_QUOTES | ENT_SUBSTITUTE,'UTF-8');
$t = static fn (string $key): string => $escape(Text::_('COM_ZOOCONTENTGATEWAY_' . $key));
$opLabel = static fn (string $op): string => $t('OP_' . strtoupper(str_replace('.','_',$op)));
$url = SimulationPage::profileUrl($profile->id);
$selectedCategories = $request?->categories ?? [];
$selectedFields = $request?->fields ?? [];
$selectedPrevious = $request?->previousCategories ?? [];
$selectedRelationCategories = $request?->relationCategories ?? [];
$isContent = in_array($operation,['content.create','content.read','content.update'],true);
$isStructure = $operation === 'structure.read';
$isMedia = $operation === 'media.upload';
?>
<div class="container-fluid">
    <h1><?= $t('SIMULATION') ?>: <?= $escape($profile->name) ?></h1>
    <nav aria-label="<?= $t('NAVIGATION') ?>" class="mb-3 d-flex flex-wrap gap-2">
        <a class="btn btn-secondary" href="<?= $escape(ProfilePage::URL) ?>"><?= $t('PROFILES') ?></a>
        <a class="btn btn-secondary" href="<?= $escape(ScopePage::profileUrl($profile->id)) ?>"><?= $t('SCOPES') ?></a>
        <a class="btn btn-secondary" href="<?= $escape(ClientPreviewPage::profileUrl($profile->id)) ?>"><?= $t('CLIENT_PREVIEW') ?></a>
    </nav>
    <div class="alert alert-info"><?= $t('SIM_PREVIEW') ?></div>
    <?php if ($report !== null): ?>
        <section class="border rounded p-3 mb-3" aria-live="polite">
            <div class="alert <?= $report->draftMatch ? 'alert-success' : 'alert-warning' ?>" role="status">
                <h2 class="h4"><?= $t($report->draftMatch ? 'SIM_MATCH' : 'SIM_DENIED') ?></h2>
                <p class="mb-0"><?= $t('SIM_EXECUTION_BLOCKED') ?></p>
            </div>
            <table class="table table-sm">
                <thead><tr><th scope="col"><?= $t('SIM_CHECK') ?></th><th scope="col"><?= $t('SIM_RESULT') ?></th></tr></thead>
                <tbody>
                <?php foreach ($report->checks as $check => $passed): ?>
                    <tr>
                        <td><?= $t('SIM_CHECK_' . strtoupper($check)) ?></td>
                        <td><?= $t($passed === true ? 'SIM_PASS' : 'SIM_FAIL') ?>
                            <?php if (!empty($deniedDetails[$check])): ?>
                                <ul class="mb-0"><?php foreach ($deniedDetails[$check] as $label): ?><li><?= $escape($label) ?></li><?php endforeach; ?></ul>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <p><?= $t('SIM_LIMITATIONS') ?></p>
        </section>
    <?php endif; ?>
    <?php if ($error !== null): ?><div class="alert alert-warning" role="alert"><?= $escape(Text::_($error)) ?></div><?php endif; ?>
    <?php if ($targets !== []): ?>
        <form method="get" action="index.php" class="border rounded p-3 mb-3">
            <input type="hidden" name="option" value="com_zoocontentgateway">
            <input type="hidden" name="view" value="simulation">
            <input type="hidden" name="profile_id" value="<?= $profile->id ?>">
            <div class="mb-3">
                <label class="form-label" for="simulation-target"><?= $t('SCOPE_TARGET') ?></label>
                <select class="form-select" id="simulation-target" name="target" required>
                    <option value=""><?= $t('SCOPE_CHOOSE_TARGET') ?></option>
                    <?php foreach ($targets as $key => $label): ?>
                        <option value="<?= $escape($key) ?>" <?= $key === $target ? 'selected' : '' ?>><?= $escape($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="mb-3">
                <label class="form-label" for="simulation-operation"><?= $t('SIM_OPERATION') ?></label>
                <select class="form-select" id="simulation-operation" name="operation" required>
                    <option value=""><?= $t('SIM_CHOOSE_OPERATION') ?></option>
                    <?php foreach (SimulationRequest::OPERATIONS as $op): ?>
                        <option value="<?= $escape($op) ?>" <?= $op === $operation ? 'selected' : '' ?>><?= $opLabel($op) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="btn btn-primary"><?= $t('SIM_CONFIGURE') ?></button>
        </form>
    <?php endif; ?>
    <?php if ($choices !== null): ?>
        <form method="post" action="<?= $escape($url) ?>" class="border rounded p-3 mb-3">
            <h2 class="h4"><?= $escape($targets[$target]) ?> — <?= $opLabel($operation) ?></h2>
            <p><?= $t('SIM_SCOPE_HINT') ?></p>
            <input type="hidden" name="simulation[target]" value="<?= $escape($target) ?>">
            <input type="hidden" name="simulation[operation]" value="<?= $escape($operation) ?>">
            <input type="hidden" name="simulation[revision]" value="<?= $profile->revision ?>">
            <input type="hidden" name="simulation[catalog]" value="<?= $escape($choices['catalog_fingerprint']) ?>">
            <?php
            $categories = $choices['categories'];
            uasort($categories, static fn ($a,$b) => strnatcasecmp($a['label'],$b['label']));
            $categoryGroups = [['name'=>'categories','title'=>$operation === 'content.update' ? 'SIM_NEW_CATEGORIES' : 'SIM_CATEGORIES','values'=>$selectedCategories]];
            if ($operation === 'content.update') {
                array_unshift($categoryGroups,['name'=>'previous_categories','title'=>'SIM_PREVIOUS_CATEGORIES','values'=>$selectedPrevious]);
            }
            ?>
            <?php foreach ($categoryGroups as $group): ?>
                <fieldset class="mb-3">
                    <legend class="h5"><?= $t($group['title']) ?></legend>
                    <p><?= $t($isStructure ? 'SIM_STRUCTURE_CATEGORY_HELP' : 'SIM_CATEGORY_HELP') ?></p>
                    <div class="border rounded p-2" style="max-height:20rem;overflow:auto">
                        <?php foreach ($categories as $catId => $category): ?>
                            <?php $control = 'sim-' . $group['name'] . '-' . $catId; ?>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="<?= $escape($control) ?>" name="simulation[<?= $escape($group['name']) ?>][]" value="<?= $catId ?>" <?= in_array($catId,$group['values'],true) ? 'checked' : '' ?>>
                                <label class="form-check-label" for="<?= $escape($control) ?>"><?= $escape($category['label']) ?>
                                    <?php if (in_array($catId,$scope?->categories ?? [],true)): ?><small>— <?= $t('SIM_IN_DRAFT') ?></small><?php endif; ?>
                                </label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </fieldset>
            <?php endforeach; ?>
            <?php if ($isContent || $isStructure): ?>
                <fieldset class="mb-3">
                    <legend class="h5"><?= $t('SCOPE_FIELDS') ?></legend>
                    <p><?= $t('SIM_FIELDS_HELP') ?></p>
                    <?php $fields = $choices['fields']; uasort($fields,static fn ($a,$b)=>strnatcasecmp($a['label'],$b['label'])); ?>
                    <?php foreach ($fields as $fieldId => $field): ?>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="sim-field-<?= $escape($fieldId) ?>" name="simulation[fields][]" value="<?= $escape($fieldId) ?>" <?= in_array((string)$fieldId,$selectedFields,true) ? 'checked' : '' ?>>
                            <label class="form-check-label" for="sim-field-<?= $escape($fieldId) ?>"><?= $escape($field['label']) ?>
                                <?php if (in_array((string)$fieldId,$scope?->fields ?? [],true)): ?><small>— <?= $t('SIM_IN_DRAFT') ?></small><?php endif; ?>
                            </label>
                        </div>
                    <?php endforeach; ?>
                </fieldset>
                <?php if ($choices['relations'] !== []): ?>
                    <fieldset class="mb-3">
                        <legend class="h5"><?= $t('SCOPE_RELATIONS') ?></legend>
                        <p><?= $t('SIM_RELATION_HELP') ?></p>
                        <label class="form-label" for="sim-relation"><?= $t('SIM_RELATION') ?></label>
                        <select class="form-select" name="simulation[relation]" id="sim-relation">
                            <option value=""><?= $t('SIM_NONE') ?></option>
                            <?php foreach ($choices['relations'] as $token => $relation): ?>
                                <option value="<?= $escape($token) ?>" <?= $token === $request?->relation ? 'selected' : '' ?>><?= $escape($choices['relation_fields'][$relation['field']] . ' — ' . $relation['label']) ?><?= in_array($token,$scope?->relations ?? [],true) ? ' — ' . $t('SIM_IN_DRAFT') : '' ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?php if ($isContent && $relationCategories !== []): ?>
                            <p class="mt-3"><?= $t('SIM_RELATION_CATEGORY_HELP') ?></p>
                            <div class="border rounded p-2" style="max-height:16rem;overflow:auto">
                                <?php $i = 0; foreach ($relationCategories as $categoryKey => $label): $i++; ?>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="sim-rel-cat-<?= $i ?>" name="simulation[relation_categories][]" value="<?= $escape($categoryKey) ?>" <?= in_array($categoryKey,$selectedRelationCategories,true) ? 'checked' : '' ?>>
                                        <label class="form-check-label" for="sim-rel-cat-<?= $i ?>"><?= $escape($label) ?>
                                            <?php if (!empty($relationCategoryDraftTypes[$categoryKey])): ?>
                                                <small>— <?= $t('SIM_IN_DRAFT') ?>: <?= $escape(implode(', ', $relationCategoryDraftTypes[$categoryKey])) ?></small>
                                            <?php endif; ?>
                                        </label>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </fieldset>
                <?php endif; ?>
            <?php elseif ($isMedia): ?>
                <fieldset class="mb-3">
                    <legend class="h5"><?= $t('SCOPE_MEDIA') ?></legend>
                    <p><?= $t('SIM_MEDIA_HELP') ?></p>
                    <label class="form-label" for="sim-media-field"><?= $t('SIM_MEDIA_FIELD') ?></label>
                    <select class="form-select mb-3" id="sim-media-field" name="simulation[media_field]">
                        <option value=""><?= $t('SIM_NONE') ?></option>
                        <?php foreach ($choices['media'] as $fieldId => $field): ?>
                            <option value="<?= $escape($fieldId) ?>" <?= (string)$fieldId === $request?->mediaField ? 'selected' : '' ?>><?= $escape($field['label']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <label class="form-label" for="sim-destination"><?= $t('SIM_DESTINATION') ?></label>
                    <select class="form-select" id="sim-destination" name="simulation[destination]">
                        <option value=""><?= $t('SIM_NONE') ?></option>
                        <?php foreach ($scope?->media ?? [] as $destination): ?>
                            <option value="<?= $escape($destination['destination_id']) ?>" <?= $destination['destination_id'] === $request?->destination ? 'selected' : '' ?>><?= $escape(($choices['media'][$destination['field_id']]['label'] ?? $destination['field_id']) . ' — ' . $destination['relative_path']) ?></option>
                        <?php endforeach; ?>
                        <option value="<?= str_repeat('0',64) ?>" <?= $request?->destination === str_repeat('0',64) ? 'selected' : '' ?>><?= $t('SIM_UNKNOWN_DESTINATION') ?></option>
                    </select>
                </fieldset>
            <?php endif; ?>
            <?= HTMLHelper::_('form.token') ?>
            <input type="hidden" name="simulation[complete]" value="1">
            <button type="submit" class="btn btn-primary"><?= $t('SIM_RUN') ?></button>
        </form>
    <?php endif; ?>
</div>
