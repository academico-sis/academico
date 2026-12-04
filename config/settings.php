<?php

/*
 * Institution settings. These are defaults: the values saved in the Settings area
 * override them (see App\Services\Settings).
 */
return [
    'manager_email' => null,
    'courses_timezone' => 'UTC',
    'external_courses_enabled' => false,
    'teachers_can_edit_result' => false,
    'attendance_reports_enabled' => false,
    'teachers_can_view_calendars' => false,
    'members_enabled' => false,
];
