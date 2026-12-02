<?php

namespace App\Support;

/** Printed wording for the paper header and sections, by the paper's language (english / sindhi / urdu). */
class PaperLabels
{
    public const ALL = [
        'english' => [
            'school' => 'Government Boys Lower Secondary School Garho',
            'class' => 'Class', 'subject' => 'Subject', 'time' => 'Time', 'total' => 'Total Marks', 'date' => 'Date',
            'student' => 'Student Name', 'father' => "Father's Name", 'section' => 'Section', 'gr' => 'GR No.', 'seat' => 'Seat No.',
            'instructions' => 'Instructions', 'part' => 'Section', 'mark' => 'mark', 'marks' => 'marks', 'answer' => 'Answer',
            'titles' => ['mcq' => 'MCQs', 'fill_blank' => 'Fill in the Blanks', 'true_false' => 'True / False', 'short' => 'Short Questions', 'long' => 'Long Questions'],
            'objective' => 'Objective', 'q' => 'Q.',
            'surname' => 'Surname', 'roll' => 'Roll No.', 'each' => 'Each', 'or' => 'OR', 'page' => 'Page', 'of' => 'of',
            'board' => ['objective' => 'Multiple Choice Questions (MCQs)', 'short' => 'Constructed Response Questions (CRQs)', 'long' => 'Extended Response Questions (ERQs)'],
            'instr' => ['mcq' => 'Choose the correct answer from the given options.', 'fill_blank' => 'Fill in the blanks.', 'true_false' => 'Write True or False.', 'short' => 'Answer the following questions briefly.', 'long' => 'Answer the following questions in detail.'],
            'letters' => ['A', 'B', 'C', 'D', 'E'], 'opt' => ['A', 'B', 'C', 'D'],
        ],
        'sindhi' => [
            'school' => 'گورنمينٽ بوائز لوئر سيڪنڊري اسڪول گڙھو',
            'class' => 'ڪلاس', 'subject' => 'مضمون', 'time' => 'وقت', 'total' => 'ڪل نمبر', 'date' => 'تاريخ',
            'student' => 'شاگرد جو نالو', 'father' => 'پيءُ جو نالو', 'section' => 'سيڪشن', 'gr' => 'جي آر نمبر', 'seat' => 'سيٽ نمبر',
            'instructions' => 'هدايتون', 'part' => 'حصو', 'mark' => 'نمبر', 'marks' => 'نمبر', 'answer' => 'جواب',
            'titles' => ['mcq' => 'گھڻ-چونڊ سوال', 'fill_blank' => 'خالي جايون ڀريو', 'true_false' => 'صحيح يا غلط', 'short' => 'مختصر سوال', 'long' => 'تفصيلي سوال'],
            'objective' => 'معروضي سوال', 'q' => 'سوال',
            'surname' => 'ذات', 'roll' => 'رول نمبر', 'each' => 'هر هڪ', 'or' => 'يا', 'page' => 'صفحو', 'of' => 'مان',
            'board' => ['objective' => 'گھڻ-چونڊ سوال', 'short' => 'مختصر جواب وارا سوال', 'long' => 'تفصيلي جواب وارا سوال'],
            'instr' => ['mcq' => 'ڏنل چونڊن مان صحيح جواب چونڊيو.', 'fill_blank' => 'خالي جايون ڀريو.', 'true_false' => 'صحيح يا غلط لکو.', 'short' => 'هيٺين سوالن جا مختصر جواب ڏيو.', 'long' => 'هيٺين سوالن جا تفصيلي جواب ڏيو.'],
            'letters' => ['الف', 'ب', 'ج', 'د', 'ه'], 'opt' => ['الف', 'ب', 'ج', 'د'],
        ],
        'urdu' => [
            'school' => 'گورنمنٹ بوائز لوئر سیکنڈری اسکول گڑھو',
            'class' => 'جماعت', 'subject' => 'مضمون', 'time' => 'وقت', 'total' => 'کل نمبر', 'date' => 'تاریخ',
            'student' => 'طالب علم کا نام', 'father' => 'والد کا نام', 'section' => 'سیکشن', 'gr' => 'جی آر نمبر', 'seat' => 'سیٹ نمبر',
            'instructions' => 'ہدایات', 'part' => 'حصہ', 'mark' => 'نمبر', 'marks' => 'نمبر', 'answer' => 'جواب',
            'titles' => ['mcq' => 'کثیر الانتخابی سوالات', 'fill_blank' => 'خالی جگہ پُر کریں', 'true_false' => 'صحیح یا غلط', 'short' => 'مختصر سوالات', 'long' => 'تفصیلی سوالات'],
            'objective' => 'معروضی سوالات', 'q' => 'سوال',
            'surname' => 'ذات', 'roll' => 'رول نمبر', 'each' => 'ہر ایک', 'or' => 'یا', 'page' => 'صفحہ', 'of' => 'از',
            'board' => ['objective' => 'کثیر الانتخابی سوالات', 'short' => 'مختصر جواب والے سوالات', 'long' => 'تفصیلی جواب والے سوالات'],
            'instr' => ['mcq' => 'دیے گئے اختیارات میں سے درست جواب منتخب کریں۔', 'fill_blank' => 'خالی جگہ پُر کریں۔', 'true_false' => 'صحیح یا غلط لکھیں۔', 'short' => 'درج ذیل سوالات کے مختصر جواب دیں۔', 'long' => 'درج ذیل سوالات کے تفصیلی جواب دیں۔'],
            'letters' => ['الف', 'ب', 'ج', 'د', 'ہ'], 'opt' => ['الف', 'ب', 'ج', 'د'],
        ],
    ];

    /** The three printed sections: A objective (MCQ, fill, true/false), B short, C long. */
    public const SECTIONS = [
        'objective' => ['mcq', 'fill_blank', 'true_false'],
        'short' => ['short'],
        'long' => ['long'],
    ];

    public static function for(?string $medium): array
    {
        return self::ALL[$medium] ?? self::ALL['english'];
    }
}
