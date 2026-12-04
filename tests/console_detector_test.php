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
 * Unit tests for enrol_seatlicense\local\integration\console_detector.
 *
 * @package    enrol_seatlicense
 * @category   test
 * @copyright  2026 Hector Teran
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace enrol_seatlicense;

use enrol_seatlicense\local\integration\console_detector;
use PHPUnit\Framework\Attributes\CoversClass;

defined('MOODLE_INTERNAL') || die();

/**
 * Behavioral and contract tests for soft detection of tool_management_console.
 *
 * @package    enrol_seatlicense
 * @category   test
 * @copyright  2026 Hector Teran
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(console_detector::class)]
final class console_detector_test extends \advanced_testcase {
    /**
     * Restore default directory detection after each test.
     *
     * @return void
     */
    protected function tearDown(): void {
        console_detector::set_directory_resolver(null);
        parent::tearDown();
    }

    /**
     * Verify default detection aligns with core_component::get_plugin_directory().
     *
     * @return void
     */
    public function test_default_detection_matches_core_component(): void {
        $this->resetAfterTest(true);

        $directory = \core_component::get_plugin_directory('tool', 'management_console');
        $expected = is_string($directory) && $directory !== '' && is_dir($directory);

        $available = console_detector::is_console_available();
        $this->assertIsBool($available);
        $this->assertSame($expected, $available);

        $url = console_detector::get_console_url();
        if ($available) {
            $this->assertInstanceOf(\moodle_url::class, $url);
            $this->assertSame(console_detector::CONSOLE_ENTRYPOINT, $url->out_as_local_url(false));
        } else {
            $this->assertNull($url);
        }
    }

    /**
     * Verify available state when a non-empty plugin directory exists.
     *
     * @return void
     */
    public function test_console_available_returns_true_and_moodle_url(): void {
        $this->resetAfterTest(true);

        $tempdir = make_request_directory();
        file_put_contents($tempdir . '/version.php', "<?php\n");

        console_detector::set_directory_resolver(static fn(): string => $tempdir);

        $this->assertTrue(console_detector::is_console_available());
        $url = console_detector::get_console_url();
        $this->assertInstanceOf(\moodle_url::class, $url);
        $this->assertSame('/admin/tool/management_console/index.php', $url->out_as_local_url(false));
    }

    /**
     * Verify unavailable states for null, empty string, missing path, and empty directory.
     *
     * @return void
     */
    public function test_console_unavailable_returns_false_and_null_url(): void {
        $this->resetAfterTest(true);

        $emptydir = make_request_directory();
        $candidates = [
            null,
            '',
            '   ',
            $emptydir,
            $emptydir . '/nonexistent_plugin_dir',
        ];

        foreach ($candidates as $candidate) {
            console_detector::set_directory_resolver(static fn(): ?string => $candidate);
            $this->assertFalse(console_detector::is_console_available());
            $this->assertNull(console_detector::get_console_url());
        }
    }
}
