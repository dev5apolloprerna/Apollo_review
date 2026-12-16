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
        return view('terms-of-services');
    } 
}