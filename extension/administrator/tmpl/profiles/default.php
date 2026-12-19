<?php
// SPDX-License-Identifier: GPL-3.0-or-later
defined('_JEXEC') or die;

use Gomicrocom\Component\Zoocontentgateway\Administrator\Profile\ProfileDraft;
use Gomicrocom\Component\Zoocontentgateway\Administrator\Profile\ProfilePage;
use Gomicrocom\Component\Zoocontentgateway\Administrator\Profile\ScopePage;
use Gomicrocom\Component\Zoocontentgateway\Administrator\Simulation\SimulationPage;
use Joomla\CMS\HTML\HTMLHelper;
use Gomicrocom\Component\Zoocontentgateway\Administrator\Connection\ClientPreviewPage;
use Joomla\CMS\Language\Text;

$escape = static fn ($v): string => htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$t = static fn (string $key): string => $escape(Text::_('COM_ZOOCONTENTGATEWAY_' . $key));
$url = ProfilePage::URL;
$storageError = $error === 'COM_ZOOCONTENTGATEWAY_PROFILE_STORAGE_ERROR';
?>
<div class="container-fluid">
    <h1><?= $t('PROFILES') ?></h1>
    <nav aria-label="<?= $t('NAVIGATION') ?>" class="mb-3 d-flex flex-wrap gap-2">
        <a class="btn btn-outline-secondary" href="index.php?option=com_zoocontentgateway"><?= $t('DISCOVERY') ?></a>
        <a class="btn btn-primary" aria-current="page" href="<?= $escape($url) ?>"><?= $t('PROFILES') ?></a>
    </nav>
    <div class="alert alert-info"><?= $t('PROFILE_PREVIEW') ?></div>
    <?php if ($error !== null): ?>
        <div class="alert alert-warning" role="alert"><?= $escape(Text::_($error)) ?></div>
    <?php endif; ?>
    <?php if (!$storageError): ?>
        <?php if ($draft !== null): ?>
            <form method="post" action="<?= $escape($url) ?>" class="border rounded p-3 mb-4">
                <h2 class="h4"><?= $t($draft->id === 0 ? 'PROFILE_NEW' : 'PROFILE_EDIT') ?></h2>
                <input type="hidden" name="profile[id]" value="<?= $draft->id ?>">
                <input type="hidden" name="profile[revision]" value="<?= $draft->revision ?>">
                <div class="mb-3">
                    <label class="form-label" for="profile-name"><?= $t('PROFILE_NAME') ?></label>
                    <input type="text" id="profile-name" name="profile[name]" class="form-control" required maxlength="120" value="<?= $escape($draft->name) ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label" for="profile-description"><?= $t('PROFILE_DESCRIPTION') ?></label>
                    <input type="text" id="profile-description" name="profile[description]" class="form-control" maxlength="500" value="<?= $escape($draft->description) ?>">
                </div>
                <fieldset class="mb-3">
                    <legend class="h5"><?= $t('PROFILE_INTENTS') ?></legend>
                    <p><?= $t('PROFILE_INTENTS_HELP') ?></p>
                    <?php foreach (ProfileDraft::OPERATIONS as $index => $operation): ?>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="operation-<?= $index ?>" name="profile[operations][]" value="<?= $escape($operation) ?>" <?= in_array($operation, $draft->operations, true) ? 'checked' : '' ?>>
                            <label class="form-check-label" for="operation-<?= $index ?>"><?= $t('OP_' . strtoupper(str_replace('.', '_', $operation))) ?></label>
                        </div>
                    <?php endforeach; ?>
                </fieldset>
                <p class="small"><?= $t('PROFILE_SCOPE_PENDING') ?></p>
                <?php if ($draft->id > 0): ?>
                    <p><a href="<?= $escape(ScopePage::profileUrl($draft->id)) ?>"><?= $t('SCOPE_CONFIGURE') ?></a></p>
                <?php endif; ?>
                <button type="submit" class="btn btn-primary"><?= $t('PROFILE_SAVE') ?></button>
                <a href="<?= $escape($url) ?>" class="btn btn-outline-secondary"><?= $t('PROFILE_CANCEL') ?></a>
                <?= HTMLHelper::_('form.token') ?>
            </form>
        <?php endif; ?>
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
            <h2 class="h4 mb-0"><?= $t('PROFILE_LIST') ?></h2>
            <a class="btn btn-primary" href="<?= $escape($url . '&profile_id=0') ?>"><?= $t('PROFILE_NEW') ?></a>
        </div>
        <?php if ($profiles === []): ?>
            <p><?= $t('PROFILE_EMPTY') ?></p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table">
                    <thead><tr>
                        <th scope="col"><?= $t('PROFILE_NAME') ?></th>
                        <th scope="col"><?= $t('PROFILE_STATE') ?></th>
                        <th scope="col"><?= $t('PROFILE_INTENTS') ?></th>
                        <th scope="col"><?= $t('SCOPES') ?></th>
                        <th scope="col"><?= $t('PROFILE_REVISION') ?></th>
                        <th scope="col"><?= $t('SCOPE_ACTIONS') ?></th>
                    </tr></thead>
                    <tbody>
                    <?php foreach ($profiles as $profile): ?>
                        <tr>
                            <td>
                                <a href="<?= $escape($url . '&profile_id=' . $profile->id) ?>"><?= $escape($profile->name) ?></a>
                                <?php if ($profile->description !== ''): ?>
                                    <div class="small"><?= $escape($profile->description) ?></div>
                                <?php endif; ?>
                            </td>
                            <td><?= $t('PROFILE_DRAFT') ?></td>
                            <td><?= count($profile->operations) ?></td>
                            <td><a href="<?= $escape(ScopePage::profileUrl($profile->id)) ?>"><?= $t('SCOPE_CONFIGURE') ?> (<?= count($profile->scopes) ?>)</a></td>
                            <td><?= $profile->revision ?></td>
                            <td><a class="btn btn-sm btn-secondary" href="<?= $escape(SimulationPage::profileUrl($profile->id)) ?>"><?= $t('SIMULATION') ?></a> <a class="btn btn-sm btn-secondary" href="<?= $escape(ClientPreviewPage::profileUrl($profile->id)) ?>"><?= $t('CLIENT_PREVIEW') ?></a></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>
