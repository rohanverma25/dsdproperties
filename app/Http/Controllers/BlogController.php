<?php

namespace App\Http\Controllers;

use App\Models\BlogPost;
use App\Models\BlogComment;
use App\Models\GoogleReview;
use Illuminate\Http\Request;

class BlogController extends Controller
{
    public function index(Request $request)
    {
        $search   = $request->input('search');
        $category = $request->input('category');

        // Buttons on /blog: category value in the URL => label (30 Dec 2026)
        $allTags = [
            'LDA Scheme Guide' => 'LDA & Awas Vikas Schemes',
            'Buying Tips'      => 'Buying Guides',
            'Legal Advice'     => 'Legal & Documents',
            'Selling Tips'     => 'Selling',
        ];
        // Each button also covers the smaller tags, so every article is under one button.
        // Any other ?category= value (old links) still filters by that single tag.
        $tagGroups = [
            'LDA Scheme Guide' => ['LDA Scheme Guide', 'LDA Schemes', 'Awas Vikas', ''],
            'Buying Tips'      => ['Buying Tips', 'Locality Guide', 'Lucknow Guides'],
            'Legal Advice'     => ['Legal Advice', 'Legal Guide', 'Property Law', 'Property Verification'],
            'Selling Tips'     => ['Selling Tips', 'Seller Guide'],
        ];

        // /blog lists English articles only (user, 17 Nov 2026). Hindi posts stay live at their own URLs.
        $blog = BlogPost::where('status', 'published')
            ->where('language', 'en')
            ->when($search, fn ($query) => $query->orderByRaw('LOCATE(?, title) = 0, LOCATE(?, title)', [$search, $search]))
            ->latest('updated_at')
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('title', 'like', "%{$search}%")
                      ->orWhere('meta_description', 'like', "%{$search}%")
                      ->orWhere('meta_keywords', 'like', "%{$search}%");
                });
            })
            ->when($category, function ($query, $category) use ($tagGroups) {
                $tags = $tagGroups[$category] ?? [$category];
                $query->where(function ($q) use ($tags) {
                    $q->whereIn('tag', $tags);
                    if (in_array('', $tags, true)) $q->orWhereNull('tag');
                });
            })
            ->paginate(20)
            ->withQueryString();

        return view('blogs.show-all', compact('blog', 'search', 'allTags', 'category'));
    }

public function show($slug)
{
    $blog = BlogPost::where('slug', $slug)->firstOrFail();
    $author = $this->authorsBlogs($blog->author_id);

    // ── Recent blogs for sidebar (exclude current) ──
    // Drafts never appear in the sidebar, related posts or home page (26 Nov 2026)
    $recentBlogs = BlogPost::where('status', 'published')
                           ->where('id', '!=', $blog->id)
                           ->latest()
                           ->paginate(10);

    // ── Related posts: same category tag, exclude current ──
    $relatedPosts = BlogPost::where('status', 'published')
                            ->where('id', '!=', $blog->id)
                            ->where('tag', $blog->tag)
                            ->latest()
                            ->take(4)
                            ->get();

    // ── Fallback: if same category has < 4 posts, fill with recent ──
    if ($relatedPosts->count() < 4) {
        $existingIds = $relatedPosts->pluck('id')->push($blog->id);

        $fillPosts = BlogPost::where('status', 'published')
                             ->whereNotIn('id', $existingIds)
                             ->latest()
                             ->take(4 - $relatedPosts->count())
                             ->get();

        $relatedPosts = $relatedPosts->concat($fillPosts);
    }

    $approvedComments = BlogComment::where('blog_post_id', $blog->id)
                                    ->approved()
                                    ->latest()
                                    ->get();

    // Reviews matched to the post's topic first (scheme, then category), then general ones — see ReviewTopics
    $googleReviews = \App\Support\ReviewTopics::reviews(\App\Support\ReviewTopics::forBlog($blog));

    return view('blogs.show', compact('blog', 'recentBlogs', 'author', 'relatedPosts', 'approvedComments', 'googleReviews'));
}
    public function previewBlog(){
        $recentBlogs = BlogPost::latest()->paginate(10);
        return view('blogs.preview-blog-page', compact('recentBlogs'));
    }

    public function homePage(){
        $blogs       = BlogPost::where('status', 'published')->whereNotNull('featured_image')->latest()->take(3)->get();
        $news        = \App\Models\NewsArticle::published()->listed()->latest()->take(3)->get();
        $properties  = \App\Models\PropertyListing::published()->with('images')->latest()->take(6)->get();
        $reviews     = \App\Models\GoogleReview::active()->orderBy('sort_order')->orderByDesc('review_date')->take(6)->get();
        $reviewCount = config('google_reviews.total');
        $reviewAvg   = number_format(config('google_reviews.rating'), 1);
        $localities  = \App\Models\PropertyListing::published()->distinct()->orderBy('locality')->pluck('locality');
        return view('pages.home', compact('blogs', 'news', 'properties', 'reviews', 'reviewCount', 'reviewAvg', 'localities'));
    }
    public function store(Request $request)
    {
        //
    }

    public function edit(Blog $blog)
    {
        //
    }

    public function update(Request $request, Blog $blog)
    {
        //
    }

    public function destroy(Blog $blog)
    {
        //
    }
    // Every post is written by the one real author in config/author.php (18 Nov 2026). This used to pick one of ten
    // invented personas by author_id (and off by one); they were removed. author_id is now ignored.
    public function authorsBlogs($authorId)
    {
        $a = config('author');
        return ['name' => $a['name'], 'description' => $a['bio'], 'url' => url('/author/' . $a['slug'])];
    }

}
