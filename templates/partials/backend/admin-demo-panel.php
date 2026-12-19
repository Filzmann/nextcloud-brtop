<section class="brtop-admin-demo flz-box" aria-labelledby="brtop-demo-heading">
    <h3 id="brtop-demo-heading"><?php p($l->t('Demo-Pack')); ?></h3>
    <p><?php p($l->t('Das Pack legt eine synthetische Demo-Sitzung mit TOPs und Beschlüssen sowie das Demokonto flz-demo-brtop-vorsitz an. Es wird ausschließlich nach dieser Bestätigung installiert.')); ?></p>
    <p><?php p($l->t('Fremde Konten und read-only LDAP-Gruppen werden vor der ersten Änderung abgewiesen.')); ?></p>
    <p id="brtop-demo-status" class="brtop-admin-status" role="status" aria-live="polite"><?php p(($_['demoActive'] ?? false) ? $l->t('Demo-Pack ist aktiv.') : $l->t('Demo-Pack ist nicht aktiv.')); ?></p>
    <p id="brtop-demo-notice" class="brtop-admin-notice" role="status" aria-live="polite" hidden></p>
    <label class="brtop-demo-confirm"><input id="brtop-demo-confirm" type="checkbox"> <?php p($l->t('Ich bestätige die Installation synthetischer Demodaten.')); ?></label>
    <button id="brtop-demo-install" type="button" class="primary" disabled><?php p($l->t('BRTop-Demo-Pack installieren')); ?></button>
    <label class="brtop-demo-confirm"><input id="brtop-demo-cleanup-confirm" type="checkbox"> <?php p($l->t('Ich bestätige die Entfernung der synthetischen Demodaten.')); ?></label>
    <button id="brtop-demo-cleanup" type="button" disabled><?php p($l->t('BRTop-Demo-Pack entfernen')); ?></button>
</section>
