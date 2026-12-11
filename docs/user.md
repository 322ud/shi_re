# ShiRE – Benutzeranleitung

Die [Master-Anleitung](master.md) beschreibt die Einrichtung, Rechnungseinstellungen, Vorlagen, Archivbearbeitung und die Zuordnung von Slaves.

## Zugang und Einrichtung

ShiRE steht nur Mitgliedern der Nextcloud-Gruppe **ShiRE Master** und diesen zugeordneten Nutzern zur Verfügung. Ohne Nutzungsrecht erscheint **„keine Nutzungsrechte definiert“**.

**Rechnung erstellen** öffnet das Rechnungsformular.

In **Nextcloud/Dateien → ShiRE/archiv** legt ShiRE von Master und zugeordneten Nutzern erzeugte Rechnungen und Arbeitsdateien ab; Nutzer können diese Dateien ausschließlich lesen wenn und solange sie einem Master zugeordnet sind.

## Rechnung erstellen

Beim Start einer neuen Rechnung bestimmt ShiRE Rechnungsnummer und Rechnungsdatum automatisch. Rechnungssteller und Rechnungsempfänger werden aus der Vorlage übernommen. Die Empfängerdaten kannst du bearbeiten.

Das Feld **Land** muss einen zweistelligen Ländercode enthalten, beispielsweise `DE` oder `US`. Bei US-Adressen aus dem Adressbuch wird das Bundesland vor die PLZ gesetzt, beispielsweise `VA 23223`. Trage dazu im Kontakt das Bundesland als Kürzel (z. B. `VA`) ein.

Der Cursor steht zunächst im **Aktenzeichen** des Empfängers. Mit **Tab** wechselst du zur **Beschreibung** der Leistung.

Stundenangaben in der Beschreibung im Format `Besprechung (2 h), Ausarbeitung (1,5 h)`, werden addiert und in **Stunden** übernommen. Du kannst die Stundenanzahl auch direkt bearbeiten. Erneute Texteingaben mit Stundenangaben berechnen sie wieder aus der Beschreibung.

ShiRE berechnet automatisch:

- **Nettosumme:** Stunden × Stundensatz.
- **Umsatzsteuer:** Nettosumme × Steuersatz; der Steuersatz ist editierbar.
- **Bruttosumme:** Nettosumme + Umsatzsteuer.

Mit **Rechnung erstellen** wird die Rechnung erzeugt. Die fertige Rechnung wird automatisch im Archiv gespeichert und heruntergeladen.

- **erstelle neue Rechnung** beginnt die nächste Rechnung.
- **ShiRE schließen** beendet ShiRE.

## Rechnungsarchiv

Über **Archiv** wählst du eine gespeicherte Rechnung aus. Die Ansicht zeigt ausschließlich den Inhalt dieser archivierten Rechnung; die Felder sind nicht editierbar. **download** lädt die gespeicherte Rechnung herunter. **zurück** führt zum aktuellen Entwurf.

Mit **als Vorlage verwenden… → für neue Rechnung** übernimmst du die editierbaren Rechnungsdaten in eine neue Rechnung mit neuer Rechnungsnummer und aktuellem Datum. Weiter geht es wie unter [Rechnung erstellen](#rechnung-erstellen).

Mit **als Vorlage verwenden… → für Storno-Rechnung** öffnest du die [Storno-Rechnung](#storno-rechnung).

## Storno-Rechnung

Die Storno-Rechnung erhält automatisch eine neue Rechnungsnummer und das aktuelle Datum. Sie übernimmt den Empfänger und den Nettobetrag der archivierten Rechnung mit negativem Vorzeichen sowie einen Verweis auf deren Rechnungsnummer. Die Beschreibung wird mit dem ursprünglichen Rechnungstext vorbelegt. Davor steht separat und nicht editierbar „aus [alte RE-nr]: “. Beschreibung und negativer Nettobetrag sind editierbar, etwa für einen Teilbetrag. Umsatzsteuer und Gesamtbetrag werden aus dem eingegebenen Netto und dem ursprünglichen Steuersatz automatisch berechnet. Die ursprüngliche Rechnung bleibt unverändert.

**Storno-Rechnung erstellen** startet die Erstellung wie bei einer [neuen Rechnung](#rechnung-erstellen). Über **abbrechen** kannst du den Storno-Entwurf verwerfen und eine neue Rechnung beginnen oder ShiRE schließen.
