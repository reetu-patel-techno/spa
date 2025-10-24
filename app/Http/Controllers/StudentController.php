<?php

namespace App\Http\Controllers;

use App\Models\Student;
use Illuminate\Http\Request;
use App\Traits\ImageHelperTrait;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Http\Requests\Student\StoreRequest;
use App\Http\Requests\Student\UpdateRequest;
use Yajra\DataTables\Facades\DataTables;

class StudentController extends Controller
{
    use ImageHelperTrait;

    public function index(Request $request)
    {
        try {
            if ($request->ajax()) {
                $students = Student::select(['id', 'name', 'email', 'created_at']);
                return DataTables::of($students)
                    ->addColumn('action', function($row){
                        $btn = '<a href="'.route('students.edit', $row->id).'" class="btn btn-sm btn-primary">Edit</a>';
                        $btn .= ' <a href="'.route('students.destroy', $row->id).'" class="btn btn-sm btn-danger">Delete</a>';
                        return $btn;
                    })
                    ->rawColumns(['action'])
                    ->make(true);
            }
            return view('students.index');
        }catch (\Exception $e) {
            Log::error('Failed to load students list page: '.$e->getMessage());
            return redirect()->back()->with('error', 'Unable to load the students list. Please try again.');
        }
        
    }

    public function create()
    {
        try {
            return view('students.create');
        } catch (\Exception $e) {
            Log::error('Failed to load create student page: '.$e->getMessage());
            return redirect()->back()->with('error', 'Unable to load the student registration form. Please try again.');
        }
    }

    public function store(StoreRequest $request)
    {
        DB::beginTransaction();
        try {
            $data = $request->validated();

            if ($request->hasFile('profile')) {
                $data['profile'] = $this->uploadImage($request->file('profile'), 'students');
            }

            $data['subjects'] = json_encode($data['subjects'] ?? []);
            $data['hobbies'] = json_encode($data['hobbies'] ?? []);

            Student::create($data);

            DB::commit();

            return redirect()->back()->with('success', 'Student created successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Student creation failed: '.$e->getMessage());
            return redirect()->back()
                            ->withInput()
                            ->with('error', 'Something went wrong! Please try again.');
        }
    }

    public function edit(Student $student)
    {
        try {
            return view('students.edit', compact('student'));
        } catch (\Exception $e) {
            Log::error('Failed to load edit student page: '.$e->getMessage());
            return redirect()->back()->with('error', 'Unable to load the student edit form. Please try again.');
        }
    }

    public function update(Request $request, Student $student)
    { 
        DB::beginTransaction();
        try {
            $data = $request->validate([
                'name'       => 'required|string|max:100',
                'email'      => 'required|email|unique:students,email,' . $student->id,
                'gender'     => 'required|in:male,female',
                'subjects'   => 'array',
                'country'    => 'required|string',
                'hobbies'    => 'array',
                'profile'    => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
            ]);

            if ($request->hasFile('profile')) {
                $data['profile'] = $request->file('profile')->store('students', 'public');
            }

            $data['subjects'] = json_encode($data['subjects'] ?? []);
            $data['hobbies'] = json_encode($data['hobbies'] ?? []);

            $student->update($data);

            return redirect()->route('students.index')->with('success', 'Student updated successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Student updatation failed: '.$e->getMessage());
            return redirect()->back()
                            ->withInput()
                            ->with('error', 'Something went wrong! Please try again.');
        }
        
    }

    public function destroy(Student $student)
    {
        $student->delete();
        return back()->with('success', 'Student deleted successfully.');
    }
}
