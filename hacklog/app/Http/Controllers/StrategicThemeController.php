<?php

namespace App\Http\Controllers;

use App\Models\StrategicTheme;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class StrategicThemeController extends Controller
{
    public function index(): View
    {
        return view('strategic-themes.index', [
            'themes' => StrategicTheme::withCount('projects')->orderBy('normalized_name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        return $this->save($request, new StrategicTheme);
    }

    public function update(Request $request, StrategicTheme $strategicTheme): RedirectResponse
    {
        return $this->save($request, $strategicTheme);
    }

    private function save(Request $request, StrategicTheme $theme): RedirectResponse
    {
        if (is_string($request->input('name'))) {
            $request->merge(['name' => Str::trim($request->input('name'))]);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:16000'],
            'active' => ['sometimes', 'required', 'boolean'],
        ]);

        $duplicate = ['name' => 'A strategic theme with this name already exists. Check inactive themes too.'];
        if (StrategicTheme::where('normalized_name', StrategicTheme::normalizeName($data['name']))
            ->when($theme->exists, fn ($query) => $query->whereKeyNot($theme->getKey()))
            ->exists()) {
            throw ValidationException::withMessages($duplicate);
        }

        try {
            $theme->fill($data)->save();
        } catch (UniqueConstraintViolationException $exception) {
            // A competing write can reserve the name after the validation query.
            if (! str_contains($exception->getPrevious()?->getMessage() ?? '', 'normalized_name')) {
                throw $exception;
            }

            throw ValidationException::withMessages($duplicate);
        }

        return to_route('strategic-themes.index')->with('success', 'Strategic theme saved.');
    }
}
