@extends('layouts.app')
@section('title', 'Nguồn ảnh sản phẩm')
@section('content')
<div class="container pb-5">
    <div class="mb-4"><span class="eyebrow text-primary">MINH BẠCH NGUỒN ẢNH</span>
        <h1 class="section-title">Ảnh chụp sản phẩm thật và tác giả</h1>
        <p class="text-muted">Ảnh được cung cấp bởi các tác giả trên Wikimedia Commons theo giấy phép được ghi rõ bên dưới. Đây là ảnh chụp thiết bị cùng loại, không phải ảnh giả lập hoặc do AI tạo ra.</p>
        <div class="alert alert-info">Thông tin danh mục là <strong>dữ liệu thử nghiệm</strong>, không phải báo giá thương mại. Hình ảnh có thể khác thương hiệu, màu sắc hoặc dung lượng và không xác nhận thông số kỹ thuật.</div>
    </div>
    <div class="panel p-3 mb-3 small"><strong>Ảnh banner trang chủ:</strong> <a href="https://commons.wikimedia.org/wiki/File:Gaming_PC-Setup_-_Astaroth-_The_Completed_System.jpg" target="_blank" rel="noopener noreferrer">Gaming PC-Setup – Astaroth – The Completed System</a>, tác giả Brian Wong, <a href="https://creativecommons.org/licenses/by-sa/2.0/" target="_blank" rel="noopener noreferrer">CC BY-SA 2.0</a>. Ảnh gốc được điều chỉnh kích thước và chuyển sang WebP.</div>
    <div class="table-responsive panel">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Sản phẩm trong danh mục</th><th>Ảnh chụp thực tế</th><th>Tác giả</th><th>Giấy phép</th></tr></thead>
            <tbody>
            @foreach(\App\Support\RealProductPhotos::all() as $photo)
            <tr>
                <td>{{ $photo['product'] }}</td>
                <td><a href="{{ $photo['source_url'] }}" target="_blank" rel="noopener noreferrer">{{ $photo['file'] }}</a></td>
                <td>{{ $photo['author'] }}</td>
                <td><a href="{{ $photo['license_url'] }}" target="_blank" rel="noopener noreferrer">{{ $photo['license'] }}</a></td>
            </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <p class="text-muted small mt-3">Bản ảnh tối ưu hóa (WebP) có thể được tạo từ ảnh nguồn bằng script tải ảnh, có thay đổi kích thước và định dạng. Vui lòng giữ phần ghi công nếu sao chép hoặc phân phối lại ảnh; các tệp ảnh chịu giấy phép riêng của tác giả.</p>
</div>
@endsection
