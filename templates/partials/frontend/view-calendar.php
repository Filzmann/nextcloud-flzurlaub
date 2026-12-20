    <section id="flz-vacation-calendar-view" class="flz-vacation-section" aria-labelledby="flz-vacation-plan-title">
        <header class="flz-vacation-section-head">
            <h2 id="flz-vacation-plan-title">Urlaubsplan</h2>
            <p class="flz-vacation-legend"><span class="flz-vacation-request flz-vacation-request-planned">U?</span> geplant, Hinweis <span class="flz-vacation-request flz-vacation-request-approved">U</span> genehmigt, blockiert Kalenderzeiten <span class="flz-vacation-school-holiday-legend"><span class="flz-vacation-school-holiday-swatch" aria-hidden="true"></span> Schulferien</span> <span class="flz-vacation-public-holiday-legend"><span class="flz-vacation-public-holiday-swatch" aria-hidden="true"></span> gesetzliche Feiertage</span></p>
        </header>
        <p id="flz-vacation-holiday-status" class="flz-vacation-holiday-status" role="status" aria-live="polite"></p>
        <p class="flz-vacation-holiday-source">Quelle: <a href="https://www.openholidaysapi.org/" target="_blank" rel="noopener noreferrer">OpenHolidays API</a>, Datenlizenz ODbL.</p>
<?php require __DIR__ . '/own-form.php'; ?>
        <div id="flz-vacation-own-requests" class="flz-vacation-request-list" aria-label="Meine Urlaubsanträge"></div>
        <div id="flz-vacation-conflicts" class="flz-vacation-conflicts" role="alert" hidden></div>
        <div class="flz-vacation-table-wrap flz-vacation-year-wrap flz-table-wrap">
            <table class="flz-vacation-table flz-vacation-year-table flz-table">
                <caption>Jahresurlaub nach Team und Mitarbeiter*in</caption>
                <thead id="flz-vacation-calendar-head"></thead>
                <tbody id="flz-vacation-calendar-body"><tr><td>Daten werden geladen.</td></tr></tbody>
            </table>
        </div>
    </section>
