@extends('app')

@section('title', $title)

@section('content')

    @include('components.filter', ['urlReset' => 'distributors/sales'])

    <div class="card">
        <div class="card-header">
            <h5 class="card-title">{{ $title }}</h5>
        </div>

        <div class="card-body">
            <table class="table table-striped table-hover table-bordered">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Tên nhà phân phối</th>
                        <th>Email</th>
                        <th>Số điện thoại</th>
                        <th>Doanh thu</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($distributors as $distributor)
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td> {{ str_repeat('-', $distributor->level) }} {{ $distributor->name }}</td>
                            <td>{{ $distributor->email }}</td>
                            <td>{{ $distributor->phone }}</td>
                            <td>{{ number_format($distributor->orders_sum_total_amount, 0, ',', '.') }} VND</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center">Không có NPP nào</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            {{ $distributors->links() }}
        </div>
    </div>
@endsection
