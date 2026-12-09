<?php

use Illuminate\Support\Facades\Route;
use App\Http\Livewire\Bs01SchoolComp;
use App\Http\Livewire\Bs02SessionComp;
use App\Http\Livewire\Bs07SubjectComp;
use App\Http\Livewire\Ex25SettingComp;
use App\Http\Livewire\Ex10StudentdbComp;
use App\Http\Livewire\Ex30MarksEntryComp;
use App\Http\Livewire\Ex30MarksEntryComp2;
use App\Http\Livewire\Ex30MarksRegisterComp;
use App\Http\Livewire\Bs11StudentcrComp;
use App\Http\Livewire\Ex30MarksEntryComp3;
use App\Http\Livewire\Ex30MarksRegisterComp2;
use App\Http\Livewire\Ex30MarksRegisterComp3;
use App\Http\Livewire\Ex31MarksResultComp;
use App\Http\Livewire\Ex30MarksEntryCombSemestersComp;
use App\Http\Livewire\Ex30MarksEntryNewComp;
use App\Http\Livewire\Ex30MarksEntryStudentcrComp;
use App\Http\Livewire\Ex32MarksSheetComp;
use App\Http\Livewire\LcMainLayout;
use Whoops\Run;

Route::get('/home', LcMainLayout::class)->name('home');

Route::get('/schools', Bs01SchoolComp::class)->name('schools');
Route::get('/sessions', Bs02SessionComp::class)->name('sessions');
Route::get('/subjects', Bs07SubjectComp::class)->name('subjects');
Route::get('/exam-settings', Ex25SettingComp::class)->name('exam-settings');
Route::get('/students', Ex10StudentdbComp::class)->name('students');
Route::get('/marks-entry', Ex30MarksEntryComp::class)->name('marks-entry');
Route::get('/marks-register', Ex30MarksRegisterComp::class)->name('marks-register');
Route::get('/marks-register2', Ex30MarksRegisterComp2::class)->name('marks-register2');
Route::get('/marks-register3', Ex30MarksRegisterComp3::class)->name('marks-register3');
Route::get('/studentcr', Bs11StudentcrComp::class)->name('studentcr');
Route::get('/marks-entry2', Ex30MarksEntryComp2::class)->name('marks-entry2');
Route::get('/marks-entry3', Ex30MarksEntryComp3::class)->name('marks-entry3');

Route::get('/marks-register2-pdf/{myclassId}', [Ex30MarksRegisterComp2::class, 'generatePdf'])->name('marks-register2-pdf');

Route::get('/marks-entry-comb-semesters', Ex30MarksEntryCombSemestersComp::class)->name('marks-entry-comb-semesters');
Route::get('/marks-entry-new', Ex30MarksEntryNewComp::class)->name('marks-entry-new');
Route::get('/marks-entry-studentcr', Ex30MarksEntryStudentcrComp::class)->name('marks-entry-studentcr');

Route::get('/marks-sheet', Ex32MarksSheetComp::class)->name('marks-sheet');
Route::get('/marks-sheet-pdf', [Ex32MarksSheetComp::class, 'generateClassPdf'])->name('marks-sheet-pdf');
Route::get('/marks-sheet-pdf/{studentcrId}', [Ex32MarksSheetComp::class, 'generateStudentPdfRoute'])->name('marks-sheet-student-pdf');



Route::get('/', function () {
    // $notices = Notice::all();         //orderBy('dop', 'desc')->get();
    // $databaseName = Config::get('database.connections.'.Config::get('database.default').'.database');

    return view('welcome',[
        // 'notices' => $notices,
        // 'dbname' => $databaseName
    ]);
})->name('welcome');

// Individual student result sheet
Route::get('/result/{sessionId}/{myclassId}/{studentcrId}', Ex31MarksResultComp::class)->name('result');

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth'])->name('dashboard');





require __DIR__.'/auth.php';
