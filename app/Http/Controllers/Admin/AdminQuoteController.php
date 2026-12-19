<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Quote;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminQuoteController extends Controller
{
    public function index(Request $request): View
    {
        $query = Quote::query();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('quote_text', 'like', '%' . $search . '%')
                  ->orWhere('author', 'like', '%' . $search . '%');
            });
        }

        $quotes = $query->latest()->paginate(15)->withQueryString();

        $viewName = view()->exists('admin.quotes.index') ? 'admin.quotes.index' : 'dashboard';
        return view($viewName, compact('quotes'));
    }

    public function create(): View
    {
        $viewName = view()->exists('admin.quotes.create') ? 'admin.quotes.create' : 'dashboard';
        return view($viewName);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'quote_text' => ['required', 'string', 'max:1000'],
            'author'     => ['required', 'string', 'max:255'],
            'is_active'  => ['nullable', 'boolean'],
        ]);

        $validated['is_active'] = $validated['is_active'] ?? true;
        Quote::create($validated);

        return redirect()->route('admin.quotes.index')
            ->with('success', 'Kutipan motivasi berhasil ditambahkan.');
    }

    public function edit(Quote $quote): View
    {
        $viewName = view()->exists('admin.quotes.edit') ? 'admin.quotes.edit' : 'dashboard';
        return view($viewName, compact('quote'));
    }

    public function update(Request $request, Quote $quote): RedirectResponse
    {
        $validated = $request->validate([
            'quote_text' => ['required', 'string', 'max:1000'],
            'author'     => ['required', 'string', 'max:255'],
            'is_active'  => ['nullable', 'boolean'],
        ]);

        $validated['is_active'] = $validated['is_active'] ?? false;
        $quote->update($validated);

        return redirect()->route('admin.quotes.index')
            ->with('success', 'Kutipan motivasi berhasil diperbarui.');
    }

    public function destroy(Quote $quote): RedirectResponse
    {
        $quote->delete();

        return redirect()->route('admin.quotes.index')
            ->with('success', 'Kutipan motivasi berhasil dihapus.');
    }
}
