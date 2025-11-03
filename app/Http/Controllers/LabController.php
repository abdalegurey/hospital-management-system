<?php

namespace App\Http\Controllers;

use App\Models\LabTest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LabController extends Controller
{
    public function index()
    {
        $labTests = LabTest::with(['patient', 'doctor'])
            ->orderBy('created_at', 'desc')
            ->paginate(10);
            
        return view('laboratory.index', compact('labTests'));
    }
    
    public function requestTest()
    {
        return view('laboratory.request');
    }
}
