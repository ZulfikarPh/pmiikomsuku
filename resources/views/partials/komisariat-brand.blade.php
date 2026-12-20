@php
    use App\Models\ProfilKomisariat;
    use Illuminate\Support\Facades\Storage;

    $brandKomisariat = $komisariat ?? ProfilKomisariat::utama();
    $logoKomisariatPath = $brandKomisariat?->logo;
    $hasLogoKomisariat = filled($logoKomisariatPath) && Storage::disk('public')->exists($logoKomisariatPath);
    $faviconUrl = $hasLogoKomisariat ? asset('storage/' . $logoKomisariatPath) : null;
@endphp

@if ($faviconUrl)
    <link rel="icon" href="{{ $faviconUrl }}">
    <link rel="shortcut icon" href="{{ $faviconUrl }}">
    <link rel="apple-touch-icon" href="{{ $faviconUrl }}">
@endif
