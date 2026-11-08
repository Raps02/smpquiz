{!! $judul !!}

{!! $sapaan !!}

@foreach($paragraf as $p)
{!! $p !!}

@endforeach
@foreach($info ?? [] as $label => $nilai)
{!! $label !!}: {!! $nilai !!}
@endforeach

{!! $tombol['label'] !!}:
{!! $tombol['url'] !!}

@foreach($catatan ?? [] as $c)
{!! $c !!}
@endforeach

Salam,
Tim QuizMaster SMP Islam Parung

--
SMP Islam Parung, Yayasan Al-Manshuriyah · Jl. Raya Parung No. 648, Bogor
Kolaborasi SMP Islam Parung & Universitas Pamulang
