@extends('layouts.app')

@section('title', 'Smart Route Finder')

@push('page-css')
<style>
    .journey-step { position: relative; border-left: 2px solid var(--bs-primary); padding-left: 30px; padding-bottom: 30px; }
    .journey-step:last-child { border-left: none; padding-bottom: 0; }
    .step-marker { position: absolute; left: -10px; top: 0; width: 18px; height: 18px; border-radius: 50%; background: var(--bs-primary); border: 3px solid #fff; box-shadow: 0 0 0 2px var(--bs-primary); z-index: 2; }
    .step-marker.transfer { background: #ffab00; box-shadow: 0 0 0 2px #ffab00; }
    .step-marker.destination { background: #71dd37; box-shadow: 0 0 0 2px #71dd37; }
    .intermediate-list { list-style: none; padding-left: 0; border-left: 1px dashed #d9dee3; margin-left: 7px; margin-top: 5px; margin-bottom: 5px; }
    .intermediate-stop { padding-left: 20px; position: relative; font-size: 0.85rem; color: #a1acb8; }
    .intermediate-stop::before { content: '•'; position: absolute; left: 0; color: #d9dee3; font-size: 1.2rem; line-height: 1; top: -2px; }
</style>
@endpush

@section('content')
<h4 class="py-3 mb-4">
    <span class="text-muted fw-light">Customer /</span> Smart Route Finder
</h4>

<div class="row">
    <!-- Search Form -->
    <div class="col-md-12 mb-4">
        <div class="card shadow-sm">
            <div class="card-body">
                <form action="{{ route('route-finder.index') }}" method="GET">
                    <div class="row g-3 align-items-end">
                        <div class="col-md-5">
                            <label class="form-label fw-medium" for="from">From Stop</label>
                            <select name="from" id="from" class="form-select select2-ajax-stops">
                                @if(isset($fromId) && $fromId) <option value="{{ $fromId }}" selected>{{ $from }}</option> @endif
                            </select>
                            <input type="hidden" name="from_latitude" id="from_latitude" value="{{ request('from_latitude') }}">
                            <input type="hidden" name="from_longitude" id="from_longitude" value="{{ request('from_longitude') }}">
                            <button type="button" id="useCurrentLocation" class="btn btn-link btn-sm p-0 mt-1 text-decoration-none">
                                <i class="bx bx-target-lock"></i> Use my current location
                            </button>
                            <small id="currentLocationStatus" class="text-muted d-block"></small>
                        </div>
                        <div class="col-md-5">
                            <label class="form-label fw-medium" for="to">To Stop</label>
                            <select name="to" id="to" class="form-select select2-ajax-stops">
                                @if(isset($toId) && $toId) <option value="{{ $toId }}" selected>{{ $to }}</option> @endif
                            </select>
                            <input type="hidden" name="to_latitude" id="to_latitude" value="{{ request('to_latitude') }}">
                            <input type="hidden" name="to_longitude" id="to_longitude" value="{{ request('to_longitude') }}">
                            <small id="toPlaceStatus" class="text-muted d-block"></small>
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="bx bx-search-alt me-1"></i> Find Path
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @if(!empty($error))
    <div class="col-md-12">
        <div class="alert alert-warning">{{ $error }}</div>
    </div>
    @endif

    @if($from && $to)
    <div class="col-md-12">
        @if($journey)
        <div class="card shadow-sm mb-4">
            <div class="card-body py-3">
                <div class="row g-3">
                    @foreach(['from' => $journey['from'], 'to' => $journey['to']] as $endpoint => $point)
                    <div class="col-md-6">
                        <div class="d-flex align-items-start">
                            <span class="badge bg-label-{{ $endpoint === 'from' ? 'primary' : 'success' }} p-2 me-3 mt-1">
                                <i class="bx {{ $point['type'] === 'location' ? 'bx-target-lock' : ($endpoint === 'from' ? 'bx-log-in-circle' : 'bx-flag') }} fs-5"></i>
                            </span>
                            <div>
                                <small class="text-muted text-uppercase fw-medium" style="font-size: 0.7rem;">{{ $endpoint === 'from' ? 'From' : 'To' }}</small>
                                <div class="fw-medium text-heading">{{ $point['label'] }}</div>
                                @if($point['type'] === 'location' && $point['resolved'])
                                    <small class="text-{{ $endpoint === 'from' ? 'primary' : 'success' }} d-block mt-1">
                                        <i class="bx bx-right-arrow-alt"></i>
                                        {{ $endpoint === 'from' ? 'Boarding at' : 'Getting off at' }} <strong>{{ $point['resolved'] }}</strong>
                                        @if(($point['walk'] ?? 0) > 0.05)
                                            &middot; {{ number_format($point['walk'], 2) }} km walk
                                        @endif
                                    </small>
                                @endif
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
        </div>
        @else
        <h5 class="mb-4">Journey Plans from <strong>{{ $from }}</strong> to <strong>{{ $to }}</strong></h5>
        @endif

        @if($options->isEmpty())
            <div class="card border-0 shadow-none bg-label-secondary text-center py-5">
                <div class="card-body">
                    <i class="bx bx-error-circle fs-1 mb-2"></i>
                    <h5>No paths found</h5>
                    <p class="mb-0 text-muted">We couldn't find a path between these stops. Try selecting different locations.</p>
                </div>
            </div>
        @else
            @foreach($options as $index => $option)
                @php
                    $totalFareFormatted = $option['total_fare']['formatted'] ?? 'Fare unavailable';
                    $totalDist = $option['total_distance_km'];
                    $isDirect = count($option['legs']) === 1;
                @endphp
                <div class="card mb-4 shadow-sm">
                    <div class="card-header d-flex justify-content-between align-items-center py-3 border-bottom bg-lighter">
                        <div>
                            <span class="badge bg-primary me-2">Option {{ $index + 1 }}</span>
                            @if($isDirect)
                                <span class="badge bg-label-success">Direct Route</span>
                            @else
                                <span class="badge bg-label-warning">{{ count($option['legs']) - 1 }} Transfer(s)</span>
                            @endif
                        </div>
                        <div class="text-end">
                            <h5 class="mb-0 text-primary fw-bold">{{ $totalFareFormatted }}</h5>
                            <small class="text-muted">{{ number_format($totalDist, 2) }} km total</small>
                        </div>
                    </div>
                    <div class="card-body pt-4">
                        @if(!empty($option['access']))
                            <div class="alert alert-primary py-2 d-flex align-items-center">
                                <i class="bx bx-walk me-2 fs-5"></i>
                                <span>{{ $option['access']['instruction'] }}</span>
                            </div>
                        @endif
                        <div class="journey-timeline ms-2">
                            @foreach($option['legs'] as $legIdx => $leg)
                                <!-- Board Leg -->
                                <div class="journey-step">
                                    <div class="step-marker {{ $legIdx > 0 ? 'transfer' : '' }}"></div>
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <div class="w-100">
                                            <div class="d-flex align-items-center mb-1">
                                                <h6 class="mb-0 fw-bold text-heading me-2">{{ $leg['from_stop'] }}</h6>
                                                <div class="badge bg-label-primary p-1 px-2 d-inline-flex align-items-center" style="font-size: 0.65rem; line-height: 1;">
                                                    <i class="bx bx-log-in-circle me-1" style="font-size: 0.8rem;"></i> {{ $legIdx == 0 ? 'Start' : 'Transfer' }}
                                                </div>
                                            </div>
                                            <div class="d-flex flex-wrap gap-1 mb-2 align-items-center">
                                                <small class="text-muted me-1">Available lines:</small>
                                                @foreach($leg['from_available_lines'] as $line)
                                                    <span class="badge bg-label-secondary p-1 px-2" style="font-size: 0.65rem;">{{ $line }}</span>
                                                @endforeach
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="p-3 my-2 bg-light rounded border border-dashed">
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <div class="d-flex align-items-center">
                                                <div class="avatar avatar-sm me-2">
                                                    <span class="avatar-initial rounded bg-label-primary"><i class="bx bx-bus"></i></span>
                                                </div>
                                                <div>
                                                    <div class="fw-bold text-heading">Take: {{ $leg['route_name'] }}</div>
                                                    <small class="text-muted">Available: {{ collect($leg['buses'])->take(3)->pluck('bus_number')->implode(', ') ?: 'No live vehicle assigned' }}</small>
                                                </div>
                                            </div>
                                            <div class="text-end">
                                                <span class="fw-bold d-block text-dark">{{ $leg['fare']['formatted'] }}</span>
                                                <small class="text-muted">{{ number_format($leg['distance_km'], 2) }} km</small>
                                            </div>
                                        </div>

                                        <!-- Intermediate Stops -->
                                        @if(isset($leg['intermediates']) && count($leg['intermediates']) > 0)
                                            <button class="btn btn-link btn-xs p-0 text-decoration-none mt-2 fw-medium" type="button" data-bs-toggle="collapse" data-bs-target="#stops-{{ $index }}-{{ $legIdx }}">
                                                <i class="bx bx-list-ul me-1"></i> Passing through {{ count($leg['intermediates']) }} stops <i class="bx bx-chevron-down"></i>
                                            </button>
                                            <div class="collapse" id="stops-{{ $index }}-{{ $legIdx }}">
                                                <ul class="intermediate-list mt-3">
                                                    @foreach($leg['intermediates'] as $iStop)
                                                        <li class="intermediate-stop mb-1">{{ $iStop }}</li>
                                                    @endforeach
                                                </ul>
                                            </div>
                                        @endif
                                    </div>
                                </div>
                                
                                @if($loop->last)
                                    <!-- Destination -->
                                    <div class="journey-step pb-0">
                                        <div class="step-marker destination"></div>
                                        <div class="w-100">
                                            <div class="d-flex align-items-center mb-1">
                                                <h6 class="mb-0 fw-bold text-success me-2">{{ $leg['to_stop'] }}</h6>
                                                <div class="d-inline-flex align-items-center text-muted" style="font-size: 0.65rem;">
                                                    <i class="bx bxs-check-circle text-success me-1" style="font-size: 0.8rem;"></i> Destination
                                                </div>
                                            </div>
                                            <div class="d-flex flex-wrap gap-1 mb-1 align-items-center">
                                                <small class="text-muted me-1">Available lines:</small>
                                                @foreach($leg['to_available_lines'] as $line)
                                                    <span class="badge bg-label-secondary p-1 px-2" style="font-size: 0.65rem;">{{ $line }}</span>
                                                @endforeach
                                            </div>
                                        </div>
                                    </div>
                                @endif
                            @endforeach
                        </div>
                        @if(!empty($option['egress']))
                            <div class="alert alert-success py-2 d-flex align-items-center mt-3 mb-0">
                                <i class="bx bx-walk me-2 fs-5"></i>
                                <span>{{ $option['egress']['instruction'] }}</span>
                            </div>
                        @endif
                    </div>
                </div>
            @endforeach
        @endif
    </div>
    @endif
</div>
@endsection

@push('page-js')
<script type="module">
    document.addEventListener('DOMContentLoaded', function () {
        $('.select2-ajax-stops').select2({
            ajax: {
                url: "{{ route('search.stops') }}",
                dataType: 'json',
                delay: 250,
                data: params => ({ q: params.term, page: params.page, include_places: 1 }),
                processResults: (data, params) => ({ results: data.results, pagination: { more: data.pagination.more } }),
                cache: true
            },
            placeholder: 'Stop or place...',
            minimumInputLength: 1,
            width: '100%',
            templateResult: function (item) {
                if (item.loading || !item.type) {
                    return item.text;
                }
                var $wrap = $('<span>');
                $('<span class="badge me-1">')
                    .addClass(item.type === 'place' ? 'bg-label-success' : 'bg-label-primary')
                    .text(item.type === 'place' ? 'Place' : 'Stop')
                    .appendTo($wrap);
                $('<span>').text(item.text).appendTo($wrap);
                if (item.subtitle) {
                    $('<small class="text-muted d-block">').text(item.subtitle).appendTo($wrap);
                }
                return $wrap;
            }
        });

        // Places carry coordinates rather than a stop id: fill the hidden
        // coordinate inputs, clear the select so validation never sees the
        // pseudo-id, and tell the user exactly what will happen.
        function bindPlaceSelection(selectId, latId, lngId, statusId) {
            $(selectId).on('select2:select', function (e) {
                var data = e.params.data;
                if (data.type !== 'place') {
                    return;
                }
                var lat = data.lat, lng = data.lng, text = data.text;
                $(selectId).val(null).trigger('change');
                $(latId).val(lat);
                $(lngId).val(lng);
                $(statusId).text('Place "' + text + '" will be used — the nearest stop is picked automatically.');
            });
        }
        bindPlaceSelection('#from', '#from_latitude', '#from_longitude', '#currentLocationStatus');
        bindPlaceSelection('#to', '#to_latitude', '#to_longitude', '#toPlaceStatus');

        $('#from').on('change', function () {
            if ($(this).val()) {
                $('#from_latitude,#from_longitude').val('');
                $('#currentLocationStatus').text('');
            }
        });
        $('#to').on('change', function () {
            if ($(this).val()) {
                $('#to_latitude,#to_longitude').val('');
                $('#toPlaceStatus').text('');
            }
        });

        $('#useCurrentLocation').on('click', function () {
            if (!navigator.geolocation) {
                $('#currentLocationStatus').text('Geolocation is not supported on this device.');
                return;
            }
            $('#currentLocationStatus').text('Detecting current location...');
            navigator.geolocation.getCurrentPosition(function (position) {
                $('#from_latitude').val(position.coords.latitude.toFixed(7));
                $('#from_longitude').val(position.coords.longitude.toFixed(7));
                $('#from').val(null).trigger('change');
                $('#from_latitude').val(position.coords.latitude.toFixed(7));
                $('#from_longitude').val(position.coords.longitude.toFixed(7));
                $('#currentLocationStatus').text('Current location will be used; the nearest stop will be selected automatically.');
            }, function () {
                $('#currentLocationStatus').text('Unable to detect your location.');
            }, { timeout: 8000 });
        });
    });
</script>
@endpush
