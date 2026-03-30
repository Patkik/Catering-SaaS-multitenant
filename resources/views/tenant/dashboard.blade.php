<x-tenant-layout>
    <x-slot name="header">
        <h2 class="text-2xl font-bold text-slate-900">Dashboard</h2>
        <p class="text-slate-600 text-sm mt-1">Welcome to your catering management hub</p>
    </x-slot>

    <div class="space-y-8">
        <!-- KPI Cards Grid -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
            <!-- Total Orders Card -->
            <div class="bg-white rounded-lg shadow-sm border border-slate-200 p-6 hover:shadow-md transition">
                <div class="flex items-start justify-between">
                    <div>
                        <p class="text-sm font-medium text-slate-600 mb-1">Total Orders</p>
                        <p class="text-3xl font-bold text-slate-900">1,240</p>
                        <p class="text-xs text-green-600 font-medium mt-3">+12% from last month</p>
                    </div>
                    <div class="p-3 bg-blue-100 rounded-lg">
                        <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path>
                        </svg>
                    </div>
                </div>
            </div>

            <!-- Revenue Card -->
            <div class="bg-white rounded-lg shadow-sm border border-slate-200 p-6 hover:shadow-md transition">
                <div class="flex items-start justify-between">
                    <div>
                        <p class="text-sm font-medium text-slate-600 mb-1">Revenue</p>
                        <p class="text-3xl font-bold text-slate-900">$42.8K</p>
                        <p class="text-xs text-green-600 font-medium mt-3">+8% from last month</p>
                    </div>
                    <div class="p-3 bg-green-100 rounded-lg">
                        <svg class="w-6 h-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                    </div>
                </div>
            </div>

            <!-- Active Events Card -->
            <div class="bg-white rounded-lg shadow-sm border border-slate-200 p-6 hover:shadow-md transition">
                <div class="flex items-start justify-between">
                    <div>
                        <p class="text-sm font-medium text-slate-600 mb-1">Active Events</p>
                        <p class="text-3xl font-bold text-slate-900">24</p>
                        <p class="text-xs text-amber-600 font-medium mt-3">+3 this week</p>
                    </div>
                    <div class="p-3 bg-amber-100 rounded-lg">
                        <svg class="w-6 h-6 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                        </svg>
                    </div>
                </div>
            </div>

            <!-- Customer Satisfaction Card -->
            <div class="bg-white rounded-lg shadow-sm border border-slate-200 p-6 hover:shadow-md transition">
                <div class="flex items-start justify-between">
                    <div>
                        <p class="text-sm font-medium text-slate-600 mb-1">Satisfaction</p>
                        <p class="text-3xl font-bold text-slate-900">4.8/5.0</p>
                        <p class="text-xs text-green-600 font-medium mt-3">+0.2 from last month</p>
                    </div>
                    <div class="p-3 bg-purple-100 rounded-lg">
                        <svg class="w-6 h-6 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.828 14.828a4 4 0 01-5.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                    </div>
                </div>
            </div>
        </div>

        <!-- Charts Section -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Revenue Trend Chart -->
            <div class="bg-white rounded-lg shadow-sm border border-slate-200 p-6">
                <div class="mb-4">
                    <h3 class="text-lg font-semibold text-slate-900">Revenue Trend</h3>
                    <p class="text-sm text-slate-600">Last 12 months</p>
                </div>
                <div id="revenueChart" class="w-full h-80"></div>
            </div>

            <!-- Orders by Type Chart -->
            <div class="bg-white rounded-lg shadow-sm border border-slate-200 p-6">
                <div class="mb-4">
                    <h3 class="text-lg font-semibold text-slate-900">Orders by Type</h3>
                    <p class="text-sm text-slate-600">Current month</p>
                </div>
                <div id="ordersChart" class="w-full h-80"></div>
            </div>
        </div>

        <!-- Recent Orders Section -->
        <div class="bg-white rounded-lg shadow-sm border border-slate-200 p-6">
            <div class="mb-6">
                <h3 class="text-lg font-semibold text-slate-900">Recent Orders</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="border-b border-slate-200">
                        <tr class="text-left">
                            <th class="pb-3 font-semibold text-slate-700">Order ID</th>
                            <th class="pb-3 font-semibold text-slate-700">Client</th>
                            <th class="pb-3 font-semibold text-slate-700">Date</th>
                            <th class="pb-3 font-semibold text-slate-700">Amount</th>
                            <th class="pb-3 font-semibold text-slate-700">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr class="border-b border-slate-100 hover:bg-slate-50 transition">
                            <td class="py-3 text-slate-900 font-medium">#ORD-2026-001</td>
                            <td class="py-3 text-slate-700">ABC Corp</td>
                            <td class="py-3 text-slate-600">2026-03-29</td>
                            <td class="py-3 text-slate-900 font-medium">$1,280</td>
                            <td class="py-3"><span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-800">Completed</span></td>
                        </tr>
                        <tr class="border-b border-slate-100 hover:bg-slate-50 transition">
                            <td class="py-3 text-slate-900 font-medium">#ORD-2026-002</td>
                            <td class="py-3 text-slate-700">XYZ Events</td>
                            <td class="py-3 text-slate-600">2026-03-28</td>
                            <td class="py-3 text-slate-900 font-medium">$856</td>
                            <td class="py-3"><span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-blue-100 text-blue-800">In Progress</span></td>
                        </tr>
                        <tr class="border-b border-slate-100 hover:bg-slate-50 transition">
                            <td class="py-3 text-slate-900 font-medium">#ORD-2026-003</td>
                            <td class="py-3 text-slate-700">Tech Summit</td>
                            <td class="py-3 text-slate-600">2026-03-27</td>
                            <td class="py-3 text-slate-900 font-medium">$2,100</td>
                            <td class="py-3"><span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-amber-100 text-amber-800">Pending</span></td>
                        </tr>
                        <tr class="border-b border-slate-100 hover:bg-slate-50 transition">
                            <td class="py-3 text-slate-900 font-medium">#ORD-2026-004</td>
                            <td class="py-3 text-slate-700">Wedding Co</td>
                            <td class="py-3 text-slate-600">2026-03-26</td>
                            <td class="py-3 text-slate-900 font-medium">$3,400</td>
                            <td class="py-3"><span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-800">Completed</span></td>
                        </tr>
                        <tr class="border-b border-slate-100 hover:bg-slate-50 transition">
                            <td class="py-3 text-slate-900 font-medium">#ORD-2026-005</td>
                            <td class="py-3 text-slate-700">Corporate Ltd</td>
                            <td class="py-3 text-slate-600">2026-03-25</td>
                            <td class="py-3 text-slate-900 font-medium">$645</td>
                            <td class="py-3"><span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-800">Completed</span></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-tenant-layout>

@push('scripts')
<script>
    // Initialize charts only when ApexCharts is available
    if (typeof ApexCharts !== 'undefined') {
        // Revenue trend chart
        const revenueChart = new ApexCharts(document.getElementById('revenueChart'), {
            series: [{
                name: 'Revenue',
                data: [45, 52, 38, 45, 52, 68, 54, 61, 72, 69, 78, 85]
            }],
            chart: {
                type: 'line',
                toolbar: { show: false },
                sparkline: { enabled: false }
            },
            colors: ['#0f766e'],
            stroke: { curve: 'smooth', width: 2 },
            xaxis: {
                categories: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec']
            }
        });
        revenueChart.render();

        // Orders chart
        const ordersChart = new ApexCharts(document.getElementById('ordersChart'), {
            series: [28, 35, 22, 15],
            chart: {
                type: 'donut',
                toolbar: { show: false }
            },
            labels: ['Catering', 'Events', 'Rentals', 'Other'],
            colors: ['#0f766e', '#06b6d4', '#f97316', '#8b5cf6']
        });
        ordersChart.render();
    }
</script>
@endpush
