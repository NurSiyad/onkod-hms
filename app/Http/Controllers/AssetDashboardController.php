<?php

namespace App\Http\Controllers;

use App\Models\FixedAsset;
use App\Models\FixedAssetMaintenance;
use App\Models\AssetCategory;
use Carbon\Carbon;

class AssetDashboardController extends Controller
{
    public function index()
    {
        if (!auth()->user()->hasPermission('assets.view')) {
            abort(403, 'Unauthorized.');
        }

        $totalAssets        = FixedAsset::count();
        $inUse              = FixedAsset::where('status', 'in_use')->count();
        $available          = FixedAsset::where('status', 'available')->count();
        $underMaintenance   = FixedAsset::where('status', 'under_maintenance')->count();
        $disposed           = FixedAsset::where('status', 'disposed')->count();

        $totalValue         = FixedAsset::whereNotIn('status', ['disposed'])->sum('current_value');
        $totalCost          = FixedAsset::whereNotIn('status', ['disposed'])->sum('purchase_cost');

        // Warranty expiring within 30 days
        $warrantyExpiring = FixedAsset::whereNotNull('warranty_expiry')
            ->where('warranty_expiry', '>=', now()->toDateString())
            ->where('warranty_expiry', '<=', now()->addDays(30)->toDateString())
            ->whereNotIn('status', ['disposed', 'retired'])
            ->count();

        // Maintenance due/overdue (scheduled or in_progress, scheduled_date <= today)
        $maintenanceDue = FixedAssetMaintenance::whereIn('status', ['scheduled', 'in_progress'])
            ->where('scheduled_date', '<=', now()->toDateString())
            ->count();

        // Assets by department
        $assetsByDept = FixedAsset::with('department')
            ->whereNotNull('department_id')
            ->selectRaw('department_id, count(*) as total')
            ->groupBy('department_id')
            ->get();

        // Assets by category
        $assetsByCategory = FixedAsset::with('category')
            ->selectRaw('category_id, count(*) as total, sum(current_value) as total_value')
            ->groupBy('category_id')
            ->get();

        // Recent assets
        $recentAssets = FixedAsset::with('category')->latest()->take(8)->get();

        // Upcoming maintenance (next 7 days)
        $upcomingMaintenance = FixedAssetMaintenance::with('asset')
            ->where('status', 'scheduled')
            ->whereBetween('scheduled_date', [now()->toDateString(), now()->addDays(7)->toDateString()])
            ->orderBy('scheduled_date')
            ->take(5)
            ->get();

        // Warranty expiring soon list (top 5)
        $warrantyExpiringSoon = FixedAsset::whereNotNull('warranty_expiry')
            ->where('warranty_expiry', '>=', now()->toDateString())
            ->where('warranty_expiry', '<=', now()->addDays(30)->toDateString())
            ->whereNotIn('status', ['disposed', 'retired'])
            ->orderBy('warranty_expiry')
            ->take(5)
            ->get();

        return view('assets.dashboard', compact(
            'totalAssets', 'inUse', 'available', 'underMaintenance', 'disposed',
            'totalValue', 'totalCost', 'warrantyExpiring', 'maintenanceDue',
            'assetsByDept', 'assetsByCategory', 'recentAssets',
            'upcomingMaintenance', 'warrantyExpiringSoon'
        ));
    }
}
