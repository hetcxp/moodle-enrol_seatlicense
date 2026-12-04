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
 * Native Moodle administration page for managing seat licenses.
 *
 * @package    enrol_seatlicense
 * @copyright  2026 Hector Teran
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use core\output\notification;
use enrol_seatlicense\local\integration\console_detector;
use enrol_seatlicense\local\service\license_service;
use enrol_seatlicense\output\manage_page;

require_once(__DIR__ . '/../../config.php');
global $CFG, $OUTPUT, $PAGE;
require_once($CFG->libdir . '/adminlib.php');

require_login();

$context = \context_system::instance();
if (
    !has_capability('enrol/seatlicense:manage', $context)
    && !has_capability('enrol/seatlicense:viewreports', $context)
) {
    require_capability('enrol/seatlicense:manage', $context);
}

$canmanage = has_capability('enrol/seatlicense:manage', $context);
$action = optional_param('action', '', PARAM_ALPHA);
$licenseid = optional_param('id', 0, PARAM_INT);
$confirm = optional_param('confirm', 0, PARAM_BOOL);
$search = trim(optional_param('search', '', PARAM_TEXT));
$rawstatus = optional_param('status', -1, PARAM_INT);
$rawtype = optional_param('licensetype', -1, PARAM_INT);
$page = max(0, optional_param('page', 0, PARAM_INT));
$perpage = 20;

$status = in_array($rawstatus, [-1, 0, 1], true) ? $rawstatus : -1;
$licensetype = in_array($rawtype, [-1, 0, 1], true) ? $rawtype : -1;

$urlparams = [];
if ($search !== '') {
    $urlparams['search'] = $search;
}
if ($status !== -1) {
    $urlparams['status'] = $status;
}
if ($licensetype !== -1) {
    $urlparams['licensetype'] = $licensetype;
}
if ($page > 0) {
    $urlparams['page'] = $page;
}

$baseurl = new \moodle_url('/enrol/seatlicense/manage.php', $urlparams);
$adminroot = admin_get_root(false, false);
if (has_capability('moodle/site:config', $context) && $adminroot->locate('enrol_seatlicense_manage', true)) {
    admin_externalpage_setup('enrol_seatlicense_manage', '', null, $baseurl->out(false), ['pagelayout' => 'admin']);
} else {
    $PAGE->set_context($context);
    $PAGE->set_url($baseurl);
    $PAGE->set_pagelayout('admin');
}

$title = get_string('managelicenses', 'enrol_seatlicense');
$PAGE->set_title($title);
$PAGE->set_heading($title);

if ($action === 'delete' && $licenseid > 0) {
    require_capability('enrol/seatlicense:manage', $context);
    $returnurl = new \moodle_url('/enrol/seatlicense/manage.php');
    $detail = license_service::get_detail($licenseid, 0, 1);

    if ($confirm) {
        require_sesskey();
        try {
            $result = license_service::delete_license($licenseid);
            redirect($returnurl, $result['message'], null, notification::NOTIFY_SUCCESS);
        } catch (\moodle_exception $e) {
            redirect($returnurl, $e->getMessage(), null, notification::NOTIFY_ERROR);
        }
    }

    $confirmurl = new \moodle_url('/enrol/seatlicense/manage.php', [
        'action'  => 'delete',
        'id'      => $licenseid,
        'confirm' => 1,
        'sesskey' => sesskey(),
    ]);
    $licensename = format_string((string)$detail['license']->name, true, ['context' => $context]);
    $continuebtn = new \single_button($confirmurl, get_string('delete'), 'post');

    echo $OUTPUT->header();
    echo $OUTPUT->heading(get_string('deletelicense', 'enrol_seatlicense'));
    echo $OUTPUT->confirm(
        get_string('confirmdeletelicense', 'enrol_seatlicense', $licensename),
        $continuebtn,
        $returnurl
    );
    echo $OUTPUT->footer();
    exit;
}

$overview = license_service::get_overview($page, $perpage, $search, $status, $licensetype);
$activeoverview = license_service::get_overview(0, 1, '', 1, -1);
$activelicenses = (int)($activeoverview['total'] ?? 0);

$linkedcourses = [];
foreach ($overview['items'] as $item) {
    if ((int)$item->linkedcoursescount > 0) {
        $itemdetail = license_service::get_detail((int)$item->id, 0, 1);
        $linkedcourses[(int)$item->id] = $itemdetail['courses'];
    }
}

$consoleurl = console_detector::is_console_available() ? console_detector::get_console_url() : null;
$renderable = new manage_page(
    $overview,
    $linkedcourses,
    $activelicenses,
    [
        'search'      => $search,
        'status'      => $status,
        'licensetype' => $licensetype,
    ],
    $canmanage,
    $consoleurl
);

echo $OUTPUT->header();
echo $OUTPUT->render($renderable);
echo $OUTPUT->paging_bar((int)$overview['total'], $page, $perpage, $baseurl);
echo $OUTPUT->footer();
