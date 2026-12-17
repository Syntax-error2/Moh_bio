<?php
// Shared settings in the builder and editable preview.
if (!isset($options, $state)) return;
?>
<form method="post" action="printPersonnelCustomReport.php" class="report-builder" <?= $preview ? '' : 'target="_blank"' ?>>
    <div class="report-grid">
        <?php foreach ($options['filters'] as $name => [$label,$choices]): ?>
        <label><?= reportEscape($label) ?>
            <select class="form-control" name="<?= $name ?>">
                <?php foreach ($choices as $value => $text): ?>
                <option value="<?= reportEscape($value) ?>" <?= (string)$value === $state[$name] ? 'selected' : '' ?>><?= reportEscape($text) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <?php endforeach; ?>
        <label>From<input class="form-control" type="date" name="date_from" value="<?= $state['date_from'] ?>"></label>
        <label>To<input class="form-control" type="date" name="date_to" value="<?= $state['date_to'] ?>"></label>
    </div>
    <div class="report-period">
        <span id="report-period-label">Automatic uses date hired for active or combined lists and separation date for separated personnel.</span>
        <?php foreach ([(int)date('Y'), (int)date('Y')-1] as $year): ?>
        <button type="button" data-year="<?= $year ?>"><?= $year ?></button>
        <?php endforeach; ?>
        <button type="button" data-year="">Clear dates</button>
    </div>
    <div class="report-presets"><strong>Presets</strong>
        <?php foreach ($options['presets'] as $label => $keys): ?>
        <button type="button" data-preset="<?= implode(' ', $keys) ?>"><?= reportEscape($label) ?></button>
        <?php endforeach; ?>
    </div>
    <div class="report-line">
        <h3>Report columns <small class="report-count" aria-live="polite"></small></h3>
        <div><button type="button" data-preset="all">Select all</button><button type="button" data-preset="">Clear optional</button></div>
    </div>
    <div class="report-columns">
        <input type="hidden" name="cols[]" value="fullname">
        <?php foreach ($options['sections'] as $section => $items): ?>
        <fieldset>
            <legend><?= reportEscape($section) ?></legend>
            <?php foreach ($items as $key => $label): ?>
            <label><input type="checkbox" name="cols[]" value="<?= $key ?>" <?= isset($state['cols'][$key]) ? 'checked' : '' ?> <?= $key === 'fullname' ? 'disabled' : '' ?>><?= reportEscape($label) ?></label>
            <?php endforeach; ?>
        </fieldset>
        <?php endforeach; ?>
    </div>
    <div class="report-actions">
        <button class="btn btn-primary" name="action" value="preview"><i class="fa fa-eye" aria-hidden="true"></i> <?= $preview ? 'Update preview' : 'Print preview' ?></button>
        <button class="btn btn-outline-primary" name="action" value="excel"><i class="fa fa-file-excel-o" aria-hidden="true"></i> Export to Excel</button>
    </div>
</form>
