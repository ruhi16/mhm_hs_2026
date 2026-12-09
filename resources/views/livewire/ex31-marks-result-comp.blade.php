<div class="p-6">
    {{-- Page Header --}}
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-gray-800">Student Marks Result</h1>
        <p class="text-gray-600 mt-1">Select a student to view their marks result sheet</p>
    </div>

    {{-- Student Selection Section --}}
    @if(!$showResult)
        <div class="bg-white rounded-lg shadow mb-6">
            <div class="p-6 border-b border-gray-200">
                <h2 class="text-lg font-semibold text-gray-800">Student Selection</h2>
            </div>

            <div class="p-6">
                {{-- Search by Registration Number --}}
                <div class="mb-6 p-4 bg-blue-50 rounded-lg border border-blue-100">
                    <h3 class="font-medium text-blue-800 mb-3">Search by Registration Number</h3>
                    <div class="flex flex-col sm:flex-row gap-4">
                        <div class="flex-1">
                            <label class="block text-sm font-medium text-gray-700 mb-1">Registration No / Student Name / Aadhaar</label>
                            <input type="text"
                                wire:model.debounce.300ms="searchRegistrationNo"
                                placeholder="Enter registration number, student name, or Aadhaar..."
                                class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                            <p class="text-xs text-blue-600 mt-1">Searches across Student Code, Student Name, and Aadhaar Number</p>
                        </div>
                        <div class="flex items-end sm:ml-auto">
                            <button wire:click="searchByRegistration"
                                class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700 transition">
                                <svg class="w-5 h-5 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                                </svg>
                                Search
                            </button>
                        </div>
                    </div>
                </div>

                <hr class="my-6 border-gray-200">

                {{-- Filter by Session, Class, Section --}}
                <div class="mb-6">
                    <h3 class="font-medium text-gray-800 mb-3">Filter Students</h3>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Session <span class="text-red-500">*</span></label>
                            <select wire:model="selected_session_id"
                                class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                                <option value="">-- Select Session --</option>
                                @foreach($sessionOptions as $id => $name)
                                    <option value="{{ $id }}">{{ $name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">School <span class="text-red-500">*</span></label>
                            <select wire:model="selected_school_id"
                                class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                                <option value="">-- Select School --</option>
                                @foreach($schoolOptions as $id => $name)
                                    <option value="{{ $id }}">{{ $name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Class</label>
                            <select wire:model="selected_myclass_id"
                                class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                                <option value="">-- Select Class --</option>
                                @foreach($myclassOptions as $id => $name)
                                    <option value="{{ $id }}">{{ $name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Semester</label>
                            <select wire:model="selected_semester_id"
                                class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                                <option value="">-- Select Semester --</option>
                                @foreach($semesterOptions as $id => $name)
                                    <option value="{{ $id }}">{{ $name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Section</label>
                            <select wire:model="selected_section_id"
                                class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                                <option value="">-- Select Section --</option>
                                @foreach($sectionOptions as $id => $name)
                                    <option value="{{ $id }}">{{ $name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="flex gap-3 mt-4">
                        <button wire:click="filterStudents"
                            class="px-4 py-2 bg-gray-600 text-white rounded-md hover:bg-gray-700 transition">
                            <svg class="w-5 h-5 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 18l6-6"/>
                            </svg>
                            Filter
                        </button>
                        <button wire:click="clearFilters"
                            class="px-4 py-2 bg-gray-200 text-gray-700 rounded-md hover:bg-gray-300 transition">
                            Clear
                        </button>
                    </div>
                </div>

                {{-- Student List Table --}}
                @if($showStudentList && $students && count($students) > 0)
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Roll No</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Registration No</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Student Name</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Class</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Section</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Semester</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Session</th>
                                    <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Action</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                @foreach($students as $student)
                                    <tr class="hover:bg-gray-50 cursor-pointer" wire:click="selectStudent({{ $student->id }})">
                                        <td class="px-4 py-3 text-sm font-medium text-gray-900">{{ $student->roll_no }}</td>
                                        <td class="px-4 py-3 text-sm text-gray-900">{{ $student->studentdb->student_code ?? 'N/A' }}</td>
                                        <td class="px-4 py-3 text-sm font-medium text-gray-900">{{ $student->studentdb->student_name ?? 'N/A' }}</td>
                                        <td class="px-4 py-3 text-sm text-gray-900">{{ $student->currentMyclass->name ?? 'N/A' }}</td>
                                        <td class="px-4 py-3 text-sm text-gray-900">{{ $student->currentSection->name ?? 'N/A' }}</td>
                                        <td class="px-4 py-3 text-sm text-gray-900">{{ $student->currentSemester->name ?? 'N/A' }}</td>
                                        <td class="px-4 py-3 text-sm text-gray-900">{{ $student->session->name ?? 'N/A' }}</td>
                                        <td class="px-4 py-3 text-right whitespace-nowrap">
                                            <button wire:click.stop="selectStudent({{ $student->id }})"
                                                class="inline-flex items-center px-3 py-1.5 text-sm font-medium text-white bg-indigo-600 rounded-md hover:bg-indigo-700 transition">
                                                <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 15l-2 5L9 9l11 4-5 2zm0 0l5 5M7.188 2.239l.777 2.897M5.136 7.965l-2.898-.777M13.95 4.05l-2.122 2.122m-5.657 5.656l-2.12 2.122"/>
                                                </svg>
                                                View Result
                                            </button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    {{-- Pagination --}}
                    <div class="mt-4">
                        {{ $students->links() }}
                    </div>
                @elseif($showStudentList)
                    <div class="text-center py-8 text-gray-500">
                        <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
                        </svg>
                        <p class="mt-2 text-sm">No students found matching your criteria</p>
                        <div class="mt-4 p-4 bg-gray-50 rounded-lg text-left text-xs text-gray-600">
                            <p><strong>Current Filters:</strong></p>
                            <p>Session ID: {{ $selected_session_id ?? 'Not set' }}</p>
                            <p>School ID: {{ $selected_school_id ?? 'Not set' }}</p>
                            <p>Class ID: {{ $selected_myclass_id ?? 'Not set' }}</p>
                            <p>Section ID: {{ $selected_section_id ?? 'Not set' }}</p>
                            <p>Semester ID: {{ $selected_semester_id ?? 'Not set' }}</p>
                            <p>Search: {{ $searchRegistrationNo ?? 'Empty' }}</p>
                        </div>
                    </div>
                @else
                    <div class="text-center py-8 text-gray-500">
                        <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                        <p class="mt-2 text-sm">Search by registration number or apply filters to find students</p>
                    </div>
                @endif
            </div>
        </div>
    @endif

    {{-- Result Section --}}
    @if($showResult && $student)
        {{-- Back Button --}}
        <div class="mb-4">
            <button wire:click="backToStudentList"
                class="inline-flex items-center px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-md hover:bg-gray-50 transition">
                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
                Back to Student List
            </button>
        </div>

        {{-- Result Sheet --}}
        <div class="bg-white rounded-lg shadow mb-6">
            <div class="p-6 border-b border-gray-200">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <div>
                        <h2 class="text-xl font-bold text-gray-800">Marks Statement</h2>
                        <p class="text-sm text-gray-600">Academic Session: {{ $student->session->name ?? 'N/A' }}</p>
                    </div>
                    <div class="flex gap-3">
                        <button wire:click="generatePdf"
                            class="inline-flex items-center px-4 py-2 text-sm font-medium text-white bg-red-600 rounded-md hover:bg-red-700 transition">
                            <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/>
                            </svg>
                            Download PDF
                        </button>
                        <a href="{{ route('result', [$student->session_id, $student->current_myclass_id, $student->id]) }}"
                            target="_blank"
                            class="inline-flex items-center px-4 py-2 text-sm font-medium text-white bg-gray-600 rounded-md hover:bg-gray-700 transition">
                            <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                            </svg>
                            Open in New Tab
                        </a>
                        <button onclick="window.print()"
                            class="inline-flex items-center px-4 py-2 text-sm font-medium text-white bg-blue-600 rounded-md hover:bg-blue-700 transition">
                            <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                            </svg>
                            Print
                        </button>
                    </div>
                </div>

                <div class="p-6">
                    {{-- Student Information --}}
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 mb-6 p-4 bg-gray-50 rounded-lg">
                        <div>
                            <p class="text-xs text-gray-500 uppercase tracking-wide">Student Name</p>
                            <p class="font-bold text-gray-800">{{ $student->studentdb->student_name ?? 'N/A' }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500 uppercase tracking-wide">Registration No</p>
                            <p class="font-bold text-gray-800">{{ $student->studentdb->student_code ?? 'N/A' }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500 uppercase tracking-wide">Roll Number</p>
                            <p class="font-bold text-gray-800">{{ $student->roll_no }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500 uppercase tracking-wide">Class / Section</p>
                            <p class="font-bold text-gray-800">{{ $student->currentMyclass->name ?? 'N/A' }} / {{ $student->currentSection->name ?? 'N/A' }}</p>
                        </div>
                        <div class="sm:col-span-2">
                            <p class="text-xs text-gray-500 uppercase tracking-wide">Semester</p>
                            <p class="font-bold text-gray-800">{{ $student->currentSemester->name ?? 'N/A' }}</p>
                        </div>
                        <div class="sm:col-span-2">
                            <p class="text-xs text-gray-500 uppercase tracking-wide">School</p>
                            <p class="font-bold text-gray-800">{{ $student->school->name ?? 'N/A' }}</p>
                        </div>
                    </div>

                    {{-- Marks Table --}}
                    <div class="overflow-x-auto mb-6">
                        <table class="min-w-full border border-gray-300">
                            <thead>
                                <tr class="bg-gray-100">
                                    <th rowspan="2" class="px-4 py-3 text-left text-sm font-semibold text-gray-700 border border-gray-300">Subject</th>
                                    <th colspan="{{ count($examDetails) }}" class="px-4 py-3 text-center text-sm font-semibold text-gray-700 border border-gray-300">Exam Details</th>
                                    <th rowspan="2" class="px-4 py-3 text-center text-sm font-semibold text-gray-700 border border-gray-300 bg-blue-50">Total</th>
                                    <th rowspan="2" class="px-4 py-3 text-center text-sm font-semibold text-gray-700 border border-gray-300 bg-green-50">Grade</th>
                                </tr>
                                <tr>
                                    @foreach($examDetails as $examDetail)
                                        <th class="px-3 py-2 text-center text-xs font-medium text-gray-600 border border-gray-300 min-w-[120px]">
                                            <div class="font-bold text-gray-800">{{ Str::limit($examDetail['exam_name'] ?? 'Exam', 15) }}</div>
                                            <div class="text-xs text-gray-500">{{ $examDetail['exam_type'] ?? '' }}</div>
                                            <div class="text-xs text-gray-500">{{ $examDetail['exam_part'] ?? '' }} &bull; {{ $examDetail['exam_mode'] ?? '' }}</div>
                                        </th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($marksData as $subjectId => $subjectData)
                                    <tr class="hover:bg-gray-50">
                                        <td class="px-4 py-3 text-sm font-semibold text-gray-800 border border-gray-300 min-w-[150px]">
                                            {{ $subjectData['subject']['short_name'] ?? $subjectData['subject']['name'] ?? 'Subject' }}
                                        </td>

                                        @foreach($examDetails as $examDetail)
                                            @php
                                                $examMark = $subjectData['exam_marks'][$examDetail['id']] ?? null;
                                            @endphp
                                            <td class="px-2 py-2 text-center text-sm border border-gray-300 {{ $examMark && $examMark['is_absent'] ? 'bg-red-50' : '' }} {{ $examMark && !$examMark['is_absent'] && $examMark['exam_setting_id'] ? 'bg-green-50' : '' }}">
                                                @if($examMark && $examMark['exam_setting_id'])
                                                    @if($examMark['is_absent'])
                                                        <span class="text-red-600 font-bold text-xs">ABSENT</span>
                                                    @elseif($examMark['marks_obtained'] !== null)
                                                        <div class="text-xs font-bold text-blue-800">{{ number_format($examMark['marks_obtained'], 2) }}</div>
                                                        <div class="text-xs text-gray-600">/{{ $examMark['full_mark'] }}</div>
                                                        <div class="text-xs font-semibold {{ $examMark['grade'] == 'F' ? 'text-red-600' : 'text-green-600' }}">{{ $examMark['grade'] }}</div>
                                                    @else
                                                        <span class="text-gray-400 text-xs">-</span>
                                                    @endif
                                                @else
                                                    <span class="text-gray-300 text-xs">N/A</span>
                                                @endif
                                            </td>
                                        @endforeach

                                        <td class="px-4 py-3 text-center text-sm font-bold text-gray-800 border border-gray-300 bg-blue-50">
                                            {{ number_format($subjectData['subject_total'], 2) }}/{{ $subjectData['subject_full'] }}
                                        </td>
                                        <td class="px-4 py-3 text-center text-sm font-bold border border-gray-300 {{ $subjectData['subject_grade'] == 'F' ? 'bg-red-100 text-red-700' : 'bg-green-100 text-green-700' }}">
                                            {{ $subjectData['subject_grade'] }}
                                            <div class="text-xs text-gray-600">{{ $subjectData['subject_percentage'] }}%</div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr class="bg-gray-100 font-bold">
                                    <td colspan="{{ 1 + count($examDetails) }}" class="px-4 py-3 text-right text-sm text-gray-700 border border-gray-300">GRAND TOTAL:</td>
                                    <td class="px-4 py-3 text-center text-lg text-blue-800 border border-gray-300 bg-blue-50">
                                        {{ number_format($totalMarks, 2) }}/{{ $totalFullMarks }}
                                    </td>
                                    <td class="px-4 py-3 text-center text-lg {{ $grade == 'F' ? 'text-red-700 bg-red-100' : 'text-green-700 bg-green-100' }} border border-gray-300">
                                        {{ $grade }}
                                        <div class="text-sm">{{ $percentage }}%</div>
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>

                    {{-- Result Summary --}}
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
                        <div class="bg-blue-50 p-4 rounded-lg border-2 border-blue-200">
                            <div class="text-sm text-gray-600 mb-1">Overall Percentage</div>
                            <div class="text-2xl font-bold text-blue-800">{{ $percentage }}%</div>
                        </div>
                        <div class="bg-green-50 p-4 rounded-lg border-2 border-green-200">
                            <div class="text-sm text-gray-600 mb-1">Final Grade</div>
                            <div class="text-2xl font-bold text-green-800">{{ $grade }}</div>
                        </div>
                        <div class="p-4 rounded-lg border-2 {{ $resultStatus == 'PASS' ? 'bg-green-50 border-green-200' : 'bg-red-50 border-red-200' }}">
                            <div class="text-sm text-gray-600 mb-1">Result Status</div>
                            <div class="text-2xl font-bold {{ $resultStatus == 'PASS' ? 'text-green-800' : 'text-red-800' }}">{{ $resultStatus }}</div>
                        </div>
                    </div>

                    {{-- Footer --}}
                    <div class="border-t-2 border-gray-300 pt-4 mt-6">
                        <div class="grid grid-cols-3 gap-4 text-center text-sm text-gray-600">
                            <div>
                                <p>Date of Issue:</p>
                                <p class="font-bold">{{ date('F d, Y') }}</p>
                            </div>
                            <div>
                                <p>Controller of Examinations</p>
                                <p class="text-xs text-gray-500">(Signature)</p>
                            </div>
                            <div>
                                <p>Principal</p>
                                <p class="text-xs text-gray-500">(Signature)</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- No Selection State --}}
    @if(!$showResult && !$showStudentList)
        <div class="bg-white p-6 rounded-lg shadow text-center">
            <svg class="mx-auto h-16 w-16 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
            </svg>
            <h3 class="mt-2 text-lg font-medium text-gray-900">Select a Student</h3>
            <p class="mt-1 text-sm text-gray-500">Use the search or filters above to find and select a student to view their marks result.</p>
        </div>
    @endif
</div>

@push('styles')
<style>
    @media print {
        body * {
            visibility: hidden;
        }
        .p-6, .p-6 * {
            visibility: visible;
        }
        .p-6 {
            position: absolute;
            left: 0;
            top: 0;
            width: 100%;
        }
        button, .bg-red-600, .bg-blue-600 {
            display: none !important;
        }
        .bg-white {
            box-shadow: none !important;
        }
    }
    
    tr.cursor-pointer:hover {
        background-color: #f3f4f6;
    }
</style>
@endpush