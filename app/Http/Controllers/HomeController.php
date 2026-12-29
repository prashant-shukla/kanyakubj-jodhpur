<?php

namespace App\Http\Controllers;

use App\Models\DocumentCategory;
use App\Models\DocumentMedia;
use App\Models\Event;
use App\Models\Gallery;
use App\Models\Quote;
use App\Models\Testimonial;
use Illuminate\Support\Facades\Storage;

class HomeController extends Controller
{
    public function index()
    {
        if (setting('maintenance.mode') === 'enabled') {
            return view('maintenance');
        }

        return view('index', [
            'quote' => Quote::inRandomOrder()->first(),
            'testimonials' => Testimonial::latest()->get(),
            'events' => Event::upcoming()->take(3)->get(),
            'photos' => Gallery::latest()->take(4)->get()->pluck('images')->flatten()->filter()->take(5),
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
