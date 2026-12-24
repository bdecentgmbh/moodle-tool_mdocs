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
 * Unit tests for the contextual document reader external function.
 *
 * @package    tool_mdocs
 * @copyright  2026 bdecent GmbH <info@bdecent.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace tool_mdocs\external;

use tool_mdocs\page_manager;

/**
 * Tests for {@see \tool_mdocs\external\get_contextual_doc}.
 *
 * @covers \tool_mdocs\external\get_contextual_doc
 */
final class get_contextual_doc_test extends \advanced_testcase {
    /**
     * Build a form-shaped data object for a page.
     *
     * @param string $title the page title
     * @param string $content the Markdown body
     * @param int $visible 1 publishes the page, 0 keeps it a draft
     * @return \stdClass
     */
    protected function page_data(string $title, string $content, int $visible): \stdClass {
        return (object) [
            'id' => 0,
            'title' => $title,
            'content' => $content,
            'contentformat' => FORMAT_MARKDOWN,
            'component' => '',
            'visible' => $visible,
        ];
    }

    /**
     * Create a published page, a course and an editing teacher enrolled in it.
     *
     * @return array{0: \stdClass, 1: \stdClass, 2: int} the course, the teacher and the page id
     */
    protected function create_published_page_with_teacher(): array {
        $this->setAdminUser();

        $course = $this->getDataGenerator()->create_course();
        $pageid = (new page_manager())->save_page($this->page_data(
            'Course welcome',
            "# Course welcome\n\nThis course explains everything about grading.\n",
            1
        ));
        $teacher = $this->getDataGenerator()->create_and_enrol($course, 'editingteacher');

        return [$course, $teacher, $pageid];
    }

    /**
     * Read a page through the external function, cleaned like a web service response.
     *
     * @param int $pageid the authored page id
     * @param int $contextid the context the reader stands in
     * @return array the cleaned return value
     */
    protected function read_page(int $pageid, int $contextid): array {
        $result = get_contextual_doc::execute('page', (string) $pageid, $contextid);
        return \core_external\external_api::clean_returnvalue(get_contextual_doc::execute_returns(), $result);
    }

    /**
     * An editing teacher reads a published page while standing in their own course.
     *
     * @return void
     */
    public function test_editing_teacher_reads_a_published_page(): void {
        $this->resetAfterTest();
        [$course, $teacher, $pageid] = $this->create_published_page_with_teacher();
        $this->setUser($teacher);

        $result = $this->read_page($pageid, \context_course::instance($course->id)->id);

        $this->assertSame('Course welcome', $result['title']);
        $this->assertStringContainsString('explains everything about grading', $result['html']);
    }

    /**
     * The capability lives in the course, so the system context is refused for the same teacher.
     *
     * @return void
     */
    public function test_system_context_is_refused_for_a_course_level_teacher(): void {
        $this->resetAfterTest();
        [$course, $teacher, $pageid] = $this->create_published_page_with_teacher();
        $this->setUser($teacher);

        $this->expectException(\required_capability_exception::class);
        $this->read_page($pageid, \context_system::instance()->id);
    }

    /**
     * A student never holds the contextual capability, even inside their own course.
     *
     * @return void
     */
    public function test_student_cannot_read_a_published_page(): void {
        $this->resetAfterTest();
        $this->setAdminUser();

        $course = $this->getDataGenerator()->create_course();
        $pageid = (new page_manager())->save_page($this->page_data('Course welcome', '# Course welcome', 1));
        $student = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $this->setUser($student);

        $this->expectException(\required_capability_exception::class);
        $this->read_page($pageid, \context_course::instance($course->id)->id);
    }

    /**
     * A draft page throws instead of confirming that it exists.
     *
     * @return void
     */
    public function test_draft_page_throws_for_an_editing_teacher(): void {
        $this->resetAfterTest();
        $this->setAdminUser();

        $course = $this->getDataGenerator()->create_course();
        $pageid = (new page_manager())->save_page($this->page_data('Half written', '# Still being written', 0));
        $teacher = $this->getDataGenerator()->create_and_enrol($course, 'editingteacher');
        $this->setUser($teacher);

        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('documentnotfound', 'tool_mdocs'));
        $this->read_page($pageid, \context_course::instance($course->id)->id);
    }

    /**
     * An unknown page id throws in the same way as a draft.
     *
     * @return void
     */
    public function test_unknown_page_id_throws(): void {
        $this->resetAfterTest();
        [$course, $teacher] = $this->create_published_page_with_teacher();
        $this->setUser($teacher);

        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('documentnotfound', 'tool_mdocs'));
        $this->read_page(999999, \context_course::instance($course->id)->id);
    }
}
