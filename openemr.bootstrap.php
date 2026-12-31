<?php

/**
 * PatientAssistance.com Medication Help module bootstrap.
 *
 * Registers the module's namespace, then hands the OpenEMR event
 * dispatcher to the module Bootstrap, which subscribes the two
 * things this module adds: one admin setting (the clinic's API
 * key) and one menu item (Modules → Medication Help).
 *
 * @package   OpenEMR
 * @link      https://patientassistance.com/api/
 * @license   GNU General Public License 3
 */

namespace OpenEMR\Modules\PatientAssistanceModule;

/**
 * @global \OpenEMR\Core\ModulesClassLoader $classLoader
 */
$classLoader->registerNamespaceIfNotExists('OpenEMR\\Modules\\PatientAssistanceModule\\', __DIR__ . DIRECTORY_SEPARATOR . 'src');

/**
 * @global \Symfony\Component\EventDispatcher\EventDispatcher $eventDispatcher
 */
$bootstrap = new Bootstrap($eventDispatcher);
$bootstrap->subscribeToEvents();
