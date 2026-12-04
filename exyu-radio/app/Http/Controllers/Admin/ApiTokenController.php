<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/** Personal Sanctum tokens for the REST API (/api/v1). Abilities are limited to the user's own permissions. */
class ApiTokenController extends Controller
{
    public const ABILITIES = ['messages.moderate' => 'Moderacija poruka slušalaca', 'requests.moderate' => 'Moderacija muzičkih želja'];

    private function allowed(Request $request): array
    {
        return array_filter(self::ABILITIES, fn ($k) => $request->user()->hasPermission($k), ARRAY_FILTER_USE_KEY);
    }

    public function index(Request $request)
    {
        return view('admin.api-tokens.index', ['tokens' => $request->user()->tokens()->latest()->get(), 'abilities' => $this->allowed($request), 'new' => session('new_token')]);
    }

    public function store(Request $request)
    {
        $data = $request->validate(['name' => 'required|string|max:100', 'abilities' => 'nullable|array', 'abilities.*' => 'in:'.implode(',', array_keys($this->allowed($request)) ?: ['-']), 'days' => 'nullable|integer|min:1|max:730']);
        $t = $request->user()->createToken($data['name'], array_values($data['abilities'] ?? []) ?: ['read'], ! empty($data['days']) ? now()->addDays((int) $data['days']) : null);

        return back()->with('new_token', $t->plainTextToken)->with('success', __('Token je kreiran. Kopirajte ga sada – kasnije se ne može videti.'));
    }

    public function destroy(Request $request, string $id)
    {
        $request->user()->tokens()->whereKey($id)->delete();

        return back()->with('success', __('Token je opozvan.'));
    }
}
