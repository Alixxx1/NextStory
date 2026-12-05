<!DOCTYPE html>
<html lang="ar" dir="rtl"><head><meta charset="UTF-8"><meta name="robots" content="noindex"><meta name="viewport" content="width=device-width, initial-scale=1"><title>{{ $shop->name ?? 'NextStore' }} | قريباً</title>
<link rel="stylesheet" href="/vendor/fonts/fonts.css"><link rel="stylesheet" href="/vendor/fontawesome/css/all.min.css"><link rel="stylesheet" href="/css/nextstore-store.css?v={{ filemtime(public_path('css/nextstore-store.css')) }}"></head>
<body class="soon"><div class="box"><i class="fa-solid fa-store"></i><b>{{ $shop->name ?? 'المتجر' }}</b><h1>قريباً</h1><p>{{ $shop ? 'المتجر الإلكتروني بيتجهّز وهيفتح قريب.' : 'المتجر ده مش موجود.' }}</p><a href="https://nextstoreapp.com">NextStore</a></div></body></html>
