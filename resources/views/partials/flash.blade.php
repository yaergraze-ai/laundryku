@if(session('success'))
    <div class="neu-alert neu-alert-success" role="status">
        @include('partials.icon', ['name' => 'check', 'size' => 18])
        <div>{{ session('success') }}</div>
    </div>
@endif

@if(session('info'))
    <div class="neu-alert neu-alert-info" role="status">
        @include('partials.icon', ['name' => 'info', 'size' => 18])
        <div>{{ session('info') }}</div>
    </div>
@endif

@if(session('warning'))
    <div class="neu-alert neu-alert-warning" role="alert">
        @include('partials.icon', ['name' => 'alert-circle', 'size' => 18])
        <div>{{ session('warning') }}</div>
    </div>
@endif

@if(session('error'))
    <div class="neu-alert neu-alert-error" role="alert">
        @include('partials.icon', ['name' => 'alert-circle', 'size' => 18])
        <div>{{ session('error') }}</div>
    </div>
@endif

@if($errors->any())
    <div class="neu-alert neu-alert-error" role="alert">
        @include('partials.icon', ['name' => 'alert-circle', 'size' => 18])
        @if($errors->count() === 1)
            <div>{{ $errors->first() }}</div>
        @else
            <div>
                <strong>Ada beberapa isian yang perlu diperbaiki:</strong>
                <ul style="margin:6px 0 0 18px;padding:0;">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>
@endif
