<?php
$masterHelp = ($_['helpDocument'] ?? 'user') === 'master';
$helpTitle = $masterHelp ? 'Master-Anleitung' : 'Benutzeranleitung';
$helpUrl = $_['readmeUrl'] . (str_contains($_['readmeUrl'], '?') ? '&' : '?')
    . ($masterHelp ? 'document=master#h-einrichtung-offnen' : 'document=user#h-rechnung-erstellen');
?>
<a class="shire-readme-link" data-shire-help target="_blank" rel="noopener noreferrer" href="<?php p($helpUrl); ?>" title="<?php p($helpTitle); ?>" aria-label="<?php p($helpTitle . ' (neues Fenster)'); ?>">
    <svg viewBox="0 0 24 24" width="24" height="24" aria-hidden="true" focusable="false">
        <circle cx="12" cy="12" r="9" fill="none" stroke="currentColor" stroke-width="2"/>
        <path d="M12 11v6" stroke="currentColor" stroke-width="2"/>
        <circle cx="12" cy="7.5" r="1.25" fill="currentColor"/>
    </svg>
</a>
