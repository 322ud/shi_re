# ShiRE – Entwicklerdokumentation

Diese Anleitung beschreibt die technischen Abläufe, Tests sowie das Bauen und Signieren von ShiRE. Alle Shell-Befehle werden vom Repository-Hauptverzeichnis aus ausgeführt; relative Dateipfade im Text beziehen sich ebenfalls darauf.

Für Bedienung und Servereinrichtung siehe die [Benutzeranleitung](user.md) und die [Administrationsanleitung](admin.md). Zurück zur [Projektübersicht](../README.md).

## Master-Bereiche ab 0.6.0

`TenantContext` löst die aktive Master-Zuordnung aus Gruppenmitgliedschaft und serverseitiger Registry auf. `AccessMiddleware` prüft die Rechnungsendpunkte; `SetupController` verlangt zusätzlich die Master-Rolle und behält Nextclouds CSRF-Schutz. Die Registry wird unter einer Nextcloud-Sperre geändert; der AppConfig-Cache wird innerhalb der Sperre neu geladen, damit parallele Änderungen nicht mit zuvor gelesenen Werten überschrieben werden.

`IAppData` wird im ShiRE-Container auf `TenantStorage` abgebildet. Rechnungsdienste arbeiten dadurch im jeweiligen `archiv`; native Nextcloud-Nodes halten die Dateioperationen und die Dateicache-Sicht zusammen. In Nextcloud/Dateien erscheinen die Unterordner als `ShiRE/Config` und `ShiRE/Archiv`; die internen Verzeichnisnamen in AppData bleiben `config` und `archiv`. `TenantMountProvider` verwendet Nextclouds Jail- und PermissionsMask-Wrapper: Konfiguration mit Maske 15 (ohne Weiterteilen), Archiv mit Maske 1. Diese internen Nextcloud-Wrapper sind bei Updates auf Kompatibilität zu prüfen. Gruppenereignisse entfernen Slave-Zuordnungen bei Beförderung und beim Ausscheiden eines Masters.

Der gemeinsame Rechnungs-/Validator-Lock bleibt global. Der Update-Marker bleibt im systemweiten alten ShiRE-AppData-Verzeichnis; aktive Entwürfe aller Master werden vor Updates geprüft. Die Datenübernahme verwendet denselben Lock und reserviert dauerhaft ihren ersten ausdrücklich startenden Master. Sie kopiert idempotent ohne Überschreiben abweichender Zieldateien.

`tests/tenants.php` prüft Rollen, Sichtbarkeitsfilter, Zuordnungen, Datenisolation, Mount-Masken, Übernahme, Vorlagenrückfall, Archivoperationen und den Einstieg über den echten PageController an simulierten Nextcloud-Grenzen. `tests/setup-browser.js` prüft die Einrichtungsoberfläche und den roten Button. Diese Tests bestätigen keine Live-Erreichbarkeit der Route oder WebDAV-Rechte. Die noch erforderliche Prüfung und der App-Updateweg stehen in der [Administrationsanleitung](admin.md#update-und-einmalige-ubernahme).

API-Grundlagen: [Mount-Provider](https://github.com/nextcloud/server/blob/stable34/lib/public/Files/Config/IMountProvider.php), [AppConfig-Cache](https://github.com/nextcloud/server/blob/stable34/lib/public/IAppConfig.php), [Autocomplete-Filter](https://github.com/nextcloud/server/blob/stable34/lib/public/Collaboration/AutoComplete/AutoCompleteFilterEvent.php).

## Fortschrittsabfrage und Einstellungen


Während der Verarbeitung fragt der Browser den Serverfortschritt alle 500 ms ab. Der Schalter speichert über die bestehende Admin-Route `/admin/validator/settings`; die Fortschrittsabfrage verwendet `/validator/status` mit `action: progress`. Die neueren separaten Routen bleiben als kompatible Aliase erhalten. Der Server gibt die PHP-Sitzungssperre frei, damit die Abfragen während laufender Konvertierungen beantwortet werden können. Ein begrenzter Fortschrittsstand pro Benutzer wird in den Nextcloud-Benutzereinstellungen gespeichert, beim nächsten Vorgang ersetzt und nach einer Stunde nicht mehr ausgeliefert. Abfragen sind zusätzlich an Fenster und zufällige Vorgangskennung gebunden. Es entsteht kein dauerhaft wachsendes Protokoll; bei ausgeschalteter Option werden weder Fortschrittsstände geschrieben noch abgefragt.

## Validierungsnachweis, PDF-Erzeugung und Download

Der KoSIT-Prüfbericht wird im Ablauf nicht angezeigt. Wenn ein Bericht vorliegt, öffnet „Bericht als PDF speichern“ den Browser-Druckdialog. Ohne verfügbaren und aktivierten INValidator entfällt der XML-Prüfbericht; die PDF-Prüfung durch Mustang und gegebenenfalls veraPDF bleibt aktiv.

Angenommene XML-Dateien werden dauerhaft als `<Rechnungsnummer>.xml` archiviert. Die höchste archivierte Rechnungsnummer stammt aus Dateinamen im Format `JJ NNN.xml`. Der Archivstand der Einrichtung und die nächste Rechnungsnummer berücksichtigen zusätzlich Nummernmarkierungen `JJ NNN` ohne Erweiterung; bei der nächsten Nummer zählt außerdem die aktive Vorlagennummer. PDF-Dateien zählen dabei nicht. Nach Annahme oder Abbruch werden Arbeits-XML und Entwurfsdaten entfernt; der Entwurf bleibt bis dahin gesperrt und per Heartbeat aktiv.

Nach erfolgreicher KoSIT-Prüfung speichert die App den SHA-256-Hash der XML, den Benutzer, die Fensterkennung und die verwendeten Validator-Versionen in `validation-proof.json` im Archiv des Masters. Eine zufällige Vorgangskennung bleibt ausschließlich im Browser-Arbeitsspeicher; auf dem Server wird nur ihr Hash abgelegt. XML-Annahme und direkter Arbeits-XML-Download verlangen diesen Nachweis und identische XML-Bytes, ohne INValidator erneut aufzurufen. Bei inaktivem INValidator wird stattdessen eine ausdrücklich als ungeprüft markierte Vorgangsfreigabe mit denselben Bindungen und ohne Validator-Versionen gespeichert. Wird die XML-Prüfung vor Annahme oder PDF-Erzeugung aktiviert, reicht diese Freigabe nicht mehr aus.

Die PDF-Route akzeptiert ausschließlich die für diesen Vorgang angenommene Archiv-XML. Sie prüft den Nachweis, den XML-Hash und die aktuelle Vorlagenversion. Genau die gelesenen XML-Bytes liefern die ODT-Felder und den PDF-Anhang. Bei der PDF-Erstellung bleibt der Nachweis über die XML-Annahme hinaus bestehen und wird vor dem PDF-Erzeugungsversuch einmalig verbraucht, auch wenn dieser fehlschlägt. Bei Abschluss ohne PDF, Verwerfen, bestätigtem Löschen des Entwurfs und erfolgreichem Start einer neuen Rechnung wird er gelöscht. Neuladen oder Verlassen der Seite verwirft die Vorgangskennung; eine Fortsetzung allein mit der Archivdatei ist damit nicht möglich. Eine bereits laufende PDF-Erzeugung kann beim Schließen der Seite noch fertig werden.

LibreOffice exportiert mit `SelectPdfVersion=3` (PDF/A-3b). Mustang kombiniert PDF und XML im Factur-X-Format, Version 1, mit Profil EN16931 oder XRECHNUNG entsprechend der XML-Guideline. Andere Guidelines und mehrere Rechnungspositionen werden abgewiesen. Anschließend ergänzt der Java-Helfer die Metadaten. Erst danach extrahiert Mustang den XML-Anhang; sein SHA-256-Hash muss mit der validierten XML übereinstimmen. Außerdem muss Mustangs Validierung des fertigen PDFs erfolgreich sein. Falls konfiguriert, muss auch veraPDF die PDF/A-3b-Konformität bestätigen. Ohne veraPDF gibt es keinen zusätzlichen unabhängigen PDF/A-Konformitätsnachweis.

Die Standardfelder stehen synchron im PDF-Info-Dictionary und in XMP: Titel (`dc:title`) ist „Rechnung“, abgeleitet aus dem XML-TypeCode 380; Creator (`xmp:CreatorTool`) ist App-Name und Version aus `appinfo/info.xml`; Producer (`pdf:Producer`) ist `MustangCLI <JAR-Version>`. Die JAR-Version stammt aus den JAR-Metadaten, nicht aus Formatversionen im Hilfetext oder aus dem Dateinamen.

Das zusätzliche XMP-Feld `shi_re:libreOfficeVersion` dokumentiert den PDF-Export. Nur bei aktiver XML-Prüfung und vorliegenden INValidator-Prüfdaten kommen `shi_re:INValidatorVersion`, `inv_validator:kositValidatorVersion` und `inv_validator:xrechnungSzenarioVersion` hinzu. Bei Verwendung von veraPDF kommt `shi_re:veraPDFVersion` hinzu. INValidator liefert die installierten Versionen über seine lokale Status-API ohne Update-Abfrage; die Szenarioversion ist die konkrete Releasekennung, nicht die XRechnung-Standardversion der XML. Nicht ermittelbare Versionen werden als `unbekannt` ausgewiesen. Die Versionsangaben sind kein eigenständiger Validierungsnachweis.

Die Namespace-URIs sind `https://github.com/322ud/shi_re/ns/metadata/1.0/` und `https://github.com/322ud/inv_validator/ns/metadata/1.0/`. Sie sind stabile Bezeichner und werden nicht abgerufen. Nur verwendete Namensräume erhalten eingebettete PDF/A-Erweiterungsschemas mit Text-Eigenschaften. Beim erneuten Schreiben werden Angaben und Schemas inaktiver Prüfungen entfernt. Bestehende Factur-X-Metadaten und deren Schema bleiben erhalten. Nach der abschließenden Validierung wird die PDF nicht mehr verändert.

Erst dann liefert die authentifizierte, CSRF-geschützte POST-Route `/en16931/downloadPdfInvoice` das PDF mit `Cache-Control: no-store`. Die Dateinamenzeichen werden für die PDF-Ablage bereinigt. Ein erneuter Speicherversuch wird mit HTTP 409 abgelehnt; die vorhandene PDF bleibt unverändert. Prüfung und Neuanlage verwenden gemeinsam eine exklusive Nextcloud-Sperre. Der Browser öffnet die Antwort als Blob zur Ansicht. Die Archivliste ist nach letztem Speicherzeitpunkt absteigend sortiert. Liste und Download verwenden authentifizierte, CSRF-geschützte POST-Routen (`/pdf/invoices`, `/pdf/saved`). Beim Wechsel zur nächsten Rechnung oder Verlassen der Seite wird die Blob-URL freigegeben.

## Storno-Rechnungen

Für Storno-PDFs werden Storno-ODT und Storno-Mapping verwendet. Die ABN-Notiz und der PDF-Platzhalter `{{UserID}}` enthalten die Initialen des aktuell angemeldeten Nutzers. Unterstützt werden archivierte Rechnungen vom Typ 380 mit einer Position und einem Steuersatz.

Die Vorschau belegt `ProductDescription` aus der archivierten Positionsbeschreibung und `BasisTotal` aus dem negierten archivierten Nettobetrag vor. Die Erstellung übernimmt ausschließlich Beschreibung und negativen Nettobetrag aus `invoiceData`; Empfänger und Steuersatz stammen weiterhin aus dem Archiv. Steuer und Gesamtbetrag werden serverseitig in Cent neu berechnet (kaufmännische Rundung). `Storno.tsv` ordnet `ProductDescription` dem XML-Element `Description` zu; das ODT stellt den Präfix `aus {{PrecedingInvoiceID}}: ` separat dar. Auch im Formular steht der Rechnungsverweis außerhalb der editierbaren Beschreibung; im XML bleibt er ausschließlich in `InvoiceReferencedDocument/IssuerAssignedID`.

Die Storno-Vorschau verwendet die bereits registrierte POST-Route `/en16931/draft` mit `action=cancellation`, die Erstellung die bestehende Route `/en16931/createXmlInvoice`. Authentifizierung, CSRF-Prüfung und Entwurfsbesitz bleiben erforderlich. Der authentifizierte HTTP-Test in einer laufenden Nextcloud und die vollständige Storno-PDF-Prüfung mit LibreOffice/Mustang stehen noch aus.

## Tests

GitHub Actions führt bei jedem Push und Pull Request sowie bei manuellem Start den Workflow
`.github/workflows/ci.yml` aus: PHP-Syntaxprüfung und Backend-Tests mit PHP 8.3,
Frontend-Build mit Node.js 22 sowie JavaScript- und Browsertests mit Playwright-Chromium.
Der Navigationstest verwendet einen festgelegten Commit des öffentlichen Repositorys
`322ud/inv_validator`. Echte LibreOffice-/Mustang-/veraPDF-Prüfungen bleiben separate
Integrationstests mit den unten angegebenen Werkzeugen.

```bash
for test in tests/*.php; do php "$test" || exit; done
for test in tests/*.js; do node "$test" || exit; done
php tests/pdf-module.php --libreoffice
php tests/pdf-module.php --libreoffice --mustang=/absolute/path/to/Mustang-CLI-2.26.0.jar
php tests/pdf-module.php --mustang=/absolute/path/to/Mustang-CLI-2.26.0.jar --verapdf=/absolute/path/to/verapdf
```

Die ersten beiden Befehle benötigen keinen Nextcloud-Server oder installierte PDF-Werkzeuge. Der NcActions-Browsertest benötigt zusätzlich `npm ci` und Chromium (Standard `/usr/bin/chromium`, alternativ `CHROMIUM_PATH`). Der Navigationstest erwartet die Validator-App im Nachbarverzeichnis `../inv_validator`. Die Integrationstests verwenden die echte ODT-Vorlage, erzeugen private temporäre Verzeichnisse und löschen alle Rechnungs- und Profildateien wieder.

Der Mustang-Integrationstest prüft mit `/usr/bin/pdfinfo` (Poppler) auch die Standard- und XMP-Metadaten sowie die Erweiterungsschemas. Mit `--verapdf` wird zusätzlich die fertige PDF/A-3b-Datei unabhängig validiert.

Der Java-Quellcode und die für Java 11 kompilierte Klasse liegen in `tools/pdf-metadata/` und werden beide ausgeliefert. Nach Änderungen am Java-Helfer die Klasse mit einem JDK neu bauen: `sh tools/build-pdf-metadata.sh /absolute/path/to/Mustang-CLI-2.26.0.jar`. Es werden dabei keine Abhängigkeiten heruntergeladen.

Während der KoSIT-Prüfung und PDF-Erzeugung wird der Nextcloud-Ladeindikator mit Statustext angezeigt. Die Entscheidungsmenüs sind während der Annahme bzw. des Verwerfens gesperrt; während der PDF-Erzeugung zeigt die Folgeseite den Ladeindikator. Historische PDFs ohne archivierte XML bleiben einzeln abrufbar.

## Paketprüfung auf Nextcloud 34

Am 18. November 2026 wurde der Stand `4db5c01` als unsigniertes Release-Paket
`shi_re-0.3.0.tar.gz` in einer isolierten Nextcloud 34.0.3 mit PHP 8.4.27 und
MariaDB geprüft. SHA-256 des geprüften Archivs:
`af37cacb9cb3d15e0dd7dbd1cc11b274836efb19ee2da0a1ed33181fba46440f`.
Diese Prüfsumme bezeichnet den damaligen Paketstand vor Ergänzung dieses Berichts.

Folgende Prüfungen waren erfolgreich:

- Installation und Aktivierung des gebauten Pakets über `occ`.
- Authentifizierter Browserzugriff auf die App und Administrationsseite.
- Entwurf und XML-Erzeugung in derselben `draft.xml`, Validierung, Annahme durch Umbenennung in `<Rechnungsnummer>.xml`, Archivabruf und Abbruch mit Bereinigung der Arbeitsdateien. Hashprüfung und Validierungsnachweis bleiben erhalten. Die Umbenennung verwendet `IRootFolder`/`Node::move` im ShiRE-AppData-Ordner.
- XML-only-Betrieb ohne Validator sowie echte KoSIT-Validierung von Rechnung und Storno (Typ 384) mit INValidator 1.0.1, KoSIT 1.6.2 und XRechnung-Konfiguration vom 31. Januar 2026.
- PDF-Erzeugung für Rechnung und Storno mit LibreOffice und MustangCLI 2.26.0; Download als PDF sowie die im Erzeugungsablauf enthaltenen XML- und Mustang-Prüfungen.
- Archivierte XML war bytegleich mit der zuvor heruntergeladenen Arbeits-XML.
- Tatsächliche JSON-Endpunkte über `/index.php/apps/shi_re/` mit Sitzung und CSRF-Token: HTTP-Status, Inhaltstyp und Antwortinhalt geprüft. Fehlender CSRF-Token wurde mit HTTP 412 abgewiesen.
- Ein normaler Benutzer konnte das Archiv abrufen; administrative Validator-Einstellungen und Installation wurden mit HTTP 403 abgewiesen.
- Alle vier Dokumentationsansichten antworteten authentifiziert mit HTTP 200 und HTML.
- Paketwechsel vom Tag `v0.3.1` zurück zum geprüften Paket bei bestehendem Datenbestand und Routencache: App und Archiv blieben erreichbar, der Archivbestand unverändert.

Der Paketwechsel war **kein Versionsupgrade**: Beide Stände deklarieren intern
`0.3.0`, daher meldete `occ upgrade` „No upgrade required“. Ein tatsächlicher
Versionsupgrade einschließlich Update-Hooks bleibt nach Festlegung der
Release-Version zu prüfen. Die getestete Installation verwendete `index.php`
ohne Installationsunterverzeichnis; andere URL-Konfigurationen wurden nicht geprüft.
Der Abruf der Dokumentationsansichten ersetzt keinen vollständigen Klicktest
aller Links im Text-Editor.

Offen bleiben außerdem die Signierung und Integritätsprüfung mit dem noch zu
beantragenden Nextcloud-Zertifikat sowie eine unabhängige PDF/A-Prüfung mit
veraPDF. Das unsignierte Testpaket ist kein einreichbares Store-Paket.

Die Testumgebung lag ausschließlich unter `/tmp`; die bestehende
Nextcloud-Installation wurde nicht verändert. Bei Wiederaufnahme waren die
temporären Artefakte und Protokolle nicht mehr vorhanden. Dieser Bericht hält
die zuvor beobachteten Testergebnisse fest; er dokumentiert keinen erneuten
Testlauf. Für eine Wiederholungsprüfung müssen Umgebung und Paket neu erstellt
werden.

## Frontend bauen

Die Nextcloud-Menükomponenten werden lokal gebündelt; es gibt keine CDN-Abhängigkeit. Mit Node.js 22 und npm: `npm ci && npm run build`. Die erzeugten Dateien `js/validation-actions.js` und `css/validation-actions.css` werden mit ausgeliefert. `node_modules` gehört nicht ins Deployment. Quellcode: `frontend/actions.js`.

## Release 0.5.0: Nextcloud 34–35

Die Kompatibilitätsprüfung auf Nextcloud 35 wurde am 24. November 2026 vom
Maintainer bestätigt. Die Freigabe in `appinfo/info.xml` umfasst Nextcloud 34–35.
Eine genaue Testmatrix mit Server-/PHP-Versionen und einzelnen Prüffällen wurde
für diese Bestätigung nicht übermittelt; sie ist von den lokalen automatisierten
Tests und der oben dokumentierten historischen Paketprüfung zu unterscheiden.

Lokale Release-Prüfung am 24. November 2026: PHP-Syntaxprüfung, alle ausführbaren
`tests/*.php`, alle `tests/*.js` einschließlich Chromium sowie
`bash tests/release-package.sh` bestanden. PHP-Tests verwendeten ein eigenes
temporäres Verzeichnis; der Navigationstest verwendete `../inv_validator`.
Die Paketprüfung umfasste Frontend-Build, Reproduzierbarkeit, Prüfsummen und
Signatur-/Fehlerfälle mit Testzertifikat und simuliertem `occ`.
Sie ist kein Nachweis einer produktiven App-Store-Signierung.
Der Build mit Node.js 22 meldet eine Engine-Warnung für
`@nextcloud/initial-state@2.2.0` (deklarierte Node-Version 20), läuft aber erfolgreich.

Bestehende Installationen über den regulären Nextcloud-App-Updateweg auf 0.5.0
aktualisieren und einen gegebenenfalls angeforderten Upgrade-Lauf abschließen.
Die Versionsänderung ermöglicht Nextcloud, das App-Update einschließlich der
Routenregistrierung zu verarbeiten. Ein bloßes Kopieren einzelner Dateien bei
unveränderter App-Version ersetzt diesen Updateweg nicht. Anschließend die
App-Seite neu laden. Gespeicherte Einstellungen bleiben erhalten.

## Release-Paket und Signierung

Für 0.6.1 wurden am 20. Dezember 2026 sämtliche PHP- und JavaScript-/Browsertests, der Frontend-Build und die Pakettests erfolgreich ausgeführt. Die PDF-Integration wurde mit LibreOffice, MustangCLI 2.26.0 und veraPDF geprüft. Der zuvor abgebrochene LibreOffice-Test verwendete einen zwischengespeicherten Vorlagensatz, dessen Dateien frühere Tests aus dem gemeinsamen simulierten Speicher gelöscht hatten. Der Integrationsteil beginnt nun mit einem eigenen Vorlagendienst und Standardvorlagen; die produktive Versionsprüfung bleibt unverändert.

Die Administration zeigt die Version aus `appinfo/info.xml` sowie Commit-ID, Commit-Datum (UTC) und gegebenenfalls „Mit lokalen Änderungen“. `scripts/build-info.py` schreibt diese Git-Angaben in `appinfo/build.json`; der Release-Builder erzeugt die Datei im Paket vor der Signierung. Das lokale `deploy.sh` erzeugt sie vor dem Upload und überträgt sie mit der App. Die Datei wird nicht eingecheckt. Ohne gültige Build-Datei erscheint „Quellstand nicht verfügbar“. Das Datum bezeichnet den Commit, nicht die Installation. Nachträgliche Änderungen an installierten Dateien werden durch diese Build-Angaben nicht erkannt.

Der Generator benötigt Python 3 und Git. Er berücksichtigt auch nicht eingecheckte und nicht ignorierte neue Dateien beim Kennzeichnen lokaler Änderungen. Der Release-Builder nimmt weiterhin nur versionierte Laufzeitdateien auf; neue Dateien müssen deshalb vor dem Release in Git aufgenommen sein.

`tools/build-release.sh` baut ausschließlich lokale Artefakte. Es lädt nichts zu GitHub oder zum App Store hoch. Benötigt werden Bash, Git, GNU tar/coreutils, gzip, PHP mit SimpleXML und OpenSSL, OpenSSL CLI sowie Node.js 22/npm. `npm ci` installiert die festgeschriebenen Frontend-Abhängigkeiten in einem temporären Verzeichnis und benötigt Zugriff auf die npm-Registry oder einen vollständigen npm-Cache. Der Quellcheckout bleibt dabei unverändert.

Für ein signiertes Release die Pfade zum von Nextcloud ausgestellten **ShiRE-Zertifikat (CN `shi_re`)**, zum zugehörigen unverschlüsselten RSA-Schlüssel (mindestens 4096 Bit) und zu einer eingerichteten Nextcloud-Installation angeben. Schlüssel außerhalb des Repositorys aufbewahren. Die Signierbefehle müssen unter einem Benutzer laufen, der diese Nextcloud-Installation verwenden darf; eine isolierte Build-Installation ist dafür geeignet.

```bash
export APP_SIGNING_KEY_FILE="$HOME/shi-re-signing/private.key"
export APP_SIGNING_CERTIFICATE_FILE="$HOME/shi-re-signing/shi_re.crt"
export APP_REQUIRE_SIGNING=1
export NEXTCLOUD_OCC=/pfad/nextcloud/occ
bash tools/build-release.sh --signed
```

`shi_re.crt` muss das von Nextcloud ausgestellte ShiRE-Zertifikat enthalten. Ein erzeugtes Schlüsselpaar allein reicht für den signierten Build nicht aus. `APP_REQUIRE_SIGNING=1` verbietet ausdrücklich auch den Aufruf mit `--unsigned`; andere Werte als `0` und `1` werden abgewiesen.

Das Skript prüft Schlüssel/Zertifikat, App-ID und Gültigkeitszeitraum. Nextcloud erzeugt `appinfo/signature.json` und prüft die App anschließend mit `integrity:check-app`. Erst danach wird das Archiv gebaut, separat mit SHA-512 signiert und diese Archivsignatur überprüft. Fehler brechen den Build ab; es gibt keinen automatischen Rückfall auf ein unsigniertes Paket.

Ausgabe bei Version 0.5.0: `dist/shi_re-0.5.0-signed/` mit:

- `shi_re-0.5.0.tar.gz`: genau ein Hauptordner `shi_re/`, Laufzeitdateien einschließlich Vorlagen, frisch gebautem Frontend und Java-Helfer samt Quellcode.
- `.tar.gz.sig`: binäre SHA-512-Archivsignatur.
- `.tar.gz.sig.b64`: Base64-Archivsignatur für die spätere Store-Einreichung.
- `.tar.gz.crt`: öffentliches Zertifikat.
- `.tar.gz.sha256`: Prüfsummen der vier Dateien.

Version und App-ID kommen aus `appinfo/info.xml`. Laufzeitdateien werden anhand einer Positivliste aus den von Git erfassten Pfaden kopiert; ihr Inhalt stammt aus dem aktuellen Arbeitsverzeichnis. Neue Laufzeitdateien müssen daher zunächst zu Git hinzugefügt werden. Entwicklungsdateien, private Schlüssel und `node_modules` gehören nicht ins Archiv. Vorhandene Lizenzdateien und Änderungsprotokolle werden mitgenommen. Ein vorhandenes Ausgabeverzeichnis wird nicht überschrieben; als zweites Argument kann ein anderes Ziel angegeben werden. Das Skript verändert weder Version noch Git-Tags.

Ein ausdrücklich **unsigniertes Testpaket** lässt sich mit `APP_REQUIRE_SIGNING=0 bash tools/build-release.sh --unsigned` erstellen. Es liegt getrennt unter `dist/shi_re-VERSION-unsigned/` und ist nicht für die Store-Einreichung bestimmt.

Prüfsummen prüfen: im Ausgabeverzeichnis `sha256sum --check --strict shi_re-0.5.0.tar.gz.sha256` ausführen. Automatisierte Pakettests: `bash tests/release-package.sh`. Diese verwenden einen temporären Testschlüssel und einen simulierten `occ`-Signierablauf; sie ersetzen keine Prüfung der echten Nextcloud-Zertifikatskette. Die tatsächliche Vertrauensprüfung erfolgt beim signierten Build durch das angegebene Nextcloud-`occ`.

## Lizenzdateien im Release

Die Projektlizenz steht in [LICENSE](../LICENSE). Hinweise zu gebündelten Fremdkomponenten stehen in [THIRD_PARTY_NOTICES.md](../THIRD_PARTY_NOTICES.md), deren Lizenztexte in [LICENSES/](../LICENSES/). Bei Änderungen an gebündelten Abhängigkeiten diese Angaben mitpflegen und die zugehörigen Lizenzdateien im Release-Paket erhalten.

## Dokumentationsanzeige und Links

Die eingebettete README und die Anleitungen verwenden die bestehende GET-Route `/readme` mit `document=readme`, `admin`, `user` oder `developer`. Die Auswahl ist auf diese Dokumente begrenzt. Relative Markdown-Links werden vor Übergabe an Nextcloud Text anhand der Quelldatei aufgelöst. Anleitungen führen zur von Nextcloud erzeugten Dokumentations-URL einschließlich Installationsunterverzeichnis und gegebenenfalls `index.php`; weitere Repository-Dateien wie Lizenztexte führen zu GitHub.

Die separate Dokumentationsseite verwendet Nextclouds Basislayout (`RENDER_AS_BASE`) ohne Kopfzeile, Suchleiste und App-Navigation. Das nur dort geladene Stylesheet `readme-page.css` nutzt die Fensterhöhe für den Viewer. Die eingebettete README in den Administrationseinstellungen behält ihr bisheriges Layout. Authentifizierung und Dokumentauswahl bleiben unverändert.

Für diese Anpassung sind keine neuen Routen und keine Routencache-Aktualisierung erforderlich. Beim Ausrollen die geänderten Controller-, Template-, CSS- und JavaScript-Dateien sowie die Dokumentation übernehmen und die Administrationsseite neu laden. Der lokale Browsertest prüft die Linkauflösung mit einem simulierten Text-Editor; eine authentifizierte Prüfung in einer laufenden Nextcloud steht noch aus.

### Archivierung von draft.xml

`InvoiceArchiveService` löst den virtuellen Pfad `appdata_<instanceid>/shi_re`
über `IRootFolder` auf und verschiebt die Datei innerhalb dieses Ordners.
Die gemeinsame Rechnungssperre umfasst Inhaltsprüfung, Prüfung auf vorhandene
Archivdateien und Umbenennung. Erst nach erfolgreicher Umbenennung wird die
Mailbenachrichtigung ausgelöst. Bei einem Fehler beim Verschieben bleiben Entwurf
und Validierungsnachweis erhalten.

API-Grundlage: [Nextcloud AppData-Pfadbildung](https://github.com/nextcloud/server/blob/master/lib/private/Files/AppData/AppData.php)
und [Node::move](https://github.com/nextcloud/server/blob/master/lib/public/Files/Node.php).
Die automatisierten Tests simulieren Nextcloud-Dateizugriffe. Ein Integrationstest
in einer laufenden Nextcloud-Installation (Datei-ID vor/nach Umbenennung,
Archivinhalt, Entfernung von `draft.xml`, Mailversand) steht noch aus.

Aktive Vorlagensätze liegen als SHA-256-adressierte JSON-Dateien unter `appdata_<Instanz>/shi_re_<Master>/active-templates`, außerhalb der Files-Mounts. Erst nach vollständiger Prüfung wird der Zeiger im Tenant-Register umgeschaltet. Config bleibt der bearbeitbare Kandidat. Die bestehenden Setup-POST-Aktionen wurden um `activate_templates` und `restore_templates` erweitert; keine neue Route nötig. Die Ausführung verwendet den Rechnungs-Lock und verweigert Änderungen bei offenem Entwurf. Die temporäre WebDAV-Upload-Diagnose wurde entfernt. Live-Prüfung der neuen Aktionen mit Sitzung/CSRF steht aus.
