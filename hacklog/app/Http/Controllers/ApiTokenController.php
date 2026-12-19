<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ApiTokenController extends Controller
{
    public function index(Request $request): View
    {
        $tokens = $request->user()
            ->tokens()
            ->orderByDesc('created_at')
            ->get();

        $mcpEndpoint = url('/mcp/hacklog');

        return view('tokens.index', compact('tokens', 'mcpEndpoint'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
        ]);

        $token = $request->user()->createToken(trim($validated['name']));

        return redirect()
            ->route('tokens.index')
            ->with('new_token', $token->plainTextToken)
            ->with('new_token_name', $token->accessToken->name)
            ->with('success', "Created personal access token \"{$token->accessToken->name}\".");
    }

    public function destroy(Request $request, int $tokenId): RedirectResponse
    {
        $token = $request->user()
            ->tokens()
            ->whereKey($tokenId)
            ->firstOrFail();

        $name = $token->name;
        $token->delete();

        return redirect()
            ->route('tokens.index')
            ->with('success', "Revoked personal access token \"{$name}\".");
    }
}
