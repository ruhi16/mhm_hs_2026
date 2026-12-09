<?php

namespace App\Http\Livewire;

use App\Models\Bs11Studentcr;
use App\Models\Bs12StudentdbSubject;
use App\Models\Ex25Settings;
use App\Models\Ex24Detail;
use App\Models\Ex30MarksEntry;
use App\Models\Session;
use App\Models\School;
use App\Models\Bs04Myclass;
use App\Models\Bs05Semester;
use App\Models\Bs07Subject;
use App\Models\Bs09MyclassSemester;
use Livewire\Component;
use Mpdf\Mpdf;

class Ex32MarksSheetComp extends Component
{
    // Filters
    public $selected_session_id = '';
    public $selected_myclass_id = '';
    public $selected_semester_id = '';
    public $search = '';

    // Options
    public $sessionOptions = [];
    public $myclassOptions = [];
    public $semesterOptions = [];

    // Data
    public $students = [];
    public $examDetails = [];
    public $marksData = [];

    // UI State
    public $showData = false;
    public $selectedStudentForDetail = null;
    public $generatingPdfForStudent = null;

    protected $listeners = ['selectStudentForDetail' => 'setSelectedStudentForDetail'];

    public function mount()
    {
        $this->loadOptions();
    }

    public function loadOptions()
    {
        $this->sessionOptions = Session::active()->orderBy('name', 'DESC')->pluck('name', 'id')->toArray();

        if (!$this->selected_session_id && !empty($this->sessionOptions)) {
            $this->selected_session_id = array_key_first($this->sessionOptions);
        }

        if ($this->selected_session_id) {
            $this->myclassOptions = Bs04Myclass::active()
                ->where('session_id', $this->selected_session_id)
                ->orderBy('name', 'ASC')
                ->pluck('name', 'id')
                ->toArray();

            $this->semesterOptions = Bs05Semester::active()
                ->where('session_id', $this->selected_session_id)
                ->orderBy('name', 'ASC')
                ->pluck('name', 'id')
                ->toArray();
        }
    }

    public function render()
    {
        $this->loadOptions();
        
        if ($this->showData && $this->selected_myclass_id && $this->selected_semester_id) {
            $this->loadMarksSheetData();
        }

        return view('livewire.ex32-marks-sheet-comp');
    }

    public function loadMarksSheetData()
    {
        $this->students = collect();
        $this->examDetails = collect();
        $this->marksData = [];

        if (!$this->selected_session_id || !$this->selected_myclass_id || !$this->selected_semester_id) {
            return;
        }

        // 1. Get students for selected filters (active session, class, semester)
        $query = Bs11Studentcr::with(['studentdb', 'currentMyclass', 'currentSection', 'currentSemester'])
            ->where('session_id', $this->selected_session_id)
            ->where('current_myclass_id', $this->selected_myclass_id)
            ->where('current_semester_id', $this->selected_semester_id)
            ->where('is_active', 1);

        if ($this->search) {
            $query->whereHas('studentdb', function ($q) {
                $q->where('student_name', 'like', '%' . $this->search . '%')
                  ->orWhere('student_code', 'like', '%' . $this->search . '%');
            });
        }

        $this->students = $query->orderBy('roll_no', 'asc')->get();

        if ($this->students->isEmpty()) return;

        // 2. Get exam settings for this class, semester, session
        $examSettings = Ex25Settings::with(['examDetail', 'subject'])
            ->where('myclass_id', $this->selected_myclass_id)
            ->where('semester_id', $this->selected_semester_id)
            ->where('session_id', $this->selected_session_id)
            ->where('is_active', 1)
            ->get();

        $examSettingsByDetail = $examSettings->groupBy('exam_detail_id');
        $examDetailIds = $examSettingsByDetail->keys();

        $this->examDetails = Ex24Detail::with(['examName', 'examType', 'examPart', 'examMode'])
            ->whereIn('id', $examDetailIds)
            ->where('is_active', 1)
            ->orderBy('id', 'ASC')
            ->get();

        // 3. Get student subjects from bs12_studentdb_subjects using studentdb_id
        $studentdbIds = $this->students->pluck('studentdb_id')->unique();
        $studentSubjects = Bs12StudentdbSubject::with(['subject'])
            ->whereIn('studentdb_id', $studentdbIds)
            ->where('is_active', 1)
            ->get()
            ->groupBy('studentdb_id');

        // 4. Get all marks entries for these students using studentcr id
        $studentcrIds = $this->students->pluck('id');
        $allMarks = Ex30MarksEntry::whereIn('studentcr_id', $studentcrIds)
            ->where('session_id', $this->selected_session_id)
            ->get()
            ->groupBy('studentcr_id');

        // 5. Build marksData organized by Student -> Subject -> Exam
        // Use ONLY the subjects each student has taken (from bs12_studentdb_subjects)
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
            foreach ($subjectMarks['exam_marks'] ?? [] as $examDetailId => $markData) {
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
            case 'A+': return 'bg-blue-200 text-blue-900';
            case 'A':  return 'bg-blue-100 text-blue-800';
            case 'A-': return 'bg-teal-100 text-teal-800';
            case 'B':  return 'bg-teal-50 text-teal-700';
            case 'C':  return 'bg-yellow-100 text-yellow-800';
            case 'D':  return 'bg-orange-100 text-orange-700';
            case 'F':  return 'bg-red-100 text-red-700';
            default:   return 'bg-gray-100 text-gray-600';
        }
    }

    public function loadData()
    {
        $this->showData = true;
    }

    public function updatedSelectedSessionId()
    {
        $this->selected_myclass_id = '';
        $this->selected_semester_id = '';
        $this->showData = false;
    }

    public function updatedSelectedMyclassId()
    {
        $this->selected_semester_id = '';
        $this->showData = false;
    }

    public function updatedSelectedSemesterId()
    {
        $this->showData = false;
    }

    public function updatingSearch()
    {
        // No pagination to reset
    }

    public function resetFilters()
    {
        $this->selected_myclass_id = '';
        $this->selected_semester_id = '';
        $this->search = '';
        $this->showData = false;
        $this->students = [];
        $this->marksData = [];
        $this->examDetails = [];
    }

    public function setSelectedStudentForDetail($studentcrId)
    {
        $this->selectedStudentForDetail = $studentcrId;
        $this->emit('openStudentDetailModal', $studentcrId);
    }

    public function generateStudentPdf($studentcrId)
    {
        $this->generatingPdfForStudent = $studentcrId;
        
        $student = $this->students->firstWhere('id', $studentcrId);
        if (!$student) {
            $this->generatingPdfForStudent = null;
            return;
        }

        ini_set('max_execution_time', 300);

        $session = Session::find($this->selected_session_id);
        $myclass = Bs04Myclass::find($this->selected_myclass_id);
        $semester = Bs05Semester::find($this->selected_semester_id);
        $school = School::find($student->school_id);

        // Get exam settings for this class, semester, session
        $examSettings = Ex25Settings::with(['examDetail', 'subject'])
            ->where('myclass_id', $this->selected_myclass_id)
            ->where('semester_id', $this->selected_semester_id)
            ->where('session_id', $this->selected_session_id)
            ->where('is_active', 1)
            ->get();

        $examSettingsByDetail = $examSettings->groupBy('exam_detail_id');
        $examDetailIds = $examSettingsByDetail->keys();

        $examDetails = Ex24Detail::with(['examName', 'examType', 'examPart', 'examMode'])
            ->whereIn('id', $examDetailIds)
            ->where('is_active', 1)
            ->orderBy('id', 'ASC')
            ->get();

        // Get this student's subjects from bs12_studentdb_subjects
        $studentSubjects = Bs12StudentdbSubject::with(['subject'])
            ->where('studentdb_id', $student->studentdb_id)
            ->where('is_active', 1)
            ->get();

        // Get all marks entries for this student
        $allMarks = Ex30MarksEntry::where('studentcr_id', $studentcrId)
            ->where('session_id', $this->selected_session_id)
            ->get()
            ->groupBy('subject_id');

        // Build marks data for this student
        $marksData = [];
        foreach ($studentSubjects as $studentSubject) {
            $subjectId = $studentSubject->subject_id;
            $marksData[$subjectId] = [
                'subject_info' => $studentSubject,
                'exam_marks' => [],
            ];

            foreach ($examDetails as $examDetail) {
                $examDetailId = $examDetail->id;
                $setting = $examSettingsByDetail->get($examDetailId, collect())
                    ->firstWhere('subject_id', $subjectId);

                $marksEntry = $allMarks->get($subjectId, collect())
                    ->where('exam_detail_id', $examDetailId)
                    ->first();

                $fullMark = $setting ? $setting->full_mark : 0;
                $marksObtained = $marksEntry ? $marksEntry->marks_obtained : null;
                $isAbsent = $marksEntry ? ($marksEntry->is_absent ?? ($marksObtained == -99)) : false;
                $percentage = ($marksEntry && $fullMark > 0) ? round(($marksObtained / $fullMark) * 100, 2) : 0;
                $grade = $marksEntry ? $marksEntry->marks_grade : 'N/A';

                if ($marksObtained !== null && !$isAbsent && $grade === 'N/A') {
                    $grade = $this->calculateGrade($percentage);
                }

                $marksData[$subjectId]['exam_marks'][$examDetailId] = [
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

        // Calculate totals
        $totalObtained = 0;
        $totalFull = 0;
        foreach ($marksData as $subjectData) {
            foreach ($subjectData['exam_marks'] ?? [] as $markData) {
                if ($markData['marks_obtained'] !== null && !$markData['is_absent']) {
                    $totalObtained += $markData['marks_obtained'];
                    $totalFull += $markData['full_mark'];
                }
            }
        }
        $percentage = $totalFull > 0 ? round(($totalObtained / $totalFull) * 100, 2) : 0;
        $grade = $this->calculateGrade($percentage);

        // Generate HTML for individual student PDF
        $html = view('pdf.student-marks-sheet', [
            'school' => $school,
            'session' => $session,
            'myclass' => $myclass,
            'semester' => $semester,
            'student' => $student,
            'examDetails' => $examDetails,
            'marksData' => $marksData,
            'totalObtained' => $totalObtained,
            'totalFull' => $totalFull,
            'percentage' => $percentage,
            'grade' => $grade,
            'calculateGrade' => [$this, 'calculateGrade'],
            'gradeCssClass' => [$this, 'gradeCssClass'],
        ])->render();

        $mpdf = new \Mpdf\Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4-L',
            'margin_left' => 5,
            'margin_right' => 5,
            'margin_top' => 5,
            'margin_bottom' => 5,
            'keep_table_proportions' => true,
            'ignore_invalid_utf8' => true,
        ]);

        // Force single page
        $mpdf->SetAutoPageBreak(false);

        $mpdf->WriteHTML($html);

        $this->generatingPdfForStudent = null;

        return response()->streamDownload(function () use ($mpdf) {
            echo $mpdf->Output('', 'S');
        }, 'marks-sheet-' . ($student->studentdb->student_code ?? $student->id) . '-' . date('Y-m-d') . '.pdf');
    }

    public function generateClassPdf()
    {
        // Generate PDF for all students in the class
        ini_set('max_execution_time', 300);

        if (!$this->selected_session_id || !$this->selected_myclass_id || !$this->selected_semester_id) {
            abort(400, 'Missing required parameters for PDF generation.');
        }

        $session = Session::find($this->selected_session_id);
        $myclass = Bs04Myclass::find($this->selected_myclass_id);
        $semester = Bs05Semester::find($this->selected_semester_id);

        // Get all students
        $students = Bs11Studentcr::with(['studentdb', 'currentMyclass', 'currentSection', 'currentSemester'])
            ->where('session_id', $this->selected_session_id)
            ->where('current_myclass_id', $this->selected_myclass_id)
            ->where('current_semester_id', $this->selected_semester_id)
            ->where('is_active', 1)
            ->orderBy('roll_no', 'asc')
            ->get();

        if ($students->isEmpty()) {
            return;
        }

        $school = School::find($students->first()->school_id);

        // Get exam settings
        $examSettings = Ex25Settings::with(['examDetail', 'subject'])
            ->where('myclass_id', $this->selected_myclass_id)
            ->where('semester_id', $this->selected_semester_id)
            ->where('session_id', $this->selected_session_id)
            ->where('is_active', 1)
            ->get();

        $examSettingsByDetail = $examSettings->groupBy('exam_detail_id');
        $examDetailIds = $examSettingsByDetail->keys();

        $examDetails = Ex24Detail::with(['examName', 'examType', 'examPart', 'examMode'])
            ->whereIn('id', $examDetailIds)
            ->where('is_active', 1)
            ->orderBy('id', 'ASC')
            ->get();

        // Get student subjects
        $studentdbIds = $students->pluck('studentdb_id')->unique();
        $studentSubjects = Bs12StudentdbSubject::with(['subject'])
            ->whereIn('studentdb_id', $studentdbIds)
            ->where('is_active', 1)
            ->get()
            ->groupBy('studentdb_id');

        // Get all marks
        $studentcrIds = $students->pluck('id');
        $allMarks = Ex30MarksEntry::whereIn('studentcr_id', $studentcrIds)
            ->where('session_id', $this->selected_session_id)
            ->get()
            ->groupBy('studentcr_id');

        // Build marks data for all students
        $marksData = [];
        foreach ($students as $student) {
            $studentcrId = $student->id;
            $studentdbId = $student->studentdb_id;
            $subjectsOpted = $studentSubjects->get($studentdbId, collect());
            $marksData[$studentcrId] = [];

            foreach ($subjectsOpted as $studentSubject) {
                $subjectId = $studentSubject->subject_id;
                $marksData[$studentcrId][$subjectId] = [
                    'subject_info' => $studentSubject,
                    'exam_marks' => [],
                ];

                foreach ($examDetails as $examDetail) {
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

                    $marksData[$studentcrId][$subjectId]['exam_marks'][$examDetailId] = [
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

        $html = view('pdf.marks-sheet', [
            'school' => $school,
            'session' => $session,
            'myclass' => $myclass,
            'semester' => $semester,
            'students' => $students,
            'examDetails' => $examDetails,
            'marksData' => $marksData,
            'calculateGrade' => [$this, 'calculateGrade'],
            'gradeCssClass' => [$this, 'gradeCssClass'],
        ])->render();

        $mpdf = new \Mpdf\Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4-L',
            'margin_left' => 8,
            'margin_right' => 8,
            'margin_top' => 10,
            'margin_bottom' => 10,
        ]);

        $mpdf->WriteHTML($html);

        return response()->streamDownload(function () use ($mpdf) {
            echo $mpdf->Output('', 'S');
        }, 'marks-sheet-' . ($myclass->name ?? 'class') . '-' . date('Y-m-d') . '.pdf');
    }

    public function generateStudentPdfRoute($studentcrId)
    {
        ini_set('max_execution_time', 300);

        $student = Bs11Studentcr::with(['studentdb', 'currentMyclass', 'currentSection', 'currentSemester', 'school'])
            ->where('id', $studentcrId)
            ->where('is_active', 1)
            ->first();

        if (!$student) {
            abort(404, 'Student not found.');
        }

        $this->selected_session_id = $student->session_id;
        $this->selected_myclass_id = $student->current_myclass_id;
        $this->selected_semester_id = $student->current_semester_id;

        $session = Session::find($student->session_id);
        $myclass = Bs04Myclass::find($student->current_myclass_id);
        $semester = Bs05Semester::find($student->current_semester_id);
        $school = School::find($student->school_id);

        if (!$session || !$myclass || !$semester || !$school) {
            abort(400, 'Required data (session, class, semester, or school) not found for this student.');
        }

        $examSettings = Ex25Settings::with(['examDetail', 'subject'])
            ->where('myclass_id', $student->current_myclass_id)
            ->where('semester_id', $student->current_semester_id)
            ->where('session_id', $student->session_id)
            ->where('is_active', 1)
            ->get();

        $examSettingsByDetail = $examSettings->groupBy('exam_detail_id');
        $examDetailIds = $examSettingsByDetail->keys();

        $examDetails = Ex24Detail::with(['examName', 'examType', 'examPart', 'examMode'])
            ->whereIn('id', $examDetailIds)
            ->where('is_active', 1)
            ->orderBy('id', 'ASC')
            ->get();

        $studentSubjects = Bs12StudentdbSubject::with(['subject'])
            ->where('studentdb_id', $student->studentdb_id)
            ->where('is_active', 1)
            ->get();

        $allMarks = Ex30MarksEntry::where('studentcr_id', $studentcrId)
            ->where('session_id', $student->session_id)
            ->get()
            ->groupBy('subject_id');

        $marksData = [];
        foreach ($studentSubjects as $studentSubject) {
            $subjectId = $studentSubject->subject_id;
            $marksData[$subjectId] = [
                'subject_info' => $studentSubject,
                'exam_marks' => [],
            ];

            foreach ($examDetails as $examDetail) {
                $examDetailId = $examDetail->id;
                $setting = $examSettingsByDetail->get($examDetailId, collect())
                    ->firstWhere('subject_id', $subjectId);

                $marksEntry = $allMarks->get($subjectId, collect())
                    ->where('exam_detail_id', $examDetailId)
                    ->first();

                $fullMark = $setting ? $setting->full_mark : 0;
                $marksObtained = $marksEntry ? $marksEntry->marks_obtained : null;
                $isAbsent = $marksEntry ? ($marksEntry->is_absent ?? ($marksObtained == -99)) : false;
                $percentage = ($marksEntry && $fullMark > 0) ? round(($marksObtained / $fullMark) * 100, 2) : 0;
                $grade = $marksEntry ? $marksEntry->marks_grade : 'N/A';

                if ($marksObtained !== null && !$isAbsent && $grade === 'N/A') {
                    $grade = $this->calculateGrade($percentage);
                }

                $marksData[$subjectId]['exam_marks'][$examDetailId] = [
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

        $totalObtained = 0;
        $totalFull = 0;
        foreach ($marksData as $subjectData) {
            foreach ($subjectData['exam_marks'] ?? [] as $markData) {
                if ($markData['marks_obtained'] !== null && !$markData['is_absent']) {
                    $totalObtained += $markData['marks_obtained'];
                    $totalFull += $markData['full_mark'];
                }
            }
        }
        $percentage = $totalFull > 0 ? round(($totalObtained / $totalFull) * 100, 2) : 0;
        $grade = $this->calculateGrade($percentage);

        $html = view('pdf.student-marks-sheet', [
            'school' => $school,
            'session' => $session,
            'myclass' => $myclass,
            'semester' => $semester,
            'student' => $student,
            'examDetails' => $examDetails,
            'marksData' => $marksData,
            'totalObtained' => $totalObtained,
            'totalFull' => $totalFull,
            'percentage' => $percentage,
            'grade' => $grade,
            'calculateGrade' => [$this, 'calculateGrade'],
            'gradeCssClass' => [$this, 'gradeCssClass'],
        ])->render();

        $mpdf = new \Mpdf\Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4-L',
            'margin_left' => 5,
            'margin_right' => 5,
            'margin_top' => 5,
            'margin_bottom' => 5,
            'keep_table_proportions' => true,
            'ignore_invalid_utf8' => true,
        ]);

        $mpdf->SetAutoPageBreak(false);

        $mpdf->WriteHTML($html);

        return response()->streamDownload(function () use ($mpdf) {
            echo $mpdf->Output('', 'S');
        }, 'marks-sheet-' . ($student->studentdb->student_code ?? $student->id) . '-' . date('Y-m-d') . '.pdf');
    }
}