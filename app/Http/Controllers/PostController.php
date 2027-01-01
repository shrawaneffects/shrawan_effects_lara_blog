<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Models\Category;
use App\Models\Tag;
use Illuminate\Http\Request;

class PostController extends Controller
{
    public function show($slug, Request $request)
    {
        $postQuery = Post::with(['author', 'category', 'tags']);

        // Check if draft preview is allowed for author/admin
        if (auth()->check() && (auth()->user()->isAdmin() || auth()->user()->isAuthor())) {
            $post = $postQuery->where('slug', $slug)->first();
        } else {
            $post = $postQuery->published()->where('slug', $slug)->first();
        }

        if (!$post) {
            $page = \App\Models\Page::where('slug', $slug)->where('status', 'published')->first();
            if ($page) {
                return view('frontend.pages.show', compact('page'));
            }
            abort(404);
        }

        // Increment views with session throttle
        $sessionKey = 'viewed_post_' . $post->id;
        if (!$request->session()->has($sessionKey)) {
            $post->increment('views_count');
            $request->session()->put($sessionKey, true);
        }

        // Approved comments with user and nested replies
        $comments = $post->comments()
            ->where('status', 'approved')
            ->whereNull('parent_id')
            ->with(['user', 'replies.user'])
            ->latest()
            ->get();

        // Related posts (from same category or matching tags)
        $relatedPosts = Post::published()
            ->where('id', '!=', $post->id)
            ->where(function ($q) use ($post) {
                if ($post->category_id) {
                    $q->where('category_id', $post->category_id);
                }
            })
            ->take(3)
            ->get();

        if ($relatedPosts->count() < 3) {
            $morePosts = Post::published()
                ->where('id', '!=', $post->id)
                ->whereNotIn('id', $relatedPosts->pluck('id'))
                ->take(3 - $relatedPosts->count())
                ->get();
            $relatedPosts = $relatedPosts->merge($morePosts);
        }

        // Previous and Next Post
        $previousPost = Post::published()
            ->where('id', '<', $post->id)
            ->orderBy('id', 'desc')
            ->first();

        $nextPost = Post::published()
            ->where('id', '>', $post->id)
            ->orderBy('id', 'asc')
            ->first();

        // Popular & Recent posts for sidebar (3 recent posts, 5 categories, 5 comments)
        $popularPosts = Post::published()->orderByDesc('views_count')->take(4)->get();
        $recentPosts = Post::published()->where('id', '!=', $post->id)->latest('published_at')->take(3)->get();
        $categories = Category::where('is_active', true)->withCount('publishedPosts')->get();
        $topCategories = Category::where('is_active', true)->withCount('publishedPosts')->orderByDesc('published_posts_count')->take(5)->get();
        $topComments = \App\Models\Comment::where('status', 'approved')->with(['post', 'user'])->latest()->take(5)->get();

        return view('frontend.blog.show', compact(
            'post',
            'comments',
            'relatedPosts',
            'previousPost',
            'nextPost',
            'popularPosts',
            'recentPosts',
            'categories',
            'topCategories',
            'topComments'
        ));
    }
}
