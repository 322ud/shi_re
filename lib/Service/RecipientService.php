<?php

declare(strict_types=1);

namespace OCA\ShiRE\Service;

use OCP\Contacts\IManager;
use OCP\IUserSession;

final class RecipientService {
    public function __construct(private IManager $contacts, private IUserSession $users) {
    }

    public function recipients(): array {
        if ($this->users->getUser() === null || !$this->contacts->isEnabled()) return [];
        $recipients = [];
        foreach ($this->contacts->getUserAddressBooks() as $book) {
            if ($book->getDisplayName() !== 'ShiRE' || $book->isSystemAddressBook()) continue;
            foreach ($book->search('', ['FN', 'ORG'], []) as $contact) {
                $company = self::parts($contact['ORG'] ?? '')[0] ?? '';
                $name = trim((string)($contact['FN'] ?? ''));
                if ($company === '' && $name === '') continue;
                $addresses = $contact['ADR'] ?? [];
                if (is_string($addresses)) $addresses = [$addresses];
                $address = self::parts($addresses[0] ?? '');
                $country = self::country($address[6] ?? '');
                $postcode = $address[5] ?? '';
                if ($country === 'US') {
                    $postcode = trim(($address[4] ?? '') . ' ' . $postcode);
                }
                $recipients[] = [
                    'company' => $company,
                    'name' => $company ?: $name,
                    'contactName' => $name,
                    'street' => implode(', ', array_filter([$address[2] ?? '', $address[1] ?? ''], fn ($v) => $v !== '')),
                    'postcode' => $postcode,
                    'city' => $address[3] ?? '',
                    'country' => $country,
                ];
            }
        }
        $collator = new \Collator('de_DE');
        usort($recipients, static function ($a, $b) use ($collator) {
            return (($a['company'] === '') <=> ($b['company'] === ''))
                ?: $collator->compare($a['name'], $b['name'])
                ?: $collator->compare($a['contactName'], $b['contactName'])
                ?: strcmp(json_encode($a), json_encode($b));
        });
        return array_map(static function ($recipient) {
            unset($recipient['company'], $recipient['contactName']);
            return $recipient;
        }, $recipients);
    }

    private static function parts(string $value): array {
        // Split structured vCard values without splitting escaped semicolons.
        $parts = preg_split('/(?<!\\\\)(?:\\\\\\\\)*\K;/', $value);
        return array_map(static fn ($part) => trim(strtr($part, [
            '\\n' => "\n", '\\N' => "\n", '\\;' => ';', '\\,' => ',', '\\\\' => '\\',
        ])), $parts);
    }

    private static function country(string $country): string {
        if ($country === '') return 'DE';
        if (preg_match('/^[a-z]{2}$/i', $country)) return strtoupper($country);
        foreach (['de', 'en'] as $language) {
            $countries = \ResourceBundle::create($language, 'ICUDATA-region')?->get('Countries');
            foreach ($countries ?? [] as $code => $name) {
                if (strlen($code) === 2 && mb_strtolower($name) === mb_strtolower($country)) return $code;
            }
        }
        return $country;
    }
}
