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
 * Tests that the events of the activity map their ids when course logs are restored.
 *
 * @package    mod_playerwords
 * @category   test
 * @copyright  2026 Jean Lúcio
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_syllabus\event;

use advanced_testcase;

/**
 * Restoring course logs keeps the 'other' data of an event as it was unless the event declares how
 * to map it, and warns once per log record when an event leaves 'other' undeclared. The check is
 * end to end: a real event, a real backup with logs and a real restore into a second course.
 *
 * @package    mod_syllabus
 * @category   test
 * @copyright  2026 Jean Lúcio
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_syllabus\event\plan_changes_requested
 */
final class restore_mapping_test extends advanced_testcase {
    /**
     * The restored "changes requested" log points at the restored plan, keeps its reason and
     * raises no warning.
     *
     * @return void
     */
    public function test_restored_changes_requested_log_keeps_the_reason(): void {
        global $DB;

        $this->resetAfterTest();
        $this->preventResetByRollback();
        set_config('enabled_stores', 'logstore_standard', 'tool_log');
        set_config('buffersize', 0, 'logstore_standard');
        get_log_manager(true);
        $this->setAdminUser();

        // An activity in another course first, so that no restored id can equal the original one.
        $other = $this->getDataGenerator()->create_course();
        $this->getDataGenerator()->create_module('syllabus', ['course' => $other->id]);

        $course = $this->getDataGenerator()->create_course();
        $syllabus = $this->getDataGenerator()->create_module('syllabus', ['course' => $course->id]);
        // Log records whose user is not in the backup are skipped on restore.
        $teacher = $this->getDataGenerator()->create_and_enrol($course, 'editingteacher');

        $this->setUser($teacher);
        plan_changes_requested::create([
            'objectid' => $syllabus->id,
            'context' => \context_module::instance($syllabus->cmid),
            'other' => ['reason' => 'Please clarify the grading criteria.'],
        ])->trigger();
        $this->setAdminUser();

        $newcourse = $this->backup_with_logs_and_restore($course);
        $this->assertDebuggingNotCalled();

        $newsyllabus = $DB->get_record('syllabus', ['course' => $newcourse->id], '*', MUST_EXIST);
        $this->assertNotEquals($syllabus->id, $newsyllabus->id);

        $record = $DB->get_record('logstore_standard_log', [
            'eventname' => '\\mod_syllabus\\event\\plan_changes_requested',
            'courseid' => $newcourse->id,
        ], '*', MUST_EXIST);
        $this->assertEquals($newsyllabus->id, $record->objectid);
        $other = \logstore_standard\log\store::decode_other($record->other);
        $this->assertSame('Please clarify the grading criteria.', $other['reason']);
    }

    /**
     * Backs the course up with its users and logs and restores it into a new course.
     *
     * @param \stdClass $course Source course.
     * @return \stdClass The course the backup was restored into.
     */
    private function backup_with_logs_and_restore(\stdClass $course): \stdClass {
        global $CFG;
        require_once($CFG->dirroot . '/backup/util/includes/backup_includes.php');
        require_once($CFG->dirroot . '/backup/util/includes/restore_includes.php');

        $admin = get_admin();
        $bc = new \backup_controller(
            \backup::TYPE_1COURSE,
            $course->id,
            \backup::FORMAT_MOODLE,
            \backup::INTERACTIVE_NO,
            \backup::MODE_GENERAL,
            $admin->id
        );
        $bc->get_plan()->get_setting('logs')->set_value(true);
        $bc->execute_plan();
        $backupfile = $bc->get_results()['backup_destination'];
        $bc->destroy();

        $newcourse = $this->getDataGenerator()->create_course();
        $tempdir = \restore_controller::get_tempdir_name($newcourse->id, $admin->id);
        $backupfile->extract_to_pathname(
            get_file_packer('application/vnd.moodle.backup'),
            make_backup_temp_directory($tempdir)
        );
        $rc = new \restore_controller(
            $tempdir,
            $newcourse->id,
            \backup::INTERACTIVE_NO,
            \backup::MODE_GENERAL,
            $admin->id,
            \backup::TARGET_EXISTING_ADDING
        );
        $rc->execute_precheck();
        $rc->execute_plan();
        $rc->destroy();

        return $newcourse;
    }
}
