<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;
use Cache; 
class PagesController extends Controller
{
    public function __construct()
    {
        // dd('__construct');
        Cache::flush();
    }
    
        public function privacypolicy()
    {
        return view('privacy_policy');
    } 
    
     public function termscondition()
    {
        // One set of terms: once the real Terms and Conditions are published (Admin -> Policies), this old address shows them.
        $terms = \App\Models\PolicyPage::where('slug', 'terms-and-conditions')->where('is_published', true)->with('currentVersion')->first();
        if ($terms?->currentVersion && ! str_contains($terms->currentVersion->content, 'Draft template')) {
            return redirect()->route('policy', 'terms-and-conditions');
        }

        return view('terms-of-services');
    } 
}