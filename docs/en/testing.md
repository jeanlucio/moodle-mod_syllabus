# 🧪 Automated Tests

Syllabus ships with a PHPUnit test suite covering the approval workflow, submission
completeness rules, web services, backup/restore, cross-instance isolation, Custom Fields
handling and the upgrade steps that seed/repair them, workflow events and notifications,
output rendering, and Privacy API compliance — plus a Behat suite proving the same workflow
end to end, across a real teacher, coordinator, tutor and student session. Every CI push runs
against the full matrix (Moodle 4.5 → 5.2, PHP 8.2 → 8.4, PostgreSQL & MariaDB).

### Behat (`tests/behat/mod_syllabus_workflow.feature`)

Three scenarios share a Background that takes a plan from draft through submitted to
approved, then verify what only a real, multi-user browser session can prove:

* a student reaches the approved plan on their own tab, with no tab bar at all;
* a tutor reaches it with a tab bar and opens directly on the Tutor plan tab;
* a structural edit after approval regresses the plan to submitted without hiding it from
  tutors and students, and with Unpublish still reachable — the plan's own status is never
  the same thing as "is this currently visible", and only a real page load through
  `view.php` as each role actually proves the two stay in sync.

### Activity Library Tests (`tests/lib_test.php`, `tests/mod_form_test.php`)

| Test file | Cases |
|-----------|------:|
| `lib_test.php` | 4 |
| `mod_form_test.php` | 1 |
| **Subtotal** | **5** |

### Custom Fields Handler Tests (`tests/customfield/`)

| Test file | Cases |
|-----------|------:|
| `syllabus_handler_base_test.php` | 10 |
| **Subtotal** | **10** |

### Workflow Event Tests (`tests/event/`)

| Test file | Cases |
|-----------|------:|
| `plan_changes_requested_test.php` | 3 |
| `plan_approved_test.php` | 2 |
| `plan_submitted_test.php` | 2 |
| **Subtotal** | **7** |

### Workflow & Business-Logic Tests (`tests/local/`)

| Test file | Cases |
|-----------|------:|
| `plan_state_manager_test.php` | 25 |
| `plan_completeness_checker_test.php` | 12 |
| `plan_snapshot_test.php` | 7 |
| `structural_change_detector_test.php` | 4 |
| `text_test.php` | 3 |
| **Subtotal** | **51** |

### Web Services Tests (`tests/external/`)

| Test file | Cases |
|-----------|------:|
| `save_week_test.php` | 9 |
| `save_review_note_test.php` | 7 |
| `review_plan_test.php` | 6 |
| `save_plan_details_test.php` | 6 |
| `save_customfield_value_test.php` | 5 |
| `save_final_assessment_test.php` | 4 |
| `unpublish_plan_test.php` | 4 |
| `save_activity_test.php` | 3 |
| `reset_field_description_test.php` | 3 |
| `submit_plan_test.php` | 3 |
| `delete_activity_test.php` | 2 |
| `delete_week_test.php` | 2 |
| **Subtotal** | **54** |

### Output, Observer, Task & Notification Tests (`tests/output/`, `tests/task/`, `tests/observer*.php`)

| Test file | Cases |
|-----------|------:|
| `output/tab_full_plan_test.php` | 12 |
| `task/send_workflow_notification_test.php` | 10 |
| `output/plan_read_export_test.php` | 8 |
| `observer_test.php` | 6 |
| `output/plan_reader_test.php` | 6 |
| `output/tab_visibility_test.php` | 5 |
| `observer_notifications_test.php` | 3 |
| `output/narrative_editor_test.php` | 3 |
| `output/plan_teacher_name_test.php` | 3 |
| `output/renderer_test.php` | 3 |
| `output/plan_programme_name_test.php` | 2 |
| **Subtotal** | **61** |

### Backup, Restore, Upgrade, Privacy & Security Tests

| Test file | Cases |
|-----------|------:|
| `privacy_provider_test.php` | 19 |
| `db_upgrade_test.php` | 10 |
| `backup_restore_test.php` | 7 |
| `cross_instance_security_test.php` | 2 |
| `db_uninstall_test.php` | 1 |
| **Subtotal** | **39** |

| **Grand Total** | **227** |

```bash
vendor/bin/phpunit --bootstrap lib/phpunit/bootstrap.php mod/syllabus
```

**Line coverage by class (PHPUnit + Xdebug, via the `moodle-coverage` tool):**

| Class | Line coverage |
|-------|:-------------:|
| `event\plan_approved` | 100% |
| `event\plan_changes_requested` | 100% |
| `event\plan_submitted` | 100% |
| `external\delete_activity` | 100% |
| `external\delete_week` | 100% |
| `external\reset_field_description` | 100% |
| `external\review_plan` | 100% |
| `external\save_activity` | 100% |
| `external\save_final_assessment` | 100% |
| `external\save_plan_details` | 100% |
| `external\save_review_note` | 100% |
| `external\save_week` | 100% |
| `external\submit_plan` | 100% |
| `external\unpublish_plan` | 100% |
| `local\customfield_seeder` | 100% |
| `local\help_text_builder` | 100% |
| `local\plan_completeness_checker` | 100% |
| `local\plan_snapshot` | 100% |
| `local\plan_state_manager` | 100% |
| `local\structural_change_detector` | 100% |
| `observer` | 100% |
| `output\narrative_editor` | 100% |
| `output\plan_programme_name` | 100% |
| `output\plan_read_export` | 100% |
| `output\plan_teacher_name` | 100% |
| `output\renderer` | 100% |
| `output\tab_full_plan` | 100% |
| `output\tab_student_plan` | 100% |
| `output\tab_tutor_plan` | 100% |
| `task\send_workflow_notification` | 100% |
| `external\save_customfield_value` | 98% |
| `customfield\syllabus_handler_base` | 97% |
| `output\plan_reader` | 97% |
| `privacy\provider` | 93% |
| `customfield\activity_handler` | 88% |
| `customfield\week_handler` | 80% |
| `customfield\plan_handler` | 75% |
| `customfield\help_handler` | 50% |
| **Overall** | **98%** |

> The handful of classes still below 100% cover genuine, narrow gaps that were reviewed
> individually and left untested as low-value, not overlooked — trivial `create()` wrappers
> on the four Custom Field handlers, one branch of `save_customfield_value::execute()`, a
> handful of early-return/`continue` guards in `privacy\provider` for a malformed or orphaned
> context, the zero-weeks branch of `plan_reader::weeks()`, the non-textarea skip in
> `export_editable_fields()`, and `help_handler::resolve_syllabus_id()` (the `help` area has no
> per-instance values, so that one-line method is never actually called).
