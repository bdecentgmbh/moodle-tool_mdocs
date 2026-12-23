<?php
// This file is part of Moodle - http://moodle.org/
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
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Unit tests for the access rules.
 *
 * @package    tool_mdocs
 * @copyright  2026 bdecent GmbH <info@bdecent.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace tool_mdocs;

/**
 * Tests for {@see \tool_mdocs\access::is_servable()}, the rule that decides
 * which files file.php hands out.
 *
 * @covers \tool_mdocs\access
 */
final class access_test extends \advanced_testcase {
    /**
     * Component-relative paths, and whether file.php may serve them.
     *
     * @return array<string, array{0: string, 1: bool}>
     */
    public static function is_servable_provider(): array {
        return [
            'image anywhere'                     => ['pix/icon.png', true],
            'upper-case extension'               => ['docs/img/a.SVG', true],
            'document in docs'                   => ['docs/data.csv', true],
            'document deep below docs'           => ['plugin/sub/docs/readme.txt', true],
            'upper-case docs folder'             => ['DOCS/readme.md', true],
            'upper-case document extension'      => ['docs/NOTES.TXT', true],
            'credentials file'                   => ['credentials.json', false],
            'composer manifest'                  => ['composer.json', false],
            'folder named like docs'             => ['mydocs/a.json', false],
            'file named like docs'               => ['docs.json', false],
            'a file called docs is not a folder' => ['docs', false],
            'hidden folder'                      => ['docs/.hidden/a.txt', false],
            'hidden folder with an image'        => ['.git/a.png', false],
            'dot file inside docs'               => ['docs/.secrets.txt', false],
            'unknown extension'                  => ['docs/run.php', false],
            'no extension'                       => ['docs/noextension', false],
            'empty path'                         => ['', false],
        ];
    }

    /**
     * Images serve from anywhere in the component; documents only from a
     * "docs" folder; a segment starting with a dot rules the path out.
     *
     * @dataProvider is_servable_provider
     * @param string $relpath the path relative to the component folder
     * @param bool $expected whether file.php may serve the path
     * @return void
     */
    public function test_is_servable(string $relpath, bool $expected): void {
        $this->resetAfterTest();

        $this->assertSame($expected, access::is_servable($relpath));
    }
}
