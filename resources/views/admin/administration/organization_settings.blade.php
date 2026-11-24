@extends('admin.layouts.admin')
@section('title', 'Organization Settings')
@section('pageurl', admin_url('administration/organization-settings'))

@section('content')
    <div class="clearfix"></div>

    <div class="content-body default-height">
        <div class="container-fluid main-content">
            <div class="row">
                <div class="col-lg-7">
                    <div class="card">
                        <div class="card-body">
                            <h5>Financial Year</h5>
                            <p class="text-muted">
                                Sets the start of the financial year used across the system — Leave credit and
                                yearly reset, and year filters/reports — instead of assuming January to December.
                            </p>

                            <form method="POST" action="{{ admin_url('administration/organization-settings') }}">
                                @csrf
                                <div class="row">
                                    <div class="col-md-6 mb-3 form-input">
                                        <label class="form-label require" for="financial_year_start_month">Start month</label>
                                        <select name="financial_year_start_month" id="financial_year_start_month"
                                            class="form-control single-select @error('financial_year_start_month') is-invalid @enderror"
                                            style="width: 100%;">
                                            @foreach (['January','February','March','April','May','June','July','August','September','October','November','December'] as $i => $monthName)
                                                <option value="{{ $i + 1 }}" @selected((int) old('financial_year_start_month', $settings->financial_year_start_month) === $i + 1)>
                                                    {{ $monthName }}
                                                </option>
                                            @endforeach
                                        </select>
                                        @error('financial_year_start_month') <span class="invalid-feedback d-block">{{ $message }}</span> @enderror
                                    </div>
                                    <div class="col-md-6 mb-3 form-input">
                                        <label class="form-label require" for="financial_year_start_day">Start day</label>
                                        <input type="number" name="financial_year_start_day" id="financial_year_start_day" min="1" max="28"
                                            class="form-control @error('financial_year_start_day') is-invalid @enderror"
                                            value="{{ old('financial_year_start_day', $settings->financial_year_start_day) }}">
                                        <small class="text-muted">1-28, so it falls in every month including February.</small>
                                        @error('financial_year_start_day') <span class="invalid-feedback d-block">{{ $message }}</span> @enderror
                                    </div>
                                </div>

                                <p class="text-muted mb-3">
                                    Current financial year: <strong>{{ \App\Models\OrganizationSetting::financialYearLabel() }}</strong>
                                    ({{ \App\Models\OrganizationSetting::financialYearBounds()['start']->format('d-m-Y') }}
                                    &ndash; {{ \App\Models\OrganizationSetting::financialYearBounds()['end']->format('d-m-Y') }})
                                </p>

                                <div class="text-end">
                                    <button type="submit" class="btn btn-primary">Save</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@stop
