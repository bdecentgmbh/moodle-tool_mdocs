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
 * Unit tests for the documentation search external function.
 *
 * @package    tool_mdocs
 * @copyright  2026 bdecent GmbH <info@bdecent.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace tool_mdocs\external;

use tool_mdocs\index_manager;
use tool_mdocs\page_manager;

/**
 * Tests for {@see \tool_mdocs\external\search_docs}.
 *
 * @covers \tool_mdocs\external\search_docs
 */
final class search_docs_test extends \advanced_testcase {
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
     * Insert a document row directly into the catalogue.
     *
     * @param string $docid stable document id
     * @param string $component frankenstyle component
     * @param string $title document title
     * @param string $content plain-text body
     * @return void
     */
    protected function insert(string $docid, string $component, string $title, string $content): void {
        global $DB;
        $DB->insert_record(index_manager::TABLE, (object) [
            'docid'        => $docid,
            'component'    => $component,
            'plugintype'   => 'mod',
            'relpath'      => 'readme.md',
            'basename'     => 'readme.md',
            'title'        => $title,
            'content'      => $content,
            'sortorder'    => 0,
            'filesize'     => 0,
            'timemodified' => 0,
            'timecreated'  => 0,
        ]);
    }

    /**
     * Run a search and clean the results like a web service response would.
     *
     * @param string $query the search text
     * @return array[] the cleaned result rows
     */
    protected function search(string $query): array {
        $result = search_docs::execute($query);
        return \core_external\external_api::clean_returnvalue(search_docs::execute_returns(), $result)['results'];
    }

    /**
     * Keep only the result rows coming from one source.
     *
     * @param array[] $rows the cleaned result rows
     * @param string $source 'file' or 'page'
     * @return array[] the matching rows
     */
    protected function rows_from(array $rows, string $source): array {
        return array_values(array_filter($rows, static fn(array $row): bool => $row['source'] === $source));
    }

    /**
     * A manager finds a published page through a word in its body, marked as a page.
     *
     * @return void
     */
    public function test_manager_finds_a_published_page_by_its_content(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();

        (new page_manager())->save_page($this->page_data(
            'Zebra care',
            "# Zebra care\n\nZebras thrive on thistles.\n",
            1
        ));

        $manager = $this->getDataGenerator()->create_user();
        $managerroleid = $DB->get_field('role', 'id', ['shortname' => 'manager']);
        $this->getDataGenerator()->role_assign($managerroleid, $manager->id);
        $this->setUser($manager);

        $pages = $this->rows_from($this->search('thistles'), 'page');

        $this->assertCount(1, $pages);
        $this->assertSame('Zebra care', $pages[0]['title']);
    }

    /**
     * A file document inserted into the index table is found with its docid and component.
     *
     * @return void
     */
    public function test_file_documents_are_found_with_docid_and_component(): void {
        $this->resetAfterTest();
        $this->setAdminUser();

        // The stable document id is alphanumeric, like the sha1 ids discovery produces.
        $this->insert('a1', 'mod_zebra', 'Zebra readme', 'Zebras thrive on thistles.');

        $files = $this->rows_from($this->search('thistles'), 'file');

        $this->assertCount(1, $files);
        $this->assertSame('a1', $files[0]['docid']);
        $this->assertSame('mod_zebra', $files[0]['component']);
    }

    /**
     * Draft pages stay hidden from readers who may not manage pages; an admin sees them.
     *
     * @return void
     */
    public function test_draft_pages_need_the_managepages_capability(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();

        (new page_manager())->save_page($this->page_data(
            'Staging notes',
            "# Staging notes\n\nThe staging server hides behind secretword.\n",
            0
        ));

        // A manager may read everything, so prohibiting page management models a reader
        // who holds tool/mdocs:view but not tool/mdocs:managepages. An explicit prohibition
        // outranks the archetype allowance, so the draft stays out of their results.
        $reader = $this->getDataGenerator()->create_user();
        $managerroleid = $DB->get_field('role', 'id', ['shortname' => 'manager']);
        $this->getDataGenerator()->role_assign($managerroleid, $reader->id);
        assign_capability('tool/mdocs:managepages', CAP_PROHIBIT, $managerroleid, \context_system::instance()->id, true);

        $this->setUser($reader);
        $this->assertCount(0, $this->rows_from($this->search('secretword'), 'page'));

        $this->setAdminUser();
        $adminpages = $this->rows_from($this->search('secretword'), 'page');

        $this->assertCount(1, $adminpages);
        $this->assertSame('Staging notes', $adminpages[0]['title']);
    }

    /**
     * A user without any role cannot search the documentation at all.
     *
     * @return void
     */
    public function test_search_without_any_role_is_refused(): void {
        $this->resetAfterTest();
        $this->setUser($this->getDataGenerator()->create_user());

        $this->expectException(\required_capability_exception::class);
        $this->search('anything');
    }
}
