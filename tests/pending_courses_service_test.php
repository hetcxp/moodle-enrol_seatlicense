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
 * Behavioral tests for pending courses discovery, idempotent activation, and activate_my_seat WS.
 *
 * @package    enrol_seatlicense
 * @category   test
 * @copyright  2026 Hector Teran
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace enrol_seatlicense;

use core\context\course as course_context;
use core_external\external_api;
use enrol_seatlicense\external\licenses;
use enrol_seatlicense\local\service\license_service;
use enrol_seatlicense\repository\allocation_repository;
use enrol_seatlicense\repository\license_repository;
use PHPUnit\Framework\Attributes\CoversClass;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/cohort/lib.php');

/**
 * Behavioral PHPUnit suite covering pending course queries, activation, idempotency, and external WS.
 *
 * @package    enrol_seatlicense
 * @category   test
 * @copyright  2026 Hector Teran
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(allocation_repository::class)]
#[CoversClass(license_service::class)]
#[CoversClass(licenses::class)]
final class pending_courses_service_test extends \advanced_testcase {
    /**
     * Enable enrol_seatlicense plugin in Moodle configuration for tests.
     *
     * @return void
     */
    protected function enable_plugin(): void {
        $enabled = enrol_get_plugins(true);
        $enabled['seatlicense'] = true;
        set_config('enrol_plugins_enabled', implode(',', array_keys($enabled)));
    }

    /**
     * Test pending courses discovery for direct user and cohort bindings plus exclusions.
     *
     * @return void
     */
    public function test_pending_courses_direct_vs_cohort_and_exclusions(): void {
        $this->resetAfterTest(true);
        $this->enable_plugin();
        $this->setAdminUser();

        $admin = get_admin();
        $gen = $this->getDataGenerator();
        $coursedirect = $gen->create_course(['fullname' => 'Alpha Direct Course', 'shortname' => 'ADC1']);
        $coursecohort = $gen->create_course(['fullname' => 'Beta Cohort Course', 'shortname' => 'BCC1']);
        $courseenrolled = $gen->create_course(['fullname' => 'Gamma Enrolled Course', 'shortname' => 'GEC1']);
        $courseinactive = $gen->create_course(['fullname' => 'Delta Inactive Course', 'shortname' => 'DIC1']);
        $courseexpired = $gen->create_course(['fullname' => 'Epsilon Expired Course', 'shortname' => 'EEC1']);
        $coursefuture = $gen->create_course(['fullname' => 'Zeta Future Course', 'shortname' => 'ZFC1']);

        $student = $gen->create_user();
        $otherstudent = $gen->create_user();
        $cohort = $gen->create_cohort(['name' => 'Engineering Cohort']);
        cohort_add_member($cohort->id, $student->id);

        $cutoff = time() + (10 * DAYSECS);
        $directlic = $this->create_and_bind_license('Direct Lic', 3, [$coursedirect->id, $courseenrolled->id], [
            'cutoffdate' => $cutoff,
        ], (int)$admin->id);
        license_service::bind('bind', 'users', $directlic, [$student->id], (int)$admin->id);

        $cohortlic = $this->create_and_bind_license('Cohort Lic', 2, [$coursecohort->id], [], (int)$admin->id);
        license_service::bind('bind', 'cohorts', $cohortlic, [$cohort->id], (int)$admin->id);

        // Inactive license must be excluded.
        $inactivelic = $this->create_and_bind_license('Inactive Lic', 2, [$courseinactive->id], [
            'status' => license_repository::STATUS_DISABLED,
        ], (int)$admin->id);
        license_service::bind('bind', 'users', $inactivelic, [$student->id], (int)$admin->id);

        // Expired license must be excluded.
        $expiredlic = $this->create_and_bind_license('Expired Lic', 2, [$courseexpired->id], [
            'cutoffdate' => time() - 60,
        ], (int)$admin->id);
        license_service::bind('bind', 'users', $expiredlic, [$student->id], (int)$admin->id);

        // Not-yet-valid license must be excluded.
        $futurelic = $this->create_and_bind_license('Future Lic', 2, [$coursefuture->id], [
            'validfrom' => time() + DAYSECS,
        ], (int)$admin->id);
        license_service::bind('bind', 'users', $futurelic, [$student->id], (int)$admin->id);

        // Pre-enrolled course in user_enrolments must be excluded.
        $gen->enrol_user($student->id, $courseenrolled->id, 'student');

        // Also ensure other student has no pending courses.
        $this->assertSame([], license_service::get_pending_courses_for_user((int)$otherstudent->id));

        $pending = license_service::get_pending_courses_for_user((int)$student->id);
        $this->assertCount(2, $pending);

        $bycourse = $this->index_by_courseid($pending);
        $this->assertArrayHasKey((int)$coursedirect->id, $bycourse);
        $this->assertArrayHasKey((int)$coursecohort->id, $bycourse);
        $this->assertArrayNotHasKey((int)$courseenrolled->id, $bycourse);
        $this->assertArrayNotHasKey((int)$courseinactive->id, $bycourse);
        $this->assertArrayNotHasKey((int)$courseexpired->id, $bycourse);
        $this->assertArrayNotHasKey((int)$coursefuture->id, $bycourse);

        $directitem = $bycourse[(int)$coursedirect->id];
        $this->assertSame($directlic, $directitem['licenseid']);
        $this->assertSame('Direct Lic', $directitem['licensename']);
        $this->assertSame('Alpha Direct Course', $directitem['coursefullname']);
        $this->assertSame('ADC1', $directitem['courseshortname']);
        $this->assertStringContainsString('/course/view.php?id=' . $coursedirect->id, $directitem['courseurl']);
        $this->assertSame(3, $directitem['seatsremaining']);
        $this->assertSame($cutoff, $directitem['validuntil']);
        $this->assertSame(allocation_repository::SOURCE_USER, $directitem['allocsource']);
        $this->assertNull($directitem['cohortid']);
        $this->assertSame(get_string('allocsource_user', 'enrol_seatlicense'), $directitem['source']);

        $cohortitem = $bycourse[(int)$coursecohort->id];
        $this->assertSame($cohortlic, $cohortitem['licenseid']);
        $this->assertSame('Beta Cohort Course', $cohortitem['coursefullname']);
        $this->assertSame(2, $cohortitem['seatsremaining']);
        $this->assertSame(0, $cohortitem['validuntil']);
        $this->assertSame(allocation_repository::SOURCE_COHORT, $cohortitem['allocsource']);
        $this->assertSame((int)$cohort->id, $cohortitem['cohortid']);
        $this->assertSame('Engineering Cohort', $cohortitem['cohortname']);
        $this->assertSame('Engineering Cohort', $cohortitem['source']);
    }

    /**
     * Test seat-exhaustion exclusions and single-seat multi-course preservation for current holders.
     *
     * @return void
     */
    public function test_pending_courses_excludes_exhausted_pool_and_preserves_existing_seat_holder(): void {
        $this->resetAfterTest(true);
        $this->enable_plugin();
        $this->setAdminUser();

        $admin = get_admin();
        $gen = $this->getDataGenerator();
        $course1 = $gen->create_course();
        $course2 = $gen->create_course();
        $holder = $gen->create_user();
        $waiting = $gen->create_user();

        $licenseid = $this->create_and_bind_license('Single Pool Lic', 1, [$course1->id, $course2->id], [], (int)$admin->id);
        license_service::bind('bind', 'users', $licenseid, [$holder->id, $waiting->id], (int)$admin->id);

        $activated = license_service::activate_course_for_user($licenseid, (int)$course1->id, (int)$holder->id);
        $this->assertSame('activated', $activated['status']);
        $this->assertSame(0, $activated['availableseats']);

        // Waiting user sees zero pending courses because pool is exhausted.
        $this->assertSame([], license_service::get_pending_courses_for_user((int)$waiting->id));

        // Holder still sees Course 2 because activating another course on the same license uses 0 extra seats.
        $holderpending = license_service::get_pending_courses_for_user((int)$holder->id);
        $this->assertCount(1, $holderpending);
        $this->assertSame((int)$course2->id, $holderpending[0]['courseid']);
        $this->assertTrue($holderpending[0]['hasexistingseat']);
        $this->assertSame(0, $holderpending[0]['seatsremaining']);
    }

    /**
     * Test cohort members added while license is inactive become eligible and activatable once enabled.
     *
     * @return void
     */
    public function test_cohort_member_added_while_inactive_activates_after_license_enabled(): void {
        $this->resetAfterTest(true);
        $this->enable_plugin();
        $this->setAdminUser();

        $admin = get_admin();
        $gen = $this->getDataGenerator();
        $course = $gen->create_course();
        $student = $gen->create_user();
        $cohort = $gen->create_cohort(['name' => 'Deferred Cohort']);

        $licenseid = $this->create_and_bind_license('Deferred Lic', 5, [$course->id], [
            'status' => license_repository::STATUS_DISABLED,
        ], (int)$admin->id);
        license_service::bind('bind', 'cohorts', $licenseid, [$cohort->id], (int)$admin->id);

        // Observer skips allocation provisioning while license is disabled.
        cohort_add_member($cohort->id, $student->id);
        $this->assertSame([], license_service::get_pending_courses_for_user((int)$student->id));

        // Enabling license makes cohort member immediately eligible and activatable.
        license_service::update_license($licenseid, ['status' => license_repository::STATUS_ACTIVE], (int)$admin->id);
        $pending = license_service::get_pending_courses_for_user((int)$student->id);
        $this->assertCount(1, $pending);
        $this->assertSame((int)$course->id, $pending[0]['courseid']);

        $res = license_service::activate_course_for_user($licenseid, (int)$course->id, (int)$student->id);
        $this->assertTrue($res['enrolled']);
        $this->assertSame('activated', $res['status']);
        $this->assertTrue(is_enrolled(course_context::instance((int)$course->id), (int)$student->id, '', true));
    }

    /**
     * Test activate_course_for_user success, idempotent re-calls, pre-enrolled bypass, and error paths.
     *
     * @return void
     */
    public function test_activate_course_for_user_idempotency_and_already_enrolled(): void {
        $this->resetAfterTest(true);
        $this->enable_plugin();
        $this->setAdminUser();

        $admin = get_admin();
        $gen = $this->getDataGenerator();
        $course1 = $gen->create_course();
        $course2 = $gen->create_course();
        $student1 = $gen->create_user();
        $student2 = $gen->create_user();
        $outsider = $gen->create_user();

        $licenseid = $this->create_and_bind_license('Activation Lic', 2, [$course1->id, $course2->id], [], (int)$admin->id);
        license_service::bind('bind', 'users', $licenseid, [$student1->id, $student2->id], (int)$admin->id);

        // 1. First activation succeeds and consumes 1 seat.
        $first = license_service::activate_course_for_user($licenseid, (int)$course1->id, (int)$student1->id);
        $this->assertTrue($first['success']);
        $this->assertSame('activated', $first['status']);
        $this->assertTrue($first['enrolled']);
        $this->assertFalse($first['alreadyenrolled']);
        $this->assertSame($licenseid, $first['licenseid']);
        $this->assertSame((int)$course1->id, $first['courseid']);
        $this->assertSame(1, $first['availableseats']);
        $this->assertSame(get_string('seatconfirmed', 'enrol_seatlicense'), $first['message']);
        $this->assertStringContainsString('/course/view.php?id=' . $course1->id, $first['courseurl']);
        $this->assertTrue(is_enrolled(course_context::instance((int)$course1->id), (int)$student1->id, '', true));

        // Course 1 is no longer pending for student 1.
        $pending = license_service::get_pending_courses_for_user((int)$student1->id);
        $this->assertCount(1, $pending);
        $this->assertSame((int)$course2->id, $pending[0]['courseid']);

        // 2. Second activation on Course 1 is idempotent and consumes 0 additional seats.
        $second = license_service::activate_course_for_user($licenseid, (int)$course1->id, (int)$student1->id);
        $this->assertTrue($second['success']);
        $this->assertSame('already_enrolled', $second['status']);
        $this->assertTrue($second['enrolled']);
        $this->assertTrue($second['alreadyenrolled']);
        $this->assertSame(1, $second['availableseats']);
        $this->assertSame(get_string('alreadyenrolled', 'enrol_seatlicense'), $second['message']);

        // 3. Student 2 already manually enrolled in Course 2 receives already_enrolled without consuming a seat.
        $gen->enrol_user($student2->id, $course2->id, 'student');
        $preenrolled = license_service::activate_course_for_user($licenseid, (int)$course2->id, (int)$student2->id);
        $this->assertTrue($preenrolled['success']);
        $this->assertSame('already_enrolled', $preenrolled['status']);
        $this->assertTrue($preenrolled['enrolled']);
        $this->assertTrue($preenrolled['alreadyenrolled']);
        $this->assertSame(1, $preenrolled['availableseats']);

        // 4. Unassigned user cannot activate.
        $this->assert_moodle_exception(
            static fn(): array => license_service::activate_course_for_user($licenseid, (int)$course1->id, (int)$outsider->id),
            'nolicenseassigned'
        );
    }

    /**
     * Test external web service enrol_seatlicense_activate_my_seat contract, idempotency, and user isolation.
     *
     * @return void
     */
    public function test_external_activate_my_seat_web_service(): void {
        $this->resetAfterTest(true);
        $this->enable_plugin();
        $this->setAdminUser();

        $services = $this->load_service_definitions();
        $this->assertArrayHasKey('enrol_seatlicense_activate_my_seat', $services);
        $wsdef = $services['enrol_seatlicense_activate_my_seat'];
        $this->assertSame('enrol_seatlicense\external\licenses', $wsdef['classname']);
        $this->assertSame('activate_my_seat', $wsdef['methodname']);
        $this->assertSame('write', $wsdef['type']);
        $this->assertTrue($wsdef['ajax']);

        $admin = get_admin();
        $gen = $this->getDataGenerator();
        $course = $gen->create_course();
        $student = $gen->create_user();
        $stranger = $gen->create_user();

        $licenseid = $this->create_and_bind_license('WS License', 3, [$course->id], [], (int)$admin->id);
        license_service::bind('bind', 'users', $licenseid, [$student->id], (int)$admin->id);

        // Authenticated student activates their own seat via WS.
        $this->setUser($student);
        $raw = licenses::activate_my_seat($licenseid, (int)$course->id);
        $clean = external_api::clean_returnvalue(licenses::activate_my_seat_returns(), $raw);

        $this->assertTrue($clean['success']);
        $this->assertSame('activated', $clean['status']);
        $this->assertTrue($clean['enrolled']);
        $this->assertFalse($clean['alreadyenrolled']);
        $this->assertSame($licenseid, $clean['licenseid']);
        $this->assertSame((int)$course->id, $clean['courseid']);
        $this->assertSame(2, $clean['availableseats']);
        $this->assertTrue(is_enrolled(course_context::instance((int)$course->id), (int)$student->id, '', true));

        // Re-invoking WS is idempotent.
        $rawrepeat = licenses::activate_my_seat($licenseid, (int)$course->id);
        $cleanrepeat = external_api::clean_returnvalue(licenses::activate_my_seat_returns(), $rawrepeat);
        $this->assertSame('already_enrolled', $cleanrepeat['status']);
        $this->assertTrue($cleanrepeat['enrolled']);
        $this->assertTrue($cleanrepeat['alreadyenrolled']);
        $this->assertSame(2, $cleanrepeat['availableseats']);

        // Unassigned user cannot activate using someone else's license.
        $this->setUser($stranger);
        $this->assert_moodle_exception(
            static fn(): array => licenses::activate_my_seat($licenseid, (int)$course->id),
            'nolicenseassigned'
        );

        // Guest user is rejected.
        $this->setGuestUser();
        $this->assert_moodle_exception(
            static fn(): array => licenses::activate_my_seat($licenseid, (int)$course->id),
            'enrolnotpermitted'
        );
    }

    /**
     * Create a license with initial courses using defaults merged with overrides.
     *
     * @param string $name License name.
     * @param int $allocations Total seats.
     * @param int[] $courseids Course IDs.
     * @param array $overrides Optional field overrides.
     * @param int $actorid Acting user ID.
     * @return int Created license ID.
     */
    private function create_and_bind_license(
        string $name,
        int $allocations,
        array $courseids,
        array $overrides,
        int $actorid
    ): int {
        $payload = array_merge([
            'name'        => $name,
            'licensetype' => license_repository::TYPE_STANDARD,
            'allocations' => $allocations,
            'courseids'   => $courseids,
        ], $overrides);

        $created = license_service::create_license($payload, $actorid);
        return (int)$created['licenseid'];
    }

    /**
     * Index pending course arrays by courseid for assertions.
     *
     * @param array $items List returned by get_pending_courses_for_user.
     * @return array Map of courseid => item.
     */
    private function index_by_courseid(array $items): array {
        $indexed = [];
        foreach ($items as $item) {
            $indexed[(int)$item['courseid']] = $item;
        }
        return $indexed;
    }

    /**
     * Load external service definitions directly from db/services.php.
     *
     * @return array Web service definitions keyed by function name.
     */
    private function load_service_definitions(): array {
        global $CFG;

        $functions = [];
        include($CFG->dirroot . '/enrol/seatlicense/db/services.php');
        return $functions;
    }

    /**
     * Assert that executing a callable raises a moodle_exception with the expected errorcode.
     *
     * @param callable $operation Operation expected to throw.
     * @param string $expectedcode Expected Moodle exception errorcode.
     * @return void
     */
    private function assert_moodle_exception(callable $operation, string $expectedcode): void {
        try {
            $operation();
            $this->fail('Expected moodle_exception ' . $expectedcode . ' was not thrown.');
        } catch (\moodle_exception $e) {
            $this->assertSame($expectedcode, $e->errorcode);
        }
    }
}
