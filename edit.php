<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Create and edit seat license entry point for enrol_seatlicense.
 *
 * @package    enrol_seatlicense
 * @copyright  2026 Hector Teran
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use core\output\notification;
use enrol_seatlicense\form\license_edit_form;
use enrol_seatlicense\local\service\license_service;

require_once(__DIR__ . '/../../config.php');
global $CFG, $OUTPUT, $PAGE, $USER;
require_once($CFG->libdir . '/adminlib.php');

require_login();

$context = \context_system::instance();
require_capability('enrol/seatlicense:manage', $context);

$licenseid = optional_param('id', 0, PARAM_INT);
$license = null;
$consumedseats = 0;
$hasconsumed = false;

if ($licenseid > 0) {
    $detail = license_service::get_detail($licenseid, 0, 1);
    $license = $detail['license'];
    $consumedseats = (int)$license->consumedseats;
    $hasconsumed = ($consumedseats > 0 || (int)$license->inuseseats > 0 || (int)$license->expiredseats > 0);
}

$manageurl = new \moodle_url('/enrol/seatlicense/manage.php');
$pageurl = new \moodle_url('/enrol/seatlicense/edit.php', $licenseid > 0 ? ['id' => $licenseid] : []);
$pagetitle = $license !== null
    ? get_string('editlicense', 'enrol_seatlicense')
    : get_string('createlicense', 'enrol_seatlicense');

\navigation_node::override_active_url($manageurl);
$adminroot = admin_get_root(false, false);
if (has_capability('moodle/site:config', $context) && $adminroot->locate('enrol_seatlicense_manage', true)) {
    admin_externalpage_setup('enrol_seatlicense_manage', '', null, $pageurl->out(false), ['pagelayout' => 'admin']);
} else {
    $PAGE->set_context($context);
    $PAGE->set_url($pageurl);
    $PAGE->set_pagelayout('admin');
}

$PAGE->set_title($pagetitle);
$PAGE->set_heading($pagetitle);
$PAGE->navbar->add($pagetitle, $pageurl);

$mform = new license_edit_form($pageurl->out(false), [
    'record'        => $license,
    'hasconsumed'   => $hasconsumed,
    'consumedseats' => $consumedseats,
]);

if ($mform->is_cancelled()) {
    redirect($manageurl);
}

$errormessage = '';
if ($data = $mform->get_data()) {
    $payload = [
        'name'        => trim((string)$data->name),
        'reference'   => trim((string)($data->reference ?? '')),
        'allocations' => (int)$data->allocations,
        'validfrom'   => (int)($data->validfrom ?? 0),
        'cutoffdate'  => (int)($data->cutoffdate ?? 0),
        'status'      => (int)$data->status,
    ];
    if (!$hasconsumed) {
        $payload['licensetype'] = (int)$data->licensetype;
    }
    if ($license === null && !empty($data->courseids) && is_array($data->courseids)) {
        $payload['courseids'] = array_values(array_unique(array_filter(
            array_map('intval', $data->courseids),
            static fn(int $cid): bool => $cid > 0
        )));
    }

    try {
        $result = $license === null
            ? license_service::create_license($payload, (int)$USER->id)
            : license_service::update_license((int)$license->id, $payload, (int)$USER->id);
        redirect($manageurl, $result['message'], null, notification::NOTIFY_SUCCESS);
    } catch (\moodle_exception $e) {
        $errormessage = $e->getMessage();
    }
} else if ($license !== null && !$mform->is_submitted()) {
    $mform->set_data([
        'id'          => (int)$license->id,
        'name'        => (string)$license->name,
        'reference'   => $license->reference !== null ? (string)$license->reference : '',
        'licensetype' => (int)$license->licensetype,
        'allocations' => (int)$license->allocations,
        'status'      => (int)$license->status,
        'validfrom'   => (int)$license->validfrom,
        'cutoffdate'  => (int)$license->cutoffdate,
    ]);
}

echo $OUTPUT->header();
echo $OUTPUT->heading($pagetitle);
echo \html_writer::div(
    \html_writer::link($manageurl, get_string('backtomanage', 'enrol_seatlicense'), ['class' => 'btn btn-outline-secondary mb-3']),
    'mb-2'
);
if ($errormessage !== '') {
    echo $OUTPUT->notification($errormessage, notification::NOTIFY_ERROR);
}
$mform->display();
echo $OUTPUT->footer();
