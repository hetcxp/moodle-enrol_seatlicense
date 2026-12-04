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
 * Stable public service facade for enrol_seatlicense external APIs and BFF gateways.
 *
 * @package    enrol_seatlicense
 * @copyright  2026 Hector Teran
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace enrol_seatlicense\local\service;

use enrol_seatlicense\application\license_activation_usecase;
use enrol_seatlicense\application\license_binding_usecase;
use enrol_seatlicense\application\license_crud_usecase;
use enrol_seatlicense\repository\allocation_repository;
use enrol_seatlicense\repository\binding_repository;
use enrol_seatlicense\repository\license_repository;

/**
 * Public facade exposing typed seat license overview, detail, CRUD, binding, and revocation operations.
 *
 * @package    enrol_seatlicense
 * @copyright  2026 Hector Teran
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class license_service {
    /**
     * Get global KPIs and paginated seat license inventory.
     *
     * @param int $page Zero-based page index.
     * @param int $perpage Page size (0 for all).
     * @param string $search Name/reference filter.
     * @param int $status Status filter (-1 for all).
     * @param int $licensetype Type filter (-1 for all).
     * @param int $courseid Linked course ID filter (0 for all).
     * @param int $cohortid Linked cohort ID filter (0 for all).
     * @return array Overview payload with kpis, items, and total.
     */
    public static function get_overview(
        int $page = 0,
        int $perpage = 20,
        string $search = '',
        int $status = -1,
        int $licensetype = -1,
        int $courseid = 0,
        int $cohortid = 0
    ): array {
        $kpis = license_repository::get_global_kpis();
        $paginated = license_repository::get_paginated(
            $page,
            $perpage,
            $search,
            $status,
            $licensetype,
            $courseid,
            $cohortid
        );

        return [
            'kpis'  => $kpis,
            'items' => $paginated['items'],
            'total' => $paginated['total'],
        ];
    }

    /**
     * Get detailed license info, linked courses/users/cohorts, and paginated seat holders.
     *
     * @param int $licenseid License ID.
     * @param int $page Zero-based page index for seat holders.
     * @param int $perpage Page size for seat holders.
     * @param string $seatstate Seat state filter (in_use, pending, expired, revoked, or empty).
     * @param int $courseid Linked course filter (0 for all).
     * @param int $cohortid Linked cohort filter (0 for all).
     * @param string $allocsource Allocation source filter (user, cohort, or empty).
     * @param string $search User search term.
     * @return array Detail payload with license, courses, users, cohorts, seats, and total.
     */
    public static function get_detail(
        int $licenseid,
        int $page = 0,
        int $perpage = 20,
        string $seatstate = '',
        int $courseid = 0,
        int $cohortid = 0,
        string $allocsource = '',
        string $search = ''
    ): array {
        $license = license_repository::get_by_id($licenseid);
        if ($license === null) {
            throw new \moodle_exception('error_licensenotfound', 'enrol_seatlicense');
        }

        $metrics = license_repository::get_license_seat_metrics($licenseid);
        $courses = binding_repository::get_linked_courses($licenseid);
        $users = binding_repository::get_linked_users($licenseid);
        $cohorts = binding_repository::get_linked_cohorts($licenseid);
        $holders = allocation_repository::get_seat_holders_paginated(
            $licenseid,
            $page,
            $perpage,
            $seatstate,
            $courseid,
            $cohortid,
            $allocsource,
            $search
        );

        return [
            'license' => self::format_license_detail(
                $license,
                $metrics,
                count($courses),
                count($users),
                count($cohorts)
            ),
            'courses' => $courses,
            'users'   => $users,
            'cohorts' => $cohorts,
            'seats'   => $holders['items'],
            'total'   => $holders['total'],
        ];
    }

    /**
     * Create a new seat license.
     *
     * @param array $data License properties and optional initial courseids.
     * @param int $actorid Acting user ID.
     * @return array Result payload with success, licenseid, and message.
     */
    public static function create_license(array $data, int $actorid): array {
        return license_crud_usecase::create($data, $actorid);
    }

    /**
     * Modify an existing seat license.
     *
     * @param int $licenseid License ID.
     * @param array $data Updated license fields.
     * @param int $actorid Acting user ID.
     * @return array Result payload with success, licenseid, and message.
     */
    public static function update_license(int $licenseid, array $data, int $actorid): array {
        return license_crud_usecase::update($licenseid, $data, $actorid);
    }

    /**
     * Delete an unused seat license.
     *
     * @param int $licenseid License ID.
     * @return array Result payload with success, licenseid, and message.
     */
    public static function delete_license(int $licenseid): array {
        return license_crud_usecase::delete($licenseid);
    }

    /**
     * Bind or unbind courses, direct users, or cohorts on a license.
     *
     * @param string $action Operation ('bind'|'unbind').
     * @param string $target Target entity ('courses'|'users'|'cohorts').
     * @param int $licenseid License ID.
     * @param int[] $targetids Target entity IDs.
     * @param int $actorid Acting user ID.
     * @return array Synchronization summary payload.
     */
    public static function bind(
        string $action,
        string $target,
        int $licenseid,
        array $targetids,
        int $actorid
    ): array {
        $normaction = strtolower(trim($action));
        $normtarget = strtolower(trim($target));

        if ($normaction === 'bind') {
            return self::dispatch_bind($normtarget, $licenseid, $targetids, $actorid);
        }
        if ($normaction === 'unbind') {
            return self::dispatch_unbind($normtarget, $licenseid, $targetids);
        }

        throw new \moodle_exception('error_invalidaction', 'enrol_seatlicense');
    }

    /**
     * Revoke a single course allocation or a user's full seat on a license.
     *
     * @param int $licenseid License ID.
     * @param int $userid Target user ID.
     * @param int $courseid Optional course ID (0 revokes entire user seat).
     * @return array Result payload with success, releasedseat, and message.
     */
    public static function revoke_seat(int $licenseid, int $userid, int $courseid = 0): array {
        return license_activation_usecase::revoke_seat($licenseid, $userid, $courseid);
    }

    /**
     * Get pending seat-licensed courses for a user that do not yet have an active course enrolment.
     *
     * @param int $userid Target user ID.
     * @return array List of structured pending course arrays ready for UI/block consumption.
     */
    public static function get_pending_courses_for_user(int $userid): array {
        if ($userid <= 0) {
            return [];
        }

        $candidates = allocation_repository::get_pending_courses_for_user($userid);
        if (empty($candidates)) {
            return [];
        }

        $systemcontext = \core\context\system::instance();
        $courses = [];
        $seen = [];

        foreach ($candidates as $candidate) {
            $courseid = (int)$candidate->courseid;
            if (isset($seen[$courseid])) {
                continue;
            }
            $seen[$courseid] = true;
            $courses[] = self::format_pending_course_item($candidate, $systemcontext);
        }

        return $courses;
    }

    /**
     * Atomically and idempotently activate a seat license course enrolment for a user.
     *
     * @param int $licenseid Seat license ID.
     * @param int $courseid Target course ID.
     * @param int $userid Target user ID.
     * @return array Structured activation result with status, enrolled, courseid, courseurl, licenseid, and message.
     */
    public static function activate_course_for_user(int $licenseid, int $courseid, int $userid): array {
        self::require_valid_activation_user($userid);
        $license = self::require_valid_activation_license_and_course($licenseid, $courseid);

        $alloc = allocation_repository::get_by_key($licenseid, $userid, $courseid);
        $early = self::check_existing_allocation_state($alloc, $license, $userid, $courseid);
        if ($early !== null) {
            return $early;
        }

        if ($alloc === null) {
            $alloc = self::provision_missing_pending_allocation($license, $userid, $courseid);
        }

        if (allocation_repository::user_has_active_course_enrolment($userid, $courseid)) {
            return self::build_activation_result(
                'already_enrolled',
                true,
                true,
                $licenseid,
                $courseid,
                (int)$alloc->id,
                get_string('alreadyenrolled', 'enrol_seatlicense')
            );
        }

        return self::execute_activation_confirmation($licenseid, $courseid, $userid);
    }

    /**
     * Dispatch bind operations by target entity.
     *
     * @param string $target Normalized target ('courses'|'users'|'cohorts').
     * @param int $licenseid License ID.
     * @param int[] $targetids Target IDs.
     * @param int $actorid Acting user ID.
     * @return array Synchronization summary payload.
     */
    private static function dispatch_bind(string $target, int $licenseid, array $targetids, int $actorid): array {
        return match ($target) {
            'courses' => license_binding_usecase::bind_courses($licenseid, $targetids),
            'users'   => license_binding_usecase::bind_users($licenseid, $targetids, $actorid),
            'cohorts' => license_binding_usecase::bind_cohorts($licenseid, $targetids, $actorid),
            default   => throw new \moodle_exception('error_invalidtarget', 'enrol_seatlicense'),
        };
    }

    /**
     * Dispatch unbind operations by target entity.
     *
     * @param string $target Normalized target ('courses'|'users'|'cohorts').
     * @param int $licenseid License ID.
     * @param int[] $targetids Target IDs.
     * @return array Synchronization summary payload.
     */
    private static function dispatch_unbind(string $target, int $licenseid, array $targetids): array {
        return match ($target) {
            'courses' => license_binding_usecase::unbind_courses($licenseid, $targetids),
            'users'   => license_binding_usecase::unbind_users($licenseid, $targetids),
            'cohorts' => license_binding_usecase::unbind_cohorts($licenseid, $targetids),
            default   => throw new \moodle_exception('error_invalidtarget', 'enrol_seatlicense'),
        };
    }

    /**
     * Format enriched SeatLicenseDetail object combining record attributes, binding counts, and seat metrics.
     *
     * @param \stdClass $license Base license record.
     * @param array $metrics Computed seat metrics from license_repository.
     * @param int $linkedcourses Linked courses count.
     * @param int $linkedusers Linked direct users count.
     * @param int $linkedcohorts Linked cohorts count.
     * @return \stdClass Enriched SeatLicenseDetail DTO.
     */
    private static function format_license_detail(
        \stdClass $license,
        array $metrics,
        int $linkedcourses,
        int $linkedusers,
        int $linkedcohorts
    ): \stdClass {
        return (object)[
            'id'                 => (int)$license->id,
            'name'               => (string)$license->name,
            'reference'          => $license->reference !== null ? (string)$license->reference : null,
            'licensetype'        => (int)$license->licensetype,
            'allocations'        => (int)$license->allocations,
            'validfrom'          => (int)$license->validfrom,
            'expiresafter'       => (int)$license->expiresafter,
            'validlengthdays'    => (int)$license->validlengthdays,
            'cutoffdate'         => (int)$license->cutoffdate,
            'status'             => (int)$license->status,
            'usermodified'       => (int)$license->usermodified,
            'timecreated'        => (int)$license->timecreated,
            'timemodified'       => (int)$license->timemodified,
            'linkedcoursescount' => $linkedcourses,
            'linkeduserscount'   => $linkedusers,
            'linkedcohortscount' => $linkedcohorts,
            'inuseseats'         => (int)$metrics['inuseseats'],
            'consumedseats'      => (int)$metrics['consumedseats'],
            'pendingusers'       => (int)$metrics['pendingusers'],
            'availableseats'     => (int)$metrics['availableseats'],
            'expiredseats'       => (int)$metrics['expiredseats'],
        ];
    }

    /**
     * Format a single pending course candidate into the public service contract array.
     *
     * @param \stdClass $candidate Candidate record from allocation_repository.
     * @param \core\context $systemcontext System context for string formatting.
     * @return array Structured pending course payload.
     */
    private static function format_pending_course_item(\stdClass $candidate, \core\context $systemcontext): array {
        $courseid = (int)$candidate->courseid;
        $coursecontext = \core\context\course::instance($courseid);
        $validuntil = (int)$candidate->validuntil;
        $allocsource = (string)$candidate->allocsource;
        $cohortname = $candidate->cohortname !== null
            ? format_string((string)$candidate->cohortname, true, ['context' => $systemcontext])
            : null;

        return [
            'allocid'          => (int)$candidate->allocid,
            'licenseid'        => (int)$candidate->licenseid,
            'licensename'      => format_string((string)$candidate->licensename, true, ['context' => $systemcontext]),
            'licensereference' => $candidate->licensereference !== null ? (string)$candidate->licensereference : null,
            'licensetype'      => (int)$candidate->licensetype,
            'courseid'         => $courseid,
            'coursefullname'   => format_string((string)$candidate->coursefullname, true, ['context' => $coursecontext]),
            'courseshortname'  => format_string((string)$candidate->courseshortname, true, ['context' => $coursecontext]),
            'courseurl'        => (new \moodle_url('/course/view.php', ['id' => $courseid]))->out(false),
            'enrolurl'         => (new \moodle_url('/enrol/index.php', ['id' => $courseid]))->out(false),
            'seatsremaining'   => (int)$candidate->seatsremaining,
            'hasexistingseat'  => (bool)$candidate->hasexistingseat,
            'validfrom'        => (int)$candidate->validfrom,
            'expiresafter'     => (int)$candidate->expiresafter,
            'validlengthdays'  => (int)$candidate->validlengthdays,
            'cutoffdate'       => (int)$candidate->cutoffdate,
            'validuntil'       => $validuntil,
            'validuntillabel'  => self::format_valid_until_label($validuntil),
            'allocsource'      => $allocsource,
            'cohortid'         => $candidate->cohortid !== null ? (int)$candidate->cohortid : null,
            'cohortname'       => $cohortname,
            'source'           => self::format_source_label($allocsource, $cohortname),
            'timeallocated'    => (int)$candidate->timeallocated,
        ];
    }

    /**
     * Format localized origin display label for a pending course allocation.
     *
     * @param string $allocsource Allocation source constant (user or cohort).
     * @param string|null $cohortname Formatted cohort name when cohort-sourced.
     * @return string Human-readable origin label.
     */
    private static function format_source_label(string $allocsource, ?string $cohortname): string {
        if ($allocsource === allocation_repository::SOURCE_USER) {
            return get_string('allocsource_user', 'enrol_seatlicense');
        }
        if ($cohortname !== null && $cohortname !== '') {
            return $cohortname;
        }
        return get_string('allocsource_cohort', 'enrol_seatlicense');
    }

    /**
     * Format localized validity deadline label for a pending course.
     *
     * @param int $validuntil Effective deadline timestamp (0 if unlimited).
     * @return string Localized validity label.
     */
    private static function format_valid_until_label(int $validuntil): string {
        if ($validuntil > 0) {
            return get_string('validuntillabel', 'enrol_seatlicense', userdate($validuntil));
        }
        return get_string('unlimitedvalidity', 'enrol_seatlicense');
    }

    /**
     * Validate that the target user exists and is not deleted or guest.
     *
     * @param int $userid User ID.
     * @return void
     */
    private static function require_valid_activation_user(int $userid): void {
        if ($userid <= 0 || isguestuser($userid)) {
            throw new \moodle_exception('error_usernotfound', 'enrol_seatlicense');
        }

        $user = \core_user::get_user($userid, 'id, deleted');
        if (!$user || !empty($user->deleted)) {
            throw new \moodle_exception('error_usernotfound', 'enrol_seatlicense');
        }
    }

    /**
     * Validate that both the target seat license and course exist.
     *
     * @param int $licenseid License ID.
     * @param int $courseid Course ID.
     * @return \stdClass License database record.
     */
    private static function require_valid_activation_license_and_course(int $licenseid, int $courseid): \stdClass {
        if ($licenseid <= 0) {
            throw new \moodle_exception('error_licensenotfound', 'enrol_seatlicense');
        }

        $license = license_repository::get_by_id($licenseid);
        if ($license === null) {
            throw new \moodle_exception('error_licensenotfound', 'enrol_seatlicense');
        }

        if ($courseid <= 0) {
            throw new \moodle_exception('error_coursenotfound', 'enrol_seatlicense');
        }

        try {
            get_course($courseid);
        } catch (\dml_missing_record_exception $e) {
            throw new \moodle_exception('error_coursenotfound', 'enrol_seatlicense');
        }

        return $license;
    }

    /**
     * Handle already-active, expired, or revoked existing allocation states before confirmation.
     *
     * @param \stdClass|null $alloc Existing allocation record or null.
     * @param \stdClass $license Parent license record.
     * @param int $userid User ID.
     * @param int $courseid Course ID.
     * @return array|null Idempotent already_enrolled payload if already active, null to continue activation.
     */
    private static function check_existing_allocation_state(
        ?\stdClass $alloc,
        \stdClass $license,
        int $userid,
        int $courseid
    ): ?array {
        if ($alloc === null) {
            return null;
        }

        if ($alloc->state === allocation_repository::STATE_IN_USE) {
            if (!allocation_repository::user_has_active_course_enrolment($userid, $courseid)) {
                throw new \moodle_exception('enrolnotpermitted', 'enrol_seatlicense');
            }
            return self::build_activation_result(
                'already_enrolled',
                true,
                true,
                (int)$license->id,
                $courseid,
                (int)$alloc->id,
                get_string('alreadyenrolled', 'enrol_seatlicense')
            );
        }

        if ($alloc->state === allocation_repository::STATE_EXPIRED) {
            throw new \moodle_exception('licenseexpired', 'enrol_seatlicense');
        }
        if ($alloc->state === allocation_repository::STATE_REVOKED) {
            throw new \moodle_exception('nolicenseassigned', 'enrol_seatlicense');
        }

        return null;
    }

    /**
     * Validate active license window and provision a pending allocation row when bound without one.
     *
     * @param \stdClass $license Parent license record.
     * @param int $userid User ID.
     * @param int $courseid Course ID.
     * @return \stdClass Provisioned pending allocation record.
     */
    private static function provision_missing_pending_allocation(
        \stdClass $license,
        int $userid,
        int $courseid
    ): \stdClass {
        self::assert_license_window_for_provisioning($license, time());

        $alloc = allocation_repository::ensure_pending_allocation_if_bound(
            (int)$license->id,
            $userid,
            $courseid
        );
        if ($alloc === null) {
            throw new \moodle_exception('nolicenseassigned', 'enrol_seatlicense');
        }

        return $alloc;
    }

    /**
     * Ensure a license is active and within its validity window before lazy allocation provisioning.
     *
     * @param \stdClass $license License record.
     * @param int $now Current Unix timestamp.
     * @return void
     */
    private static function assert_license_window_for_provisioning(\stdClass $license, int $now): void {
        if ((int)$license->status !== license_repository::STATUS_ACTIVE) {
            throw new \moodle_exception('licenseinactive', 'enrol_seatlicense');
        }
        if ((int)$license->validfrom > 0 && (int)$license->validfrom > $now) {
            throw new \moodle_exception('licensenotyetvalid', 'enrol_seatlicense');
        }
        if ((int)$license->expiresafter > 0 && (int)$license->expiresafter < $now) {
            throw new \moodle_exception('licenseexpired', 'enrol_seatlicense');
        }
        if ((int)$license->cutoffdate > 0 && (int)$license->cutoffdate < $now) {
            throw new \moodle_exception('licenseexpired', 'enrol_seatlicense');
        }
    }

    /**
     * Delegate confirmation to license_activation_usecase with race-safe idempotent recovery.
     *
     * @param int $licenseid License ID.
     * @param int $courseid Course ID.
     * @param int $userid User ID.
     * @return array Structured activation result payload.
     */
    private static function execute_activation_confirmation(int $licenseid, int $courseid, int $userid): array {
        try {
            $confirmed = license_activation_usecase::confirm_course_access($licenseid, $userid, $courseid);
        } catch (\moodle_exception $e) {
            $refreshed = allocation_repository::get_by_key($licenseid, $userid, $courseid);
            $alreadyactive = $refreshed !== null
                && $refreshed->state === allocation_repository::STATE_IN_USE
                && allocation_repository::user_has_active_course_enrolment($userid, $courseid);
            if ($alreadyactive) {
                return self::build_activation_result(
                    'already_enrolled',
                    true,
                    true,
                    $licenseid,
                    $courseid,
                    (int)$refreshed->id,
                    get_string('alreadyenrolled', 'enrol_seatlicense')
                );
            }
            throw $e;
        }

        return self::build_activation_result(
            'activated',
            true,
            false,
            $licenseid,
            $courseid,
            (int)$confirmed['allocid'],
            (string)$confirmed['message'],
            (int)$confirmed['availableseats']
        );
    }

    /**
     * Build structured course activation response array.
     *
     * @param string $status Outcome status ('activated'|'already_enrolled').
     * @param bool $enrolled Whether the user holds an active course enrolment.
     * @param bool $alreadyenrolled Whether the user was already enrolled prior to this call.
     * @param int $licenseid Seat license ID.
     * @param int $courseid Course ID.
     * @param int $allocid Allocation record ID.
     * @param string $message Localized user feedback message.
     * @param int|null $availableseats Remaining available seats or null to fetch current metrics.
     * @return array Structured activation result payload.
     */
    private static function build_activation_result(
        string $status,
        bool $enrolled,
        bool $alreadyenrolled,
        int $licenseid,
        int $courseid,
        int $allocid,
        string $message,
        ?int $availableseats = null
    ): array {
        if ($availableseats === null) {
            $metrics = license_repository::get_license_seat_metrics($licenseid);
            $availableseats = (int)$metrics['availableseats'];
        }

        return [
            'success'         => true,
            'status'          => $status,
            'enrolled'        => $enrolled,
            'alreadyenrolled' => $alreadyenrolled,
            'licenseid'       => $licenseid,
            'courseid'        => $courseid,
            'courseurl'       => (new \moodle_url('/course/view.php', ['id' => $courseid]))->out(false),
            'allocid'         => $allocid,
            'availableseats'  => $availableseats,
            'message'         => $message,
        ];
    }
}
