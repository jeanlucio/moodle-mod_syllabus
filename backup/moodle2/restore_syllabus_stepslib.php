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

use mod_syllabus\customfield\activity_handler;
use mod_syllabus\customfield\plan_handler;
use mod_syllabus\customfield\syllabus_handler_base;
use mod_syllabus\customfield\week_handler;
use mod_syllabus\local\plan_snapshot;

/**
 * Restore steps for mod_syllabus.
 *
 * @package    mod_syllabus
 * @copyright  2026 Jean Lúcio
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Define the complete syllabus structure for restore, including the three Custom Field areas.
 */
class restore_syllabus_activity_structure_step extends restore_activity_structure_step {
    /** @var string|null The backed-up reviewsnapshot, rewritten once every week and activity has its new id. */
    private ?string $reviewsnapshot = null;

    /**
     * Define the structure for the syllabus activity.
     *
     * @return array
     */
    protected function define_structure() {
        $paths = [];

        $paths[] = new restore_path_element('syllabus', '/activity/syllabus');
        $paths[] = new restore_path_element('syllabus_planfield', '/activity/syllabus/planfields/planfield');
        $paths[] = new restore_path_element(
            'syllabus_planreviewnote',
            '/activity/syllabus/planreviewnotes/planreviewnote'
        );
        $paths[] = new restore_path_element('syllabus_week', '/activity/syllabus/weeks/week');
        $paths[] = new restore_path_element(
            'syllabus_weekfield',
            '/activity/syllabus/weeks/week/weekfields/weekfield'
        );
        $paths[] = new restore_path_element(
            'syllabus_weekreviewnote',
            '/activity/syllabus/weeks/week/weekreviewnotes/weekreviewnote'
        );
        $paths[] = new restore_path_element(
            'syllabus_activity',
            '/activity/syllabus/weeks/week/syllabusactivities/syllabusactivity'
        );
        $paths[] = new restore_path_element(
            'syllabus_activityfield',
            '/activity/syllabus/weeks/week/syllabusactivities/syllabusactivity/activityfields/activityfield'
        );
        $paths[] = new restore_path_element(
            'syllabus_activityreviewnote',
            '/activity/syllabus/weeks/week/syllabusactivities/syllabusactivity/activityreviewnotes/activityreviewnote'
        );

        return $this->prepare_activity_structure($paths);
    }

    /**
     * Resolves a backed-up user id to its restored equivalent, or null if unmapped (no user
     * info in the backup, or the referenced user was not included/could not be matched).
     *
     * @param mixed $olduserid
     * @return int|null
     */
    private function map_user(mixed $olduserid): ?int {
        if (empty($olduserid)) {
            return null;
        }
        $newuserid = $this->get_mappingid('user', $olduserid);
        return $newuserid ?: null;
    }

    /**
     * Moves the plan's scheduled dates with the course start date, as core does with the dates of its own
     * activities. The workflow dates (submitted, reviewed, unpublished) stay: they record what happened.
     *
     * @param stdClass $data Row about to be inserted, changed in place.
     * @return void
     */
    private function shift_dates(stdClass $data): void {
        plan_snapshot::shift_dates($data, fn($date) => $this->apply_date_offset($date));
    }

    /**
     * Process the syllabus element.
     *
     * @param array $data
     * @return void
     */
    protected function process_syllabus($data) {
        global $DB;

        $data = (object) $data;
        $data->course = $this->get_courseid();
        $data->submittedby = $this->map_user($data->submittedby ?? null);
        $data->reviewedby = $this->map_user($data->reviewedby ?? null);
        $data->unpublishedby = $this->map_user($data->unpublishedby ?? null);

        $this->reviewsnapshot = $data->reviewsnapshot ?? null;
        $this->shift_dates($data);

        $newitemid = $DB->insert_record('syllabus', $data);
        $this->apply_activity_instance($newitemid);
    }

    /**
     * Process one plan-area Custom Field value.
     *
     * @param array $data
     * @return void
     */
    protected function process_syllabus_planfield($data) {
        $instanceid = $this->get_new_parentid('syllabus');
        $handler = plan_handler::create();
        $newdataid = $handler->restore_customfield_value($instanceid, $data, $this->task);
        if ($newdataid) {
            $handler->restore_define_structure($this, $newdataid, $data['id']);
        }
    }

    /**
     * Process one plan-area coordinator review note.
     *
     * @param array $data
     * @return void
     */
    protected function process_syllabus_planreviewnote($data) {
        $instanceid = $this->get_new_parentid('syllabus');
        $this->insert_review_note('plan', $instanceid, $data, plan_handler::create());
    }

    /**
     * Process the week element.
     *
     * @param array $data
     * @return void
     */
    protected function process_syllabus_week($data) {
        global $DB;

        $data = (object) $data;
        $oldid = $data->id;
        $data->syllabusid = $this->get_new_parentid('syllabus');

        $this->shift_dates($data);

        $newitemid = $DB->insert_record('syllabus_weeks', $data);

        // The itemname here must match the restore_path_element's own name registered in
        // define_structure() ('syllabus_week', singular) — not the table name — since that
        // is the key get_new_parentid() looks up for every descendant element (weekfield,
        // the activity rows within this week) to resolve their own parent id against.
        $this->set_mapping('syllabus_week', $oldid, $newitemid);
    }

    /**
     * Process one week-area Custom Field value.
     *
     * @param array $data
     * @return void
     */
    protected function process_syllabus_weekfield($data) {
        $instanceid = $this->get_new_parentid('syllabus_week');
        $handler = week_handler::create();
        $newdataid = $handler->restore_customfield_value($instanceid, $data, $this->task);
        if ($newdataid) {
            $handler->restore_define_structure($this, $newdataid, $data['id']);
        }
    }

    /**
     * Process one week-area coordinator review note.
     *
     * @param array $data
     * @return void
     */
    protected function process_syllabus_weekreviewnote($data) {
        $instanceid = $this->get_new_parentid('syllabus_week');
        $this->insert_review_note('week', $instanceid, $data, week_handler::create());
    }

    /**
     * Process the activity element.
     *
     * @param array $data
     * @return void
     */
    protected function process_syllabus_activity($data) {
        global $DB;

        $data = (object) $data;
        $oldid = $data->id;
        $data->weekid = $this->get_new_parentid('syllabus_week');

        $this->shift_dates($data);

        $newitemid = $DB->insert_record('syllabus_activities', $data);
        $this->set_mapping('syllabus_activity', $oldid, $newitemid);
    }

    /**
     * Process one activity-area Custom Field value.
     *
     * @param array $data
     * @return void
     */
    protected function process_syllabus_activityfield($data) {
        $instanceid = $this->get_new_parentid('syllabus_activity');
        $handler = activity_handler::create();
        $newdataid = $handler->restore_customfield_value($instanceid, $data, $this->task);
        if ($newdataid) {
            $handler->restore_define_structure($this, $newdataid, $data['id']);
        }
    }

    /**
     * Process one activity-area coordinator review note.
     *
     * @param array $data
     * @return void
     */
    protected function process_syllabus_activityreviewnote($data) {
        $instanceid = $this->get_new_parentid('syllabus_activity');
        $this->insert_review_note('activity', $instanceid, $data, activity_handler::create());
    }

    /**
     * Shared insert logic for the three review-note element processors above. The field is
     * resolved locally by shortname (see resolve_fieldid_by_shortname()'s own docblock for
     * why), and the note is silently dropped if no matching field exists here — the field was
     * removed via managefields.php on this site since the backup was taken, so there is nothing
     * sensible left to attach the note to.
     *
     * @param string $area One of 'plan', 'week', 'activity'.
     * @param int $instanceid The already-remapped (new) instanceid this note is attached to.
     * @param array $data Backed-up row: shortname, note, reviewerid, timecreated, timemodified.
     * @param syllabus_handler_base $handler The area's own Custom Field handler.
     * @return void
     */
    private function insert_review_note(string $area, int $instanceid, array $data, syllabus_handler_base $handler): void {
        global $DB;

        $fieldid = $handler->resolve_fieldid_by_shortname($instanceid, $data['shortname']);
        if ($fieldid === null) {
            return;
        }

        $newitemid = $DB->insert_record('syllabus_review_notes', (object) [
            'syllabusid'   => $this->get_new_parentid('syllabus'),
            'area'         => $area,
            'instanceid'   => $instanceid,
            'fieldid'      => $fieldid,
            'note'         => $data['note'],
            'reviewerid'   => $this->map_user($data['reviewerid'] ?? null),
            'timecreated'  => $data['timecreated'],
            'timemodified' => $data['timemodified'],
        ]);
        // Registered so the activity task can decode the links in the note.
        $this->set_mapping('syllabus_review_note', (int) $data['id'], $newitemid);
    }

    /**
     * Actions to run after restoring all elements.
     *
     * @return void
     */
    protected function after_execute() {
        global $DB;

        $this->add_related_files('mod_syllabus', 'intro', null);

        $snapshot = json_decode((string) $this->reviewsnapshot, true);
        if (!is_array($snapshot)) {
            return;
        }
        $snapshot = plan_snapshot::relocate(
            $snapshot,
            fn($date) => $this->apply_date_offset($date),
            fn(int $oldid): int => (int) $this->get_mappingid('syllabus_week', $oldid),
            fn(int $oldid): int => (int) $this->get_mappingid('syllabus_activity', $oldid)
        );
        $DB->set_field('syllabus', 'reviewsnapshot', json_encode($snapshot), ['id' => $this->task->get_activityid()]);
    }
}
