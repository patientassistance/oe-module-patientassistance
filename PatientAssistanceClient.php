<?php

/**
 * PatientAssistance.com Medication Help — API client.
 *
 * One job: given a medicine NAME (and nothing else), ask the
 * PatientAssistance.com partner API whether a free manufacturer
 * program covers it.
 *
 * Privacy, by construction: the only thing ever put in a request
 * is the medicine name in the ?medication= parameter and the
 * clinic's API key in the X-API-Key header. No patient name, no
 * patient id, no dates, nothing from the chart — this class
 * never receives them.
 *
 * Failure honesty: any transport problem, timeout, or non-200
 * answer comes back as an error state. The caller shows a plain
 * "couldn't check" line — a program is only ever shown when the
 * API actually returned it.
 *
 * @package   OpenEMR
 * @link      https://patientassistance.com/api/
 * @license   GNU General Public License 3
 */

namespace OpenEMR\Modules\PatientAssistanceModule;

class PatientAssistanceClient
{
    const API_BASE = 'https://patientassistance.com';

    /**
     * @var string the clinic's API key (from the module's global setting)
     */
    private $apiKey;

    public function __construct(string $apiKey)
    {
        $this->apiKey = trim($apiKey);
    }

    /**
     * Look up one medicine by name.
     *
     * @return array{state: string, medication: ?array, program: ?array, note: ?string, apply_url: ?string, attribution: ?string, http: int}
     *   state is one of:
     *     'covered'     — the API returned a program
     *     'notcovered'  — the medicine is known; no free program (program: null)
     *     'unknown'     — the API does not know this medicine name
     *     'key_error'   — the API key was refused (missing/revoked/unknown)
     *     'unreachable' — the service could not be reached at all
     *     'error'       — anything else (rate limit, server error, bad body)
     */
    public function lookup(string $medicationName): array
    {
        $out = [
            'state' => 'error',
            'medication' => null,
            'program' => null,
            'note' => null,
            'apply_url' => null,
            'attribution' => null,
            'http' => 0,
        ];

        $url = self::API_BASE . '/api/v1/programs?medication=' . urlencode($medicationName);

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 12,
            CURLOPT_HTTPHEADER => [
                'X-API-Key: ' . $this->apiKey,
                'Accept: application/json',
                'User-Agent: oe-module-patientassistance/1.0 (OpenEMR module)',
            ],
        ]);
        $body = curl_exec($ch);
        $errno = curl_errno($ch);
        $http = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
        $out['http'] = $http;

        if ($body === false || $errno !== 0) {
            $out['state'] = 'unreachable';
            return $out;
        }

        $data = json_decode((string) $body, true);
        if (!is_array($data)) {
            $out['state'] = ($http === 0) ? 'unreachable' : 'error';
            return $out;
        }

        $out['attribution'] = $data['attribution'] ?? null;
        $out['note'] = $data['note'] ?? null;
        $out['apply_url'] = $data['apply_url'] ?? null;
        $out['medication'] = $data['medication'] ?? null;

        if ($http === 401 || $http === 403) {
            $out['state'] = 'key_error';
            $out['note'] = $data['error'] ?? $out['note'];
            return $out;
        }
        if ($http !== 200) {
            $out['state'] = 'error';
            $out['note'] = $data['error'] ?? $out['note'];
            return $out;
        }

        if (!empty($data['program'])) {
            $out['state'] = 'covered';
            $out['program'] = $data['program'];
        } elseif (($data['medication'] ?? null) === null) {
            $out['state'] = 'unknown';
        } else {
            $out['state'] = 'notcovered';
        }
        return $out;
    }

    /**
     * The distinct names on a patient's medication list: the
     * chart's Medications list (lists table, type 'medication',
     * still active) plus any prescribed drug names
     * (prescriptions table). Names only — this list is what the
     * panel shows and looks up, one name at a time.
     *
     * @return string[]
     */
    public static function medicationNamesForPatient(int $pid): array
    {
        $names = [];
        $seen = [];

        $rows = sqlStatement(
            "SELECT title FROM lists WHERE pid = ? AND type = 'medication' AND activity = 1 " .
            "AND (enddate IS NULL OR enddate = '0000-00-00' OR enddate >= CURDATE()) ORDER BY begdate ASC",
            [$pid]
        );
        while ($row = sqlFetchArray($rows)) {
            $name = trim((string) ($row['title'] ?? ''));
            $key = strtolower($name);
            if ($name !== '' && !isset($seen[$key])) {
                $seen[$key] = true;
                $names[] = $name;
            }
        }

        $rows = sqlStatement(
            "SELECT DISTINCT drug FROM prescriptions WHERE patient_id = ? AND drug IS NOT NULL AND drug <> '' ORDER BY drug ASC",
            [$pid]
        );
        while ($row = sqlFetchArray($rows)) {
            $name = trim((string) ($row['drug'] ?? ''));
            $key = strtolower($name);
            if ($name !== '' && !isset($seen[$key])) {
                $seen[$key] = true;
                $names[] = $name;
            }
        }

        return $names;
    }
}
