<?php

namespace App\Http\Livewire;

use App\Models\Bs03Category;
use App\Models\Session;
use App\Models\School;
use Livewire\Component;
use Livewire\WithPagination;

class Bs03CategoryComp extends Component
{
    use WithPagination;

    protected $paginationTheme = 'tailwind';

    public $category_id = 0, $name = '', $description = '';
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
        $categories = Bs03Category::where('name', 'like', '%' . $this->search . '%')
            ->orWhere('description', 'like', '%' . $this->search . '%')
            ->orderBy('id', 'DESC')
            ->paginate($this->perPage);

        return view('livewire.bs03-category-comp', [
            'categories' => $categories,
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
        $category = Bs03Category::findOrFail($id);
        $this->category_id = $id;
        $this->name = $category->name;
        $this->description = $category->description ?? '';
        $this->session_id = $category->session_id;
        $this->school_id = $category->school_id;
        $this->is_active = $category->is_active;
        $this->remarks = $category->remarks ?? '';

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
        $this->category_id = 0;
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

        Bs03Category::updateOrCreate(['id' => $this->category_id], [
            'name' => $this->name,
            'description' => $this->description,
            'session_id' => $this->session_id,
            'school_id' => $this->school_id,
            'is_active' => $this->is_active,
            'remarks' => $this->remarks,
        ]);

        session()->flash('message', $this->category_id ? 'Category updated successfully.' : 'Category created successfully.');

        $this->closeModal();
    }

    public function delete($id)
    {
        Bs03Category::find($id)->delete();
        session()->flash('message', 'Category deleted successfully.');
    }

    public function updatingSearch()
    {
        $this->resetPage();
    }
}