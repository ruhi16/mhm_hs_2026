<?php

namespace App\Http\Livewire;

use App\Models\Bs05Semester;
use App\Models\Session;
use App\Models\School;
use Livewire\Component;
use Livewire\WithPagination;

class Bs05SemesterComp extends Component
{
    use WithPagination;

    protected $paginationTheme = 'tailwind';

    public $semester_id = 0, $name = '', $description = '';
    public $session_id = 0, $school_id = 0, $is_active = true, $remarks = '';
    public $isOpen = false;
    public $search = '';
    public $perPage = 10;

    public $sessionOptions = [];
    public $schoolOptions = [];

    protected function rules()
    {
        return [
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'session_id' => 'required|integer|min:1',
            'school_id' => 'required|integer|min:1',
            'is_active' => 'boolean',
            'remarks' => 'nullable|string|max:255',
        ];
    }

    public function mount()
    {
        $this->loadOptions();
    }

    public function render()
    {
        $semesters = Bs05Semester::where('name', 'like', '%' . $this->search . '%')
            ->orWhere('description', 'like', '%' . $this->search . '%')
            ->orderBy('id', 'DESC')
            ->paginate($this->perPage);

        return view('livewire.bs05-semester-comp', [
            'semesters' => $semesters,
        ]);
    }

    public function loadOptions()
    {
        $this->sessionOptions = Session::orderBy('id', 'DESC')->pluck('name', 'id')->toArray();
        $this->schoolOptions = School::orderBy('id', 'DESC')->pluck('name', 'id')->toArray();
    }

    public function create()
    {
        $this->resetInputFields();
        $this->loadOptions();
        $this->isOpen = true;
    }

    public function edit($id)
    {
        $semester = Bs05Semester::findOrFail($id);
        $this->semester_id = $id;
        $this->name = $semester->name;
        $this->description = $semester->description ?? '';
        $this->session_id = $semester->session_id;
        $this->school_id = $semester->school_id;
        $this->is_active = $semester->is_active;
        $this->remarks = $semester->remarks ?? '';

        $this->loadOptions();
        $this->isOpen = true;
    }

    public function closeModal()
    {
        $this->isOpen = false;
        $this->resetInputFields();
    }

    public function resetInputFields()
    {
        $this->semester_id = 0;
        $this->name = '';
        $this->description = '';
        $this->session_id = 0;
        $this->school_id = 0;
        $this->is_active = true;
        $this->remarks = '';
    }

    public function store()
    {
        $validated = $this->validate();

        Bs05Semester::updateOrCreate(['id' => $this->semester_id], [
            'name' => $this->name,
            'description' => $this->description,
            'session_id' => $this->session_id,
            'school_id' => $this->school_id,
            'is_active' => $this->is_active,
            'remarks' => $this->remarks,
        ]);

        session()->flash('message', $this->semester_id ? 'Semester updated successfully.' : 'Semester created successfully.');

        $this->closeModal();
    }

    public function delete($id)
    {
        Bs05Semester::find($id)->delete();
        session()->flash('message', 'Semester deleted successfully.');
    }

    public function updatingSearch()
    {
        $this->resetPage();
    }
}