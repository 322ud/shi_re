<?php require __DIR__ . '/readme-link.php'; ?>
<div id="myx-root" data-setup-url="<?php p($_['setupUrl'] ?? ''); ?>" data-invoice-mail="<?php p(($_['invoiceMailEnabled'] ?? false) ? 'true' : 'false'); ?>" data-invoice-mail-recipient="<?php p($_['invoiceMailRecipient'] ?? ''); ?>" data-message-area="<?php p(($_['messageArea'] ?? true) ? 'true' : 'false'); ?>"></div>
