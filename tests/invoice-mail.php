<?php
declare(strict_types=1);
namespace OCP { interface IConfig {} }
namespace OCP\Mail { interface IMailer {} }
namespace Psr\Log { interface LoggerInterface {} }
namespace OCA\ShiRE\Service {
    class ProgressService {
        public array $events = [];
        public function finish(string $text): void { $this->events[] = $text; }
    }
}
namespace {
    foreach (['InvoiceMailService', 'OdtInvoiceRenderer', 'IncRamID'] as $class) require __DIR__ . '/../lib/Service/' . $class . '.php';
    function check(bool $ok): void { if (!$ok) throw new \RuntimeException('Mail assertion failed'); }
    $config = new class implements \OCP\IConfig {
        public string $mode = 'smtp';
        public array $values = ['invoice_mail_recipient' => 'office@example.org'];
        public function getSystemValue($key, $default) { return $this->mode; }
        public function getAppValue($app, $key, $default) { return $this->values[$key] ?? $default; }
    };
    $mailer = new class implements \OCP\Mail\IMailer {
        public array $sent = [];
        public bool $fail = false;
        public function validateMailAddress($address) { return filter_var($address, FILTER_VALIDATE_EMAIL) !== false; }
        public function createMessage() { return new class {
            public array $data = [];
            public function __call($name, $args) { $this->data[$name] = $args[0]; return $this; }
        }; }
        public function send($message) {
            if ($this->fail) throw new \RuntimeException('SMTP unavailable');
            $this->sent[] = $message->data;
            return [];
        }
    };
    $logger = new class implements \Psr\Log\LoggerInterface {
        public array $errors = [];
        public function error($message, $context) { $this->errors[] = $message; }
        public function warning($message, $context) {}
    };
    $progress = new \OCA\ShiRE\Service\ProgressService();
    $service = new \OCA\ShiRE\Service\InvoiceMailService($config, $mailer, $logger, $progress);
    $xml = '<rsm:CrossIndustryInvoice xmlns:rsm="urn:un:unece:uncefact:data:standard:CrossIndustryInvoice:100" xmlns:ram="urn:un:unece:uncefact:data:standard:ReusableAggregateBusinessInformationEntity:100"><rsm:ExchangedDocument><ram:ID>26 200</ram:ID></rsm:ExchangedDocument><rsm:SupplyChainTradeTransaction><ram:ApplicableHeaderTradeAgreement><ram:BuyerTradeParty><ram:Name>Müller &amp; Sohn</ram:Name></ram:BuyerTradeParty></ram:ApplicableHeaderTradeAgreement></rsm:SupplyChainTradeTransaction></rsm:CrossIndustryInvoice>';
    $service->notify($xml);
    check($mailer->sent === [[
        'setFrom' => ['shi_re@322ud.de' => 'ShiRE'], 'setTo' => ['office@example.org'],
        'setSubject' => 'neue Rechnung 26 200 für Müller & Sohn', 'setPlainBody' => 'automatische Nachricht',
    ]]);
    check(str_contains($progress->events[0], 'versendet'));
    $config->mode = '';
    $service->notify($xml);
    $config->mode = 'smtp';
    $config->values['invoice_mail_enabled'] = 'no';
    $service->notify($xml);
    $config->values['invoice_mail_enabled'] = 'yes';
    $config->values['invoice_mail_recipient'] = '';
    $service->notify($xml);
    check(count($mailer->sent) === 1 && count($progress->events) === 1);
    $config->values['invoice_mail_recipient'] = 'office@example.org';
    $mailer->fail = true;
    $service->notify($xml);
    check(count($logger->errors) === 1 && str_contains($progress->events[1], 'bleibt archiviert'));
    echo "Invoice mail tests passed\n";
}
