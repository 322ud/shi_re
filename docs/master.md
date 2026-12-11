# ShiRE für Master einrichten

Als Mitglied der Nextcloud-Gruppe **ShiRE Master** verwalten Sie eine gemeinsame Rechnungskonfiguration für sich und Ihre zugeordneten Nutzer. Die Gruppenzugehörigkeit vergibt die Nextcloud-Administration. Ein Master kann nicht gleichzeitig als Nutzer einem anderen Master zugeordnet sein.

## Einrichtung öffnen

Beim ersten Öffnen von ShiRE erscheint **ShiRE einrichten**. **Rechnung erstellen** führt zum Rechnungsformular. **Rechnung erstellen** führt weiterhin direkt zum Formular. Nach erfolgreicher Übernahme öffnet sich bei späteren Aufrufen das Formular direkt. Der Button **Einrichtung** führt dann in das Einrichtungsformular und beendet den aktuellen Rechnungsentwurf.

Das Info-Symbol **ⓘ** auf der Einrichtungsseite öffnet diese Anleitung in einem eigenen Fenster. Die Bedienung des Rechnungsformulars beschreibt die [Benutzeranleitung](user.md).

## Daten aus einer Version < 0.6.0 übernehmen

Nach der Umstellung kann genau ein Master die bisherigen Einstellungen, Vorlagen und archivierten Rechnungen übernehmen. Wählen Sie dazu **Übernahme ausdrücklich starten**. Das bloße Öffnen der Einrichtung startet keine Übernahme. Übernommen werden Rechnungs-XML, PDFs einschließlich älterer PDF-Dateinamen, Nummernmarkierungen, die sechs Vorlagen und die Einstellungen der Rechnungserzeugung.

Der erste ausdrückliche Start reserviert die Übernahme für diesen Master. Laufende Entwürfe müssen zuvor abgeschlossen werden; ein ausstehendes Validator-Update verhindert ebenfalls die Übernahme. Bei abweichenden bereits vorhandenen Zieldateien bricht ShiRE mit einer Konfliktmeldung ab, statt sie zu überschreiben. Nach Behebung des Fehlers kann derselbe Master die Übernahme erneut starten.

Die ursprünglichen Dateien bleiben als Sicherung erhalten. Weitere Master beginnen mit Standardeinstellungen, einem leeren Archiv und den Standardvorlagen. Den technischen Updateweg und die Sicherung beschreibt die [Administrationsanleitung](admin.md#update-und-einmalige-ubernahme).

## Rechnungserzeugung

Die folgenden Einstellungen gelten für Sie und alle Ihnen zugeordneten Nutzer. Schalteränderungen werden sofort gespeichert. Eine gültige Mailadresse wird beim Verlassen des Eingabefeldes gespeichert.

| Einstellung | Wirkung | Standard |
| --- | --- | --- |
| XML-Validierung | Prüft die Rechnungs-XML mit INValidator, sofern die App verfügbar ist. Ohne diese Prüfung wird weiterhin XML erzeugt. | eingeschaltet |
| PDF-Erzeugung | Erzeugt zusätzlich eine PDF-Rechnung mit LibreOffice Writer. Ohne betriebsbereite PDF-Erzeugung bleibt die XML-Erzeugung verfügbar. | eingeschaltet |
| XML-Einbindung | Bettet die Rechnungs-XML mit MustangCLI in die PDF ein und prüft das Ergebnis. Benötigt PDF-Erzeugung, MustangCLI und Java. | eingeschaltet |
| PDF-Prüfung | Prüft die erzeugte PDF mit veraPDF auf PDF/A-3b. Benötigt PDF-Erzeugung und veraPDF. | eingeschaltet |
| System-Mail bei neuer Rechnung | Benachrichtigt die eingetragene Adresse nach erfolgreicher Archivierung einer neuen XML-Rechnung. | eingeschaltet, Empfänger zunächst leer |

Die Schalter installieren keine Programme. Fehlende Komponenten richtet die Administration ein. Schlägt eine ausgeführte XML-Einbindung oder PDF-Prüfung fehl, wird der betreffende PDF-Vorgang mit einem Fehler beendet. Werkzeugversionen, Serverpfade und die systemweite automatische Aktualisierung von INValidator verwaltet weiterhin die [Administration](admin.md).

### System-Mailversand

Die Anzeige **System-Mailversand** zeigt, ob Nextclouds Mailversand eingerichtet ist. Die Einrichtung des Mailservers bleibt Aufgabe der Administration.

Für Benachrichtigungen **System-Mail bei neuer Rechnung** einschalten, unter **Mail-Empfänger** eine einzelne gültige Adresse eintragen und das Eingabefeld verlassen. Ohne Adresse oder eingerichteten System-Mailversand wird keine Mail versendet. Ausschalten löscht die gespeicherte Adresse nicht.

Die Nachricht wird nach erfolgreicher Archivierung der XML verschickt, auch bei Storno-Rechnungen. Eine anschließende PDF-Archivierung löst keine zweite Nachricht aus. Entwürfe, verworfene Rechnungen und Archivdownloads lösen keine Nachricht aus.

- Absender: `ShiRE <shi_re@322ud.de>`; der Mailserver muss diesen Absender zulassen.
- Betreff: `neue Rechnung [Rechnungsnummer] für [Name des Rechnungsempfängers]`.
- Inhalt: `automatische Nachricht`, ohne Anhänge.

Erfolg oder Fehler erscheint im Meldungsbereich, sofern dieser eingeblendet ist. „Versendet“ bedeutet Übergabe an den Mailversand, nicht bestätigte Zustellung. Ein Versandfehler macht die bereits archivierte Rechnung nicht rückgängig und wird im Serverprotokoll dokumentiert.

### PDF-Metadaten

MustangCLI setzt den PDF-Autor (Author und XMP `dc:creator`) als `initialen@domain` vollständig in Kleinbuchstaben. Die Initialen stammen aus dem Anzeigenamen des angemeldeten Nextcloud-Nutzers (ersatzweise der Benutzerkennung), die Domain aus den letzten beiden Bestandteilen des von Nextcloud ermittelten Anfragehosts: Second-Level-Domain plus Top-Level-Domain, ohne Port und vorgelagerte Subdomains (z. B. `nextcloud.intern.my_domain.de` → `my_domain.de`). Es erfolgt keine Ermittlung der registrierbaren Domain anhand einer Public-Suffix-Liste: `cloud.example.co.uk` ergibt daher `co.uk`. IP-Adressen und einteilige Hostnamen bleiben unverändert.

Das PDF enthält die Versionen von ShiRE, MustangCLI und LibreOffice sowie bei aktiver Prüfung die verfügbaren Versionen von INValidator, KoSIT-Validator, XRechnung-Prüfszenario und veraPDF. Nicht ermittelbare Versionen erscheinen als `unbekannt`. Die Szenarioversion bezeichnet das konkrete Prüfrelease; die Versionsangaben sind kein eigenständiger Validierungsnachweis.

## Vorlagen und Ablage

Unter **Nextcloud/Dateien → ShiRE** finden Sie die Ordner **Config** und **Archiv**. Bearbeiten oder ersetzen Sie die Dateien direkt in **Config**:

| Dateien | Inhalt | Größenlimit je Datei |
| --- | --- | --- |
| `XRechnung.xml`, `Storno.xml` | Rechnungsstruktur, Ausstellerdaten und Ausgangswerte | 2 MiB |
| `XRechnung.odt`, `Storno.odt` | PDF-Layout und Platzhalter | 10 MiB |
| `XRechnung.tsv`, `Storno.tsv` | Zuordnung der ODT-Platzhalter zu XML-Feldern | 256 KiB |

Hochgeladene oder bearbeitete Dateien werden erst nach erfolgreicher Aktivierung verwendet. Jede fehlende Datei wird einzeln durch die entsprechende Standardvorlage aus `shi_re_config` ersetzt. Ohne gesondert eingerichtetes Standardverzeichnis verwendet ShiRE die mitgelieferten Vorlagen.

Bei aktiver PDF-Erzeugung prüft ShiRE die Konsistenz von XML, ODT und TSV. Bei inaktiver PDF-Erzeugung wird die XML-Verarbeitung geprüft. Eine fehlerhafte vorhandene Vorlage führt zu einer Fehlermeldung; sie wird nicht stillschweigend durch eine Standardvorlage ersetzt. Die Vorlagenprüfung ersetzt keine Prüfung einer konkreten Rechnung auf XRechnung-, ZUGFeRD- oder PDF/A-Konformität.

Nur der Master kann **Config** lesen und bearbeiten. **Archiv** können Master und zugeordnete Nutzer ausschließlich lesen; ShiRE schreibt die Rechnungen und Arbeitsdateien serverseitig. Die Einbindungen können nicht weitergeteilt werden. Änderungen an Vorlagen während eines Rechnungsvorgangs werden durch die Vorlagenversion erkannt.

### Formale Voraussetzungen für die Verarbeitung

Die XML-Struktur der mitgelieferten Vorlagen beibehalten und feste Angaben wie Aussteller, Anschrift, Steuerdaten und Bankverbindung anpassen. ShiRE befüllt vorhandene Felder; fehlende oder mehrdeutige Elemente können die Erstellung abbrechen lassen.

| Bereich | Voraussetzung |
| --- | --- |
| XML-Struktur | Wohlgeformtes CII-XML mit den Namespaces der Standardvorlage; keine DTD oder externen Entitäten. Genau eine Rechnungsposition. |
| Rechnung | Dokumenttyp `380`; Rechnungsnummer im Format `JJ NNN`, etwa `26 000`. Sie dient ohne Archiv als Ausgangswert für die nächste Nummer. |
| Pflichtstruktur | Rechnungsnummer/-typ, Ausstellungs-, Leistungs- und Fälligkeitsdatum; Käufername, Anschrift und Referenz; Positionsnummer, Produktbeschreibung, Nettopreis, Basismenge, Rechnungsmenge, Positionssteuer und Positionssumme; Währung, Kopfsteuer und Summenfelder der Standardvorlage. Diese Elemente nicht entfernen. |
| Berechnung | Eine Stundenposition (`HUR`), EUR und positive Umsatzsteuer der Kategorie `S`; Stundensatz mit höchstens zwei wirksamen Nachkommastellen. Nutzer geben Stunden in Zehntelschritten an. Weitere Positionen und Auslagen sind nicht unterstützt. |
| Zahlen und Daten | XML-Dezimalzahlen mit Punkt, ohne Tausendertrennzeichen; Datumswerte `JJJJMMTT` mit `format="102"`. Länderkennungen zweistellig, etwa `DE`. |
| Storno | Typ `384`, eine Position, Beschreibung und Verweis `InvoiceReferencedDocument/IssuerAssignedID` auf die Ursprungsrechnung. Die mitgelieferte Storno-Struktur erhalten. Beschreibung und negativer Nettobetrag sind editierbar; Steuer und Gesamtbetrag werden neu berechnet. Unterstützt wird die Stornierung auch von Teilbeträgen archivierter Rechnungen vom Typ `380` mit einer Position und einem Steuersatz. |

Für ODT und TSV gelten zusätzlich:

- TSV: UTF-8 ohne Kopfzeile, zwei oder drei durch echte Tabulatoren getrennte Spalten: `{{Platzhalter}}`, absoluter XPath, optional ein Beispielwert. Beispielwerte ersetzen keine fehlenden XML-Inhalte.
- Platzhalternamen beginnen mit einem ASCII-Buchstaben und enthalten nur Buchstaben, Ziffern und Unterstriche. Jeder Platzhalter hat genau einen Mapping-Eintrag; jeder Eintrag kommt im ODT vor. Mehrfache Verwendung im ODT ist erlaubt.
- Jeder XPath muss genau ein XML-Blattelement finden. Verfügbare Präfixe: `rsm`, `ram`, `qdt`, `udt` entsprechend den Standardvorlagen. `{{ID}}` mit nicht leerer Rechnungsnummer ist erforderlich.
- Platzhalter dürfen innerhalb eines Absatzes formatiert sein und in Kopf-/Fußzeilen stehen, aber nicht über Absatzgrenzen reichen. Makros, extern eingebundene Ressourcen, verschlüsselte und signierte ODT-Dateien werden abgewiesen; entpackt sind höchstens 50 MiB zulässig.
- `{{UnitPrice}}`, `{{BasisTotal}}`, `{{TaxTotal}}` und `{{GrandTotal}}` müssen ohne Rundung mit zwei Nachkommastellen darstellbar sein. `{{TaxRate}}` muss ganzzahlig darstellbar sein, etwa `19.00`. `{{DocumentType}}` unterstützt `380` und `384`.

### Darstellung und Nutzerinitialen

Für die Darstellung gelten:

- `{{Currency}}`: `EUR` → `€`; andere Währungen bleiben erhalten.
- `{{TaxRate}}`: `19.00` → `19`. Gebrochene Steuersätze werden mit Fehler abgewiesen, um keine falsche Prozentzahl darzustellen.
- `{{IBAN}}`: Vierergruppen von links, getrennt durch geschützte Leerzeichen U+00A0.
- `{{UnitPrice}}`, `{{BasisTotal}}`, `{{TaxTotal}}`, `{{GrandTotal}}`: zwei Nachkommastellen mit Komma, ohne Gleitkommarundung.
- Mengen und weitere XML-Felder mit Namen `…Amount`, `…Quantity`, `…Percent`: Dezimalpunkt wird zum Komma.
- XML-Datumsfelder im Format `102`: `YYYYMMDD` → `DD.MM.YYYY`.
- Namen, Kennungen, Adressen und Freitexte bleiben inhaltlich erhalten; XML-Sonderzeichen werden sicher eingesetzt. Zeilenumbrüche und Tabulatoren werden in ODF-Elemente umgewandelt.

Bei der XML-Erstellung wird `{{UserID}}` (Notiz mit SubjectCode `ABN`) mit den kleingeschriebenen Initialen des angemeldeten Nextcloud-Nutzers befüllt: „John Doe“ wird zu `jd`. Grundlage ist der Anzeigename, bei leerem Anzeigenamen der Benutzername. Leerzeichen und Bindestriche trennen Namensbestandteile. Eigene Vorlagen ohne diese Notiz bleiben verwendbar.

### Rechnungsnummerierung

Die nächste Rechnungsnummer wird aus der höchsten Nummer der aktiven XML-Vorlage (`ExchangedDocument/ram:ID`) und der archivierten Dateinamen im Format `JJ NNN.xml` sowie der Nummernmarkierungen `JJ NNN` ohne Erweiterung im Archiv des Masters berechnet. Die Vorlagennummer gilt als vorherige Nummer: Ohne Archiv ergibt beispielsweise `26 200` im Jahr 2026 die erste Rechnungsnummer `26 201`. Liegt das Jahr der höchsten Nummer vor dem aktuellen Serverjahr, beginnt die Nummerierung bei `JJ 000` des aktuellen Jahres. Auch bei vorhandenem Archiv bleibt die Vorlagennummer als Untergrenze berücksichtigt. PDF-Dateien werden bei der Nummernermittlung nicht berücksichtigt.

### Voraussetzungen für standardkonforme Rechnungen

**XRechnung:** Die Vorlagenprüfung kontrolliert die Verarbeitbarkeit und Zuordnung der Dateien, nicht sämtliche Regeln des Standards. Auch eine erfolgreiche Vorlagenprüfung ist deshalb kein Nachweis einer gültigen XRechnung. Maßgeblich sind die [XRechnung-Spezifikation und technischen Prüfarbeitsmittel der KoSIT](https://xeinkauf.de/xrechnung/).

Die mitgelieferte XML bezeichnet ihr Profil derzeit mit `urn:cen.eu:en16931:2017`. Der Dateiname „XRechnung“ allein bestätigt daher keine XRechnung-Konformität. Für XRechnung müssen unter anderem Profil-/Prozesskennungen, Verkäufer- und Käuferdaten, elektronische Adressen, Steuer-/Zahlungsangaben und die geforderte Käuferreferenz zum gewählten Standard und Empfänger passen. Die vollständigen Pflichtfelder und Geschäftsregeln stehen in den [Versionen und Bundles](https://xeinkauf.de/xrechnung/versionen-und-bundles/). Die fertig befüllte Rechnung mit dem passenden INValidator-Prüfszenario prüfen.

**PDF/A:** Ziel ist PDF/A-3b nach [ISO 19005-3](https://www.iso.org/standard/57229.html). Dazu müssen unter anderem Schriften eingebettet, Metadaten und Farbinformationen passend sowie Anhänge korrekt eingebunden sein. Auf dem Server verfügbare, einbettbare Schriften verwenden und nach Änderungen an Layout oder Schriften das fertige PDF mit veraPDF prüfen. Ein erfolgreich verarbeitbares ODT allein garantiert keine PDF/A-Konformität. Bei aktivierter XML-Einbindung zusätzlich die sichtbaren Rechnungsangaben mit der eingebetteten XML abgleichen.

## Weitere Nutzer zuordnen

Ein zugeordneter Nextcloud-Nutzer darf ShiRE mit den Einstellungen, Vorlagen und dem gemeinsamen Archiv dieses Masters verwenden. Er erhält keinen Einrichtungsbutton und kann weder Einstellungen noch Nutzerzuordnungen ändern.

1. Unter **Weitere Nutzer** die Auswahlliste **Nutzer zuordnen** öffnen. Bei Bedarf die Liste mit **Nutzer filtern** eingrenzen.
2. Den gewünschten Nutzer auswählen. Die Zuordnung wird sofort gespeichert; der Nutzer erscheint als Eintrag oberhalb der Auswahl.
3. Der Nutzer erhält Lesezugriff auf das gemeinsame Archiv in Nextcloud/Dateien und darf ShiRE verwenden.

Die Suche bietet nur lokale Nextcloud-Nutzer an, die nach den Sichtbarkeitsregeln der Installation für Sie sichtbar sind. Master und Nutzer, die bereits einem anderen aktiven Master zugeordnet sind, können nicht ausgewählt werden. Jeder Nutzer kann höchstens einem Master zugeordnet sein.

Alle zugeordneten Nutzer sehen **sämtliche Rechnungen und Arbeitsdateien** dieses gemeinsamen Archivs, auch Rechnungen anderer zugeordneter Nutzer. Es gibt innerhalb eines Master-Bereichs keine getrennten persönlichen Archive.

Mit **×** am Nutzereintrag entfernen Sie die Zuordnung sofort. Der Nutzer verliert die ShiRE-Nutzung und den Zugriff auf dieses Archiv; die Dateien bleiben erhalten. Bereits heruntergeladene Kopien werden nicht zurückgerufen.

Eine beliebige oder verbliebene Archivfreigabe allein genügt nicht für die ShiRE-Nutzung. Erforderlich ist die aktive, in der Einrichtung gespeicherte Zuordnung oder die aktive Master-Rolle. Andernfalls erscheint ausschließlich **„keine Nutzungsrechte definiert“**.

### Wenn ein Master die Gruppe verlässt

Verlassen Sie **ShiRE Master**, behalten nur Sie Lesezugriff auf Ihr bisheriges Archiv über **Nextcloud/Dateien**. In ShiRE sehen Sie die Fehlerseite **„keine Nutzungsrechte definiert“**. Der Zugriff auf **Config** entfällt; Ihre Nutzer verlieren ihre Zuordnung und sämtliche Zugriffe auf Ihren Bereich. Konfiguration und Archiv bleiben erhalten. Ein erneuter Beitritt zur Master-Gruppe stellt frühere Nutzer-Zuordnungen nicht automatisch wieder her.

## Rechnungsarchiv verwalten

Die Archivbearbeitung betrifft ausschließlich Ihren Master-Bereich. Die Anzeige nennt den bisherigen Archivstand oder **leer**.

**Nummer:** Das Feld ist mit der nächsten unbenutzten Rechnungsnummer vorbelegt; dabei zählen der aktive Vorlagensatz, archivierte Rechnungsnummern und übersprungene Nummern. Bei Bedarf eine andere Nummer im Format `JJ NNN`, beispielsweise `26 010`, eingeben und **überspringen** wählen. Sie muss größer als der bisherige Archivstand sein. ShiRE legt eine Nummernmarkierung an; diese zählt bei der nächsten Rechnungsnummer, erscheint aber nicht als Rechnung in der Archivliste. Zusätzlich berücksichtigt die Nummernvergabe die Nummer der aktiven Vorlage.

**Archiv öffnen** öffnet `ShiRE/Archiv` in der Files-App in einem neuen Fenster. **Archiv leeren** erscheint direkt daneben, sobald Rechnungs-XML, PDFs oder Nummernmarkierungen vorhanden sind.

**Archiv leeren:** Löscht Rechnungs-XML, PDFs und Nummernmarkierungen Ihres Archivs. Der Dialog verlangt ausdrücklich `ja`. Diese Löschung betrifft auch die gemeinsame Archivsicht Ihrer Slaves. Vorhandene Entwürfe müssen vor der Archivbearbeitung abgeschlossen oder gelöscht werden.

Die normale Auswahl, Anzeige und Verwendung archivierter Rechnungen beschreibt die [Benutzeranleitung](user.md#rechnungsarchiv).

## Eigene Vorlagen aktivieren

Der Bereich **Eigene Vorlagen** zeigt den aktiven, geprüften Vorlagensatz, Upload-Zeitpunkte und noch nicht aktivierte Änderungen in Config. Nextclouds Upload-Zeit wird verwendet, nicht das vom Original übernommene Änderungsdatum. Fehlt diese Information, steht dort **nicht bekannt**; Standardvorlagen haben kein Upload-Datum.

Änderungen in **Config** erscheinen als **Geänderte Vorlagen (noch nicht aktiviert)**. Es gibt keine automatische Prüfung nach Uploads. **aktivieren** prüft XML-Verarbeitung sowie ODT-/TSV-Zuordnung für XRechnung und Storno. Erst nach vollständigem Erfolg wird der gesamte Satz aktiviert. Fehlende Dateien werden dabei aus den Standardvorlagen ergänzt. Laufende Rechnungsentwürfe müssen vorher abgeschlossen werden. Diese technische Prüfung ersetzt keine vollständige XRechnung- oder PDF/A-Konformitätsprüfung.

Bei einem Fehler bleibt der bisherige aktive Satz verfügbar. Im Hauptbereich erscheint **Geltende Vorlagen wiederherstellen**: Der Button überschreibt die geänderten sechs Vorlagendateien in Config mit dem aktiven Stand und ergänzt dort fehlende Dateien. Nicht aktivierte Änderungen werden dabei verworfen; andere Dateien bleiben bestehen.

Beim ersten Start nach Einführung dieser Funktion wird der vorhandene gültige Vorlagensatz einmalig geprüft und als Ausgangsstand gesichert. Ist er ungültig, bilden die geprüften Standardvorlagen den Ausgangsstand; die Dateien in Config bleiben als Änderungen erhalten. Danach werden Uploads ausschließlich über **aktivieren** übernommen.

## Meldungsbereich

Der graue Meldungsbereich bleibt mit fester Höhe unten im Fenster sichtbar. Der weiße Bereich darüber scrollt separat; an seinem Ende steht **Rechnung erstellen**. Der Meldungsbereich protokolliert Verwaltungsaktionen dieser Master-Einrichtung, die einzelnen Vorlagenprüfungen und Fehler. Die letzten 100 Meldungen bleiben über das Neuladen hinaus erhalten und sind nur in der Master-Einrichtung sichtbar. Erfolgreiche Prüfungen beziehen sich auf den tatsächlich aktivierten Dateiinhalt.
