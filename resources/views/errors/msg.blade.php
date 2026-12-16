@if (Session::has('success'))
<div class="alert alert-success" role="alert">
    {{ Session::get('success')}}
</div>
@endif

@if (Session::has('error'))
    <div class="alert alert-danger" role="alert"> 
        {{ Session::get('error')}}
    </div>
@endif

@if (Session::has('warning'))
    <div class="alert alert-warning" role="alert" style="white-space: pre-line;">
        <strong>Cảnh báo kích thước ảnh:</strong><br>{{ Session::get('warning') }}
    </div>
@endif

@if (Session::has('msg'))
    <div class="alert alert-primary" role="alert"> 
        {{ Session::get('msg')}}
    </div>
@endif