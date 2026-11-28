<?php

namespace App\Http\Controllers;

use App\Models\DashboardTodo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardTodoController extends Controller
{
    public function __construct()
    {
        $this->middleware('role:admin,segreteria,contabile');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => 'required|string|max:255',
        ]);

        $nextPosition = (int) DashboardTodo::max('position') + 1;

        DashboardTodo::create([
            'title' => trim($data['title']),
            'done' => false,
            'position' => $nextPosition,
        ]);

        return back();
    }

    public function update(Request $request, DashboardTodo $dashboardTodo)
    {
        $data = $request->validate([
            'done' => 'required|boolean',
        ]);

        $dashboardTodo->update([
            'done' => $data['done'],
        ]);

        return back();
    }

    public function destroy(DashboardTodo $dashboardTodo)
    {
        $dashboardTodo->delete();

        return back();
    }

    public function reorder(Request $request)
    {
        $data = $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'integer|exists:dashboard_todos,id',
        ]);

        DB::transaction(function () use ($data) {
            foreach ($data['ids'] as $index => $id) {
                DashboardTodo::where('id', $id)->update(['position' => $index]);
            }
        });

        return back();
    }
}
