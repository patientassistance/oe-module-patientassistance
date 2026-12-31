<?php

/**
 * PatientAssistance.com Medication Help — module config page.
 * Called by the Module Manager; shows setup status and the two
 * places an administrator needs: the API key setting and the
 * panel itself.
 *
 * @package   OpenEMR
 * @link      https://patientassistance.com/api/
 * @license   GNU General Public License 3
 */

use OpenEMR\Core\ModulesClassLoader;

require_once dirname(__FILE__, 4) . '/globals.php';

/* required for config before install */
$classLoader = new ModulesClassLoader($GLOBALS['fileroot']);
$classLoader->registerNamespaceIfNotExists("OpenEMR\\Modules\\PatientAssistanceModule\\", __DIR__ . DIRECTORY_SEPARATOR . 'src');

$module_config = 1;

$hasKey = trim((string) ($GLOBALS['patientassistance_api_key'] ?? '')) !== '';
?>
<div style="font-family: sans-serif; padding: 1em; max-width: 44em;">
    <h2>PatientAssistance.com Medication Help</h2>
    <?php if ($hasKey) { ?>
        <p><strong>API key:</strong> set. The module is ready — open a patient's
        chart and choose <em>Modules → Medication Help (PatientAssistance)</em>.</p>
    <?php } else { ?>
        <p><strong>API key:</strong> not set yet. Paste your clinic's free key under
        <em>Administration → Globals → PatientAssistance.com</em>. Keys are free for
        clinics, nonprofits, 211s and pharmacies — request one at
        <a href="https://patientassistance.com/api/" target="_blank" rel="noopener noreferrer">patientassistance.com/api</a>.</p>
    <?php } ?>
    <p>Lookups send the medicine's <strong>name only</strong> — never anything about
    the patient. The module creates no database tables and changes no patient data.</p>
    <p><small>Data from PatientAssistance.com</small></p>
</div>
<?php
exit;
