@extends('app')

@section('content')
    <div class="mt-5">

        {{-- Form nhập URL --}}
        <form action="" method="GET" class="mb-4">
            <div class="input-group">
                <input type="url" name="url" value="{{ request('url') }}" class="form-control"
                    placeholder="Nhập URL bài viết..." required>
                <button class="btn btn-primary" type="submit">Trích xuất bài viết</button>
            </div>
        </form>

        {{-- Hiển thị lỗi nếu có --}}
        @if (session('error'))
            <div class="alert alert-danger">
                {{ session('error') }}
            </div>
        @endif

        {{-- Hiển thị bài viết --}}
        @isset ($title)
            <h1 class="mb-3">{{ $title }}</h1>
        @endisset

        @isset ($author)
            <h5 class="text-muted mb-4">By {{ $author }}</h5>
        @endisset

        @isset ($content)
            <div class="content">
                {!! $content !!}
            </div>
        @endisset
    </div>
@endsection
