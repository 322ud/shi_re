<?php /** @var array $_ */ require __DIR__ . '/option-help.php'; ?>
<div id="shire-system-admin" class="section">
    <h2>ShiRE – Administration</h2>
    <h3>Installierte Version</h3>
    <p><strong>ShiRE <?php p($_['buildInfo']['version']); ?></strong><br>
    <?php if ($_['buildInfo']['commit'] !== null): ?>
        Quellstand: <code title="<?php p($_['buildInfo']['commit']); ?>"><?php p(substr($_['buildInfo']['commit'], 0, 12)); ?></code>
        · Quellstand vom <?php p($_['buildInfo']['commitDate']); ?>
        <?php if ($_['buildInfo']['modified']): ?><br>Mit lokalen Änderungen<?php endif; ?>
    <?php else: ?>
        Quellstand nicht verfügbar
    <?php endif; ?></p>
    <p>Rechnungserzeugung, Vorlagen, Mailversand und Archiv werden von Mitgliedern der Gruppe „ShiRE Master“ unter „ShiRE einrichten“ verwaltet.</p>
    <h3>Nutzeroberfläche</h3>
    <?php foreach (['hide_navigation' => ['INValidator ausblenden', $_['status']['hide_navigation']],
        'message_area' => ['Meldungsbereich anzeigen', $_['messageArea']],
        'allow_draft_deletion' => ['Button „Entwurf löschen“ anzeigen', $_['allowDraftDeletion']],
        'auto_update' => ['INValidator automatisch aktualisieren', $_['status']['auto_update']]] as $key => [$label, $checked]): ?>
        <div class="shire-option"><label><input type="checkbox" data-setting="<?php p($key); ?>" <?php if ($checked) p('checked'); ?>> <?php p($label); ?></label><?php $optionHelp('admin', $key === 'auto_update' ? 'xml-validierung-mit-invalidator' : 'nutzeroberflache', $label); ?></div>
    <?php endforeach; ?>
    <h3>Komponenten</h3>
    <div class="shire-component">INValidator <?php p($_['status']['installed'] ?: 'nicht installiert'); ?>
        <button id="shire-install-validator" type="button" <?php if (!empty($_['status']['installed']) && $_['status']['auto_update']) p('hidden'); ?> data-installed="<?php p(!empty($_['status']['installed']) ? 'yes' : 'no'); ?>"><?php p(empty($_['status']['installed']) ? 'installieren' : 'manuell aktualisieren'); ?></button><?php $optionHelp('admin', 'xml-validierung-mit-invalidator', 'INValidator'); ?>
    </div>
    <?php foreach (['libreoffice' => ['LibreOffice', 'libreoffice'], 'java' => ['Java', 'systemvoraussetzungen'], 'mustang' => ['MustangCLI', 'mustangcli'], 'verapdf' => ['veraPDF', 'verapdf']] as $key => [$label, $anchor]): ?>
    <div class="shire-component"><?php p($label . ' ' . (($_['pdfStatus']['checks'][$key]['version'] ?? '') ?: 'nicht installiert')); ?><?php $optionHelp('admin', $anchor, $label); ?></div>
    <?php endforeach; ?>
    <button id="shire-check-system" type="button">Systemprüfung wiederholen</button><?php $optionHelp('admin', 'komponenten', 'Systemprüfung'); ?>
    <p id="shire-admin-result" role="status" aria-live="polite"></p>
    <section><h3>README</h3><?php require __DIR__ . '/readme-content.php'; ?></section>
</div>
