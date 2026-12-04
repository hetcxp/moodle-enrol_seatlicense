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
 * MoodleQuickForm definition for creating and editing seat licenses.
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
 * Form for creating and editing enrol_seatlicense definitions.
 *
 * @package    enrol_seatlicense
 * @copyright  2026 Hector Teran
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class license_edit_form extends \moodleform {
    /** @var int Standard license type identifier. */
    private const TYPE_STANDARD = 0;

    /** @var int Reusable license type identifier. */
    private const TYPE_REUSABLE = 1;

    /** @var int Disabled license status identifier. */
    private const STATUS_INACTIVE = 0;

    /** @var int Active license status identifier. */
    private const STATUS_ACTIVE = 1;

    /**
     * Define seat license form elements and validation rules.
     *
     * @return void
     */
    #[\Override]
    public function definition(): void {
        $mform = $this->_form;
        $license = $this->get_record();
        $hasconsumed = !empty($this->_customdata['hasconsumed']);
        $isupdate = $license !== null;

        $mform->addElement('hidden', 'id', $isupdate ? (int)$license->id : 0);
        $mform->setType('id', PARAM_INT);

        $mform->addElement('text', 'name', get_string('field_name', 'enrol_seatlicense'), ['size' => 50, 'maxlength' => 255]);
        $mform->setType('name', PARAM_TEXT);
        $mform->addRule('name', get_string('error_required', 'enrol_seatlicense'), 'required', null, 'client');
        $mform->addRule('name', get_string('maximumchars', '', 255), 'maxlength', 255, 'server');

        $mform->addElement(
            'text',
            'reference',
            get_string('field_reference', 'enrol_seatlicense'),
            ['size' => 30, 'maxlength' => 100]
        );
        $mform->setType('reference', PARAM_TEXT);
        $mform->addRule('reference', get_string('maximumchars', '', 100), 'maxlength', 100, 'server');

        $typeoptions = [
            self::TYPE_STANDARD => get_string('licensetype_standard', 'enrol_seatlicense'),
            self::TYPE_REUSABLE => get_string('licensetype_reusable', 'enrol_seatlicense'),
        ];
        $mform->addElement('select', 'licensetype', get_string('field_licensetype', 'enrol_seatlicense'), $typeoptions);
        $mform->setType('licensetype', PARAM_INT);
        $mform->setDefault('licensetype', self::TYPE_STANDARD);
        if ($hasconsumed) {
            $mform->freeze('licensetype');
        }

        $mform->addElement(
            'text',
            'allocations',
            get_string('field_allocations', 'enrol_seatlicense'),
            ['size' => 10]
        );
        $mform->setType('allocations', PARAM_INT);
        $mform->setDefault('allocations', 10);
        $mform->addRule('allocations', get_string('error_required', 'enrol_seatlicense'), 'required', null, 'client');
        $mform->addRule('allocations', get_string('error_positiveint', 'enrol_seatlicense'), 'numeric', null, 'client');

        $statusoptions = [
            self::STATUS_ACTIVE   => get_string('licensestatus_active', 'enrol_seatlicense'),
            self::STATUS_INACTIVE => get_string('licensestatus_inactive', 'enrol_seatlicense'),
        ];
        $mform->addElement('select', 'status', get_string('field_status', 'enrol_seatlicense'), $statusoptions);
        $mform->setType('status', PARAM_INT);
        $mform->setDefault('status', self::STATUS_ACTIVE);

        $mform->addElement(
            'date_time_selector',
            'validfrom',
            get_string('field_validfrom', 'enrol_seatlicense'),
            ['optional' => true]
        );
        $mform->addElement(
            'date_time_selector',
            'cutoffdate',
            get_string('field_validuntil', 'enrol_seatlicense'),
            ['optional' => true]
        );

        if (!$isupdate) {
            $mform->addElement(
                'course',
                'courseids',
                get_string('field_courses', 'enrol_seatlicense'),
                ['multiple' => true]
            );
        }

        $this->add_action_buttons(true, get_string('savechanges'));
    }

    /**
     * Validate submitted license fields server-side against domain invariants.
     *
     * @param array $data Submitted form values.
     * @param array $files Uploaded files.
     * @return array Validation errors keyed by field name.
     */
    #[\Override]
    public function validation($data, $files): array {
        $errors = parent::validation($data, $files);

        $this->validate_name_field($data, $errors);
        $this->validate_reference_field($data, $errors);
        $this->validate_allocations_field($data, $errors);
        $this->validate_licensetype_field($data, $errors);
        $this->validate_status_field($data, $errors);
        $this->validate_date_fields($data, $errors);

        return $errors;
    }

    /**
     * Validate required license name and length limit.
     *
     * @param array $data Submitted form values.
     * @param array $errors Error array passed by reference.
     * @return void
     */
    private function validate_name_field(array $data, array &$errors): void {
        $name = $this->read_trimmed_string($data, 'name');
        if ($name === '') {
            $errors['name'] = get_string('error_required', 'enrol_seatlicense');
            return;
        }
        if (\core_text::strlen($name) > 255) {
            $errors['name'] = get_string('maximumchars', '', 255);
        }
    }

    /**
     * Validate optional reference length constraint.
     *
     * @param array $data Submitted form values.
     * @param array $errors Error array passed by reference.
     * @return void
     */
    private function validate_reference_field(array $data, array &$errors): void {
        $reference = $this->read_trimmed_string($data, 'reference');
        if (\core_text::strlen($reference) > 100) {
            $errors['reference'] = get_string('maximumchars', '', 100);
        }
    }

    /**
     * Validate positive seat allocations and consumed-seat floor.
     *
     * @param array $data Submitted form values.
     * @param array $errors Error array passed by reference.
     * @return void
     */
    private function validate_allocations_field(array $data, array &$errors): void {
        $consumedseats = $this->read_int($this->_customdata, 'consumedseats');
        $rawalloc = array_key_exists('allocations', $data) ? $data['allocations'] : '';
        if (!is_numeric($rawalloc)) {
            $errors['allocations'] = get_string('error_invalidallocations', 'enrol_seatlicense');
            return;
        }
        $allocations = (int)$rawalloc;
        if ($allocations < 1 || $allocations < $consumedseats) {
            $errors['allocations'] = get_string('error_invalidallocations', 'enrol_seatlicense');
        }
    }

    /**
     * Validate license type value and immutability once seats are consumed.
     *
     * @param array $data Submitted form values.
     * @param array $errors Error array passed by reference.
     * @return void
     */
    private function validate_licensetype_field(array $data, array &$errors): void {
        if (!array_key_exists('licensetype', $data)) {
            return;
        }
        $type = (int)$data['licensetype'];
        if (!in_array($type, [self::TYPE_STANDARD, self::TYPE_REUSABLE], true)) {
            $errors['licensetype'] = get_string('error_invalidlicensetype', 'enrol_seatlicense');
            return;
        }

        $license = $this->get_record();
        $hasconsumed = !empty($this->_customdata['hasconsumed']);
        if ($hasconsumed && $license !== null && $type !== (int)$license->licensetype) {
            $errors['licensetype'] = get_string('error_invalidlicensetype', 'enrol_seatlicense');
        }
    }

    /**
     * Validate license status value.
     *
     * @param array $data Submitted form values.
     * @param array $errors Error array passed by reference.
     * @return void
     */
    private function validate_status_field(array $data, array &$errors): void {
        $status = $this->read_int($data, 'status', self::STATUS_ACTIVE);
        if (!in_array($status, [self::STATUS_INACTIVE, self::STATUS_ACTIVE], true)) {
            $errors['status'] = get_string('error_invalidaction', 'enrol_seatlicense');
        }
    }

    /**
     * Validate start/end date ordering constraints.
     *
     * @param array $data Submitted form values.
     * @param array $errors Error array passed by reference.
     * @return void
     */
    private function validate_date_fields(array $data, array &$errors): void {
        $validfrom = $this->read_int($data, 'validfrom');
        $cutoffdate = $this->read_int($data, 'cutoffdate');

        if ($cutoffdate > 0 && $validfrom > 0 && $cutoffdate < $validfrom) {
            $errors['cutoffdate'] = get_string('error_invaliddatewindow', 'enrol_seatlicense');
        }

        $license = $this->get_record();
        $expiresafter = $license !== null ? (int)$license->expiresafter : 0;
        if ($expiresafter > 0 && $validfrom > $expiresafter) {
            $errors['validfrom'] = get_string('error_invaliddatewindow', 'enrol_seatlicense');
        }
    }

    /**
     * Return the optional license DTO passed in customdata.
     *
     * @return \stdClass|null Existing license DTO or null on creation.
     */
    private function get_record(): ?\stdClass {
        if (!is_array($this->_customdata) || !array_key_exists('record', $this->_customdata)) {
            return null;
        }
        $record = $this->_customdata['record'];
        return $record instanceof \stdClass ? $record : null;
    }

    /**
     * Read a trimmed string value from an array safely.
     *
     * @param array $data Source array.
     * @param string $key Key name.
     * @return string Trimmed string.
     */
    private function read_trimmed_string(array $data, string $key): string {
        if (!array_key_exists($key, $data)) {
            return '';
        }
        return trim((string)$data[$key]);
    }

    /**
     * Read an integer value from an array safely.
     *
     * @param mixed $data Source array or null.
     * @param string $key Key name.
     * @param int $default Fallback value.
     * @return int Integer value.
     */
    private function read_int(mixed $data, string $key, int $default = 0): int {
        if (!is_array($data) || !array_key_exists($key, $data)) {
            return $default;
        }
        return (int)$data[$key];
    }
}
