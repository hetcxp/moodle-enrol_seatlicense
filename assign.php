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
 * Binding assignment and seat allocation management page for enrol_seatlicense.
 *
 * @package    enrol_seatlicense
 * @copyright  2026 Hector Teran
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use core\output\notification;
use enrol_seatlicense\form\license_assign_form;
use enrol_seatlicense\local\service\license_service;

require_once(__DIR__ . '/../../config.php');
global $CFG, $OUTPUT, $PAGE, $USER;
require_once($CFG->libdir . '/adminlib.php');

require_login();

$context = \context_system::instance();
$action = optional_param('action', '', PARAM_ALPHA);

if ($action === 'revoke') {
    if (!has_capability('enrol/seatlicense:manage', $context) && !has_capability('enrol/seatlicense:unenrol', $context)) {
        require_capability('enrol/seatlicense:manage', $context);
    }
} else {
    require_capability('enrol/seatlicense:manage', $context);
}

$licenseid = required_param('id', PARAM_INT);
$holderpage = max(0, optional_param('page', 0, PARAM_INT));
$holderperpage = 20;

$manageurl = new \moodle_url('/enrol/seatlicense/manage.php');
$pageurl = new \moodle_url('/enrol/seatlicense/assign.php', $holderpage > 0
    ? ['id' => $licenseid, 'page' => $holderpage]
    : ['id' => $licenseid]);
$baseurl = new \moodle_url('/enrol/seatlicense/assign.php', ['id' => $licenseid]);

if ($action === 'revoke') {
    require_sesskey();
    $targetuserid = required_param('userid', PARAM_INT);
    $targetcourseid = optional_param('courseid', 0, PARAM_INT);
    try {
        $res = license_service::revoke_seat($licenseid, $targetuserid, $targetcourseid);
        redirect($baseurl, $res['message'], null, notification::NOTIFY_SUCCESS);
    } catch (\moodle_exception $e) {
        redirect($baseurl, $e->getMessage(), null, notification::NOTIFY_ERROR);
    }
}

$detail = license_service::get_detail($licenseid, $holderpage, $holderperpage);
$license = $detail['license'];
$licensename = format_string((string)$license->name, true, ['context' => $context]);
$pagetitle = get_string('assignbindings', 'enrol_seatlicense') . ': ' . $licensename;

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

$existingcourses = enrol_seatlicense_extract_ids($detail['courses'], 'courseid');
$existingcohorts = enrol_seatlicense_extract_ids($detail['cohorts'], 'cohortid');
$existingusers = enrol_seatlicense_extract_ids($detail['users'], 'userid');
$preselectedusers = enrol_seatlicense_build_user_labels($detail['users'], $context);

$mform = new license_assign_form($baseurl->out(false), [
    'licenseid'        => $licenseid,
    'preselectedusers' => $preselectedusers,
]);

if ($mform->is_cancelled()) {
    redirect($manageurl);
}

$errormessage = '';
if ($data = $mform->get_data()) {
    try {
        enrol_seatlicense_sync_bindings(
            $licenseid,
            (int)$USER->id,
            $existingcourses,
            enrol_seatlicense_clean_submitted_ids($data->courseids ?? []),
            $existingusers,
            enrol_seatlicense_clean_submitted_ids($data->userids ?? []),
            $existingcohorts,
            enrol_seatlicense_clean_submitted_ids($data->cohortids ?? [])
        );
        redirect($baseurl, get_string('bindingsupdated', 'enrol_seatlicense'), null, notification::NOTIFY_SUCCESS);
    } catch (\moodle_exception $e) {
        $errormessage = $e->getMessage();
    }
} else if (!$mform->is_submitted()) {
    $mform->set_data([
        'id'        => $licenseid,
        'courseids' => $existingcourses,
        'cohortids' => $existingcohorts,
        'userids'   => $existingusers,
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

echo enrol_seatlicense_render_license_summary($license, $detail['courses'], $context);
$mform->display();
echo enrol_seatlicense_render_allocations_section(
    $license,
    $detail['seats'],
    (int)$detail['total'],
    $holderpage,
    $holderperpage,
    $baseurl,
    $context
);
echo $OUTPUT->footer();

/**
 * Extract sorted unique positive integer IDs from a list of DTO objects.
 *
 * @param array $rows List of \stdClass records.
 * @param string $property Property name containing the ID.
 * @return int[] Normalized positive integer IDs.
 */
function enrol_seatlicense_extract_ids(array $rows, string $property): array {
    $ids = [];
    foreach ($rows as $row) {
        $val = isset($row->{$property}) ? (int)$row->{$property} : 0;
        if ($val > 0) {
            $ids[$val] = $val;
        }
    }
    return array_values($ids);
}

/**
 * Clean submitted multiselect array values into unique positive integer IDs.
 *
 * @param mixed $raw Raw submitted value.
 * @return int[] Normalized positive integer IDs.
 */
function enrol_seatlicense_clean_submitted_ids(mixed $raw): array {
    if (!is_array($raw)) {
        return [];
    }
    $clean = [];
    foreach ($raw as $val) {
        $id = (int)$val;
        if ($id > 0) {
            $clean[$id] = $id;
        }
    }
    return array_values($clean);
}

/**
 * Build display labels indexed by user ID for preselected direct users.
 *
 * @param array $users Linked user DTOs from license_service::get_detail().
 * @param \context_system $context System context for fullname capability check.
 * @return array Map of userid => fullname string.
 */
function enrol_seatlicense_build_user_labels(array $users, \context_system $context): array {
    $fullnames = has_capability('moodle/site:viewfullnames', $context);
    $labels = [];
    foreach ($users as $user) {
        $uid = (int)$user->userid;
        if ($uid > 0) {
            $labels[$uid] = fullname($user, $fullnames);
        }
    }
    return $labels;
}

/**
 * Synchronize course, user, and cohort bindings by binding additions first then unbinding removals.
 *
 * @param int $licenseid License ID.
 * @param int $actorid Acting user ID.
 * @param int[] $oldcourses Existing course IDs.
 * @param int[] $newcourses Submitted course IDs.
 * @param int[] $oldusers Existing direct user IDs.
 * @param int[] $newusers Submitted direct user IDs.
 * @param int[] $oldcohorts Existing cohort IDs.
 * @param int[] $newcohorts Submitted cohort IDs.
 * @return void
 */
function enrol_seatlicense_sync_bindings(
    int $licenseid,
    int $actorid,
    array $oldcourses,
    array $newcourses,
    array $oldusers,
    array $newusers,
    array $oldcohorts,
    array $newcohorts
): void {
    $operations = [
        ['bind', 'courses', array_values(array_diff($newcourses, $oldcourses))],
        ['bind', 'users', array_values(array_diff($newusers, $oldusers))],
        ['bind', 'cohorts', array_values(array_diff($newcohorts, $oldcohorts))],
        ['unbind', 'courses', array_values(array_diff($oldcourses, $newcourses))],
        ['unbind', 'users', array_values(array_diff($oldusers, $newusers))],
        ['unbind', 'cohorts', array_values(array_diff($oldcohorts, $newcohorts))],
    ];

    foreach ($operations as [$action, $target, $ids]) {
        if (!empty($ids)) {
            license_service::bind($action, $target, $licenseid, $ids, $actorid);
        }
    }
}

/**
 * Render license capacity summary and direct course activation links (/course/view.php?id=X).
 *
 * @param \stdClass $license License detail DTO.
 * @param array $courses Linked courses list.
 * @param \context_system $context System context.
 * @return string Rendered HTML block.
 */
function enrol_seatlicense_render_license_summary(
    \stdClass $license,
    array $courses,
    \context_system $context
): string {
    $activationsummary = get_string('activationsummary', 'enrol_seatlicense', (object)[
        'pending'   => (int)$license->pendingusers,
        'activated' => (int)$license->inuseseats,
    ]);
    $seatsinfo = get_string('col_seats', 'enrol_seatlicense')
        . ': ' . (int)$license->consumedseats . ' / ' . (int)$license->allocations
        . ' (' . get_string('summary_availableseats', 'enrol_seatlicense') . ': ' . (int)$license->availableseats . ')';

    $linksitems = [];
    foreach ($courses as $course) {
        $cid = (int)$course->courseid;
        $cname = format_string((string)$course->fullname, true, ['context' => $context]);
        $curl = new \moodle_url('/course/view.php', ['id' => $cid]);
        $linksitems[] = \html_writer::tag(
            'li',
            \html_writer::link(
                $curl,
                $cname,
                ['aria-label' => get_string('activatecourselink', 'enrol_seatlicense', $cname)]
            ),
            ['class' => 'mb-1']
        );
    }

    $linksbody = !empty($linksitems)
        ? \html_writer::tag('ul', implode('', $linksitems), ['class' => 'list-unstyled mb-0'])
        : \html_writer::tag('span', get_string('nocourseslinked', 'enrol_seatlicense'), ['class' => 'text-muted']);

    $content = \html_writer::tag('p', s($seatsinfo), ['class' => 'mb-1 fw-bold font-weight-bold'])
        . \html_writer::tag('p', s($activationsummary), ['class' => 'mb-2 text-muted'])
        . \html_writer::tag(
            'h3',
            get_string('directactivationlinks', 'enrol_seatlicense'),
            ['class' => 'h6 mt-2 mb-1']
        )
        . $linksbody;

    return \html_writer::div(\html_writer::div($content, 'card-body'), 'card mb-4');
}

/**
 * Render the seat holders and per-course allocations table with revocation controls.
 *
 * @param \stdClass $license License detail DTO.
 * @param array $seats SeatHolderUsageRow items.
 * @param int $total Total matching seat holders.
 * @param int $page Current page index.
 * @param int $perpage Page size.
 * @param \moodle_url $baseurl Base page URL for paging bar.
 * @param \context_system $context System context.
 * @return string Rendered HTML section.
 */
function enrol_seatlicense_render_allocations_section(
    \stdClass $license,
    array $seats,
    int $total,
    int $page,
    int $perpage,
    \moodle_url $baseurl,
    \context_system $context
): string {
    global $OUTPUT;

    $heading = \html_writer::tag(
        'h3',
        get_string('allocationslist', 'enrol_seatlicense'),
        ['class' => 'h5 mt-4 mb-3']
    );

    if (empty($seats)) {
        return $heading . $OUTPUT->notification(get_string('noallocations', 'enrol_seatlicense'), notification::NOTIFY_INFO);
    }

    $table = new \html_table();
    $table->caption = get_string('allocationslist', 'enrol_seatlicense');
    $table->captionhide = true;
    $table->attributes['class'] = 'generaltable table table-striped table-hover';
    $table->head = [
        get_string('col_user', 'enrol_seatlicense'),
        get_string('col_source', 'enrol_seatlicense'),
        get_string('col_state', 'enrol_seatlicense'),
        get_string('col_courses', 'enrol_seatlicense'),
        get_string('col_actions', 'enrol_seatlicense'),
    ];

    foreach ($seats as $holder) {
        $table->data[] = enrol_seatlicense_build_holder_row($license, $holder, $context);
    }

    return $heading
        . \html_writer::div(\html_writer::table($table), 'table-responsive')
        . $OUTPUT->paging_bar($total, $page, $perpage, $baseurl);
}

/**
 * Build one html_table row for a seat holder including per-course links and revoke actions.
 *
 * @param \stdClass $license License detail DTO.
 * @param \stdClass $holder SeatHolderUsageRow object.
 * @param \context_system $context System context.
 * @return array Table cells array.
 */
function enrol_seatlicense_build_holder_row(
    \stdClass $license,
    \stdClass $holder,
    \context_system $context
): array {
    $usercell = \html_writer::div(s((string)$holder->fullname), 'fw-bold font-weight-bold')
        . \html_writer::div(s((string)$holder->email), 'small text-muted');

    $sourcecell = $holder->allocsource === 'cohort'
        ? get_string('allocsource_cohort', 'enrol_seatlicense') . ($holder->cohortname ? ': ' . s($holder->cohortname) : '')
        : get_string('allocsource_user', 'enrol_seatlicense');

    $statecell = enrol_seatlicense_format_state_label((string)$holder->seatstate);
    $coursescell = enrol_seatlicense_render_holder_courses($license, (int)$holder->userid, $holder->courses, $context);

    $canrevokefull = enrol_seatlicense_is_revokable((int)$license->licensetype, (string)$holder->seatstate);
    $actioncell = $canrevokefull
        ? enrol_seatlicense_render_revoke_button((int)$license->id, (int)$holder->userid, 0)
        : '';

    return [$usercell, $sourcecell, $statecell, $coursescell, $actioncell];
}

/**
 * Render per-course activation links, statuses, and individual revoke buttons for a holder.
 *
 * @param \stdClass $license License detail DTO.
 * @param int $userid Holder user ID.
 * @param array $courses Course allocation rows for the holder.
 * @param \context_system $context System context.
 * @return string Rendered HTML list.
 */
function enrol_seatlicense_render_holder_courses(
    \stdClass $license,
    int $userid,
    array $courses,
    \context_system $context
): string {
    if (empty($courses)) {
        return \html_writer::tag('span', get_string('nocourseslinked', 'enrol_seatlicense'), ['class' => 'text-muted']);
    }

    $items = [];
    foreach ($courses as $course) {
        $cid = (int)$course->courseid;
        $cname = format_string((string)$course->coursename, true, ['context' => $context]);
        $curl = new \moodle_url('/course/view.php', ['id' => $cid]);
        $link = \html_writer::link($curl, $cname);
        $state = enrol_seatlicense_format_state_label((string)$course->state);
        $revoke = enrol_seatlicense_is_revokable((int)$license->licensetype, (string)$course->state)
            ? ' ' . enrol_seatlicense_render_revoke_button((int)$license->id, $userid, $cid)
            : '';
        $items[] = \html_writer::tag('li', $link . ' - ' . $state . $revoke, ['class' => 'mb-1']);
    }

    return \html_writer::tag('ul', implode('', $items), ['class' => 'list-unstyled mb-0']);
}

/**
 * Render a CSRF-protected POST revoke button with confirmation prompt.
 *
 * @param int $licenseid License ID.
 * @param int $userid Target user ID.
 * @param int $courseid Target course ID (0 for full user seat).
 * @return string Rendered single_button HTML.
 */
function enrol_seatlicense_render_revoke_button(int $licenseid, int $userid, int $courseid): string {
    global $OUTPUT;

    $url = new \moodle_url('/enrol/seatlicense/assign.php', [
        'id'       => $licenseid,
        'action'   => 'revoke',
        'userid'   => $userid,
        'courseid' => $courseid,
    ]);
    $button = new \single_button($url, get_string('revokeseat', 'enrol_seatlicense'), 'post');
    $button->add_confirm_action(get_string('confirmrevokeseat', 'enrol_seatlicense'));
    return $OUTPUT->render($button);
}

/**
 * Determine whether a seat or course allocation state is revocable under license rules.
 *
 * @param int $licensetype License type (0=Standard, 1=Reusable).
 * @param string $state Allocation or holder state string.
 * @return bool True if revocable.
 */
function enrol_seatlicense_is_revokable(int $licensetype, string $state): bool {
    if ($state === 'pending' || $state === 'allocated') {
        return true;
    }
    return $state === 'in_use' && $licensetype === 1;
}

/**
 * Map an internal allocation or holder state to its localized display string.
 *
 * @param string $state State identifier.
 * @return string Localized state label.
 */
function enrol_seatlicense_format_state_label(string $state): string {
    return match ($state) {
        'in_use'              => get_string('state_in_use', 'enrol_seatlicense'),
        'pending', 'allocated' => get_string('state_allocated', 'enrol_seatlicense'),
        'expired'             => get_string('state_expired', 'enrol_seatlicense'),
        'revoked'             => get_string('state_revoked', 'enrol_seatlicense'),
        default               => s($state),
    };
}
