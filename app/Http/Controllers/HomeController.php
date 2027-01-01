<?php

namespace App\Http\Controllers;

use App\Models\Achiever;
use App\Models\DocumentCategory;
use App\Models\DocumentMedia;
use App\Models\Gallery;
use App\Models\Quote;
use App\Models\Testimonial;
use App\Support\Site;
use Illuminate\Support\Facades\Storage;

class HomeController extends Controller
{
    public function index()
    {
        if (setting('maintenance.mode') === 'enabled') {
            return view('maintenance');
        }

        $quotes = Quote::orderBy('id')->get();

        return view('index', [
            // One quote per day, the same for everyone
            'quote' => $quotes->isEmpty() ? null : $quotes[intdiv(Site::now()->startOfDay()->timestamp + 43200, 86400) % $quotes->count()],
            'testimonials' => Testimonial::latest()->get(),
            // A few photos from each of the newest albums
            'photos' => Gallery::latest()->latest('id')->take(3)->get()->flatMap(fn ($gallery) => collect($gallery->images)->filter()->take(2)),
            'achievers' => Achiever::approved()->orderByDesc('year')->latest('id')->take(4)->get(),
        ]);
    }

    public function documentCategories()
    {
        return view('download', [
            'categories' => DocumentCategory::withCount('documents')->orderBy('name')->get(),
        ]);
    }

    public function document(string $slug)
    {
        $category = DocumentCategory::where('slug', $slug)->first();

        if (! $category) {
            return redirect()->route('documents')->with('error', __('यह श्रेणी नहीं मिली।'));
        }

        return view('document', [
            'category' => $category,
            'documents' => $category->documents()->latest('updated_at')->get(),
        ]);
    }

    public function download(int $id)
    {
        $document = DocumentMedia::findOrFail($id);

        abort_unless(Storage::disk('public')->exists($document->file_path), 404);

        $extension = pathinfo($document->file_path, PATHINFO_EXTENSION) ?: 'pdf';
        $name = str_replace(['/', '\\', '%'], '-', $document->title);

        return Storage::disk('public')->download($document->file_path, "$name.$extension");
    }
}
