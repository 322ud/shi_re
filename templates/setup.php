<?php /** @var array $_ */ require __DIR__ . '/readme-link.php'; require __DIR__ . '/option-help.php'; ?>
<div id="shire-setup" data-save-url="<?php p($_['saveUrl']); ?>">
    <div id="shire-setup-main">
    <h2>ShiRE einrichten</h2>
    <p>Gemeinsame Konfiguration für Sie und Ihre zugeordneten Nutzer.</p>
    <section id="shire-template-status"><h3>Eigene Vorlagen<?php $optionHelp('master', 'eigene-vorlagen-aktivieren', 'Vorlagen aktivieren'); ?></h3>
    <?php $templateStatus = $_['templateStatus'] ?? null; if ($templateStatus): ?>
        <p>Aktiver Vorlagensatz: geprüft am <?php p($templateStatus['checked']); ?>.</p>
        <div class="shire-template-table"><table><thead><tr><th>Aktive Vorlage</th><th>Upload-Datum</th><th></th></tr></thead><tbody>
        <?php foreach ($templateStatus['rows'] as $row): ?>
            <tr><td><?php p($row['name']); ?></td><td><?php p($row['source'] === 'Standardvorlage' ? '–' : $row['date']); ?></td><td><?php p($row['changed'] ? 'in Config geändert' : ''); ?></td></tr>
        <?php endforeach; ?></tbody></table></div>
        <?php if ($templateStatus['changed']): ?><p>Geänderte Vorlagen (noch nicht aktiviert)</p><button type="button" data-action="activate_templates">aktivieren</button><?php endif; ?>
        <?php if ($templateStatus['error'] !== ''): ?><p class="shire-template-error"><?php p($templateStatus['error']); ?></p><button type="button" data-action="restore_templates">Geltende Vorlagen wiederherstellen</button><?php endif; ?>
    <?php endif; ?>
    <p>Kopieren Sie eigene Vorlagen in <strong><?php p($_['folder']); ?>/<a href="<?php p($_['configUrl']); ?>" target="_blank" rel="noopener noreferrer">Config</a></strong>:
        Verwenden Sie XRechnung.xml, XRechnung.odt, XRechnung.tsv sowie Storno.xml, Storno.odt und Storno.tsv.
        Fehlende Dateien werden durch die Standardvorlagen aus shi_re_config ersetzt.<?php $optionHelp('master', 'vorlagen-und-ablage', 'Vorlagen'); ?></p>
    </section>
    <?php if ($_['migrationAvailable']): ?>
    <section><h3>Bisherige Daten übernehmen</h3>
        <p>Die bisherigen Einstellungen, Vorlagen und archivierten Rechnungen können einmalig von einem Master übernommen werden.</p>
        <button type="button" data-action="migrate">Übernahme ausdrücklich starten</button><?php $optionHelp('master', 'daten-aus-einer-version--060-ubernehmen', 'Daten übernehmen'); ?>
    </section>
    <?php endif; ?>
    <form id="shire-settings">
        <h3>Rechnungserzeugung</h3>
        <?php foreach (['validation_enabled' => 'XML-Validierung', 'pdf_enabled' => 'PDF-Erzeugung',
            'xml_embedding' => 'XML-Einbindung', 'pdf_validation' => 'PDF-Prüfung',
            'invoice_mail_enabled' => 'System-Mail bei neuer Rechnung'] as $key => $label): ?>
        <div class="shire-option"><label><input type="checkbox" name="<?php p($key); ?>" <?php if ($_['settings'][$key] === 'yes') p('checked'); ?>> <?php p($label); ?></label><?php $optionHelp('master', $key === 'invoice_mail_enabled' ? 'system-mailversand' : 'rechnungserzeugung', $label); ?></div>
        <?php endforeach; ?>
        <label>Mail-Empfänger <input type="email" name="invoice_mail_recipient" maxlength="254" value="<?php p($_['settings']['invoice_mail_recipient']); ?>"></label><?php $optionHelp('master', 'system-mailversand', 'Mail-Empfänger'); ?>
        <p>System-Mailversand: <?php p($_['systemMailEnabled'] ? 'verfügbar' : 'nicht eingerichtet; bitte die Administration kontaktieren'); ?></p>
    </form>
    <section><h3>Weitere Nutzer</h3>
        <p>Zuordnungen gelten für dieselben Vorlagen, Einstellungen und das gesamte Archiv.</p>
        <div id="shire-assigned-users">
        <?php foreach ($_['slaves'] as $uid): ?>
            <span class="shire-user-chip" data-uid="<?php p($uid); ?>"><?php p($uid); ?> <button type="button" data-remove-user="<?php p($uid); ?>" aria-label="<?php p($uid . ' entfernen'); ?>">×</button></span>
        <?php endforeach; ?>
        </div>
        <details id="shire-user-picker"><summary>Nutzer zuordnen</summary>
            <label>Nutzer filtern <input id="shire-user-filter" type="search" autocomplete="off"></label>
            <ul id="shire-user-results" aria-label="Verfügbare Nutzer"></ul>
        </details><?php $optionHelp('master', 'weitere-nutzer-zuordnen', 'Nutzer zuordnen'); ?>
    </section>
    <section><h3>Rechnungsarchiv</h3>
        <div class="shire-archive-actions"><span><?php p($_['archiveStatus']); ?></span>
            <a class="button" href="<?php p($_['archiveUrl']); ?>" target="_blank" rel="noopener noreferrer">Archiv öffnen</a>
            <?php if ($_['archiveHasEntries']): ?><button type="button" data-action="clear_archive">Archiv leeren</button><?php $optionHelp('master', 'rechnungsarchiv-verwalten', 'Archiv leeren'); ?><?php endif; ?>
        </div>
        <form id="shire-skip-number"><label>Nummer <input name="number" value="<?php p($_['nextNumber'] ?? ''); ?>" pattern="[0-9]{2} [0-9]{3}" required></label><button type="submit">überspringen</button><?php $optionHelp('master', 'rechnungsnummerierung', 'Nummer überspringen'); ?></form>
    <?php if (!empty($_['numberError'])): ?><p class="shire-message-error"><?php p($_['numberError']); ?></p><?php endif; ?>
    </section>
    <a class="button primary" href="<?php p($_['appUrl']); ?>">Rechnung erstellen</a>
    </div>
    <div id="shire-setup-messages" role="region" aria-label="Meldungen"><ol id="shire-setup-log" aria-live="polite">
        <?php foreach ($_['messages'] ?? [] as $entry): ?><li class="<?php p($entry['error'] ? 'shire-message-error' : ''); ?>"><?php p($entry['time'] . ' ' . $entry['message']); ?></li><?php endforeach; ?>
    </ol>
    <p id="shire-setup-result" role="status" aria-live="polite"></p>
    </div>
</div>
