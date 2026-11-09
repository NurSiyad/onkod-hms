<?php

namespace App\Http\Controllers;

use App\Models\ErpAccountGroup;
use Illuminate\Http\Request;

class ErpGroupController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index()
    {
        if (!auth()->user()->hasPermission('erp.view')) {
            abort(403, 'Unauthorized action.');
        }

        $groups = ErpAccountGroup::withCount('accounts')->orderBy('name')->get();
        return view('erp.groups.index', compact('groups'));
    }

    public function store(Request $request)
    {
        if (!auth()->user()->hasPermission('erp.create')) {
            abort(403, 'Unauthorized action.');
        }

        $request->validate([
            'name'        => 'required|string|max:255|unique:erp_account_groups,name',
            'type'        => 'required|in:asset,liability,equity,revenue,expense',
            'description' => 'nullable|string'
        ]);

        ErpAccountGroup::create(array_merge($request->only(['name', 'type', 'description']), ['is_system' => false]));

        return redirect()->route('erp.groups.index')->with('success', 'Account group created successfully.');
    }

    public function update(Request $request, $id)
    {
        if (!auth()->user()->hasPermission('erp.edit')) {
            abort(403, 'Unauthorized action.');
        }

        $group = ErpAccountGroup::findOrFail($id);

        if ($group->is_system) {
            return redirect()->route('erp.groups.index')->with('error', 'Cannot edit system account groups.');
        }

        $request->validate([
            'name'        => 'required|string|max:255|unique:erp_account_groups,name,' . $id,
            'type'        => 'required|in:asset,liability,equity,revenue,expense',
            'description' => 'nullable|string'
        ]);

        $group->update($request->only(['name', 'type', 'description']));
        return redirect()->route('erp.groups.index')->with('success', 'Account group updated successfully.');
    }

    public function destroy($id)
    {
        if (!auth()->user()->hasPermission('erp.delete')) {
            abort(403, 'Unauthorized action.');
        }

        $group = ErpAccountGroup::findOrFail($id);

        if ($group->is_system) {
            return redirect()->route('erp.groups.index')->with('error', 'Cannot delete system account groups.');
        }

        if ($group->accounts()->exists()) {
            return redirect()->route('erp.groups.index')->with('error', 'Cannot delete account group containing active accounts.');
        }

        $group->delete();

        return redirect()->route('erp.groups.index')->with('success', 'Account group deleted successfully.');
    }

    public function create()
    {
        return redirect()->route('erp.groups.index');
    }

    public function show($id)
    {
        return redirect()->route('erp.groups.index');
    }

    public function edit($id)
    {
        return redirect()->route('erp.groups.index');
    }
}
