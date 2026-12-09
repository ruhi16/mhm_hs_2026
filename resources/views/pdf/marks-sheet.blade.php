<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Marks Sheet - {{ $myclass->name ?? 'Class' }} - {{ $section->name ?? 'Section' }}</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Arial', 'Helvetica', sans-serif;
            font-size: 8px;
            line-height: 1.2;
            margin: 0;
            padding: 10px;
            background: white;
            color: #000;
        }

        .header {
            text-align: center;
            margin-bottom: 10px;
            border-bottom: 2px solid #333;
            padding-bottom: 8px;
        }

        .header h1 {
            font-size: 16px;
            font-weight: 700;
            margin: 0 0 3px 0;
            color: #111;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .header .school-name {
            font-size: 11px;
            font-weight: 600;
            color: #222;
            margin: 2px 0;
        }

        .header .class-info {
            font-size: 9px;
            color: #333;
            margin-top: 3px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 5px;
            font-size: 7px;
        }

        th,
        td {
            border: 1px solid #aaa;
            padding: 2px 1px;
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
            width: 80px;
        }

        th.student-col {
            text-align: left;
            width: 100px;
        }

        th.roll-col {
            text-align: center;
            width: 30px;
        }

        .exam-sub-header {
            font-size: 5px;
            font-weight: normal;
            color: #444;
            margin-top: 1px;
        }

        td {
            background-color: #fff;
        }

        .subject-name {
            font-weight: 600;
            font-size: 7px;
            color: #000;
        }

        .student-name {
            font-weight: 600;
            font-size: 7px;
            color: #000;
        }

        .student-code {
            font-size: 6px;
            color: #666;
        }

        .mark-cell {
            text-align: center;
            vertical-align: middle;
        }

        .mark-obtained {
            font-weight: 700;
            color: #000;
            font-size: 7px;
        }

        .mark-full {
            color: #555;
            font-size: 6px;
        }

        .absent-text {
            font-weight: 700;
            color: #b91c1c;
            font-size: 7px;
        }

        .na-text {
            color: #888;
            font-size: 6px;
        }

        .grade-text {
            font-weight: 600;
            font-size: 6px;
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
            font-size: 7px;
            color: #111;
        }

        .subtotal-pct {
            font-size: 6px;
            color: #333;
        }

        .total-row {
            background: #e8f0fe;
            font-weight: 700;
        }

        .total-row td {
            border-top: 2px solid #3b82f6;
        }

        .footer {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 15px;
            margin-top: 15px;
            padding-top: 10px;
            border-top: 2px solid #333;
            text-align: center;
            font-size: 8px;
        }

        .footer-field p {
            margin: 2px 0;
        }

        .footer-field .label {
            color: #666;
            font-size: 7px;
        }

        .footer-field .signature {
            font-weight: 600;
            color: #111;
        }

        .footer-field .designation {
            font-size: 7px;
            color: #888;
        }

        @page {
            margin: 5mm;
            size: A4 landscape;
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
        @if(isset($school) && $school)
            <div class="school-name">{{ $school->name }}</div>
        @endif
        <h1>Marks Sheet</h1>
        <div class="class-info">
            Class: <strong>{{ $myclass->name ?? 'N/A' }}</strong> &nbsp;|&nbsp;
            Section: <strong>{{ $section->name ?? 'N/A' }}</strong> &nbsp;|&nbsp;
            Semester: <strong>{{ $semester->name ?? 'N/A' }}</strong> &nbsp;|&nbsp;
            Session: <strong>{{ $session->name ?? 'N/A' }}</strong>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th class="roll-col" rowspan="2">Roll</th>
                <th class="student-col" rowspan="2">Student</th>
                <th class="subject-col" rowspan="2">Subject</th>
                <th colspan="{{ $examDetails->count() }}" style="text-align: center; background: #e8f0fe;">Exam Details</th>
                <th rowspan="2" style="width: 50px; background: #e8f0fe;">Total</th>
                <th rowspan="2" style="width: 40px; background: #dcfce7;">Grade</th>
            </tr>
            <tr>
                @foreach($examDetails as $examDetail)
                    <th style="min-width: 55px;">
                        {{ Str::limit($examDetail->examName->name ?? 'Exam', 12) }}
                        <div class="exam-sub-header">
                            {{ $examDetail->examType->name ?? '' }} &bull;
                            {{ $examDetail->examPart->name ?? '' }} &bull;
                            {{ $examDetail->examMode->name ?? '' }}
                        </div>
                    </th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach($students as $student)
                @php
                    $studentcrId = $student->id;
                    $studentdbId = $student->studentdb_id;
                    $studentSubjects = array_keys($marksData[$studentcrId] ?? []);
                    $subjectCount = count($studentSubjects);

                    // Find additional subject (lowest total)
                    $subjectTotals = [];
                    foreach ($studentSubjects as $sid) {
                        $sm = $marksData[$studentcrId][$sid] ?? [];
                        $obt = 0;
                        foreach ($sm['exam_marks'] ?? [] as $em) {
                            if (isset($em['marks_obtained']) && $em['marks_obtained'] !== null && !$em['is_absent']) {
                                $obt += $em['marks_obtained'];
                            }
                        }
                        $subjectTotals[$sid] = $obt;
                    }
                    $additionalSubjectId = null;
                    if (!empty($subjectTotals)) {
                        $minVal = min($subjectTotals);
                        foreach ($subjectTotals as $sid => $val) {
                            if ($val == $minVal) {
                                $additionalSubjectId = $sid;
                                break;
                            }
                        }
                    }

                    // Overall total (exclude additional, fixed 500)
                    $overallObt = 0;
                    $overallFull = 500;
                    foreach ($studentSubjects as $sid) {
                        if ($sid == $additionalSubjectId) continue;
                        $sm = $marksData[$studentcrId][$sid] ?? [];
                        foreach ($sm['exam_marks'] ?? [] as $em) {
                            if (isset($em['marks_obtained']) && $em['marks_obtained'] !== null && !$em['is_absent']) {
                                $overallObt += $em['marks_obtained'];
                            }
                        }
                    }
                    $overallPct = $overallFull > 0 ? round(($overallObt / $overallFull) * 100, 1) : 0;
                    $overallGrade = $calculateGrade($overallPct);
                @endphp

                @if($subjectCount > 0)
                    @foreach($studentSubjects as $subjIndex => $subjectId)
                    @php
                        $subjectMarks = $marksData[$studentcrId][$subjectId] ?? null;
                        $subjectInfo = $subjectMarks['subject_info'] ?? null;
                        $isFirst = ($subjIndex === 0);
                        $isAdditional = ($subjectId == $additionalSubjectId);

                        // Subject sub-total
                        $subjObt = 0;
                        $subjFull = 100;
                        foreach ($examDetails as $ed) {
                            $md = $subjectMarks['exam_marks'][$ed->id] ?? null;
                            if ($md && isset($md['marks_obtained']) && $md['marks_obtained'] !== null && !$md['is_absent']) {
                                $subjObt += $md['marks_obtained'];
                            }
                        }
                        $subjPct = $subjFull > 0 ? round(($subjObt / $subjFull) * 100, 1) : 0;
                        $subjGrade = $calculateGrade($subjPct);
                    @endphp

                    <tr class="{{ $isFirst ? 'bg-gray-50' : '' }}">
                        @if($isFirst)
                        <td rowspan="{{ $subjectCount }}" class="mark-cell" style="font-weight:600;font-size:7px;vertical-align:middle">
                            {{ $student->roll_no }}
                        </td>
                        <td rowspan="{{ $subjectCount }}" class="student-col" style="vertical-align:middle;padding:3px">
                            <div class="student-name">{{ $student->studentdb->student_name ?? '—' }}</div>
                            <div class="student-code">Code: {{ $student->studentdb->student_code ?? '' }}</div>
                            <div class="student-code">Reg: {{ $student->studentdb->board_reg_no ?? '' }}</div>
                        </td>
                        @endif

                        <td class="subject-col" style="padding-left:4px; {{ $isAdditional ? 'background:#fffbeb' : 'background:#faf5ff' }}">
                            <span class="subject-name">{{ $subjectInfo->subject->short_name ?? $subjectInfo->subject->name ?? 'Subj' }}</span>
                            @if($isAdditional)
                                <span style="font-size:5px;color:#92400e;margin-left:2px">(Addl)</span>
                            @endif
                        </td>

                        @foreach($examDetails as $examDetail)
                            @php
                                $md = $subjectMarks['exam_marks'][$examDetail->id] ?? null;
                            @endphp
                            <td class="mark-cell">
                                @if(!$md || !isset($md['exam_setting_id']) || !$md['exam_setting_id'])
                                    <span class="na-text">—</span>
                                @elseif(isset($md['is_absent']) && $md['is_absent'])
                                    <span class="absent-text">AB</span>
                                @elseif(isset($md['marks_obtained']) && $md['marks_obtained'] !== null)
                                    <span class="mark-obtained">{{ (int) round($md['marks_obtained']) }}</span>
                                    <span class="mark-full">/{{ $md['full_mark'] }}</span>
                                    <span class="grade-text grade-{{ $md['grade'] }}">{{ $md['grade'] }}</span>
                                @else
                                    <span class="na-text">—</span>
                                @endif
                            </td>
                        @endforeach

                        <td class="subtotal-cell">
                            <div class="subtotal-obtained">{{ (int) round($subjObt) }}/{{ $subjFull }}</div>
                            <div class="subtotal-pct">{{ $subjPct }}%</div>
                            <span class="grade-text grade-{{ $subjGrade }}">{{ $subjGrade }}</span>
                        </td>

                        @if($isFirst)
                        <td rowspan="{{ $subjectCount }}" class="subtotal-cell" style="background:#dbeafe;border-left:2px solid #3b82f6;vertical-align:middle;padding:4px">
                            <div class="subtotal-obtained" style="font-size:8px;color:#1e3a8a">{{ (int) round($overallObt) }}/{{ $overallFull }}</div>
                            <div class="subtotal-pct" style="color:#2563eb">{{ $overallPct }}%</div>
                            <span class="grade-text grade-{{ $overallGrade }}" style="font-size:9px">{{ $overallGrade }}</span>
                            <div style="font-size:6px;margin-top:2px;{{ $overallPct >= 40 ? 'color:#166534' : 'color:#991b1b' }}">
                                {{ $overallPct >= 40 ? 'PASS' : 'FAIL' }}
                            </div>
                        </td>
                        @endif
                    </tr>
                    @endforeach
                @else
                    <tr>
                        <td class="mark-cell" style="font-weight:600">{{ $student->roll_no }}</td>
                        <td class="student-col">{{ $student->studentdb->student_name ?? '—' }}</td>
                        <td colspan="{{ 1 + $examDetails->count() + 2 }}" style="text-align:center;color:#888;font-style:italic">No subjects enrolled</td>
                    </tr>
                @endif
            @endforeach
        </tbody>
    </table>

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