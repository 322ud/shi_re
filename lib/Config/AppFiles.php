<?php

namespace OCA\ShiRE\Config;

final class AppFiles {
    public const ConfigDir = 'config';

    // Read-only Templates im App-Verzeichnis config/.
    public const XmlTemplate = 'XRechnung.xml';
    public const OdtTemplate = 'XRechnung.odt';

    public const PdfWorkFile = 'X-Rechnung.pdf';

    // Persistenter Entwurfszustand in AppData. Enthält ramID, windowId,
    // createdAt und lastSeenAt.
    public const DraftFile = 'draft.json';

    // Entwurf und anschließend vollständige Prüf-XML in AppData.
    // Bei Annahme in <Rechnungsnummer>.xml umbenennen, bei Verwerfen löschen.
    public const DraftXmlFile = 'draft.xml';
}
