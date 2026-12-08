<?php

namespace App\Support;

/** Default certificate templates created for every new college. */
class CertificateTemplates
{
    public static function defaults(): array
    {
        return [
            'bonafide' => ['Bonafide Certificate',
                "This is to certify that {student_name}, {son_daughter} of {father_name}, is a bonafide student of {college_name}, studying in {class} ({course}) during the academic year {academic_year}.\n\n{his_her_cap} admission number is {admission_no} and {his_her} date of birth as per our records is {dob}.\n\nThis certificate is issued on {his_her} request for the purpose of {purpose}."],
            'leaving' => ['Leaving Certificate',
                "Name of the student: {student_name}\nFather's name: {father_name}\nAdmission No.: {admission_no}    Student ID: {student_id}\nDate of birth: {dob} ({dob_words})\nCategory: {category}    Nationality: {nationality}\nDate of admission: {admission_date}\nCourse / Class last studied: {course} – {class}\nDate of leaving: {leaving_date}\nReason for leaving: {reason}\nConduct: {conduct}\nRemarks: {remarks}\n\nCertified that the above information is in accordance with the college register."],
            'character' => ['Character Certificate',
                "This is to certify that {student_name}, {son_daughter} of {father_name}, was a student of this college in {course} (Admission No. {admission_no}).\n\nDuring {his_her} stay in this institution {he_she} bore a {conduct} moral character. To the best of my knowledge {he_she} has not taken part in any activity against the rules of the college.\n\nI wish {him_her} every success in life."],
            'study' => ['Study Certificate',
                "This is to certify that {student_name} (Admission No. {admission_no}) has studied in {college_name} in the course {course} from {admission_date} and is currently studying in {class} for the academic year {academic_year}.\n\nThis certificate is issued for the purpose of {purpose}."],
        ];
    }

    /** Render a template for a student. */
    public static function render(string $template, \App\Models\Student $s, array $extra = []): string
    {
        $s->loadMissing(['father', 'course', 'schoolClass', 'division', 'academicYear', 'college']);
        $female = strtolower((string) $s->gender) === 'female';
        $dob = $s->dob;
        $map = [
            '{student_name}' => $s->full_name,
            '{father_name}' => $s->father?->name ?? '-',
            '{admission_no}' => $s->admission_no,
            '{student_id}' => $s->student_uid,
            '{roll_no}' => $s->roll_no ?? '-',
            '{course}' => $s->course?->name ?? '-',
            '{class}' => $s->schoolClass?->name ?? '-',
            '{division}' => $s->division?->name ?? '-',
            '{academic_year}' => $s->academicYear?->name ?? '-',
            '{dob}' => $dob?->format('d-m-Y') ?? '-',
            '{dob_words}' => $dob ? NumberToWords::convert((int) $dob->format('j')).' '.$dob->format('F').' '.NumberToWords::convert((int) $dob->format('Y')) : '-',
            '{gender}' => ucfirst((string) $s->gender),
            '{category}' => $s->category,
            '{nationality}' => $s->nationality,
            '{admission_date}' => $s->admission_date?->format('d-m-Y') ?? '-',
            '{college_name}' => $s->college?->name ?? '',
            '{date}' => now()->format('d-m-Y'),
            '{he_she}' => $female ? 'she' : 'he',
            '{his_her}' => $female ? 'her' : 'his',
            '{his_her_cap}' => $female ? 'Her' : 'His',
            '{him_her}' => $female ? 'her' : 'him',
            '{son_daughter}' => $female ? 'daughter' : 'son',
            '{purpose}' => $extra['purpose'] ?? '-',
            '{conduct}' => $extra['conduct'] ?? 'Good',
            '{reason}' => $extra['reason'] ?? '-',
            '{leaving_date}' => $extra['leaving_date'] ?? now()->format('d-m-Y'),
            '{remarks}' => $extra['remarks'] ?? '-',
        ];

        return strtr($template, $map);
    }
}
