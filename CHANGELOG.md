# Änderungsprotokoll

## 0.6.1

- Rechnungsformular auf die verfügbare Fensterhöhe begrenzt und vertikal scrollbar gemacht. Die Aktionsbuttons bleiben auch bei kleinen Fenstern und längeren Rechnungen erreichbar.
- Bei deutschen Rechnungsempfängern entfällt die Länderkennung „/DE“ in der PDF-Adresse, auch bei Stornorechnungen. Formular und XML-Rechnungsdaten bleiben unverändert.
- Administration um die Anzeige der installierten Version, Commit-ID und Commit-Datum ergänzt. Lokale Änderungen und fehlende Build-Angaben werden kenntlich gemacht.
- Release-Pakete und Deployment liefern die Git-Build-Angaben automatisch mit; bei signierten Paketen werden sie vor der Signierung eingefügt.

## 0.6.0

- Vorlagenänderungen in Config werden erst nach ausdrücklicher Prüfung und Aktivierung verwendet; der aktive Satz bleibt separat erhalten. Wiederherstellung fehlerhafter Änderungen, Vorlagenübersicht und persistenter Meldungsbereich in der Master-Einrichtung ergänzt.
- Temporäre Nextcloud-Protokollierung für Config-Uploads entfernt.

- Eigener Scanner für die eingebundenen Master-Ordner: relative Vorlagendateinamen werden im Dateicache erfasst, statt vom Scanner des Datenverzeichnisses übersprungen zu werden (WebDAV-Upload mit HTTP 404).

- Dateisystem-App-Typ registriert, damit die Master-/Slave-Einbindungen auch bei Files-/WebDAV-Anfragen geladen werden. Für bereits installierte 0.6.0 ist die Aktualisierung des gespeicherten App-Typs dokumentiert.
- Master-Gruppe „ShiRE Master“, höchstens eine Master-Zuordnung je Slave und serverseitige Nutzungsprüfung.
- Getrennte Einstellungen, sechs Vorlagen und ein Archiv je Master; Einbindung in Nextcloud/Dateien mit Schreibrechten ausschließlich für die Master-Konfiguration.
- Master-Einrichtungsseite beim ersten Aufruf; später Einrichtungsbutton neben „ShiRE schließen“. Rechnungseinstellungen, Mail und Archivbearbeitung aus der Administration verschoben.
- Ausdrücklich gestartete einmalige Übernahme bisheriger Daten, mit Sperre, Konfliktprüfung und wiederholbarer Fortsetzung für denselben Master.
- Ehemalige Master behalten nur Archiv-Leserechte in Dateien; ihre Slaves sowie deaktivierte Slaves verlieren den Zugriff.
- Neue Setup-Route: reguläres Nextcloud-App-Update beziehungsweise nach manuellem Codeaustausch `occ upgrade` erforderlich. Live-Prüfung von Route und Dateien-/WebDAV-Berechtigungen steht aus.


- Rechnungsdaten werden direkt in `draft.xml` ergänzt und dort geprüft. Bei Annahme wird die Datei in `<Rechnungsnummer>.xml` umbenannt; die separate `tmp.xml` entfällt. Hashprüfung, Validierungsnachweis und Schutz vor Überschreiben bleiben erhalten.
- Vor dem Update laufende Rechnungsstellungen abschließen oder verwerfen; alte Prüfdateien werden nicht in den neuen Ablauf übernommen.

## 0.5.5

- Optionale E-Mail-Benachrichtigung nach der Archivierung einer neuen XML-Rechnung oder Storno-Rechnung, mit administrativ einstellbarer Empfängeradresse. Die Oberfläche zeigt den vorgesehenen Versand und dessen Ergebnis an.
- Rechnungsdownloads erfolgen auf Wunsch über „XML speichern“ beziehungsweise „PDF speichern“ statt automatisch. Die PDF-Vorschau wird durch eine angepasste Content-Security-Policy ermöglicht.
- MustangCLI und veraPDF werden in ihren Standardverzeichnissen automatisch gesucht; bei mehreren Installationen wird die höchste Version ausgewählt. Administration und Meldungsbereich zeigen die ausgewählten Versionen beziehungsweise die Nichtverfügbarkeit an.
- Eigene Vorlagen können auch bei zuvor deaktivierter Vorlagenoption installiert werden und werden nach erfolgreichem Upload und erfolgreicher Prüfung automatisch aktiviert.
- Bei deaktivierter XML-Validierung bleibt INValidator in der Nextcloud-Navigation sichtbar. Die zuvor gewählte Einstellung zum Ausblenden bleibt für eine erneute Aktivierung gespeichert.
- Unter „Archiv bearbeiten…“ können Administratoren Rechnungsnummern durch Nummernmarkierungen (Dummys) gezielt überspringen. Markierungen werden bei der nächsten Rechnungsnummer berücksichtigt, erscheinen aber nicht in der Rechnungsauswahl.
- Rechnungsnummerierung und Archivstatus berücksichtigen XML-Rechnungen und Nummernmarkierungen; „Archiv leeren“ entfernt auch die Markierungen und aktualisiert die Statusanzeige.
- Administrationsoberfläche und Dokumentation für Werkzeugauswahl, Mailversand und Archivbearbeitung ergänzt.

### Aktualisierung

Das reguläre Nextcloud-App-Update durchführen, die App-Seite neu laden und in der
Administration „Systemprüfung wiederholen“ wählen. Bestehende Routen werden
weiterverwendet; eine zusätzliche Routencache-Aktualisierung ist nicht erforderlich.
Für abweichende MustangCLI-Pfade den bisherigen Konfigurationsschlüssel
`shi_re_mustang_jar` durch `shi_re_mustang` ersetzen. Ohne eigene Pfadangaben werden
`/opt/mustang` und `/opt/verapdf` durchsucht. Einzelheiten stehen in der
[Administrationsanleitung](docs/admin.md).

## 0.5.4

- Entwurfszugriffe verwenden ausschließlich die bereits vorhandene gemeinsame Nextcloud-Sperre für Rechnungen und Validator-Updates. Die zusätzliche Temp-Datei `shi_re_draft.lock`, deren Öffnen bei ungeeigneten Dateirechten scheiterte, entfällt.

## 0.5.3

- Fehlenden `ValidatorUpdateService` in die versionierten Release-Dateien aufgenommen: Ohne diesen Dienst kann der Administrationscontroller nicht geladen werden; betroffen sind unter anderem Meldungsbereich und XML-Validierung (HTTP 500).
- Der Release-Build prüft nun ausdrücklich, dass dieser Dienst enthalten ist. Zur Reparatur ein vollständiges korrigiertes App-Paket installieren; bestehende Routen und Einstellungen bleiben unverändert.

## 0.5.2

- Administrativ erlaubte INValidator-Updates können beim Öffnen der Rechnungsansicht durch jeden angemeldeten Benutzer ausgeführt werden; Releaseprüfung nur bei eingeschalteter XML-Validierung.
- Updates sperren neue Rechnungsvorgänge und prüfen anschließend aktive Entwürfe erneut. Bei aktiver Rechnung wird das Update zurückgestellt.
- Nach unterbrochenen Updates verhindert eine bleibende Sperrmarkierung neue Rechnungen bis zur administrativen Prüfung; Wiederherstellung siehe Administrationsanleitung.
- Bestehende Routen werden weiterverwendet. Reguläres App-Update durchführen und die Rechnungsansicht neu laden, damit das aktualisierte JavaScript geladen wird.

## 0.5.1

- App-Store-Beschreibung überarbeitet und Dokumentationslinks aktualisiert.

## 0.5.0 – 2026-11-24

- Unterstützung für Nextcloud 34 und 35; Nextcloud-35-Kompatibilitätsprüfung vom Maintainer bestätigt.
- Administrationsseite mit Tabellen für Einstellungen und Komponenten neu strukturiert.
- PDF-Erzeugung, XML-Einbindung, PDF-Prüfung und Meldungsbereich separat konfigurierbar.
- Bei Rechnung und Storno zeigt eine Liste unter dem Erstellen-Button die aktiven Verarbeitungsschritte.
- Archivliste linksbündig unter dem Archiv-Button ausgerichtet.
- Fensterkennungen werden auch auf lokalen HTTP-Testhosts ohne `crypto.randomUUID` kryptografisch zufällig erzeugt; bestehende Kennungen bleiben beim Neuladen erhalten.
- PDF-Metadaten und Administrationsdokumentation aktualisiert.

### Aktualisierung

Das reguläre Nextcloud-App-Update verwenden und die App-Seite anschließend neu laden.
Gespeicherte Einstellungen bleiben erhalten. Neue Optionen und Serverpfade sind
in [der Administrationsanleitung](docs/admin.md) beschrieben.
