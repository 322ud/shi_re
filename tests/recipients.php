<?php

declare(strict_types=1);

namespace OCP\Contacts { interface IManager {} }
namespace OCP { interface IUserSession {} }
namespace {
    require __DIR__ . '/../lib/Service/RecipientService.php';
    function check($actual, $expected): void {
        if ($actual !== $expected) throw new \RuntimeException(var_export([$actual, $expected], true));
    }
    $users = new class implements \OCP\IUserSession {
        public bool $loggedIn = true;
        public function getUser() { return $this->loggedIn ? new \stdClass() : null; }
    };
    $manager = new class implements \OCP\Contacts\IManager {
        public array $books = [];
        public function isEnabled() { return true; }
        public function getUserAddressBooks() { return $this->books; }
    };
    $book = new class {
        public string $name = 'ShiRE';
        public array $entries = [];
        public function getDisplayName() { return $this->name; }
        public function isSystemAddressBook() { return false; }
        public function search($pattern, $properties, $options) { return $this->entries; }
    };
    $service = new \OCA\ShiRE\Service\RecipientService($manager, $users);
    check($service->recipients(), []);
    $manager->books = [$book];
    check($service->recipients(), []);
    $book->entries = [
        ['FN' => 'Zora Privat'],
        ['FN' => 'Kontakt Z', 'ORG' => 'Zulu;Abteilung'],
        ['FN' => 'Anna Privat'],
        ['FN' => 'Kontakt A', 'ORG' => 'Ähre GmbH', 'ADR' => [';;Hauptstr. 1;Köln;;50667;Deutschland']],
        ['FN' => 'Kontakt B', 'ORG' => 'Beta\\; Partner', 'ADR' => [';;Rue 2;Paris;;75001;France', ';;Ignored;Ignored;;123;DE']],
        ['FN' => '', 'ORG' => ''],
    ];
    $result = $service->recipients();
    check(array_column($result, 'name'), ['Ähre GmbH', 'Beta; Partner', 'Zulu', 'Anna Privat', 'Zora Privat']);
    check($result[0], ['name' => 'Ähre GmbH', 'street' => 'Hauptstr. 1', 'postcode' => '50667', 'city' => 'Köln', 'country' => 'DE']);
    check($result[1]['country'], 'FR');
    check($result[1]['street'], 'Rue 2');
    foreach ([
        ['VA', 'US', 'VA 23223'],
        ['VA', 'us', 'VA 23223'],
        ['', 'US', '23223'],
        ['BE', 'DE', '23223'],
    ] as [$region, $country, $postcode]) {
        $book->entries = [['FN' => 'US recipient', 'ADR' => [";;Main St;Richmond;$region;23223;$country"]]];
        check($service->recipients()[0]['postcode'], $postcode);
    }
    $book->name = 'Andere';
    check($service->recipients(), []);
    $book->name = 'ShiRE';
    $users->loggedIn = false;
    check($service->recipients(), []);
    echo "Recipient service tests passed.\n";
}
