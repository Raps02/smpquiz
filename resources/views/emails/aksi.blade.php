{{--
    Template email bermerek sekolah (kartu putih). Dipakai notifikasi akun: lupa sandi & akun guru baru.
    Email klien hanya andal dengan tabel + gaya inline, jadi jangan diganti ke flex/grid/class CSS.

    Data: $judul, $sapaan, $paragraf (array), $info (array label => nilai, opsional),
          $tombol ['label' => ..., 'url' => ...], $catatan (array, opsional), $preheader
--}}
@php
    $hijau = '#0F6B4F';
    $tinta = '#1C2940';
    $tinta2 = '#4A5568';
    $tinta3 = '#6B7280';
    $garis = '#E3E2DC';
    $kertas = '#F3F3EE';
    $font = "'Figtree', 'Segoe UI', Roboto, Helvetica, Arial, sans-serif";
@endphp
<!DOCTYPE html>
<html lang="id" xmlns="http://www.w3.org/1999/xhtml">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="light only">
    <meta name="supported-color-schemes" content="light only">
    <title>{{ $judul }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Figtree:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root { color-scheme: light only; }
        body { margin: 0; padding: 0; }
        a { color: {{ $hijau }}; }
        @media (max-width: 600px) {
            .kartu { padding: 28px 22px !important; }
            .judul { font-size: 22px !important; }
        }
    </style>
</head>
<body style="margin:0; padding:0; background:{{ $kertas }};" bgcolor="{{ $kertas }}">
    {{-- Teks pratinjau di daftar kotak masuk (tidak terlihat di badan email) --}}
    <div style="display:none; max-height:0; overflow:hidden; mso-hide:all; font-size:1px; line-height:1px; color:{{ $kertas }};">{{ $preheader ?? '' }}&#847; &#847; &#847; &#847; &#847; &#847; &#847; &#847;</div>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="{{ $kertas }}" style="background:{{ $kertas }};">
        <tr>
            <td align="center" style="padding:32px 12px;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width:560px;">
                    {{-- Logo sekolah & kampus --}}
                    <tr>
                        <td align="center" style="padding:0 0 22px;">
                            <table role="presentation" cellpadding="0" cellspacing="0" border="0">
                                <tr>
                                    <td valign="middle"><img src="{{ asset('logosmp.png') }}" width="230" height="33" alt="SMP Islam Parung" style="display:block; border:0; width:230px; height:auto;"></td>
                                    <td valign="middle" style="padding:0 14px;"><div style="width:1px; height:32px; background:{{ $garis }};"></div></td>
                                    <td valign="middle"><img src="{{ asset('logo-unpam.png') }}" width="38" height="38" alt="Universitas Pamulang" style="display:block; border:0; width:38px; height:38px;"></td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    {{-- Kartu isi --}}
                    <tr>
                        <td class="kartu" bgcolor="#FFFFFF" style="background:#FFFFFF; border:1px solid {{ $garis }}; border-radius:14px; padding:36px 40px; font-family:{{ $font }};">
                            <h1 class="judul" style="margin:0 0 20px; font-family:{{ $font }}; font-size:24px; line-height:1.3; font-weight:800; color:{{ $tinta }};">{{ $judul }}</h1>

                            <p style="margin:0 0 14px; font-size:16px; line-height:1.6; color:{{ $tinta }};">{{ $sapaan }}</p>
                            @foreach($paragraf as $p)
                                <p style="margin:0 0 14px; font-size:16px; line-height:1.6; color:{{ $tinta2 }};">{{ $p }}</p>
                            @endforeach

                            @if(!empty($info))
                                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:6px 0 18px; background:{{ $kertas }}; border-radius:10px;" bgcolor="{{ $kertas }}">
                                    @foreach($info as $label => $nilai)
                                        <tr>
                                            <td style="padding:12px 16px;">
                                                <div style="font-size:13px; line-height:1.4; color:{{ $tinta3 }};">{{ $label }}</div>
                                                <div style="font-size:16px; line-height:1.5; font-weight:700; color:{{ $tinta }}; word-break:break-all;">{{ $nilai }}</div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </table>
                            @endif

                            {{-- Tombol utama --}}
                            <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:10px 0 24px;">
                                <tr>
                                    <td align="center" bgcolor="{{ $hijau }}" style="border-radius:10px; background:{{ $hijau }};">
                                        <a href="{{ $tombol['url'] }}" target="_blank" style="display:inline-block; padding:14px 28px; font-family:{{ $font }}; font-size:16px; font-weight:700; color:#FFFFFF; text-decoration:none; border-radius:10px;">{{ $tombol['label'] }}</a>
                                    </td>
                                </tr>
                            </table>

                            @foreach($catatan ?? [] as $c)
                                <p style="margin:0 0 10px; font-size:14px; line-height:1.6; color:{{ $tinta2 }};">{{ $c }}</p>
                            @endforeach

                            <p style="margin:22px 0 0; font-size:15px; line-height:1.6; color:{{ $tinta }};">Salam,<br><strong>Tim QuizMaster SMP Islam Parung</strong></p>

                            {{-- Cadangan bila tombol tidak bisa diketuk --}}
                            <div style="margin:26px 0 0; padding:18px 0 0; border-top:1px solid {{ $garis }};">
                                <p style="margin:0 0 6px; font-size:13px; line-height:1.5; color:{{ $tinta3 }};">Tombol tidak berfungsi? Salin tautan ini ke browser:</p>
                                <p style="margin:0; font-size:13px; line-height:1.5; word-break:break-all;"><a href="{{ $tombol['url'] }}" target="_blank" style="color:{{ $hijau }}; text-decoration:underline;">{{ $tombol['url'] }}</a></p>
                            </div>
                        </td>
                    </tr>

                    {{-- Kaki --}}
                    <tr>
                        <td align="center" style="padding:22px 16px 0; font-family:{{ $font }}; font-size:12px; line-height:1.7; color:{{ $tinta3 }};">
                            QuizMaster · SMP Islam Parung, Yayasan Al-Manshuriyah<br>
                            Jl. Raya Parung No. 648, Bogor, Jawa Barat<br>
                            Kolaborasi SMP Islam Parung &amp; Universitas Pamulang<br>
                            <span style="color:#9CA3AF;">Email ini dikirim otomatis, mohon tidak membalas.</span>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
