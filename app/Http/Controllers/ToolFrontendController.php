<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Models\Setting;
use App\Models\Tool;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class ToolFrontendController extends Controller
{
    /**
     * Display the dedicated Web Tools suite page.
     */
    public function index(): View
    {
        $tools = collect();

        try {
            if (Schema::hasTable('tools')) {
                $tools = Tool::active()->frontend()->ordered()->get();
            }
        } catch (\Throwable $e) {
        }

        $recentPosts = collect();
        try {
            if (class_exists(Post::class)) {
                $recentPosts = Post::published()
                    ->latest('published_at')
                    ->with(['category', 'author'])
                    ->limit(4)
                    ->get();
            }
        } catch (\Throwable $e) {
        }

        $siteName = Setting::get('site_name', config('app.name', 'Shrawan Effects'));

        return view('frontend.tools.index', compact('tools', 'recentPosts', 'siteName'));
    }
}
