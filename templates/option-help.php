<?php
/** Inline documentation link renderer; the caller selects document and heading. */
$optionHelp = static function (string $document, string $anchor, string $label) use ($_) : void {
    $url = $_['readmeUrl'] . (str_contains($_['readmeUrl'], '?') ? '&' : '?') . 'document=' . $document . '#h-' . $anchor;
?>
<a class="shire-option-help" data-shire-help href="<?php p($url); ?>" target="_blank" rel="noopener noreferrer" aria-label="<?php p('Hilfe: ' . $label . ' (neues Fenster)'); ?>" title="<?php p($label); ?>"><svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><circle cx="12" cy="12" r="9" fill="none" stroke="currentColor" stroke-width="2"/><path d="M12 11v6" stroke="currentColor" stroke-width="2"/><circle cx="12" cy="7.5" r="1.25" fill="currentColor"/></svg></a>
<?php }; ?>
