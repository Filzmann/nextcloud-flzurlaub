<?php
\OCP\Util::addScript('flzurlaub', 'shared/api-client');
\OCP\Util::addScript('flzurlaub', 'admin');
\OCP\Util::addStyle('flzurlaub', 'admin');
?>
<section id="flzurlaub-admin" class="section flz-vacation-admin" aria-labelledby="flz-vacation-admin-heading">
    <h2 id="flz-vacation-admin-heading"><?php p($l->t('Filzmann Urlaubsplanung')); ?></h2>
    <section class="flz-vacation-admin-panel flz-box" aria-labelledby="flz-vacation-visibility-heading">
        <h3 id="flz-vacation-visibility-heading"><?php p($l->t('Teamsichtbarkeit')); ?></h3>
        <p><?php p($l->t('Jede Person sieht nur ihre eigenen Teams (ASN-Team oder Bürozuordnung). Die Büroleitung sieht alle Teams des eigenen Büros.')); ?></p>
        <p><?php p($l->t('Die Sichtbarkeit betrifft nur die Anzeige; Schreib- und Genehmigungsrechte bleiben unverändert.')); ?></p>
        <label><?php p($l->t('Teamansicht')); ?>
            <select id="flz-vacation-admin-team-mode">
                <option value="own"><?php p($l->t('Nur eigene Teams (ASN/Büro)')); ?></option>
                <option value="organization"><?php p($l->t('Alle Organigrammansichten')); ?></option>
            </select>
        </label>
        <label class="flz-vacation-admin-check"><input id="flz-vacation-admin-office-lead-all" type="checkbox"><?php p($l->t('Büroleitung sieht alle Teams des eigenen Büros')); ?></label>
        <button id="flz-vacation-admin-visibility-save" type="button" class="primary"><?php p($l->t('Einstellungen speichern')); ?></button>
        <p id="flz-vacation-admin-visibility-notice" class="flz-vacation-admin-notice" role="status" aria-live="polite" hidden></p>
    </section>
    <section class="flz-vacation-admin-panel flz-box" aria-labelledby="flz-vacation-demo-heading">
        <h3 id="flz-vacation-demo-heading"><?php p($l->t('Demo-Pack')); ?></h3>
        <p><?php p($l->t('Das Pack legt synthetische lokale Demokonten sowie geplante und genehmigte Beispielurlaube für alle konfigurierten Fachgruppen an. Es wird nicht automatisch installiert und importiert keine Bestandsdaten.')); ?></p>
        <p><?php p($l->t('Fremde Konten und read-only LDAP-Gruppen werden vor der ersten Änderung abgewiesen.')); ?></p>
        <p id="flz-vacation-demo-status" class="flz-vacation-admin-status" role="status" aria-live="polite"><?php p(($demoActive ?? false) ? $l->t('Demo-Pack ist aktiv.') : $l->t('Demo-Pack ist nicht aktiv.')); ?></p>
        <p id="flz-vacation-demo-notice" class="flz-vacation-admin-notice" role="status" aria-live="polite" hidden></p>
        <label class="flz-vacation-demo-confirm"><input id="flz-vacation-demo-confirm" type="checkbox"><?php p($l->t(' Ich bestätige die Installation synthetischer Demodaten.')); ?></label>
        <button id="flz-vacation-demo-install" type="button" class="primary" disabled><?php p($l->t('Urlaubs-Demo-Pack installieren')); ?></button>
        <label class="flz-vacation-demo-confirm"><input id="flz-vacation-demo-cleanup-confirm" type="checkbox"><?php p($l->t(' Ich bestätige die Entfernung der synthetischen Demodaten.')); ?></label>
        <button id="flz-vacation-demo-cleanup" type="button" disabled><?php p($l->t('Urlaubs-Demo-Pack entfernen')); ?></button>
    </section>
</section>
