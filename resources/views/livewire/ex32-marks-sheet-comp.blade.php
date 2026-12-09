<div class="p-4">

    {{-- Filters --}}
    <div class="bg-white border border-gray-400 p-3 mb-4">
        <table class="w-full text-sm">
            <tr>
                <td class="pr-3 pb-2 w-1/3">
                    <label class="block text-xs font-bold text-gray-700 mb-1 uppercase">Session</label>
                    <select wire:model="selected_session_id"
                            class="w-full text-sm border border-gray-400 px-2 py-1 focus:outline-none focus:border-black">
                        <option value="">— Select Session —</option>
                        @foreach($sessionOptions as $id => $name)
                            <option value="{{ $id }}">{{ $name }}</option>
                        @endforeach
                    </select>
                </td>
                <td class="pr-3 pb-2 w-1/3">
                    <label class="block text-xs font-bold text-gray-700 mb-1 uppercase">Class</label>
                    <select wire:model="selected_myclass_id"
                            class="w-full text-sm border border-gray-400 px-2 py-1 focus:outline-none focus:border-black">
                        <option value="">— Select Class —</option>
                        @foreach($myclassOptions as $id => $name)
                            <option value="{{ $id }}">{{ $name }}</option>
                        @endforeach
                    </select>
                </td>
                <td class="pb-2 w-1/3">
                    <label class="block text-xs font-bold text-gray-700 mb-1 uppercase">Semester</label>
                    <select wire:model="selected_semester_id"
                            class="w-full text-sm border border-gray-400 px-2 py-1 focus:outline-none focus:border-black">
                        <option value="">— Select Semester —</option>
                        @foreach($semesterOptions as $id => $name)
                            <option value="{{ $id }}">{{ $name }}</option>
                        @endforeach
                    </select>
                </td>
            </tr>
            <tr>
                <td colspan="2" class="pr-3 pt-1">
                    <label class="block text-xs font-bold text-gray-700 mb-1 uppercase">Search Student</label>
                    <input type="text"
                           wire:model.debounce.300ms="search"
                           placeholder="Student name or code…"
                           class="w-full text-sm border border-gray-400 px-2 py-1 focus:outline-none focus:border-black" />
                </td>
                <td class="pt-1 align-bottom">
                    <div class="flex flex-wrap gap-2">
                        <button wire:click="loadData"
                                class="px-3 py-1.5 border border-gray-800 bg-gray-800 text-white text-xs font-bold uppercase hover:bg-black">
                            Load Marks Sheet
                        </button>

                        <button wire:click="generateClassPdf"
                                class="px-3 py-1.5 border border-gray-600 bg-white text-gray-800 text-xs font-bold uppercase hover:bg-gray-100 disabled:opacity-50"
                                @if(!$showData || !isset($students) || !count($students)) disabled @endif>
                            Download Class PDF
                        </button>

                        <button wire:click="resetFilters"
                                class="px-3 py-1.5 border border-gray-400 bg-white text-gray-600 text-xs font-bold uppercase hover:bg-gray-100">
                            Reset
                        </button>
                    </div>
                </td>
            </tr>
        </table>
    </div>

    {{-- Marks Sheet Table --}}
    @if($showData && isset($students) && count($students) > 0 && isset($examDetails) && count($examDetails) > 0)

    {{-- Pre-compute footer stats & sort students descending by overall total marks --}}
    @php
        $totalStudents = count($students);
        $totalMarkCount = 0;
        $sumPct = 0;
        $passCount = 0;

        foreach ($students as $student) {
            foreach ($marksData[$student->id] ?? [] as $subjectMarks) {
                foreach ($subjectMarks['exam_marks'] ?? [] as $em) {
                    if (isset($em['marks_obtained']) && $em['marks_obtained'] !== null && !$em['is_absent']) {
                        $totalMarkCount++;
                        $pct = $em['full_mark'] > 0
                            ? round(($em['marks_obtained'] / $em['full_mark']) * 100, 1)
                            : 0;
                        $sumPct += $pct;
                        if ($pct >= 40) $passCount++;
                    }
                }
            }
        }

        $avgPercentage = $totalMarkCount > 0 ? round($sumPct / $totalMarkCount, 1) : 0;
        $passPercentage = $totalMarkCount > 0 ? round(($passCount / $totalMarkCount) * 100, 1) : 0;

        // Distinct exam names for the Exam column
        $distinctExamNames = [];
        foreach ($examDetails as $ed) {
            $eName = $ed->examName->name ?? null;
            if ($eName && !in_array($eName, $distinctExamNames)) {
                $distinctExamNames[] = $eName;
            }
        }
        $examColumnText = !empty($distinctExamNames) ? implode(', ', $distinctExamNames) : '—';

        // Compute each student's overall total and sort descending
        $studentRecords = [];
        foreach ($students as $student) {
            $studentSubjects = isset($marksData[$student->id])
                ? array_keys($marksData[$student->id]) : [];

            $subjectTotals = [];
            foreach ($studentSubjects as $sid) {
                $sm = $marksData[$student->id][$sid] ?? [];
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

            $overallObt = 0;
            $overallFull = 0;
            foreach ($studentSubjects as $sid) {
                if ($sid == $additionalSubjectId) continue;
                $sm = $marksData[$student->id][$sid] ?? [];
                foreach ($sm['exam_marks'] ?? [] as $em) {
                    if (isset($em['exam_setting_id']) && $em['exam_setting_id']) {
                        $overallFull += ($em['full_mark'] ?? 0);
                    }
                    if (isset($em['marks_obtained']) && $em['marks_obtained'] !== null && !$em['is_absent']) {
                        $overallObt += $em['marks_obtained'];
                    }
                }
            }

            $studentRecords[] = [
                'student' => $student,
                'studentSubjects' => $studentSubjects,
                'additionalSubjectId' => $additionalSubjectId,
                'overallObt' => $overallObt,
                'overallFull' => $overallFull > 0 ? $overallFull : 500,
                'hasSubjects' => count($studentSubjects) > 0,
            ];
        }

        usort($studentRecords, function ($a, $b) {
            if ($a['hasSubjects'] !== $b['hasSubjects']) {
                return $b['hasSubjects'] <=> $a['hasSubjects'];
            }
            if ($b['overallObt'] != $a['overallObt']) {
                return $b['overallObt'] <=> $a['overallObt'];
            }
            return ($a['student']->roll_no ?? 0) <=> ($b['student']->roll_no ?? 0);
        });
    @endphp

    <div class="bg-white border border-gray-400">
        {{-- Classic Header Bar --}}
        <div class="px-4 py-3 bg-gray-100 border-b border-gray-400 flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-base font-bold text-gray-900 uppercase">
                    Marks Sheet: {{ $myclassOptions[$selected_myclass_id] ?? 'Class' }} / {{ $semesterOptions[$selected_semester_id] ?? 'Semester' }}
                </h2>
                <p class="text-xs text-gray-700">
                    Session: <strong>{{ $sessionOptions[$selected_session_id] ?? '' }}</strong> | Total Students: <strong>{{ $totalStudents }}</strong> | Sorted by: <strong>Total Marks (High to Low)</strong>
                </p>
            </div>
            <button wire:click="generateClassPdf"
                    class="px-3 py-1.5 border border-gray-700 bg-white text-gray-900 text-xs font-bold uppercase hover:bg-gray-200">
                Download Class PDF
            </button>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full border-collapse border border-gray-400 text-xs">
                {{-- THEAD --}}
                <thead>
                    <tr class="bg-gray-200 text-gray-900">
                        <th class="px-2 py-2 text-center font-bold uppercase border border-gray-400 w-12">
                            Rank
                        </th>
                        <th class="px-2 py-2 text-center font-bold uppercase border border-gray-400 w-12">
                            Roll
                        </th>
                        <th class="px-3 py-2 text-left font-bold uppercase border border-gray-400 min-w-[160px]">
                            Student
                        </th>
                        <th class="px-3 py-2 text-center font-bold uppercase border border-gray-400 min-w-[110px]">
                            Exam
                        </th>
                        <th colspan="6" class="px-3 py-2 text-center font-bold uppercase border border-gray-400">
                            Subjects &amp; Marks Obtained (6 Columns)
                        </th>
                        <th class="px-2 py-2 text-center font-bold uppercase border border-gray-400 min-w-[100px]">
                            Total Marks / Result
                        </th>
                        <th class="px-2 py-2 text-center font-bold uppercase border border-gray-400 min-w-[105px]">
                            Action
                        </th>
                    </tr>
                </thead>

                {{-- TBODY --}}
                <tbody>
                    @foreach($studentRecords as $rankIndex => $record)
                    @php
                        $student = $record['student'];
                        $studentSubjects = $record['studentSubjects'];
                        $additionalSubjectId = $record['additionalSubjectId'];
                        $overallObt = $record['overallObt'];
                        $overallFull = $record['overallFull'];
                        $subjectCount = count($studentSubjects);
                        $rank = $rankIndex + 1;

                        // Pad subjects list to 6 columns
                        $paddedSubjects = array_pad(array_slice($studentSubjects, 0, 6), 6, null);

                        $overallPct = $overallFull > 0 ? round(($overallObt / $overallFull) * 100, 1) : 0;
                        $overallGrade = $this->calculateGrade($overallPct);
                        $overallPass = $overallPct >= 40;
                    @endphp

                    @if($subjectCount > 0)
                        {{-- Sub-Row 1: Student Info (rowspan=2), Exam (rowspan=2), 6 Subject Headers, Total (rowspan=2), Action (rowspan=2) --}}
                        <tr class="border-t-2 border-gray-700 bg-gray-100">
                            <td rowspan="2"
                                class="px-2 py-2 text-center text-gray-900 font-bold border border-gray-400 align-middle bg-white">
                                #{{ $rank }}
                            </td>
                            <td rowspan="2"
                                class="px-2 py-2 text-center text-gray-800 font-bold border border-gray-400 align-middle bg-white">
                                {{ $student->roll_no }}
                            </td>
                            <td rowspan="2"
                                class="px-3 py-2 border border-gray-400 align-middle bg-white">
                                <div class="font-bold text-gray-900">
                                    {{ $student->studentdb->student_name ?? '—' }}
                                </div>
                                <div class="text-gray-600 text-[11px]">
                                    Code: {{ $student->studentdb->student_code ?? '' }}
                                </div>
                                <div class="text-gray-600 text-[11px]">
                                    Reg No: {{ $student->studentdb->board_reg_no ?? '' }}
                                </div>
                                <button wire:click="setSelectedStudentForDetail({{ $student->id }})"
                                        class="mt-1 text-[11px] text-gray-800 underline hover:text-black">
                                    View Detail
                                </button>
                            </td>
                            <td rowspan="2"
                                class="px-2 py-2 text-center font-bold text-gray-900 border border-gray-400 align-middle bg-white">
                                {{ $examColumnText }}
                            </td>

                            {{-- 6 Subject Columns --}}
                            @foreach($paddedSubjects as $subjectId)
                            @if($subjectId !== null)
                                @php
                                    $subjectMarks = $marksData[$student->id][$subjectId] ?? null;
                                    $subjectInfo = $subjectMarks['subject_info'] ?? null;
                                    $isAdditional = ($subjectId == $additionalSubjectId);
                                @endphp
                                <th class="px-2 py-1.5 text-center font-bold text-gray-900 border border-gray-400 min-w-[100px] {{ $isAdditional ? 'bg-gray-200 italic' : 'bg-gray-100' }}">
                                    {{ $subjectInfo->subject->short_name
                                       ?? $subjectInfo->subject->name
                                       ?? 'Subj '.$subjectId }}
                                    @if($isAdditional)
                                        <span class="text-[10px] font-normal text-gray-700 ml-0.5">(Addl)</span>
                                    @endif
                                </th>
                            @else
                                <th class="px-2 py-1.5 text-center font-normal text-gray-400 border border-gray-400 min-w-[100px] bg-gray-50">
                                    —
                                </th>
                            @endif
                            @endforeach

                            {{-- Total Marks / Result (rowspan=2) --}}
                            <td rowspan="2"
                                class="px-2 py-2 text-center align-middle border border-gray-400 bg-gray-50">
                                <div class="font-bold text-gray-900 text-sm">
                                    {{ (int) round($overallObt) }}/{{ (int) round($overallFull) }}
                                </div>
                                <div class="text-gray-700">{{ $overallPct }}%</div>
                                <div class="font-bold text-gray-900 mt-0.5">Grade: {{ $overallGrade }}</div>
                                <div class="mt-1">
                                    <span class="inline-block border border-gray-700 px-1.5 py-0.5 text-[10px] font-bold {{ $overallPass ? 'bg-white text-gray-900' : 'bg-gray-800 text-white' }}">
                                        {{ $overallPass ? 'PASS' : 'FAIL' }}
                                    </span>
                                </div>
                            </td>

                            {{-- Action Column (rowspan=2) --}}
                            <td rowspan="2"
                                class="px-2 py-2 text-center align-middle border border-gray-400 bg-white">
                                <button wire:click="generateStudentPdf({{ $student->id }})"
                                        class="px-2.5 py-1.5 text-xs font-bold text-gray-900 bg-white border border-gray-700 hover:bg-gray-200 disabled:opacity-50"
                                        @if($generatingPdfForStudent == $student->id) disabled @endif>
                                    @if($generatingPdfForStudent == $student->id)
                                        Generating...
                                    @else
                                        Download Marks Sheet
                                    @endif
                                </button>
                            </td>
                        </tr>

                        {{-- Sub-Row 2: Corresponding Marks Obtained / Subject Full Marks in the 6 Subject Columns --}}
                        <tr class="bg-white hover:bg-gray-50">
                            @foreach($paddedSubjects as $subjectId)
                            @if($subjectId !== null)
                                @php
                                    $subjectMarks = $marksData[$student->id][$subjectId] ?? null;
                                    $isAdditional = ($subjectId == $additionalSubjectId);

                                    $subjObt = 0;
                                    $subjFull = 0;
                                    $hasAnyMark = false;
                                    $isAllAbsent = true;
                                    $hasExamSetting = false;

                                    foreach ($examDetails as $ed) {
                                        $md = $subjectMarks['exam_marks'][$ed->id] ?? null;
                                        if ($md && isset($md['exam_setting_id']) && $md['exam_setting_id']) {
                                            $hasExamSetting = true;
                                            $subjFull += ($md['full_mark'] ?? 0);
                                            if (isset($md['is_absent']) && $md['is_absent']) {
                                                // absent in this exam part
                                            } elseif (isset($md['marks_obtained']) && $md['marks_obtained'] !== null) {
                                                $subjObt += $md['marks_obtained'];
                                                $hasAnyMark = true;
                                                $isAllAbsent = false;
                                            } else {
                                                $isAllAbsent = false;
                                            }
                                        }
                                    }
                                @endphp
                                <td class="px-2 py-2 text-center align-middle border border-gray-400 {{ $isAdditional ? 'bg-gray-50' : 'bg-white' }}">
                                    @if(!$hasExamSetting)
                                        <span class="text-gray-400">—</span>
                                    @elseif($isAllAbsent && !$hasAnyMark)
                                        <span class="font-bold text-gray-800">AB</span><span class="text-gray-600">/{{ (int) round($subjFull) }}</span>
                                    @elseif($hasAnyMark)
                                        <span class="font-bold text-gray-900 text-sm">{{ (int) round($subjObt) }}/{{ (int) round($subjFull) }}</span>
                                    @else
                                        <span class="text-gray-400">—/{{ (int) round($subjFull) }}</span>
                                    @endif
                                </td>
                            @else
                                <td class="px-2 py-2 text-center text-gray-400 border border-gray-400 bg-gray-50">
                                    —
                                </td>
                            @endif
                            @endforeach
                        </tr>

                    @else
                    {{-- No subjects enrolled --}}
                    <tr class="border-t-2 border-gray-700">
                        <td class="px-2 py-2 text-center text-gray-900 font-bold border border-gray-400">
                            #{{ $rank }}
                        </td>
                        <td class="px-2 py-2 text-center text-gray-800 font-bold border border-gray-400">
                            {{ $student->roll_no }}
                        </td>
                        <td class="px-3 py-2 border border-gray-400">
                            <div class="font-bold text-gray-900">
                                {{ $student->studentdb->student_name ?? '—' }}
                            </div>
                        </td>
                        <td class="px-2 py-2 text-center font-bold text-gray-900 border border-gray-400">
                            {{ $examColumnText }}
                        </td>
                        <td colspan="8"
                            class="px-3 py-2 text-center text-gray-500 italic border border-gray-400">
                            No subjects enrolled
                        </td>
                    </tr>
                    @endif
                    @endforeach
                </tbody>

                {{-- TFOOT --}}
                <tfoot>
                    <tr class="bg-gray-200 font-bold text-gray-900">
                        <td colspan="4" class="px-3 py-2 text-right border border-gray-400">
                            Class Overview — {{ $totalStudents }} Students
                        </td>
                        <td colspan="6" class="px-3 py-2 text-center border border-gray-400">
                            Overall Subject Average: {{ $avgPercentage }}%
                        </td>
                        <td class="px-2 py-2 text-center border border-gray-400">
                            Pass: {{ $passPercentage }}%<br>
                            <span class="font-normal">({{ $passCount }}/{{ $totalMarkCount }})</span>
                        </td>
                        <td class="px-2 py-2 text-center border border-gray-400">
                            —
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>

        {{-- Summary Stat Table --}}
        <div class="p-3 border-t border-gray-400 bg-gray-50">
            <table class="w-full border-collapse border border-gray-400 text-center text-xs">
                <thead>
                    <tr class="bg-gray-200 text-gray-800 uppercase">
                        <th class="border border-gray-400 py-1.5 px-2">Total Students</th>
                        <th class="border border-gray-400 py-1.5 px-2">Total Exams</th>
                        <th class="border border-gray-400 py-1.5 px-2">Class Average</th>
                        <th class="border border-gray-400 py-1.5 px-2">Pass Rate</th>
                    </tr>
                </thead>
                <tbody>
                    <tr class="bg-white font-bold text-sm text-gray-900">
                        <td class="border border-gray-400 py-2 px-2">{{ $totalStudents }}</td>
                        <td class="border border-gray-400 py-2 px-2">{{ count($examDetails) }}</td>
                        <td class="border border-gray-400 py-2 px-2">{{ $avgPercentage }}%</td>
                        <td class="border border-gray-400 py-2 px-2">{{ $passPercentage }}%</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    @elseif($showData)
        <div class="bg-white border border-gray-400 p-8 text-center text-gray-600 text-sm">
            No data found. Check that students are enrolled, exam settings are configured, and marks are entered.
        </div>
    @else
        <div class="bg-white border border-gray-400 p-8 text-center text-gray-600 text-sm">
            Select Session, Class, and Semester above, then click "Load Marks Sheet".
        </div>
    @endif

{{-- Student Detail Modal --}}
@if($selectedStudentForDetail)
<div wire:ignore.self class="fixed inset-0 z-50 overflow-y-auto">
    <div class="flex min-h-full items-center justify-center p-4">
        <div class="fixed inset-0 bg-black/50" wire:click="selectedStudentForDetail = null"></div>
        <div class="relative bg-white border-2 border-gray-700 max-w-4xl w-full max-h-[90vh] overflow-hidden">
            <div class="flex items-center justify-between px-4 py-2.5 bg-gray-200 border-b border-gray-400">
                <h3 class="text-sm font-bold text-gray-900 uppercase">Student Marks Detail</h3>
                <button wire:click="selectedStudentForDetail = null"
                        class="text-gray-800 hover:text-black font-bold text-lg leading-none">&times;</button>
            </div>
            <div class="p-4 overflow-y-auto max-h-[75vh]">
                @php
                    $student = $students->firstWhere('id', $selectedStudentForDetail);
                    if ($student) {
                        $studentSubjects = array_keys($marksData[$student->id] ?? []);
                        $total = $this->calculateStudentTotal($student->id);
                    }
                @endphp
                @if($student)
                {{-- Classic Tabular Student Bio-Data --}}
                <table class="w-full border-collapse border border-gray-400 text-xs mb-4">
                    <tr>
                        <th class="border border-gray-400 bg-gray-100 px-2 py-1.5 text-left w-1/6">Name</th>
                        <td class="border border-gray-400 px-2 py-1.5 font-bold w-2/6">{{ $student->studentdb->student_name }}</td>
                        <th class="border border-gray-400 bg-gray-100 px-2 py-1.5 text-left w-1/6">Code</th>
                        <td class="border border-gray-400 px-2 py-1.5 font-bold w-2/6">{{ $student->studentdb->student_code }}</td>
                    </tr>
                    <tr>
                        <th class="border border-gray-400 bg-gray-100 px-2 py-1.5 text-left">Roll No</th>
                        <td class="border border-gray-400 px-2 py-1.5 font-bold">{{ $student->roll_no }}</td>
                        <th class="border border-gray-400 bg-gray-100 px-2 py-1.5 text-left">Reg No</th>
                        <td class="border border-gray-400 px-2 py-1.5 font-bold">{{ $student->studentdb->board_reg_no }}</td>
                    </tr>
                    <tr>
                        <th class="border border-gray-400 bg-gray-100 px-2 py-1.5 text-left">Overall Result</th>
                        <td colspan="3" class="border border-gray-400 px-2 py-1.5">
                            <strong>{{ (int)round($total['total_obtained']) }}/{{ $total['total_full'] }} ({{ $total['percentage'] }}%)</strong>
                            &nbsp;|&nbsp; Grade: <strong>{{ $total['grade'] }}</strong>
                            &nbsp;|&nbsp; Status:
                            <span class="font-bold underline">
                                {{ $total['percentage'] >= 40 ? 'PASS' : 'FAIL' }}
                            </span>
                        </td>
                    </tr>
                </table>

                {{-- Classic Tabular Subject Breakdown --}}
                <div class="overflow-x-auto">
                    <table class="w-full border-collapse border border-gray-400 text-xs">
                        <thead>
                            <tr class="bg-gray-200 text-gray-900">
                                <th class="px-3 py-2 text-left font-bold uppercase border border-gray-400">Subject</th>
                                @foreach($examDetails as $examDetail)
                                <th class="px-2 py-1.5 text-center border border-gray-400 min-w-[80px]">
                                    <div class="font-bold">{{ $examDetail->examName->name ?? '—' }}</div>
                                    <div class="text-gray-600 font-normal text-[9px]">
                                        {{ $examDetail->examType->name ?? '' }} · {{ $examDetail->examPart->name ?? '' }} · {{ $examDetail->examMode->name ?? '' }}
                                    </div>
                                </th>
                                @endforeach
                                <th class="px-3 py-2 text-center font-bold uppercase border border-gray-400">Sub Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($studentSubjects as $subjectId)
                            @php
                                $subjectMarks = $marksData[$student->id][$subjectId] ?? null;
                                $subjectInfo = $subjectMarks['subject_info'] ?? null;
                                $subjObt = 0;
                                $subjFull = 0;
                                foreach ($examDetails as $ed) {
                                    $md = $subjectMarks['exam_marks'][$ed->id] ?? null;
                                    if ($md && isset($md['exam_setting_id']) && $md['exam_setting_id']) {
                                        $subjFull += ($md['full_mark'] ?? 0);
                                    }
                                    if ($md && isset($md['marks_obtained']) && $md['marks_obtained'] !== null && !$md['is_absent']) {
                                        $subjObt += $md['marks_obtained'];
                                    }
                                }
                                $subjPct = $subjFull > 0 ? round(($subjObt / $subjFull) * 100, 1) : 0;
                                $subjGrade = $this->calculateGrade($subjPct);
                            @endphp
                            <tr class="hover:bg-gray-50">
                                <td class="px-3 py-1.5 border border-gray-400 font-medium text-gray-900">
                                    {{ $subjectInfo->subject->short_name ?? $subjectInfo->subject->name ?? 'Subj '.$subjectId }}
                                </td>
                                @foreach($examDetails as $examDetail)
                                @php $md = $subjectMarks['exam_marks'][$examDetail->id] ?? null; @endphp
                                <td class="px-2 py-1.5 text-center border border-gray-400">
                                    @if(!$md || !isset($md['exam_setting_id']) || !$md['exam_setting_id'])
                                        <span class="text-gray-400">—</span>
                                    @elseif(isset($md['is_absent']) && $md['is_absent'])
                                        <span class="font-bold text-gray-800">AB</span>
                                    @elseif(isset($md['marks_obtained']) && $md['marks_obtained'] !== null)
                                        <span class="font-bold text-gray-900">{{ (int)round($md['marks_obtained']) }}</span><span class="text-gray-600">/{{ $md['full_mark'] }}</span>
                                        <span class="text-[10px] text-gray-700 ml-0.5">[{{ $md['grade'] }}]</span>
                                    @else
                                        <span class="text-gray-400">—</span>
                                    @endif
                                </td>
                                @endforeach
                                <td class="px-3 py-1.5 text-center border border-gray-400 bg-gray-50">
                                    <div class="font-bold text-gray-900">{{ (int)round($subjObt) }}/{{ (int)round($subjFull) }}</div>
                                    <div class="text-[10px] text-gray-700">{{ $subjPct }}% ({{ $subjGrade }})</div>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endif
