<?php
declare(strict_types=1);
namespace OCA\ShiRE\Service;

use OCP\IConfig;
use OCP\Mail\IMailer;
use Psr\Log\LoggerInterface;

/** Notification after the first archive write; PDF creation reuses that archived XML. */
class InvoiceMailService {
    public function __construct(private IConfig $config, private IMailer $mailer,
        private LoggerInterface $logger, private ProgressService $progress,
        private ?TenantContext $tenant = null,
    ) {}

    public static function systemEnabled(IConfig $config): bool {
        return trim((string)$config->getSystemValue('mail_smtpmode', '')) !== '';
    }

    public static function enabled(IConfig $config, ?TenantContext $tenant = null): bool {
        return self::systemEnabled($config)
            && ($tenant?->setting('invoice_mail_enabled', 'yes') ?? $config->getAppValue('shi_re', 'invoice_mail_enabled', 'yes')) === 'yes';
    }

    public function notify(string $xml): void {
        // Mail and progress failures must never undo or invalidate the archive write.
        try {
            $recipient = trim(($this->tenant?->setting('invoice_mail_recipient', '') ?? $this->config->getAppValue('shi_re', 'invoice_mail_recipient', '')));
            if (!self::enabled($this->config, $this->tenant) || $recipient === '') return;
            if (!$this->mailer->validateMailAddress($recipient)) {
                throw new \RuntimeException('Ungültige Mailadresse.');
            }
            $dom = OdtInvoiceRenderer::xml($xml);
            $xpath = new \DOMXPath($dom);
            $xpath->registerNamespace('rsm', 'urn:un:unece:uncefact:data:standard:CrossIndustryInvoice:100');
            $xpath->registerNamespace('ram', 'urn:un:unece:uncefact:data:standard:ReusableAggregateBusinessInformationEntity:100');
            $number = IncRamID::get($dom);
            $name = $xpath->evaluate('string(/rsm:CrossIndustryInvoice/rsm:SupplyChainTradeTransaction/ram:ApplicableHeaderTradeAgreement/ram:BuyerTradeParty/ram:Name)');
            $subject = preg_replace('/[\r\n]+/', ' ', 'neue Rechnung ' . $number . ' für ' . $name);
            $message = $this->mailer->createMessage();
            $message->setFrom(['shi_re@322ud.de' => 'ShiRE']);
            $message->setTo([$recipient]);
            $message->setSubject($subject);
            $message->setPlainBody('automatische Nachricht');
            $failed = $this->mailer->send($message);
            if ($failed) throw new \RuntimeException('Mailversand hat Empfänger abgelehnt.');
            $result = 'System-Mail für Rechnung ' . $number . ' versendet.';
        } catch (\Throwable $e) {
            $this->logger->error('System-Mail für neue Rechnung fehlgeschlagen', ['exception' => $e, 'app' => 'shi_re']);
            $result = 'System-Mail fehlgeschlagen. Die Rechnung bleibt archiviert. Bitte die Administration bzw. das Serverprotokoll prüfen.';
        }
        try {
            $this->progress->finish($result);
        } catch (\Throwable $e) {
            $this->logger->warning('Mailstatus konnte nicht im Meldungsbereich gespeichert werden.', ['exception' => $e, 'app' => 'shi_re']);
        }
    }
}
