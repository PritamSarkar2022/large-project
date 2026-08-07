<?php

namespace App\Http\Controllers;

use App\Models\Gig;
use App\Models\GigImage;
use App\Models\Category;
use App\Services\ImageOptimizerService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class GigController extends Controller
{
    protected $imageOptimizer;

    public function __construct(ImageOptimizerService $imageOptimizer)
    {
        $this->imageOptimizer = $imageOptimizer;
    }

    public function index()
    {
        $gigs = Cache::remember('gigs_available', 600, function () {
            return Gig::where('status', 'active')
                ->with(['user', 'category', 'images'])
                ->orderBy('featured', 'desc')
                ->orderBy('created_at', 'desc')
                ->paginate(24);
        });

        return view('worker.gigs.index', compact('gigs'));
    }

    public function show($username, $slug)
    {
        $gig = Gig::whereHas('user', function ($q) use ($username) {
                $q->where('username', $username);
            })
            ->where('slug', $slug)
            ->with(['user', 'category', 'images', 'reviews.user'])
            ->firstOrFail();

        if ($gig->status !== 'active') {
            abort(404);
        }

        // SEO Meta
        seo()->title($gig->title . ' by ' . $gig->user->name);
        seo()->description(Str::limit($gig->description, 160));
        seo()->image($gig->images->first()?->path);

        return view('worker.gigs.show', compact('gig'));
    }

    public function create()
    {
        $categories = Category::where('type', 'gig')->where('active', true)->get();
        return view('worker.gigs.create', compact('categories'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:200',
            'description' => 'required|string|max:5000',
            'category_id' => 'required|exists:categories,id',
            'price' => 'required|numeric|min:1|max:10000',
            'delivery_days' => 'required|integer|min:1|max:365',
            'images.*' => 'nullable|image|max:5120',
            'featured' => 'boolean',
        ]);

        DB::beginTransaction();
        try {
            $slug = Str::slug($request->title) . '-' . Auth::id();
            
            $gig = Gig::create([
                'user_id' => Auth::id(),
                'title' => $request->title,
                'slug' => $slug,
                'description' => $request->description,
                'category_id' => $request->category_id,
                'price' => $request->price,
                'delivery_days' => $request->delivery_days,
                'featured' => $request->has('featured'),
                'status' => 'pending_review',
            ]);

            // Handle featured fee
            if ($request->has('featured')) {
                $featuredFee = config('marketplace.featured_gig_fee', 5);
                $wallet = Wallet::where('user_id', Auth::id())->where('type', 'earning')->first();
                
                if ($wallet->balance < $featuredFee) {
                    throw new \Exception('Insufficient balance for featured gig');
                }
                
                $wallet->decrement('balance', $featuredFee);
            }

            // Upload and optimize images
            if ($request->hasFile('images')) {
                foreach ($request->file('images') as $index => $image) {
                    $optimizedPath = $this->imageOptimizer->optimizeAndStore($image, 'gigs');
                    
                    GigImage::create([
                        'gig_id' => $gig->id,
                        'path' => $optimizedPath,
                        'sort_order' => $index,
                    ]);
                }
            }

            DB::commit();
            Cache::forget('gigs_available');

            return redirect()->route('gigs.my-gigs')
                ->with('success', 'Gig created successfully. Pending admin review.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => $e->getMessage()])->withInput();
        }
    }

    public function edit(Gig $gig)
    {
        if ($gig->user_id !== Auth::id()) {
            abort(403);
        }

        $categories = Category::where('type', 'gig')->where('active', true)->get();
        return view('worker.gigs.edit', compact('gig', 'categories'));
    }

    public function update(Request $request, Gig $gig)
    {
        if ($gig->user_id !== Auth::id()) {
            abort(403);
        }

        $request->validate([
            'title' => 'required|string|max:200',
            'description' => 'required|string|max:5000',
            'category_id' => 'required|exists:categories,id',
            'price' => 'required|numeric|min:1|max:10000',
            'delivery_days' => 'required|integer|min:1|max:365',
            'images.*' => 'nullable|image|max:5120',
        ]);

        DB::beginTransaction();
        try {
            $gig->update([
                'title' => $request->title,
                'description' => $request->description,
                'category_id' => $request->category_id,
                'price' => $request->price,
                'delivery_days' => $request->delivery_days,
                'status' => 'pending_review',
            ]);

            // Handle new images
            if ($request->hasFile('images')) {
                foreach ($request->file('images') as $index => $image) {
                    $optimizedPath = $this->imageOptimizer->optimizeAndStore($image, 'gigs');
                    
                    GigImage::create([
                        'gig_id' => $gig->id,
                        'path' => $optimizedPath,
                        'sort_order' => $gig->images()->count() + $index,
                    ]);
                }
            }

            DB::commit();
            Cache::forget('gigs_available');

            return redirect()->route('gigs.my-gigs')
                ->with('success', 'Gig updated successfully. Pending review.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => $e->getMessage()])->withInput();
        }
    }

    public function destroy(Gig $gig)
    {
        if ($gig->user_id !== Auth::id()) {
            abort(403);
        }

        $gig->delete();
        Cache::forget('gigs_available');

        return redirect()->route('gigs.my-gigs')
            ->with('success', 'Gig deleted successfully.');
    }

    public function myGigs()
    {
        $gigs = Gig::where('user_id', Auth::id())
            ->with(['category', 'images'])
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return view('worker.gigs.my-gigs', compact('gigs'));
    }
}
