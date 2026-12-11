<?php
declare(strict_types=1);

namespace OCA\ShiRE\Service;

/** Builds a cancellation with editable text/net and trusted archived parties/tax rate. */
final class CancellationInvoiceService {
    public function build(string $template, string $archived, string $number, \DateTimeImmutable $date, string $userName = '', ?array $edits = null): \DOMDocument {
        $dom = OdtInvoiceRenderer::xml($template);
        $source = OdtInvoiceRenderer::xml($archived);
        $xp = OdtInvoiceRenderer::xpath($dom);
        $original = OdtInvoiceRenderer::xpath($source);
        $document = '/rsm:CrossIndustryInvoice/rsm:ExchangedDocument';
        $transaction = '/rsm:CrossIndustryInvoice/rsm:SupplyChainTradeTransaction';
        $line = $transaction . '/ram:IncludedSupplyChainTradeLineItem';
        $settlement = $transaction . '/ram:ApplicableHeaderTradeSettlement';
        $summary = $settlement . '/ram:SpecifiedTradeSettlementHeaderMonetarySummation';
        $get = static function (\DOMXPath $xpath, string $path): \DOMElement {
            $nodes = $xpath->query($path);
            if ($nodes === false || $nodes->length !== 1 || !($nodes->item(0) instanceof \DOMElement)) {
                throw new \InvalidArgumentException('Storno: Feld fehlt oder ist mehrdeutig: ' . $path);
            }
            return $nodes->item(0);
        };
        $set = static function (string $path, string $value) use ($get, $xp): void {
            $get($xp, $path)->textContent = $value;
        };
        $copy = static function (string $path) use ($get, $xp, $original, $dom): void {
            $target = $get($xp, $path);
            $target->parentNode->replaceChild($dom->importNode($get($original, $path), true), $target);
        };
        if (trim($get($original, $document . '/ram:TypeCode')->textContent) !== '380'
            || trim($get($xp, $document . '/ram:TypeCode')->textContent) !== '384') {
            throw new \InvalidArgumentException('Storno benötigt eine archivierte Rechnung (380) und eine Storno-Vorlage (384).');
        }
        $get($original, $line);
        $get($xp, $line);
        $get($original, $settlement . '/ram:ApplicableTradeTax');
        $oldNumber = trim($get($original, $document . '/ram:ID')->textContent);
        if ($oldNumber === '' || $oldNumber === $number) throw new \InvalidArgumentException('Storno benötigt eine neue Rechnungsnummer.');
        $product = $line . '/ram:SpecifiedTradeProduct';
        $sourceDescription = $original->query($product . '/ram:Description')->item(0);
        $description = trim(($sourceDescription ?? $get($original, $product . '/ram:Name'))->textContent);
        if ($edits !== null) {
            $description = $edits['description'] ?? null;
            if (!is_string($description) || trim($description) === '') {
                throw new \InvalidArgumentException('Storno: Beschreibung fehlt.');
            }
        }
        if ($xp->query($product . '/ram:Description')->length === 0) {
            $get($xp, $product)->appendChild($dom->createElementNS($get($xp, $product)->namespaceURI, 'ram:Description'));
        }
        $set($product . '/ram:Description', trim($description));
        $netText = $edits === null ? '-' . trim($get($original, $summary . '/ram:TaxBasisTotalAmount')->textContent) : ($edits['basisTotal'] ?? null);
        if (!is_string($netText) || !preg_match('/^-([0-9]{1,9})(?:[.,]([0-9]{1,2}))?$/D', trim($netText), $match)) {
            throw new \InvalidArgumentException('Storno: Nettobetrag muss negativ sein und höchstens zwei Nachkommastellen haben.');
        }
        $netCents = (int)$match[1] * 100 + (int)str_pad($match[2] ?? '', 2, '0');
        if ($netCents === 0) throw new \InvalidArgumentException('Storno: Nettobetrag muss kleiner als null sein.');
        $rateText = trim($get($original, $settlement . '/ram:ApplicableTradeTax/ram:RateApplicablePercent')->textContent);
        if (!preg_match('/^([0-9]{1,3})(?:\.([0-9]{1,2}))?$/D', $rateText, $match)) {
            throw new \InvalidArgumentException('Storno: Ungültiger archivierter Steuersatz.');
        }
        $rate = (int)$match[1] * 100 + (int)str_pad($match[2] ?? '', 2, '0');
        if ($rate > 10000) throw new \InvalidArgumentException('Storno: Ungültiger archivierter Steuersatz.');
        $taxCents = intdiv($netCents * $rate + 5000, 10000);
        $money = static fn (int $cents): string => ($cents < 0 ? '-' : '') . intdiv(abs($cents), 100) . '.' . str_pad((string)(abs($cents) % 100), 2, '0', STR_PAD_LEFT);
        IncRamID::set($dom, $number);
        // Match the user initials used for ordinary invoices; do not reuse the archived author.
        preg_match_all('/(?:^|[\s\p{Z}\p{Pd}]+)(\p{L}|\p{N})/u', trim($userName), $initials);
        $userId = mb_strtolower(implode('', $initials[1]), 'UTF-8');
        foreach ($xp->query($document . '/ram:IncludedNote[ram:SubjectCode="ABN"]/ram:Content') as $content) {
            $content->textContent = $userId;
        }
        $set($document . '/ram:IssueDateTime/udt:DateTimeString', $date->format('Ymd'));
        $get($xp, $document . '/ram:IssueDateTime/udt:DateTimeString')->setAttribute('format', '102');
        $copy($transaction . '/ram:ApplicableHeaderTradeAgreement');
        $copy($settlement . '/ram:InvoiceCurrencyCode');
        $copy($line . '/ram:SpecifiedLineTradeSettlement/ram:ApplicableTradeTax');
        $copy($settlement . '/ram:ApplicableTradeTax');
        foreach (['LineTotalAmount' => $netCents, 'TaxBasisTotalAmount' => $netCents, 'TaxTotalAmount' => $taxCents,
            'GrandTotalAmount' => $netCents + $taxCents, 'DuePayableAmount' => $netCents + $taxCents] as $tag => $cents) {
            $set($summary . '/ram:' . $tag, $money(-$cents));
        }
        foreach (['ChargeTotalAmount', 'AllowanceTotalAmount', 'TotalPrepaidAmount'] as $tag) {
            foreach ($xp->query($summary . '/ram:' . $tag) as $amount) $amount->textContent = '0.00';
        }
        $set($settlement . '/ram:ApplicableTradeTax/ram:CalculatedAmount', $money(-$taxCents));
        $set($settlement . '/ram:ApplicableTradeTax/ram:BasisAmount', $money(-$netCents));
        $netPath = $line . '/ram:SpecifiedLineTradeSettlement/ram:SpecifiedTradeSettlementLineMonetarySummation/ram:LineTotalAmount';
        $set($netPath, $money(-$netCents));
        $price = $line . '/ram:SpecifiedLineTradeAgreement/ram:NetPriceProductTradePrice';
        $set($price . '/ram:ChargeAmount', $money($netCents));
        foreach ($xp->query($price . '/ram:BasisQuantity') as $basis) {
            $basis->textContent = '1';
            $basis->setAttribute('unitCode', 'C62');
        }
        $quantity = $get($xp, $line . '/ram:SpecifiedLineTradeDelivery/ram:BilledQuantity');
        $quantity->textContent = '-1';
        $quantity->setAttribute('unitCode', 'C62');
        $set($settlement . '/ram:InvoiceReferencedDocument/ram:IssuerAssignedID', $oldNumber);
        // Optional dates in custom templates must not retain their sample dates.
        foreach ($xp->query($transaction . '//udt:DateTimeString') as $value) {
            $value->textContent = $date->format('Ymd');
            $value->setAttribute('format', '102');
        }
        return $dom;
    }
}
