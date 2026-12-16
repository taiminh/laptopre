
<!DOCTYPE html>
<html lang="vi">

<head>

	<title>Đăng nhập quản trị - Thanh Hương Technology</title>

	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=0, minimal-ui">
	<meta http-equiv="X-UA-Compatible" content="IE=edge" />
	<meta name="robots" content="noindex, nofollow" />
	<link rel="canonical" href="{{ url('/login') }}" />
	<link rel="alternate" hreflang="vi" href="{{ url('/login') }}" />
	<link rel="alternate" hreflang="x-default" href="{{ url('/login') }}" />
	<meta name="description" content="Cổng đăng nhập quản trị hệ thống Thanh Hương Technology - LaptopRe.Vn." />
	<meta name="keywords" content="">
	<meta name="author" content="Thanh Huong Technology" />
	<!-- Favicon icon -->
	<link rel="icon" href="/templates/admin/dist/assets/images/favicon.ico" type="image/x-icon">

	<!-- vendor css -->
	<link rel="stylesheet" href="/templates/admin/dist/assets/css/style.css">
	
	


</head>

<!-- [ auth-signin ] start -->
<div class="auth-wrapper">
	<div class="auth-content">
		<div class="card">
			<div class="row align-items-center text-center">
				<div class="col-md-12">
					<form action="{{route('auth.auth.login')}}" method="post">
						{{ csrf_field() }}
						<div class="card-body">
							<img src="/templates/admin/dist/assets/images/logo-dark.png" alt="Thanh Hương Technology" class="img-fluid mb-4">
							<h1 class="h4 mb-3 f-w-400">Đăng nhập</h1>
							<div class="form-group mb-3">
								{{-- <label class="floating-label" for="email">Nhập email</label> --}}
								<input type="text" class="form-control" name="name" placeholder="Nhập email">
								@if ($errors->has('name'))
                                    <span class="text-danger">{{ $errors->first('name') }}</span>
                                @endif
							</div>
							<div class="form-group mb-4">
								{{-- <label class="floating-label" for="password">Nhập mật khẩu</label> --}}
								<input type="password" class="form-control" name="password" placeholder="Nhập mật khẩu">
								@if ($errors->has('password'))
                                    <span class="text-danger">{{ $errors->first('password') }}</span>
                                @endif
							</div>
							<button type="submit" class="btn btn-block btn-primary mb-4">Đăng nhập</button>
							<p class="mb-2 text-muted">Quên mật khẩu? <a href="" class="f-w-400">Reset</a></p>
						</div>
					</form>
				</div>
			</div>
		</div>
	</div>
</div>
<!-- [ auth-signin ] end -->

<!-- Required Js -->
<script src="/templates/admin/dist/assets/js/vendor-all.min.js"></script>
<script src="/templates/admin/dist/assets/js/plugins/bootstrap.min.js"></script>



</body>

</html>
