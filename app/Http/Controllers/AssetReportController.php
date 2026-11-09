<?php

namespace App\Http\Controllers;

use App\Models\FixedAsset;
use App\Models\FixedAssetMaintenance;
use App\Models\FixedAssetTransfer;
use App\Models\FixedAssetDisposal;
use App\Models\FixedAssetDepreciation;
use App\Models\AssetCategory;
use App\Models\Department;
use App\Services\AssetService;
use Illuminate\Http\Request;

class AssetReportController extends Controller
{
    public function __construct(protected AssetService $assetService) {}

    public function index()
    {
        if (!auth()->user()->hasPermission('assets.reports')) abort(403);
        return view('assets.reports.index');
    }

    public function show(Request $request, string $report)
    {
        if (!auth()->user()->hasPermission('assets.reports')) abort(403);

        return match ($report) {
            'register'        => $this->assetRegister($request),
            'assignments'     => $this->assignmentReport($request),
            'transfers'       => $this->transferReport($request),
            'maintenance'     => $this->maintenanceReport($request),
            'depreciation'    => $this->depreciationReport($request),
            'warranty'        => $this->warrantyReport($request),
            'disposal'        => $this->disposalReport($request),
            'value-summary'   => $this->valueSummaryReport($request),
            default           => abort(404),
        };
    }

    private function assetRegister(Request $request)
    {
        $query = FixedAsset::with(['category', 'department', 'vendor'])->orderBy('asset_number');

        if ($request->filled('category_id'))  $query->where('category_id', $request->category_id);
        if ($request->filled('department_id'))$query->where('department_id', $request->department_id);
        if ($request->filled('status'))       $query->where('status', $request->status);

        $assets      = $query->get();
        $categories  = AssetCategory::orderBy('name')->get();
        $departments = Department::orderBy('name')->get();

        return view('assets.reports.register', compact('assets', 'categories', 'departments', 'request'));
    }

    private function assignmentReport(Request $request)
    {
        $assets = FixedAsset::with(['assignments.assigner', 'department'])
            ->whereNotNull('assigned_to')
            ->orderBy('name')
            ->get();

        return view('assets.reports.assignments', compact('assets'));
    }

    private function transferReport(Request $request)
    {
        $query = FixedAssetTransfer::with(['asset', 'requester', 'approver'])->orderBy('transfer_date', 'desc');

        if ($request->filled('status')) $query->where('status', $request->status);
        if ($request->filled('from'))   $query->where('transfer_date', '>=', $request->from);
        if ($request->filled('to'))     $query->where('transfer_date', '<=', $request->to);

        $transfers = $query->get();
        return view('assets.reports.transfers', compact('transfers', 'request'));
    }

    private function maintenanceReport(Request $request)
    {
        $query = FixedAssetMaintenance::with(['asset', 'technicianStaff'])->orderBy('scheduled_date', 'desc');

        if ($request->filled('status')) $query->where('status', $request->status);
        if ($request->filled('type'))   $query->where('maintenance_type', $request->type);
        if ($request->filled('from'))   $query->where('scheduled_date', '>=', $request->from);
        if ($request->filled('to'))     $query->where('scheduled_date', '<=', $request->to);

        $maintenances = $query->get();
        $totalCost    = $maintenances->sum('cost');

        return view('assets.reports.maintenance', compact('maintenances', 'totalCost', 'request'));
    }

    private function depreciationReport(Request $request)
    {
        $assets = FixedAsset::with(['category', 'depreciations.period'])
            ->whereNotIn('status', ['disposed'])
            ->orderBy('name')
            ->get()
            ->map(function ($asset) {
                $asset->deprec_info = $this->assetService->calculateDepreciation($asset);
                return $asset;
            });

        $totalCost        = $assets->sum('purchase_cost');
        $totalAccumulated = $assets->sum('accumulated_depreciation');
        $totalBookValue   = $assets->sum('book_value');

        return view('assets.reports.depreciation', compact('assets', 'totalCost', 'totalAccumulated', 'totalBookValue'));
    }

    private function warrantyReport(Request $request)
    {
        $filter = $request->get('filter', 'all');

        $query = FixedAsset::with(['category', 'vendor'])
            ->whereNotNull('warranty_expiry')
            ->whereNotIn('status', ['disposed'])
            ->orderBy('warranty_expiry');

        if ($filter === 'expiring_soon') {
            $query->where('warranty_expiry', '>=', now()->toDateString())
                  ->where('warranty_expiry', '<=', now()->addDays(30)->toDateString());
        } elseif ($filter === 'expired') {
            $query->where('warranty_expiry', '<', now()->toDateString());
        } elseif ($filter === 'active') {
            $query->where('warranty_expiry', '>', now()->addDays(30)->toDateString());
        }

        $assets = $query->get();
        return view('assets.reports.warranty', compact('assets', 'filter'));
    }

    private function disposalReport(Request $request)
    {
        $disposals = FixedAssetDisposal::with(['asset.category', 'approver'])
            ->orderBy('disposal_date', 'desc')
            ->get();

        $totalProceeds = $disposals->sum('proceeds');
        $totalGain     = $disposals->where('gain_loss', '>', 0)->sum('gain_loss');
        $totalLoss     = $disposals->where('gain_loss', '<', 0)->sum('gain_loss');

        return view('assets.reports.disposal', compact('disposals', 'totalProceeds', 'totalGain', 'totalLoss'));
    }

    private function valueSummaryReport(Request $request)
    {
        $assets = FixedAsset::with(['category.assetAccount', 'category.accumDepreciationAccount'])
            ->whereNotIn('status', ['disposed'])
            ->get();

        $categories = AssetCategory::with(['assetAccount', 'accumDepreciationAccount'])->get();

        $summaryData = [];
        foreach ($categories as $cat) {
            $catAssets = $assets->where('category_id', $cat->id);
            if ($catAssets->count() === 0) continue;

            $cost        = (float) $catAssets->sum('purchase_cost');
            $salvage     = (float) $catAssets->sum('salvage_value');
            $accumulated = (float) $catAssets->sum(fn($a) => $a->accumulated_depreciation);
            $bookValue   = (float) $catAssets->sum(fn($a) => $a->book_value);

            $summaryData[] = [
                'category_name'             => $cat->name,
                'count'                     => $catAssets->count(),
                'cost'                      => $cost,
                'salvage'                   => $salvage,
                'accumulated'               => $accumulated,
                'book_value'                => $bookValue,
                'asset_account_code'        => optional($cat->assetAccount)->code ?? '150000',
                'accum_deprec_account_code' => optional($cat->accumDepreciationAccount)->code ?? '159000',
            ];
        }

        $totalCost        = (float) collect($summaryData)->sum('cost');
        $totalAccumulated = (float) collect($summaryData)->sum('accumulated');
        $totalBookValue   = (float) collect($summaryData)->sum('book_value');

        return view('assets.reports.value_summary', compact('summaryData', 'totalCost', 'totalAccumulated', 'totalBookValue'));
    }
}
