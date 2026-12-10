<?php /** @var array $_ */ ?>
<div id="shire-system-admin" class="section">
    <h2>ShiRE – Administration</h2>
    <p>Rechnungserzeugung, Vorlagen, Mailversand und Archiv werden von Mitgliedern der Gruppe „ShiRE Master“ unter „ShiRE einrichten“ verwaltet.</p>
    <h3>Nutzeroberfläche</h3>
    <?php foreach (['hide_navigation' => ['INValidator ausblenden', $_['status']['hide_navigation']],
        'message_area' => ['Meldungsbereich anzeigen', $_['messageArea']],
        'allow_draft_deletion' => ['Button „Entwurf löschen“ anzeigen', $_['allowDraftDeletion']],
        'auto_update' => ['INValidator automatisch aktualisieren', $_['status']['auto_update']]] as $key => [$label, $checked]): ?>
        <p><label><input type="checkbox" data-setting="<?php p($key); ?>" <?php if ($checked) p('checked'); ?>> <?php p($label); ?></label></p>
    <?php endforeach; ?>
    <h3>Komponenten</h3>
    <table><tbody>
        <tr><th>INValidator</th><td><?php p($_['status']['installed'] ?? 'nicht installiert'); ?></td></tr>
        <?php foreach (['libreoffice' => 'LibreOffice', 'java' => 'Java', 'mustang' => 'MustangCLI', 'verapdf' => 'veraPDF'] as $key => $label): ?>
        <tr><th><?php p($label); ?></th><td><?php p(($_['pdfStatus']['checks'][$key]['version'] ?? '') ?: 'nicht installiert'); ?></td></tr>
        <?php endforeach; ?>
    </tbody></table>
    <button id="shire-install-validator" type="button">INValidator installieren / aktualisieren</button>
    <button id="shire-check-system" type="button">Systemprüfung wiederholen</button>
    <p id="shire-admin-result" role="status" aria-live="polite"></p>
    <a data-shire-help href="<?php p($_['readmeUrl'] . '?document=admin'); ?>" target="_blank" rel="noopener noreferrer">Administrationshilfe</a>
    <section><h3>README</h3><?php require __DIR__ . '/readme-content.php'; ?></section>
</div>
