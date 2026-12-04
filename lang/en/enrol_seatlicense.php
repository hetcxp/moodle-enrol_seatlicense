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
 * Strings for component 'enrol_seatlicense', language 'en'.
 *
 * @package    enrol_seatlicense
 * @copyright  2026 Hector Teran
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['actionsmenu'] = 'Actions';
$string['activatecourselink'] = 'Open activation page: {$a}';
$string['activationfailed'] = 'Unable to activate seat license for this course.';
$string['activationsummary'] = 'Pending: {$a->pending} | Activated: {$a->activated}';
$string['allocationslist'] = 'Seat allocations';
$string['allocsource_cohort'] = 'Cohort';
$string['allocsource_user'] = 'Direct user';
$string['alreadyenrolled'] = 'You are already enrolled in this course.';
$string['assignbindings'] = 'Assign courses, users, and cohorts';
$string['backtomanage'] = 'Back to seat licenses';
$string['bindingsupdated'] = 'License bindings synchronized successfully.';
$string['cannotrevokestandardinuse'] = 'Active seats on a standard license cannot be revoked.';
$string['col_actions'] = 'Actions';
$string['col_course'] = 'Course';
$string['col_courses'] = 'Linked courses & activation links';
$string['col_name'] = 'Name';
$string['col_pendingvsactivated'] = 'Allocations (pending / activated)';
$string['col_reference'] = 'Reference';
$string['col_seats'] = 'Seats (used / total)';
$string['col_source'] = 'Source';
$string['col_state'] = 'State';
$string['col_status'] = 'Status';
$string['col_type'] = 'Type';
$string['col_user'] = 'User';
$string['col_validity'] = 'Validity window';
$string['confirmdeletelicense'] = 'Are you sure you want to delete the seat license "{$a}"?';
$string['confirmrevokeseat'] = 'Revoke this active seat?';
$string['confirmuse_button'] = 'Use Seat License and Enrol';
$string['confirmuse_desc'] = 'You have an eligible seat license assigned for this course. Confirm to activate your access. Only one seat per license is consumed across all courses linked to the same license.';
$string['confirmuse_existingseat'] = 'You already hold an active seat on this license; confirming this course consumes no additional seats.';
$string['confirmuse_licensename'] = 'License: {$a}';
$string['confirmuse_reusableinfo'] = 'Reusable license: seat access can be released if revoked or expired.';
$string['confirmuse_title'] = 'Activate Course Access with Seat License';
$string['confirmuse_validuntil'] = 'Valid until: {$a}';
$string['createlicense'] = 'Create seat license';
$string['defaultrole'] = 'Default role assignment';
$string['defaultrole_desc'] = 'Role assigned to learners when they confirm and activate a seat license in a course.';
$string['deletelicense'] = 'Delete seat license';
$string['directactivationlinks'] = 'Direct course activation links';
$string['editlicense'] = 'Edit seat license';
$string['enrolnotpermitted'] = 'You are not permitted to enrol using a seat license in this course.';
$string['error_cohortnotfound'] = 'Cohort not found.';
$string['error_coursenotfound'] = 'Course not found.';
$string['error_duplicatereference'] = 'A seat license with this reference already exists.';
$string['error_invalidaction'] = 'Invalid seat license action.';
$string['error_invalidallocations'] = 'Total seat allocations cannot be negative or lower than currently consumed seats.';
$string['error_invaliddatewindow'] = 'The license validity window dates are invalid.';
$string['error_invalidlicensetype'] = 'Invalid seat license type.';
$string['error_invalidtarget'] = 'Invalid binding target.';
$string['error_licensenotfound'] = 'Seat license not found.';
$string['error_positiveint'] = 'Must be a non-negative integer.';
$string['error_required'] = 'This field is required.';
$string['error_seatnotfound'] = 'Seat allocation not found.';
$string['error_seatnotrevokable'] = 'Only active seats on reusable licenses can be revoked to release a seat.';
$string['error_usernotfound'] = 'User not found.';
$string['expirynotify'] = 'Expiration behaviour';
$string['expirynotify_desc'] = 'When a seat expires, enrolments are suspended non-destructively to preserve grades and completion data.';
$string['field_allocations'] = 'Total seats';
$string['field_cohorts'] = 'Cohorts';
$string['field_courses'] = 'Linked courses';
$string['field_licensetype'] = 'License type';
$string['field_name'] = 'License name';
$string['field_notes'] = 'Notes';
$string['field_reference'] = 'Reference code';
$string['field_status'] = 'Status';
$string['field_users'] = 'Direct users';
$string['field_validfrom'] = 'Valid from';
$string['field_validuntil'] = 'Valid until';
$string['filter_all'] = 'All';
$string['filter_apply'] = 'Filter';
$string['filter_reset'] = 'Reset';
$string['filter_search'] = 'Search by name or reference';
$string['filter_status'] = 'Status';
$string['filter_type'] = 'Type';
$string['licensecreated'] = 'Seat license created successfully.';
$string['licensedeleted'] = 'Seat license deleted successfully.';
$string['licenseexpired'] = 'This seat license has expired and can no longer be activated.';
$string['licenseinactive'] = 'This seat license is currently inactive.';
$string['licenseinuse'] = 'This seat license cannot be deleted because seats have already been consumed or are currently in use.';
$string['licensenotyetvalid'] = 'This seat license is not valid yet.';
$string['licensestatus_active'] = 'Active';
$string['licensestatus_inactive'] = 'Inactive';
$string['licensetype_reusable'] = 'Reusable';
$string['licensetype_standard'] = 'Standard';
$string['licenseupdated'] = 'Seat license updated successfully.';
$string['managelicenses'] = 'Manage seat licenses';
$string['managelicenses_desc'] = 'Create, edit, bind, and monitor seat licenses natively in Moodle.';
$string['noallocations'] = 'No seat allocations recorded for this license.';
$string['nocourseslinked'] = 'No courses linked';
$string['nolicenseassigned'] = 'You do not have a seat license assigned for this course.';
$string['nolicensesfound'] = 'No seat licenses found.';
$string['nopendingcourses'] = 'You have no pending courses available for seat license activation.';
$string['noseatsavailable'] = 'There are no seats available in this license.';
$string['openconsole'] = 'Open Management Console';
$string['openconsole_desc'] = 'Advanced management UI is available in Tool Management Console.';
$string['pendingcourses'] = 'Pending seat license courses';
$string['pluginname'] = 'Seat License';
$string['pluginname_desc'] = 'Manages seat-based course access via user or cohort license bindings with explicit student confirmation per course.';
$string['privacy:metadata:enrol_seatlicense_alloc'] = 'Stores per-course seat allocation and activation state for each user.';
$string['privacy:metadata:enrol_seatlicense_alloc:allocsource'] = 'The source of the allocation (direct user or cohort).';
$string['privacy:metadata:enrol_seatlicense_alloc:cohortid'] = 'The ID of the cohort through which the allocation was granted, if applicable.';
$string['privacy:metadata:enrol_seatlicense_alloc:courseid'] = 'The ID of the course associated with the allocation.';
$string['privacy:metadata:enrol_seatlicense_alloc:licenseid'] = 'The ID of the seat license.';
$string['privacy:metadata:enrol_seatlicense_alloc:state'] = 'The current lifecycle state of the course allocation (allocated, in_use, expired, or revoked).';
$string['privacy:metadata:enrol_seatlicense_alloc:timeallocated'] = 'The time when the allocation became eligible for the user.';
$string['privacy:metadata:enrol_seatlicense_alloc:timeended'] = 'The time when the seat allocation expired or was revoked.';
$string['privacy:metadata:enrol_seatlicense_alloc:timeexpires'] = 'The time when the seat access is scheduled to expire.';
$string['privacy:metadata:enrol_seatlicense_alloc:timemodified'] = 'The time when the allocation record was last updated.';
$string['privacy:metadata:enrol_seatlicense_alloc:timestarted'] = 'The time when the user confirmed and started using the seat in the course.';
$string['privacy:metadata:enrol_seatlicense_alloc:userenrolmentid'] = 'The ID of the resulting Moodle user enrolment record once confirmed.';
$string['privacy:metadata:enrol_seatlicense_alloc:userid'] = 'The ID of the user holding or eligible for the seat.';
$string['privacy:metadata:enrol_seatlicense_user'] = 'Stores direct user assignments to seat licenses.';
$string['privacy:metadata:enrol_seatlicense_user:allocatedby'] = 'The ID of the administrator who assigned the user to the license.';
$string['privacy:metadata:enrol_seatlicense_user:licenseid'] = 'The ID of the seat license assigned to the user.';
$string['privacy:metadata:enrol_seatlicense_user:timecreated'] = 'The time when the direct license binding was created.';
$string['privacy:metadata:enrol_seatlicense_user:userid'] = 'The ID of the user assigned to the seat license.';
$string['privacy:path:allocations'] = 'Seat license course allocations';
$string['privacy:path:userbindings'] = 'Seat license user bindings';
$string['revokeseat'] = 'Revoke seat';
$string['savebindings'] = 'Save bindings';
$string['seatconfirmed'] = 'Your seat license has been activated for this course.';
$string['seatlicense:config'] = 'Configure seat license enrolment instances and definitions';
$string['seatlicense:manage'] = 'Manage seat license user enrolments';
$string['seatlicense:unenrol'] = 'Unenrol users and revoke seat license allocations';
$string['seatlicense:viewreports'] = 'View seat license inventory and usage reports';
$string['seatrevoked'] = 'Seat allocation revoked successfully.';
$string['state_allocated'] = 'Pending confirmation';
$string['state_expired'] = 'Expired';
$string['state_in_use'] = 'In use';
$string['state_revoked'] = 'Revoked';
$string['status'] = 'Allow seat license enrolments';
$string['status_desc'] = 'Allow users with an assigned seat license to confirm and activate enrolment in linked courses.';
$string['summary_activatedallocations'] = 'Activated allocations';
$string['summary_activelicenses'] = 'Active licenses';
$string['summary_availableseats'] = 'Available seats';
$string['summary_pendingallocations'] = 'Pending confirmations';
$string['summary_totallicenses'] = 'Total licenses';
$string['summary_totalseats'] = 'Total seats';
$string['summary_usedseats'] = 'Activated seats';
$string['syncexpirationstask'] = 'Synchronize seat license expirations';
$string['unlimitedvalidity'] = 'No expiration';
$string['validfromlabel'] = 'From {$a}';
$string['validuntillabel'] = 'Until {$a}';
