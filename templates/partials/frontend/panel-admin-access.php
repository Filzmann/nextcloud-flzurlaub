                    <section id="flz-vacation-full-access" class="flz-vacation-admin-access" aria-labelledby="flz-vacation-full-access-heading">
                        <h2 id="flz-vacation-full-access-heading">Freigabesteuerung</h2>
                        <p>Nur Mitglieder der Nextcloud-Gruppe Datenschutzbeauftragte dürfen Freigaben für aktive native Administrationskonten verwalten. Maximal 24 Stunden sind zulässig.</p>
                        <form id="flz-vacation-full-access-form">
                            <label>Admin-Benutzerkennung <input name="targetUid" required maxlength="64" autocomplete="off"></label>
                            <label>Dauer <select name="durationMinutes" required><option value="60">1 Stunde</option><option value="240">4 Stunden</option><option value="480">8 Stunden</option><option value="1440">24 Stunden</option></select></label>
                            <label><input id="flz-vacation-full-access-enabled" name="enabled" type="checkbox" required> Vollzugriff für diesen Zeitraum aktivieren</label>
                            <button type="submit" class="primary">Freigabe aktivieren</button>
                        </form>
                        <p id="flz-vacation-full-access-status" role="status" aria-live="polite"></p>
                        <div class="flz-vacation-table-wrap flz-vacation-admin-access-history flz-table-wrap">
                            <table class="flz-table"><caption>Protokollierte Admin-Vollzugriffszeiträume</caption><thead><tr><th>Ziel-Admin</th><th>Freigegeben von</th><th>Von</th><th>Geplant bis</th><th>Tatsächlich bis / Status</th><th>Aktion</th></tr></thead><tbody id="flz-vacation-full-access-history"><tr><td colspan="6">Freigaben werden geladen.</td></tr></tbody></table>
                        </div>
                    </section>
