<?php

namespace App\Http\Controllers;

use App\Models\RunLog;
use Illuminate\Http\Request;

class LogController extends Controller
{
     public function index()
    {
        $logs = RunLog::with('schema')->latest()->paginate(30);
        return view('logs.index', compact('logs'));
    }

    public function clear()
    {
        RunLog::truncate();
        return redirect()->route('logs.index')->with('success', 'All logs cleared.');
    }

}
