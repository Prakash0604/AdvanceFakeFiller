<?php
namespace App\Http\Controllers;
use App\Models\Schema; use App\Models\DbConnection; use App\Models\RunLog;

class DashboardController extends Controller {
    public function index() {
        $stats = [
            'schemas'        => Schema::count(),
            'total_inserted' => RunLog::where('status','success')->sum('records_inserted'),
            'logs'           => RunLog::count(),
            'connections'    => DbConnection::count(),
        ];
        $schemas = Schema::latest()->limit(6)->get()->each(fn($s) => $s->fields_count = count($s->fields ?? []));
        $recentLogs = RunLog::with('schema')->latest()->limit(10)->get();
        return view('dashboard', compact('stats','schemas','recentLogs'));
    }
}
