<?php

namespace App\Http\Livewire;

use Livewire\Component;

class LcMainLayout extends Component
{
    public $activeMenu = 'dashboard'; // Default active menu item
    public $activeSubMenu = ''; // Active submenu item
    
    // Menu items structure
    public $menuItems = [
        'dashboard' => [
            'label' => 'Dashboard',
            'icon' => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6',
        ],

        'basic' => [
            'label' => 'Basic',
            'icon' => 'M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z',
            'submenu' => [
                'school' => 'School',
                'session' => 'Session',
                'category' => 'Category',
                'myclass' => 'Myclass',
                'semester' => 'Semester',
                'section' => 'Section',
                'subject' => 'Subject',
            ],
        ],
        'students' => [
            'label' => 'Students',
            'icon' => 'M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z',
        ],
        // 'schools' => [
        //     'label' => 'Schools',
        //     'icon' => 'M10 20l-6-6h12l-6 6z', // library
        // ],
        // 'sessions' => [
        //     'label' => 'Sessions',
        //     'icon' => 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z', // calendar
        // ],
        'exam' => [
            'label' => 'Exam',
            'icon' => 'M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4',
            'submenu' => [
                'examdashboard' => 'Exam Dashboard',
                'examname' => 'Exam Names',
                'examtype' => 'Exam Types',
                'exampart' => 'Exam Parts',
                'exammode' => 'Exam Modes',
            ],
        ],
        'result' => [
            'label' => 'Results',
            'icon' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2',
            'submenu' => [
                'resultdashboard' => 'Result Dashboard',
                'resultentry' => 'Result Entry',
                'resultview' => 'Result View',
            ],
        ],
        
    ];

    // Set active menu
    public function setActiveMenu($menu, $subMenu = null)
    {
        $this->activeMenu = $menu;
        $this->activeSubMenu = $subMenu;
        // $this->dispatch('menu-selected', menu: $menu);
        // dd($menu, $subMenu);
    }
    public function render()
    {
        return view('livewire.lc-main-layout')
        // ->layout('layouts.app')
        ;
    }
}
