# ShiRE administrieren

Die [Master-Anleitung](master.md) beschreibt die Einrichtung, Rechnungseinstellungen, Vorlagen, Archivbearbeitung und die Zuordnung von Slaves.

Jeder Master verwaltet seine Rechnungskonfiguration und sein Archiv. **Administration → ShiRE** enthält die systemweiten Komponenten und Einstellungen der Nutzeroberfläche. Rechnungserzeugung, System-Mail und Archivbearbeitung stehen auf der Master-Seite **ShiRE einrichten**.

## Rollen und Ablage

Die Installation legt die Nextcloud-Gruppe **ShiRE Master** an. Die Administration ordnet die gewünschten Master dieser Gruppe zu. Ein Master kann sichtbare lokale Nextcloud-Nutzer auf seiner Einrichtungsseite zuordnen. Jeder Nutzer wird höchstens einem Master zugeordnet; Master können nicht als Nutzer einem anderen Master zugeordnet werden. Die Suche berücksichtigt Nextclouds Sichtbarkeitsregeln einschließlich der Autocomplete-Filter.

Die Dateien liegen außerhalb persönlicher Dateien unter `appdata_<Instanz-ID>/shi_re_<Master-ID>/`. Eigentümer ist der PHP-/Webserver-Benutzer, üblicherweise `www-data`. Zeichen der Benutzer-ID, die für Dateipfade problematisch sein können, werden URL-kodiert. Nextcloud/Dateien bindet die Unterverzeichnisse unter dem sichtbaren Ordner **ShiRE** ein:

| Verzeichnis | Master | Aktive Nutzer |
| --- | --- | --- |
| `Config` | lesen, schreiben, Dateien anlegen und löschen | kein Zugriff |
| `Archiv` | nur lesen | nur lesen |

Die Einbindungen können nicht weitergeteilt werden. ShiRE schreibt über den serverseitigen Speicherzugriff in `archiv`; dort liegen Rechnungen, Entwurfszustand, Prüfnachweise und temporäre PDF-Arbeitsverzeichnisse. Für die PDF-Werkzeuge muss dieser Speicher lokal für den PHP-Prozess verfügbar sein. Systemweite Werkzeugprüfungen ohne Master-Kontext verwenden Nextclouds Tempverzeichnis. Temporäre Arbeitsverzeichnisse werden bei regulärem Abschluss entfernt; nach einem abrupten Prozessabbruch können sie im Archiv zurückbleiben.

Verlässt ein Master die Gruppe "ShiRE Master", verliert er die ShiRE-Nutzung und den Zugriff auf `Config`, behält aber **nur selbst** Lesezugriff auf sein Archiv in Nextcloud/Dateien, seine Nutzer verlieren ihre Zuordnung und sämtliche ShiRE-Einbindungen; ein erneuter Gruppenbeitritt stellt frühere Zuordnungen nicht wieder her. Ein vom Master deaktivierter Nutzer verliert ebenfalls jeden Zugriff. Rechnungsdateien bleiben in allen Fällen erhalten.

Ohne aktive Master-Rolle oder aktive Nutzer-Zuordnung zeigt ShiRE ausschließlich **„keine Nutzungsrechte definiert“**. Eine verbliebene Archiv-Einbindung erteilt keine Nutzungsrechte. Bereits heruntergeladene Dateien werden durch einen Rechteentzug nicht zurückgerufen.

## Update und einmalige Übernahme aus einer Version < 0.6.0

1. Laufende Rechnungsstellungen vor dem Update abschließen und Datenbank sowie Datenverzeichnis sichern.
2. Version 0.6.0 über den regulären Nextcloud-App-Updateweg installieren. Bei manuellem Codeaustausch im Nextcloud-Verzeichnis `sudo -u www-data php occ upgrade` ausführen und den erfolgreichen Abschluss prüfen. Der reine Dateiaustausch registriert neue Routen nicht zuverlässig.
3. Die vorgesehenen Master der Gruppe **ShiRE Master** zuordnen.
4. Den vorgesehenen Master die [einmalige Datenübernahme](master.md#bisherige-daten-ubernehmen) durchführen und das Ergebnis prüfen lassen.

Ursprüngliche Dateien bleiben nach der Übernahme als Sicherung im bisherigen `appdata_<Instanz-ID>/shi_re` erhalten und werden nicht weiter für Rechnungen verwendet. Nach Prüfung kann die Administration diese Sicherung separat archivieren und löschen. Der globale Marker `validator-update.json` bleibt weiterhin im alten systemweiten Verzeichnis relevant.

Version 0.6.0 registriert die CSRF-geschützte POST-Route `/apps/shi_re/setup`. Nach dem Update müssen Route und Antwort über die tatsächlich verwendete Nextcloud-URL geprüft werden, einschließlich Installationsunterverzeichnis und gegebenenfalls `index.php`. Bei HTTP 404 oder HTML statt JSON zuerst URL-Erzeugung, erfolgtes App-Update und Routenregistrierung untersuchen. Die früheren Admin-Schreibrouten liefern HTTP 410; sie verändern keine globale Rechnungskonfiguration mehr.

### Dateien-Einbindungen bei bereits installierter 0.6.0

ShiRE muss als Dateisystem-App registriert sein, damit Nextcloud die Einbindungen auch bei Files-/WebDAV-Anfragen lädt. Der reguläre Installations- beziehungsweise Updateweg übernimmt den Typ `filesystem` aus `appinfo/info.xml` in die Datenbank. 

## Systemvoraussetzungen

ShiRE benötigt Nextcloud **34–35** sowie PHP mit **DOM und mbstring**. Für PDF-Erzeugung und die Prüfung von ODT-Vorlagen wird zusätzlich **ZIP** benötigt. Bei inaktiver PDF-Erzeugung werden eigene XML-Vorlagen ohne ODT-/TSV-Prüfung geprüft. Für die übrige Serverumgebung gelten die [Systemvoraussetzungen von Nextcloud](https://docs.nextcloud.com/server/stable/admin_manual/installation/system_requirements.html).

Unter **Komponenten** stehen die installierten Versionen beziehungsweise „nicht installiert“. **Systemprüfung wiederholen** aktualisiert die Komponentenanzeigen und die davon abhängigen Einstellungszeilen. Standard-Suchverzeichnisse sind `/opt/mustang` und `/opt/verapdf`; abweichende Pfade können in der Nextcloud-Systemkonfiguration hinterlegt werden, siehe unten.

| Anzeige | Voraussetzung und Bedeutung |
| --- | --- |
| INValidator | Optional für XML-Validierung; muss installiert, aktiviert und zur Prüfung eingeschaltet sein. |
| LibreOffice | Writer auf dem Server für die PDF-Konvertierung. |
| MustangCLI | Optional für XML-Einbettung, zusätzliche Metadaten und Mustang-Prüfung. Lesbare CLI-JAR und Java ab Version 11; ShiRE prüft auch benötigte CLI-Funktionen und den mitgelieferten Metadaten-Helfer. Getestet: Mustang-CLI 2.26.0. |
| veraPDF | Optional für die zusätzliche PDF/A-3b-Prüfung. |

Für PDF muss PHP außerdem `proc_open` ausführen dürfen. Der Webserver-Benutzer benötigt Zugriff auf Programme und Schriften sowie ein beschreibbares Nextcloud-Tempverzeichnis. Bei Containern müssen die Werkzeuge in der Umgebung des PHP-Prozesses erreichbar sein. HTTP-/Proxy-Zeitlimits müssen Konvertierung und Prüfung zulassen; einzelne Werkzeugaufrufe sind auf 60 Sekunden begrenzt.

Die Rechnungsschalter gelten je Master und zugeordneten Nutzern. Fehlende Werkzeuge können durch einen eingeschalteten Schalter nicht ersetzt werden.

Fehlende optionale Werkzeuge verhindern weder die XML-Erzeugung noch den reinen PDF-Export mit LibreOffice. Die Komponentenprüfung untersucht die Erreichbarkeit und benötigte Funktionen der Werkzeuge. Sie ersetzt keine Prüfung einer konkreten Rechnung.

## Installation aus dem Nextcloud-Store

1. Als Administrator in Nextcloud **Apps** öffnen und nach **ShiRE** suchen.
2. Die für die Nextcloud-Version angebotene Ausgabe herunterladen und aktivieren.
3. **Administration → ShiRE** öffnen und die Systemprüfung ausführen.
4. Bei Bedarf die unten beschriebenen Komponenten auf dem Server installieren und erneut prüfen.

Dieser Installationsweg setzt eine veröffentlichte, kompatible Store-Version voraus. Wird ShiRE nicht angeboten, ist die Store-Verfügbarkeit beziehungsweise Versionskompatibilität zu prüfen. Siehe [Nextcloud: Apps verwalten](https://docs.nextcloud.com/server/stable/admin_manual/apps_management.html).

### Programmpfade und automatische Versionsauswahl

ShiRE sucht standardmäßig unter `/opt/mustang` nach `Mustang-CLI*.jar` und unter `/opt/verapdf` nach dem Startprogramm `verapdf`. Durchsucht werden jeweils das Verzeichnis selbst und seine unmittelbaren Unterverzeichnisse, beispielsweise `/opt/mustang/Mustang-CLI-2.26.0.jar` und `/opt/verapdf/1.30.4/verapdf`. Für diese Anordnung sind keine Konfigurationseinträge erforderlich.

Abweichende absolute **Serverpfade** lassen sich über `shi_re_mustang` und `shi_re_verapdf` festlegen. Nextcloud lädt sie aus seinem `$CONFIG`-Array, sowohl aus `config/config.php` als auch aus zusätzlichen `*.config.php`. Beispiel für **Nextclouds** `config/shi_re.config.php` (nicht im ShiRE-Appverzeichnis):

```php
<?php
$CONFIG = [
    // Suchverzeichnisse; diese Werte entsprechen den Standards:
    'shi_re_mustang' => '/opt/mustang',
    'shi_re_verapdf' => '/opt/verapdf',

    // Nur bei Abweichung von den Standardpfaden erforderlich:
    'shi_re_libreoffice' => '/usr/bin/libreoffice',
    'shi_re_java' => '/usr/bin/java',
];
```

Alternativ sind absolute Suchmuster wie `/opt/mustang/Mustang-CLI-*.jar` oder `/opt/verapdf/*/verapdf` möglich. Ein konkreter Dateipfad legt die zu verwendende Datei fest und schränkt damit die automatische Versionsauswahl ein. Für automatische Versionswechsel einen Suchpfad statt eines konkreten Dateipfads verwenden.

Die Systemprüfung in **Administration → ShiRE**, **Systemprüfung wiederholen**, der Aufruf von ShiRE und die Prüfung vor jeder PDF-Erzeugung ermitteln die Installation erneut. Bei mehreren Treffern wird die höchste Versionsnummer ausgewählt (beispielsweise 2.10 vor 2.9), nicht die zuletzt geänderte Datei. Mustang-Versionen stammen vorrangig aus den JAR-Metadaten, ersatzweise aus dem Dateinamen. veraPDF-Versionen werden über `--version` ermittelt; bei einem fehlgeschlagenen Aufruf dient die Versionskennung des Unterverzeichnisses zur Auswahl. Fehlt bei mehreren Treffern eine Versionskennung, wird die Auswahl als nicht eindeutig gemeldet. Schlägt die Funktionsprüfung der neuesten Version fehl, wird die Komponente als nicht verfügbar gemeldet; ShiRE wechselt nicht stillschweigend auf eine ältere Version.

In der Administration werden die ermittelten Versionen angezeigt. Der Meldungsbereich der Anwendung dokumentiert Version oder Nichtverfügbarkeit ohne Serverpfade. Er ist sichtbar, wenn **Einstellungen → Nutzeroberfläche → Meldungsbereich** eingeschaltet ist. Die Verwendung für Rechnungen richtet sich weiterhin nach **XML-Einbindung** und **PDF-Prüfung**. Die für eine PDF-Erzeugung geprüften Pfade werden während dieses Vorgangs beibehalten, damit Versionsangaben und eingesetzte Programme übereinstimmen.

Der Webserver-Benutzer benötigt Lese- und Durchsuchungsrechte auf den Installationsverzeichnissen. Programme müssen lesbar und ausführbar sein, die Mustang-JAR nur lesbar; Java ab Version 11 wird benötigt. Schreibrechte auf den Installationsverzeichnissen und Symlinks in Appdata sind nicht erforderlich. ShiRE installiert oder aktualisiert diese Programme nicht selbst. Nach Änderungen **Systemprüfung wiederholen** wählen.

### Standardvorlagenverzeichnis

Das Standardverzeichnis lässt sich über den Nextcloud-Systemwert `shi_re_config` als absoluter Serverpfad festlegen. Ohne diesen Eintrag dient das mitgelieferte ShiRE-Verzeichnis `config/` als Standard. Der PHP-/Webserver-Benutzer benötigt Lesezugriff auf die sechs Standardvorlagen.

Dateinamen, Größenlimits, Vorlagenstruktur und die Verwendung eigener Dateien beschreibt die [Master-Anleitung](master.md#vorlagen-und-ablage).

## Komponenten einrichten

### XML-Validierung mit INValidator

INValidator separat installieren und aktivieren; ShiRE übernimmt keine Erstinstallation. Installationshinweise und Releases stehen im [INValidator-Projekt](https://github.com/322ud/inv_validator). Bei manueller Bereitstellung eines Release-Pakets im App-Verzeichnis die App unter dem Webserver-Benutzer mit `php occ app:enable inv_validator` registrieren und aktivieren. Danach die ShiRE-Administration neu laden.

Die Administration zeigt unter **Komponenten → INValidator** die Version und unter **Nutzeroberfläche** den Schalter **INValidator automatisch aktualisieren**. Standard ist **aus**. Der Schalter ist auch bei ausgeschalteter XML-Validierung sichtbar; die Releaseprüfung beim ShiRE-Start setzt eine eingeschaltete XML-Validierung voraus. Bei administrativ eingeschalteten automatischen Updates kann jeder zur ShiRE-Nutzung berechtigte Benutzer die Aktualisierung beim Öffnen der Rechnungsansicht auslösen.

Vor der Installation sperrt ShiRE neue Rechnungsvorgänge und prüft unter dieser gemeinsamen Sperre erneut auf aktive Entwürfe. Ist einer vorhanden, erscheint „Rechnungserstellung aktiv, Update wird zurückgestellt.“; beim nächsten Öffnen wird erneut geprüft. Maßgeblich ist der Entwurfsstatus mit Heartbeat (fünf Minuten), nicht eine zurückgebliebene `draft.xml`. Während der Installation sind neue Rechnungen für alle Benutzer gesperrt, auch bei ausgeschalteter XML-Validierung.

Bei abgebrochener Installation oder fehlgeschlagener Migration kann die Sperrdatei `validator-update.json` im ShiRE-AppData-Hauptordner bestehen bleiben. Vor ihrer administrativen Entfernung sicherstellen, dass kein Updateprozess mehr läuft, INValidator-Code und Datenbankversion konsistent sind und erforderliche Migrationen erfolgreich abgeschlossen wurden. Danach die Rechnungsansicht neu laden. Die Sperre wird bewusst nicht allein aufgrund ihres Alters aufgehoben.

Der automatische Aufruf verwendet die vorhandene POST-Route `/validator/status` mit `action=auto_update`; Anmeldung und CSRF-Schutz bleiben erforderlich. Die administrative Installationsroute bleibt administrativ geschützt. Dieser automatische Aufruf verwendet weiterhin dieselbe Route; für die neue Einrichtungsroute ist dagegen das oben beschriebene App-Update erforderlich.

Automatische Updates benötigen Zugriff auf die GitHub-Releases und ein beschreibbares App-Verzeichnis. Bei einem privaten Repository kann in `config.php` der serverseitige Eintrag `shi_re_github_token` erforderlich sein. Der Update-Schalter betrifft die Validator-App; die verwendeten Prüfszenarien und ihre Voraussetzungen sind in deren Dokumentation beschrieben.

### LibreOffice

Für die PDF-Konvertierung LibreOffice Writer im Server beziehungsweise im PHP-Container bereitstellen. Erforderlich sind PHP ZIP und DOM, `proc_open`, geeignete Schriften und ein beschreibbares lokales Arbeitsverzeichnis. Den ausführbaren Pfad bei Bedarf mit `shi_re_libreoffice` konfigurieren.

Installation und Verwendung: [LibreOffice im Kommandozeilenbetrieb](https://help.libreoffice.org/latest/de/text/shared/guide/start_parameters.html).

### MustangCLI

Für die XML-Einbettung eine lesbare MustangCLI-JAR und Java ab Version 11 bereitstellen. Suchpfade und Versionsauswahl sind unter [Programmpfade und automatische Versionsauswahl](#programmpfade-und-automatische-versionsauswahl) beschrieben.

Installation: [Mustangproject mit CLI und Releases](https://github.com/ZUGFeRD/mustangproject).

### veraPDF

Für die PDF/A-Prüfung [veraPDF installieren](https://docs.verapdf.org/install/) und das CLI-Programm im Standardverzeichnis oder unter `shi_re_verapdf` bereitstellen. **Komponenten → veraPDF** zeigt die ermittelte Version.

Details: [veraPDF-Prüfprofile und CLI](https://docs.verapdf.org/cli/validation/).

### Nextcloud-Mailserver

Den Mailserver in den systemweiten Nextcloud-Einstellungen einrichten. Er muss den von ShiRE verwendeten Absender `ShiRE <shi_re@322ud.de>` zulassen. Die [Versandoption und Empfängeradresse](master.md#system-mailversand) verwaltet der Master.

## Globale Einstellungen

### Nutzeroberfläche

Unter **Einstellungen → Nutzeroberfläche**:

| Einstellung | Wirkung und Sichtbarkeit | Standard |
| --- | --- | --- |
| INValidator | Blendet den Navigationseintrag der Validator-App ein oder aus. Die Einstellung gilt global und ist unabhängig von der XML-Prüfung einzelner Master. | ausgeblendet |
| Meldungsbereich | Blendet den grauen Meldungsbereich ein oder aus. Ohne ihn füllt der weiße Bereich die gesamte nutzbare Fläche. | eingeblendet |
| Button „Entwurf löschen“ | Zeigt bei einem Entwurfskonflikt die Möglichkeit, den blockierenden Entwurf nach Bestätigung zu löschen. Dabei gehen dessen Daten verloren. Bei mehreren gleichzeitig arbeitenden Nutzern ausgeschaltet lassen. | ausgeblendet |

## Komponenten

Die Administration zeigt die installierten Versionen von INValidator, LibreOffice, Java, MustangCLI und veraPDF. **Systemprüfung wiederholen** lädt die Prüfwerte neu. Direkt hinter INValidator steht **installieren**, solange die Komponente fehlt. Bei installierter Komponente erscheint **manuell aktualisieren** nur, wenn **INValidator automatisch aktualisieren** ausgeschaltet ist.

Die Bedienung der Rechnungsschalter und die Archivbearbeitung beschreibt die [Master-Anleitung](master.md).

## Einstellungen speichern und bestehende Installationen

Globale Oberflächenschalter in der Administration speichern sofort. Den Update- und Registrierungsweg beschreibt [Update und einmalige Übernahme](#update-und-einmalige-ubernahme).

### Diagnose fehlgeschlagener Config-Uploads

Bei einem fehlgeschlagenen WebDAV-PUT nach `ShiRE/Config` protokolliert ShiRE eine Warnung **ShiRE Config-Upload fehlgeschlagen** mit HTTP-Status und Zustandswerten vor und nach dem Upload. `file_exists` bezeichnet die Datei im Speicher, `cached_file_id` ihren Cache-Eintrag (`-1`: nicht gefunden). `parent_exists` und `parent_creatable` prüfen den Zielordner. `mount_available: false` bedeutet, dass der interne Config-Ordner beim Einbinden nicht gefunden wurde.

Die Diagnose enthält keine Dateinamen, Inhalte, Cookies oder Zugangsdaten. Nach Übertragung des korrigierten Codes einen Upload wiederholen und die Warnung unter Administration → Protokollierung öffnen. Bleibt auch diese Warnung aus, prüfen, ob der neue Code tatsächlich aktiv und ShiRE als Dateisystem-App registriert ist. Die Einbindung verwendet einen eigenen Scanner für mount-relative Pfade. Dies behebt die durch den geerbten `LocalRootScanner` übersprungene Cache-Erfassung; die Live-Prüfung steht aus. Bereits physisch vorhandene Dateien können nach dem Update beim erneuten Zugriff wieder im Dateicache erfasst werden.
