<?php

namespace App\Http\Controllers;

use App\Models\DepartmentAsset;
use App\Models\FoundPost;
use App\Models\LostReport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class FoundPostController extends Controller
{
    public function index(): View
    {
        $posts = FoundPost::query()
            ->withCount('departmentMatches')
            ->latest()
            ->paginate(12);

        return view('found-posts.index', compact('posts'));
    }

    public function create(): View
    {
        return view('found-posts.create', [
            'categories' => LostReport::availableCategories(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'item_name' => ['required', 'string', 'max:150'],
            'category' => ['required', 'string', 'max:80', Rule::in(array_keys(LostReport::availableCategories()))],
            'description' => ['required', 'string', 'min:5', 'max:2000'],
            'found_date' => ['required', 'date', 'before_or_equal:today'],
            'location' => ['required', 'string', 'max:255'],
        ]);

        $post = DB::transaction(function () use ($request, $validated) {
            $post = FoundPost::create([
                ...$validated,
                'posted_by_id' => $request->user()->id,
            ]);

            $matches = DepartmentAsset::query()
                ->where('status', DepartmentAsset::STATUS_MISSING)
                ->where('category', $validated['category'])
                ->whereRaw('LOWER(TRIM(item_name)) = ?', [mb_strtolower(trim($validated['item_name']))])
                ->get();

            foreach ($matches as $asset) {
                $asset->matches()->create(['found_post_id' => $post->id]);
            }

            if ($matches->isNotEmpty()) {
                $post->update(['status' => FoundPost::STATUS_DEPARTMENT_ALERTED]);
            }

            return $post;
        });

        return redirect()->route('found-posts.show', $post)
            ->with('status_message', $post->status === FoundPost::STATUS_DEPARTMENT_ALERTED
                ? 'Found post submitted. The matching department has been alerted.'
                : 'Found post submitted.');
    }

    public function show(FoundPost $foundPost): View
    {
        return view('found-posts.show', ['post' => $foundPost]);
    }
}
