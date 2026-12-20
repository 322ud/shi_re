<?php
declare(strict_types=1);

namespace OCA\ShiRE\Service;

class BuildInfoService {
    public function __construct(private string $directory = __DIR__ . '/../../appinfo') {}

    public function info(): array {
        $directory = $this->directory;
        $version = 'nicht verfügbar';
        $xml = @file_get_contents($directory . '/info.xml');
        if ($xml !== false) {
            try {
                $dom = OdtInvoiceRenderer::xml($xml);
                $version = trim((new \DOMXPath($dom))->evaluate('string(/info/version)')) ?: $version;
            } catch (\InvalidArgumentException) {}
        }
        $result = ['version' => $version, 'commit' => null, 'commitDate' => null, 'modified' => null];
        $json = @file_get_contents($directory . '/build.json');
        $build = $json === false ? null : json_decode($json, true);
        if (!is_array($build) || !is_string($build['commit'] ?? null)
            || !preg_match('/^[a-f0-9]{40,64}$/D', $build['commit'])
            || !is_string($build['commitDate'] ?? null)
            || !preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}[+-]\d{2}:\d{2}$/D', $build['commitDate'])
            || !is_bool($build['modified'] ?? null)) return $result;
        try {
            $date = new \DateTimeImmutable($build['commitDate']);
        } catch (\Exception) { return $result; }
        return array_replace($result, [
            'commit' => $build['commit'],
            'commitDate' => $date->setTimezone(new \DateTimeZone('UTC'))->format('d.m.Y H:i:s') . ' UTC',
            'modified' => $build['modified'],
        ]);
    }
}
