<?php /** @var array $_ */ require __DIR__ . '/readme-link.php'; require __DIR__ . '/option-help.php'; ?>
<div id="shire-setup" class="section" data-save-url="<?php p($_['saveUrl']); ?>">
    <h2>ShiRE einrichten</h2>
    <p>Gemeinsame Konfiguration für Sie und Ihre zugeordneten Nutzer.</p>
    <p>Vorlagen: <strong><?php p($_['folder']); ?>/Config</strong> in Nextcloud/Dateien.
        Verwenden Sie XRechnung.xml, XRechnung.odt, XRechnung.tsv sowie Storno.xml, Storno.odt und Storno.tsv.
        Fehlende Dateien werden durch die Standardvorlagen aus shi_re_config ersetzt.<?php $optionHelp('master', 'vorlagen-und-ablage', 'Vorlagen'); ?></p>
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
        <div class="shire-archive-actions"><span><?php p($_['archiveStatus']); ?> (nur lesen)</span>
            <a class="button" href="<?php p($_['archiveUrl']); ?>" target="_blank" rel="noopener noreferrer">Archiv öffnen</a>
            <?php if ($_['archiveHasEntries']): ?><button type="button" data-action="clear_archive">Archiv leeren</button><?php $optionHelp('master', 'rechnungsarchiv-verwalten', 'Archiv leeren'); ?><?php endif; ?>
        </div>
        <form id="shire-skip-number"><label>Nummer überspringen <input name="number" placeholder="26 001" pattern="[0-9]{2} [0-9]{3}" required></label><button type="submit">Überspringen</button><?php $optionHelp('master', 'rechnungsnummerierung', 'Nummer überspringen'); ?></form>
    </section>
    <p id="shire-setup-result" role="status" aria-live="polite"></p>
    <a class="button primary" href="<?php p($_['appUrl']); ?>">Rechnung erstellen</a>
</div>
