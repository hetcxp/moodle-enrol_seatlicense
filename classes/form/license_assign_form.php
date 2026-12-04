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
 * MoodleQuickForm definition for binding courses, cohorts, and users to a seat license.
 *
 * @package    enrol_seatlicense
 * @copyright  2026 Hector Teran
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace enrol_seatlicense\form;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/formslib.php');

/**
 * Form allowing administrators to bind or unbind courses, cohorts, and direct users.
 *
 * @package    enrol_seatlicense
 * @copyright  2026 Hector Teran
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class license_assign_form extends \moodleform {
    /**
     * Define course, cohort, and user binding selectors.
     *
     * @return void
     */
    #[\Override]
    public function definition(): void {
        $mform = $this->_form;
        $licenseid = (int)($this->_customdata['licenseid'] ?? 0);
        $preselectedusers = is_array($this->_customdata['preselectedusers'] ?? null)
            ? $this->_customdata['preselectedusers']
            : [];

        $mform->addElement('hidden', 'id', $licenseid);
        $mform->setType('id', PARAM_INT);

        $mform->addElement(
            'course',
            'courseids',
            get_string('field_courses', 'enrol_seatlicense'),
            ['multiple' => true]
        );

        $cohortoptions = [
            'multiple'  => true,
            'includes'  => 'all',
            'contextid' => \context_system::instance()->id,
        ];
        $mform->addElement(
            'cohort',
            'cohortids',
            get_string('field_cohorts', 'enrol_seatlicense'),
            $cohortoptions
        );

        $useroptions = [
            'multiple'          => true,
            'ajax'              => 'core_user/form_user_selector',
            'valuehtmlcallback' => static function ($userid) use ($preselectedusers): string|false {
                return self::format_user_option_label($userid, $preselectedusers);
            },
        ];
        $mform->addElement(
            'autocomplete',
            'userids',
            get_string('field_users', 'enrol_seatlicense'),
            $preselectedusers,
            $useroptions
        );

        $this->add_action_buttons(true, get_string('savebindings', 'enrol_seatlicense'));
    }

    /**
     * Validate submitted binding identifiers.
     *
     * @param array $data Submitted form values.
     * @param array $files Uploaded files.
     * @return array Validation errors keyed by field name.
     */
    #[\Override]
    public function validation($data, $files): array {
        $errors = parent::validation($data, $files);

        if (empty($data['id']) || (int)$data['id'] <= 0) {
            $errors['id'] = get_string('error_licensenotfound', 'enrol_seatlicense');
        }

        return $errors;
    }

    /**
     * Format a user option label safely for autocomplete rendering.
     *
     * @param mixed $userid Candidate user ID.
     * @param array $preselectedusers Map of preloaded user IDs to display names.
     * @return string|false Formatted user name or false when invalid.
     */
    private static function format_user_option_label(mixed $userid, array $preselectedusers): string|false {
        if (!is_numeric($userid) || (int)$userid <= 0) {
            return false;
        }
        $uid = (int)$userid;
        if (isset($preselectedusers[$uid])) {
            return s((string)$preselectedusers[$uid]);
        }

        $user = \core_user::get_user($uid);
        if (!$user || !empty($user->deleted)) {
            return false;
        }

        $sysctx = \context_system::instance();
        return s(\fullname($user, has_capability('moodle/site:viewfullnames', $sysctx)));
    }
}
