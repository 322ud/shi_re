# ShiRE

Nextcloud-App zum Erstellen einer [ZUGFeRD](https://www.ferd-net.de/)-Rechnung auf Grundlage von Vorlagen und Eingaben in einer Eingabemaske.

## Funktionsweise

- Die Rechnungsparameter werden aus einer XML-Vorlage gelesen und in der Eingabemaske ergänzt.
- Optional wird die XML-Datei über [INValidator](https://github.com/322ud/inv_validator) mit dem [KoSIT-Validator](https://github.com/itplr-kosit/validator) geprüft.
- Optional wird die ODT-Vorlage mit denselben Rechnungsparametern ergänzt, mit [LibreOffice](https://de.libreoffice.org/) in eine PDF-Datei exportiert und die XML-Datei mit [MustangCLI](https://www.mustangproject.org/kommandozeile) in die PDF-Datei eingebettet.
- Optional wird das Ergebnis mit [veraPDF](https://verapdf.org) auf den PDF-Standard [PDF/A-3b](https://de.wikipedia.org/wiki/PDF/A) geprüft.
- Die XML-Datei und optional die PDF-Datei werden als Rechnung bereitgestellt.
- Optional meldet ShiRE eine neu archivierte Rechnung mit einer System-Mail.

![ShiRE-Eingabemaske mit Beispielrechnung für 0,3 Stunden Entwicklung](./img/eingabemaske.png)

*Lokale Vorschau der Eingabemaske mit fiktiven Beispieldaten, ohne Nextcloud-Rahmen. Das Erscheinungsbild kann je nach Nextcloud-Design abweichen.*

![Beispiel einer mit ShiRE erzeugten PDF-Rechnung](./img/rechnung.png)

*PDF-Rechnung aus der ODT-Vorlage mit eingebetteter Rechnungs-XML.*

## Aktueller Stand und Ausblick

ShiRE verarbeitet Rechnungen mit einer einzelnen Rechnungsposition und festem Nummernformat sowie deren vollständige Stornierung. Mitglieder der Nextcloud-Gruppe „ShiRE Master“ verwalten jeweils eigene Einstellungen, Vorlagen und Archive. Zugeordnete Nutzer verwenden denselben Bereich; zwischen Mastern sind die Bereiche getrennt. Hinweise zur erstmaligen Übernahme bisheriger Daten stehen in der [Administrationsanleitung](./docs/admin.md#update-und-einmalige-ubernahme).

Zukünftige Weiterentwicklungen sind angedacht, aber bisher nicht konkret geplant:

- Rechnungsempfänger aus der Kontakte-App,
- getrennte Bereiche für mehrere Benutzer,
- Unterstützung mehrerer Rechnungssteller,
- Unterstützung anderer Rechnungsnummernformate,
- Unterstützung mehrerer Rechnungspositionen.

## Dokumentation

Die [Benutzeranleitung](./docs/user.md) beschreibt das Erstellen einer Rechnung, das Rechnungsarchiv und Storno-Rechnungen.

Die [Master-Anleitung](./docs/master.md) beschreibt die Einrichtung eines Master-Bereichs und die Zuordnung weiterer Nutzer.

Die [Administrationsanleitung](./docs/admin.md) beschreibt Installation, Systemvoraussetzungen, Einstellungen und die Nutzung eigener Vorlagen.

Die [Entwicklerdokumentation](./docs/developer.md) beschreibt technische Abläufe, Tests, Frontend-Build und Release-Signierung.

## Zum Namen

[Shire Horses](https://de.wikipedia.org/wiki/Shire_Horse) sind Kaltblüter – der Inbegriff des Zugpferds. Der Name ShiRE spielt damit auf das Rechnungsformat „ZUGFeRD“ an.

## Lizenz

ShiRE: [AGPL-3.0-or-later](LICENSE). Fremdkomponenten: [Hinweise](THIRD_PARTY_NOTICES.md) und [Lizenztexte](LICENSES/).
