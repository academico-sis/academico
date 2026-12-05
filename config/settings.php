<?php

/*
 * Institution settings. These are defaults: the values saved in the Settings area
 * override them (see App\Services\Settings).
 */
return [
    'manager_email' => null,
    'courses_timezone' => 'UTC',
    'external_courses_enabled' => false,
    'attendance_reports_enabled' => false,
    /*
     * Whether enrollments can be deleted for good. When they cannot, enrollments are kept with another status.
     */
    'enrollments_can_be_deleted' => true,
];
