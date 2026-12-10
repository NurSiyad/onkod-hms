<?php

namespace App\Http\Controllers;

use App\Models\RadiologyServiceType;
use App\Models\RadiologyRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class RadiologyServiceTypeController extends Controller
{
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            $user = auth()->user();
            if (!$user) {
                return redirect()->route('login');
            }
            if ($user->isRootAdmin()) {
                return $next($request);
            }
            $action = $request->route() ? $request->route()->getActionMethod() : null;
            $requiredPerm = match ($action) {
                'store'            => 'ra.radiology.create',
                'update', 'toggle' => 'ra.radiology.edit',
                'destroy'          => 'ra.radiology.delete',
                default            => 'ra.radiology.view',
            };
            if (!$user->hasPermission($requiredPerm)) {
                abort(403, 'Unauthorized action.');
            }
            return $next($request);
        });
    }

    public function index()
    {
        $serviceTypes = RadiologyServiceType::orderBy('name')->get();
        return view('radiology_service_types.index', compact('serviceTypes'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name'  => 'required|string|max:255|unique:radiology_service_types,name',
            'price' => 'required|numeric|min:0|max:99999999.99',
        ]);

        $code = Str::slug($request->name, '_');

        // Ensure unique code
        $originalCode = $code;
        $count = 1;
        while (RadiologyServiceType::where('code', $code)->exists()) {
            $code = $originalCode . '_' . $count;
            $count++;
        }

        RadiologyServiceType::create([
            'name'   => $request->name,
            'code'   => $code,
            'price'  => round((float) $request->price, 2),
            'status' => true,
        ]);

        return redirect()->route('radiology_service_types.index')->with('success', 'Radiology service type created successfully.');
    }

    /**
     * AJAX PUT — update name, price, and status; returns JSON.
     * Updating price never retroactively modifies existing radiology requests, bills, payments, or GL entries.
     */
    public function update(Request $request, RadiologyServiceType $type)
    {
        $request->validate([
            'name'   => 'required|string|max:255|unique:radiology_service_types,name,' . $type->id,
            'price'  => 'required|numeric|min:0|max:99999999.99',
            'status' => 'required|in:0,1',
        ]);

        $type->update([
            'name'   => $request->name,
            'price'  => round((float) $request->price, 2),
            'status' => (bool) $request->status,
        ]);

        // If the request is AJAX, return JSON; otherwise redirect (graceful degradation)
        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'price'   => number_format((float) $type->price, 2, '.', ''),
                'message' => 'Service type updated successfully.',
            ]);
        }

        return redirect()->route('radiology_service_types.index')->with('success', 'Radiology service type updated successfully.');
    }

    /**
     * Toggle active/inactive status — returns JSON.
     */
    public function toggle(RadiologyServiceType $type)
    {
        $type->update([
            'status' => !$type->status,
        ]);

        return response()->json([
            'success' => true,
            'status'  => (bool) $type->status,
            'message' => 'Status updated to ' . ($type->status ? 'Active' : 'Inactive') . '.',
        ]);
    }

    /**
     * Delete a service type — blocks if it is in use by radiology requests.
     */
    public function destroy(RadiologyServiceType $type)
    {
        $inUse = RadiologyRequest::where('service_type', $type->code)->count();

        if ($inUse > 0) {
            return response()->json([
                'success' => false,
                'message' => "Cannot delete <strong>{$type->name}</strong> because it is currently used by <strong>{$inUse}</strong> radiology request(s). "
                           . "Please reassign those requests before deleting this service type.",
            ], 422);
        }

        $type->delete();

        return response()->json([
            'success' => true,
            'message' => "Service type <strong>{$type->name}</strong> deleted successfully.",
        ]);
    }
}
