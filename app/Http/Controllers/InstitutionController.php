<?php

namespace App\Http\Controllers;

use App\Models\Institution;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InstitutionController extends Controller
{
    public function edit(TenantContext $tenant): View
    {
        $institution = Institution::query()->findOrFail($tenant->requireId());

        $this->authorize('update', $institution);

        return view('institution.edit', ['institution' => $institution]);
    }

    public function update(Request $request, TenantContext $tenant): RedirectResponse
    {
        $institution = Institution::query()->findOrFail($tenant->requireId());

        $this->authorize('update', $institution);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:190'],
        ]);

        $institution->update($validated);

        return redirect()->route('institution.edit')->with('status', 'تم حفظ بيانات الجهة.');
    }
}
