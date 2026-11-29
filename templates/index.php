<?php require __DIR__ . '/readme-link.php'; ?>
<div id="myx-root" data-invoice-mail="<?php p(($_['invoiceMailEnabled'] ?? false) ? 'true' : 'false'); ?>" data-message-area="<?php p(($_['messageArea'] ?? true) ? 'true' : 'false'); ?>"></div>
