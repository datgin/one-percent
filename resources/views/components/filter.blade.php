@php
    $defaultMonth = now()->subMonth()->month;
    $defaultYear = now()->subMonth()->year;
@endphp

<form action="" method="GET" class="row g-3 mb-3">
    <div class="col-md-3">
        <label for="month" class="form-label">Chọn tháng</label>
        <select id="month" name="month" class="form-select">
            @for ($m = 1; $m <= 12; $m++)
                <option value="{{ $m }}" {{ request('month', $defaultMonth) == $m ? 'selected' : '' }}>
                    Tháng {{ $m }}
                </option>
            @endfor
        </select>
    </div>

    <div class="col-md-3">
        <label for="year" class="form-label">Chọn năm</label>
        <select id="year" name="year" class="form-select">
            @for ($y = now()->year - 5; $y <= now()->year; $y++)
                <option value="{{ $y }}" {{ request('year', $defaultYear) == $y ? 'selected' : '' }}>
                    {{ $y }}
                </option>
            @endfor
        </select>
    </div>

    <div class="col-md-2 d-flex gap-3 align-items-end">
        <a href="/{{ $urlReset }}" class="btn btn-outline-secondary">Reset</a>
        <button type="submit" class="btn btn-primary w-100">Lọc</button>
    </div>
</form>
