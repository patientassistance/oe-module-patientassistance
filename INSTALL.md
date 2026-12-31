# PatientAssistance.com for OpenEMR — install guide

**What this is:** a free OpenEMR module. Open a patient's chart,
and it checks each medicine on their medication list against
PatientAssistance.com: is there a free manufacturer program for
this medicine? If yes, it shows the program's name and a big
**Start a free application** button. If no, it says so plainly.

**What it sends:** the medicine's **name only** — never the
patient's name, ID, or anything else about them. The lookup runs
on your server, with your clinic's API key. If
PatientAssistance.com can't be reached, the page says so and
shows nothing — it never guesses a program.

**You need:** OpenEMR 7.0.x or 8.x, administrator access to it,
and a free PatientAssistance.com API key (one per clinic).

---

## Step 1 — Get your free API key

1. Go to **patientassistance.com/api/** and fill in the short
   request form (organization, your name and email, what you're
   building — "the OpenEMR module" is a fine answer).
2. We reply by email with your key. Keys are free for clinics,
   nonprofits, 211s, and pharmacies.

Keep the key private — treat it like a password for this one
service. If it ever leaks, tell us and we'll revoke it and
issue a new one.

## Step 2 — Put the module in OpenEMR

1. Unzip `oe-module-patientassistance.zip` into your OpenEMR
   module folder:

   ```
   <openemr>/interface/modules/custom_modules/
   ```

   The zip contains one folder, `oe-module-patientassistance/`,
   so after unzipping it sits at
   `<openemr>/interface/modules/custom_modules/oe-module-patientassistance/`.

   (On the official Docker image, that's
   `/var/www/localhost/htdocs/openemr/interface/modules/custom_modules/`
   inside the container, or your mounted sites volume if you
   mapped one.)
2. Make sure the web server can read the files (on Linux,
   owned by the same user as the rest of OpenEMR, e.g.
   `www-data`).

## Step 3 — Turn it on

1. Sign in to OpenEMR as an administrator.
2. Go to **Modules → Manage Modules**.
3. Find **PatientAssistance.com Medication Help** in the list
   (on some versions new modules sit under the **Unregistered**
   tab — click **Register** first if you see it there), then
   click **Install**, then **Enable**.

## Step 4 — Paste in your API key

1. Go to **Administration → Globals** and open the
   **PatientAssistance.com** section.
2. Paste your API key into **PatientAssistance.com API key**
   and save.

That's the only setting. One key per clinic, stored in
OpenEMR's own globals like every other module setting.

## Step 5 — Use it

1. Open any patient's chart.
2. In the top menu, choose **Modules → Medication Help
   (PatientAssistance)**.
3. You'll see each active medicine on the patient's medication
   list, one card per medicine:
   - **Covered:** the program's name, a plain-words summary,
     the published eligibility notes, and a **Start a free
     application** button. The button opens the medicine's
     PatientAssistance.com page (with your clinic's referral
     ID), where the patient — or you, helping them — starts
     the free application in their own account.
   - **Not covered:** a plain line saying we don't have a free
     program for it yet, with a link to the other routes
     (savings cards, charity funds, state help).
   - **Couldn't check:** if the service can't be reached, the
     page says so. Nothing is ever guessed.

## Good to know

- **Privacy:** lookups are made by your server, one medicine
  name at a time. No patient identifier is in the request —
  you can confirm this in your own server logs or ours
  (every call is logged on our side with just the key, the
  endpoint, and the medicine name).
- **Rate limits:** 60 lookups a minute, 5,000 a day per key —
  far above what a clinic's charts will use.
- **Freshness:** answers come from the live API when the page
  loads, from the same records PatientAssistance.com itself
  runs on. Each covered medicine shows the date its program
  record was last verified.
- **Cost:** free. The module is GPL-3.0, like OpenEMR.
- **Removing it:** Modules → Manage Modules → disable or
  uninstall, and delete the folder. It creates no database
  tables and changes no patient data.

## Problems?

Email **hello@patientassistance.com** — tell us your OpenEMR
version and what the page showed, and we'll help.
