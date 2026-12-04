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
 * Renderable output class for the native seat license management dashboard.
 *
 * @package    enrol_seatlicense
 * @copyright  2026 Hector Teran
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace enrol_seatlicense\output;

/**
 * Prepares overview KPIs, filters, and license rows for Mustache rendering.
 *
 * @package    enrol_seatlicense
 * @copyright  2026 Hector Teran
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class manage_page implements \renderable, \templatable {
    /** @var int Standard license type identifier. */
    private const TYPE_STANDARD = 0;

    /** @var int Reusable license type identifier. */
    private const TYPE_REUSABLE = 1;

    /** @var int Disabled license status identifier. */
    private const STATUS_INACTIVE = 0;

    /** @var int Active license status identifier. */
    private const STATUS_ACTIVE = 1;

    /** @var array Overview payload from license_service::get_overview(). */
    private array $overview;

    /** @var array Linked courses indexed by license ID. */
    private array $linkedcourses;

    /** @var int Count of active licenses. */
    private int $activelicenses;

    /** @var array Current filter values (search, status, licensetype). */
    private array $filters;

    /** @var bool Whether the current user can create/edit/delete/bind licenses. */
    private bool $canmanage;

    /** @var \moodle_url|null Optional management console URL. */
    private ?\moodle_url $consoleurl;

    /**
     * Construct the manage page renderable.
     *
     * @param array $overview Overview payload returned by license_service::get_overview().
     * @param array $linkedcourses Map of licenseid => \stdClass[] linked course objects.
     * @param int $activelicenses Total count of active licenses.
     * @param array $filters Active filter values (search, status, licensetype).
     * @param bool $canmanage Whether user holds enrol/seatlicense:manage.
     * @param \moodle_url|null $consoleurl Console entry point URL when available.
     */
    public function __construct(
        array $overview,
        array $linkedcourses,
        int $activelicenses,
        array $filters,
        bool $canmanage,
        ?\moodle_url $consoleurl = null
    ) {
        $this->overview = $overview;
        $this->linkedcourses = $linkedcourses;
        $this->activelicenses = max(0, $activelicenses);
        $this->filters = $filters;
        $this->canmanage = $canmanage;
        $this->consoleurl = $consoleurl;
    }

    /**
     * Export template context for enrol_seatlicense/manage_page.
     *
     * @param \renderer_base $output Target Moodle renderer.
     * @return array Mustache template context.
     */
    #[\Override]
    public function export_for_template(\renderer_base $output): array {
        $context = \context_system::instance();
        $licenses = $this->export_licenses($context);

        return [
            'canmanage'   => $this->canmanage,
            'createurl'   => (new \moodle_url('/enrol/seatlicense/edit.php'))->out(false),
            'hasconsole'  => $this->consoleurl !== null,
            'consoleurl'  => $this->consoleurl !== null ? $this->consoleurl->out(false) : '',
            'kpis'        => $this->export_kpis(),
            'filters'     => $this->export_filters(),
            'haslicenses' => !empty($licenses),
            'licenses'    => $licenses,
            'totalcount'  => (int)($this->overview['total'] ?? 0),
        ];
    }

    /**
     * Build global KPI summary context including pending vs activated allocations.
     *
     * @return array KPI template context.
     */
    private function export_kpis(): array {
        $raw = $this->overview['kpis'] ?? [];
        $inuseseats = $this->kpi_int($raw, 'inuseseats');
        $pendingusers = $this->kpi_int($raw, 'pendingusers');

        return [
            'totallicenses'     => $this->kpi_int($raw, 'totallicenses'),
            'activelicenses'    => $this->activelicenses,
            'totalseats'        => $this->kpi_int($raw, 'totalseats'),
            'inuseseats'        => $inuseseats,
            'availableseats'    => $this->kpi_int($raw, 'availableseats'),
            'pendingusers'      => $pendingusers,
            'expiredseats'      => $this->kpi_int($raw, 'expiredseats'),
            'activationsummary' => get_string(
                'activationsummary',
                'enrol_seatlicense',
                (object)[
                    'pending'   => $pendingusers,
                    'activated' => $inuseseats,
                ]
            ),
        ];
    }

    /**
     * Read an integer KPI metric safely from the overview KPI map.
     *
     * @param array $raw Raw KPI array.
     * @param string $key Metric key.
     * @return int Integer metric value.
     */
    private function kpi_int(array $raw, string $key): int {
        if (!array_key_exists($key, $raw)) {
            return 0;
        }
        return (int)$raw[$key];
    }

    /**
     * Build filter form context and select options.
     *
     * @return array Filter form template context.
     */
    private function export_filters(): array {
        $manageurl = new \moodle_url('/enrol/seatlicense/manage.php');
        $search = isset($this->filters['search']) ? (string)$this->filters['search'] : '';
        $status = isset($this->filters['status']) ? (int)$this->filters['status'] : -1;
        $licensetype = isset($this->filters['licensetype']) ? (int)$this->filters['licensetype'] : -1;

        return [
            'actionurl'     => $manageurl->out(false),
            'reseturl'      => $manageurl->out(false),
            'searchvalue'   => $search,
            'statusoptions' => [
                [
                    'value'    => -1,
                    'label'    => get_string('filter_all', 'enrol_seatlicense'),
                    'selected' => $status === -1,
                ],
                [
                    'value'    => self::STATUS_ACTIVE,
                    'label'    => get_string('licensestatus_active', 'enrol_seatlicense'),
                    'selected' => $status === self::STATUS_ACTIVE,
                ],
                [
                    'value'    => self::STATUS_INACTIVE,
                    'label'    => get_string('licensestatus_inactive', 'enrol_seatlicense'),
                    'selected' => $status === self::STATUS_INACTIVE,
                ],
            ],
            'typeoptions'   => [
                [
                    'value'    => -1,
                    'label'    => get_string('filter_all', 'enrol_seatlicense'),
                    'selected' => $licensetype === -1,
                ],
                [
                    'value'    => self::TYPE_STANDARD,
                    'label'    => get_string('licensetype_standard', 'enrol_seatlicense'),
                    'selected' => $licensetype === self::TYPE_STANDARD,
                ],
                [
                    'value'    => self::TYPE_REUSABLE,
                    'label'    => get_string('licensetype_reusable', 'enrol_seatlicense'),
                    'selected' => $licensetype === self::TYPE_REUSABLE,
                ],
            ],
        ];
    }

    /**
     * Format all license inventory rows for template rendering.
     *
     * @param \context_system $context System context for string formatting.
     * @return array Formatted license rows.
     */
    private function export_licenses(\context_system $context): array {
        $items = $this->overview['items'] ?? [];
        $rows = [];
        foreach ($items as $item) {
            $rows[] = $this->format_license_row($item, $context);
        }
        return $rows;
    }

    /**
     * Format a single license row with seat quotas, pending/activated metrics, and direct course links.
     *
     * @param \stdClass $item License overview DTO.
     * @param \context_system $context System context.
     * @return array Template row context.
     */
    private function format_license_row(\stdClass $item, \context_system $context): array {
        $licenseid = (int)$item->id;
        $isreusable = (int)$item->licensetype === self::TYPE_REUSABLE;
        $isactive = (int)$item->status === self::STATUS_ACTIVE;
        $consumed = (int)$item->consumedseats;
        $inuse = (int)$item->inuseseats;
        $pending = (int)$item->pendingusers;
        $courses = $this->format_linked_courses($licenseid, $context);
        $reference = $item->reference !== null ? trim((string)$item->reference) : '';

        return [
            'id'                 => $licenseid,
            'name'               => format_string((string)$item->name, true, ['context' => $context]),
            'hasreference'       => $reference !== '',
            'reference'          => $reference,
            'isreusable'         => $isreusable,
            'typelabel'          => $isreusable
                ? get_string('licensetype_reusable', 'enrol_seatlicense')
                : get_string('licensetype_standard', 'enrol_seatlicense'),
            'isactive'           => $isactive,
            'statuslabel'        => $isactive
                ? get_string('licensestatus_active', 'enrol_seatlicense')
                : get_string('licensestatus_inactive', 'enrol_seatlicense'),
            'allocations'        => (int)$item->allocations,
            'consumedseats'      => $consumed,
            'inuseseats'         => $inuse,
            'availableseats'     => (int)$item->availableseats,
            'pendingusers'       => $pending,
            'pendingvsactivated' => get_string(
                'activationsummary',
                'enrol_seatlicense',
                (object)['pending' => $pending, 'activated' => $inuse]
            ),
            'validitytext'       => $this->format_validity($item),
            'hascourses'         => !empty($courses),
            'courses'            => $courses,
            'canmanage'          => $this->canmanage,
            'candelete'          => $this->canmanage && $consumed === 0 && $inuse === 0 && (int)$item->expiredseats === 0,
            'editurl'            => (new \moodle_url('/enrol/seatlicense/edit.php', ['id' => $licenseid]))->out(false),
            'assignurl'          => (new \moodle_url('/enrol/seatlicense/assign.php', ['id' => $licenseid]))->out(false),
            'deleteurl'          => (new \moodle_url(
                '/enrol/seatlicense/manage.php',
                ['action' => 'delete', 'id' => $licenseid]
            ))->out(false),
        ];
    }

    /**
     * Format linked courses and direct activation URLs (/course/view.php?id=X) for a license.
     *
     * @param int $licenseid License ID.
     * @param \context_system $context System context.
     * @return array Formatted course link contexts.
     */
    private function format_linked_courses(int $licenseid, \context_system $context): array {
        $courses = $this->linkedcourses[$licenseid] ?? [];
        $result = [];

        foreach ($courses as $course) {
            $courseid = (int)$course->courseid;
            $fullname = format_string((string)$course->fullname, true, ['context' => $context]);
            $result[] = [
                'courseid'        => $courseid,
                'fullname'        => $fullname,
                'activationurl'   => (new \moodle_url('/course/view.php', ['id' => $courseid]))->out(false),
                'activationlabel' => get_string('activatecourselink', 'enrol_seatlicense', $fullname),
            ];
        }

        return $result;
    }

    /**
     * Format human-readable validity window text for a license.
     *
     * @param \stdClass $item License overview DTO.
     * @return string Localized validity description.
     */
    private function format_validity(\stdClass $item): string {
        $dateformat = get_string('strftimedatefullshort', 'langconfig');
        $validfrom = (int)$item->validfrom;
        $endtimestamp = (int)$item->cutoffdate > 0 ? (int)$item->cutoffdate : (int)$item->expiresafter;

        if ($validfrom > 0 && $endtimestamp > 0) {
            return get_string('validfromlabel', 'enrol_seatlicense', userdate($validfrom, $dateformat))
                . ' - '
                . get_string('validuntillabel', 'enrol_seatlicense', userdate($endtimestamp, $dateformat));
        }
        if ($validfrom > 0) {
            return get_string('validfromlabel', 'enrol_seatlicense', userdate($validfrom, $dateformat));
        }
        if ($endtimestamp > 0) {
            return get_string('validuntillabel', 'enrol_seatlicense', userdate($endtimestamp, $dateformat));
        }

        return get_string('unlimitedvalidity', 'enrol_seatlicense');
    }
}
