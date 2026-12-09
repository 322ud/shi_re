(function () {
    'use strict';

    const NS = window.ShiRE;

    async function startSafely(options) {
        try {
            await NS.startInvoice(options);
        } catch (error) {
            renderStartError(error);
        }
    }

    function renderStartError(error) {
        const input = NS.inputArea();

        NS.clear(input);
        NS.clear(NS.outputArea());

        if (error.message && /INValidator.*gesperrt/.test(error.message)) {
            input.appendChild(NS.make('p', {class: 'myx-error'}, error.message));
            NS.log(error.message);
            return;
        }

        input.appendChild(
            NS.make(
                'p',
                { class: 'myx-error' },
                'Das Erstellen einer neuen Rechnung ist derzeit nicht möglich: Temporäre Dateien aus einem früheren Versuch wurden noch nicht gelöscht - dies kann ein paar Minuten dauern. Wenn Du diese Seite dauerhaft nicht laden kannst, wende Dich an den Administrator dieser Seite.'
            )
        );

        if (error.code === 'active_draft' && error.deletionToken) {
            const deleteButton = NS.button('aktiven Rechnungsentwurf löschen', async function () {
                const confirmation = window.prompt("bestätige mit 'ja'!");
                if (confirmation !== 'ja') {
                    return;
                }

                deleteButton.disabled = true;
                try {
                    await NS.post('/en16931/deleteActiveDraft', {
                        confirmation: confirmation,
                        deletionToken: error.deletionToken,
                    });
                    NS.stopHeartbeat();
                    await startSafely();
                } finally {
                    deleteButton.disabled = false;
                }
            });
            input.appendChild(deleteButton);
        }

        NS.log('Fehler: ' + (
            error instanceof Error
                ? error.message
                : String(error)
        ));
    }

    async function bootstrap() {
        const root = NS.root();

        if (!root) {
            return;
        }

        NS.initLayout();
        const notices = [];
        try {
            NS.log('INValidator wird geprüft; bei aktiver Validierung wird die aktuelle Version von GitHub abgefragt …');
            const {status} = await NS.post('/validator/status');
            NS.log('INValidator-Prüfung abgeschlossen.');
            NS.setMessageAreaVisible(status.message_area !== false);
            NS.state.validationActive = status.validation_active ?? Boolean(status.installed && status.enabled && status.validation_enabled !== false);
            if (status.check_error) notices.push(status.check_error);
            if (!status.installed || status.validation_enabled === false) {
                // Installation is explicitly requested in the admin settings.
            } else if (!status.enabled) {
                notices.push('KoSIT-App ist deaktiviert. Bitte durch einen Administrator aktivieren lassen.');
            } else if (status.update_available) {
                if (status.auto_update && !status.check_error) {
                    NS.log('INValidator wird aktualisiert …');
                    NS.log('KoSIT-App: Release ' + status.latest + ' verfügbar.');
                    const result = await NS.post('/validator/status', {action: 'auto_update'});
                    if (result.update === 'deferred') notices.push('Rechnungserstellung aktiv, Update wird zurückgestellt.');
                    else if (result.update === 'updated') notices.push('INValidator wurde aktualisiert.');
                    else notices.push('Automatisches Update ist deaktiviert. Bitte administrativ aktualisieren.');
                } else notices.push('KoSIT-App: Release ' + status.latest + ' verfügbar. Bitte administrativ aktualisieren.');
            }
        } catch (error) {
            NS.log('INValidator-Prüfung fehlgeschlagen: ' + error.message);
            notices.push('KoSIT-Einrichtung: ' + error.message);
        }
        try {
            NS.log('PDF-Werkzeuge (LibreOffice, Java, MustangCLI, veraPDF) und Rechnungsvorlagen werden geprüft …');
            const {status} = await NS.post('/pdf/status');
            NS.log('PDF-Prüfung abgeschlossen.');
            NS.state.pdfStatus = status;
            Object.entries(status.components || {}).forEach(([key, check]) => {
                const label = key === 'mustang' ? 'MustangCLI' : 'veraPDF';
                notices.push(label + ': ' + (check.ok ? 'Version ' + check.version + ' ausgewählt.' : 'nicht verfügbar.'));
            });
            if (!status.enabled) notices.push(status.message);
        } catch (error) {
            NS.log('PDF-Prüfung fehlgeschlagen: ' + error.message);
            NS.state.pdfStatus = {enabled: false};
            notices.push('PDF-Modul konnte nicht geprüft werden: ' + error.message);
        }
        await startSafely({preserveMessages: true});
        notices.forEach(NS.log);
    }

    window.addEventListener('pagehide', function () {
        NS.stopHeartbeat();
    });

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () {
            void bootstrap();
        }, { once: true });
    } else {
        void bootstrap();
    }
})();
