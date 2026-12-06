<?php

namespace App\Http\Controllers;

use App\Models\Accessory;
use App\Models\Asset;
use App\Models\Component;
use App\Models\Consumable;
use App\Models\Employee;
use App\Models\ItemRequest;
use App\Models\SoftwareLicense;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $query = trim((string) $request->query('q', ''));
        if (mb_strlen($query) < 2) {
            return response()->json(['results' => []]);
        }

        $user = auth()->user();
        $results = [];

        if ($user->hasPermission('assets.view')) {
            Asset::query()
                ->where(function ($q) use ($query) {
                    $q->where('asset_code', 'like', "%{$query}%")
                        ->orWhere('name', 'like', "%{$query}%")
                        ->orWhere('serial_number', 'like', "%{$query}%")
                        ->orWhere('hostname', 'like', "%{$query}%");
                })
                ->limit(5)
                ->get()
                ->each(function (Asset $asset) use (&$results) {
                    $results[] = [
                        'group' => 'Assets',
                        'title' => $asset->name,
                        'subtitle' => $asset->asset_code.($asset->serial_number ? ' · S/N: '.$asset->serial_number : ''),
                        'badge' => $asset->status_label,
                        'url' => route('assets.show', $asset),
                        'icon' => 'bi-box-seam',
                    ];
                });
        }

        if ($user->hasPermission('employees.view')) {
            Employee::query()
                ->where(function ($q) use ($query) {
                    $q->where('name', 'like', "%{$query}%")
                        ->orWhere('employee_code', 'like', "%{$query}%")
                        ->orWhere('email', 'like', "%{$query}%");
                })
                ->limit(5)
                ->get()
                ->each(function (Employee $employee) use (&$results) {
                    $results[] = [
                        'group' => 'Employees',
                        'title' => $employee->display_name,
                        'subtitle' => $employee->employee_code.($employee->email ? ' · '.$employee->email : ''),
                        'badge' => $employee->status_label,
                        'url' => route('employees.show', $employee),
                        'icon' => 'bi-person',
                    ];
                });
        }

        if ($user->hasPermission('licenses.view')) {
            SoftwareLicense::query()
                ->where(function ($q) use ($query) {
                    $q->where('name', 'like', "%{$query}%")
                        ->orWhere('publisher', 'like', "%{$query}%");
                })
                ->limit(5)
                ->get()
                ->each(function (SoftwareLicense $license) use (&$results) {
                    $results[] = [
                        'group' => 'Software Licenses',
                        'title' => $license->name,
                        'subtitle' => $license->publisher ?: 'Software License',
                        'badge' => ucwords(str_replace('_', ' ', (string) $license->status)),
                        'url' => route('software-licenses.show', $license),
                        'icon' => 'bi-key',
                    ];
                });
        }

        if ($user->hasPermission('accessories.view')) {
            Accessory::query()
                ->where(function ($q) use ($query) {
                    $q->where('name', 'like', "%{$query}%")
                        ->orWhere('sku', 'like', "%{$query}%");
                })
                ->limit(5)
                ->get()
                ->each(function (Accessory $accessory) use (&$results) {
                    $results[] = [
                        'group' => 'Accessories',
                        'title' => $accessory->name,
                        'subtitle' => ($accessory->sku ? $accessory->sku.' · ' : '').$accessory->available_quantity.' available',
                        'badge' => $accessory->stock_status_label ?? ucfirst((string) $accessory->status),
                        'url' => route('accessories.show', $accessory),
                        'icon' => 'bi-mouse2',
                    ];
                });
        }

        if ($user->hasPermission('consumables.view')) {
            Consumable::query()
                ->where(function ($q) use ($query) {
                    $q->where('name', 'like', "%{$query}%")
                        ->orWhere('sku', 'like', "%{$query}%");
                })
                ->limit(5)
                ->get()
                ->each(function (Consumable $consumable) use (&$results) {
                    $results[] = [
                        'group' => 'Consumables',
                        'title' => $consumable->name,
                        'subtitle' => ($consumable->sku ? $consumable->sku.' · ' : '').$consumable->available_quantity.' available',
                        'badge' => $consumable->stock_status_label ?? ucfirst((string) $consumable->status),
                        'url' => route('consumables.show', $consumable),
                        'icon' => 'bi-box2',
                    ];
                });
        }

        if ($user->hasPermission('components.view')) {
            Component::query()
                ->where(function ($q) use ($query) {
                    $q->where('name', 'like', "%{$query}%")
                        ->orWhere('sku', 'like', "%{$query}%")
                        ->orWhere('part_number', 'like', "%{$query}%");
                })
                ->limit(5)
                ->get()
                ->each(function (Component $component) use (&$results) {
                    $results[] = [
                        'group' => 'Components',
                        'title' => $component->name,
                        'subtitle' => ($component->sku ? $component->sku.' · ' : '').$component->available_quantity.' available',
                        'badge' => $component->stock_status_label ?? ucfirst((string) $component->status),
                        'url' => route('components.show', $component),
                        'icon' => 'bi-motherboard',
                    ];
                });
        }

        if ($user->hasPermission('requests.view_all') || $user->hasPermission('requests.view_own')) {
            $reqQuery = ItemRequest::query()
                ->where(function ($q) use ($query) {
                    $q->where('request_number', 'like', "%{$query}%")
                        ->orWhere('purpose', 'like', "%{$query}%");
                });
            if (! $user->hasPermission('requests.view_all')) {
                $reqQuery->where('requested_by', $user->id);
            }
            $reqQuery->limit(5)->get()->each(function (ItemRequest $itemRequest) use (&$results) {
                $results[] = [
                    'group' => 'Requests',
                    'title' => $itemRequest->request_number,
                    'subtitle' => $itemRequest->purpose ? str($itemRequest->purpose)->limit(40)->toString() : ucfirst($itemRequest->request_type),
                    'badge' => ucwords(str_replace('_', ' ', $itemRequest->status)),
                    'url' => route('item-requests.show', $itemRequest),
                    'icon' => 'bi-file-earmark-text',
                ];
            });
        }

        return response()->json(['results' => $results]);
    }
}
