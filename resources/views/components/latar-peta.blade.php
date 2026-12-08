{{-- Latar belakang dekoratif: siluet kepulauan Indonesia bergerak halus + titik lokasi berdenyut. --}}
<div class="latar-peta" aria-hidden="true">
    <svg viewBox="0 0 900 420" preserveAspectRatio="xMidYMid slice" xmlns="http://www.w3.org/2000/svg">
        <defs>
            <filter id="lembutPeta" x="-20%" y="-20%" width="140%" height="140%">
                <feGaussianBlur stdDeviation="5" />
            </filter>
        </defs>
        <g filter="url(#lembutPeta)" fill="#ffffff" fill-opacity=".10">
            {{-- Sumatra --}}
            <path class="pulau" d="M70,40 C110,55 100,120 120,170 C135,205 110,250 85,270 C60,255 55,200 50,150 C45,100 45,60 70,40 Z" />
            {{-- Jawa --}}
            <path class="pulau" d="M140,285 C190,275 260,280 330,300 C340,305 335,315 320,316 C250,320 190,312 138,300 C130,296 132,288 140,285 Z" />
            {{-- Kalimantan --}}
            <path class="pulau" d="M260,60 C320,45 390,55 430,95 C455,120 450,160 420,190 C390,220 330,225 285,205 C250,190 235,150 240,110 C243,90 248,70 260,60 Z" />
            {{-- Sulawesi --}}
            <path class="pulau" d="M470,110 C495,100 510,120 505,145 C520,150 535,170 520,190 C530,210 515,235 495,230 C490,255 465,260 455,235 C435,240 425,215 440,195 C425,180 435,155 455,155 C450,135 460,115 470,110 Z" />
            {{-- Bali & Nusa Tenggara --}}
            <circle class="pulau" cx="355" cy="318" r="7" />
            <circle class="pulau" cx="385" cy="322" r="9" />
            <circle class="pulau" cx="425" cy="326" r="8" />
            <circle class="pulau" cx="465" cy="328" r="10" />
            {{-- Maluku --}}
            <circle class="pulau" cx="560" cy="195" r="11" />
            <circle class="pulau" cx="590" cy="230" r="9" />
            {{-- Papua --}}
            <path class="pulau" d="M640,110 C690,90 740,100 770,135 C790,160 785,195 765,225 C745,250 710,255 680,235 C660,255 630,245 625,220 C605,215 600,185 615,165 C600,145 615,120 640,110 Z" />
        </g>
        <g fill="#8fb6e8" fill-opacity=".9">
            @foreach ([[85, 170], [300, 295], [345, 130], [490, 165], [650, 180], [390, 320], [575, 210]] as $t)
                <circle cx="{{ $t[0] }}" cy="{{ $t[1] }}" r="3" />
                <circle class="titik-cincin" cx="{{ $t[0] }}" cy="{{ $t[1] }}" r="3" fill="none" stroke="#8fb6e8" stroke-width="1.5" />
            @endforeach
        </g>
    </svg>
</div>
