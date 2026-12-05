@extends('layouts.admin')
@section('title','Trợ lý AI')
@section('admin-content')
<div class="card border-0 shadow-sm p-4">
    <div class="text-primary small fw-bold">OPENSHOP · TRỢ LÝ MUA SẮM</div>
    <h1 class="h3 mt-2">Cấu hình Chatbot</h1>
    <p>Chatbot lấy giá, tồn kho và danh mục trực tiếp từ MySQL. Đơn hàng chỉ được tra cứu trong tài khoản khách hàng.</p>
    <dl class="row"><dt class="col-sm-4">Gemini API</dt><dd class="col-sm-8">{{ config('services.gemini.key') ? 'Đã cấu hình khóa (chưa xác nhận kết nối)' : 'Chưa cấu hình — tra cứu nội bộ' }}</dd>
    <dt class="col-sm-4">Model</dt><dd class="col-sm-8">{{ config('services.gemini.model') }}</dd>
    <dt class="col-sm-4">Dữ liệu</dt><dd class="col-sm-8">MySQL · chỉ đọc · không gửi đơn hàng tới AI</dd>
    <dt class="col-sm-4">Hội thoại</dt><dd class="col-sm-8">Hiển thị trong trang hiện tại; bộ lọc lưu trong session. Không lưu nhật ký nội dung riêng tư.</dd></dl>
    <p>Đặt GEMINI_API_KEY và GEMINI_MODEL trong .env máy chủ rồi chạy php artisan optimize:clear. Không chia sẻ khóa hoặc đưa vào Git.</p>
    <a href="{{ route('home') }}" class="btn btn-primary align-self-start">Mở cửa hàng để thử chatbot</a>
</div>
@endsection
