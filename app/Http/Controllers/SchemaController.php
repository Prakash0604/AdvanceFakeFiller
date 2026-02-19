<?php

namespace App\Http\Controllers;

use App\Models\Schema;
use App\Models\DbConnection;
use App\Models\RunLog;
use Illuminate\Http\Request;

class SchemaController extends Controller
{
    public function index()
    {
        $schemas = Schema::with('connection')->latest()->get()->each(fn($s) => $s->fields_count = count($s->fields ?? []));
        return view('schemas.index', compact('schemas'));
    }

    public function create()
    {
        $connections = DbConnection::all();
        return view('schemas.form', compact('connections'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name'       => 'required|string|max:255',
            'table_name' => 'required|string|max:255',
        ]);

        $schema = Schema::create([
            'name'          => $request->name,
            'table_name'    => $request->table_name,
            'connection_id' => $request->connection_id ?: null,
            'default_count' => (int)($request->default_count ?? 50),
            'ignore_errors' => $request->boolean('ignore_errors'),
            'fields'        => json_decode($request->fields_json, true) ?? [],
        ]);

        return redirect()->route('schemas.run', $schema)->with('success', 'Schema created! You can now run it.');
    }

    public function edit(Schema $schema)
    {
        $connections = DbConnection::all();
        return view('schemas.form', compact('schema', 'connections'));
    }

    public function update(Request $request, Schema $schema)
    {
        $request->validate([
            'name'       => 'required|string|max:255',
            'table_name' => 'required|string|max:255',
        ]);

        $schema->update([
            'name'          => $request->name,
            'table_name'    => $request->table_name,
            'connection_id' => $request->connection_id ?: null,
            'default_count' => (int)($request->default_count ?? 50),
            'ignore_errors' => $request->boolean('ignore_errors'),
            'fields'        => json_decode($request->fields_json, true) ?? [],
        ]);

        return redirect()->route('schemas.edit', $schema)->with('success', 'Schema updated!');
    }

    public function destroy(Schema $schema)
    {
        $schema->delete();
        return redirect()->route('schemas.index')->with('success', 'Schema deleted.');
    }

    public function run(Schema $schema)
    {
        $schema->load('connection');
        return view('schemas.run', compact('schema'));
    }
}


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
