# PatientAssistance.com Medication Help — an OpenEMR module

A free module for OpenEMR. Open a patient's chart, choose
**Modules → Medication Help (PatientAssistance)**, and the module
checks each medicine on the patient's medication list against
PatientAssistance.com: is there a free manufacturer
patient-assistance program (PAP) for this medicine?

- **Covered:** the program's name, a plain-words summary, the
  published eligibility notes, the date the record was last
  verified, and a **Start a free application** button that opens
  the medicine's PatientAssistance.com page with your clinic's
  referral id.
- **Not covered:** a plain line saying so, with a link to the
  medicine's page, where the other routes (maker savings cards,
  charity funds, state help) are listed.
- **Can't reach the service:** one honest line. Nothing is ever
  guessed or made up.

## Examples

From a live test install (OpenEMR 7.0.3):

- A patient whose medication list includes **Ozempic** gets a
  card for the **Novo Nordisk Patient Assistance Program**, with
  its published eligibility notes, the date the record was last
  verified (December 26, 2026 in the test), and the **Start a
  free application** button.
- A patient on **Mounjaro** — a medicine with no manufacturer
  assistance program in the lookup — gets one plain line saying
  no free program was found, plus a link to the medicine's page,
  where the other routes (savings cards, charity funds, state
  programs) are listed.

## Privacy

Lookups are made by your server, one medicine **name** at a
time. No patient identifier of any kind is in the request — the
request carries only the medicine name and your clinic's API
key. You can confirm this in your own server logs; on our side,
every call is logged with just the key, the endpoint, and the
medicine name.

The module creates no database tables, stores nothing about
any patient, and changes no patient data.

## Requirements

- OpenEMR **7.0.x or 8.x**
- A free PatientAssistance.com API key (one per clinic) —
  request one at
  [patientassistance.com/api](https://patientassistance.com/api/).
  Keys are free for clinics, nonprofits, 211s, and pharmacies.

## Install

### Option A — Composer (recommended)

From your OpenEMR root folder:

```bash
composer require patientassistance/oe-module-patientassistance
```

The package type is `openemr-module`, so OpenEMR's module
installer plugin places it in
`interface/modules/custom_modules/oe-module-patientassistance/`
for you. Then turn it on (step 3 below).

### Option B — Zip

1. Download `oe-module-patientassistance.zip` from
   [patientassistance.com/downloads](https://patientassistance.com/downloads/oe-module-patientassistance.zip)
   or from this repo's Releases, and unzip it into
   `interface/modules/custom_modules/` in your OpenEMR install,
   so the module sits at
   `interface/modules/custom_modules/oe-module-patientassistance/`.
2. Make sure the web server can read the files.

### Then, either way

3. In OpenEMR: **Modules → Manage Modules → Unregistered** →
   Register, Install, Enable.
4. Paste your API key under **Administration → Globals →
   PatientAssistance.com** and save. That's the only setting.

Full walkthrough: [INSTALL.md](INSTALL.md).

## Notes

- Rate limits: 60 lookups a minute, 5,000 a day per key — far
  above what a clinic's charts will use.
- Answers come from the live PatientAssistance.com API when the
  page loads, from the same program records the site itself
  runs on.
- Removing the module: disable/uninstall in Manage Modules and
  delete the folder (or `composer remove
  patientassistance/oe-module-patientassistance`).

## License

GPL-3.0, like OpenEMR. See [LICENSE](LICENSE).

## Contact

Questions, problems, or a free API key:
**hello@patientassistance.com** ·
[patientassistance.com/api](https://patientassistance.com/api/)
