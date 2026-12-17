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
        // Once the real Privacy Policy is published (Admin -> Policies), this address shows it too. No redirect: Google's app settings use this URL.
        $policy = \App\Models\PolicyPage::where('slug', 'privacy-policy')->where('is_published', true)->with('currentVersion')->first();
        if ($policy?->currentVersion && ! str_contains($policy->currentVersion->content, 'Draft template')) {
            return app(\App\Http\Controllers\Public\SiteController::class)->policy('privacy-policy');
        }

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