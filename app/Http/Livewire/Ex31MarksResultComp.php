<?php

namespace App\Http\Livewire;

use App\Models\Bs11Studentcr;
use App\Models\Bs12StudentdbSubject;
use App\Models\Ex25Settings;
use App\Models\Ex24Detail;
use App\Models\Ex30MarksEntry;
use App\Models\Session;
use App\Models\Bs04Myclass;
use App\Models\Bs08CategorySubject;
use App\Models\Bs07Subject;
use App\Models\Bs09MyclassSemester;
use App\Models\Bs05Semester;
use App\Models\Bs06Section;
use App\Models\School;
use Livewire\Component;
use Livewire\WithPagination;
use Mpdf\Mpdf;

class Ex31MarksResultComp extends Component
{
    use WithPagination;

    protected $paginationTheme = 'tailwind';

    // Student Selection Filters
    public $searchRegistrationNo = '';
    public $selected_session_id = '';
    public $selected_school_id = '';
    public $selected_myclass_id = '';
    public $selected_semester_id = '';
    public $selected_section_id = '';

    // Student list - store as array for Livewire compatibility
    public $students = [];
    public $selected_studentcr_id = null;
    public $student = null;

    // Result data - store as arrays
    public $subjects = [];
    public $examDetails = [];
    public $marksData = [];
    public $totalMarks = 0;
    public $totalFullMarks = 0;
    public $percentage = 0;
    public $grade = 'N/A';
    public $resultStatus = '';

    // Dropdown options
    public $sessionOptions = [];
    public $schoolOptions = [];
    public $myclassOptions = [];
    public $semesterOptions = [];
    public $sectionOptions = [];

    // UI State
    public $showStudentList = false;
    public $showResult = false;
    public $perPage = 15;

    // Pagination properties
    public $studentsCurrentPage = 1;
    public $studentsLastPage = 1;
    public $studentsTotal = 0;

    protected $listeners = ['selectStudent' => 'setSelectedStudent'];

    public function mount($sessionId = null, $myclassId = null, $studentcrId = null)
    {
        $this->loadOptions();

        // If all three params provided, load result directly
        if ($sessionId && $myclassId && $studentcrId) {
            $this->selected_session_id = $sessionId;
            $this->selected_myclass_id = $myclassId;
            $this->selected_studentcr_id = $studentcrId;
            $this->loadStudentResult();
        }
    }

    public function render()
    {
        $this->loadOptions();
        $studentsData = $this->loadStudentList();

        return view('livewire.ex31-marks-result-comp', [
            'students' => $studentsData,
        ]);
    }

    public function loadOptions()
    {
        $this->sessionOptions = Session::active()->orderBy('name', 'DESC')->pluck('name', 'id')->toArray();
        $this->schoolOptions = School::active()->orderBy('name', 'ASC')->pluck('name', 'id')->toArray();

        // Set defaults if not set
        if (!$this->selected_session_id && !empty($this->sessionOptions)) {
            $this->selected_session_id = array_key_first($this->sessionOptions);
        }
        if (!$this->selected_school_id && !empty($this->schoolOptions)) {
            $this->selected_school_id = array_key_first($this->schoolOptions);
        }

        // Load myclasses based on session and school
        if ($this->selected_session_id && $this->selected_school_id) {
            $this->myclassOptions = Bs04Myclass::active()
                ->where('session_id', $this->selected_session_id)
                ->where('school_id', $this->selected_school_id)
                ->orderBy('name', 'ASC')
                ->pluck('name', 'id')
                ->toArray();
        }

        // Load semesters based on session and school
        if ($this->selected_session_id && $this->selected_school_id) {
            $this->semesterOptions = Bs05Semester::active()
                ->where('session_id', $this->selected_session_id)
                ->where('school_id', $this->selected_school_id)
                ->orderBy('name', 'ASC')
                ->pluck('name', 'id')
                ->toArray();
        }

        // Load sections
        $this->sectionOptions = Bs06Section::orderBy('name', 'ASC')->pluck('name', 'id')->toArray();
    }

    public function loadStudentList()
    {
        // If searching by registration number, search directly in Bs10Studentdb
        if ($this->searchRegistrationNo) {
            $paginator = Bs11Studentcr::with(['studentdb', 'currentMyclass', 'currentSection', 'currentSemester', 'session'])
                ->where('session_id', $this->selected_session_id)
                ->where('school_id', $this->selected_school_id)
                ->where('is_active', 1)
                ->whereHas('studentdb', function($q) {
                    $q->where('student_code', 'like', '%' . $this->searchRegistrationNo . '%')
                      ->orWhere('student_name', 'like', '%' . $this->searchRegistrationNo . '%')
                      ->orWhere('aadhaar_number', 'like', '%' . $this->searchRegistrationNo . '%');
                })
                ->when($this->selected_myclass_id, fn($q) => $q->where('current_myclass_id', $this->selected_myclass_id))
                ->when($this->selected_section_id, fn($q) => $q->where('current_section_id', $this->selected_section_id))
                ->when($this->selected_semester_id, fn($q) => $q->where('current_semester_id', $this->selected_semester_id))
                ->orderBy('roll_no', 'ASC')
                ->paginate($this->perPage);

            $this->showStudentList = true;
            $this->updatePaginationProps($paginator);
            return $paginator;
        }

        // If filters are set, load filtered students
        if ($this->selected_session_id && $this->selected_school_id) {
            $paginator = Bs11Studentcr::with(['studentdb', 'currentMyclass', 'currentSection', 'currentSemester', 'session'])
                ->where('session_id', $this->selected_session_id)
                ->where('school_id', $this->selected_school_id)
                ->where('is_active', 1)
                ->when($this->selected_myclass_id, fn($q) => $q->where('current_myclass_id', $this->selected_myclass_id))
                ->when($this->selected_section_id, fn($q) => $q->where('current_section_id', $this->selected_section_id))
                ->when($this->selected_semester_id, fn($q) => $q->where('current_semester_id', $this->selected_semester_id))
                ->orderBy('roll_no', 'ASC')
                ->paginate($this->perPage);

            $this->showStudentList = true;
            $this->updatePaginationProps($paginator);
            return $paginator;
        }

        // Fallback: show all active students for the default session/school if no specific filters
        if ($this->selected_session_id && $this->selected_school_id) {
            $paginator = Bs11Studentcr::with(['studentdb', 'currentMyclass', 'currentSection', 'currentSemester', 'session'])
                ->where('session_id', $this->selected_session_id)
                ->where('school_id', $this->selected_school_id)
                ->where('is_active', 1)
                ->orderBy('roll_no', 'ASC')
                ->paginate($this->perPage);

            $this->showStudentList = true;
            $this->updatePaginationProps($paginator);
            return $paginator;
        }

        return null;
    }

    private function updatePaginationProps($paginator)
    {
        $this->studentsCurrentPage = $paginator->currentPage();
        $this->studentsLastPage = $paginator->lastPage();
        $this->studentsTotal = $paginator->total();
    }

    public function searchByRegistration()
    {
        $this->resetPage('studentsPage');
        // loadStudentList will be called in render()
    }

    public function filterStudents()
    {
        $this->resetPage('studentsPage');
    }

    public function clearFilters()
    {
        $this->searchRegistrationNo = '';
        $this->selected_myclass_id = '';
        $this->selected_section_id = '';
        $this->selected_semester_id = '';
        $this->resetPage('studentsPage');
    }

    public function setSelectedStudent($studentcrId)
    {
        $this->selected_studentcr_id = $studentcrId;
        $this->loadStudentResult();
    }

    public function selectStudent($studentcrId)
    {
        $this->selected_studentcr_id = $studentcrId;
        $this->loadStudentResult();
    }

    private function loadStudentResult()
    {
        if (!$this->selected_studentcr_id) {
            return;
        }

        // Load studentcr with relationships
        $this->student = Bs11Studentcr::with([
            'studentdb',
            'currentMyclass',
            'currentSection',
            'currentSemester',
            'session',
            'school'
        ])->findOrFail($this->selected_studentcr_id);

        // Update session and myclass from student data
        $this->selected_session_id = $this->student->session_id;
        $this->selected_myclass_id = $this->student->current_myclass_id;
        $this->selected_section_id = $this->student->current_section_id;
        $this->selected_semester_id = $this->student->current_semester_id;
        $this->selected_school_id = $this->student->school_id;

        // Verify student belongs to the selected class and session
        if ($this->student->session_id != $this->selected_session_id ||
            $this->student->current_myclass_id != $this->selected_myclass_id) {
            session()->flash('error', 'Student not found in this class/session');
            return;
        }

        // 1. Get student's opted subjects to find their category
        $studentOptedSubjects = Bs12StudentdbSubject::where('studentdb_id', $this->student->studentdb_id)
            ->where('is_active', 1)
            ->pluck('subject_id');

        // Find the category_id from the student's subjects
        $categoryId = Bs07Subject::whereIn('id', $studentOptedSubjects)
            ->whereNotNull('category_id')
            ->value('category_id');

        // 2. Find all subjects assigned to this category using bs08_category_subjects
        $assignedSubjectIds = [];
        if ($categoryId) {
            $assignedSubjectIds = Bs08CategorySubject::where('category_id', $categoryId)
                ->where('is_active', 1)
                ->pluck('subject_id')
                ->toArray();
        }

        // Combine opted subjects and assigned subjects (unique)
        $allSubjectIds = array_unique(array_merge($studentOptedSubjects->toArray(), $assignedSubjectIds));

        // Store subjects as array of arrays for Livewire compatibility
        $this->subjects = Bs07Subject::whereIn('id', $allSubjectIds)
            ->where('is_active', 1)
            ->get()
            ->map(function($s) {
                return [
                    'id' => $s->id,
                    'name' => $s->name,
                    'short_name' => $s->short_name ?? '',
                ];
            })
            ->toArray();

        // 3. Get all semesters allowed for this class from Bs09MyclassSemester
        $semesterIds = Bs09MyclassSemester::where('myclass_id', $this->selected_myclass_id)
            ->where('session_id', $this->selected_session_id)
            ->where('school_id', $this->student->school_id)
            ->pluck('semester_id');

        $examSettings = Ex25Settings::with(['examDetail'])
            ->where('myclass_id', $this->selected_myclass_id)
            ->whereIn('semester_id', $semesterIds)
            ->where('session_id', $this->selected_session_id)
            ->where('school_id', $this->student->school_id)
            ->where('is_active', 1)
            ->get();

        $examSettingsByDetail = $examSettings->groupBy('exam_detail_id');
        $examDetailIds = $examSettingsByDetail->keys()->toArray();

        // Store examDetails as array of arrays
        $this->examDetails = Ex24Detail::with(['examName', 'examType', 'examPart', 'examMode'])
            ->whereIn('id', $examDetailIds)
            ->where('is_active', 1)
            ->orderBy('id', 'ASC')
            ->get()
            ->map(function($ed) {
                return [
                    'id' => $ed->id,
                    'exam_name' => $ed->examName->name ?? '',
                    'exam_type' => $ed->examType->name ?? '',
                    'exam_part' => $ed->examPart->name ?? '',
                    'exam_mode' => $ed->examMode->name ?? '',
                ];
            })
            ->toArray();

        // 4. Get marks for this student
        $allMarks = Ex30MarksEntry::where('studentcr_id', $this->selected_studentcr_id)
            ->where('session_id', $this->selected_session_id)
            ->where('school_id', $this->student->school_id)
            ->get();

        // Build marks data organized by subject and exam
        $this->marksData = [];
        $this->totalMarks = 0;
        $this->totalFullMarks = 0;

        foreach ($this->subjects as $subject) {
            $subjectId = $subject['id'];
            $this->marksData[$subjectId] = [
                'subject' => $subject,
                'exam_marks' => [],
                'subject_total' => 0,
                'subject_full' => 0,
                'subject_percentage' => 0,
                'subject_grade' => 'N/A',
            ];

            foreach ($this->examDetails as $examDetail) {
                $examDetailId = $examDetail['id'];

                // Find exam setting for this subject and exam detail
                $settingsForDetail = $examSettingsByDetail->get($examDetailId, collect());
                $setting = $settingsForDetail->firstWhere('subject_id', $subjectId);

                // Find marks entry
                $marksEntry = $allMarks->first(function($mark) use ($examDetailId, $subjectId) {
                    return $mark->exam_detail_id == $examDetailId && $mark->subject_id == $subjectId;
                });

                $fullMark = $setting ? $setting->full_mark : 0;
                $passMark = $setting ? $setting->pass_mark : 0;

                if ($marksEntry) {
                    $marksObtained = $marksEntry->marks_obtained;
                    $isAbsent = ($marksEntry->is_absent ?? ($marksObtained == -99));
                    $grade = $marksEntry->marks_grade;
                    $percentage = $marksEntry->marks_percentage;

                    if ($isAbsent) {
                        $marksObtained = null;
                    }

                    if ($marksObtained !== null) {
                        $this->marksData[$subjectId]['subject_total'] += $marksObtained;
                        $this->totalMarks += $marksObtained;
                    }

                    $this->marksData[$subjectId]['subject_full'] += $fullMark;
                    $this->totalFullMarks += $fullMark;

                    $this->marksData[$subjectId]['exam_marks'][$examDetailId] = [
                        'exam_detail' => $examDetail,
                        'exam_setting_id' => $setting ? $setting->id : null,
                        'marks_obtained' => $isAbsent ? null : $marksObtained,
                        'full_mark' => $fullMark,
                        'pass_mark' => $passMark,
                        'is_absent' => $isAbsent,
                        'grade' => $grade,
                        'percentage' => $percentage,
                    ];
                } else {
                    $this->marksData[$subjectId]['subject_full'] += $fullMark;
                    $this->totalFullMarks += $fullMark;

                    $this->marksData[$subjectId]['exam_marks'][$examDetailId] = [
                        'exam_detail' => $examDetail,
                        'exam_setting_id' => $setting ? $setting->id : null,
                        'marks_obtained' => null,
                        'full_mark' => $fullMark,
                        'pass_mark' => $passMark,
                        'is_absent' => false,
                        'grade' => 'N/A',
                        'percentage' => 0,
                    ];
                }
            }

            // Calculate subject total and grade
            if ($this->marksData[$subjectId]['subject_full'] > 0) {
                $this->marksData[$subjectId]['subject_percentage'] = round(
                    ($this->marksData[$subjectId]['subject_total'] / $this->marksData[$subjectId]['subject_full']) * 100,
                    2
                );
                $this->marksData[$subjectId]['subject_grade'] = $this->calculateGrade(
                    $this->marksData[$subjectId]['subject_percentage']
                );
            }
        }

        // Calculate overall total and grade
        if ($this->totalFullMarks > 0) {
            $this->percentage = round(($this->totalMarks / $this->totalFullMarks) * 100, 2);
            $this->grade = $this->calculateGrade($this->percentage);

            // Determine pass/fail status
            $hasFailed = false;
            foreach ($this->marksData as $subjectData) {
                if ($subjectData['subject_grade'] == 'F') {
                    $hasFailed = true;
                    break;
                }
            }

            $this->resultStatus = $hasFailed ? 'FAIL' : 'PASS';
        }

        $this->showResult = true;
        $this->showStudentList = false;
    }

    private function calculateGrade($percentage)
    {
        if ($percentage >= 80) return 'A+';
        if ($percentage >= 70) return 'A';
        if ($percentage >= 60) return 'A-';
        if ($percentage >= 50) return 'B';
        if ($percentage >= 40) return 'C';
        if ($percentage >= 33) return 'D';
        return 'F';
    }

    public function generatePdf()
    {
        if (!$this->student || !$this->selected_studentcr_id) {
            session()->flash('error', 'No student selected for PDF generation.');
            return;
        }

        ini_set('max_execution_time', 300);
        
        // Build the HTML for PDF using the view
        $html = view('pdf.marks-result', [
            'student' => $this->student,
            'subjects' => $this->subjects,
            'examDetails' => $this->examDetails,
            'marksData' => $this->marksData,
            'totalMarks' => $this->totalMarks,
            'totalFullMarks' => $this->totalFullMarks,
            'percentage' => $this->percentage,
            'grade' => $this->grade,
            'resultStatus' => $this->resultStatus,
        ])->render();

        $mpdf = new \Mpdf\Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4-P',
            'margin_left' => 15,
            'margin_right' => 15,
            'margin_top' => 15,
            'margin_bottom' => 15,
        ]);

        $mpdf->WriteHTML($html);

        return response()->streamDownload(function () use ($mpdf) {
            echo $mpdf->Output('', 'S');
        }, "marks-result-{$this->student->studentdb->student_code}-" . date('Y-m-d') . ".pdf");
    }

    public function backToStudentList()
    {
        $this->showResult = false;
        $this->showStudentList = true;
        $this->selected_studentcr_id = null;
        $this->student = null;
        $this->subjects = [];
        $this->examDetails = [];
        $this->marksData = [];
        $this->totalMarks = 0;
        $this->totalFullMarks = 0;
        $this->percentage = 0;
        $this->grade = 'N/A';
        $this->resultStatus = '';
    }

    public function updatingSearchRegistrationNo()
    {
        $this->resetPage('studentsPage');
    }

    public function updatingSelectedSessionId()
    {
        $this->resetPage('studentsPage');
        // Reset dependent dropdowns
        $this->selected_myclass_id = '';
        $this->selected_semester_id = '';
        $this->selected_section_id = '';
    }

    public function updatingSelectedSchoolId()
    {
        $this->resetPage('studentsPage');
        // Reset dependent dropdowns
        $this->selected_myclass_id = '';
        $this->selected_semester_id = '';
        $this->selected_section_id = '';
    }
}