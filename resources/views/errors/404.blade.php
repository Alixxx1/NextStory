{{-- سيرفر المالك (الموقع العام وموقع التاجر): صفحة 404 بشكل الموقع؛ البرنامج في المحل: صفحة لارافيل العادية --}}
@if (config('license.hq_enabled')){!! file_get_contents(public_path('404.html')) !!}@else{!! view()->file(base_path('vendor/laravel/framework/src/Illuminate/Foundation/Exceptions/views/404.blade.php'))->render() !!}@endif
