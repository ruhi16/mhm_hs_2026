<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Marks Result - {{ $student->studentdb->student_name ?? 'Student' }}</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Arial', 'Helvetica', sans-serif;
            font-size: 11px;
            line-height: 1.4;
            margin: 0;
            padding: 20px;
            background: white;
            color: #000;
        }

        .header {
            text-align: center;
            margin-bottom: 20px;
            border-bottom: 2px solid #333;
            padding-bottom: 10px;
        }

        .header h1 {
            font-size: 20px;
            font-weight: 700;
            margin: 0 0 5px 0;
            color: #111;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .header .school-name {
            font-size: 14px;
            font-weight: 600;
            color: #222;
            margin: 3px 0;
        }

        .header .session-info {
            font-size: 11px;
            color: #333;
            margin-top: 5px;
        }

        .student-info {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 10px;
            margin-bottom: 15px;
            padding: 10px;
            background: #f8f9fa;
            border: 1px solid #ddd;
            border-radius: 4px;
        }

        .info-field {
            display: flex;
            flex-direction: column;
        }

        .info-label {
            font-size: 9px;
            text-transform: uppercase;
            color: #666;
            font-weight: 600;
            letter-spacing: 0.5px;
        }

        .info-value {
            font-size: 12px;
            font-weight: 700;
            color: #111;
            margin-top: 2px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
            font-size: 10px;
        }

        th,
        td {
            border: 1px solid #aaa;
            padding: 6px 4px;
            vertical-align: middle;
        }

        th {
            background-color: #f1f3f5;
            font-weight: 700;
            text-align: center;
            color: #111;
            letter-spacing: 0.3px;
        }

        th.subject-col {
            text-align: left;
        }

        .exam-sub-header {
            font-size: 8px;
            font-weight: normal;
            color: #444;
            margin-top: 2px;
        }

        td {
            background-color: #fff;
        }

        .subject-name {
            font-weight: 600;
            font-size: 10px;
            color: #000;
        }

        .mark-cell {
            text-align: center;
            vertical-align: middle;
        }

        .mark-obtained {
            font-weight: 700;
            color: #000;
            font-size: 11px;
        }

        .mark-full {
            color: #555;
            font-size: 9px;
        }

        .absent-text {
            font-weight: 700;
            color: #b91c1c;
            font-size: 10px;
        }

        .na-text {
            color: #888;
            font-size: 9px;
        }

        .grade-text {
            font-weight: 600;
            font-size: 10px;
        }

        .grade-A+ { color: #1b6b2b; }
        .grade-A { color: #1b6b2b; }
        .grade-A- { color: #1e7a2e; }
        .grade-B { color: #2e8b57; }
        .grade-C { color: #b8860b; }
        .grade-D { color: #d2691e; }
        .grade-F { color: #b22222; }

        .subtotal-cell {
            background: #f0f4f8;
            text-align: center;
        }

        .subtotal-obtained {
            font-weight: 700;
            font-size: 11px;
            color: #111;
        }

        .subtotal-pct {
            font-size: 9px;
            color: #333;
        }

        .total-row {
            background: #e8f0fe;
            font-weight: 700;
        }

        .total-row td {
            border-top: 2px solid #3b82f6;
        }

        .total-grade {
            font-size: 14px;
        }

        .summary-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 15px;
            margin: 20px 0;
            padding: 15px;
            background: #f8f9fa;
            border: 1px solid #ddd;
            border-radius: 4px;
        }

        .summary-box {
            text-align: center;
            padding: 10px;
        }

        .summary-box h3 {
            font-size: 10px;
            text-transform: uppercase;
            color: #666;
            margin-bottom: 5px;
            font-weight: 600;
        }

        .summary-box .value {
            font-size: 22px;
            font-weight: 700;
        }

        .summary-box.percentage .value { color: #2563eb; }
        .summary-box.grade .value { color: #16a34a; }
        .summary-box.result.pass .value { color: #16a34a; }
        .summary-box.result.fail .value { color: #dc2626; }

        .footer {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 2px solid #333;
            text-align: center;
            font-size: 11px;
        }

        .footer-field p {
            margin: 2px 0;
        }

        .footer-field .label {
            color: #666;
            font-size: 10px;
        }

        .footer-field .signature {
            font-weight: 600;
            color: #111;
        }

        .footer-field .designation {
            font-size: 9px;
            color: #888;
        }

        @media print {
            body {
                padding: 0;
            }
        }
    </style>
</head>

<body>

    <div class="header">
        @if(isset($student->school) && $student->school)
            <div class="school-name">{{ $student->school->name }}</div>
        @endif
        <h1>Marks Statement</h1>
        <div class="session-info">
            Academic Session: <strong>{{ $student->session->name ?? 'N/A' }}</strong>
        </div>
    </div>

    <div class="student-info">
        <div class="info-field">
            <span class="info-label">Student Name</span>
            <span class="info-value">{{ $student->studentdb->student_name ?? 'N/A' }}</span>
        </div>
        <div class="info-field">
            <span class="info-label">Registration No</span>
            <span class="info-value">{{ $student->studentdb->student_code ?? 'N/A' }}</span>
        </div>
        <div class="info-field">
            <span class="info-label">Roll Number</span>
            <span class="info-value">{{ $student->roll_no }}</span>
        </div>
        <div class="info-field">
            <span class="info-label">Class / Section</span>
            <span class="info-value">{{ $student->currentMyclass->name ?? 'N/A' }} / {{ $student->currentSection->name ?? 'N/A' }}</span>
        </div>
        <div class="info-field">
            <span class="info-label">Semester</span>
            <span class="info-value">{{ $student->currentSemester->name ?? 'N/A' }}</span>
        </div>
        <div class="info-field">
            <span class="info-label">School</span>
            <span class="info-value">{{ $student->school->name ?? 'N/A' }}</span>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th class="subject-col" rowspan="2" style="width: 180px;">Subject</th>
                <th colspan="{{ count($examDetails) }}" style="text-align: center;">Exam Details</th>
                <th rowspan="2" style="width: 100px; background: #e8f0fe;">Total</th>
                <th rowspan="2" style="width: 80px; background: #dcfce7;">Grade</th>
            </tr>
            <tr>
                @foreach($examDetails as $examDetail)
                    <th style="min-width: 100px;">
                        {{ Str::limit($examDetail['exam_name'] ?? 'Exam', 18) }}
                        <div class="exam-sub-header">
                            {{ $examDetail['exam_type'] ?? '' }} &bull;
                            {{ $examDetail['exam_part'] ?? '' }} &bull;
                            {{ $examDetail['exam_mode'] ?? '' }}
                        </div>
                    </th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach($marksData as $subjectId => $subjectData)
                <tr>
                    <td class="subject-col">
                        <span class="subject-name">{{ $subjectData['subject']['short_name'] ?? $subjectData['subject']['name'] ?? 'Subject' }}</span>
                    </td>

                    @foreach($examDetails as $examDetail)
                        @php
                            $examMark = $subjectData['exam_marks'][$examDetail['id']] ?? null;
                        @endphp
                        <td class="mark-cell">
                            @if($examMark && $examMark['exam_setting_id'])
                                @if($examMark['is_absent'])
                                    <span class="absent-text">ABSENT</span>
                                @elseif($examMark['marks_obtained'] !== null)
                                    <span class="mark-obtained">{{ number_format($examMark['marks_obtained'], 2) }}</span>
                                    <span class="mark-full">/{{ $examMark['full_mark'] }}</span>
                                    <span class="grade-text grade-{{ $examMark['grade'] }}">{{ $examMark['grade'] }}</span>
                                @else
                                    <span class="na-text">-</span>
                                @endif
                            @else
                                <span class="na-text">N/A</span>
                            @endif
                        </td>
                    @endforeach

                    <td class="subtotal-cell">
                        <div class="subtotal-obtained">{{ number_format($subjectData['subject_total'], 2) }}/{{ $subjectData['subject_full'] }}</div>
                        <div class="subtotal-pct">{{ $subjectData['subject_percentage'] }}%</div>
                        <span class="grade-text grade-{{ $subjectData['subject_grade'] }}">{{ $subjectData['subject_grade'] }}</span>
                    </td>

                    <td class="subtotal-cell" style="background: #dcfce7;">
                        <span class="grade-text grade-{{ $subjectData['subject_grade'] }}" style="font-size: 12px;">{{ $subjectData['subject_grade'] }}</span>
                    </td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr class="total-row">
                <td colspan="{{ 1 + count($examDetails) }}" class="subject-col" style="text-align: right; font-weight: 700;">GRAND TOTAL:</td>
                <td style="text-align: center; font-size: 13px; color: #1e40af;">
                    {{ number_format($totalMarks, 2) }}/{{ $totalFullMarks }}
                </td>
                <td style="text-align: center;">
                    <span class="total-grade grade-{{ $grade }}">{{ $grade }}</span>
                    <div style="font-size: 9px; color: #555;">{{ $percentage }}%</div>
                </td>
            </tr>
        </tfoot>
    </table>

    <div class="summary-grid">
        <div class="summary-box percentage">
            <h3>Overall Percentage</h3>
            <div class="value">{{ $percentage }}%</div>
        </div>
        <div class="summary-box grade">
            <h3>Final Grade</h3>
            <div class="value">{{ $grade }}</div>
        </div>
        <div class="summary-box result {{ strtolower($resultStatus) }}">
            <h3>Result Status</h3>
            <div class="value">{{ $resultStatus }}</div>
        </div>
    </div>

    <div class="footer">
        <div class="footer-field">
            <p class="label">Date of Issue</p>
            <p class="signature">{{ date('F d, Y') }}</p>
        </div>
        <div class="footer-field">
            <p class="label">Controller of Examinations</p>
            <p class="designation">(Signature)</p>
        </div>
        <div class="footer-field">
            <p class="label">Principal</p>
            <p class="designation">(Signature)</p>
        </div>
    </div>

</body>

</html>