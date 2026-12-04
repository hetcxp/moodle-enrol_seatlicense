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
 * Soft integration detector for optional tool_management_console presence.
 *
 * @package    enrol_seatlicense
 * @copyright  2026 Hector Teran
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace enrol_seatlicense\local\integration;

/**
 * Detects whether tool_management_console is installed without introducing hard dependencies.
 *
 * @package    enrol_seatlicense
 * @copyright  2026 Hector Teran
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class console_detector {
    /** @var string Entry point path for tool_management_console. */
    public const CONSOLE_ENTRYPOINT = '/admin/tool/management_console/index.php';

    /** @var callable|null Optional directory resolver override for isolated unit tests. */
    private static $directoryresolver = null;

    /**
     * Check whether tool_management_console is installed in the Moodle codebase.
     *
     * @return bool True when the plugin directory exists and is non-empty.
     */
    public static function is_console_available(): bool {
        $directory = self::$directoryresolver !== null
            ? (self::$directoryresolver)()
            : \core_component::get_plugin_directory('tool', 'management_console');

        return self::is_valid_plugin_directory($directory);
    }

    /**
     * Get the URL to the management console entry point when available.
     *
     * @return \moodle_url|null Console URL if installed, or null otherwise.
     */
    public static function get_console_url(): ?\moodle_url {
        if (!self::is_console_available()) {
            return null;
        }

        return new \moodle_url(self::CONSOLE_ENTRYPOINT);
    }

    /**
     * Override the directory resolver for unit tests without mutating Moodle core state.
     *
     * @param callable|null $resolver Callable returning ?string, or null to restore default detection.
     * @return void
     */
    public static function set_directory_resolver(?callable $resolver): void {
        self::$directoryresolver = $resolver;
    }

    /**
     * Validate that a plugin directory path exists, is readable, and contains files.
     *
     * @param mixed $directory Candidate directory path.
     * @return bool True when directory exists and is non-empty.
     */
    private static function is_valid_plugin_directory($directory): bool {
        if (!is_string($directory) || trim($directory) === '' || !is_dir($directory) || !is_readable($directory)) {
            return false;
        }

        $iterator = new \FilesystemIterator($directory, \FilesystemIterator::SKIP_DOTS);
        return $iterator->valid();
    }
}
