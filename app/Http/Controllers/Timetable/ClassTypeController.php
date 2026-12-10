<?php

namespace App\Http\Controllers\Timetable;

use App\Http\Controllers\Controller;
use App\Http\Requests\Timetable\ClassTypeRequest;
use App\Models\ClassType;
use App\Models\Studio;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class ClassTypeController extends Controller
{
    public function index(): Response
    {
        $classTypes = ClassType::query()
            ->orderBy('name')
            ->get()
            ->map(fn (ClassType $classType): array => [
                'id' => $classType->id,
                'name' => $classType->name,
                'durationMinutes' => $classType->duration_minutes,
                'capacity' => $classType->capacity,
            ]);

        return Inertia::render('studios/class-types/Index', [
            'classTypes' => $classTypes,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('studios/class-types/Create');
    }

    public function store(ClassTypeRequest $request, Studio $studio): RedirectResponse
    {
        ClassType::create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Class type added.')]);

        return to_route('studios.class-types.index', $studio);
    }

    public function edit(Studio $studio, ClassType $classType): Response
    {
        return Inertia::render('studios/class-types/Edit', [
            'classType' => [
                'id' => $classType->id,
                'name' => $classType->name,
                'description' => $classType->description,
                'durationMinutes' => $classType->duration_minutes,
                'capacity' => $classType->capacity,
            ],
        ]);
    }

    public function update(ClassTypeRequest $request, Studio $studio, ClassType $classType): RedirectResponse
    {
        $classType->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Class type saved.')]);

        return to_route('studios.class-types.index', $studio);
    }
}
