<?php

/**
 * Canonical Nigerian university structure used to seed faculties,
 * SIWES-relevant departments and their programmes.
 *
 * Department short-codes follow the usual Nigerian transcript convention
 * (CMP = Computer Science, MTH = Mathematics, ...).
 */
class NigerianAcademicData
{
    /**
     * faculty code => [name, [department code => [name, levels[]]]]
     */
    public static function faculties(): array
    {
        return [
            'SCI' => ['Faculty of Science', [
                'CMP' => ['Computer Science', ['300', '400']],
                'MTH' => ['Mathematics', ['300', '400']],
                'STA' => ['Statistics', ['300', '400']],
                'PHY' => ['Physics', ['300', '400']],
                'CHM' => ['Chemistry', ['300', '400']],
                'BIO' => ['Biology', ['300', '400']],
                'MCB' => ['Microbiology', ['300', '400']],
                'BCH' => ['Biochemistry', ['300', '400']],
                'GEO' => ['Geology', ['300', '400']],
                'IND' => ['Industrial Chemistry', ['300', '400']],
            ]],

            'ENG' => ['Faculty of Engineering', [
                'CVE' => ['Civil Engineering', ['300', '400', '500']],
                'MEE' => ['Mechanical Engineering', ['300', '400', '500']],
                'EEE' => ['Electrical/Electronic Engineering', ['300', '400', '500']],
                'CPE' => ['Computer Engineering', ['300', '400', '500']],
                'CHE' => ['Chemical Engineering', ['300', '400', '500']],
                'AGE' => ['Agricultural Engineering', ['300', '400', '500']],
                'PME' => ['Petroleum Engineering', ['300', '400', '500']],
                'MTE' => ['Mechatronics Engineering', ['300', '400', '500']],
            ]],
            'AGR' => ['Faculty of Agriculture', [
                'AEX' => ['Agricultural Economics', ['300', '400']],
                'ANS' => ['Animal Science', ['300', '400']],
                'CRP' => ['Crop Science', ['300', '400']],
                'FST' => ['Food Science and Technology', ['300', '400']],
                'SOS' => ['Soil Science', ['300', '400']],
            ]],

            'CMS' => ['Faculty of Computing and Information Technology', [
                'IFT' => ['Information Technology', ['300', '400']],
                'CYS' => ['Cyber Security', ['300', '400']],
                'SEN' => ['Software Engineering', ['300', '400']],
                'ITS' => ['Information Systems', ['300', '400']],
            ]],

            'SOC' => ['Faculty of Social Sciences', [
                'ECO' => ['Economics', ['300', '400']],
                'POL' => ['Political Science', ['300', '400']],
                'SOC' => ['Sociology', ['300', '400']],
                'PSY' => ['Psychology', ['300', '400']],
                'MAS' => ['Mass Communication', ['300', '400']],
            ]],

            'ART' => ['Faculty of Arts and Humanities', [
                'ENL' => ['English Language', ['300', '400']],
                'HIS' => ['History and International Studies', ['300', '400']],
                'LIN' => ['Linguistics', ['300', '400']],
            ]],

            'MGT' => ['Faculty of Management Sciences', [
                'ACC' => ['Accounting', ['300', '400']],
                'BUS' => ['Business Administration', ['300', '400']],
                'BNK' => ['Banking and Finance', ['300', '400']],
                'MKT' => ['Marketing', ['300', '400']],
                'PAD' => ['Public Administration', ['300', '400']],
            ]],

            'LAW' => ['Faculty of Law', [
                'LAW' => ['Law', ['400', '500']],
            ]],

            'EDU' => ['Faculty of Education', [
                'EDU' => ['Educational Foundations', ['300', '400']],
                'GSE' => ['Guidance and Counselling', ['300', '400']],
                'BSE' => ['Business Education', ['300', '400']],
            ]],

            'ENV' => ['Faculty of Environmental Sciences', [
                'ARC' => ['Architecture', ['300', '400', '500']],
                'QTS' => ['Quantity Surveying', ['300', '400']],
                'URP' => ['Urban and Regional Planning', ['300', '400']],
                'EST' => ['Estate Management', ['300', '400']],
                'SVG' => ['Surveying and Geoinformatics', ['300', '400']],
            ]],

            'MED' => ['Faculty of Basic Medical Sciences', [
                'ANA' => ['Anatomy', ['300', '400']],
                'PHS' => ['Physiology', ['300', '400']],
                'NUR' => ['Nursing Science', ['300', '400', '500']],
                'MLS' => ['Medical Laboratory Science', ['300', '400', '500']],
                'PHA' => ['Pharmacy', ['300', '400', '500']],
            ]],
        ];
    }

    /** Default SIWES settings seeded once. */
    public static function settings(): array
    {
        return [
            ['session', '2026/2027', 'Academic session', 'text', null, 'programme', 1],
            ['programme_type', 'SIWES', 'Programme type', 'select', 'SIWES,SWEP', 'programme', 2],
            ['min_duration_months', '6', 'Minimum placement duration (months)', 'number', null, 'programme', 3],
            ['max_duration_months', '12', 'Maximum placement duration (months)', 'number', null, 'programme', 4],
            ['logbook_fee', '5000', 'Logbook fee (NGN)', 'number', null, 'payments', 1],
            ['payment_required', '1', 'Payment required before documents', 'boolean', null, 'payments', 2],
            ['allow_self_placement', '1', 'Allow students to self-place', 'boolean', null, 'placement', 1],
            ['require_approval', '1', 'Placement requires coordinator approval', 'boolean', null, 'placement', 2],
            ['min_visits', '1', 'Minimum industrial visits per student', 'number', null, 'monitoring', 1],
            ['defence_pass_mark', '40', 'Defence pass mark', 'number', null, 'defence', 1],
            ['report_deadline', '', 'Final report submission deadline', 'date', null, 'reports', 1],
            ['import_batch_size', '200', 'CSV import batch size', 'number', null, 'advanced', 1],
            ['default_password', 'surname', 'Default student password (surname = last name, lowercase)', 'text', null, 'advanced', 2],
        ];
    }
}
