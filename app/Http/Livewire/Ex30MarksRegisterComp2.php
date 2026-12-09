<?php

namespace App\Http\Livewire;

use App\Models\Ex30MarksEntry;
use App\Models\Ex25Settings;
use App\Models\Bs11Studentcr;
use App\Models\Bs12StudentdbSubject;
use App\Models\Bs09MyclassSemester;
use App\Models\Session;
use App\Models\School;
use App\Models\Bs04Myclass;
use App\Models\Bs05Semester;
use App\Models\Bs07Subject;
use App\Models\Ex24Detail;
use Livewire\Component;
use PDF;


class Ex30MarksRegisterComp2 extends Component
{
    // Filters
    public $selected_myclass_id;
    public $search = '';
    public $perPage = 10;

    // Auto-selected values
    public $selected_session_id;
    public $selected_school_id;

    // Options
    public $myclassOptions = [];

    // Data
    public $students;
    public $subjects = [];
    public $examDetails = [];
    public $marksData = [];
    public $studentSubjectCounts = [];

    public function generatePdf($myclassId = null)
    {
        ini_set('max_execution_time', 300);
        // Resolve IDs from auth and active session (not from component state)
        $activeSession = Session::active()->first();
        $sessionId = $activeSession ? $activeSession->id : null;
        $schoolId = auth()->user()->school_id;
        $myclassId = $myclassId ?: $this->selected_myclass_id ?: request()->route('myclassId');

        if (!$sessionId || !$schoolId || $myclassId === null) {
            abort(400, 'Missing required parameters for PDF generation.');
        }

        // Fetch school, session, class
        $school  = School::find($schoolId);
        $session = Session::find($sessionId);
        $myclass = Bs04Myclass::find($myclassId);

        // 1. Get students
        $students = Bs11Studentcr::with(['studentdb', 'currentMyclass', 'currentSection', 'currentSemester'])
            ->where('session_id', $sessionId)
            ->where('school_id', $schoolId)
            ->where('current_myclass_id', $myclassId)
            ->where('is_active', 1)
            ->orderBy('roll_no', 'asc')
            ->get();

        $examDetails = collect();
        $examSettings = collect();
        $examSettingsBySubject = collect();
        $examSettingsByDetail = collect();
        $studentSubjects = collect();
        $allMarks = collect();

        if ($students->isNotEmpty()) {
            // 2. Exam settings from Ex25Settings
            $allowedSemesters = Bs09MyclassSemester::where('myclass_id', $myclassId)
                ->where('session_id', $sessionId)
                ->where('school_id', $schoolId)
                ->pluck('semester_id');

            $examSettings = Ex25Settings::with(['examDetail', 'subject'])
                ->where('myclass_id', $myclassId)
                ->whereIn('semester_id', $allowedSemesters)
                ->where('session_id', $sessionId)
                ->where('school_id', $schoolId)
                ->where('is_active', 1)
                ->get();

            $examSettingsByDetail = $examSettings->groupBy('exam_detail_id');
            $examSettingsBySubject = $examSettings->groupBy('subject_id');
            $examDetailIds = $examSettingsByDetail->keys();

            $examDetails = Ex24Detail::with(['examName', 'examType', 'examPart', 'examMode', 'semester'])
                ->whereIn('id', $examDetailIds)
                ->where('is_active', 1)
                ->orderBy('id', 'ASC')
                ->get();

            // 3. Student subjects
            $studentdbIds = $students->pluck('studentdb_id')->unique();
            $studentSubjects = Bs12StudentdbSubject::with(['subject'])
                ->whereIn('studentdb_id', $studentdbIds)
                ->where('is_active', 1)
                ->get()
                ->groupBy('studentdb_id');

            // 4. All marks entries
            $studentcrIds = $students->pluck('id');
            $allMarks = Ex30MarksEntry::whereIn('studentcr_id', $studentcrIds)
                ->where('session_id', $sessionId)
                ->where('school_id', $schoolId)
                ->get()
                ->groupBy('studentcr_id');
        }

        // 5. Compute footer stats & prepare student records sorted by total obtained marks descending
        $totalStudents  = $students->count();
        $totalMarkCount = 0;
        $sumPct         = 0;
        $passCount      = 0;
        $examColCount   = count($examDetails);

        // Exam names label for the Exam column
        $examNamesList = $examDetails->map(function ($ed) {
            return $ed->examName->name ?? '-';
        })->filter()->unique()->implode(', ');
        if ($examNamesList === '') {
            $examNamesList = '—';
        }

        // Determine maximum subjects across students (minimum 6 columns)
        $maxSubjects = 6;
        foreach ($students as $st) {
            $cnt = $studentSubjects->get($st->studentdb_id, collect())->count();
            if ($cnt > $maxSubjects) {
                $maxSubjects = $cnt;
            }
        }

        // Pre-calculate each student's data for descending sort by total obtained marks
        $preparedStudents = [];
        foreach ($students as $student) {
            $studentcrId = $student->id;
            $studentdbId = $student->studentdb_id;
            $subjectsOpted = $studentSubjects->get($studentdbId, collect());
            $studentMarks = $allMarks->get($studentcrId, collect());

            $subjectRecords = [];
            $subjectTotals = [];

            foreach ($subjectsOpted as $so) {
                $sid = $so->subject_id;
                $subjName = $so->subject->short_name ?? $so->subject->subject_code ?? ('Subj ' . $sid);

                // Collect full_mark directly from Ex25Settings for this subject
                $subjSettings = $examSettingsBySubject->get($sid, collect());
                $subjFull = 0;
                $hasAnySetting = false;
                foreach ($examDetails as $ed) {
                    $setting = $subjSettings->firstWhere('exam_detail_id', $ed->id);
                    if ($setting) {
                        $hasAnySetting = true;
                        $subjFull += (float) ($setting->full_mark ?? 0);
                    }
                }

                // Collect obtained marks for this subject across active exam details
                $subjObt = 0;
                $hasAnyMark = false;
                $isAllAbsent = true;
                $hasAnyAbsent = false;

                foreach ($examDetails as $ed) {
                    $setting = $subjSettings->firstWhere('exam_detail_id', $ed->id);
                    $me = $studentMarks
                        ->where('exam_detail_id', $ed->id)
                        ->where('subject_id', $sid)
                        ->first();

                    if ($me) {
                        $isAb = (bool) ($me->is_absent ?? ($me->marks_obtained == -99));
                        if ($isAb) {
                            $hasAnyAbsent = true;
                        } elseif ($me->marks_obtained !== null) {
                            $hasAnyMark = true;
                            $isAllAbsent = false;
                            $subjObt += (float) $me->marks_obtained;

                            // Update global footer statistics using Ex25Settings full_mark
                            $edFull = $setting ? (float) ($setting->full_mark ?? 0) : 0;
                            $totalMarkCount++;
                            $pct = $edFull > 0 ? round(($me->marks_obtained / $edFull) * 100, 1) : 0;
                            $sumPct += $pct;
                            if ($pct >= 40) {
                                $passCount++;
                            }
                        }
                    }
                }

                $subjectTotals[$sid] = $subjObt;
                $subjectRecords[] = [
                    'subject_id' => $sid,
                    'name'       => $subjName,
                    'obtained'   => $subjObt,
                    'full_mark'  => $subjFull,
                    'has_setting'=> $hasAnySetting,
                    'has_mark'   => $hasAnyMark,
                    'is_absent'  => ($hasAnyAbsent && $isAllAbsent),
                ];
            }

            // Identify additional subject (lowest obtained marks if more than 5 subjects)
            $additionalSubjectId = null;
            if (count($subjectTotals) > 5) {
                $minVal = min($subjectTotals);
                foreach ($subjectTotals as $sid => $val) {
                    if ($val == $minVal) {
                        $additionalSubjectId = $sid;
                        break;
                    }
                }
            }

            // Calculate overall obtained marks and overall full_mark from subjects' full_mark
            $overallObt = 0;
            $overallFull = 0;
            foreach ($subjectRecords as &$sr) {
                $sr['is_additional'] = ($sr['subject_id'] == $additionalSubjectId);
                if ($sr['is_additional']) {
                    continue;
                }
                $overallObt += $sr['obtained'];
                $overallFull += $sr['full_mark'];
            }
            unset($sr);

            $overallPct = $overallFull > 0 ? round(($overallObt / $overallFull) * 100, 1) : 0;
            $overallGrade = $this->calculateGrade($overallPct);
            $overallPass = ($overallFull > 0 && $overallPct >= 40);

            $preparedStudents[] = [
                'student'      => $student,
                'roll_no'      => $student->roll_no,
                'name'         => $student->studentdb->student_name ?? '—',
                'reg_no'       => $student->studentdb->board_reg_no ?? '—',
                'class_sec'    => trim(($student->currentMyclass->name ?? '') . ' ' . '__'),
                'subjects'     => $subjectRecords,
                'overall_obt'  => $overallObt,
                'overall_full' => $overallFull,
                'overall_pct'  => $overallPct,
                'overall_grade'=> $overallGrade,
                'overall_pass' => $overallPass,
            ];
        }

        // Sort in descending order of total obtained marks (roll_no ascending tie-breaker)
        usort($preparedStudents, function ($a, $b) {
            if ($b['overall_obt'] != $a['overall_obt']) {
                return ($b['overall_obt'] > $a['overall_obt']) ? 1 : -1;
            }
            return $a['roll_no'] <=> $b['roll_no'];
        });

        // Start building HTML chunks
        $chunks = [];

        $schoolName  = $school ? e($school->name) : 'School';
        $className   = $myclass ? e($myclass->name) : '—';
        $sessionName = $session ? e($session->name) : '—';

        $chunks[] = '<!DOCTYPE html><html><head><meta charset="UTF-8">'
            . '<style>'
            . 'body{font-family:DejaVu Serif,Georgia,serif;font-size:9.5px;color:#111;margin:0;padding:6px}'
            . '.hdr{text-align:center;border-bottom:1.5px solid #222;padding-bottom:4px;margin-bottom:6px}'
            . '.hdr h1{font-size:14px;margin:0;text-transform:uppercase;letter-spacing:0.5px}'
            . '.hdr p{font-size:9px;margin:2px 0 0;color:#333}'
            . 'table{width:100%;border-collapse:collapse;table-layout:fixed}'
            . 'th,td{border:1px solid #555;padding:2.5px 3.5px;word-wrap:break-word}'
            . 'thead th{background:#e5e7eb;color:#111;font-weight:bold;font-size:8.5px;text-transform:uppercase;text-align:center}'
            . '.c-center{text-align:center;vertical-align:middle}'
            . '.c-left{text-align:left;vertical-align:middle}'
            . '.r-top td{border-top:1.5px solid #222}'
            . '.r-subj td{background:#f3f4f6;font-weight:bold;font-size:8.5px;text-align:center;color:#111}'
            . '.r-subj td.addl{background:#e5e7eb;font-style:italic}'
            . '.r-mark td{background:#ffffff;text-align:center;font-size:9px}'
            . '.mo{font-weight:bold;color:#000}'
            . '.mf{color:#444;font-size:8px}'
            . '.ab{font-weight:bold;color:#111}'
            . '.ns{color:#888}'
            . '.tot-cell{background:#f9fafb;text-align:center;vertical-align:middle}'
            . '.tot-val{font-weight:bold;font-size:10px;color:#000}'
            . '.tot-sub{font-size:8px;color:#333}'
            . '.badge{display:inline-block;border:1px solid #222;padding:0 3px;font-size:7.5px;font-weight:bold;margin-top:1px}'
            . '.badge-fail{background:#222;color:#fff}'
            . 'tfoot td{background:#e5e7eb;border-top:1.5px solid #222;font-weight:bold;font-size:8.5px;text-align:center}'
            . '</style></head><body>'
            . '<div class="hdr">'
            . '<h1>' . $schoolName . '</h1>'
            . '<p><strong>MARKS REGISTER (MERIT LIST)</strong> &nbsp;|&nbsp; Class: <strong>' . $className . '</strong> &nbsp;|&nbsp; Session: <strong>' . $sessionName . '</strong> &nbsp;|&nbsp; Students: <strong>' . $totalStudents . '</strong></p>'
            . '</div>';

        if ($totalStudents > 0 && $examColCount > 0) {
            $chunks[] = '<table><thead><tr>'
                . '<th style="width:26px">Rank</th>'
                . '<th style="width:26px">Roll</th>'
                . '<th style="width:110px;text-align:left">Student</th>'
                . '<th style="width:65px">Exam</th>'
                . '<th colspan="' . $maxSubjects . '">Subjects &amp; Obtained / Full Marks</th>'
                . '<th style="width:72px">Total / Grade</th>'
                . '</tr></thead><tbody>';

            $rank = 1;
            foreach ($preparedStudents as $item) {
                $rollNo       = e($item['roll_no']);
                $studentName  = e($item['name']);
                $studentRegNo = e($item['reg_no']);
                $studentClass = e($item['class_sec']);
                $subjList     = $item['subjects'];
                $subjCount    = count($subjList);

                // Row 1: Student info (rowspan=2), Exam (rowspan=2), Subject Names (maxSubjects cols), Total/Grade (rowspan=2)
                $row1 = '<tr class="r-top r-subj">'
                    . '<td rowspan="2" class="c-center" style="background:#fff;font-weight:bold">#' . $rank . '</td>'
                    . '<td rowspan="2" class="c-center" style="background:#fff">' . $rollNo . '</td>'
                    . '<td rowspan="2" class="c-left" style="background:#fff;font-weight:normal">'
                    . '<div style="font-weight:bold;font-size:9px">' . $studentName . '</div>'
                    . '<div style="font-size:7.5px;color:#444">Class: ' . $studentClass . '</div>'
                    . '<div style="font-size:7.5px;color:#444">Reg: ' . $studentRegNo . '</div>'
                    . '</td>'
                    . '<td rowspan="2" class="c-center" style="background:#fff;font-weight:bold;font-size:8.5px">' . e($examNamesList) . '</td>';

                if ($subjCount > 0) {
                    for ($i = 0; $i < $maxSubjects; $i++) {
                        if (isset($subjList[$i])) {
                            $sr = $subjList[$i];
                            $addlTag = $sr['is_additional'] ? ' (Addl)' : '';
                            $row1 .= '<td class="' . ($sr['is_additional'] ? 'addl' : '') . '">'
                                . e($sr['name']) . $addlTag
                                . '</td>';
                        } else {
                            $row1 .= '<td class="ns">—</td>';
                        }
                    }
                } else {
                    $row1 .= '<td colspan="' . $maxSubjects . '" style="font-style:italic;font-weight:normal;color:#666">No subjects enrolled</td>';
                }

                // Total Obtained / Full Marks (from Ex25Settings), Percentage & Grade
                $totObtStr  = (int) round($item['overall_obt']);
                $totFullStr = (int) round($item['overall_full']);
                $totPctStr  = $item['overall_pct'] . '%';
                $totGrdStr  = e($item['overall_grade']);
                // $passBadge  = $item['overall_pass']
                //     ? '<span class="badge">PASS</span>'
                //     : '<span class="badge badge-fail">FAIL</span>';

                $row1 .= '<td rowspan="2" class="tot-cell">'
                    . '<div class="tot-val">' . $totObtStr . '<span class="mf">/' . $totFullStr . '</span></div>'
                    // . '<div class="tot-sub">' . $totPctStr . ' | <strong>' . $totGrdStr . '</strong></div>'
                    // . $passBadge
                    . '</td></tr>';

                // Row 2: Corresponding Obtained Marks / Full Mark (from Ex25Settings)
                $row2 = '<tr class="r-mark">';
                if ($subjCount > 0) {
                    for ($i = 0; $i < $maxSubjects; $i++) {
                        if (isset($subjList[$i])) {
                            $sr = $subjList[$i];
                            $fmStr = (int) round($sr['full_mark']);
                            if (!$sr['has_setting']) {
                                $row2 .= '<td class="ns">—</td>';
                            } elseif ($sr['is_absent']) {
                                $row2 .= '<td><span class="ab">AB</span><span class="mf">/' . $fmStr . '</span></td>';
                            } elseif ($sr['has_mark']) {
                                $row2 .= '<td><span class="mo">' . (int) round($sr['obtained']) . '</span><span class="mf">/' . $fmStr . '</span></td>';
                            } else {
                                $row2 .= '<td><span class="ns">—</span><span class="mf">/' . $fmStr . '</span></td>';
                            }
                        } else {
                            $row2 .= '<td class="ns">—</td>';
                        }
                    }
                } else {
                    $row2 .= '<td colspan="' . $maxSubjects . '" class="ns">—</td>';
                }
                $row2 .= '</tr>';

                $chunks[] = $row1 . $row2;
                $rank++;
            }

            // Footer summary stats
            $avgPercentage  = $totalMarkCount > 0 ? round($sumPct / $totalMarkCount, 1) : 0;
            $passPercentage = $totalMarkCount > 0 ? round(($passCount / $totalMarkCount) * 100, 1) : 0;

            $chunks[] = '</tbody><tfoot><tr>'
                . '<td colspan="4" style="text-align:right">Class Summary (' . $totalStudents . ' Students)</td>'
                . '<td colspan="' . $maxSubjects . '">Class Average: ' . $avgPercentage . '% &nbsp;|&nbsp; Exam(s): ' . e($examNamesList) . '</td>'
                . '<td>Pass: ' . $passPercentage . '% (' . $passCount . '/' . $totalMarkCount . ')</td>'
                . '</tr></tfoot></table>';

        } else {
            $chunks[] = '<p style="text-align:center;color:#555;padding:16px;font-style:italic">No data found.</p>';
        }

        $chunks[] = '</body></html>';

        // Generate PDF by writing chunks
        $mpdf = new \Mpdf\Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4-P',
            'margin_left' => 6,
            'margin_right' => 6,
            'margin_top' => 6,
            'margin_bottom' => 6,
        ]);

        foreach ($chunks as $chunk) {
            $mpdf->WriteHTML($chunk);
        }

        return response()->streamDownload(function () use ($mpdf) {
            echo $mpdf->Output('', 'S');
        }, 'marks-register.pdf');
    }



    protected function rules()
    {
        return [
            'selected_myclass_id' => 'required|exists:bs04_myclasses,id',
        ];
    }

    public function mount($myclassId = null)
    {
        // Auto-select active session and user's school
        $activeSession = Session::active()->first();
        $this->selected_session_id = $activeSession ? $activeSession->id : null;
        $this->selected_school_id = auth()->user()->school_id;

        $this->loadOptions();

        // Set class from URL parameter
        if ($myclassId && isset($this->myclassOptions[$myclassId])) {
            $this->selected_myclass_id = $myclassId;
        }
    }

    public function render()
    {
        $this->loadOptions();

        // Only load data if class is selected
        if ($this->selected_myclass_id) {
            $this->loadRegisterData();
        }

        return view('livewire.ex30-marks-register-comp2');
    }

    private function loadRegisterData()
    {
        $this->students = collect();
        $this->subjects = [];
        $this->examDetails = [];
        $this->marksData = [];

        if (!$this->selected_session_id || !$this->selected_school_id || !$this->selected_myclass_id) {
            return;
        }

        // 1. Get students for selected myclass
        $query = Bs11Studentcr::with(['studentdb', 'currentMyclass', 'currentSection', 'currentSemester'])
            ->where('session_id', $this->selected_session_id)
            ->where('school_id', $this->selected_school_id)
            ->where('current_myclass_id', $this->selected_myclass_id)
            ->where('is_active', 1);

        if ($this->search) {
            $query->whereHas('studentdb', function ($q) {
                $q->where('student_name', 'like', '%' . $this->search . '%');
            });
        }

        $this->students = $query->orderBy('roll_no', 'asc')->get();

        if ($this->students->isEmpty()) return;

        // 2. Find every exam_detail_ids for all semesters allowed for that class
        $allowedSemesters = Bs09MyclassSemester::where('myclass_id', $this->selected_myclass_id)
            ->where('session_id', $this->selected_session_id)
            ->where('school_id', $this->selected_school_id)
            ->pluck('semester_id');

        // Then get all exam settings for these semesters and class
        $examSettings = Ex25Settings::with(['examDetail', 'subject'])
            ->where('myclass_id', $this->selected_myclass_id)
            ->whereIn('semester_id', $allowedSemesters)
            ->where('session_id', $this->selected_session_id)
            ->where('school_id', $this->selected_school_id)
            ->where('is_active', 1)
            ->get();

        $examSettingsByDetail = $examSettings->groupBy('exam_detail_id');
        $examDetailIds = $examSettingsByDetail->keys();

        $this->examDetails = Ex24Detail::with(['examName', 'examType', 'examPart', 'examMode'])
            ->whereIn('id', $examDetailIds)
            ->where('is_active', 1)
            ->orderBy('id', 'ASC')
            ->get();

        // 3. Get students' allotted subjects
        $studentdbIds = $this->students->pluck('studentdb_id')->unique();
        $studentSubjects = Bs12StudentdbSubject::with(['subject'])
            ->whereIn('studentdb_id', $studentdbIds)
            ->where('is_active', 1)
            ->get()
            ->groupBy('studentdb_id');

        // 4. Get all marks entries for these students
        $studentcrIds = $this->students->pluck('id');
        $allMarks = Ex30MarksEntry::whereIn('studentcr_id', $studentcrIds)
            ->where('session_id', $this->selected_session_id)
            ->where('school_id', $this->selected_school_id)
            ->get()
            ->groupBy('studentcr_id');

        // 5. Build marksData organized by Student -> Subject -> Exam
        foreach ($this->students as $student) {
            $studentcrId = $student->id;
            $studentdbId = $student->studentdb_id;

            $subjectsOpted = $studentSubjects->get($studentdbId, collect());
            $this->marksData[$studentcrId] = [];

            foreach ($subjectsOpted as $studentSubject) {
                $subjectId = $studentSubject->subject_id;
                $this->marksData[$studentcrId][$subjectId] = [
                    'subject_info' => $studentSubject,
                    'exam_marks' => [],
                ];

                foreach ($this->examDetails as $examDetail) {
                    $examDetailId = $examDetail->id;
                    $setting = $examSettingsByDetail->get($examDetailId, collect())
                        ->firstWhere('subject_id', $subjectId);

                    $marksEntry = $allMarks->get($studentcrId, collect())
                        ->where('exam_detail_id', $examDetailId)
                        ->where('subject_id', $subjectId)
                        ->first();

                    $fullMark = $setting ? $setting->full_mark : 0;
                    $marksObtained = $marksEntry ? $marksEntry->marks_obtained : null;
                    $isAbsent = $marksEntry ? ($marksEntry->is_absent ?? ($marksObtained == -99)) : false;
                    $percentage = ($marksEntry && $fullMark > 0) ? round(($marksObtained / $fullMark) * 100, 2) : 0;
                    $grade = $marksEntry ? $marksEntry->marks_grade : 'N/A';

                    if ($marksObtained !== null && !$isAbsent && $grade === 'N/A') {
                        $grade = $this->calculateGrade($percentage);
                    }

                    $this->marksData[$studentcrId][$subjectId]['exam_marks'][$examDetailId] = [
                        'exam_detail_id' => $examDetailId,
                        'exam_setting_id' => $setting ? $setting->id : null,
                        'full_mark' => $fullMark,
                        'marks_obtained' => $marksObtained,
                        'is_absent' => $isAbsent,
                        'grade' => $grade,
                        'percentage' => $percentage,
                    ];
                }
            }
        }
    }

    public function calculateStudentTotal($studentcrId)
    {
        $totalObtained = 0;
        $totalFull = 0;

        if (!isset($this->marksData[$studentcrId])) {
            return [
                'total_obtained' => 0,
                'total_full' => 0,
                'percentage' => 0,
                'grade' => 'N/A',
            ];
        }

        foreach ($this->marksData[$studentcrId] as $subjectMarks) {
            foreach ($subjectMarks as $examDetailId => $markData) {
                if ($markData['marks_obtained'] !== null && !$markData['is_absent']) {
                    $totalObtained += $markData['marks_obtained'];
                    $totalFull += $markData['full_mark'];
                } elseif ($markData['full_mark'] > 0) {
                    $totalFull += $markData['full_mark'];
                }
            }
        }

        $percentage = $totalFull > 0 ? round(($totalObtained / $totalFull) * 100, 2) : 0;
        $grade = $this->calculateGrade($percentage);

        return [
            'total_obtained' => $totalObtained,
            'total_full' => $totalFull,
            'percentage' => $percentage,
            'grade' => $grade,
        ];
    }

    public function calculateSubjectTotal($subjectId)
    {
        $totalObtained = 0;
        $totalFull = 0;
        $count = 0;

        foreach ($this->students as $student) {
            $studentcrId = $student->id;

            if (!isset($this->marksData[$studentcrId][$subjectId])) {
                continue;
            }

            foreach ($this->marksData[$studentcrId][$subjectId] as $examDetailId => $markData) {
                if ($markData['marks_obtained'] !== null && !$markData['is_absent']) {
                    $totalObtained += $markData['marks_obtained'];
                    $totalFull += $markData['full_mark'];
                    $count++;
                } elseif ($markData['full_mark'] > 0) {
                    $totalFull += $markData['full_mark'];
                    $count++;
                }
            }
        }

        $percentage = $totalFull > 0 ? round(($totalObtained / $totalFull) * 100, 2) : 0;
        $grade = $this->calculateGrade($percentage);

        return [
            'total_obtained' => $totalObtained,
            'total_full' => $totalFull,
            'percentage' => $percentage,
            'grade' => $grade,
            'count' => $count,
        ];
    }

    public function calculateGrade($percentage)
    {
        if ($percentage >= 80) return 'A+';
        if ($percentage >= 70) return 'A';
        if ($percentage >= 60) return 'A-';
        if ($percentage >= 50) return 'B';
        if ($percentage >= 40) return 'C';
        if ($percentage >= 33) return 'D';
        return 'F';
    }

    public function gradeCssClass($grade)
    {
        switch ($grade) {
            case 'A+': return 'gA-p';
            case 'A':  return 'gA';
            case 'A-': return 'gA-m';
            case 'B':  return 'gB';
            case 'C':  return 'gC';
            case 'D':  return 'gD';
            case 'F':  return 'gF';
            default:   return 'gB';
        }
    }

    public function loadOptions()
    {
        if ($this->selected_school_id) {
            $this->myclassOptions = Bs04Myclass::where('school_id', $this->selected_school_id)
                ->where('is_active', 1)
                ->pluck('name', 'id')
                ->toArray();
        }
    }

    public function updatedSelectedMyclassId()
    {
        $this->students = collect();
        $this->marksData = [];
    }

    public function updatingSearch()
    {
        // No pagination needed
    }

    public function resetFilters()
    {
        $this->selected_myclass_id = null;
        $this->search = '';
        $this->students = null;
        $this->marksData = [];
    }
}
