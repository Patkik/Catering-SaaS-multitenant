<?php

namespace App\Livewire\Tenant;

use App\Models\CaterEvent;
use App\Models\Client;
use App\Models\CaterPackage;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

/**
 * Dashboard Component
 *
 * Displays key performance indicators and analytics:
 * - Monthly bookings count
 * - Revenue trends
 * - Package popularity
 * - Client statistics
 * - Payment status overview
 */
class Dashboard extends Component
{
    /**
     * Get the total number of clients
     */
    public function getTotalClients(): int
    {
        return Client::count();
    }

    /**
     * Get the total number of packages
     */
    public function getTotalPackages(): int
    {
        return CaterPackage::count();
    }

    /**
     * Get the total number of events this month
     */
    public function getMonthlyBookings(): int
    {
        $startOfMonth = now()->startOfMonth();
        $endOfMonth = now()->endOfMonth();

        return CaterEvent::whereBetween('event_date', [$startOfMonth, $endOfMonth])
            ->count();
    }

    /**
     * Get total revenue (sum of fully paid events)
     */
    public function getTotalRevenue(): float
    {
        return CaterEvent::where('payment_status', 'Fully Paid')
            ->sum('total_amount') ?? 0;
    }

    /**
     * Get revenue for the current month
     */
    public function getMonthlyRevenue(): float
    {
        return CaterEvent::where('payment_status', 'Fully Paid')
            ->whereYear('event_date', now()->year)
            ->whereMonth('event_date', now()->month)
            ->sum('total_amount') ?? 0;
    }

    /**
     * Get unpaid events count
     */
    public function getUnpaidEventsCount(): int
    {
        return CaterEvent::where('payment_status', 'Unpaid')
            ->count();
    }

    /**
     * Get monthly revenue trend (last 12 months)
     */
    public function getMonthlyRevenueTrend(): array
    {
        $data = CaterEvent::select(
            DB::raw('MONTH(event_date) as month'),
            DB::raw('YEAR(event_date) as year'),
            DB::raw('SUM(total_amount) as total')
        )
            ->where('payment_status', 'Fully Paid')
            ->whereDate('event_date', '>=', now()->subMonths(12))
            ->groupBy(DB::raw('YEAR(event_date), MONTH(event_date)'))
            ->orderBy('year')
            ->orderBy('month')
            ->get();

        $months = [];
        $totals = [];

        foreach ($data as $item) {
            $months[] = now()->setYear($item->year)->setMonth($item->month)->format('M Y');
            $totals[] = $item->total ?? 0;
        }

        return [
            'categories' => $months,
            'series' => [$totals],
        ];
    }

    /**
     * Get package popularity (most used packages)
     */
    public function getPackagePopularity(): array
    {
        $data = CaterEvent::select('package_id', DB::raw('COUNT(*) as count'))
            ->where('package_id', '!=', null)
            ->groupBy('package_id')
            ->orderByDesc('count')
            ->limit(5)
            ->with('package')
            ->get();

        $labels = [];
        $counts = [];

        foreach ($data as $item) {
            if ($item->package) {
                $labels[] = $item->package->name;
                $counts[] = $item->count;
            }
        }

        return [
            'labels' => $labels,
            'series' => $counts,
        ];
    }

    /**
     * Get upcoming events (next 7 days)
     */
    public function getUpcomingEvents(): array
    {
        return CaterEvent::upcoming()
            ->where('event_date', '<=', now()->addDays(7))
            ->with('client', 'package')
            ->get()
            ->map(fn ($evt) => [
                'id' => $evt->id,
                'title' => $evt->title,
                'date' => $evt->event_date->format('M d, Y'),
                'client' => $evt->client->name,
                'status' => $evt->status,
            ])
            ->toArray();
    }

    /**
     * Get payment status overview
     */
    public function getPaymentStatusOverview(): array
    {
        $data = CaterEvent::select('payment_status', DB::raw('COUNT(*) as count'))
            ->groupBy('payment_status')
            ->get();

        $labels = [];
        $counts = [];

        foreach ($data as $item) {
            $labels[] = $item->payment_status;
            $counts[] = $item->count;
        }

        return [
            'labels' => $labels,
            'series' => $counts,
        ];
    }

    public function render()
    {
        return view('livewire.tenant.dashboard', [
            'totalClients' => $this->getTotalClients(),
            'totalPackages' => $this->getTotalPackages(),
            'monthlyBookings' => $this->getMonthlyBookings(),
            'totalRevenue' => $this->getTotalRevenue(),
            'monthlyRevenue' => $this->getMonthlyRevenue(),
            'unpaidEventsCount' => $this->getUnpaidEventsCount(),
            'revenueTrend' => $this->getMonthlyRevenueTrend(),
            'packagePopularity' => $this->getPackagePopularity(),
            'upcomingEvents' => $this->getUpcomingEvents(),
            'paymentOverview' => $this->getPaymentStatusOverview(),
        ]);
    }
}
