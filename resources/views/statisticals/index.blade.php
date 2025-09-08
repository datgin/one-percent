@extends('app')

@section('title', $title)

@section('content')

    @include('components.filter', ['urlReset' => 'statisticals'])

    <div class="row">
        <div class="col-md-3">
            <div class="card shadow-sm border-1 rounded-3">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h6 class="card-title mb-0 text-muted">Tổng doanh số</h6>
                        <i class="fa-solid fa-money-bill-wave fa-lg text-success"></i>
                    </div>
                    <h5 class="fw-bold text-dark">{{ number_format($totalRevenue, 0, ',', '.') }} <small
                            class="text-muted">VND</small></h5>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card shadow-sm border-1 rounded-3">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h6 class="card-title mb-0 text-muted">Tổng quỹ thưởng</h6>
                        <i class="fa-solid fa-coins fa-lg text-warning"></i>
                    </div>
                    <h5 class="fw-bold text-dark">{{ number_format($totalBonus, 0, ',', '.') }} <small
                            class="text-muted">VND</small></h5>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card shadow-sm border-1 rounded-3">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h6 class="card-title mb-0 text-muted">Tiền thưởng mỗi NPP</h6>
                        <i class="fa-solid fa-wallet fa-lg text-primary"></i>
                    </div>
                    <h5 class="fw-bold text-dark">{{ number_format($bonusPerDistributor, 0, ',', '.') }} <small
                            class="text-muted">VND</small></h5>
                </div>
            </div>
        </div>

        <div class="col-md-3"></div>

        <div class="col-md-6 mt-3">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Danh sách NPP được thưởng</h5>
                </div>

                <div class="card-body">
                    <table class="table table-striped table-hover table-bordered">
                        <thead>
                            <tr>
                                <th style="width: 5%">#</th>
                                <th style="width: 60%">Tên NPP</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($result as $r)
                                <tr>
                                    <th>{{ $loop->iteration }}</th>
                                    <th>{{ $r['name'] }}</th>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="2" class="text-center">Không có NPP được nhận thưởng</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>



@endsection
