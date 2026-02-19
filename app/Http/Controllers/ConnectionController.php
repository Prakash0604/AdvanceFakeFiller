<?php

namespace App\Http\Controllers;

use App\Models\DbConnection;
use Illuminate\Http\Request;

class ConnectionController extends Controller
{
    public function index()
    {
        $connections = DbConnection::latest()->get();
        return view('connections.index', compact('connections'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name'     => 'required|string|max:255',
            'driver'   => 'required|in:mysql,pgsql,sqlite,sqlsrv',
            'host'     => 'nullable|string',
            'port'     => 'nullable|integer',
            'database' => 'required|string',
            'username' => 'nullable|string',
            'password' => 'nullable|string',
        ]);

        DbConnection::create($request->only([
            'name', 'driver', 'host', 'port', 'database', 'username', 'password'
        ]));

        return redirect()->route('connections.index')->with('success', 'Connection saved!');
    }

    public function destroy(DbConnection $connection)
    {
        $connection->delete();
        return redirect()->route('connections.index')->with('success', 'Connection deleted.');
    }
}