@extends('admin.layouts.admin')
@section('title', 'Dashboard')
@section('header', 'Dashboard')

@section('pageurl', admin_url('dashboard'))

@push('style')
    <style>
        body {
            background-color: #f4f6f9;
        }

        .dashboard-header {
            background-color: #ffffff;
            box-shadow: 0px 2px 4px rgba(0, 0, 0, 0.1);
            padding: 20px;
            border-radius: 8px;
        }

        .dashboard-header h4 {
            font-size: 24px;
            color: #333;
            margin: 0;
        }

    </style>
@endpush

@section('content')

    <div class="content-body default-height">
        <div class="container-fluid" style="padding: 30px 20px;">
            <!-- Welcome Header -->
            <div class="row">
                <div class="col-xl-12">
                    <div class="dashboard-header d-flex align-items-center justify-content-between flex-wrap">
                        <div class="d-flex align-items-center dz-head-title">
                            <h4 class="m-0">Welcome {{ Auth::user()->name }}!</h4>
                        </div>
                    </div>
                </div>
            </div>

            @if (!empty($isManagerDashboard))
                <div class="row mt-4">
                    <div class="col-md-6 col-xl-3 mb-3">
                        <div class="card h-100">
                            <div class="card-body">
                                <div class="text-muted small">Team Size</div>
                                <div class="fs-3 fw-semibold">{{ $teamSize }}</div>
                                <div class="small text-muted">Direct reports</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6 col-xl-3 mb-3">
                        <div class="card h-100">
                            <div class="card-body">
                                <div class="text-muted small">Pending Approvals</div>
                                <div class="fs-3 fw-semibold">{{ $pendingApprovals }}</div>
                                <div class="small text-muted">Waiting on your decision</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6 col-xl-3 mb-3">
                        <div class="card h-100">
                            <div class="card-body">
                                <div class="text-muted small">Leave ({{ $year }})</div>
                                <div class="fs-3 fw-semibold">{{ $leaveCount }}</div>
                                <div class="small text-muted">Pending / confirmed, team-wide</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6 col-xl-3 mb-3">
                        <div class="card h-100">
                            <div class="card-body">
                                <div class="text-muted small">Permission &amp; Comp-off ({{ $year }})</div>
                                <div class="fs-3 fw-semibold">{{ $permissionCount }} / {{ $compoffCount }}</div>
                                <div class="small text-muted">Permission requests / Comp-off requests</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-body">
                                <h5 class="mb-1">Team Attendance &mdash; {{ $year }}</h5>
                                <p class="text-muted small mb-3">
                                    Present = approved attendance for the month. Absent = working days with no marked attendance and no leave, counted up to today.
                                </p>
                                <div id="teamAttendanceChart"></div>
                            </div>
                        </div>
                    </div>
                </div>
            @endif

        </div>
    </div>

@endsection

@push('scripts')
    <script>
        function redirectopermanage(link) {
            var url = "{{ admin_url('') }}" + link;
            window.location.href = url;
        }

        @if (!empty($isManagerDashboard))
            (function() {
                var monthly = @json($monthlyAttendance);
                var categories = Object.keys(monthly).map(function(month) {
                    return new Date(2000, month - 1, 1).toLocaleString('default', { month: 'short' });
                });
                var options = {
                    series: [
                        { name: 'Present', data: Object.values(monthly).map(function(m) { return m.present; }) },
                        { name: 'Absent', data: Object.values(monthly).map(function(m) { return m.absent; }) },
                    ],
                    chart: { type: 'bar', height: 350, toolbar: { show: false } },
                    colors: ['#0acf97', '#fa5c7c'],
                    plotOptions: { bar: { columnWidth: '55%' } },
                    dataLabels: { enabled: false },
                    xaxis: { categories: categories, title: { text: 'Month' } },
                    yaxis: { title: { text: 'Days' }, forceNiceScale: true },
                    legend: { position: 'top' },
                };
                new ApexCharts(document.querySelector('#teamAttendanceChart'), options).render();
            })();
        @endif
    </script>
@endpush

