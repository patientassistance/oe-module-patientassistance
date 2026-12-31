<?php

/**
 * PatientAssistance.com Medication Help — the panel page.
 *
 * Opened from Modules → Medication Help (PatientAssistance).
 * For each medicine on the open patient's medication list, it
 * asks PatientAssistance.com (medicine name only — nothing about
 * the patient is ever sent) whether a free manufacturer program
 * covers it, and shows the answer in plain words:
 *
 *   covered     → the program's name and a "Start a free
 *                 application" button (the API's own deep link,
 *                 carrying this clinic's referral id)
 *   not covered → the API's plain note, with the other routes
 *   unreachable → one honest line; nothing is guessed, ever
 *
 * @package   OpenEMR
 * @link      https://patientassistance.com/api/
 * @license   GNU General Public License 3
 */

require_once(dirname(__DIR__, 4) . "/globals.php");

use OpenEMR\Common\Acl\AclMain;
use OpenEMR\Core\Header;
use OpenEMR\Modules\PatientAssistanceModule\Bootstrap;
use OpenEMR\Modules\PatientAssistanceModule\PatientAssistanceClient;

if (!class_exists(PatientAssistanceClient::class)) {
    require_once(__DIR__ . "/../src/PatientAssistanceClient.php");
}

function pa_e($s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
}

Header::setupHeader();
?>
<title><?php echo xlt("Medication Help (PatientAssistance)"); ?></title>
<div class="container-xl mt-3 mb-5">
    <h2><?php echo xlt("Medication Help"); ?> <small class="text-muted">PatientAssistance.com</small></h2>
<?php
if (!AclMain::aclCheckCore('patients', 'med')) {
    echo '<div class="alert alert-warning">' . xlt("You are not authorized to view medication lists.") . '</div></div>';
    exit;
}

$pid = (int) ($_SESSION['pid'] ?? 0);
$apiKey = (string) ($GLOBALS[Bootstrap::API_KEY_GLOBAL] ?? '');

if ($pid <= 0) {
    echo '<div class="alert alert-info">' .
        xlt("Open a patient's chart first, then come back here — this page checks the medicines on that patient's medication list.") .
        '</div>';
} elseif (trim($apiKey) === '') {
    echo '<div class="alert alert-warning">' .
        xlt("No PatientAssistance.com API key is set yet. An administrator can paste the clinic's free key under Administration → Globals → PatientAssistance.com. Keys are free for clinics — request one at patientassistance.com/api.") .
        '</div>';
} else {
    $names = PatientAssistanceClient::medicationNamesForPatient($pid);
    if (empty($names)) {
        echo '<div class="alert alert-info">' .
            xlt("This patient has no medicines on their medication list, so there is nothing to check.") .
            '</div>';
    } else {
        $client = new PatientAssistanceClient($apiKey);
        $stopped = false;
        foreach ($names as $name) {
            if ($stopped) {
                break;
            }
            $r = $client->lookup($name);
            $displayName = $r['medication']['name'] ?? $name;

            if ($r['state'] === 'unreachable') {
                echo '<div class="alert alert-warning">' .
                    xlt("PatientAssistance.com couldn't be reached just now, so nothing was checked. Check the connection and try again — no answer is ever guessed.") .
                    '</div>';
                $stopped = true;
                break;
            }
            if ($r['state'] === 'key_error') {
                echo '<div class="alert alert-danger">' .
                    xlt("The PatientAssistance.com API key was not accepted") . ': ' . pa_e($r['note'] ?? '') . ' ' .
                    xlt("An administrator can fix the key under Administration → Globals → PatientAssistance.com.") .
                    '</div>';
                $stopped = true;
                break;
            }

            echo '<div class="card mb-3"><div class="card-body">';
            echo '<h4 class="card-title">' . pa_e($displayName) . '</h4>';

            if ($r['state'] === 'covered' && !empty($r['program'])) {
                $p = $r['program'];
                echo '<p class="card-text"><strong>' . xlt("A free program covers this medicine") . ':</strong> ' . pa_e($p['name'] ?? '') . '</p>';
                if (!empty($p['help'])) {
                    echo '<p class="card-text">' . pa_e($p['help']) . '</p>';
                }
                if (!empty($p['eligibility_notes']) && is_array($p['eligibility_notes'])) {
                    echo '<ul>';
                    foreach ($p['eligibility_notes'] as $note) {
                        echo '<li>' . pa_e($note) . '</li>';
                    }
                    echo '</ul>';
                }
                if (!empty($p['data_date'])) {
                    echo '<p class="card-text"><small class="text-muted">' .
                        xlt("Program record last verified") . ': ' . pa_e($p['data_date']) . '</small></p>';
                }
                if (!empty($r['apply_url'])) {
                    echo '<p><a class="btn btn-primary" target="_blank" rel="noopener noreferrer" href="' . pa_e($r['apply_url']) . '">' .
                        xlt("Start a free application") . '</a></p>';
                }
            } elseif ($r['state'] === 'notcovered' || $r['state'] === 'unknown') {
                echo '<p class="card-text">' . pa_e($r['note'] ?? "PatientAssistance.com does not have a free program for this medicine yet.") . '</p>';
                if (!empty($r['apply_url'])) {
                    echo '<p><a class="btn btn-outline-primary" target="_blank" rel="noopener noreferrer" href="' . pa_e($r['apply_url']) . '">' .
                        xlt("See the other routes for this medicine") . '</a></p>';
                }
            } else {
                echo '<p class="card-text">' . xlt("We couldn't check this medicine just now. Try again in a bit.") . '</p>';
            }
            echo '</div></div>';
        }
    }
}
?>
    <hr>
    <p class="small text-muted">
        <?php echo xlt("Data from PatientAssistance.com"); ?> ·
        <?php echo xlt("Only medicine names are sent for these lookups — never anything about the patient."); ?>
    </p>
</div>
