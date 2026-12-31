<?php

/**
 * PatientAssistance.com Medication Help — module wiring.
 *
 * Two subscriptions, nothing more:
 *  1. GlobalsInitializedEvent — adds the module's one setting
 *     (the clinic's PatientAssistance.com API key) to
 *     Administration → Globals, in its own section.
 *  2. MenuEvent::MENU_UPDATE — adds "Medication Help
 *     (PatientAssistance)" under the top-level Modules menu.
 *
 * The module creates no database tables, stores nothing about
 * any patient, and changes no patient data.
 *
 * @package   OpenEMR
 * @link      https://patientassistance.com/api/
 * @license   GNU General Public License 3
 */

namespace OpenEMR\Modules\PatientAssistanceModule;

use OpenEMR\Events\Globals\GlobalsInitializedEvent;
use OpenEMR\Menu\MenuEvent;
use OpenEMR\Services\Globals\GlobalSetting;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;

class Bootstrap
{
    const MODULE_MENU_NAME = "PatientAssistance.com";
    const API_KEY_GLOBAL = 'patientassistance_api_key';

    /**
     * @var EventDispatcherInterface
     */
    private $eventDispatcher;

    public function __construct($dispatcher)
    {
        $this->eventDispatcher = $dispatcher;
    }

    public function subscribeToEvents(): void
    {
        $this->eventDispatcher->addListener(GlobalsInitializedEvent::EVENT_HANDLE, [$this, 'addGlobalSettings']);
        $this->eventDispatcher->addListener(MenuEvent::MENU_UPDATE, [$this, 'addMenuItem']);
    }

    /**
     * The module's only setting: the clinic's API key, pasted in
     * once by an administrator. Keys are free for clinics —
     * request one at https://patientassistance.com/api/
     */
    public function addGlobalSettings(GlobalsInitializedEvent $event): void
    {
        $service = $event->getGlobalsService();
        $value = $GLOBALS[self::API_KEY_GLOBAL] ?? '';
        $service->appendToSection(
            self::MODULE_MENU_NAME,
            self::API_KEY_GLOBAL,
            new GlobalSetting(
                xlt("PatientAssistance.com API key"),
                GlobalSetting::DATA_TYPE_PASS,
                $value,
                xlt("Your clinic's free key for the PatientAssistance.com lookup. Request one at patientassistance.com/api — it is shown once when issued, so paste it here and save. One key per clinic."),
                false
            )
        );
    }

    /**
     * Modules → Medication Help (PatientAssistance). The page it
     * opens works on whichever patient's chart is open; with no
     * chart open it says so, plainly.
     */
    public function addMenuItem(MenuEvent $event): MenuEvent
    {
        $menu = $event->getMenu();

        $menuItem = new \stdClass();
        $menuItem->requirement = 0;
        $menuItem->target = 'mod';
        $menuItem->menu_id = 'pameds';
        $menuItem->label = xlt("Medication Help (PatientAssistance)");
        $menuItem->url = "/interface/modules/custom_modules/oe-module-patientassistance/templates/medication_help.php";
        $menuItem->children = [];
        $menuItem->acl_req = ["patients", "med"];

        foreach ($menu as $item) {
            if (($item->menu_id ?? '') === 'modimg') {
                $item->children[] = $menuItem;
                break;
            }
        }

        $event->setMenu($menu);
        return $event;
    }
}
