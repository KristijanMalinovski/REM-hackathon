{{-- Decorative cityscape for projects without photography. --}}
@php
    [$sky, $ridge, $shade, $wall] = [
        ['#e8c19c', '#bc8873', '#483f55', '#f6dec0'],
        ['#aecaca', '#649699', '#18394a', '#ede4cb'],
        ['#8fa7c3', '#667e9c', '#233654', '#e8d8c1'],
        ['#d6ceab', '#9f9b75', '#30494a', '#f5e8c4'],
    ][$variant];
@endphp
<svg viewBox="0 0 400 180" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
  <rect width="400" height="180" fill="{{ $sky }}"/>
  <g transform="{{ $variant % 2 ? 'translate(400 0) scale(-1 1)' : '' }}">
    <circle cx="93" cy="65" r="37" fill="#fff3d2"/>
    <path fill="{{ $ridge }}" d="M0 69 36 84 72 100 122 77 146 83 203 45 262 74 331 53 400 75V180H0Z" opacity=".46"/>
    <path fill="{{ $ridge }}" d="M0 117 57 81 108 108 160 89 231 125 318 84 400 110V180H0Z"/>
    <path d="M130 44q6 -1 10 4q4 -6 10 -6m-34 -8q5 0 7 3q3 -5 8 -5" stroke="{{ $shade }}" fill="none" stroke-width="1.5"/>
    <g fill="{{ $shade }}" opacity=".55">
      <path d="M0 124H24V103H47V134H78V118H95V122H112V102H136V117H164V97H190V138H400V180H0Z"/>
    </g>
    @foreach ([[308, 62, 66], [213, 20 + 9 * $variant, 76], [143, 84 - 7 * $variant, 54]] as [$x, $y, $width])
      <g transform="translate({{ $x }} {{ $y }})">
        <path fill="{{ $shade }}" d="M-26 13 0 0H{{ $width }}V180H-26Z"/>
        <rect width="{{ $width }}" height="180" fill="{{ $wall }}"/>
        @for ($row = 7; $row < 170 - $y; $row += 14)
          <rect x="5" y="{{ $row }}" width="{{ $width - 10 }}" height="8" fill="{{ $shade }}"/>
          <path d="M-22 {{ $row + 11 }}l18 -9" stroke="{{ $ridge }}" stroke-width="3"/>
        @endfor
        <path d="M14 0V170M30 0V170M46 0V170" stroke="{{ $wall }}" stroke-width="{{ $variant % 2 ? 5 : 2 }}"/>
      </g>
    @endforeach
    <path fill="{{ $shade }}" d="M0 138Q40 116 76 145T180 152Q234 128 294 146T400 128V180H0Z"/>
  </g>
</svg>
