<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Marks Sheet</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'DejaVu Sans', 'Arial', 'Helvetica', sans-serif;
            font-size: 7px;
            line-height: 1.15;
            margin: 0;
            padding: 4px;
            background: white;
            color: #000;
        }
        .header {
            text-align: center;
            margin-bottom: 6px;
            border-bottom: 1.5px solid #333;
            padding-bottom: 4px;
        }
        .header h1 { font-size: 14px; font-weight: 700; margin: 0 0 2px 0; color: #111; text-transform: uppercase; letter-spacing: 0.5px; }
        .header .school-name { font-size: 10px; font-weight: 600; color: #222; margin: 1px 0; }
        .header .class-info { font-size: 8px; color: #333; margin-top: 2px; }
        .student-bar {
            display: flex; gap: 12px; margin-bottom: 5px; padding: 4px 8px;
            background: #f8f9fa; border: 1px solid #ddd; border-radius: 3px; font-size: 7px; flex-wrap: wrap;
        }
        .student-bar div { display: flex; flex-direction: column; min-width: 80px; }
        .student-bar .label { font-size: 5.5px; text-transform: uppercase; color: #666; font-weight: 600; }
        .student-bar .value { font-size: 7.5px; font-weight: 700; color: #111; margin-top: 1px; }
        table { width: 100%; border-collapse: collapse; margin-top: 3px; font-size: 6.5px; table-layout: fixed; }
        th, td { border: 1px solid #999; padding: 2px 1px; vertical-align: middle; word-wrap: break-word; overflow: hidden; }
        th { background-color: #eef2f7; font-weight: 700; text-align: center; color: #111; letter-spacing: 0.2px; white-space: nowrap; }
        th.subject-col { text-align: left; width: 75px; }
        th.student-col { text-align: left; width: 110px; }
        th.roll-col { text-align: center; width: 30px; }
        th.exam-col { width: 45px; min-width: 45px; }
        th.subtotal-col { width: 50px; background: #e8f0fe; }
        th.overall-col { width: 75px; background: #dbeafe; border-left: 2px solid #3b82f6; }
        .exam-sub-header { font-size: 4.5px; font-weight: normal; color: #555; margin-top: 0; line-height: 1.1; }
        td { background-color: #fff; }
        .subject-name { font-weight: 600; font-size: 6.5px; color: #000; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .student-name { font-weight: 600; font-size: 7px; color: #000; }
        .student-code { font-size: 5.5px; color: #666; }
        .mark-cell { text-align: center; vertical-align: middle; white-space: nowrap; }
        .mark-obtained { font-weight: 700; color: #000; font-size: 6.5px; }
        .mark-full { color: #555; font-size: 5.5px; }
        .absent-text { font-weight: 700; color: #b91c1c; font-size: 6.5px; }
        .na-text { color: #999; font-size: 5.5px; }
        .grade-text { font-weight: 600; font-size: 5.5px; }
        .grade-A+ { color: #1b6b2b; } .grade-A { color: #1b6b2b; } .grade-A- { color: #1e7a2e; }
        .grade-B { color: #2e8b57; } .grade-C { color: #b8860b; } .grade-D { color: #d2691e; } .grade-F { color: #b22222; }
        .subtotal-cell { background: #f0f4f8; text-align: center; }
        .subtotal-obtained { font-weight: 700; font-size: 6.5px; color: #111; }
        .subtotal-pct { font-size: 5.5px; color: #333; }
        .overall-cell { background: #dbeafe; text-align: center; border-left: 2px solid #3b82f6; }
        .overall-obtained { font-weight: 700; font-size: 7.5px; color: #1e3a8a; }
        .overall-pct { font-size: 5.5px; color: #2563eb; }
        .overall-grade { font-size: 8.5px; }
        .footer { display: flex; justify-content: space-between; gap: 15px; margin-top: 8px; padding-top: 6px; border-top: 1.5px solid #333; text-align: center; font-size: 7px; }
        .footer-field { flex: 1; }
        .footer-field p { margin: 1px 0; }
        .footer-field .label { color: #666; font-size: 5.5px; }
        .footer-field .signature { font-weight: 600; color: #111; font-size: 7px; }
        .footer-field .designation { font-size: 5.5px; color: #888; }
        .addl-badge { font-size: 4.5px; color: #92400e; margin-left: 2px; background: #fffbeb; padding: 0 2px; border-radius: 2px; }
        .bg-gray-50 { background: #f9fafb; } .bg-red-50 { background: #fef2f2; }
        .bg-amber-50 { background: #fffbeb; } .bg-green-50 { background: #f0fdf4; } .bg-blue-50 { background: #eff6ff; }
        @page { margin: 3mm; size: A4 landscape; }
        table { page-break-inside: avoid; }
        tr { page-break-inside: avoid; }
        thead { display: table-header-group; }
    </style>
</head>
<body>

<div class="header">
    @if(isset($school) && $school) <div class="school-name">{{ $school->name }}</div> @endif
    <h1>Marks Sheet</h1>
    <div class="class-info">
        Class: <strong>{{ $myclass->name ?? 'N/A' }}</strong> &nbsp;|&nbsp;
        Semester: <strong>{{ $semester->name ?? 'N/A' }}</strong> &nbsp;|&nbsp;
        Session: <strong>{{ $session->name ?? 'N/A' }}</strong>
    </div>
</div>

<div class="student-bar">
    <div><span class="label">Student Name</span><span class="value">{{ $student->studentdb->student_name ?? 'N/A' }}</span></div>
    <div><span class="label">Reg No</span><span class="value">{{ $student->studentdb->student_code ?? 'N/A' }}</span></div>
    <div><span class="label">Roll No</span><span class="value">{{ $student->roll_no }}</span></div>
    <div><span class="label">Board Reg</span><span class="value">{{ $student->studentdb->board_reg_no ?? 'N/A' }}</span></div>
</div>

@php
    $subjectIds = array_keys($marksData);
    $subjectCount = count($subjectIds);
    
    $subjectTotals = [];
    foreach ($subjectIds as $sid) {
        $sm = $marksData[$sid] ?? []; $obt = 0;
        foreach ($sm['exam_marks'] ?? [] as $em) {
            if (isset($em['marks_obtained']) && $em['marks_obtained'] !== null && !$em['is_absent']) { $obt += $em['marks_obtained']; }
        }
        $subjectTotals[$sid] = $obt;
    }
    $additionalSubjectId = null;
    if (!empty($subjectTotals)) { $minVal = min($subjectTotals); foreach ($subjectTotals as $sid => $val) { if ($val == $minVal) { $additionalSubjectId = $sid; break; } } }
    $subjData = []; $overallObt = 0; $overallFull = 500;
    foreach ($subjectIds as $sid) {
        $sm = $marksData[$sid] ?? []; $subjObt = 0; $subjFull = 0;
        foreach ($sm['exam_marks'] ?? [] as $em) {
            if (isset($em['marks_obtained']) && $em['marks_obtained'] !== null && !$em['is_absent']) { $subjObt += $em['marks_obtained']; $subjFull += $em['full_mark']; }
        }
        $subjPct = $subjFull > 0 ? round(($subjObt / $subjFull) * 100, 1) : 0;
        $subjGrade = $calculateGrade($subjPct); $isAdditional = ($sid == $additionalSubjectId);
        $subjData[$sid] = ['obtained' => $subjObt, 'full' => $subjFull > 0 ? $subjFull : 100, 'percentage' => $subjPct, 'grade' => $subjGrade, 'isAdditional' => $isAdditional];
        if (!$isAdditional) { $overallObt += $subjObt; }
    }
    $overallPct = $overallFull > 0 ? round(($overallObt / $overallFull) * 100, 1) : 0;
    $overallGrade = $calculateGrade($overallPct);
@endphp

<table>
    <thead>
        <tr>
            <th class="roll-col" rowspan="2">Roll</th>
            <th class="student-col" rowspan="2">Student</th>
            <th class="subject-col" rowspan="2">Subject</th>
            @foreach($examDetails as $examDetail)
                <th class="exam-col" style="background: #e8f0fe;">
                    {{ Str::limit($examDetail->examName->name ?? 'Exam', 10) }}
                    <div class="exam-sub-header">
                        {{ Str::limit($examDetail->examType->name ?? '', 8) }} &bull;
                        {{ Str::limit($examDetail->examPart->name ?? '', 8) }} &bull;
                        {{ Str::limit($examDetail->examMode->name ?? '', 8) }}
                    </div>
                </th>
            @endforeach
            <th class="subtotal-col" rowspan="2">Sub Total</th>
            <th class="overall-col" rowspan="2">Overall / Result</th>
        </tr>
    </thead>
    <tbody>
        @foreach($subjectIds as $subjectId)
            @php
                $isFirst = ($loop->first);
                $subjectData = $marksData[$subjectId] ?? [];
                $subjInfo = $subjData[$subjectId] ?? [];
                $isAdditional = $subjInfo['isAdditional'] ?? false;
            @endphp
            <tr class="{{ $isFirst ? 'bg-gray-50' : '' }}">
                @if($isFirst)
                <td rowspan="{{ $subjectCount }}" class="mark-cell" style="font-weight:600;font-size:6.5px;vertical-align:middle">{{ $student->roll_no }}</td>
                <td rowspan="{{ $subjectCount }}" class="student-col" style="vertical-align:middle;padding:2px">
                    <div class="student-name">{{ $student->studentdb->student_name ?? '—' }}</div>
                    <div class="student-code">Code: {{ $student->studentdb->student_code ?? '' }}</div>
                    <div class="student-code">Reg: {{ $student->studentdb->board_reg_no ?? '' }}</div>
                </td>
                @endif
                <td class="subject-col {{ $isAdditional ? 'bg-amber-50' : '' }}" style="padding-left:3px">
                    <span class="subject-name">{{ $subjectData['subject_info']->subject->short_name ?? $subjectData['subject_info']->subject->name ?? 'Subj' }}</span>
                    @if($isAdditional) <span class="addl-badge">(Addl)</span> @endif
                </td>
                @foreach($examDetails as $examDetail)
                    @php $md = $subjectData['exam_marks'][$examDetail->id] ?? null; @endphp
                    <td class="mark-cell {{ ($md && isset($md['is_absent']) && $md['is_absent']) ? 'bg-red-50' : '' }}">
                        @if(!$md || !isset($md['exam_setting_id']) || !$md['exam_setting_id']) <span class="na-text">—</span>
                        @elseif(isset($md['is_absent']) && $md['is_absent']) <span class="absent-text">AB</span>
                        @elseif(isset($md['marks_obtained']) && $md['marks_obtained'] !== null)
                            <span class="mark-obtained">{{ (int) round($md['marks_obtained']) }}</span>
                            <span class="mark-full">/{{ $md['full_mark'] }}</span>
                            <span class="grade-text grade-{{ $md['grade'] }}">{{ $md['grade'] }}</span>
                        @else <span class="na-text">—</span> @endif
                    </td>
                @endforeach
                <td class="subtotal-cell bg-green-50">
                    <div class="subtotal-obtained">{{ (int) round($subjInfo['obtained'] ?? 0) }}/{{ $subjInfo['full'] ?? 100 }}</div>
                    <div class="subtotal-pct">{{ $subjInfo['percentage'] ?? 0 }}%</div>
                    <span class="grade-text grade-{{ $subjInfo['grade'] ?? 'N/A' }}">{{ $subjInfo['grade'] ?? 'N/A' }}</span>
                </td>
                @if($isFirst)
                <td rowspan="{{ $subjectCount }}" class="overall-cell" style="vertical-align:middle;padding:3px">
                    <div class="overall-obtained">{{ (int) round($overallObt) }}/{{ $overallFull }}</div>
                    <div class="overall-pct">{{ $overallPct }}%</div>
                    <span class="grade-text grade-{{ $overallGrade }}" style="font-size:8.5px">{{ $overallGrade }}</span>
                    <div style="font-size:5px;margin-top:1px;{{ $overallPct >= 40 ? 'color:#166534' : 'color:#991b1b' }}">{{ $overallPct >= 40 ? 'PASS' : 'FAIL' }}</div>
                </td>
                @endif
            </tr>
        @endforeach
    </tbody>
</table>

<div class="footer">
    <div class="footer-field"><p class="label">Date of Issue</p><p class="signature">{{ date('F d, Y') }}</p></div>
    <div class="footer-field"><p class="label">Controller of Examinations</p><p class="designation">(Signature)</p></div>
    <div class="footer-field"><p class="label">Principal</p><p class="designation">(Signature)</p></div>
</div>

</body>
</html>